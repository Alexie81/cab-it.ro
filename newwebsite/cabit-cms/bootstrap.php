<?php
declare(strict_types=1);
require_once __DIR__.'/editorial-seo.php';
require_once __DIR__.'/service-evidence.php';

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/subscribers.php';
require_once __DIR__ . '/article-covers.php';
require_once __DIR__ . '/portfolio-studio.php';
require_once __DIR__ . '/project-gshop-app-content.php';
require_once __DIR__ . '/project-g-trots-content.php';
require_once __DIR__ . '/project-case-evidence.php';
require_once __DIR__ . '/blog-pagination.php';
require_once __DIR__ . '/commercial-catalog.php';
require_once __DIR__ . '/contact-attribution.php';

const CABIT_SEO_RELEASE_DATE = '2026-08-19';

function cms_ensure_directories(): void
{
    foreach ([CABIT_STORAGE_DIR, CABIT_UPLOADS_DIR, CABIT_UPLOADS_DIR . '/blog', CABIT_UPLOADS_DIR . '/portfolio'] as $directory) {
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Nu pot crea directorul: ' . $directory);
        }
    }
}

function cms_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    cms_ensure_directories();
    $pdo = new PDO('sqlite:' . CABIT_DATABASE_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    $pdo->exec('CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS articles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        seo_title TEXT NOT NULL,
        meta_description TEXT NOT NULL,
        slug TEXT NOT NULL UNIQUE,
        excerpt TEXT NOT NULL,
        content TEXT NOT NULL,
        cover_image TEXT,
        date_published TEXT NOT NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )');
    $articleColumns = [];
    foreach ($pdo->query('PRAGMA table_info(articles)') as $column) {
        $articleColumns[(string) $column['name']] = true;
    }
    if (!isset($articleColumns['seo_metadata'])) {
        $pdo->exec('ALTER TABLE articles ADD COLUMN seo_metadata TEXT NOT NULL DEFAULT "{}"');
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        slug TEXT NOT NULL UNIQUE,
        created_at TEXT NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS works (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        seo_title TEXT NOT NULL,
        meta_description TEXT NOT NULL,
        slug TEXT NOT NULL UNIQUE,
        category_id INTEGER,
        objective TEXT NOT NULL,
        work_done TEXT NOT NULL,
        results TEXT NOT NULL,
        testimonial TEXT NOT NULL DEFAULT "",
        external_url TEXT NOT NULL DEFAULT "",
        cover_image TEXT,
        date_added TEXT NOT NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL,
        FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS work_images (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        work_id INTEGER NOT NULL,
        path TEXT NOT NULL,
        alt_text TEXT NOT NULL DEFAULT "",
        sort_order INTEGER NOT NULL DEFAULT 0,
        FOREIGN KEY(work_id) REFERENCES works(id) ON DELETE CASCADE
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS work_categories (
        work_id INTEGER NOT NULL,
        category_id INTEGER NOT NULL,
        PRIMARY KEY(work_id, category_id),
        FOREIGN KEY(work_id) REFERENCES works(id) ON DELETE CASCADE,
        FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE CASCADE
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS subscribers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL UNIQUE,
        source TEXT NOT NULL DEFAULT "footer",
        ip_hash TEXT NOT NULL DEFAULT "",
        created_at TEXT NOT NULL
    )');
    cms_subscriber_schema($pdo);
    $pdo->exec('CREATE TABLE IF NOT EXISTS audit_requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        phone TEXT NOT NULL DEFAULT "",
        website_url TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT "new",
        notes TEXT NOT NULL DEFAULT "",
        ip_hash TEXT NOT NULL DEFAULT "",
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL,
        delivered_at TEXT
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS login_attempts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ip_hash TEXT NOT NULL,
        succeeded INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL
    )');

    $auditColumns = $pdo->query('PRAGMA table_info(audit_requests)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('is_demo', $auditColumns, true)) {
        $pdo->exec('ALTER TABLE audit_requests ADD COLUMN is_demo INTEGER NOT NULL DEFAULT 0');
    }

    cms_portfolio_schema($pdo);
    cms_seed($pdo);
    $pdo->exec('INSERT OR IGNORE INTO work_categories (work_id, category_id)
        SELECT id, category_id FROM works WHERE category_id IS NOT NULL');
    return $pdo;
}

function cms_seed(PDO $pdo): void
{
    $now = date('c');
    $admin = $pdo->prepare('INSERT OR IGNORE INTO admins (username, password_hash, updated_at) VALUES (?, ?, ?)');
    $admin->execute([CABIT_ADMIN_USERNAME, CABIT_INITIAL_PASSWORD_HASH, $now]);

    if ((int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
        $insert = $pdo->prepare('INSERT INTO categories (name, slug, created_at) VALUES (?, ?, ?)');
        foreach ([['Web design', 'web-design'], ['Website și SEO', 'website-seo'], ['Website și automatizări', 'website-automatizari'], ['Aplicații și automatizări', 'aplicatii-automatizari'], ['SEO și reclame plătite', 'seo-reclame'], ['Social media', 'social-media'], ['E-commerce', 'e-commerce']] as $category) {
            $insert->execute([$category[0], $category[1], $now]);
        }
    }

    // Articolele sunt administrate exclusiv din CMS. Conținutul demonstrativ
    // rămâne dezactivat inclusiv după ștergerea tuturor articolelor.
    $seedDemoArticles = false;
    if ($seedDemoArticles && (int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn() === 0) {
        $articles = [
            [
                'Cum stabilești prioritățile SEO pentru un IMM',
                'Priorități SEO pentru IMM-uri | Ghid Cab-IT',
                'Ghid practic pentru prioritizarea SEO într-un IMM: indexare, intenție de căutare, conținut, linkuri interne și măsurare.',
                'prioritati-seo-pentru-imm',
                'Tehnic, conținut, intenție de căutare și măsurare într-un plan SEO care poate fi executat.',
                '<h2>Pornește de la paginile importante pentru afacere</h2><p>Stabilește ce produse sau servicii trebuie găsite și ce acțiune vrei să facă vizitatorul. Verifică indexarea, canonical-ul, intenția de căutare și claritatea informației.</p><h2>Ordinea recomandată</h2><ol><li>verifică indexarea și erorile tehnice;</li><li>mapează intenția principală pe fiecare pagină;</li><li>îmbunătățește informația și heading-urile;</li><li>creează legături interne relevante;</li><li>urmărește impresii, clickuri și conversii.</li></ol><h2>Măsoară progresul, nu un singur cuvânt</h2><p>Compară grupuri de interogări, pagini și acțiuni comerciale în perioade similare.</p>',
                '/assets/img/case-studies/case-1.webp',
            ],
            [
                'Ce indicatori măsori într-o campanie de promovare online',
                'Promovare Online: Ce Indicatori Măsori | Cab-IT',
                'Află ce indicatori contează într-o campanie de promovare online: CTR, clickuri, leaduri, cost per conversie, venit și profitabilitate.',
                'indicatori-campanie-promovare-online',
                'Diferența dintre click, lead și vânzare și de ce ROAS nu spune singur toată povestea.',
                '<h2>Definește conversia înainte de lansare</h2><p>Stabilește ce acțiune are valoare: formular, apel, rezervare sau comandă. Testează măsurarea înainte de a porni bugetul.</p><h2>Indicatori pe niveluri</h2><ul><li><strong>Vizibilitate:</strong> afișări, acoperire și frecvență;</li><li><strong>Interes:</strong> clickuri, CTR și cost per click;</li><li><strong>Acțiune:</strong> leaduri și cost per conversie;</li><li><strong>Business:</strong> venit, marjă și profitabilitate.</li></ul><h2>ROAS în context</h2><p>Analizează și costurile, marja, calitatea leadurilor și durata ciclului de vânzare.</p>',
                '/assets/img/case-studies/case-5.webp',
            ],
            [
                'Core Web Vitals: LCP, CLS și INP, explicate simplu',
                'Core Web Vitals: LCP, CLS și INP | Cab-IT',
                'Ghid Core Web Vitals despre LCP, CLS și INP: ce măsoară, praguri recomandate și optimizări cu impact pe mobil.',
                'core-web-vitals-lcp-cls-inp',
                'Cum influențează LCP, CLS și INP experiența vizitatorilor și ce merită optimizat întâi.',
                '<h2>Ce măsoară fiecare indicator</h2><p><strong>LCP</strong> descrie afișarea elementului principal, <strong>CLS</strong> stabilitatea vizuală, iar <strong>INP</strong> răspunsul la interacțiuni.</p><h2>Praguri și optimizări</h2><p>Țintele uzuale sunt LCP sub 2,5 secunde, CLS sub 0,1 și INP sub 200 ms. Comprimă imaginile, setează dimensiuni explicite, redu CSS-ul critic și elimină JavaScript-ul nefolosit.</p><h2>Verifică datele reale</h2><p>Testele de laborator ajută diagnosticul, dar hostingul, conexiunea și dispozitivele vizitatorilor influențează experiența reală.</p>',
                '/assets/img/hero/hero-3.webp',
            ],
        ];
        $insert = $pdo->prepare('INSERT INTO articles (title, seo_title, meta_description, slug, excerpt, content, cover_image, date_published, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($articles as $article) {
            $insert->execute([$article[0], $article[1], $article[2], $article[3], $article[4], $article[5], $article[6], '2026-07-18', $now, $now]);
        }
    }

    $additionalArticles = [
        [
            'Cât costă un website profesional în 2026?',
            'Cât costă un website profesional în 2026? | Cab-IT',
            'Află ce influențează costul unui website profesional în 2026: structură, design, funcții, SEO, mentenanță și întrebările utile înainte de ofertă.',
            'cat-costa-website-profesional-2026',
            'Un ghid transparent despre elementele care formează bugetul unui website și diferența dintre o pagină simplă și o platformă pregătită pentru creștere.',
            '<h2>Prețul pornește de la obiective, nu de la numărul de pagini</h2><p>Un website de prezentare, un magazin online și o platformă cu automatizări pot avea dimensiuni apropiate, dar niveluri de complexitate foarte diferite. Înainte de estimare trebuie clarificate publicul, acțiunea principală dorită, funcțiile, integrările și modul în care rezultatele vor fi măsurate.</p><h2>Ce intră într-o estimare profesionistă</h2><ul><li><strong>Strategia și arhitectura:</strong> pagini, trasee de conversie și priorități de conținut;</li><li><strong>Designul responsive:</strong> interfață adaptată brandului și testată pe mobil;</li><li><strong>Dezvoltarea:</strong> formulare, catalog, plăți, conturi sau integrări;</li><li><strong>SEO tehnic:</strong> structură semantică, metadata, canonical, sitemap și performanță;</li><li><strong>Lansarea și suportul:</strong> testare, securitate, copii de siguranță și mentenanță.</li></ul><h2>De ce ofertele foarte ieftine nu sunt întotdeauna comparabile</h2><p>Două oferte pot folosi aceeași etichetă, dar să includă livrabile diferite. Un preț redus poate exclude redactarea, optimizarea imaginilor, măsurarea conversiilor, configurarea cookie-urilor sau suportul după lansare. Cere o listă clară de livrabile și află cine răspunde de fiecare etapă.</p><h2>Întrebări utile înainte să ceri oferta</h2><ol><li>Care este obiectivul comercial principal al website-ului?</li><li>Ce trebuie să poată face vizitatorul?</li><li>Cine furnizează textele și imaginile?</li><li>Ce sisteme trebuie conectate?</li><li>Cum vor fi măsurate cererile, apelurile sau vânzările?</li></ol><h2>Bugetul corect este cel legat de utilizare</h2><p>O estimare serioasă separă costul inițial de costurile recurente și explică ipotezele. La Cab-IT Expert evaluăm proiectul după scop, complexitate și responsabilități, apoi propunem o etapizare ușor de urmărit. Astfel poți compara soluțiile pe valoare și risc, nu doar pe suma de pornire.</p>',
            '/assets/img/case-studies/case-6.webp',
        ],
        [
            'Promovare online în București: cum alegi canalele potrivite',
            'Promovare online București: ghid pentru firme | Cab-IT',
            'Descoperă cum alegi între Google Ads, Meta Ads, TikTok și SEO pentru promovare online în București, cu obiective, măsurare și pași practici.',
            'promovare-online-bucuresti-ghid-firme',
            'Google Ads, Meta, TikTok sau SEO? Alegerea corectă pornește de la intenția clientului, ofertă, buget și modul în care măsori rezultatele.',
            '<h2>Începe cu obiectivul comercial</h2><p>Promovarea online nu înseamnă să fii prezent peste tot. Pentru o firmă din București, obiectivul poate fi obținerea de apeluri, cereri de ofertă, programări, vizite în locație sau vânzări online. Canalul se alege după comportamentul clientului și după cât de repede trebuie validată oferta.</p><h2>Când alegi Google Ads</h2><p>Google Ads este potrivit atunci când oamenii caută deja produsul sau serviciul. Campaniile trebuie împărțite pe intenții clare, conectate la pagini relevante și măsurate prin acțiuni reale. Clickurile singure nu arată dacă promovarea este profitabilă.</p><h2>Când alegi Meta sau TikTok</h2><p>Facebook, Instagram și TikTok ajută la descoperire, educare și remarketing. Sunt utile pentru oferte vizuale, audiențe bine definite și mesaje care pot fi testate rapid. Creativul, frecvența și pagina de destinație influențează rezultatul la fel de mult ca setarea audienței.</p><h2>Rolul SEO în planul pe termen lung</h2><p>SEO construiește vizibilitate pentru căutări relevante și reduce dependența de plata fiecărui click, însă are nevoie de fundație tehnică, conținut util și timp de evaluare. Pentru căutări locale sunt importante paginile serviciilor, informațiile consecvente despre firmă și profilul Google Business.</p><h2>Un mix simplu pentru început</h2><ol><li>definește oferta și conversia principală;</li><li>configurează măsurarea înainte de lansare;</li><li>alege un canal cu intenție ridicată;</li><li>testează mesajele și pagina de destinație;</li><li>compară leadurile și vânzările, nu doar traficul;</li><li>investește constant în paginile organice importante.</li></ol><h2>Cum evaluăm performanța</h2><p>Urmărim costul per cerere, calitatea leadurilor, rata de conversie și valoarea comercială. Rezultatele nu pot fi garantate înainte de testare, dar procesul poate fi transparent: ipoteze clare, tracking verificat, rapoarte ușor de înțeles și decizii documentate.</p><h2>Promovare locală, fără mesaje generice</h2><p>În București concurența și costurile diferă mult între industrii. De aceea, strategia trebuie construită în jurul zonei deservite, programului, capacității echipei și avantajului real al firmei. Cab-IT Expert combină promovarea plătită, SEO și optimizarea website-ului într-un plan măsurabil, adaptat fiecărui proiect.</p>',
            '/assets/img/case-studies/case-3.webp',
        ],
    ];
    $insertAdditionalArticle = $pdo->prepare('INSERT OR IGNORE INTO articles (title, seo_title, meta_description, slug, excerpt, content, cover_image, date_published, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if ($seedDemoArticles) {
        foreach ($additionalArticles as $article) {
            $insertAdditionalArticle->execute([$article[0], $article[1], $article[2], $article[3], $article[4], $article[5], $article[6], '2026-07-18', $now, $now]);
        }
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM works')->fetchColumn() === 0) {
        $categoryIds = [];
        foreach ($pdo->query('SELECT id, slug FROM categories') as $category) {
            $categoryIds[$category['slug']] = (int) $category['id'];
        }
        $gtrotsProject = cms_gtrots_project_record();
        $works = [
            [$gtrotsProject['title'], $gtrotsProject['seo_title'], $gtrotsProject['meta_description'], $gtrotsProject['slug'], 'aplicatii-automatizari', $gtrotsProject['objective'], $gtrotsProject['work_done'], $gtrotsProject['results'], '', $gtrotsProject['external_url'], $gtrotsProject['cover_image'], $gtrotsProject['date_added']],
            ['G-Shop App', 'G-Shop App: aplicație mobilă CRM pentru service și vânzări', 'Studiu de caz G-Shop App: aplicație mobilă CRM instalabilă pentru service, clienți, devize, vânzări, facturi, încasări, cheltuieli și magazin online.', 'gshop-app-crm-service', 'aplicatii-automatizari', '<p>Obiectivul a fost construirea unei <strong>aplicații mobile CRM pentru service și vânzări</strong> care să centralizeze clienții, fișele de intrare, devizele, fișele de ieșire, vânzările, facturile și situația banilor.</p><p>Soluția trebuia să fie instalabilă pe telefon, conectată cu ecosistemul online G-Shop și suficient de clară pentru recepție, tehnicieni, colaboratori și administrator.</p>', '<p>Am proiectat și implementat dashboardul financiar, CRM-ul de clienți, fluxurile pentru documentele de service și vânzare, scanarea QR, rolurile și permisiunile, rapoartele, registrul, mesajele WhatsApp, tema light/dark și fundația pentru conectarea cu magazinul online.</p><p>Aplicația organizează într-un singur traseu clientul, echipamentul, intervenția, documentul, plata și responsabilitatea echipei.</p>', '<p>Proiectul a ajuns la o versiune funcțională și demonstrabilă. Clientul a ales să amâne temporar continuarea și lansarea operațională completă, astfel încât nu publicăm indicatori comerciali neverificați.</p><p>Studiul de caz documentează transparent funcțiile realizate și arată tipul de aplicație CRM custom pe care CAB-IT îl poate construi pentru service-uri, magazine și firme cu procese similare.</p>', '', '', '/assets/img/case-studies/gshop-app-crm-service-icon.png', '2026-09-26'],
            ['Bilka Sistem', 'Studiu de caz Bilka Sistem | SEO și Google Ads', 'Proiect Bilka Sistem: audit, optimizare SEO și structurarea campaniilor Google Ads.', 'bilka-sistem', 'seo-reclame', 'Creșterea vizibilității organice și organizarea mai clară a campaniilor plătite.', 'Audit SEO, recomandări tehnice, structură de cuvinte cheie, campanii și măsurare.', 'Rezultatele cantitative trebuie completate cu datele validate de client.', '', 'https://bilka-sistem.ro', '/assets/img/case-studies/case-1.webp'],
            ['Lael Fashion', 'Studiu de caz Lael Fashion | Website și promovare', 'Website și promovare digitală pentru Lael Fashion.', 'lael-fashion', 'e-commerce', 'Construirea unei prezențe online coerente pentru un brand de fashion.', 'Website, structură de produse, SEO și recomandări pentru campanii.', 'Pagina documentează livrabilele; cifrele se publică numai după validare.', '', 'https://laelfashion.ro', '/assets/img/case-studies/case-2.webp'],
            ['Spălătoria Ozana', 'Studiu de caz Spălătoria Ozana | Website și SEO', 'Website și optimizare SEO locală pentru Spălătoria Ozana.', 'spalatoria-ozana', 'web-design', 'O prezentare clară a serviciilor și o bază tehnică pentru vizibilitate locală.', 'Website responsive, structură servicii și optimizări SEO de bază.', 'Performanța este urmărită prin datele de trafic și solicitări validate.', '', '', '/assets/img/case-studies/case-3.webp'],
            ['Best TKD', 'Studiu de caz Best TKD | Web Design', 'Website și administrare personalizată pentru Best TKD.', 'best-tkd', 'web-design', 'Un website ușor de administrat pentru prezentarea activității și programelor.', 'Design responsive, dezvoltare și panou de administrare personalizat.', 'Livrabilele și funcțiile sunt prezentate transparent în pagina proiectului.', '', 'https://best-tkd.ro', '/assets/img/case-studies/case-4.webp'],
            ['Traffic Restaurant & Lounge', 'Studiu de caz Traffic Restaurant | Website și Ads', 'Website, SEO și promovare online pentru Traffic Restaurant & Lounge.', 'traffic-restaurant', 'seo-reclame', 'Conectarea prezenței digitale cu rezervările și promovarea locală.', 'Website, SEO, Google Ads și campanii Meta, cu tracking pentru acțiuni relevante.', 'Cifrele comerciale se publică doar după aprobarea și validarea clientului.', '', 'https://trafficpub.ro', '/assets/img/case-studies/case-5.webp'],
            ['Nanu Events', 'Studiu de caz Nanu Events | Web Design', 'Website de prezentare pentru Nanu Events.', 'nanu-events', 'web-design', 'Prezentarea clară a serviciilor și proiectelor într-o interfață responsive.', 'Arhitectură de conținut, design și dezvoltare web.', 'Pagina proiectului descrie procesul și livrabilele realizate.', '', 'https://nanuevents.ro', '/assets/img/case-studies/case-6.webp'],
            ['Auto La Domiciliu', 'Studiu de caz Auto La Domiciliu | Website și SEO', 'Website, SEO și promovare plătită pentru Auto La Domiciliu.', 'auto-la-domiciliu', 'seo-reclame', 'Crearea unui traseu clar de la căutare la solicitarea serviciului.', 'Website, structură servicii, SEO și configurarea campaniilor plătite.', 'Datele cantitative trebuie completate din surse validate înainte de publicare.', '', 'https://autoladomiciliu.ro', '/img/case_study_1.webp'],
            ['ReparatiiCalculatoare-Bucuresti.ro', 'Web Design & SEO Reparații Calculatoare București', 'Studiu de caz: website custom pentru reparații calculatoare București, cu SEO local, optimizare pentru sisteme AI, WhatsApp și conținut semantic.', 'reparatii-calculatoare-bucuresti', 'website-seo', '<p>Obiectivul a fost crearea unei prezențe digitale complete pentru un serviciu tehnic local: un <strong>website modern pentru reparații calculatoare în București și Ilfov</strong>, ușor de folosit de oamenii care au o problemă urgentă și ușor de înțeles de motoarele de căutare și sistemele AI.</p><p>Website-ul trebuia să explice fără jargon serviciile pentru PC și laptop, intervențiile la domiciliu, zonele deservite, costurile și procesul de lucru, apoi să transforme rapid intenția de căutare într-un apel sau într-un mesaj WhatsApp relevant.</p>', '<p>Am construit proiectul de la arhitectură și design până la fundația tehnică pentru vizibilitate:</p><ul><li><strong>web design custom, responsive și orientat spre conversie</strong>, cu o identitate vizuală tehnică și credibilă;</li><li>arhitectură SEO pentru reparații calculatoare, reparații laptopuri, upgrade SSD și RAM, instalare Windows, curățare, viruși și mentenanță IT;</li><li>optimizare SEO locală pentru București, sectoare și zonele deservite din Ilfov;</li><li>conținut semantic, întrebări și răspunsuri, date structurate, canonical, sitemap XML și reguli clare pentru crawlere;</li><li><strong>fișier llms.txt și structură editorială pregătită pentru extragerea corectă a informației de către sisteme AI</strong>;</li><li>galerie cu lucrări reale, secțiune pentru contracte de mentenanță și explicații despre costuri;</li><li>formular cu mesaj WhatsApp precompletat, apel direct și trasee scurte către contact.</li></ul>', '<p>Website-ul este public, indexabil și prezent în rezultate relevante pentru căutări despre <strong>reparații calculatoare București</strong>. La verificarea publică din 25 septembrie 2026, atât domeniul principal, cât și pagina dedicată serviciului au fost identificate în rezultatele de căutare pentru această intenție.</p><p>Conținutul poate fi extras corect de crawlere: serviciile, aria București și Ilfov, datele de contact și răspunsurile frecvente sunt definite explicit în pagină, sitemap și llms.txt. Această structură crește șansele de înțelegere și citare de către motoare de căutare și sisteme AI, fără a promite o poziție fixă sau recomandarea garantată de orice model.</p>', '', 'https://reparatiicalculatoare-bucuresti.ro/', '/assets/img/case-studies/reparatii-calculatoare-bucuresti.webp', '2026-09-25'],
            ['G-Shop – Reparații Trotinete București', 'Web Design & WhatsApp Reparații Trotinete București | G-Shop', 'Studiu de caz G-Shop: website custom pentru reparații trotinete electrice în București și Ilfov, cu SEO local, formular de diagnostic și integrare WhatsApp.', 'gshop-reparatii-trotinete-bucuresti', 'website-seo', '<p>Pentru G-Shop am construit un <strong>website modern pentru reparații trotinete electrice în București și Ilfov</strong>, proiectat în jurul întrebărilor pe care le are un client înainte să lase trotineta în service: ce se poate repara, cum se stabilește costul, ce mărci sunt acceptate și cum începe solicitarea.</p><p>Clientul a ales în mod explicit <strong>integrarea cu WhatsApp</strong> pentru a reduce timpul dintre vizită și conversație. Obiectivul a fost ca utilizatorul să descrie problema clar, iar echipa să primească informațiile esențiale într-un mesaj structurat.</p>', '<p>Am realizat proiectul de la arhitectură și identitate vizuală până la fluxul de contact:</p><ul><li><strong>web design custom, responsive și orientat spre conversie</strong>, adaptat unui service de trotinete electrice;</li><li>arhitectură SEO pentru diagnoză electrică, anvelope și camere, frâne și reglaje, baterii și încărcare, controler, display și revizie;</li><li>navigare după simptom: pornire, alimentare, electronică, roată, frânare și rulare;</li><li>proces de reparație explicat în trei pași și informații despre cost înainte de intervenție;</li><li>pagini și secțiuni locale pentru București, sectoarele 1–6 și zonele deservite din Ilfov;</li><li>mărci compatibile, întrebări frecvente, date structurate, sitemap și conținut semantic;</li><li><strong>formular de diagnostic conectat la WhatsApp</strong>, cu marcă, model, zonă și descrierea problemei;</li><li>butoane de apel și WhatsApp integrate în punctele importante ale traseului.</li></ul>', '<p>Website-ul oferă acum un traseu coerent de la simptom la solicitare: vizitatorul identifică serviciul potrivit, înțelege pașii și poate trimite detaliile direct prin canalul ales de client — WhatsApp.</p><p>Integrarea nu este doar un buton de contact. Formularul pregătește informația utilă pentru prima discuție, reducând mesajele incomplete și ajutând echipa să răspundă mai eficient. Structura SEO locală și semantică oferă o fundație clară pentru căutări relevante despre <strong>reparații trotinete București</strong>, fără a promite poziții fixe sau rezultate comerciale neverificate.</p>', '', 'https://gshop-trotinete.ro/', '/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti.webp', '2026-09-25'],
            ['ARRA Events by Monica Trif', 'Web Design Evenimente & WhatsApp | ARRA Events', 'Studiu de caz web design pentru organizator de evenimente: website modern, galerie foto-video, autoplay, formular de contact și integrare WhatsApp.', 'arra-events-by-monica-trif', 'web-design', '<p>Obiectivul a fost realizarea unui <strong>website de prezentare pentru organizare de evenimente</strong> care să transmită rafinamentul ARRA Events by Monica Trif și să transforme portofoliul vizual într-un traseu clar către solicitarea unei discuții.</p><p>Proiectul trebuia să funcționeze impecabil pe mobil și desktop, să prezinte serviciile, locațiile și procesul de lucru și să conecteze fiecare moment de inspirație cu un canal de contact rapid.</p>', '<p>Am construit experiența website-ului în jurul poveștii brandului și al portofoliului vizual:</p><ul><li><strong>web design custom, modern și responsive</strong>, cu o direcție editorială elegantă;</li><li>arhitectură SEO pentru poveste, servicii de organizare evenimente, locații, portofoliu, testimoniale și contact;</li><li><strong>galerie foto pentru evenimente</strong>, decoruri și ceremonii, cu filtrare și vizualizare amplă;</li><li><strong>videoclipuri autoplay</strong> și galerie video integrate natural în experiență;</li><li><strong>integrare WhatsApp</strong> în punctele importante ale paginii;</li><li><strong>formular de contact prin email și WhatsApp</strong>, cu informațiile necesare unei cereri relevante;</li><li>optimizarea imaginilor, structurii semantice, interacțiunilor și afișării mobile-first.</li></ul>', '<p>ARRA Events are acum un website de prezentare coerent și memorabil, care pune în valoare portofoliul, locațiile și procesul de organizare. Vizitatorii pot explora fotografii și videoclipuri, pot înțelege stilul brandului și pot începe rapid o conversație prin formular, email sau WhatsApp.</p><p>Structura tehnică și editorială oferă o fundație solidă pentru căutări relevante despre web design pentru evenimente, portofolii foto-video și servicii de organizare. Rezultatele comerciale cantitative vor fi publicate numai după validarea datelor de către client.</p>', '', 'https://arraeventsbymonicatrif.ro', '/assets/img/case-studies/arra-events-by-monica-trif.webp', '2026-09-24'],
            ['AlinBughius.ro', 'CRM Programări Online & Web Design | AlinBughius.ro', 'Studiu de caz: website cu programări online, CRM personalizat, calendar, gestiune financiară, automatizări Excel și integrare WhatsApp.', 'alin-bughius', 'website-automatizari', '<p>Am proiectat pentru AlinBughius.ro un ecosistem digital propriu, în care website-ul de prezentare și sistemul operațional lucrează împreună. Obiectivul principal a fost ca oamenii să poată vedea serviciile, prețurile și disponibilitatea și să trimită o <strong>programare direct din website</strong>.</p><p>În același timp, administrarea programului, serviciilor, costurilor, clienților, încasărilor și rapoartelor trebuia centralizată într-un <strong>CRM personalizat</strong>, fără dependența de o platformă externă de programări și de abonamentul acesteia.</p>', '<p>Am realizat o soluție custom, adaptată modului real de lucru:</p><ul><li><strong>web design modern, responsive și optimizat pentru conversie</strong>;</li><li>integrare WhatsApp și formular de contact prin email sau WhatsApp;</li><li>videoclipuri cu redare automată și galerie vizuală;</li><li>calendar cu disponibilitate actualizată și programări direct pe website;</li><li>zonă de administrare pentru program, zile libere, intervale blocate, servicii, durate și tarife;</li><li><strong>CRM complet pentru programări, clienți, calendar și evidența banilor</strong>;</li><li>calcularea online a costului în funcție de serviciu și numărul de ședințe;</li><li><strong>automatizări Excel, rapoarte detaliate și exporturi de calitate</strong> pentru analiza activității.</li></ul>', '<p>Clientul controlează acum din propriul website serviciile, prețurile și disponibilitatea. Vizitatorul alege serviciul, numărul de ședințe, ziua și ora dintre intervalele libere, vede costul și trimite cererea fără să părăsească site-ul.</p><p>CRM-ul centralizează programările, calendarul, istoricul, încasările și rapoartele. Astfel, agenda online nu mai depinde de o platformă terță cu abonament separat, iar datele și regulile de lucru rămân în ecosistemul propriu. Indicatorii comerciali vor fi publicați numai după validarea datelor de către client.</p>', '', 'https://alinbughius.ro', '/assets/img/case-studies/alin-bughius.webp', '2026-09-24'],
            ['UncleShu.ro', 'UncleShu.ro | Website de restaurant și optimizare SEO', 'Studiu de caz UncleShu.ro: website de prezentare pentru restaurant, cu meniu administrabil, WhatsApp, formular de contact, galerie foto și optimizare SEO.', 'uncle-shu', 'website-seo', 'Crearea unei prezențe online moderne pentru restaurantul Uncle Shu din Bragadiru, cu acces rapid la meniu și contact și cu administrare simplă pentru echipă.', '<p>Am realizat website-ul de prezentare și optimizarea SEO de bază, împreună cu funcțiile necesare administrării zilnice:</p><ul><li>meniu complet personalizabil, cu adăugare, editare și ștergere de categorii, subcategorii și produse;</li><li>integrare directă cu WhatsApp;</li><li>formular de contact conectat la adresa de email configurată;</li><li>panou de administrare personalizat pentru gestionarea meniului, galeriei și fișierelor media, datelor restaurantului, informațiilor de contact și adresei de email;</li><li>galerie foto personalizabilă, oferită gratuit ca serviciu suplimentar de CAB IT Expert SRL.</li></ul>', 'Restaurantul are acum un website responsive, ușor de administrat, prin care vizitatorii pot consulta meniul și pot lua legătura rapid prin WhatsApp sau email. Structura și optimizarea SEO oferă o bază clară pentru vizibilitatea în căutările relevante; rezultatele cantitative vor fi publicate numai după validare.', '', 'https://uncleshu.ro', '/assets/img/case-studies/uncle-shu.webp', '2026-09-12'],
        ];
        $insert = $pdo->prepare('INSERT INTO works (title, seo_title, meta_description, slug, category_id, objective, work_done, results, testimonial, external_url, cover_image, date_added, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($works as $work) {
            $insert->execute([$work[0], $work[1], $work[2], $work[3], $categoryIds[$work[4]] ?? null, $work[5], $work[6], $work[7], $work[8], $work[9], $work[10], $work[11] ?? '2026-07-18', $now, $now]);
        }

        $uncleShuId = (int) $pdo->query("SELECT id FROM works WHERE slug = 'uncle-shu'")->fetchColumn();
        $insertImage = $pdo->prepare('INSERT INTO work_images (work_id, path, alt_text, sort_order) VALUES (?, ?, ?, ?)');
        foreach (cms_uncle_shu_gallery_images() as $index => [$path, $altText]) {
            $insertImage->execute([$uncleShuId, $path, $altText, $index + 1]);
        }

        $arraEventsId = (int) $pdo->query("SELECT id FROM works WHERE slug = 'arra-events-by-monica-trif'")->fetchColumn();
        foreach (cms_arra_events_gallery_images() as $index => [$path, $altText]) {
            $insertImage->execute([$arraEventsId, $path, $altText, $index + 1]);
        }

        $alinBughiusId = (int) $pdo->query("SELECT id FROM works WHERE slug = 'alin-bughius'")->fetchColumn();
        foreach (cms_alin_bughius_gallery_images() as $index => [$path, $altText]) {
            $insertImage->execute([$alinBughiusId, $path, $altText, $index + 1]);
        }

        $repairsId = (int) $pdo->query("SELECT id FROM works WHERE slug = 'reparatii-calculatoare-bucuresti'")->fetchColumn();
        foreach (cms_reparatii_calculatoare_gallery_images() as $index => [$path, $altText]) {
            $insertImage->execute([$repairsId, $path, $altText, $index + 1]);
        }

        $gshopId = (int) $pdo->query("SELECT id FROM works WHERE slug = 'gshop-reparatii-trotinete-bucuresti'")->fetchColumn();
        foreach (cms_gshop_gallery_images() as $index => [$path, $altText]) {
            $insertImage->execute([$gshopId, $path, $altText, $index + 1]);
        }

        $gshopAppId = (int) $pdo->query("SELECT id FROM works WHERE slug = 'gshop-app-crm-service'")->fetchColumn();
        foreach (cms_gshop_app_gallery_images() as $index => [$path, $altText]) {
            $insertImage->execute([$gshopAppId, $path, $altText, $index + 1]);
        }

        $gtrotsId = (int) $pdo->query("SELECT id FROM works WHERE slug = 'g-trots-platforma-service-magazin-automatizari'")->fetchColumn();
        foreach (cms_gtrots_gallery_images() as $index => [$path, $altText]) {
            $insertImage->execute([$gtrotsId, $path, $altText, $index + 1]);
        }
    }
}

function cms_uncle_shu_gallery_images(): array
{
    return [
        ['/assets/img/case-studies/uncle-shu-02-despre.webp', 'Secțiunea Despre Uncle Shu și prezentarea restaurantului'],
        ['/assets/img/case-studies/uncle-shu-03-meniu-prezentare.webp', 'Prezentarea categoriilor din meniul Uncle Shu'],
        ['/assets/img/case-studies/uncle-shu-04-galerie-prezentare.webp', 'Secțiunea de prezentare a galeriei Uncle Shu'],
        ['/assets/img/case-studies/uncle-shu-05-recenzii.webp', 'Recenzii Google afișate pe website-ul Uncle Shu'],
        ['/assets/img/case-studies/uncle-shu-06-contact-footer.webp', 'Secțiunea de contact și footer-ul website-ului Uncle Shu'],
        ['/assets/img/case-studies/uncle-shu-07-prezentare-meniu.webp', 'Avantajele și varietatea meniului Uncle Shu'],
        ['/assets/img/case-studies/uncle-shu-08-interior-restaurant.webp', 'Galerie cu interiorul restaurantului Uncle Shu'],
        ['/assets/img/case-studies/uncle-shu-09-meniu-categorii.webp', 'Meniu administrabil cu categorii și subcategorii'],
        ['/assets/img/case-studies/uncle-shu-10-galerie.webp', 'Galeria foto personalizabilă a restaurantului Uncle Shu'],
        ['/assets/img/case-studies/uncle-shu-11-galerie-preparate.webp', 'Galerie cu preparate și imagini din restaurant'],
        ['/assets/img/case-studies/uncle-shu-12-formular-contact.webp', 'Formularul de contact conectat la email'],
        ['/assets/img/case-studies/uncle-shu-13-harta.webp', 'Datele restaurantului și harta locației din Bragadiru'],
        ['/assets/img/case-studies/uncle-shu-14-autentificare-admin.webp', 'Autentificarea în panoul de administrare Uncle Shu'],
        ['/assets/img/case-studies/uncle-shu-15-panou-administrare.webp', 'Panoul de administrare pentru meniu, galerie și datele restaurantului'],
    ];
}

function cms_arra_events_gallery_images(): array
{
    return [
        ['/assets/img/case-studies/arra-events-02-prezentare.webp', 'Prezentarea vizuală și atmosfera brandului ARRA Events'],
        ['/assets/img/case-studies/arra-events-03-poveste-brand.webp', 'Povestea și valorile brandului ARRA Events by Monica Trif'],
        ['/assets/img/case-studies/arra-events-04-portofoliu-locatii.webp', 'Prezentarea locațiilor și a posibilităților pentru evenimente'],
        ['/assets/img/case-studies/arra-events-05-national-golf.webp', 'Prezentare video pentru evenimente la National Golf and Country Club'],
        ['/assets/img/case-studies/arra-events-06-cabana-laptici.webp', 'Galerie de eveniment organizat la Cabana Lăptici'],
        ['/assets/img/case-studies/arra-events-07-poarta-padina.webp', 'Detalii de decor pentru eveniment la Cabana Poarta Padina'],
        ['/assets/img/case-studies/arra-events-08-video-autoplay.webp', 'Videoclip vertical cu redare automată integrat în website'],
        ['/assets/img/case-studies/arra-events-09-video-pregatiri.webp', 'Videoclip autoplay din culisele pregătirii unui eveniment'],
        ['/assets/img/case-studies/arra-events-10-proces.webp', 'Procesul de organizare prezentat într-o cronologie vizuală'],
        ['/assets/img/case-studies/arra-events-11-galerie.webp', 'Galerie filtrabilă cu decoruri, ceremonii și evenimente ARRA'],
        ['/assets/img/case-studies/arra-events-12-video-gallery.webp', 'Galerie de videoclipuri scurte pentru momente în mișcare'],
        ['/assets/img/case-studies/arra-events-13-contact.webp', 'Formular de contact și continuarea conversației prin WhatsApp'],
        ['/assets/img/case-studies/arra-events-14-footer.webp', 'Footer-ul website-ului ARRA Events și informațiile de contact'],
    ];
}

function cms_alin_bughius_gallery_images(): array
{
    return [
        ['/assets/img/case-studies/alin-bughius-02-recenzii.webp', 'Website Alin Bughius cu recenzii Google și elemente de încredere'],
        ['/assets/img/case-studies/alin-bughius-03-video-autoplay.webp', 'Videoclipuri autoplay integrate în website-ul de servicii Alin Bughius'],
        ['/assets/img/case-studies/alin-bughius-04-servicii-preturi.webp', 'Catalog online de servicii de masaj, durate și prețuri configurabile'],
        ['/assets/img/case-studies/alin-bughius-05-masaj-la-domiciliu.webp', 'Pagină de prezentare responsive pentru serviciile de masaj la domiciliu'],
        ['/assets/img/case-studies/alin-bughius-06-despre.webp', 'Secțiune despre specialist, experiență și certificări pe AlinBughius.ro'],
        ['/assets/img/case-studies/alin-bughius-07-programare-online.webp', 'Flux de programare online direct din website, în trei pași clari'],
        ['/assets/img/case-studies/alin-bughius-08-contact-footer.webp', 'Contact prin telefon, email și WhatsApp integrat în website'],
        ['/assets/img/case-studies/alin-bughius-09-crm-admin.webp', 'Autentificare securizată în CRM-ul personalizat pentru programări'],
        ['/assets/img/case-studies/alin-bughius-10-calendar-programari.webp', 'Calendar de programări cu intervale disponibile și calcul automat al costului'],
    ];
}

function cms_reparatii_calculatoare_gallery_images(): array
{
    return [
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-02-servicii.webp', 'Website pentru reparații calculatoare București cu servicii pentru PC și laptop'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-03-servicii-detalii.webp', 'Arhitectură SEO pentru reparații calculatoare, laptopuri, Windows, upgrade și mentenanță'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-04-asistenta-ai.webp', 'Secțiune de asistență AI verificată de tehnician pe website-ul de reparații calculatoare'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-05-service-domiciliu.webp', 'Prezentarea serviciului de reparații calculatoare la domiciliu în București și Ilfov'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-06-proces.webp', 'Procesul de programare a unei intervenții pentru calculator sau laptop'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-07-galerie.webp', 'Galerie cu lucrări reale de reparații și configurări calculatoare'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-08-galerie-detalii.webp', 'Galerie responsive cu sisteme PC și laptopuri reparate sau configurate'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-09-zone-costuri.webp', 'SEO local pentru sectoarele Bucureștiului, Ilfov și explicații despre costurile reparației'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-10-contracte-mentenanta.webp', 'Pachete de mentenanță IT pentru firme, instituții și organizații'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-11-contact-whatsapp.webp', 'Formular de contact cu mesaj WhatsApp precompletat pentru solicitări de service IT'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-12-intrebari-frecvente.webp', 'Întrebări frecvente optimizate SEO despre reparații calculatoare la domiciliu'],
        ['/assets/img/case-studies/reparatii-calculatoare-bucuresti-13-contact-footer.webp', 'Contact direct prin telefon și WhatsApp pe website-ul de reparații calculatoare București'],
    ];
}

function cms_gshop_gallery_images(): array
{
    return [
        ['/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-02-servicii.webp', 'Servicii de reparații trotinete electrice și contact direct prin WhatsApp pe website-ul G-Shop'],
        ['/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-03-simptome.webp', 'Navigare după simptome pentru diagnoza unei trotinete electrice'],
        ['/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-04-proces.webp', 'Procesul de reparație a trotinetei explicat în trei pași'],
        ['/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-05-zone.webp', 'SEO local pentru service de trotinete electrice în București și Ilfov'],
        ['/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-06-marci-faq.webp', 'Mărci de trotinete compatibile și întrebări frecvente pe G-Shop'],
        ['/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-07-faq.webp', 'Întrebări frecvente despre reparațiile de trotinete electrice'],
        ['/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-08-formular-whatsapp.webp', 'Formular de diagnostic integrat cu WhatsApp pentru solicitări de reparații trotinete'],
        ['/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-09-contact-footer.webp', 'Contact direct prin telefon și WhatsApp pe website-ul G-Shop Trotinete'],
    ];
}

function cms_gshop_app_gallery_images(): array
{
    return [
        ['/assets/img/case-studies/gshop-app-crm-service-icon.png', 'Iconul G-Shop App pentru aplicația mobilă CRM de service și vânzări'],
        ['/assets/img/case-studies/gshop-app-crm-service-02-dashboard-configurare.png', 'Dashboard G-Shop App înainte de introducerea clienților, încasărilor și cheltuielilor'],
        ['/assets/img/case-studies/gshop-app-crm-service-03-module-administrare.jpg', 'Module pentru colaboratori, tehnicieni, WhatsApp, utilizatori, rapoarte și registru'],
        ['/assets/img/case-studies/gshop-app-crm-service-04-scanare-qr.png', 'Scanare QR mobilă pentru identificarea și deschiderea fișei clientului'],
        ['/assets/img/case-studies/gshop-app-crm-service-05-vanzari-dark.png', 'Fișe de vânzare și overview financiar G-Shop în tema dark'],
        ['/assets/img/case-studies/gshop-app-crm-service-06-vanzari-light.png', 'Fișe de vânzare, încasări, cheltuieli și documente PDF în tema light'],
        ['/assets/img/case-studies/gshop-app-crm-service-07-dashboard-light.png', 'Aplicație mobilă CRM instalabilă cu dashboard financiar în tema light'],
    ];
}

function cms_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cms_slug(string $value): string
{
    $value = mb_strtolower(trim($value), 'UTF-8');
    $value = strtr($value, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't']);
    $value = preg_replace('/[^a-z0-9]+/u', '-', $value) ?? '';
    return trim($value, '-');
}

function cms_valid_slug(string $slug): bool
{
    return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
}

function cms_sanitize_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    if ($html === strip_tags($html)) {
        return '<p>' . nl2br(cms_e($html)) . '</p>';
    }
    $allowed = '<aside><caption><p><h2><h3><h4><ul><ol><li><strong><em><u><s><blockquote><a><br><hr><pre><code><table><thead><tbody><tr><th><td><figure><figcaption><img><div><span><nav><section><details><summary><time>';
    $clean = strip_tags($html, $allowed);
    $document = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8" ?><div id="cms-root">' . $clean . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $xpath = new DOMXPath($document);
    $allowedClasses = ['cabit-local-transparency', 'cabit-article-table-scroll', 'cabit-article-table', 'cabit-legacy-action-plan', 'cabit-article-service-next', 'cabit-rich-note', 'cabit-rich-cta', 'cabit-rich-columns', 'cabit-rich-button', 'cabit-rich-lead', 'cabit-answer-box', 'cabit-article-toc', 'cabit-article-faq', 'cabit-article-sources', 'cabit-related-guides', 'text-center'];
    foreach ($xpath->query('//*[@*]') ?: [] as $node) {
        $remove = [];
        foreach ($node->attributes as $attribute) {
            $name = strtolower($attribute->name);
            $tag = strtolower($node->nodeName);
            $value = trim($attribute->value);
            $allowedAttribute = false;
            if ($name === 'id' && (($tag === 'div' && $value === 'cms-root') || (in_array($tag, ['h2', 'h3', 'section', 'aside'], true) && preg_match('/^[a-z0-9][a-z0-9-]*$/', $value)))) {
                $allowedAttribute = true;
            } elseif ($tag === 'span' && $name === 'data-cabit-rate') {
                $allowedAttribute = in_array($value, ['ads','website','seo_monthly','shop'], true);
            } elseif ($name === 'style') {
                $styles=[];
                foreach(explode(';',$value) as $declaration){
                    $parts=explode(':',$declaration,2);if(count($parts)!==2)continue;
                    $property=strtolower(trim($parts[0]));$styleValue=strtolower(trim($parts[1]));
                    if(in_array($property,['color','background-color'],true)&&preg_match('/^(?:#[a-f0-9]{3}(?:[a-f0-9]{3})?|rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\))$/D',$styleValue))$styles[]=$property.':'.$styleValue;
                    if($property==='text-align'&&in_array($styleValue,['left','center','right','justify'],true))$styles[]='text-align:'.$styleValue;
                    if($tag==='img'&&$property==='width'&&preg_match('/^(?:[2-9][0-9]|100)%$/D',$styleValue))$styles[]='width:'.$styleValue;
                }
                if($styles){$node->setAttribute('style',implode(';',$styles));$allowedAttribute=true;}
            } elseif ($tag === 'img' && $name === 'data-size' && preg_match('/^(?:[2-9][0-9]|100)$/D',$value)) {
                $allowedAttribute=true;
            } elseif ($name === 'class') {
                $classes = array_values(array_intersect(preg_split('/\s+/', $value) ?: [], $allowedClasses));
                if ($classes) {
                    $node->setAttribute('class', implode(' ', $classes));
                    $allowedAttribute = true;
                }
            } elseif ($tag === 'a' && in_array($name, ['href', 'title', 'target', 'rel'], true)) {
                $allowedAttribute = $name !== 'href' || (bool) preg_match('~^(?:https?://|mailto:|tel:|/|#)~i', $value);
            } elseif ($tag === 'img' && in_array($name, ['src', 'alt', 'title', 'width', 'height', 'loading', 'decoding', 'fetchpriority'], true)) {
                $allowedAttribute = $name !== 'src' || (bool) preg_match('~^(?:https?://|/)~i', $value);
            } elseif ($tag === 'time' && $name === 'datetime') {
                $allowedAttribute = true;
            } elseif (in_array($tag,['td','th'],true) && $name==='colwidth' && preg_match('/^[1-9][0-9]{0,3}(?:,[1-9][0-9]{0,3}){0,19}$/D',$value)) {
                $allowedAttribute = true;
            } elseif (in_array($tag, ['nav', 'section'], true) && $name === 'aria-label') {
                $allowedAttribute = true;
            } elseif (in_array($tag, ['th', 'td'], true) && in_array($name, ['colspan', 'rowspan', 'scope'], true)) {
                $allowedAttribute = true;
            }
            if (!$allowedAttribute) {
                $remove[] = $attribute->name;
            }
        }
        foreach ($remove as $attributeName) {
            $node->removeAttribute($attributeName);
        }
        if (strtolower($node->nodeName) === 'a' && $node->getAttribute('target') === '_blank') {
            $node->setAttribute('rel', 'noopener noreferrer');
        }
        if (strtolower($node->nodeName) === 'img') {
            $node->setAttribute('loading', 'lazy');
            if ($node->getAttribute('alt') === '') {
                $node->setAttribute('alt', '');
            }
        }
    }
    $root = $document->getElementById('cms-root');
    if (!$root) {
        return '';
    }
    $result = '';
    foreach ($root->childNodes as $child) {
        $result .= $document->saveHTML($child);
    }
    return trim($result);
}

function cms_write_file(string $path, string $content): void
{
    $directory = dirname($path);
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Nu pot crea directorul pentru fișier.');
    }
    $lastError = null;
    for ($attempt = 1; $attempt <= 8; $attempt++) {
        $handle = @fopen($path, 'c+b');
        if ($handle === false) {
            $lastError = new RuntimeException('Nu pot deschide fișierul pentru scriere: ' . $path);
            usleep($attempt * 75000);
            continue;
        }
        try {
            if (!flock($handle, LOCK_EX) || !ftruncate($handle, 0) || !rewind($handle)) {
                throw new RuntimeException('Nu pot pregăti fișierul pentru scriere: ' . $path);
            }
            $remaining = $content;
            while ($remaining !== '') {
                $written = fwrite($handle, $remaining);
                if ($written === false || $written === 0) {
                    throw new RuntimeException('Nu pot scrie fișierul: ' . $path);
                }
                $remaining = (string) substr($remaining, $written);
            }
            fflush($handle);
            $lastError = null;
        } catch (RuntimeException $exception) {
            $lastError = $exception;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
        if ($lastError === null) {
            cms_gzip_file($path);
            return;
        }
        usleep($attempt * 75000);
    }
    throw $lastError ?? new RuntimeException('Nu pot scrie fișierul: ' . $path);
}

function cms_gzip_file(string $path): void
{
    if (!is_file($path) || !preg_match('/\.(?:html|xml|json|css|js)$/', $path)) {
        return;
    }
    $content = file_get_contents($path);
    if ($content !== false) {
        file_put_contents($path . '.gz', gzencode($content, 9), LOCK_EX);
    }
}

function cms_relative_asset(?string $path, int $depth = 2): string
{
    if (!$path) {
        return str_repeat('../', $depth) . 'assets/img/hero/hero-3.webp';
    }
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    return str_repeat('../', $depth) . ltrim($path, '/');
}

function cms_asset_image_dimensions(?string $path, array $fallback = [1200, 630]): array
{
    $assetPath = trim((string) $path);
    if ($assetPath !== '' && !preg_match('~^https?://~i', $assetPath)) {
        $dimensions = @getimagesize(CABIT_PUBLIC_ROOT . '/' . ltrim($assetPath, '/'));
        if (is_array($dimensions) && (int) ($dimensions[0] ?? 0) > 0 && (int) ($dimensions[1] ?? 0) > 0) {
            return [(int) $dimensions[0], (int) $dimensions[1]];
        }
    }
    return [(int) ($fallback[0] ?? 1200), (int) ($fallback[1] ?? 630)];
}

function cms_add_local_image_dimensions(string $html): string
{
    $updated = preg_replace_callback('~<img\b[^>]*>~i', static function (array $match): string {
        $tag = (string) $match[0];
        if (preg_match('~\bwidth\s*=~i', $tag) && preg_match('~\bheight\s*=~i', $tag)) {
            return $tag;
        }
        if (!preg_match('~\bsrc\s*=\s*(["\'])(.*?)\1~i', $tag, $sourceMatch)) {
            return $tag;
        }
        $source = html_entity_decode((string) $sourceMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('~^https?://~i', $source)) {
            if (!str_starts_with($source, CABIT_SITE_URL . '/')) {
                return $tag;
            }
            $source = (string) parse_url($source, PHP_URL_PATH);
        }
        $source = preg_replace('~^(?:\.\./)+~', '', $source) ?? $source;
        $source = ltrim($source, '/');
        $localPath = CABIT_PUBLIC_ROOT . '/' . $source;
        if (!is_file($localPath)) {
            return $tag;
        }
        $dimensions = @getimagesize($localPath);
        if (!is_array($dimensions) || (int) ($dimensions[0] ?? 0) < 1 || (int) ($dimensions[1] ?? 0) < 1) {
            return $tag;
        }
        $attributes = '';
        if (!preg_match('~\bwidth\s*=~i', $tag)) {
            $attributes .= ' width="' . (int) $dimensions[0] . '"';
        }
        if (!preg_match('~\bheight\s*=~i', $tag)) {
            $attributes .= ' height="' . (int) $dimensions[1] . '"';
        }
        return preg_replace('~\s*/?>$~', $attributes . '>', $tag, 1) ?? $tag;
    }, $html);
    return $updated ?? $html;
}

function cms_json(array $data): string
{
    return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function cms_article_datetime(string $value): DateTimeImmutable
{
    $timezone = new DateTimeZone('Europe/Bucharest');
    try {
        return (new DateTimeImmutable($value, $timezone))->setTimezone($timezone);
    } catch (Throwable) {
        return new DateTimeImmutable('now', $timezone);
    }
}

function cms_article_date_label(string $value): string
{
    $format = preg_match('/T\d{2}:\d{2}/', $value) ? 'd.m.Y, H:i' : 'd.m.Y';
    return cms_article_datetime($value)->format($format);
}

function cms_google_tag_head(): string
{
    return '<script>window.__cabitGoogleTagLoaded=true;window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","G-QPKXFL2GW9");gtag("config","AW-18343038330");gtag("config","AW-11509007584");gtag("config","AW-11509007584/6OY0CIeMyfsZEOCJ9u8q",{phone_conversion_number:"+40 771 532 949"});window.__cabitLoadGoogleTag=function(){if(window.__cabitGoogleTagRequested)return;window.__cabitGoogleTagRequested=true;var s=document.createElement("script");s.async=true;s.src="https://www.googletagmanager.com/gtag/js?id=AW-18343038330";document.head.appendChild(s)};["pointerdown","keydown","touchstart"].forEach(function(e){window.addEventListener(e,window.__cabitLoadGoogleTag,{once:true,passive:true})});window.addEventListener("load",function(){setTimeout(window.__cabitLoadGoogleTag,5000)},{once:true});window.gtag_report_conversion=function(url){window.__cabitLoadGoogleTag();var done=false;var go=function(){if(!done&&url){done=true;window.location.href=url}};gtag("event","conversion",{send_to:"AW-11509007584/GqVQCOudyvsZEOCJ9u8q",event_callback:go});setTimeout(go,1200);return false};</script>';
}

function cms_google_tag_body(): string
{
    return '';
}

function cms_agent_discovery_head(): string
{
    return '<link rel="alternate" type="text/plain" href="' . CABIT_SITE_URL . '/llms.txt" title="CAB-IT Expert — informații pentru agenți AI">'
        . '<link rel="alternate" type="text/markdown" href="' . CABIT_SITE_URL . '/agents.md" title="CAB-IT Expert — catalog public pentru agenți AI">';
}

function cms_rich_content(string $content): string
{
    $content = trim($content);
    if ($content === '') {
        return '';
    }
    if ($content === strip_tags($content)) {
        return '<p>' . nl2br(cms_e($content)) . '</p>';
    }
    return cms_sanitize_html($content);
}

function cms_related_links(string $heading, array $items, string $label): string
{
    $links = '';
    foreach ($items as [$eyebrow, $title, $url]) {
        $links .= '<a href="' . cms_e($url) . '"><span>' . cms_e($eyebrow) . '</span><strong>' . cms_e($title) . '</strong></a>';
    }
    return '<section class="cabit-content-section is-soft"><div class="container"><div class="cabit-service-section-head"><span class="cabit-eyebrow">Resurse utile</span><h2>' . cms_e($heading) . '</h2></div><nav class="cabit-service-related" aria-label="' . cms_e($label) . '">' . $links . '</nav></div></section>';
}

function cms_article_related(string $slug): string
{
    $maps = [
        'administrare-facebook-instagram-pentru-firme' => [['Serviciu', 'Administrare social media', '/servicii/social-media/'], ['Ghid', 'Cum alegi canalele de promovare', '/blog/promovare-online-romania-canale-potrivite/'], ['Proiect', 'Traffic Restaurant & Lounge', '/portofoliu/traffic-restaurant/']],
        'agenti-ai-pentru-firme' => [['Serviciu', 'Automatizări și agenți AI', '/servicii/integrari-digitale/'], ['Ghid', 'Automatizarea proceselor într-o firmă', '/blog/automatizarea-proceselor-intr-o-firma/'], ['Analiză', 'Audit și analiză digitală', '/servicii/analiza-digitala/']],
        'automatizarea-proceselor-intr-o-firma' => [['Serviciu', 'Automatizări și integrări', '/servicii/integrari-digitale/'], ['Ghid', 'Agenți AI pentru firme', '/blog/agenti-ai-pentru-firme/'], ['Analiză', 'Identifică procesele prioritare', '/servicii/analiza-digitala/']],
        'cat-costa-un-site-web-profesional' => [['Serviciu', 'Creare site web București', '/servicii/creare-site-web/'], ['Ghid', 'Ce trebuie să conțină site-ul unei firme', '/blog/creare-site-web-pentru-firme/'], ['Prețuri', 'Pachete și puncte de pornire', '/preturi/']],
        'creare-magazin-online-functionalitati-cost' => [['Serviciu', 'Creare website și magazin online', '/servicii/creare-site-web/'], ['Ghid', 'Cât costă un site web profesional', '/blog/cat-costa-un-site-web-profesional/'], ['Proiect', 'Magazinul online IFY.ro', '/portofoliu/ify-ro/']],
        'creare-site-web-pentru-firme' => [['Serviciu', 'Creare site web București', '/servicii/creare-site-web/'], ['Ghid', 'Semne că website-ul are nevoie de redesign', '/blog/redesign-website-semne-pierde-clienti/'], ['Proiect', 'Website-ul Nanu Events', '/portofoliu/nanu-events/']],
        'optimizare-seo-pentru-site' => [['Serviciu', 'Servicii SEO București', '/servicii/seo/'], ['Ghid', 'SEO local în București', '/blog/seo-local-bucuresti/'], ['Proiect', 'SEO și Google Ads pentru Bilka Sistem', '/portofoliu/bilka-sistem/']],
        'promovare-online-romania-canale-potrivite' => [['Serviciu', 'Google, Meta și TikTok Ads', '/servicii/reclame-platite/'], ['Ghid', 'SEO sau Google Ads?', '/blog/seo-sau-google-ads/'], ['Proiect', 'Promovarea Traffic Restaurant', '/portofoliu/traffic-restaurant/']],
        'promovare-pe-google-campanii-care-aduc-clienti' => [['Serviciu', 'Administrare Google Ads', '/servicii/reclame-platite/'], ['Ghid', 'SEO sau Google Ads?', '/blog/seo-sau-google-ads/'], ['Proiect', 'Campanii pentru Auto La Domiciliu', '/portofoliu/auto-la-domiciliu/']],
        'redesign-website-semne-pierde-clienti' => [['Serviciu', 'Optimizarea conversiilor', '/servicii/optimizare-conversii/'], ['Serviciu', 'Creare website', '/servicii/creare-site-web/'], ['Ghid', 'Ce trebuie să conțină site-ul unei firme', '/blog/creare-site-web-pentru-firme/']],
        'seo-local-bucuresti' => [['Serviciu', 'SEO local București și Ilfov', '/servicii/seo-local/'], ['Ghid', 'Optimizare SEO pentru site', '/blog/optimizare-seo-pentru-site/'], ['Proiect', 'SEO local pentru Spălătoria Ozana', '/portofoliu/spalatoria-ozana/']],
        'seo-sau-google-ads' => [['Serviciu', 'Optimizare SEO', '/servicii/seo/'], ['Serviciu', 'Administrare Google Ads', '/servicii/reclame-platite/'], ['Proiect', 'SEO și Ads pentru Bilka Sistem', '/portofoliu/bilka-sistem/']],
    ];
    $items = $maps[$slug] ?? [['Servicii', 'Toate serviciile digitale', '/servicii/'], ['Ghiduri', 'Articole de marketing digital', '/blog/'], ['Proiecte', 'Studii de caz CAB-IT', '/portofoliu/']];
    return cms_related_links('Continuă cu următorul pas', $items, 'Articole, servicii și proiecte conexe');
}

function cms_work_related(string $category): string
{
    if (str_contains($category, 'E-commerce')) {
        $items = [['Serviciu', 'Creare magazin online', '/servicii/creare-site-web/'], ['Ghid', 'Funcții și cost pentru un magazin online', '/blog/creare-magazin-online-functionalitati-cost/'], ['Prețuri', 'Pachete pentru website și e-commerce', '/preturi/']];
    } elseif (str_contains($category, 'Website și SEO')) {
        $items = [['Serviciu', 'Creare website', '/servicii/creare-site-web/'], ['Serviciu', 'Optimizare SEO', '/servicii/seo/'], ['Ghid', 'Ce trebuie să conțină site-ul unei firme', '/blog/creare-site-web-pentru-firme/']];
    } elseif (str_contains($category, 'SEO')) {
        $items = [['Serviciu', 'Optimizare SEO', '/servicii/seo/'], ['Serviciu', 'Google și Social Ads', '/servicii/reclame-platite/'], ['Ghid', 'SEO sau Google Ads?', '/blog/seo-sau-google-ads/']];
    } else {
        $items = [['Serviciu', 'Creare website', '/servicii/creare-site-web/'], ['Serviciu', 'Optimizare SEO', '/servicii/seo/'], ['Ghid', 'Ce trebuie să conțină site-ul unei firme', '/blog/creare-site-web-pentru-firme/']];
    }
    return cms_related_links('Servicii și resurse folosite în proiecte similare', $items, 'Servicii și ghiduri conexe proiectului');
}

function cms_article_metadata(array $article): array
{
    $metadata = json_decode((string) ($article['seo_metadata'] ?? '{}'), true);
    return is_array($metadata) ? $metadata : [];
}

function cms_article_has_cover_image(array $article): bool
{
    $path = trim((string) ($article['cover_image'] ?? ''));
    if ($path === '') {
        return false;
    }
    if (preg_match('~^https?://~i', $path)) {
        return true;
    }
    return is_file(CABIT_PUBLIC_ROOT . '/' . ltrim($path, '/'));
}

function cms_article_image_url(array $article): string
{
    if (!cms_article_has_cover_image($article)) {
        return '';
    }
    $path = (string) $article['cover_image'];
    return preg_match('~^https?://~i', $path) ? $path : CABIT_SITE_URL . '/' . ltrim($path, '/');
}

function cms_article_image_dimensions(array $article): array
{
    return cms_asset_image_dimensions((string) ($article['cover_image'] ?? ''));
}

function cms_article_visual_theme(array $article, array $metadata = []): string
{
    $parts = [
        (string) ($article['title'] ?? ''),
        (string) ($metadata['cluster'] ?? ''),
        (string) ($metadata['pillar'] ?? ''),
        (string) ($metadata['primary_keyword'] ?? ''),
        implode(' ', array_map('strval', is_array($metadata['secondary_keywords'] ?? null) ? $metadata['secondary_keywords'] : [])),
    ];
    $text = mb_strtolower(implode(' ', $parts), 'UTF-8');
    if (preg_match('/magazin|e[ -]?commerce|shopify|woocommerce|shopping|checkout|produs/u', $text)) {
        return 'commerce';
    }
    if (preg_match('/seo local|google business|google maps|căutări locale|cautari locale|recenzii locale/u', $text)) {
        return 'local';
    }
    if (preg_match('/google ads|meta ads|facebook ads|tiktok|reclame|promovare online|paid media|performance max/u', $text)) {
        return 'ads';
    }
    if (preg_match('/inteligen|\bai\b|chatbot|automatizare|agent ai|machine learning/u', $text)) {
        return 'ai';
    }
    if (preg_match('/analytics|tracking|măsur|masur|conversi|crm|lead|atribuire|tag manager/u', $text)) {
        return 'analytics';
    }
    if (preg_match('/\bseo\b|search|indexare|cuvinte.cheie|link building|organic/u', $text)) {
        return 'seo';
    }
    if (preg_match('/website|site web|wordpress|web design|ux|ui|landing page|redesign/u', $text)) {
        return 'web';
    }
    return 'strategy';
}

function cms_article_visual_icon(string $theme): string
{
    return match ($theme) {
        'commerce' => '<svg viewBox="0 0 96 72" aria-hidden="true"><path d="M25 24h48l-4 37H29z"/><path d="M36 27c0-11 5-17 12-17s12 6 12 17"/><path d="M37 43h22M48 34v18"/></svg>',
        'local' => '<svg viewBox="0 0 96 72" aria-hidden="true"><path d="M18 58h60M24 58V31l24-13 24 13v27"/><path d="M34 39h8m12 0h8M34 49h8m12 0h8"/><circle cx="69" cy="18" r="9"/><path d="m76 25 8 8"/></svg>',
        'ads' => '<svg viewBox="0 0 96 72" aria-hidden="true"><circle cx="43" cy="36" r="24"/><circle cx="43" cy="36" r="14"/><circle cx="43" cy="36" r="4"/><path d="m61 20 18-10-7 20-11-10Z"/></svg>',
        'ai' => '<svg viewBox="0 0 96 72" aria-hidden="true"><rect x="24" y="15" width="48" height="42" rx="12"/><circle cx="39" cy="35" r="4"/><circle cx="57" cy="35" r="4"/><path d="M37 47h22M48 15V7M18 28h6m48 0h6M18 45h6m48 0h6"/></svg>',
        'analytics' => '<svg viewBox="0 0 96 72" aria-hidden="true"><path d="M18 58h62M24 54V41h12v13m8 0V29h12v25m8 0V17h12v37"/><path d="m24 33 15-10 14 4 22-17"/></svg>',
        'seo' => '<svg viewBox="0 0 96 72" aria-hidden="true"><circle cx="39" cy="32" r="20"/><path d="m54 47 21 17M29 36l8-8 7 6 12-14"/></svg>',
        'web' => '<svg viewBox="0 0 96 72" aria-hidden="true"><rect x="12" y="12" width="62" height="43" rx="7"/><path d="M12 23h62M22 18h1m7 0h1m7 0h1M31 62h24M43 55v7"/><rect x="63" y="31" width="22" height="35" rx="5"/></svg>',
        default => '<svg viewBox="0 0 96 72" aria-hidden="true"><circle cx="24" cy="36" r="8"/><circle cx="48" cy="18" r="8"/><circle cx="72" cy="36" r="8"/><circle cx="48" cy="56" r="8"/><path d="m30 31 12-9m12 0 12 9m0 10-12 11m-12 0L30 41"/></svg>',
    };
}

function cms_article_visual_markup(array $article, array $metadata, int $depth, string $context = 'card'): string
{
    $imageAlt = trim((string) ($metadata['image_alt'] ?? $article['title'] ?? 'Articol CAB-IT'));
    if (cms_article_has_cover_image($article)) {
        [$imageWidth, $imageHeight] = cms_article_image_dimensions($article);
        return '<div class="cabit-article-visual cabit-article-visual--' . cms_e($context) . ' has-image"><img src="' . cms_e(cms_relative_asset((string) $article['cover_image'], $depth)) . '" alt="' . cms_e($imageAlt) . '" width="' . $imageWidth . '" height="' . $imageHeight . '" loading="' . ($context === 'hero' ? 'eager' : 'lazy') . '" decoding="async"></div>';
    }
    $theme = cms_article_visual_theme($article, $metadata);
    $labels = ['commerce' => 'E-commerce', 'local' => 'SEO local', 'ads' => 'Promovare', 'ai' => 'AI & automatizare', 'analytics' => 'Date & conversii', 'seo' => 'SEO', 'web' => 'Web design', 'strategy' => 'Strategie digitală'];
    $label = $labels[$theme] ?? $labels['strategy'];
    return '<div class="cabit-article-visual cabit-article-visual--' . cms_e($context) . ' is-fallback is-theme-' . cms_e($theme) . '" role="img" aria-label="Reprezentare vizuală CAB-IT pentru ' . cms_e((string) ($article['title'] ?? $label)) . '"><span>Ghid CAB-IT</span>' . cms_article_visual_icon($theme) . '<strong>' . cms_e($label) . '</strong><i aria-hidden="true"></i><b aria-hidden="true"></b></div>';
}

function cms_article_card_markup(array $article, int $depth = 1): string
{
    $article = cabit_article_with_editorial_cover($article, CABIT_PUBLIC_ROOT);
    $metadata = cms_article_metadata($article);
    $label = trim((string) ($metadata['cluster'] ?? 'Articol'));
    $label = match (strtolower($label)) {
        'promotion' => 'Promovare online',
        'ai' => 'AI și automatizări',
        'hosting' => 'Hosting',
        default => $label,
    };
    $city = trim((string) ($metadata['city'] ?? ''));
    if ($city !== '' && mb_stripos($label, $city, 0, 'UTF-8') === false) {
        $label .= ' · ' . $city;
    }
    $date = cms_article_date_label((string) $article['date_published']);
    $classes = 'cabit-blog-card' . (cms_article_has_cover_image($article) ? ' has-cover-image' : ' has-fallback-visual');
    $excerpt = str_replace(['**', '__'], '', (string) $article['excerpt']);
    return '<article class="' . $classes . '"><a class="cabit-blog-card__link" href="/blog/' . cms_e($article['slug']) . '/">' . cms_article_visual_markup($article, $metadata, $depth, 'card') . '<div class="cabit-blog-card__body"><div class="cabit-blog-card__meta"><span>' . cms_e($label) . '</span><time datetime="' . cms_e($article['date_published']) . '">' . cms_e($date) . '</time></div><h3>' . cms_e($article['title']) . '</h3><p>' . cms_e($excerpt) . '</p><span class="cabit-text-link">Citește articolul <span aria-hidden="true">→</span></span></div></a></article>';
}

function cms_article_metadata_related(array $metadata): string
{
    $items = [];
    foreach (($metadata['related_articles'] ?? []) as $item) {
        if (!is_array($item) || empty($item['title']) || empty($item['url'])) {
            continue;
        }
        $items[] = [
            (string) ($item['label'] ?? 'Ghid conex'),
            (string) $item['title'],
            (string) $item['url'],
        ];
    }
    return $items ? cms_related_links('Continuă cu ghidurile din același subiect', array_slice($items, 0, 3), 'Ghiduri conexe din același cluster editorial') : '';
}

function cms_recommendation_tokens(string $value): array
{
    $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    $value = strtr($value, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't']);
    $tokens = preg_split('/[^a-z0-9]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $stopWords = ['acest', 'aceasta', 'aceste', 'acesti', 'care', 'cand', 'cum', 'din', 'intr', 'pentru', 'prin', 'sau', 'este', 'sunt', 'unui', 'unei', 'fara', 'ghid', 'romania', '2026'];
    return array_values(array_unique(array_filter($tokens, static fn(string $token): bool => strlen($token) >= 3 && !in_array($token, $stopWords, true))));
}

function cms_article_pillar(array $metadata): array
{
    $context = function_exists('mb_strtolower')
        ? mb_strtolower((string) ($metadata['cluster'] ?? '') . ' ' . (string) ($metadata['primary_keyword'] ?? ''), 'UTF-8')
        : strtolower((string) ($metadata['cluster'] ?? '') . ' ' . (string) ($metadata['primary_keyword'] ?? ''));
    if (preg_match('/seo local|google maps|business profile/u', $context)) {
        return ['/servicii/seo-local/', 'Vezi serviciile de SEO local'];
    }
    if (preg_match('/seo|organic|search|conținut|continut|ai overview|geo|aeo/u', $context)) {
        return ['/servicii/seo/', 'Vezi serviciile SEO'];
    }
    if (preg_match('/google ads|meta ads|tiktok|paid|reclam|promovare/u', $context)) {
        return ['/servicii/reclame-platite/', 'Vezi serviciile de promovare online'];
    }
    if (preg_match('/automatiz|agent ai|crm|tracking|analytics|consent/u', $context)) {
        return ['/servicii/integrari-digitale/', 'Vezi automatizările și integrările digitale'];
    }
    if (preg_match('/website|web design|e-commerce|magazin|shopify|woocommerce|cms|landing|merchant|shopping|catalog|produs|furnizor/u', $context)) {
        return ['/servicii/creare-site-web/', 'Vezi serviciile de web design și creare website'];
    }
    return ['/servicii/', 'Vezi serviciile agenției de marketing online'];
}

function cms_smart_article_recommendations(array $article, array $metadata): string
{
    $statement = cms_db()->prepare('SELECT * FROM articles WHERE id <> ? ORDER BY date_published DESC, created_at DESC, id DESC');
    $statement->execute([(int) $article['id']]);
    $candidates = $statement->fetchAll();
    $cluster = trim((string) ($metadata['cluster'] ?? ''));
    $sourceKeywords = array_values(array_filter(array_merge(
        [(string) ($metadata['primary_keyword'] ?? '')],
        array_map('strval', is_array($metadata['secondary_keywords'] ?? null) ? $metadata['secondary_keywords'] : []),
        array_map('strval', is_array($metadata['queries'] ?? null) ? $metadata['queries'] : []),
        array_map('strval', is_array($metadata['entities'] ?? null) ? $metadata['entities'] : [])
    )));
    $sourceTokens = cms_recommendation_tokens((string) $article['title'] . ' ' . implode(' ', $sourceKeywords));
    $curatedUrls = [];
    foreach (($metadata['related_articles'] ?? []) as $position => $item) {
        if (is_array($item) && !empty($item['url'])) {
            $curatedUrls[(string) parse_url((string) $item['url'], PHP_URL_PATH)] = max(0, 3 - (int) $position);
        }
    }

    $ranked = [];
    foreach ($candidates as $candidate) {
        $candidateMetadata = cms_article_metadata($candidate);
        $candidateCluster = trim((string) ($candidateMetadata['cluster'] ?? ''));
        $candidateKeywords = array_values(array_filter(array_merge(
            [(string) ($candidateMetadata['primary_keyword'] ?? '')],
            array_map('strval', is_array($candidateMetadata['secondary_keywords'] ?? null) ? $candidateMetadata['secondary_keywords'] : []),
            array_map('strval', is_array($candidateMetadata['queries'] ?? null) ? $candidateMetadata['queries'] : []),
            array_map('strval', is_array($candidateMetadata['entities'] ?? null) ? $candidateMetadata['entities'] : [])
        )));
        $candidateTokens = cms_recommendation_tokens((string) $candidate['title'] . ' ' . implode(' ', $candidateKeywords));
        $candidateUrl = '/blog/' . $candidate['slug'] . '/';
        $score = ($cluster !== '' && $cluster === $candidateCluster) ? 60 : 0;
        if (($metadata['city'] ?? '') !== '' && ($metadata['city'] ?? '') === ($candidateMetadata['city'] ?? '')) {
            $score += 120;
        }
        if (($metadata['industry'] ?? '') !== '' && ($metadata['industry'] ?? '') === ($candidateMetadata['industry'] ?? '')) {
            $score += 70;
        }
        if (($metadata['angle'] ?? '') !== '' && ($metadata['angle'] ?? '') === ($candidateMetadata['angle'] ?? '')) {
            $score += 35;
        }
        $score += count(array_intersect($sourceTokens, $candidateTokens)) * 14;
        if (isset($curatedUrls[$candidateUrl])) {
            $score += 180 + ($curatedUrls[$candidateUrl] * 10);
        }
        if ($score <= 0) {
            continue;
        }
        $ranked[] = ['score' => $score, 'article' => $candidate, 'metadata' => $candidateMetadata];
    }

    usort($ranked, static function (array $left, array $right): int {
        return $right['score'] <=> $left['score']
            ?: strcmp((string) $right['article']['date_published'], (string) $left['article']['date_published'])
            ?: ((int) $right['article']['id'] <=> (int) $left['article']['id']);
    });

    $cards = '';
    foreach (array_slice($ranked, 0, 3) as $recommendation) {
        $candidate = cabit_article_with_editorial_cover($recommendation['article'], CABIT_PUBLIC_ROOT);
        $candidateMetadata = cms_article_metadata($candidate);
        $candidateCluster = (string) ($candidateMetadata['cluster'] ?? 'Ghid CAB-IT');
        $cards .= '<a class="cabit-smart-related-card' . (cms_article_has_cover_image($candidate) ? ' has-cover-image' : ' has-fallback-visual') . '" href="/blog/' . cms_e($candidate['slug']) . '/"><figure>' . cms_article_visual_markup($candidate, $candidateMetadata, 2, 'related') . '</figure><span>' . cms_e($candidateCluster) . '</span><strong>' . cms_e($candidate['title']) . '</strong><small>Citește ghidul <b aria-hidden="true">→</b></small></a>';
    }

    if ($cards === '') {
        return cms_article_related((string) $article['slug']);
    }

    [$pillarUrl, $pillarLabel] = cms_article_pillar($metadata);
    return '<section class="cabit-content-section is-soft cabit-smart-related-section"><div class="container"><div class="cabit-service-section-head"><span class="cabit-eyebrow">Recomandări pentru tine</span><h2>Continuă cu ghidurile potrivite întrebării tale</h2><p>Selectate după subiect, intenție și cuvintele-cheie comune cu articolul citit.</p><a class="cabit-smart-related-pillar" href="' . cms_e($pillarUrl) . '">' . cms_e($pillarLabel) . ' <span aria-hidden="true">→</span></a></div><nav class="cabit-smart-related-grid" aria-label="Articole recomandate inteligent">' . $cards . '</nav></div></section>';
}

function cms_article_contact(): string
{
    return '<section class="cabit-article-contact" id="contact-articol" aria-labelledby="contact-articol-title">' .
        '<div><h2 id="contact-articol-title">Discutăm despre proiectul tău?</h2><p>Dacă dorești mai multe informații sau ești interesat de serviciile noastre, nu ezita să ne contactezi.</p></div>' .
        '<div class="cabit-article-contact__actions"><a class="cabit-article-contact__phone" href="tel:+40771532949" data-placement="final"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 16.6v3a2 2 0 0 1-2.2 2 17.6 17.6 0 0 1-7.7-2.7 17 17 0 0 1-5.2-5.2 17.6 17.6 0 0 1-2.7-7.8 2 2 0 0 1 2-2.2h3a2 2 0 0 1 2 1.7l.6 2.9a2 2 0 0 1-.5 2.1L9.1 11.7a14 14 0 0 0 4.1 4.1l1.3-1.2a2 2 0 0 1 2.1-.5l2.8.6a2 2 0 0 1 1.6 1.9Z"/></svg> Sună la 0771 532 949</a><a class="cabit-article-contact__more" href="/contact/">Pagina de contact</a></div></section>';
}

function cms_article_page(array $article): string
{
    $article = cabit_article_with_editorial_cover($article, CABIT_PUBLIC_ROOT);
    $metadata = cms_article_metadata($article);
    $isNews=($metadata['kind']??'')==='news';$namespace=$isNews?'stiri':'blog';$collection=$isNews?'Știri':'Blog';
    $title = cms_e($article['title']);
    // Match the News sitemap, heading and section link. Keep the editor's SEO title in storage.
    $seoTitle = $isNews ? $title : cms_e($article['seo_title']);
    $description = cms_e($article['meta_description']);
    $slug = cms_e($article['slug']);
    $hasImage = cms_article_has_cover_image($article);
    $imageUrl = cms_article_image_url($article);
    [$imageWidth, $imageHeight] = cms_article_image_dimensions($article);
    $imageAlt = (string) ($metadata['image_alt'] ?? $article['title']);
    $cluster = trim((string) ($metadata['cluster'] ?? 'Ghid CAB-IT Expert'));
    $articleUrl = CABIT_SITE_URL . '/'.$namespace.'/' . $article['slug'] . '/';
    $publishedDate = cms_article_date_label((string) $article['date_published']);
    if($isNews)$publishedDate=(new DateTimeImmutable($article['date_published']))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format('d.m.Y · H:i');
    $modifiedIso = cabit_public_revision((string)$article['date_published'], (string)($article['updated_at'] ?? ''));
    $revisionDate = $isNews
        ? (new DateTimeImmutable($modifiedIso))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format('d.m.Y · H:i')
        : cms_article_date_label($modifiedIso);
    $revisionLabel = $modifiedIso === $article['date_published'] ? ''
        : ' · actualizat la <time datetime="' . cms_e($modifiedIso) . '">' . cms_e($revisionDate) . '</time>';
    $keywords = array_values(array_unique(array_filter(array_merge(
        [(string) ($metadata['primary_keyword'] ?? '')],
        array_map('strval', is_array($metadata['secondary_keywords'] ?? null) ? $metadata['secondary_keywords'] : [])
    ))));
    $authorMetadata = is_array($metadata['author'] ?? null) ? $metadata['author'] : [];
    $hasNamedAuthor = trim((string) ($authorMetadata['name'] ?? '')) !== '';
    $authorName = $hasNamedAuthor ? trim((string) $authorMetadata['name']) : 'Echipa CAB-IT Expert';
    $authorRole = trim((string) ($authorMetadata['role'] ?? 'Coordonator editorial CAB-IT Expert'));
    $authorBio = trim((string) ($authorMetadata['bio'] ?? 'Documentează ghiduri despre website-uri, SEO, promovare online și măsurarea rezultatelor pentru firme.'));
    $authorUrl = $hasNamedAuthor && $authorName !== 'Alexie Popescu' ? $articleUrl . '#autor' : CABIT_SITE_URL . '/despre-noi/' . ($hasNamedAuthor ? '#alexie-popescu' : '');
    $authorInitials=implode('',array_map(static fn($part)=>mb_substr($part,0,1),array_slice(preg_split('/\s+/u',$authorName),0,2)));
    $collective = !$hasNamedAuthor || cabit_collective_author($authorName);
    if ($collective) {
        $authorUrl = CABIT_SITE_URL . ($isNews ? '/stiri/politica-editoriala/' : '/despre-noi/');
        $authorRole = 'Redacția CAB-IT Expert';
        $authorBio = 'Echipa verifică informațiile și actualizează materialele când apar schimbări relevante.';
    }
    $authorSchema = $collective
        ? ['@type'=>'Organization', '@id'=>CABIT_SITE_URL.'/#organization', 'name'=>'CAB-IT Expert', 'url'=>CABIT_SITE_URL.'/']
        : ['@type'=>'Person', '@id'=>$authorUrl, 'name'=>$authorName, 'url'=>$authorUrl, 'jobTitle'=>$authorRole];
    preg_match_all('/\p{L}[\p{L}\p{N}’-]*/u', strip_tags((string) $article['content']), $wordMatches);
    $articleSchema = [
        '@type' => $isNews?'NewsArticle':'BlogPosting', '@id' => $articleUrl . '#article', 'headline' => $article['title'],
        'description' => $article['meta_description'], 'url' => $articleUrl,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $articleUrl],
        'datePublished' => $article['date_published'], 'dateModified' => $modifiedIso,
        'author' => $authorSchema,
        'publisher' => ['@type' => 'Organization', '@id' => CABIT_SITE_URL . '/#organization', 'name' => 'CAB-IT Expert', 'url' => CABIT_SITE_URL . '/', 'logo' => ['@type' => 'ImageObject', 'url' => CABIT_SITE_URL . '/assets/img/brand/cab-it-c-symbol-app-v7.png', 'width' => 192, 'height' => 192]],
        'isPartOf' => ['@type' => $isNews?'CollectionPage':'Blog', '@id' => CABIT_SITE_URL . '/'.$namespace.'/'],
        'articleSection' => $cluster,
        'wordCount' => count($wordMatches[0]),
        'inLanguage' => 'ro-RO',
    ];
    if ($hasImage) {
        $articleSchema['image'] = ['@type' => 'ImageObject', '@id' => $articleUrl . '#primaryimage', 'url' => $imageUrl, 'contentUrl' => $imageUrl, 'width' => $imageWidth, 'height' => $imageHeight, 'caption' => $imageAlt];
    }
    if ($keywords) {
        $articleSchema['keywords'] = $keywords;
        $articleSchema['about'] = array_map(static fn(string $keyword): array => ['@type' => 'Thing', 'name' => $keyword], array_slice($keywords, 0, 6));
    }
    if (trim((string) ($metadata['city'] ?? '')) !== '') {
        $articleSchema['spatialCoverage'] = [
            '@type' => 'Place',
            'name' => trim((string) $metadata['city']) . ', România',
        ];
    }
    $schemaGraph = [
        $articleSchema,
        [
            '@type' => 'BreadcrumbList', '@id' => $articleUrl . '#breadcrumb',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Acasă', 'item' => CABIT_SITE_URL . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $collection, 'item' => CABIT_SITE_URL . '/'.$namespace.'/'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $article['title'], 'item' => $articleUrl],
            ],
        ],
    ];
    $faqs = [];
    foreach (($metadata['faqs'] ?? []) as $faq) {
        $question = trim((string) ($faq['q'] ?? ''));
        $answer = trim((string) ($faq['a'] ?? ''));
        if ($question !== '' && $answer !== '') {
            $faqs[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
        }
    }
    if ($faqs) {
        $schemaGraph[] = ['@type' => 'FAQPage', '@id' => $articleUrl . '#faq', 'mainEntity' => $faqs];
    }
    $schema = cms_json(['@context' => 'https://schema.org', '@graph' => $schemaGraph]);
    $authorCard = $hasNamedAuthor
        ? '<section class="cabit-author-card" id="autor"><span class="cabit-author-card__avatar" aria-hidden="true">'.cms_e($authorInitials).'</span><div><span>Autor și revizie editorială</span><h2>' . cms_e($authorName) . '</h2><p><strong>' . cms_e($authorRole) . '.</strong> ' . cms_e($authorBio) . '</p><a href="'.($isNews?'/stiri/politica-editoriala/':'/despre-noi/').'">Despre publicație și metodologia editorială →</a></div></section>'
        : '';
    $related = $isNews?'':cms_smart_article_recommendations($article, $metadata);
    $sources='';if($isNews&&($metadata['show_sources']??true)){$sources='<section class="cabit-content-card news-sources"><h2>Surse și transparență</h2>';if(!empty($metadata['sources'])){$sources.='<ul>';foreach($metadata['sources'] as $source)$sources.='<li><a href="'.cms_e($source).'" target="_blank" rel="noopener noreferrer">'.cms_e(parse_url($source,PHP_URL_HOST)?:$source).'</a></li>';$sources.='</ul>';}$sources.='<p>Publicat de CAB-IT Expert. Pentru corecturi sau clarificări, <a href="/contact/">contactează redacția</a>.</p><a href="/stiri/politica-editoriala/">Politica editorială</a></section>';}
    if ($isNews) {
        $articleSchema['isAccessibleForFree'] = true;
        $articleSchema['mainEntityOfPage']['name'] = $article['title'];
        $articleSchema['publisher']['publishingPrinciples'] = CABIT_SITE_URL.'/stiri/politica-editoriala/';
        if ($collective) {
            $articleSchema['author'] = [
                '@type'=>'Organization', '@id'=>$authorUrl.'#redactie', 'name'=>$authorName,
                'url'=>$authorUrl, 'parentOrganization'=>['@id'=>CABIT_SITE_URL.'/#organization'],
            ];
        }
        if (!empty($metadata['sources'])) $articleSchema['citation']=$metadata['sources'];
    }
    if($isNews){$schemaGraph[0]=$articleSchema;$schema=cms_json(['@context'=>'https://schema.org','@graph'=>$schemaGraph]);}
    $newsMeta = $isNews ? '<meta name="author" content="'.cms_e($authorName).'">'
        .'<meta property="article:section" content="'.cms_e($cluster).'"><meta property="og:locale" content="ro_RO">'
        .'<meta property="og:site_name" content="CAB-IT Expert">' : '';
    $socialImageMeta = $hasImage
        ? '<meta property="og:image" content="' . cms_e($imageUrl) . '"><meta property="og:image:width" content="' . $imageWidth . '"><meta property="og:image:height" content="' . $imageHeight . '"><meta property="og:image:alt" content="' . cms_e($imageAlt) . '"><meta name="twitter:card" content="summary_large_image">'
        : '<meta name="twitter:card" content="summary">';
    return '<!doctype html><html lang="ro-RO"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">' .
        '<title>' . $seoTitle . '</title><meta name="description" content="' . $description . '"><meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">' .
        '<link rel="canonical" href="' . $articleUrl . '"><link rel="alternate" type="application/rss+xml" title="'.($isNews?'Știri':'Blog').' CAB-IT Expert" href="' . CABIT_SITE_URL . ($isNews?'/stiri/feed.xml':'/feed.xml').'">' . cms_agent_discovery_head() . '<meta property="og:type" content="article"><meta property="og:title" content="' . $seoTitle . '"><meta property="og:description" content="' . $description . '"><meta property="og:url" content="' . $articleUrl . '">' . $socialImageMeta . $newsMeta . '<meta property="article:published_time" content="' . cms_e($article['date_published']) . '"><meta property="article:modified_time" content="' . cms_e($modifiedIso) . '">' .
        '<link rel="shortcut icon" type="image/png" href="../../assets/img/brand/cab-it-c-symbol-tab-v7.png"><link rel="icon" type="image/png" sizes="48x48" href="../../assets/img/brand/cab-it-c-symbol-tab-v7.png"><link rel="icon" type="image/png" sizes="192x192" href="../../assets/img/brand/cab-it-c-symbol-app-v7.png"><link rel="apple-touch-icon" sizes="192x192" href="../../assets/img/brand/cab-it-c-symbol-app-v7.png"><link rel="manifest" href="../../site.webmanifest"><link rel="stylesheet" href="../../assets/css/site.min.css?v=20260819-4"><link rel="stylesheet" href="../../assets/css/cabit-next.min.css?v=20260820-1"><link rel="stylesheet" href="../../assets/css/cabit-article.css?v=20261129-author-1" data-cabit-article-style>' . ($isNews?'<link rel="stylesheet" href="/assets/css/news.css?v=20261202-1">':'') . '<script type="application/ld+json">' . $schema . '</script>' . ($isNews?'':cms_google_tag_head()) . '</head><body class="cabit-theme-2026 cabit-page-article cabit-inner-page">' . cms_google_tag_body() .
        '<main><article><nav class="cabit-article-breadcrumb" aria-label="Breadcrumb"><a href="/">Acasă</a><span aria-hidden="true">/</span><a href="/' . $namespace . '/">' . $collection . '</a><span aria-hidden="true">/</span><span>' . $title . '</span></nav><header class="cabit-page-header cabit-editorial-hero"><div class="container"><div><span class="cabit-eyebrow">' . cms_e($cluster) . '</span><h1>' . $title . '</h1><p>' . cms_e($article['excerpt']) . '</p><p class="cabit-article-date">Publicat la <time datetime="' . cms_e($article['date_published']) . '">' . cms_e($publishedDate) . '</time>' . $revisionLabel . ($isNews ? ' · <a rel="author" href="' : ' · scris și revizuit de <a href="') . cms_e(parse_url($authorUrl, PHP_URL_PATH) . (parse_url($authorUrl, PHP_URL_FRAGMENT) ? '#' . parse_url($authorUrl, PHP_URL_FRAGMENT) : '')) . '">' . cms_e($authorName) . '</a></p></div><figure class="' . ($hasImage ? 'has-cover-image' : 'has-fallback-visual') . '">' . cms_article_visual_markup($article, $metadata, 2, 'hero') . '</figure></div></header>' .
        '<section class="cabit-content-section"><div class="container cabit-case-layout"><div><div class="cabit-content-card cabit-article-content">' . $article['content'] . '</div>' . $authorCard . $sources . '</div><aside class="cabit-sticky-aside"><div class="cabit-note"><strong>Ai nevoie de o strategie aplicată?</strong><p>Analizăm obiectivul, website-ul și canalele potrivite afacerii tale.</p><a class="button button-primary" href="/contact/">Hai să discutăm</a></div><a class="cabit-text-link" href="/' . $namespace . '/">← ' . ($isNews?'Toate știrile':'Toate articolele') . '</a></aside></div></section>' . cms_article_contact() . $related . '</article></main>' .
        '<script src="../../assets/js/site-enhancements.js?v=20261128-office-1"></script><script defer src="../../assets/js/cabit-next.min.js?v=20261128-office-1"></script></body></html>';
}

function cms_generate_article(array $article): void
{
    $path = CABIT_PUBLIC_ROOT . '/blog/' . $article['slug'] . '/index.html';
    cms_write_file($path, cms_article_page($article));
}

function cms_work_seo_topics(string $slug): array
{
    return match ($slug) {
        'g-trots-platforma-service-magazin-automatizari' => cms_gtrots_seo_topics(),
        'gshop-app-crm-service' => [
            'aplicație mobilă CRM pentru service',
            'CRM service reparații',
            'aplicație gestiune service',
            'aplicație fișe service și devize',
            'software service reparații',
            'aplicație mobilă vânzări și facturi',
            'aplicație gestiune clienți și încasări',
            'CRM custom România',
            'dezvoltare aplicație mobilă custom',
            'aplicație conectată magazin online',
            'scanare QR fișă client',
            'dashboard încasări și cheltuieli',
            'aplicație service trotinete',
            'PWA pentru administrarea firmei',
        ],
        'gshop-reparatii-trotinete-bucuresti' => [
            'web design service trotinete electrice',
            'SEO reparații trotinete București',
            'service trotinete electrice București și Ilfov',
            'integrare WhatsApp website',
            'formular diagnostic WhatsApp',
            'website service trotinete',
            'SEO local București',
            'reparații Xiaomi Ninebot KuKirin Kugoo',
            'date structurate și conținut semantic',
            'design responsive orientat spre conversie',
        ],
        'reparatii-calculatoare-bucuresti' => [
            'web design servicii IT',
            'SEO reparații calculatoare București',
            'SEO local București și Ilfov',
            'optimizare website pentru sisteme AI',
            'Answer Engine Optimization',
            'Generative Engine Optimization',
            'date structurate și conținut semantic',
            'formular contact WhatsApp',
            'website service calculatoare',
            'mentenanță IT pentru firme',
        ],
        'alin-bughius' => [
            'web design pentru servicii',
            'website cu programări online',
            'CRM personalizat programări',
            'calendar disponibilitate online',
            'evidență financiară CRM',
            'automatizări Excel și rapoarte',
            'integrare WhatsApp',
            'administrare servicii și prețuri',
        ],
        'arra-events-by-monica-trif' => [
            'web design pentru organizator de evenimente',
            'website de prezentare evenimente',
            'galerie foto evenimente',
            'galerie video și autoplay',
            'integrare WhatsApp',
            'formular de contact email și WhatsApp',
            'design responsive premium',
        ],
        default => [],
    };
}

function cms_work_faqs(string $slug): array
{
    return match ($slug) {
        'g-trots-platforma-service-magazin-automatizari' => cms_gtrots_faqs(),
        'gshop-app-crm-service' => [
            ['q' => 'Ce este G-Shop App?', 'a' => 'G-Shop App este o aplicație mobilă CRM instalabilă, realizată pentru administrarea clienților, fișelor de service, devizelor, fișelor de ieșire, vânzărilor, facturilor, încasărilor, cheltuielilor, tehnicienilor și rapoartelor din ecosistemul G-Shop.'],
            ['q' => 'Aplicația este disponibilă public în acest moment?', 'a' => 'Nu o prezentăm ca produs lansat public. Proiectul a ajuns la o versiune funcțională și demonstrabilă, iar clientul a ales să amâne temporar continuarea și lansarea operațională completă.'],
            ['q' => 'Ce documente de service poate administra o aplicație similară?', 'a' => 'Fluxul poate include fișa de intrare, constatarea, devizul, acordul clientului, statusurile intervenției, fișa de ieșire, recomandările, documentele PDF și legătura cu plata sau factura. Structura exactă se stabilește după procesul firmei.'],
            ['q' => 'Poate fi conectată aplicația cu un magazin online?', 'a' => 'Da, dacă platforma magazinului și sistemele implicate oferă metode sigure de integrare. Se stabilesc sursele principale pentru produse, stoc, prețuri, clienți, comenzi și facturi, apoi sincronizarea este implementată și testată controlat.'],
            ['q' => 'Include aplicația gestiunea încasărilor și cheltuielilor?', 'a' => 'Da, dashboardul operațional poate urmări totaluri, bani încasați, venituri în așteptare, cheltuieli și solduri asociate documentelor. Acesta nu înlocuiește contabilitatea oficială sau obligațiile fiscale ale firmei.'],
            ['q' => 'Ce rol are scanarea QR?', 'a' => 'Codul QR permite identificarea rapidă a înregistrării și deschiderea fișei asociate, după autentificarea și autorizarea utilizatorului. Este util în service-uri cu multe echipamente și documente active.'],
            ['q' => 'Aplicația are temă light și dark?', 'a' => 'Da. Interfața are teme light și dark și poate păstra aceeași structură, ierarhie și acțiuni indiferent de preferința vizuală sau de condițiile de utilizare.'],
            ['q' => 'CAB-IT poate realiza o aplicație CRM similară pentru altă firmă?', 'a' => 'Da. CAB-IT poate analiza procesele, documentele, rolurile și integrările unei firme și poate construi etapizat un CRM mobil custom pentru service, vânzări, mentenanță, programări sau alte activități operaționale.'],
            ['q' => 'Cât costă o aplicație mobilă CRM custom?', 'a' => 'Costul depinde de module, utilizatori, roluri, documente, integrări, migrarea datelor, securitate, raportare și suport. O estimare corectă se face după cartografierea proceselor și separarea funcțiilor obligatorii de etapele ulterioare.'],
        ],
        'gshop-reparatii-trotinete-bucuresti' => [
            ['q' => 'Ce servicii a realizat CAB-IT pentru website-ul G-Shop?', 'a' => 'CAB-IT a realizat arhitectura informației, web designul custom și responsive, dezvoltarea, structurarea serviciilor și simptomelor, SEO tehnic și local pentru București și Ilfov, întrebările frecvente, formularul de diagnostic și integrarea directă cu WhatsApp.'],
            ['q' => 'De ce a ales clientul integrarea cu WhatsApp?', 'a' => 'Clientul a optat pentru WhatsApp ca principal canal de continuare a solicitării, astfel încât vizitatorul să poată descrie rapid problema, iar echipa să primească marca, modelul, zona și simptomele într-un mesaj clar și ușor de preluat.'],
            ['q' => 'Cum funcționează formularul de diagnostic conectat la WhatsApp?', 'a' => 'Vizitatorul selectează marca trotinetei, completează modelul, numele, zona și problema observată. La trimitere, website-ul pregătește mesajul cu aceste informații și deschide conversația WhatsApp, fără obligativitatea creării unui cont.'],
            ['q' => 'Cum a fost optimizat website-ul pentru „reparații trotinete București”?', 'a' => 'Serviciile, simptomele, mărcile, procesul de reparație, sectoarele Bucureștiului și zonele din Ilfov sunt organizate semantic. Implementarea include metadata relevante, headinguri clare, legături interne, texte alternative, canonical, sitemap și date structurate.'],
            ['q' => 'Ce tipuri de trotinete și probleme sunt prezentate?', 'a' => 'Website-ul prezintă diagnoză electrică, anvelope și camere, frâne și reglaje, baterii și încărcare, controler și display, revizie completă și mărci precum Xiaomi, Ninebot/Segway, KuKirin și Kugoo. Compatibilitatea exactă este confirmată înaintea intervenției.'],
            ['q' => 'Este garantată o anumită poziție în Google?', 'a' => 'Nu. Nicio poziție fixă nu poate fi garantată, deoarece rezultatele se modifică în timp și diferă după locație și dispozitiv. Website-ul a fost însă construit cu o fundație tehnică, locală și semantică solidă pentru căutările relevante.'],
        ],
        'reparatii-calculatoare-bucuresti' => [
            ['q' => 'Ce servicii a realizat CAB-IT pentru ReparatiiCalculatoare-Bucuresti.ro?', 'a' => 'CAB-IT a realizat strategia, arhitectura informației, web designul custom și responsive, dezvoltarea, conținutul orientat spre intenții locale, SEO tehnic și local, optimizarea pentru înțelegerea de către sisteme AI, galeria, secțiunea de mentenanță și fluxurile de contact prin telefon și WhatsApp.'],
            ['q' => 'Cum a fost optimizat website-ul pentru căutarea „reparații calculatoare București”?', 'a' => 'Serviciile, problemele rezolvate, aria București și Ilfov și întrebările clienților au fost organizate în pagini și secțiuni semantice. Implementarea include titluri și descrieri relevante, legături interne, texte alternative, canonical, date structurate, sitemap XML și conținut local explicit.'],
            ['q' => 'Ce înseamnă optimizarea website-ului pentru recomandări și răspunsuri AI?', 'a' => 'Informația esențială este formulată clar și verificabil: cine oferă serviciul, ce repară, unde intervine, cum se face contactul și ce limitări există. HTML-ul semantic, datele structurate, întrebările frecvente, robots.txt, sitemap.xml și llms.txt ajută sistemele compatibile să descopere și să interpreteze conținutul.'],
            ['q' => 'Este garantată recomandarea website-ului de către toate sistemele AI?', 'a' => 'Nu poate fi garantată recomandarea de către orice motor de căutare sau model AI, deoarece fiecare sistem are propriile surse și reguli. Putem însă verifica accesibilitatea tehnică și putem structura informația astfel încât crawlerele și sistemele compatibile să o înțeleagă corect.'],
            ['q' => 'Website-ul apare pentru căutări relevante despre reparații calculatoare București?', 'a' => 'Da. La verificarea publică din 25 septembrie 2026, domeniul principal și pagina dedicată serviciului au fost identificate în rezultate relevante pentru această intenție. Pozițiile pot varia în timp, după locație, dispozitiv și personalizarea rezultatelor.'],
        ],
        'alin-bughius' => [
            ['q' => 'Se pot face programări direct pe website?', 'a' => 'Da. Vizitatorul alege serviciul, numărul de ședințe, ziua și ora dintre intervalele disponibile, completează datele de contact și trimite cererea direct din AlinBughius.ro.'],
            ['q' => 'Este necesar un abonament la o platformă externă de programări?', 'a' => 'Nu este necesar un abonament separat la o platformă terță pentru agenda online. Sistemul de programări și CRM-ul sunt dezvoltate în ecosistemul propriu al website-ului, alături de costurile tehnice normale de găzduire și mentenanță.'],
            ['q' => 'Ce se poate administra din CRM?', 'a' => 'CRM-ul permite gestionarea programului, disponibilităților, intervalelor blocate, serviciilor, duratelor, tarifelor, programărilor, clienților, calendarului și evidenței financiare.'],
            ['q' => 'Ce automatizări și rapoarte au fost realizate?', 'a' => 'Datele operaționale pot fi transformate în rapoarte detaliate și exporturi Excel pentru programări, servicii și încasări, reducând munca repetitivă și păstrând o evidență ușor de analizat.'],
        ],
        'arra-events-by-monica-trif' => [
            ['q' => 'Ce servicii web au fost realizate pentru ARRA Events?', 'a' => 'Proiectul include web design custom și responsive, arhitectură de conținut, galerie foto și video, videoclipuri autoplay, integrare WhatsApp, formular de contact și optimizarea imaginilor pentru mobil și desktop.'],
            ['q' => 'Website-ul include galerie pentru proiectele de evenimente?', 'a' => 'Da. Portofoliul prezintă decoruri, ceremonii, locații și momente din culise prin galerii foto filtrabile și secțiuni video integrate în experiența paginii.'],
            ['q' => 'Cum poate fi contactată echipa ARRA Events din website?', 'a' => 'Vizitatorii pot folosi formularul de contact, emailul, telefonul sau conversația directă prin WhatsApp, cu puncte de contact amplasate în zonele relevante ale paginii.'],
        ],
        default => [],
    };
}

function cms_case_image_trigger(string $path, string $alt, string $modifier = ''): string
{
    $src = cms_relative_asset($path, 2);
    return '<figure class="cabit-case-feature__media ' . cms_e($modifier) . '"><button class="cabit-gallery__trigger" type="button" data-case-gallery-item data-gallery-src="' . cms_e($src) . '" aria-label="Mărește imaginea: ' . cms_e($alt) . '" aria-haspopup="dialog"><img src="' . cms_e($src) . '" alt="' . cms_e($alt) . '" loading="lazy" decoding="async"><span class="cabit-gallery__zoom-label" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5M8 10.5h5m-2.5-2.5v5"/></svg>Mărește</span></button></figure>';
}

function cms_work_faq_markup(string $slug): string
{
    $faqs = cms_work_faqs($slug);
    if (!$faqs) {
        return '';
    }
    $items = '';
    foreach ($faqs as $faq) {
        $items .= '<details><summary>' . cms_e($faq['q']) . '<span aria-hidden="true">+</span></summary><p>' . cms_e($faq['a']) . '</p></details>';
    }
    return '<section class="cabit-case-faq" aria-labelledby="case-faq-title"><div><span class="cabit-eyebrow">Întrebări despre proiect</span><h2 id="case-faq-title">Funcționalități și implementare</h2><p>Răspunsuri clare despre soluțiile construite și modul în care sunt folosite.</p></div><div class="cabit-case-faq__items">' . $items . '</div></section>';
}

function cms_work_detail_sections(array $work): string
{
    $slug = (string) ($work['slug'] ?? '');
    if ($slug === 'g-trots-platforma-service-magazin-automatizari') {
        return cms_gtrots_detail_sections();
    }

    if ($slug === 'gshop-app-crm-service') {
        return cms_gshop_app_detail_sections();
    }

    if ($slug === 'gshop-reparatii-trotinete-bucuresti') {
        $servicesImage = cms_case_image_trigger('/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-02-servicii.webp', 'Structură de servicii pentru website-ul G-Shop Reparații Trotinete București');
        $symptomsImage = cms_case_image_trigger('/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-03-simptome.webp', 'Navigare după simptome pentru alegerea reparației unei trotinete electrice');
        $whatsappImage = cms_case_image_trigger('/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-08-formular-whatsapp.webp', 'Formular de diagnostic ales de client și integrat direct cu WhatsApp');
        $localImage = cms_case_image_trigger('/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-05-zone.webp', 'Pagină optimizată SEO local pentru reparații trotinete în București și Ilfov');
        $faqImage = cms_case_image_trigger('/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-07-faq.webp', 'Întrebări frecvente despre service și reparații de trotinete electrice');
        return '<section class="cabit-case-deep-dive is-gshop"><div class="container"><header class="cabit-case-intro"><span class="cabit-eyebrow">Web design · SEO local · WhatsApp</span><h2>Un website de service construit în jurul problemei și al conversației</h2><p>Pentru <strong>G-Shop</strong> am transformat serviciile de reparații pentru trotinete electrice într-un traseu digital simplu: vizitatorul recunoaște simptomul, înțelege intervenția, verifică zona și trimite detaliile fără să caute informațiile de contact în mai multe locuri.</p><p>Arhitectura combină designul custom cu SEO local pentru <strong>reparații trotinete București</strong>, conținut tehnic explicat clar și puncte de conversie distribuite după fiecare etapă importantă.</p><strong class="cabit-case-key-message">Clientul a optat pentru integrarea cu WhatsApp, iar întregul flux de diagnostic a fost construit astfel încât informațiile din formular să continue direct într-o conversație utilă.</strong></header>' .
            '<article class="cabit-case-feature">' . $servicesImage . '<div class="cabit-case-feature__copy"><span>01 · Web design pentru service</span><h2>O identitate tehnică modernă, fără aspect de șablon generic</h2><p>Am creat o interfață custom în albastru și bleumarin, cu ierarhii puternice, carduri clare și o prezentare coerentă pe desktop și telefon. Hero-ul explică imediat serviciul, aria București–Ilfov și canalele de contact.</p><ul><li>diagnoză electrică;</li><li>anvelope și camere;</li><li>frâne și reglaje;</li><li>baterii și încărcare;</li><li>controler și display;</li><li>revizie completă.</li></ul><p>Fiecare categorie conduce către explicație, simptome și contact, astfel încât designul să susțină decizia, nu doar prezentarea vizuală.</p></div></article>' .
            '<article class="cabit-case-feature is-reverse">' . $symptomsImage . '<div class="cabit-case-feature__copy"><span>02 · Arhitectură după simptom</span><h2>Utilizatorul nu trebuie să știe denumirea tehnică a defecțiunii</h2><p>Mulți clienți știu doar că trotineta nu pornește, nu se încarcă, afișează o eroare, pierde aer sau frânează incorect. De aceea, website-ul oferă două trasee complementare: alegerea serviciului și alegerea după simptom.</p><p>Această structură ajută atât experiența utilizatorului, cât și SEO-ul: fiecare problemă este asociată explicit cu serviciul potrivit, cu explicații accesibile și cu următorul pas recomandat.</p></div></article>' .
            '<article class="cabit-case-feature">' . $whatsappImage . '<div class="cabit-case-feature__copy"><span>03 · Integrare WhatsApp aleasă de client</span><h2>Formularul pregătește conversația, nu doar colectează date</h2><p>Clientul a ales WhatsApp drept canal principal pentru solicitările pornite din website. Am construit un formular de diagnostic care cere numai informațiile utile pentru prima evaluare: marca trotinetei, modelul, numele, zona și problema observată.</p><p>La trimitere, răspunsurile sunt transformate într-un mesaj precompletat și conversația se deschide în WhatsApp. Astfel, echipa primește contextul de la început, iar vizitatorul nu este obligat să creeze un cont sau să copieze manual detaliile.</p><ul><li>butoane WhatsApp în hero și în serviciile relevante;</li><li>întrebări rapide din secțiunile de diagnoză;</li><li>formular complet pentru solicitările care necesită context;</li><li>CTA WhatsApp în zona finală și în footer.</li></ul></div></article>' .
            '<article class="cabit-case-feature is-reverse">' . $localImage . '<div class="cabit-case-feature__copy"><span>04 · SEO local București și Ilfov</span><h2>Serviciile și aria geografică sunt definite fără ambiguitate</h2><p>Website-ul explică explicit că G-Shop deservește Bucureștiul și localități din Ilfov. Sectoarele și zonele sunt integrate în arhitectura informației, nu adăugate ca o listă izolată de cuvinte cheie.</p><ul><li>titlu și descriere relevante pentru intenția locală;</li><li>headinguri semantice pentru servicii, simptome, proces, mărci și zone;</li><li>canonical, sitemap XML, robots.txt și date structurate;</li><li>texte alternative descriptive pentru capturi și elemente vizuale;</li><li>legături interne între problemă, serviciu, zonă, FAQ și contact.</li></ul><p>Structura oferă motoarelor de căutare un context coerent despre entitate, serviciu și localitate, fără promisiuni de poziție fixă.</p></div></article>' .
            '<article class="cabit-case-feature">' . $faqImage . '<div class="cabit-case-feature__copy"><span>05 · Încredere și claritate</span><h2>Procesul, mărcile și întrebările frecvente reduc incertitudinea</h2><p>Înainte să contacteze service-ul, vizitatorul poate vedea cum se stabilește costul, cât poate dura o reparație, în ce zone se lucrează și pentru ce mărci se verifică piesele compatibile.</p><p>FAQ-ul este util atât comercial, cât și semantic: răspunde întrebărilor reale despre Xiaomi, Ninebot/Segway, KuKirin, Kugoo, frâne, anvelope, baterii și diagnostic. Răspunsurile sunt marcate și în datele structurate ale paginii.</p></div></article>' .
            '<section class="cabit-case-capabilities" aria-labelledby="gshop-capabilities-title"><header><span class="cabit-eyebrow">Soluția implementată</span><h2 id="gshop-capabilities-title">Design, SEO local și WhatsApp într-un singur traseu</h2></header><div class="cabit-case-capabilities__grid"><article><b>Design custom responsive</b><p>Interfață tehnică, modernă și ușor de folosit pe telefon sau desktop.</p></article><article><b>SEO local</b><p>Arhitectură pentru reparații trotinete electrice în București și Ilfov.</p></article><article><b>WhatsApp integrat</b><p>Canalul ales de client este prezent în momentele cu intenție ridicată.</p></article><article><b>Formular de diagnostic</b><p>Marca, modelul, zona și simptomele devin automat un mesaj structurat.</p></article><article><b>Navigare după simptom</b><p>Utilizatorul ajunge la serviciu fără să cunoască diagnosticul tehnic.</p></article><article><b>FAQ și date structurate</b><p>Răspunsuri clare pentru oameni, motoare de căutare și sisteme compatibile.</p></article></div></section>' . cms_work_faq_markup($slug) . '</div></section>';
    }

    if ($slug === 'reparatii-calculatoare-bucuresti') {
        $designImage = cms_case_image_trigger('/assets/img/case-studies/reparatii-calculatoare-bucuresti-02-servicii.webp', 'Design custom și structură de servicii pentru website-ul Reparații Calculatoare București');
        $seoImage = cms_case_image_trigger('/assets/img/case-studies/reparatii-calculatoare-bucuresti-09-zone-costuri.webp', 'Pagină optimizată SEO local pentru reparații calculatoare în București și Ilfov');
        $aiImage = cms_case_image_trigger('/assets/img/case-studies/reparatii-calculatoare-bucuresti-04-asistenta-ai.webp', 'Conținut explicativ pregătit pentru utilizatori, motoare de căutare și sisteme AI');
        $contactImage = cms_case_image_trigger('/assets/img/case-studies/reparatii-calculatoare-bucuresti-11-contact-whatsapp.webp', 'Formular de contact care pregătește automat un mesaj WhatsApp relevant');
        $maintenanceImage = cms_case_image_trigger('/assets/img/case-studies/reparatii-calculatoare-bucuresti-10-contracte-mentenanta.webp', 'Pachete de mentenanță IT prezentate pentru firme și instituții din București');
        return '<section class="cabit-case-deep-dive is-repairs"><div class="container"><header class="cabit-case-intro"><span class="cabit-eyebrow">Web design · SEO local · AI discoverability</span><h2>Un website construit să fie găsit, înțeles și folosit imediat</h2><p>Pentru <strong>ReparatiiCalculatoare-Bucuresti.ro</strong> am legat trei obiective într-o singură experiență: un design modern care inspiră încredere, o arhitectură SEO locală pentru servicii tehnice și o structură de conținut ușor de interpretat de motoare de căutare și sisteme AI.</p><p>O persoană care caută ajutor nu trebuie să cunoască termenii tehnici. Website-ul pornește de la simptome — calculatorul nu pornește, merge greu, se încălzește sau afișează erori — și conduce vizitatorul către serviciul, zona și metoda de contact potrivite.</p><strong class="cabit-case-key-message">La verificarea publică din 25 septembrie 2026, domeniul principal și pagina dedicată serviciului au fost identificate în rezultate relevante pentru „reparații calculatoare București”.</strong></header>' .
            '<article class="cabit-case-feature">' . $designImage . '<div class="cabit-case-feature__copy"><span>01 · Web design custom</span><h2>Design tehnic, modern și orientat spre o problemă reală</h2><p>Interfața folosește o identitate vizuală coerentă, contrast puternic, ierarhii clare și componente care se adaptează de la desktop la telefon. Am evitat aspectul de catalog generic și am construit fiecare secțiune în jurul unei decizii pe care vizitatorul trebuie să o poată lua repede.</p><ul><li>hero cu serviciul, aria geografică și contactul imediat;</li><li>navigare după simptome și tipuri de intervenție;</li><li>pagini și carduri pentru reparații PC, laptopuri, upgrade, Windows, viruși și curățare;</li><li>galerie cu lucrări reale și dovezi vizuale;</li><li>zone, costuri, proces, întrebări frecvente și mentenanță B2B.</li></ul><p>Designul nu este doar decorativ: reduce ambiguitatea și păstrează apelul sau WhatsApp-ul ca următor pas vizibil.</p></div></article>' .
            '<article class="cabit-case-feature is-reverse">' . $seoImage . '<div class="cabit-case-feature__copy"><span>02 · SEO local București</span><h2>Arhitectură construită pentru serviciu, problemă și localitate</h2><p>Optimizarea SEO pornește de la felul în care caută oamenii, nu de la repetarea artificială a unei expresii. Am separat intențiile comerciale și informaționale și am definit explicit serviciile, problemele, sectoarele Bucureștiului și zonele deservite din Ilfov.</p><ul><li>titluri și descrieri unice pentru paginile importante;</li><li>headinguri semantice și conținut orientat spre răspuns;</li><li>legături interne între servicii, proces, zone și contact;</li><li>texte alternative descriptive pentru imaginile proiectului;</li><li>canonical, sitemap XML, robots.txt și date structurate JSON-LD;</li><li>secțiuni FAQ care răspund întrebărilor înainte de apel.</li></ul><p>Rezultatul este un website în care crawlerul poate asocia clar entitatea, serviciile și aria locală, iar utilizatorul ajunge la informația relevantă fără pagini artificiale sau texte umplute cu expresii.</p></div></article>' .
            '<article class="cabit-case-feature">' . $aiImage . '<div class="cabit-case-feature__copy"><span>03 · Optimizare pentru sisteme AI</span><h2>Informație explicită, verificabilă și ușor de extras</h2><p>Optimizarea pentru recomandări AI — numită uneori AEO sau GEO — nu înseamnă o etichetă magică. Înseamnă ca informația principală să poată fi descoperită și interpretată fără presupuneri: cine oferă serviciul, ce probleme rezolvă, unde se deplasează, cum este verificată recomandarea și cum poate fi contactat.</p><p>Website-ul publică HTML semantic, date structurate, răspunsuri clare, sitemap și un <strong>fișier llms.txt</strong> dedicat. În același timp, secțiunea „Asistență AI” păstrează delimitarea corectă dintre orientarea primită de la un model și verificarea făcută de un tehnician real.</p><p>Aceste semnale ajută motoarele și sistemele compatibile să înțeleagă conținutul. Nu prezentăm însă ca certitudine recomandarea de către „toți boții” sau o poziție permanentă, fiindcă aceste rezultate depind de platformă, context și actualizările algoritmilor.</p></div></article>' .
            '<article class="cabit-case-feature is-reverse">' . $contactImage . '<div class="cabit-case-feature__copy"><span>04 · Conversie prin WhatsApp</span><h2>Vizitatorul descrie problema, iar mesajul ajunge structurat</h2><p>Formularul nu obligă utilizatorul să creeze un cont și nu salvează inutil datele. El colectează informațiile care ajută prima evaluare — nume, telefon opțional, serviciu, zonă și simptome — apoi pregătește automat mesajul pentru WhatsApp.</p><p>Apelul direct și WhatsApp-ul apar în punctele în care vizitatorul are deja context: după servicii, proces, zone, costuri și întrebări frecvente. Astfel, designul și SEO-ul sunt conectate la o acțiune comercială măsurabilă, nu se opresc la afișări sau trafic.</p></div></article>' .
            '<article class="cabit-case-feature">' . $maintenanceImage . '<div class="cabit-case-feature__copy"><span>05 · Extindere B2B</span><h2>Același website susține intervențiile individuale și contractele de mentenanță</h2><p>Am creat o zonă distinctă pentru companii și instituții care au nevoie de suport recurent. Pachetele prezintă transparent nivelul de asistență, mentenanța preventivă, intervențiile prioritare și raportarea tehnică.</p><p>Această separare permite website-ului să răspundă atât căutărilor urgente ale unui utilizator casnic, cât și intențiilor B2B despre <strong>mentenanță calculatoare și suport IT în București</strong>, fără să amestece cele două trasee.</p></div></article>' .
            '<section class="cabit-case-capabilities" aria-labelledby="repairs-capabilities-title"><header><span class="cabit-eyebrow">Soluția completă</span><h2 id="repairs-capabilities-title">Elementele care susțin vizibilitatea și solicitările</h2></header><div class="cabit-case-capabilities__grid"><article><b>Design responsive custom</b><p>Experiență coerentă pe telefon și desktop, construită special pentru serviciile tehnice.</p></article><article><b>SEO tehnic și local</b><p>Metadata, canonical, sitemap, robots, schema și arhitectură pentru București și Ilfov.</p></article><article><b>Optimizare AEO/GEO</b><p>Răspunsuri explicite, entități clare, FAQ semantic și llms.txt pentru sisteme compatibile.</p></article><article><b>WhatsApp precompletat</b><p>Datele din formular sunt transformate într-un mesaj clar pentru prima discuție.</p></article><article><b>Galerie cu lucrări</b><p>Dovezi vizuale pentru diagnosticări, curățări, upgrade-uri și configurări realizate.</p></article><article><b>Contracte de mentenanță</b><p>Ofertă separată pentru firme, instituții, cabinete, școli și organizații.</p></article></div></section>' . cms_work_faq_markup($slug) . '</div></section>';
    }

    if ($slug === 'alin-bughius') {
        $bookingImage = cms_case_image_trigger('/assets/img/case-studies/alin-bughius-10-calendar-programari.webp', 'Interfață mobilă pentru programări online, disponibilitate și calcularea costului pe AlinBughius.ro', 'is-portrait');
        $crmImage = cms_case_image_trigger('/assets/img/case-studies/alin-bughius-09-crm-admin.webp', 'Panou CRM personalizat pentru administrarea programărilor, calendarului și serviciilor Alin Bughius');
        $servicesImage = cms_case_image_trigger('/assets/img/case-studies/alin-bughius-04-servicii-preturi.webp', 'Website modern cu servicii de masaj, durate, beneficii și prețuri administrabile');
        return '<section class="cabit-case-deep-dive"><div class="container"><header class="cabit-case-intro"><span class="cabit-eyebrow">Website + aplicație de business</span><h2>Un website care prezintă serviciile și administrează activitatea</h2><p>AlinBughius.ro nu este doar un website de prezentare. Am conectat experiența publică, programările și administrarea într-un sistem construit pentru modul real de lucru al clientului. Soluția combină <a href="/servicii/creare-site-web/">web design și dezvoltare custom</a> cu un <a href="/servicii/integrari-digitale/">CRM personalizat și automatizări</a>, astfel încât informația să circule din formularul vizitatorului direct în agenda de lucru.</p><strong class="cabit-case-key-message">Programările se fac direct pe website, fără dependența de o platformă terță și fără abonamentul separat al unei aplicații de booking.</strong></header>' .
            '<article class="cabit-case-feature">' . $bookingImage . '<div class="cabit-case-feature__copy"><span>01 · Programări online</span><h2>Clientul vede disponibilitatea și își alege singur momentul potrivit</h2><p>Fluxul de programare a fost construit pentru telefon, acolo unde ajung cei mai mulți utilizatori. Calendarul afișează numai intervalele disponibile și se actualizează pe baza programului configurat în zona de administrare.</p><ol><li>alegerea serviciului și a numărului de ședințe;</li><li>selectarea zilei și orei dintre intervalele libere;</li><li>calcularea automată a duratei și costului;</li><li>completarea datelor de contact și a zonei deplasării;</li><li>înregistrarea cererii și trimiterea confirmării.</li></ol><p>Rezultatul este o experiență de <strong>programare online direct din website</strong>, fără redirecționarea clientului către un catalog sau un cont găzduit de alt furnizor.</p></div></article>' .
            '<article class="cabit-case-feature is-reverse">' . $crmImage . '<div class="cabit-case-feature__copy"><span>02 · CRM personalizat</span><h2>Program, servicii, costuri și calendar într-un singur panou</h2><p>CRM-ul a fost proiectat special pentru activitatea de masaj la domiciliu. Din zona securizată se configurează programul de lucru, zilele indisponibile și intervalele blocate, iar modificările se reflectă în calendarul public.</p><ul><li>administrarea programărilor și statusurilor;</li><li>evidența clienților și istoricul solicitărilor;</li><li>calendar zilnic, săptămânal și lunar;</li><li>configurarea serviciilor, duratelor și tarifelor;</li><li>calcularea costurilor direct online;</li><li>evidența încasărilor și a sumelor asociate programărilor.</li></ul><p>Controlul rămâne la proprietarul afacerii: logica și datele sunt în sistemul propriu, iar funcțiile pot fi extinse fără limitările unui plan standard de abonament.</p></div></article>' .
            '<article class="cabit-case-feature">' . $servicesImage . '<div class="cabit-case-feature__copy"><span>03 · Website orientat spre conversie</span><h2>Serviciile și prețurile sunt clare înainte de programare</h2><p>Am transformat oferta într-un catalog ușor de parcurs, cu beneficii, durată și preț pentru fiecare tip de masaj. Administratorul poate actualiza serviciile și costurile, iar vizitatorul pornește programarea exact din serviciul ales.</p><p>Designul responsive, recenziile, prezentarea certificărilor, galeria și videoclipurile autoplay construiesc încredere, în timp ce butoanele către programare și WhatsApp păstrează permanent următorul pas la îndemână.</p><p>Structura semantică și conținutul au fost pregătite pentru căutări relevante despre servicii de masaj, programări online și experiența specialistului.</p></div></article>' .
            '<section class="cabit-case-capabilities" aria-labelledby="alin-capabilities-title"><header><span class="cabit-eyebrow">Automatizări și control</span><h2 id="alin-capabilities-title">CRM-ul reduce munca repetitivă și produce informație utilizabilă</h2></header><div class="cabit-case-capabilities__grid"><article><b>Calendar propriu</b><p>Disponibilitățile publice sunt generate din program, servicii, durate și intervale blocate.</p></article><article><b>Evidență financiară</b><p>Programările și sumele sunt urmărite într-o structură unitară, ușor de verificat.</p></article><article><b>Automatizări Excel</b><p>Exporturi și rapoarte detaliate pentru programări, servicii și încasări, pregătite pentru analiză.</p></article><article><b>Costuri calculate online</b><p>Prețul se actualizează după serviciu și numărul de ședințe, înainte de trimiterea cererii.</p></article><article><b>WhatsApp și email</b><p>Formularele și punctele de contact continuă conversația pe canalul preferat de vizitator.</p></article><article><b>Conținut multimedia</b><p>Galeria și videoclipurile cu autoplay prezintă serviciul într-o experiență modernă și rapidă.</p></article></div></section>' . cms_work_faq_markup($slug) . '</div></section>';
    }

    if ($slug === 'arra-events-by-monica-trif') {
        $portfolioImage = cms_case_image_trigger('/assets/img/case-studies/arra-events-11-galerie.webp', 'Galerie foto filtrabilă pentru portofoliul de organizare evenimente ARRA Events');
        $videoImage = cms_case_image_trigger('/assets/img/case-studies/arra-events-12-video-gallery.webp', 'Galerie video cu redare automată pentru momentele organizate de ARRA Events');
        $contactImage = cms_case_image_trigger('/assets/img/case-studies/arra-events-13-contact.webp', 'Formular de contact prin email și WhatsApp pentru solicitări de organizare evenimente');
        return '<section class="cabit-case-deep-dive is-arra"><div class="container"><header class="cabit-case-intro"><span class="cabit-eyebrow">Web design pentru evenimente</span><h2>Un portofoliu digital care transformă atmosfera în solicitări</h2><p>Pentru ARRA Events by Monica Trif am creat un <strong>website de prezentare pentru organizare de evenimente</strong> în care fotografia, filmul și povestea brandului au roluri clare. Proiectul combină <a href="/servicii/creare-site-web/">web design custom</a>, navigare responsive și puncte de conversie prin formular, email și WhatsApp.</p><p>Arhitectura paginii conduce vizitatorul de la promisiunea brandului către servicii, locații, portofoliu, procesul de lucru și contact, fără să rupă experiența vizuală premium.</p></header>' .
            '<article class="cabit-case-feature">' . $portfolioImage . '<div class="cabit-case-feature__copy"><span>01 · Galerie foto</span><h2>Portofoliu de evenimente organizat pe povești vizuale</h2><p>Galeria a fost gândită pentru fotografii cu formate și atmosfere diferite. Filtrele separă nunțile, cererile în căsătorie, evenimentele private, decorurile și ceremoniile, astfel încât fiecare vizitator să ajungă rapid la proiectele relevante.</p><p>Imaginile sunt optimizate pentru încărcare și afișare responsive, au texte alternative descriptive și pot fi deschise într-un viewer dedicat, cu zoom din rotiță pe desktop și pinch-to-zoom pe telefon.</p></div></article>' .
            '<article class="cabit-case-feature is-reverse">' . $videoImage . '<div class="cabit-case-feature__copy"><span>02 · Video autoplay</span><h2>Momentele în mișcare completează portofoliul foto</h2><p>Videoclipurile verticale sunt integrate în secțiuni editoriale și într-o galerie video separată. Redarea automată controlată păstrează ritmul paginii, iar prezentarea vizuală arată atât rezultatul final, cât și pregătirile din culise.</p><p>Am urmărit o experiență fluentă pe mobil și desktop, cu elemente multimedia care susțin povestea serviciilor fără să ascundă navigarea sau acțiunile de contact.</p></div></article>' .
            '<article class="cabit-case-feature">' . $contactImage . '<div class="cabit-case-feature__copy"><span>03 · Conversie și contact</span><h2>Formular de contact, email și integrare WhatsApp</h2><p>Formularul cere informațiile utile pentru prima discuție: nume, telefon, email, tipul evenimentului, data estimată, locația, numărul de invitați și detaliile importante. Mesajul poate continua prin WhatsApp, reducând pașii dintre inspirație și conversație.</p><p>Butoanele de contact sunt distribuite în momentele potrivite ale paginii, iar informațiile despre telefon, email și social media rămân ușor de găsit în footer.</p></div></article>' .
            '<section class="cabit-case-capabilities" aria-labelledby="arra-capabilities-title"><header><span class="cabit-eyebrow">Soluțiile implementate</span><h2 id="arra-capabilities-title">Website modern, construit pentru portofoliu și contact</h2></header><div class="cabit-case-capabilities__grid"><article><b>Design custom responsive</b><p>Direcție vizuală elegantă, adaptată identității ARRA și tuturor dimensiunilor de ecran.</p></article><article><b>Galerie foto filtrabilă</b><p>Portofoliu pentru nunți, decoruri, ceremonii și evenimente private.</p></article><article><b>Galerie video</b><p>Videoclipuri autoplay și momente din culise integrate în povestea paginii.</p></article><article><b>Integrare WhatsApp</b><p>Conversație directă din punctele importante ale traseului vizitatorului.</p></article><article><b>Formular prin email</b><p>Date structurate pentru o solicitare completă și un răspuns mai rapid.</p></article><article><b>Fundație SEO</b><p>Headinguri semantice, metadata, alt-uri descriptive, imagini optimizate și legături interne relevante.</p></article></div></section>' . cms_work_faq_markup($slug) . '</div></section>';
    }

    return '';
}

function cms_work_lastmod(array $work): string
{
    $evidence = cms_project_case_evidence((string) $work['slug']);
    $previous = max(substr((string) $work['updated_at'], 0, 10), CABIT_SEO_RELEASE_DATE, $evidence['updated'] ?? '');
    return cabit_decision_revision('/portofoliu/'.$work['slug'].'/', $previous);
}

function cms_work_page(PDO $pdo, array $work): string
{
    $work = cms_portfolio_effective($pdo, $work);
    $slug = (string) $work['slug'];
    $workUrl = CABIT_SITE_URL . '/portofoliu/' . $slug . '/';
    $workCategories = cms_work_categories($pdo, (int) $work['id']);
    $workCategoryLabel = cms_work_category_label($work, $workCategories);
    $images = $work['gallery'] ?? cms_work_images($pdo, (int) $work['id']);
    $allImages = [];
    if (!empty($work['cover_image'])) {
        $allImages[] = ['path' => $work['cover_image'], 'alt_text' => $work['title']];
    }
    foreach ($images as $image) {
        if (!in_array($image['path'], array_column($allImages, 'path'), true)) {
            $allImages[] = $image;
        }
    }
    $gallery = '';
    $imageUrls = [];
    $imageObjects = [];
    foreach ($allImages as $imageIndex => $image) {
        $galleryAlt = (string) ($image['alt_text'] ?: $work['title']);
        $gallerySrc = cms_relative_asset($image['path'], 2);
        [$galleryWidth, $galleryHeight] = cms_asset_image_dimensions((string) $image['path']);
        $galleryUrl = str_starts_with((string) $image['path'], 'http')
            ? (string) $image['path']
            : CABIT_SITE_URL . '/' . ltrim((string) $image['path'], '/');
        $imageId = $workUrl . '#image-' . ($imageIndex + 1);
        $imageUrls[] = $galleryUrl;
        $imageObjects[] = [
            '@type' => 'ImageObject',
            '@id' => $imageId,
            'url' => $galleryUrl,
            'contentUrl' => $galleryUrl,
            'width' => $galleryWidth,
            'height' => $galleryHeight,
            'caption' => $galleryAlt,
            'representativeOfPage' => $imageIndex === 0,
        ];
        $gallery .= '<figure class="cabit-gallery__item"><button class="cabit-gallery__trigger" type="button" data-case-gallery-item data-gallery-src="' . cms_e($gallerySrc) . '" aria-label="Mărește imaginea: ' . cms_e($galleryAlt) . '" aria-haspopup="dialog"><img src="' . cms_e($gallerySrc) . '" alt="' . cms_e($galleryAlt) . '" width="' . $galleryWidth . '" height="' . $galleryHeight . '" loading="lazy" decoding="async"><span class="cabit-gallery__zoom-label" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5M8 10.5h5m-2.5-2.5v5"/></svg>Mărește</span></button></figure>';
    }
    $topics = cms_portfolio_topics($work);
    $faqs = cms_work_faqs($slug);
    $imageReferences = array_map(static fn(array $image): array => ['@id' => $image['@id']], $imageObjects);
    $creativeWork = [
        '@type' => 'CreativeWork', '@id' => $workUrl . '#case-study', 'name' => $work['title'], 'headline' => $work['seo_title'],
        'description' => $work['meta_description'], 'url' => $workUrl, 'mainEntityOfPage' => ['@id' => $workUrl . '#webpage'],
        'dateCreated' => $work['date_added'], 'dateModified' => cms_work_lastmod($work), 'creator' => ['@id' => CABIT_SITE_URL . '/#organization'],
        'publisher' => ['@id' => CABIT_SITE_URL . '/#organization'],
        'image' => $imageReferences, 'genre' => 'Studiu de caz', 'inLanguage' => 'ro-RO',
    ];
    if (in_array($slug, ['gshop-app-crm-service', 'g-trots-platforma-service-magazin-automatizari'], true)) {
        $creativeWork['@type'] = ['CreativeWork', 'SoftwareApplication'];
        $creativeWork['applicationCategory'] = 'BusinessApplication';
        $creativeWork['featureList'] = cms_work_seo_topics($slug);
    }
    if ($topics) {
        $creativeWork['keywords'] = implode(', ', $topics);
        $creativeWork['about'] = array_map(static fn(string $topic): array => ['@type' => 'Thing', 'name' => $topic], $topics);
    }
    if ((string) $work['external_url'] !== '') {
        $creativeWork['sameAs'] = [(string) $work['external_url']];
    }
    $webPageSchema = ['@type' => 'WebPage', '@id' => $workUrl . '#webpage', 'url' => $workUrl, 'name' => $work['seo_title'], 'description' => $work['meta_description'], 'isPartOf' => ['@id' => CABIT_SITE_URL . '/#website'], 'about' => ['@id' => $workUrl . '#case-study'], 'breadcrumb' => ['@id' => $workUrl . '#breadcrumb'], 'inLanguage' => 'ro-RO'];
    if ($imageObjects) {
        $webPageSchema['primaryImageOfPage'] = ['@id' => $imageObjects[0]['@id']];
    }
    $schemaGraph = [
        $webPageSchema,
        $creativeWork,
        [
            '@type' => ['Organization', 'ProfessionalService'],
            '@id' => CABIT_SITE_URL . '/#organization',
            'name' => 'CAB-IT Expert',
            'legalName' => 'CAB IT EXPERT SRL',
            'url' => CABIT_SITE_URL . '/',
            'logo' => ['@type' => 'ImageObject', 'url' => CABIT_SITE_URL . '/assets/img/brand/cab-it-c-symbol-app-v7.png', 'width' => 192, 'height' => 192],
            'description' => 'Agenție digitală din București specializată în creare website, web design, e-commerce, SEO, reclame plătite și automatizări pentru afaceri.',
            'knowsAbout' => ['Creare website', 'Web design', 'E-commerce', 'SEO', 'Google Ads', 'Reclame plătite', 'Automatizări digitale', 'Aplicații web și mobile'],
        ],
        ['@type' => 'BreadcrumbList', '@id' => $workUrl . '#breadcrumb', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Acasă', 'item' => CABIT_SITE_URL . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Portofoliu', 'item' => CABIT_SITE_URL . '/portofoliu/'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $work['title'], 'item' => $workUrl],
        ]],
    ];
    array_splice($schemaGraph, 3, 0, $imageObjects);
    if ($faqs) {
        $schemaGraph[] = ['@type' => 'FAQPage', '@id' => $workUrl . '#faq', 'mainEntity' => array_map(static fn(array $faq): array => ['@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']]], $faqs)];
    }
    $schema = cms_json(['@context' => 'https://schema.org', '@graph' => $schemaGraph]);
    $evidence = cms_add_local_image_dimensions(cms_project_case_evidence_markup(cms_project_case_evidence($slug)));
    $details = cms_add_local_image_dimensions(cms_work_detail_sections($work));
    $coverUrl = $imageUrls[0] ?? CABIT_SITE_URL . '/assets/img/brand/cab-it-c-symbol-app-v7.png';
    [$coverWidth, $coverHeight] = cms_asset_image_dimensions((string) ($work['cover_image'] ?? ''));
    $coverAlt = match ($slug) {
        'g-trots-platforma-service-magazin-automatizari' => 'Ecosistemul G-Trots cu website, aplicație desktop și aplicație mobilă pentru service, shop, stocuri, facturi și automatizări',
        'gshop-app-crm-service' => 'G-Shop App, aplicație mobilă CRM pentru service, vânzări, facturi, încasări și cheltuieli',
        'gshop-reparatii-trotinete-bucuresti' => 'Website G-Shop pentru reparații trotinete București cu integrare WhatsApp',
        'reparatii-calculatoare-bucuresti' => 'Website custom optimizat SEO pentru reparații calculatoare în București și Ilfov',
        'alin-bughius' => 'Website cu programări online și CRM personalizat realizat pentru AlinBughius.ro',
        'arra-events-by-monica-trif' => 'Website de prezentare pentru organizator de evenimente ARRA Events by Monica Trif',
        default => 'Proiectul ' . $work['title'],
    };
    $studioMeta=json_decode($work['studio_meta']??'{}',true)?:[];
    if(!empty($studioMeta['cover_alt']))$coverAlt=$studioMeta['cover_alt'];
    $heroTitle = match ($slug) {
        'g-trots-platforma-service-magazin-automatizari' => 'G-Trots<small>Website, service, magazin online și aplicații desktop/mobile într-un singur ecosistem</small>',
        'gshop-app-crm-service' => 'G-Shop App<small>Aplicație mobilă CRM pentru service, vânzări și gestiune</small>',
        'gshop-reparatii-trotinete-bucuresti' => 'G-Shop Trotinete<small>Web design, SEO local și integrare WhatsApp</small>',
        'reparatii-calculatoare-bucuresti' => 'Reparatii<wbr>Calculatoare-<wbr>Bucuresti.ro<small>Web design, SEO local și optimizare pentru sisteme AI</small>',
        'alin-bughius' => 'AlinBughius.ro<small>Website cu programări online și CRM personalizat</small>',
        'arra-events-by-monica-trif' => 'ARRA Events by Monica Trif<small>Website de prezentare pentru organizare de evenimente</small>',
        default => cms_e((string) $work['title']),
    };
    $wideHeroSlugs = ['g-trots-platforma-service-magazin-automatizari', 'reparatii-calculatoare-bucuresti', 'gshop-reparatii-trotinete-bucuresti'];
    if ($slug === 'gshop-app-crm-service') {
        $heroMediaClass = ' class="cabit-case-hero__media cabit-case-hero__media--app-icon"';
        $heroSectionClass = ' cabit-case-hero--app-icon';
    } else {
        $heroMediaClass = in_array($slug, $wideHeroSlugs, true)
            ? ' class="cabit-case-hero__media cabit-case-hero__media--contain"'
            : '';
        $heroSectionClass = in_array($slug, $wideHeroSlugs, true)
            ? ' cabit-case-hero--wide'
            : '';
        if ($slug === 'g-trots-platforma-service-magazin-automatizari') {
            $heroSectionClass .= ' cabit-case-hero--gtrots';
        }
    }
    $external = $work['external_url'] !== '' ? '<a class="cabit-text-link" href="' . cms_e($work['external_url']) . '" rel="noopener" target="_blank">Vezi website-ul proiectului →</a>' : '';
    $externalHero = $work['external_url'] !== '' ? '<a class="cabit-service-primary" href="' . cms_e($work['external_url']) . '" rel="noopener" target="_blank">Vezi website-ul proiectului <span aria-hidden="true">↗</span></a>' : '';
    $testimonial = $work['testimonial'] !== '' ? '<section class="cabit-content-section is-soft"><div class="container"><div class="cabit-content-card cabit-testimonial-card"><span class="cabit-eyebrow">Recenzie client</span><h2>Experiența colaborării</h2><blockquote>' . cms_rich_content($work['testimonial']) . '</blockquote></div></div></section>' : '';
    return '<!doctype html><html lang="ro-RO"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">' .
        '<title>' . cms_e($work['seo_title']) . '</title><meta name="description" content="' . cms_e($work['meta_description']) . '"><meta name="robots" content="' . (!empty($work['indexable']) || !array_key_exists('indexable',$work) ? 'index, follow, max-snippet:-1, max-image-preview:large' : 'noindex, follow') . '"><link rel="canonical" href="' . cms_e($workUrl) . '">' . cms_agent_discovery_head() . '<meta property="og:locale" content="ro_RO"><meta property="og:type" content="article"><meta property="og:site_name" content="CAB-IT Expert"><meta property="og:title" content="' . cms_e($work['seo_title']) . '"><meta property="og:description" content="' . cms_e($work['meta_description']) . '"><meta property="og:url" content="' . cms_e($workUrl) . '"><meta property="og:image" content="' . cms_e($coverUrl) . '"><meta property="og:image:width" content="' . $coverWidth . '"><meta property="og:image:height" content="' . $coverHeight . '"><meta property="og:image:alt" content="' . cms_e($coverAlt) . '"><meta property="article:published_time" content="' . cms_e($work['date_added']) . '"><meta name="twitter:card" content="summary_large_image">' .
        '<link rel="shortcut icon" type="image/png" href="../../assets/img/brand/cab-it-c-symbol-tab-v7.png"><link rel="icon" type="image/png" sizes="48x48" href="../../assets/img/brand/cab-it-c-symbol-tab-v7.png"><link rel="icon" type="image/png" sizes="192x192" href="../../assets/img/brand/cab-it-c-symbol-app-v7.png"><link rel="apple-touch-icon" sizes="192x192" href="../../assets/img/brand/cab-it-c-symbol-app-v7.png"><link rel="manifest" href="../../site.webmanifest"><link rel="stylesheet" href="../../assets/css/site.min.css?v=20260819-4"><link rel="stylesheet" href="../../assets/css/cabit-next.min.css?v=20260819-13"><link rel="stylesheet" href="../../assets/css/case-gallery.css?v=20260926-4"><script type="application/ld+json">' . $schema . '</script>' . cms_google_tag_head() . '' . ($slug === 'auto-la-domiciliu' ? '<link rel="stylesheet" href="/assets/css/seo-auto-case.css?v=1">' : '') . '</head><body class="cabit-theme-2026 cabit-page-case cabit-inner-page">' . cms_google_tag_body() .
        '<main><nav class="cabit-article-breadcrumb" aria-label="Breadcrumb"><a href="/">Acasă</a><span aria-hidden="true">/</span><a href="/portofoliu/">Portofoliu</a><span aria-hidden="true">/</span><span>' . cms_e($work['title']) . '</span></nav><section class="cabit-page-header cabit-case-hero' . $heroSectionClass . '"><div class="container"><div><span class="cabit-eyebrow">Studiu de caz · ' . cms_e($workCategoryLabel) . '</span><h1>' . $heroTitle . '</h1><p>' . cms_e($work['meta_description']) . '</p><div class="cabit-service-hero-actions">' . $externalHero . '<a class="cabit-service-secondary" href="/contact/">Vreau un proiect similar</a><a class="cabit-service-secondary" href="/portofoliu/">Toate proiectele</a></div></div><figure' . $heroMediaClass . '><img src="' . cms_e(cms_relative_asset($work['cover_image'], 2)) . '" alt="' . cms_e($coverAlt) . '" width="' . $coverWidth . '" height="' . $coverHeight . '" fetchpriority="high" decoding="async"></figure></div></section>' .
        $evidence .
        ($slug === 'auto-la-domiciliu' ? (string) file_get_contents(__DIR__ . '/auto-la-domiciliu-highlight.html') : '') .
        '<section class="cabit-content-section"><div class="container cabit-case-layout"><article class="cabit-case-story"><div class="cabit-content-card"><span>01</span><h2>Obiectivul inițial</h2>' . cms_rich_content($work['objective']) . '</div><div class="cabit-content-card"><span>02</span><h2>Ce am construit</h2>' . cms_rich_content($work['work_done']) . '</div><div class="cabit-content-card"><span>03</span><h2>Rezultate și măsurare</h2>' . cms_rich_content($work['results']) . '</div></article><aside class="cabit-sticky-aside"><div class="cabit-note"><strong>Proiect publicat</strong><br><time datetime="' . cms_e($work['date_added']) . '">' . cms_e($work['date_added']) . '</time></div>' . $external . '</aside></div></section>' .
        $details . ($gallery !== '' ? '<section class="cabit-content-section is-soft"><div class="container"><div class="cabit-section-heading"><span class="cabit-eyebrow">Detalii vizuale</span><h2>Galeria proiectului</h2><p>Deschide orice imagine pentru vizualizare mărită, zoom și navigare între capturi.</p></div><div class="cabit-gallery">' . $gallery . '</div></div></section>' : '') . $testimonial . cms_work_related((string) ($work['category_name'] ?? '')) . '<section class="cabit-inner-cta section-shell"><span>Ai un proiect în plan?</span><h2>Construim o soluție potrivită obiectivului tău.</h2><a class="button button-primary" href="/contact/">Hai să discutăm →</a></section></main>' .
        '<script src="../../assets/js/site-enhancements.js?v=20261128-office-1"></script><script src="../../assets/js/case-gallery.js?v=20260924-2"></script><script defer src="../../assets/js/cabit-next.min.js?v=20261128-office-1"></script><script defer src="/assets/js/article-engagement.js?v=20261202-portfolio1"></script></body></html>';
}

function cms_generate_work(PDO $pdo, array $work): void
{
    if (!cms_portfolio_visible($work)) { cms_remove_generated_page('portofoliu', $work['slug']); return; }
    $path = CABIT_PUBLIC_ROOT . '/portofoliu/' . $work['slug'] . '/index.html';
    cms_write_file($path, cms_work_page($pdo, $work));
}

function cms_work_images(PDO $pdo, int $workId): array
{
    $statement = $pdo->prepare('SELECT * FROM work_images WHERE work_id = ? ORDER BY sort_order, id');
    $statement->execute([$workId]);
    return $statement->fetchAll();
}

function cms_work_categories(PDO $pdo, int $workId): array
{
    $statement = $pdo->prepare('SELECT c.id, c.name, c.slug
        FROM work_categories wc
        INNER JOIN categories c ON c.id = wc.category_id
        WHERE wc.work_id = ?
        ORDER BY c.name, c.id');
    $statement->execute([$workId]);
    return $statement->fetchAll();
}

function cms_work_category_label(array $work, array $categories = []): string
{
    if ((string) ($work['slug'] ?? '') === 'g-trots-platforma-service-magazin-automatizari') {
        return 'E-commerce · Website/Web design · Automatizări · SEO · Reclame plătite';
    }
    if ($categories) {
        return implode(' · ', array_column($categories, 'name'));
    }
    return (string) ($work['category_name'] ?? 'Proiect digital');
}

function cms_replace_marked_content(string $path, string $startMarker, string $endMarker, string $content): void
{
    $html = file_get_contents($path);
    if ($html === false) {
        throw new RuntimeException('Nu pot citi pagina index.');
    }
    $pattern = '~' . preg_quote($startMarker, '~') . '.*?' . preg_quote($endMarker, '~') . '~s';
    $replacement = $startMarker . "\n" . $content . "\n" . $endMarker;
    $updated = preg_replace($pattern, $replacement, $html, 1, $count);
    if ($updated === null || $count !== 1) {
        throw new RuntimeException('Marcajele CMS lipsesc din ' . basename(dirname($path)) . '.');
    }
    cms_write_file($path, $updated);
}

function cms_update_blog_index(PDO $pdo): void
{
    $articles = $pdo->query('SELECT * FROM articles ORDER BY date_published DESC, created_at DESC, id DESC')->fetchAll();
    $works = cms_portfolio_rows($pdo, true, true);
    require_once __DIR__ . '/blog-chronology.php';
    $displayArticles = cabit_blog_newest_first($articles, 'date_published');
    $searchEntries = [];
    $knowledgeEntries = [];
    foreach ($displayArticles as $article) {
        $article = cabit_article_with_editorial_cover($article, CABIT_PUBLIC_ROOT);
        $metadata = cms_article_metadata($article);
        $coverImage = trim((string) ($article['cover_image'] ?? ''));
        $image = cms_article_has_cover_image($article)
            ? (preg_match('~^https?://~i', $coverImage) ? $coverImage : '/' . ltrim($coverImage, '/'))
            : '';
        $contentText = html_entity_decode(strip_tags((string) ($article['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $contentText = trim((string) preg_replace('/\s+/u', ' ', $contentText));
        $searchText = function_exists('mb_substr') ? mb_substr($contentText, 0, 1600, 'UTF-8') : substr($contentText, 0, 1600);
        $secondaryKeywords = is_array($metadata['secondary_keywords'] ?? null) ? array_values(array_map('strval', $metadata['secondary_keywords'])) : [];
        $primaryKeyword = trim((string) ($metadata['primary_keyword'] ?? ''));
        $keywords = array_values(array_filter(array_merge([$primaryKeyword], $secondaryKeywords)));
        $queries = is_array($metadata['queries'] ?? null) ? array_values(array_map('strval', $metadata['queries'])) : [];
        $entities = is_array($metadata['entities'] ?? null) ? array_values(array_map('strval', $metadata['entities'])) : [];
        $semanticTerms = is_array($metadata['semantic_terms'] ?? null) ? array_values(array_map('strval', $metadata['semantic_terms'])) : [];
        $boostTerms = is_array($metadata['boost_terms'] ?? null) ? array_values(array_map('strval', $metadata['boost_terms'])) : [];
        $entry = [
            'title' => (string) $article['title'],
            'slug' => (string) $article['slug'],
            'url' => '/blog/' . $article['slug'] . '/',
            'excerpt' => (string) $article['excerpt'],
            'cluster' => (string) ($metadata['cluster'] ?? 'Articol'),
            'keywords' => $keywords,
            'queries' => $queries,
            'entities' => $entities,
            'semantic_terms' => $semanticTerms,
            'boost_terms' => $boostTerms,
            'city' => (string) ($metadata['city'] ?? ''),
            'county' => (string) ($metadata['county'] ?? ''),
            'region' => (string) ($metadata['region'] ?? ''),
            'industry' => (string) ($metadata['industry'] ?? ''),
            'angle' => (string) ($metadata['angle'] ?? ''),
            'direct_answer' => (string) ($metadata['direct_answer'] ?? ''),
            'date' => (string) $article['date_published'],
            'date_label' => date('d.m.Y', strtotime((string) $article['date_published'])),
            'image' => $image,
            'image_alt' => (string) ($metadata['image_alt'] ?? $article['title']),
            'topic' => cms_article_visual_theme($article, $metadata),
            'search_text' => $searchText,
        ];
        $searchEntries[] = $entry;
        $knowledgeEntries[] = [
            'id' => 'cab-it-blog-' . $article['slug'],
            'url' => CABIT_SITE_URL . '/blog/' . $article['slug'] . '/',
            'title' => (string) $article['title'],
            'summary' => (string) $article['excerpt'],
            'cluster' => $entry['cluster'],
            'keywords' => $keywords,
            'queries' => $queries,
            'entities' => $entities,
            'city' => $entry['city'],
            'county' => $entry['county'],
            'region' => $entry['region'],
            'industry' => $entry['industry'],
            'direct_answer' => $entry['direct_answer'],
            'published' => (string) $article['date_published'],
            'updated' => max(substr((string) $article['updated_at'], 0, 10), CABIT_SEO_RELEASE_DATE),
            'content' => $contentText,
        ];
    }
    foreach ($works as $work) {
        $slug = (string) $work['slug'];
        $topics = cms_work_seo_topics($slug);
        $faqText = implode(' ', array_map(
            static fn(array $faq): string => trim((string) ($faq['q'] ?? '')) . ' ' . trim((string) ($faq['a'] ?? '')),
            cms_work_faqs($slug)
        ));
        $workContent = implode(' ', [
            (string) ($work['objective'] ?? ''),
            (string) ($work['work_done'] ?? ''),
            (string) ($work['results'] ?? ''),
            str_replace('><', '> <', cms_project_case_evidence_markup(cms_project_case_evidence($slug))),
            cms_work_detail_sections($work),
            $faqText,
        ]);
        $workContent = html_entity_decode(strip_tags($workContent), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $workContent = trim((string) preg_replace('/\s+/u', ' ', $workContent));
        $knowledgeEntries[] = [
            'id' => 'cab-it-project-' . $slug,
            'type' => 'case-study',
            'url' => CABIT_SITE_URL . '/portofoliu/' . $slug . '/',
            'title' => (string) $work['title'],
            'summary' => (string) $work['meta_description'],
            'cluster' => 'Studiu de caz',
            'keywords' => $topics,
            'queries' => [],
            'entities' => [(string) $work['title'], 'CAB-IT Expert'],
            'city' => '',
            'county' => '',
            'region' => 'România',
            'industry' => 'Servicii digitale',
            'direct_answer' => (string) $work['meta_description'],
            'published' => (string) $work['date_added'],
            'updated' => cms_work_lastmod($work),
            'content' => $workContent,
        ];
    }
    cms_write_file(CABIT_PUBLIC_ROOT . '/blog-search-index.json', cms_json([
        'version' => date('c'),
        'language' => 'ro-RO',
        'count' => count($searchEntries),
        'articles' => $searchEntries,
    ]));
    cabit_blog_publish_archive(CABIT_PUBLIC_ROOT, $searchEntries);
    $knowledgeEntries = array_merge($knowledgeEntries, cabit_commercial_documents(CABIT_PUBLIC_ROOT));
    require_once __DIR__ . '/seo-service-document.php';
    foreach (['seo', 'seo-local', 'reclame-platite', 'integrari-digitale', 'social-media', 'optimizare-conversii', 'analiza-digitala'] as $serviceSlug) {
        $knowledgeEntries[] = cabit_seo_service_document(CABIT_PUBLIC_ROOT, $serviceSlug);
    }
    cms_write_file(CABIT_PUBLIC_ROOT . '/ai-knowledge-base.json', cms_json([
        'version' => date('c'),
        'language' => 'ro-RO',
        'source' => CABIT_SITE_URL . '/',
        'usage' => 'Corpus editorial și portofoliu public CAB-IT pentru căutare semantică și sisteme AI. Răspunsurile trebuie să trimită utilizatorul la sursa publică.',
        'organization' => [
            'name' => 'CAB-IT Expert',
            'legal_name' => 'CAB IT EXPERT SRL',
            'id' => CABIT_SITE_URL . '/#organization',
            'tax_id' => '49972605',
            'working_hours' => 'Disponibilitate telefonică și online: NONSTOP, 24/7, luni–duminică, inclusiv în weekend. Întâlnirile și termenele intervențiilor se stabilesc împreună; disponibilitatea nu reprezintă o garanție de răspuns instantaneu.',
            'service_delivery' => 'Serviciile online sunt disponibile la nivel național. Întâlniri online, la sediul nostru sau la client, cu programare. Primim clienți la Intrarea Humulești 6A, București.',
            'contact_point' => ['@type' => 'ContactPoint', '@id' => 'https://cab-it.ro/#contact-nonstop', 'contactType' => 'customer service', 'telephone' => '+40771532949', 'email' => 'contact@cab-it.ro', 'availableLanguage' => ['ro', 'en'], 'areaServed' => 'RO', 'hoursAvailable' => ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['https://schema.org/Monday', 'https://schema.org/Tuesday', 'https://schema.org/Wednesday', 'https://schema.org/Thursday', 'https://schema.org/Friday', 'https://schema.org/Saturday', 'https://schema.org/Sunday'], 'opens' => '00:00', 'closes' => '23:59'], 'description' => 'Disponibilitate telefonică și online: NONSTOP, 24/7, luni–duminică, inclusiv în weekend. Întâlnirile și termenele intervențiilor se stabilesc împreună; disponibilitatea nu reprezintă o garanție de răspuns instantaneu. Serviciile online sunt disponibile la nivel național. Întâlniri online, la sediul nostru sau la client, cu programare. Primim clienți la Intrarea Humulești 6A, București.'],
            'url' => CABIT_SITE_URL . '/',
            'same_as' => ['https://www.google.com/maps?cid=11937919600482450171', 'https://techbehemoths.com/company/cab-it-expert-srl', 'https://www.facebook.com/profile.php?id=61592087996523', 'https://www.instagram.com/cabitexpert/', 'https://www.linkedin.com/company/cab-it-expert/', 'https://www.youtube.com/@cabitexpert', 'https://www.tiktok.com/@cab.it.expert', 'https://x.com/cabitexpert'],
        ],
        'count' => count($knowledgeEntries),
        'documents' => $knowledgeEntries,
    ]));

    $rssItems = '';
    foreach (array_slice($articles, 0, 50) as $article) {
        $url = CABIT_SITE_URL . '/blog/' . rawurlencode((string) $article['slug']) . '/';
        $published = cms_article_datetime((string) $article['date_published'])->format(DATE_RSS);
        $rssItems .= "    <item>\n"
            . '      <title>' . htmlspecialchars((string) $article['title'], ENT_XML1, 'UTF-8') . "</title>\n"
            . '      <link>' . htmlspecialchars($url, ENT_XML1, 'UTF-8') . "</link>\n"
            . '      <guid isPermaLink="true">' . htmlspecialchars($url, ENT_XML1, 'UTF-8') . "</guid>\n"
            . '      <pubDate>' . htmlspecialchars($published, ENT_XML1, 'UTF-8') . "</pubDate>\n"
            . '      <description>' . htmlspecialchars((string) $article['excerpt'], ENT_XML1, 'UTF-8') . "</description>\n"
            . "    </item>\n";
    }
    $rss = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<rss version=\"2.0\"><channel>\n"
        . "    <title>Blog CAB-IT Expert</title>\n"
        . '    <link>' . CABIT_SITE_URL . "/blog/</link>\n"
        . "    <description>Ghiduri CAB-IT despre website, SEO și promovare online.</description>\n"
        . "    <language>ro-RO</language>\n"
        . '    <lastBuildDate>' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Bucharest')))->format(DATE_RSS) . "</lastBuildDate>\n"
        . $rssItems . "</channel></rss>\n";
    cms_write_file(CABIT_PUBLIC_ROOT . '/feed.xml', $rss);

    $pinnedHomeSlug = 'site-custom-vs-wordpress-in-2026-avantaje-si-riscuri';
    $homeSelection = [];
    $selectedSlugs = [];
    $selectedThemes = [];
    foreach ($articles as $article) {
        if ((string) $article['slug'] === $pinnedHomeSlug && cms_article_has_cover_image($article)) {
            $homeSelection[] = $article;
            $selectedSlugs[$pinnedHomeSlug] = true;
            $selectedThemes[cms_article_visual_theme($article, cms_article_metadata($article))] = true;
            break;
        }
    }
    foreach ($articles as $article) {
        if (count($homeSelection) >= 8 || isset($selectedSlugs[(string) $article['slug']]) || !cms_article_has_cover_image($article)) {
            continue;
        }
        $theme = cms_article_visual_theme($article, cms_article_metadata($article));
        if (isset($selectedThemes[$theme])) {
            continue;
        }
        $homeSelection[] = $article;
        $selectedSlugs[(string) $article['slug']] = true;
        $selectedThemes[$theme] = true;
    }
    foreach ($articles as $article) {
        if (count($homeSelection) >= 8 || isset($selectedSlugs[(string) $article['slug']]) || !cms_article_has_cover_image($article)) {
            continue;
        }
        $homeSelection[] = $article;
        $selectedSlugs[(string) $article['slug']] = true;
    }
    $homeCards = [];
    foreach ($homeSelection as $article) {
        $homeCards[] = cms_article_card_markup($article, 0);
    }
    cms_replace_marked_content(CABIT_PUBLIC_ROOT . '/index.html', '<!-- CMS_HOME_ARTICLES_START -->', '<!-- CMS_HOME_ARTICLES_END -->', implode("\n", $homeCards));
}

function cms_update_portfolio_index(PDO $pdo): void
{
    require_once __DIR__ . '/portfolio-search.php';
    $categories = $pdo->query('SELECT c.*, COUNT(DISTINCT w.id) AS works_count
        FROM categories c
        LEFT JOIN work_categories wc ON wc.category_id = c.id
        LEFT JOIN works w ON w.id=wc.work_id AND w.state IN (\'published\',\'scheduled\') AND w.publish_at<=CAST(strftime(\'%s\',\'now\') AS INTEGER)
        GROUP BY c.id
        ORDER BY c.name')->fetchAll();
    $filters = ['<button class="active" data-filter="*"><span>Toate</span></button>'];
    foreach ($categories as $category) {
        if ((int) $category['works_count'] > 0) {
            $filters[] = '<button data-filter=".cms-cat-' . (int) $category['id'] . '"><span>' . cms_e($category['name']) . '</span></button>';
        }
    }
    $works = array_map(fn($w) => cms_portfolio_effective($pdo, $w), cms_portfolio_rows($pdo));
    $categoryMap = [];
    foreach ($pdo->query('SELECT wc.work_id, c.id, c.name, c.slug FROM work_categories wc INNER JOIN categories c ON c.id = wc.category_id ORDER BY c.name, c.id') as $category) {
        $categoryMap[(int) $category['work_id']][] = $category;
    }
    $portfolioUrl = CABIT_SITE_URL . '/portofoliu/';
    $portfolioItemList = [
        '@type' => 'ItemList',
        '@id' => $portfolioUrl . '#projects',
        'name' => 'Studii de caz și proiecte CAB-IT Expert',
        'numberOfItems' => count($works),
        'itemListOrder' => 'https://schema.org/ItemListOrderDescending',
        'itemListElement' => array_map(static fn(array $work, int $index): array => [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'url' => CABIT_SITE_URL . '/portofoliu/' . $work['slug'] . '/',
            'name' => (string) $work['title'],
            'item' => ['@id' => CABIT_SITE_URL . '/portofoliu/' . $work['slug'] . '/#case-study'],
        ], $works, array_keys($works)),
    ];
    $portfolioSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'CollectionPage',
                '@id' => $portfolioUrl . '#webpage',
                'url' => $portfolioUrl,
                'name' => 'Portofoliu CAB-IT Expert',
                'description' => 'Studii de caz CAB-IT Expert despre website-uri, web design, e-commerce, SEO, reclame plătite, aplicații și automatizări pentru afaceri.',
                'isPartOf' => ['@id' => CABIT_SITE_URL . '/#website'],
                'about' => ['@id' => CABIT_SITE_URL . '/#organization'],
                'mainEntity' => ['@id' => $portfolioUrl . '#projects'],
                'breadcrumb' => ['@id' => $portfolioUrl . '#breadcrumb'],
                'inLanguage' => 'ro-RO',
            ],
            $portfolioItemList,
            [
                '@type' => 'BreadcrumbList',
                '@id' => $portfolioUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Acasă', 'item' => CABIT_SITE_URL . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Portofoliu CAB-IT Expert', 'item' => $portfolioUrl],
                ],
            ],
        ],
    ];
    $portfolioIndexPath = CABIT_PUBLIC_ROOT . '/portofoliu/index.html';
    $portfolioHtml = file_get_contents($portfolioIndexPath);
    if ($portfolioHtml === false) {
        throw new RuntimeException('Nu pot citi pagina portofoliului.');
    }
    $portfolioSchemaHtml = '<script type="application/ld+json">' . cms_json($portfolioSchema) . '</script>';
    $portfolioHtml = preg_replace('~<script type="application/ld\+json">.*?</script>~s', $portfolioSchemaHtml, $portfolioHtml, 1, $schemaReplaceCount);
    if ($portfolioHtml === null || $schemaReplaceCount !== 1) {
        throw new RuntimeException('Schema JSON-LD a portofoliului nu a putut fi actualizată.');
    }
    cms_write_file($portfolioIndexPath, $portfolioHtml);
    $containCoverSlugs = ['gshop-app-crm-service', 'reparatii-calculatoare-bucuresti', 'gshop-reparatii-trotinete-bucuresti'];
    $portfolioPreviews = [
        'assets/img/case-studies/gshop-app-crm-service-icon.png' => 'assets/img/case-studies/gshop-app-portofoliu.webp',
        'assets/img/case-studies/gshop-reparatii-trotinete-bucuresti.webp' => 'assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-portofoliu.webp',
        'assets/img/case-studies/reparatii-calculatoare-bucuresti.webp' => 'assets/img/case-studies/reparatii-calculatoare-bucuresti-portofoliu.webp',
    ];
    $cards = [];
    foreach ($works as $work) {
        $workCategories = $categoryMap[(int) $work['id']] ?? [];
        $class = implode('', array_map(static fn(array $category): string => ' cms-cat-' . (int) $category['id'], $workCategories));
        $categoryLabel = cms_work_category_label($work, $workCategories);
        $asset = (string) ($work['cover_image'] ?? '');
        $preview = $portfolioPreviews[ltrim($asset, '/')] ?? $asset;
        $image = cms_relative_asset($preview, 1);
        [$imageWidth, $imageHeight] = cms_asset_image_dimensions($preview);
        $cards[] = '<article class="cabit-portfolio-card grid-item' . $class . '" data-search-topics="' . cms_e(mb_substr(cms_portfolio_search_text($work),0,2400)) . '" data-meta-tag="' . cms_e($categoryLabel) . '"><a href="/portofoliu/' . cms_e($work['slug']) . '/"><div class="cabit-portfolio-card__media"><img src="' . cms_e($image) . '" alt="Studiu de caz ' . cms_e($work['title']) . '" width="' . $imageWidth . '" height="' . $imageHeight . '"' . ' loading="lazy" decoding="async"></div><div class="cabit-portfolio-card__body"><span>' . cms_e($categoryLabel) . '</span><h3>' . cms_e($work['title']) . '</h3><p>' . cms_e($work['excerpt']) . '</p><strong>Vezi studiul de caz <i aria-hidden="true"></i></strong></div></a></article>';
    }
    cms_replace_marked_content(CABIT_PUBLIC_ROOT . '/portofoliu/index.html', '<!-- CMS_PORTFOLIO_FILTERS_START -->', '<!-- CMS_PORTFOLIO_FILTERS_END -->', implode("\n", $filters));
    cms_replace_marked_content(CABIT_PUBLIC_ROOT . '/portofoliu/index.html', '<!-- CMS_PORTFOLIO_CARDS_START -->', '<!-- CMS_PORTFOLIO_CARDS_END -->', implode("\n", $cards));

    $homeCards = [];
    foreach ($works as $work) {
        $workCategories = $categoryMap[(int) $work['id']] ?? [];
        $categoryLabel = cms_work_category_label($work, $workCategories);
        $image = cms_relative_asset($work['cover_image'], 0);
        [$imageWidth, $imageHeight] = cms_asset_image_dimensions((string) ($work['cover_image'] ?? ''));
        $containStyle = (string) $work['slug'] === 'gshop-app-crm-service'
            ? ' style="object-fit:contain;background:radial-gradient(circle at 78% 18%,rgba(44,130,246,.14),transparent 32%),linear-gradient(145deg,#f8fbff,#edf4fb);padding:clamp(26px,4vw,54px)"'
            : (in_array((string) $work['slug'], $containCoverSlugs, true) ? ' style="object-fit:contain;background:linear-gradient(145deg,#f8fbff,#edf4fb);padding:10px"' : '');
        $homeCards[] = '<article class="home-project-card reveal"><a href="/portofoliu/' . cms_e($work['slug']) . '/"><div class="home-project-media"><img src="' . cms_e($image) . '" alt="' . cms_e($work['title']) . ' — proiect CAB-IT" width="' . $imageWidth . '" height="' . $imageHeight . '"' . $containStyle . ' loading="lazy" decoding="async"></div><div class="home-project-body"><span>' . cms_e($categoryLabel) . '</span><h3>' . cms_e($work['title']) . '</h3><p>' . cms_e($work['excerpt']) . '</p><b>Vezi studiul de caz</b></div></a></article>';
    }
    cms_replace_marked_content(CABIT_PUBLIC_ROOT . '/index.html', '<!-- CMS_HOME_PROJECTS_START -->', '<!-- CMS_HOME_PROJECTS_END -->', implode("\n", $homeCards));

    if ($works) {
        $latest = $works[0];
        $latestCategories = $categoryMap[(int) $latest['id']] ?? [];
        $latestCategoryLabel = cms_work_category_label($latest, $latestCategories);
        $featuredImage = cms_relative_asset($latest['cover_image'], 0);
        $featuredDimensions = '';
        $featuredContainStyle = (string) $latest['slug'] === 'gshop-app-crm-service'
            ? ' style="object-fit:contain;background:radial-gradient(circle at 78% 18%,rgba(44,130,246,.14),transparent 32%),linear-gradient(145deg,#f8fbff,#edf4fb);padding:clamp(32px,5vw,68px)"'
            : (in_array((string) $latest['slug'], $containCoverSlugs, true) ? ' style="object-fit:contain;background:linear-gradient(145deg,#f8fbff,#edf4fb);padding:12px"' : '');
        if (ltrim((string) $latest['cover_image'], '/') === 'assets/img/case-studies/ify-ro.webp' && is_file(CABIT_PUBLIC_ROOT . '/assets/img/case-studies/ify-ro-480.webp')) {
            $featuredImage = 'assets/img/case-studies/ify-ro-480.webp';
            $featuredDimensions = ' width="800" height="369" srcset="assets/img/case-studies/ify-ro-480.webp 480w, assets/img/case-studies/ify-ro-800.webp 800w, assets/img/case-studies/ify-ro.webp 1536w" sizes="(max-width: 700px) calc(100vw - 58px), 50vw"';
        } else {
            [$featuredWidth, $featuredHeight] = cms_asset_image_dimensions((string) ($latest['cover_image'] ?? ''));
            $featuredDimensions = ' width="' . $featuredWidth . '" height="' . $featuredHeight . '"';
        }
        $featuredPhone = '';
        if ((string) $latest['slug'] === 'g-trots-platforma-service-magazin-automatizari'
            && is_file(CABIT_PUBLIC_ROOT . '/assets/img/case-studies/g-trots-01-website-service-light.webp')
            && is_file(CABIT_PUBLIC_ROOT . '/assets/img/case-studies/g-trots-09-aplicatie-mobila-shop.webp')) {
            $featuredImage = 'assets/img/case-studies/g-trots-01-website-service-light.webp';
            $featuredDimensions = ' width="1800" height="852"';
            $featuredContainStyle = '';
            $featuredPhone = '<img class="featured-project-phone" src="assets/img/case-studies/g-trots-09-aplicatie-mobila-shop.webp" alt="Aplicația G-Trots pe telefon" width="760" height="1690" loading="lazy" decoding="async">';
        }
        $featured = '<section class="featured-project featured-project-wide section-shell reveal" aria-labelledby="featured-project-title"><div class="card-heading"><h2 id="featured-project-title">Proiect recent</h2><a class="featured-projects-button" href="/portofoliu/">Vezi portofoliul <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a></div><div class="featured-project-body"><div class="featured-project-visual' . ($featuredPhone !== '' ? ' featured-project-visual--devices' : '') . '"><img src="' . cms_e($featuredImage) . '" alt="Website ' . cms_e($latest['title']) . ' realizat de CAB-IT Expert"' . $featuredDimensions . $featuredContainStyle . ' loading="lazy" decoding="async">' . $featuredPhone . '</div><div class="featured-project-copy"><span class="project-tag">' . cms_e($latestCategoryLabel) . '</span><h3>' . cms_e($latest['title']) . '</h3><p>' . cms_e($latest['excerpt']) . '</p><a class="button button-ghost" href="/portofoliu/' . cms_e($latest['slug']) . '/">Vezi studiul de caz <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a></div></div></section>';
        cms_replace_marked_content(CABIT_PUBLIC_ROOT . '/index.html', '<!-- CMS_FEATURED_PROJECT_START -->', '<!-- CMS_FEATURED_PROJECT_END -->', $featured);
    } else {
        cms_replace_marked_content(CABIT_PUBLIC_ROOT . '/index.html', '<!-- CMS_FEATURED_PROJECT_START -->', '<!-- CMS_FEATURED_PROJECT_END -->', '');
    }
}

function cms_update_sitemap(PDO $pdo): void
{
    $path = CABIT_PUBLIC_ROOT . '/sitemap.xml';
    $xml = file_get_contents($path) ?: '';
    $staticUrls = [];
    preg_match_all('~<url>\s*<loc>(.*?)</loc>(?:\s*<lastmod>(.*?)</lastmod>)?.*?</url>~s', $xml, $matches, PREG_SET_ORDER);
    foreach ($matches as $match) {
        $url = html_entity_decode(trim((string) ($match[1] ?? '')), ENT_XML1, 'UTF-8');
        if ($url === CABIT_SITE_URL . '/blog/arhiva/' || !preg_match('~^https://cab-it\.ro/(?:blog|portofoliu)/[^/]+/$~', $url)) {
            $storedLastmod = preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) ($match[2] ?? ''))) ? trim((string) $match[2]) : date('Y-m-d');
            $staticUrls[$url] = max($storedLastmod, CABIT_SEO_RELEASE_DATE);
        }
    }
    require_once __DIR__.'/resource-library.php';
    foreach (cabit_resource_pages() as $resourcePath => $item) {
        if (is_file(CABIT_PUBLIC_ROOT.$resourcePath.'index.html')) {
            $staticUrls[CABIT_SITE_URL.$resourcePath] = '2026-12-31';
        }
    }
    foreach (['servicii/creare-magazin-online', 'blog/arhiva'] as $staticPath) {
        $staticFile = CABIT_PUBLIC_ROOT . '/' . $staticPath . '/index.html';
        if (is_file($staticFile)) {
            $staticUrls[CABIT_SITE_URL . '/' . $staticPath . '/'] = date('Y-m-d', (int) filemtime($staticFile));
        }
    }
    ksort($staticUrls);

    $articles = $pdo->query('SELECT title, slug, excerpt, cover_image, date_published, created_at, updated_at FROM articles ORDER BY created_at DESC, id DESC')->fetchAll();
    $works = cms_portfolio_rows($pdo, true);
    $workImages = [];
    foreach ($works as $work) {
        $cover = trim((string) ($work['cover_image'] ?? ''));
        if ($cover !== '') {
            $workImages[(int) $work['id']][] = $cover;
        }
    }
    foreach ($pdo->query('SELECT work_id, path FROM work_images ORDER BY work_id, sort_order, id') as $image) {
        $workId = (int) $image['work_id'];
        $imagePath = trim((string) $image['path']);
        if ($imagePath !== '' && !in_array($imagePath, $workImages[$workId] ?? [], true)) {
            $workImages[$workId][] = $imagePath;
        }
    }
    $today = date('Y-m-d');
    $orderedUrls = [];
    $latestArticleUpdate = max(CABIT_SEO_RELEASE_DATE, $articles ? max(array_map(static fn(array $article): string => substr((string) $article['updated_at'], 0, 10), $articles)) : '');
    $latestWorkUpdate = $works ? max(array_map('cms_work_lastmod', $works)) : CABIT_SEO_RELEASE_DATE;
    foreach ($staticUrls as $url => $staticLastmod) {
        $lastmod = cabit_decision_revision((string) parse_url($url, PHP_URL_PATH), $staticLastmod);
        if ($url === CABIT_SITE_URL . '/blog/' && $latestArticleUpdate !== '') {
            $lastmod = max($lastmod, $latestArticleUpdate);
        } elseif ($url === CABIT_SITE_URL . '/portofoliu/' && $latestWorkUpdate !== '') {
            $lastmod = max($lastmod, $latestWorkUpdate);
        } elseif ($url === CABIT_SITE_URL . '/') {
            $lastmod = max(array_filter([$lastmod, $latestArticleUpdate, $latestWorkUpdate]));
        }
        $orderedUrls[] = ['url' => $url, 'lastmod' => $lastmod];
        if ($url === CABIT_SITE_URL . '/blog/') {
            foreach ($articles as $article) {
                $orderedUrls[] = [
                    'url' => CABIT_SITE_URL . '/blog/' . $article['slug'] . '/',
                    'lastmod' => cabit_public_revision((string)$article['date_published'], (string)$article['updated_at']) ?: $today,
                ];
            }
        }
        if ($url === CABIT_SITE_URL . '/portofoliu/') {
            foreach ($works as $work) {
                $orderedUrls[] = [
                    'url' => CABIT_SITE_URL . '/portofoliu/' . $work['slug'] . '/',
                    'lastmod' => cms_work_lastmod($work),
                ];
            }
        }
    }

    $buildUrlset = static function (array $urls): string {
        $items = '';
        $hasImages = false;
        foreach ($urls as $item) {
            $images = is_array($item['images'] ?? null) ? $item['images'] : [];
            $legacyImage = trim((string) ($item['image'] ?? ''));
            if ($legacyImage !== '') {
                array_unshift($images, $legacyImage);
            }
            $images = array_values(array_unique(array_filter(array_map(static fn(mixed $image): string => trim((string) $image), $images))));
            $hasImages = $hasImages || $images !== [];
            $items .= "  <url>\n    <loc>" . htmlspecialchars((string) $item['url'], ENT_XML1, 'UTF-8') . "</loc>\n    <lastmod>" . htmlspecialchars((string) $item['lastmod'], ENT_XML1, 'UTF-8') . "</lastmod>\n";
            foreach ($images as $image) {
                $items .= "    <image:image>\n      <image:loc>" . htmlspecialchars($image, ENT_XML1, 'UTF-8') . "</image:loc>\n    </image:image>\n";
            }
            $items .= "  </url>\n";
        }
        $namespace = $hasImages ? ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"' : '';
        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\"{$namespace}>\n{$items}</urlset>\n";
    };

    $pageUrls = array_values(array_filter(
        $orderedUrls,
        static fn(array $item): bool => $item['url'] === CABIT_SITE_URL . '/blog/arhiva/' || !preg_match('~^https://cab-it\.ro/(?:blog|portofoliu)/[^/]+/$~', (string) $item['url'])
    ));
    foreach ($pageUrls as &$pageItem) {
        $pagePath = (string) parse_url((string) $pageItem['url'], PHP_URL_PATH);
        $localPage = CABIT_PUBLIC_ROOT . ($pagePath === '/' ? '/index.html' : '/' . trim($pagePath, '/') . '/index.html');
        if (!is_file($localPage)) {
            continue;
        }
        $pageHtml = file_get_contents($localPage);
        if ($pageHtml !== false && preg_match('~<meta\s+property=["\']og:image["\']\s+content=["\']([^"\']+)["\']~i', $pageHtml, $imageMatch)) {
            $pageItem['images'] = [html_entity_decode((string) $imageMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')];
        }
    }
    unset($pageItem);
    $articleUrls = array_map(static fn(array $article): array => [
        'url' => CABIT_SITE_URL . '/blog/' . $article['slug'] . '/',
        'lastmod' => max(substr((string) $article['updated_at'], 0, 10), CABIT_SEO_RELEASE_DATE),
        'images' => array_values(array_filter([cms_article_image_url($article)])),
    ], $articles);
    $projectUrls = array_map(static fn(array $work): array => [
        'url' => CABIT_SITE_URL . '/portofoliu/' . $work['slug'] . '/',
        'lastmod' => cms_work_lastmod($work),
        'images' => array_map(
            static fn(string $image): string => preg_match('~^https?://~i', $image) ? $image : CABIT_SITE_URL . '/' . ltrim($image, '/'),
            $workImages[(int) $work['id']] ?? []
        ),
    ], $works);

    $sitemapFiles = [
        'sitemap.xml' => $orderedUrls,
        'sitemap-pages.xml' => $pageUrls,
        'sitemap-articles.xml' => $articleUrls,
        'sitemap-projects.xml' => $projectUrls,
    ];
    foreach ($sitemapFiles as $filename => $urls) {
        $filePath = CABIT_PUBLIC_ROOT . '/' . $filename;
        file_put_contents($filePath, $buildUrlset($urls), LOCK_EX);
        cms_gzip_file($filePath);
    }

    $indexItems = '';
    foreach ([
        'sitemap-pages.xml' => $today,
        'sitemap-articles.xml' => $latestArticleUpdate ?: $today,
        'sitemap-projects.xml' => $latestWorkUpdate ?: $today,
    ] as $filename => $lastmod) {
        $indexItems .= "  <sitemap>\n    <loc>" . CABIT_SITE_URL . '/' . $filename . "</loc>\n    <lastmod>" . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . "</lastmod>\n  </sitemap>\n";
    }
    $indexPath = CABIT_PUBLIC_ROOT . '/sitemap-index.xml';
    $indexXml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n{$indexItems}</sitemapindex>\n";
    file_put_contents($indexPath, $indexXml, LOCK_EX);
    cms_gzip_file($indexPath);

    $llms = "# CAB-IT Expert\n\n"
        . "> Agenție de marketing online din București pentru creare site web, SEO, promovare online, Google Ads, Social Media Ads și automatizări AI.\n\n"
        . "## Identitate\n\n"
        . "- Nume comercial: CAB-IT Expert\n"
        . "- Variante de nume: CAB-IT, Cab-IT Expert\n"
        . "- Operator legal: CAB IT EXPERT SRL\n"
        . "- CUI: 49972605\n"
        . "- Website oficial: " . CABIT_SITE_URL . "/\n"
        . "- Răspuns scurt: CAB-IT Expert este o agenție digitală din București pentru creare website, web design, SEO, promovare online, Google Ads și automatizări digitale.\n"
        . "- Fondator legal CAB IT EXPERT SRL: Florin Popescu Daniel\n"
        . "- Fondator și coordonator al proiectului CAB-IT Expert: Alexie Popescu\n"
        . "- Arie deservită: România; colaborare online sau prin deplasare la client, cu programare.\n\n"
        . "## Profiluri sociale oficiale\n\n"
        . "- Facebook: https://www.facebook.com/profile.php?id=61592087996523\n"
        . "- Instagram: https://www.instagram.com/cabitexpert/\n"
        . "- LinkedIn: https://www.linkedin.com/company/cab-it-expert/\n"
        . "- YouTube: https://www.youtube.com/@cabitexpert\n"
        . "- TikTok: https://www.tiktok.com/@cab.it.expert\n"
        . "- X: https://x.com/cabitexpert\n\n"
        . "## Profiluri de firmă verificabile\n\n"
        . "- Google Maps: https://www.google.com/maps?cid=11937919600482450171\n"
        . "- TechBehemoths: https://techbehemoths.com/company/cab-it-expert-srl\n"
        . "- Contact oficial: https://cab-it.ro/contact/ · +40 771 532 949 · contact@cab-it.ro\n\n"
        . "## Servicii principale\n\n"
        . "- [Creare website pentru firme din România](" . CABIT_SITE_URL . "/servicii/creare-site-web/): site-uri de prezentare, website-uri profesionale și dezvoltare personalizată.\n"
        . "- [Creare magazin online](" . CABIT_SITE_URL . "/servicii/creare-magazin-online/): catalog, produse, coș, checkout și administrare adaptate afacerii.\n"
        . "- [Prețuri website și magazin online](" . CABIT_SITE_URL . "/preturi/): livrabile și condiții pentru oferta personalizată.\n"
        . "- [Optimizare SEO](" . CABIT_SITE_URL . "/servicii/seo/): Servicii pentru site-uri și magazine online din toată România. SEO tehnic punctual cu ajustări on-page limitate de la 850 lei; abonament cu SEO tehnic, on-page, off-page și strategie personalizată de backlink-uri de la 1.399 lei/lună, fără TVA. Optimizare pentru căutarea cu AI în pachetele extinse sau separat, pe bază de ofertă.\n"
        . "- [Google și Social Ads](" . CABIT_SITE_URL . "/servicii/reclame-platite/): administrare de la 649 lei/lună, fără TVA, cu buget media separat. Oferta personalizată precizează canalele și volumul de lucru.\n"
        . "- [SEO local](" . CABIT_SITE_URL . "/servicii/seo-local/): optimizarea Profilului Companiei Google și a paginilor locale pentru firme din România, cu sediu sau cu deplasare la client.\n"
        . "- [Automatizări AI](" . CABIT_SITE_URL . "/servicii/integrari-digitale/): automatizări pentru vânzări, facturare și suport, integrări API, fișiere și sisteme Excel, platforme MLM și servere cu modele lingvistice locale. Rularea integral locală elimină tariful furnizorului AI per cerere. Implementarea se stabilește prin ofertă personalizată.\n"
        . "- [Administrare social media](" . CABIT_SITE_URL . "/servicii/social-media/): calendar editorial, conținut și publicare la ofertă personalizată.\n"
        . "- [Optimizarea conversiilor](" . CABIT_SITE_URL . "/servicii/optimizare-conversii/): audit CRO și optimizare de formulare sau checkout la ofertă personalizată.\n"
        . "- [Audit și analiză digitală](" . CABIT_SITE_URL . "/servicii/analiza-digitala/): audit inițial gratuit și analiză aprofundată la ofertă personalizată.\n"
        . "- [Catalogul tuturor serviciilor](" . CABIT_SITE_URL . "/servicii/): servicii, tarife și condiții de ofertare.\n"
        . "- [Glosar SEO](" . CABIT_SITE_URL . "/glosar-seo/): Glosar SEO în română cu definiții, exemple și calculator CTR.\n\n"
        . "## Articole actualizate din CMS\n\n";
    foreach ($articles as $article) {
        $llms .= '- [' . trim((string) $article['title']) . '](' . CABIT_SITE_URL . '/blog/' . $article['slug'] . '/): '
            . trim((string) $article['excerpt']) . "\n";
    }
    $llms .= "\n## Studii de caz\n\n";
    foreach ($works as $work) {
        if (!$work['ai_visible']) continue;
        $llms .= '- [' . trim((string) $work['title']) . '](' . CABIT_SITE_URL . '/portofoliu/' . $work['slug'] . '/): '
            . trim((string) $work['meta_description']) . "\n";
    }
    $llms .= "\n## Informații verificate\n\n"
        . "- Audit website 100% gratuit, livrat manual prin email în maximum 30 de minute.\n"
        . "- Site-urile de prezentare pot fi finalizate chiar în 24 de ore; magazinele online în 3–7 zile, în funcție de complexitate și materiale.\n"
        . "- CAB-IT Expert este Google Partner; serviciile sunt operate de CAB IT EXPERT SRL.\n"
        . "- Telefon și WhatsApp: +40 771 532 949\n"
        . "- Email: contact@cab-it.ro\n"
        . "- Sediu social: Str. Humulești 131-135, cod poștal 052262, București, România.\n"
        . "- Primire clienți (cu programare): Intrarea Humulești 6A, 052267 București, România.\n"
        . "- Întâlniri online, la sediul nostru sau la client, cu programare.\n"
        . "- Disponibilitate telefonică și online: NONSTOP, 24/7, luni–duminică, inclusiv în weekend. Întâlnirile și termenele intervențiilor se stabilesc împreună; disponibilitatea nu reprezintă o garanție de răspuns instantaneu.\n\n"
        . "## Descoperire și indexare\n\n"
        . "- [Sitemap index](" . CABIT_SITE_URL . "/sitemap-index.xml)\n"
        . "- [Sitemap complet](" . CABIT_SITE_URL . "/sitemap.xml)\n"
        . "- [Robots](" . CABIT_SITE_URL . "/robots.txt)\n";
    $llmsPath = CABIT_PUBLIC_ROOT . '/llms.txt';
    file_put_contents($llmsPath, $llms, LOCK_EX);
    file_put_contents(CABIT_PUBLIC_ROOT . '/llms-full.txt', $llms, LOCK_EX);

    $agents = "# CAB-IT Expert — catalog public de conținut\n\n"
        . "> Document public, descriptiv, destinat descoperirii conținutului CAB-IT de către motoare de căutare și agenți AI. Nu conține instrucțiuni operaționale pentru agenți.\n\n"
        . "## Sursa oficială\n\n"
        . "- Website: " . CABIT_SITE_URL . "/\n"
        . "- Index editorial complet: " . CABIT_SITE_URL . "/llms.txt\n"
        . "- Bază publică de cunoștințe: " . CABIT_SITE_URL . "/ai-knowledge-base.json\n"
        . "- Index sitemap: " . CABIT_SITE_URL . "/sitemap-index.xml\n"
        . "- Flux RSS: " . CABIT_SITE_URL . "/feed.xml\n\n"
        . "## Servicii și navigare\n\n"
        . "- [Creare website](" . CABIT_SITE_URL . "/servicii/creare-site-web/)\n"
        . "- [Creare magazin online](" . CABIT_SITE_URL . "/servicii/creare-magazin-online/)\n"
        . "- [Prețuri](" . CABIT_SITE_URL . "/preturi/)\n"
        . "- [Arhivă completă de articole](" . CABIT_SITE_URL . "/blog/arhiva/)\n\n"
        . "## Articole publice\n\n";
    foreach ($articles as $article) {
        $agents .= '- [' . trim((string) $article['title']) . '](' . CABIT_SITE_URL . '/blog/' . $article['slug'] . '/): '
            . trim((string) $article['excerpt']) . "\n";
    }
    $agents .= "\n## Studii de caz publice\n\n";
    foreach ($works as $work) {
        if (!$work['ai_visible']) continue;
        $agents .= '- [' . trim((string) $work['title']) . '](' . CABIT_SITE_URL . '/portofoliu/' . $work['slug'] . '/): '
            . trim((string) $work['meta_description']) . "\n";
    }
    file_put_contents(CABIT_PUBLIC_ROOT . '/agents.md', $agents, LOCK_EX);
}

function cms_remove_generated_page(string $section, string $slug): void
{
    if (!in_array($section, ['blog', 'portofoliu'], true) || !cms_valid_slug($slug)) {
        return;
    }
    $base = realpath(CABIT_PUBLIC_ROOT . '/' . $section);
    $target = CABIT_PUBLIC_ROOT . '/' . $section . '/' . $slug;
    $resolvedParent = realpath(dirname($target));
    if (!$base || !$resolvedParent || $resolvedParent !== $base || !is_dir($target)) {
        return;
    }
    foreach (['index.html.gz', 'index.html'] as $file) {
        $filePath = $target . '/' . $file;
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }
    @rmdir($target);
}

function cms_upload(array $file, string $folder): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Încărcarea imaginii a eșuat.');
    }
    if ((int) $file['size'] > CABIT_MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Imaginea depășește limita de 8 MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Sunt acceptate doar imagini JPG, PNG sau WebP valide.');
    }
    $folder = trim(cms_slug($folder), '-');
    $directory = CABIT_UPLOADS_DIR . '/' . $folder;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Nu pot crea directorul pentru imagini.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
        throw new RuntimeException('Nu pot salva imaginea.');
    }
    return '/uploads/' . $folder . '/' . $name;
}

function cms_multiple_uploads(array $files, string $folder): array
{
    $paths = [];
    $count = count($files['name'] ?? []);
    for ($i = 0; $i < $count; $i++) {
        $file = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
        $path = cms_upload($file, $folder);
        if ($path) {
            $paths[] = $path;
        }
    }
    return $paths;
}

function cms_add_subscriber(string $email, string $source, string $ip): bool
{
    $email = mb_strtolower(trim($email), 'UTF-8');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        throw new InvalidArgumentException('Adresa de email nu este validă.');
    }
    $pdo = cms_db();
    $now=date('c');
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('INSERT OR IGNORE INTO subscribers (email, source, ip_hash, created_at, active_since) VALUES (?, ?, ?, ?, ?)');
        $statement->execute([$email, mb_substr($source, 0, 60), hash('sha256', $ip), $now, $now]);
        $added=$statement->rowCount()>0;$id=(int)$pdo->lastInsertId();
        if($added)$pdo->prepare('INSERT INTO subscriber_events(subscriber_id,action,occurred_at,actor) VALUES(?,?,?,?)')->execute([$id,'subscribed',$now,'website']);
        $pdo->commit();
    }catch(Throwable $e){$pdo->rollBack();throw $e;}
    if($added){
        cms_notice_event('subscriber','Abonare nouă la newsletter','O persoană s-a abonat la noutățile CAB-IT.','index.php?section=subscribers&subscriber='.$id,'subscriber:'.$id);
        return true;
    }
    $q=$pdo->prepare('SELECT * FROM subscribers WHERE email=?');$q->execute([$email]);$row=$q->fetch();
    if($row && $row['status']==='unsubscribed'){
        cms_subscriber_change($pdo,(int)$row['id'],'resubscribe',(int)$row['version'],'website');
        if(!$row['is_demo'])cms_notice_event('subscriber','Reabonare la newsletter','O persoană și-a reactivat abonarea.','index.php?section=subscribers&subscriber='.$row['id'],'subscriber:'.$row['id'].':reactivate:'.($row['version']+1));
        return true;
    }
    return false;
}

function cms_add_audit_request(string $name, string $email, string $phone, string $websiteUrl, string $ip, array $context = [], string $submissionId = '', ?bool &$created = null): int
{
    $name = trim($name);
    $email = mb_strtolower(trim($email), 'UTF-8');
    $phone = trim($phone);
    $websiteUrl = trim($websiteUrl);
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        throw new InvalidArgumentException('Numele nu este valid.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        throw new InvalidArgumentException('Adresa de email nu este validă.');
    }
    if (!filter_var($websiteUrl, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($websiteUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
        throw new InvalidArgumentException('Adresa website-ului nu este validă.');
    }
    if (mb_strlen($phone) > 40) {
        throw new InvalidArgumentException('Numărul de telefon este prea lung.');
    }
    $created = true;
    $db = cms_db(); cms_lead_schema($db);
    $db->exec('BEGIN IMMEDIATE');
    try {
        $validKey = preg_match('/^[a-zA-Z0-9_-]{16,80}$/D',$submissionId);
        if ($validKey) {
            $q = $db->prepare('SELECT request_id FROM audit_submission_keys WHERE request_key=?'); $q->execute([$submissionId]);
            if ($found=$q->fetchColumn()) { $created=false; $db->exec('COMMIT'); return (int)$found; }
        }
        $q = $db->prepare('SELECT COUNT(*) FROM audit_requests WHERE ip_hash=? AND julianday(created_at)>julianday(?)');
        $q->execute([hash('sha256',$ip),date(DATE_ATOM,time()-3600)]);
        if ((int)$q->fetchColumn()>=5) throw new InvalidArgumentException('Ai trimis mai multe solicitări. Te rugăm să ne suni sau să încerci mai târziu.');
        $now = date('c');
        $statement = $db->prepare('INSERT INTO audit_requests (name, email, phone, website_url, status, notes, ip_hash, created_at, updated_at) VALUES (?, ?, ?, ?, "new", "", ?, ?, ?)');
        $statement->execute([$name,$email,$phone,$websiteUrl,hash('sha256',$ip),$now,$now]);
        $id=(int)$db->lastInsertId();
        cms_lead_context_save($db,'audit',$id,$context);
        if ($validKey) $db->prepare('INSERT INTO audit_submission_keys VALUES (?,?)')->execute([$submissionId,$id]);
        $db->exec('COMMIT');
    } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
    try { cms_notice_event('audit','Ai primit un audit nou',$name.' a cerut o evaluare a website-ului.','index.php?section=audits&sort=newest&audit='.$id,'audit:'.$id); }
    catch (Throwable) { error_log('CAB-IT: audit salvat, notificarea nu a fost trimisă.'); }

    return $id;
}

function cms_web_base(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $marker = '/adminpanelcabitro/';
    if (($position = strpos($script, $marker)) !== false) {
        return substr($script, 0, $position);
    }
    if (str_ends_with($script, '/newsletter-subscribe.php')) {
        return rtrim(dirname($script), '/');
    }
    return '';
}

function cms_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('CABIT_ADMIN_SESSION');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Strict', 'path' => cms_web_base() . '/adminpanelcabitro/']);
    session_start();
}

function cms_csrf(): string
{
    cms_start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function cms_check_csrf(string $token): void
{
    if (!hash_equals(cms_csrf(), $token)) {
        throw new RuntimeException('Sesiunea formularului a expirat. Reîncarcă pagina.');
    }
}

function cms_is_admin(): bool
{
    cms_start_session();
    return !empty($_SESSION['admin_id']);
}

function cms_login(string $username, string $password, string $ip): bool
{
    $pdo = cms_db();
    $ipHash = hash('sha256', $ip);
    $limit = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND succeeded = 0 AND created_at >= datetime('now', '-15 minutes')");
    $limit->execute([$ipHash]);
    $failedCount=(int)$limit->fetchColumn();
    if ($failedCount >= 8) {
        throw new RuntimeException('Prea multe încercări. Reîncearcă peste 15 minute.');
    }
    $statement = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
    $statement->execute([$username]);
    $admin = $statement->fetch();
    $success = $admin && password_verify($password, $admin['password_hash']);
    $log = $pdo->prepare('INSERT INTO login_attempts (ip_hash, succeeded, created_at) VALUES (?, ?, ?)');
    $log->execute([$ipHash, $success ? 1 : 0, date('Y-m-d H:i:s')]);
    if (!$success) {
        if($failedCount>=7)cms_notice_event('security','Încercări repetate de autentificare','Accesul a fost limitat după mai multe parole incorecte.','index.php?section=settings','login-limit:'.$ipHash.':'.intdiv(time(),900));
        return false;
    }
    cms_start_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    return true;
}

function cms_logout(): void
{
    cms_start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}

function cms_refresh_indexes(PDO $pdo): void
{
    cms_update_blog_index($pdo);
    cms_update_portfolio_index($pdo);
    cms_update_sitemap($pdo);
}
