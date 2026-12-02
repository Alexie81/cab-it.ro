<?php
declare(strict_types=1);

require_once __DIR__ . '/../cabit-cms/bootstrap.php';
require_once __DIR__ . '/../cabit-cms/remember-login.php';
require_once __DIR__ . '/../cabit-cms/notifications.php';
require_once __DIR__ . '/../cabit-cms/editorial-admin.php';

cms_start_session();
$pdo = cms_db();
cms_resume_device($pdo);
$base = cms_web_base();

function admin_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function admin_is_ajax(): bool
{
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || (string) ($_POST['_ajax'] ?? '') === '1';
}

function admin_redirect(string $section = 'dashboard', array $params = []): never
{
    $query = http_build_query(array_merge(['section' => $section], $params));
    if (admin_is_ajax()) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => true, 'redirect' => 'index.php?' . $query], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    header('Location: index.php?' . $query);
    exit;
}

function admin_post(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function admin_delete_upload(?string $publicPath): void
{
    if (!$publicPath || !str_starts_with($publicPath, '/uploads/')) {
        return;
    }
    $path = CABIT_PUBLIC_ROOT . str_replace('/', DIRECTORY_SEPARATOR, $publicPath);
    $uploads = realpath(CABIT_UPLOADS_DIR);
    $resolved = realpath($path);
    if ($uploads && $resolved && str_starts_with($resolved, $uploads . DIRECTORY_SEPARATOR) && is_file($resolved)) {
        unlink($resolved);
    }
}

function admin_article_by_id(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare('SELECT * FROM articles WHERE id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function admin_work_by_id(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare('SELECT w.*, c.name AS category_name FROM works w LEFT JOIN categories c ON c.id = w.category_id WHERE w.id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function admin_icon(string $name): string
{
    if ($name === 'whatsapp') {
        return '<img src="' . cms_e(cms_web_base() . '/assets/img/partners/whatsapp-official.svg') . '" width="20" height="20" alt="" aria-hidden="true">';
    }
    $paths = [
        'edit' => '<path d="m15 4 5 5M4 20l5-1L21 7a2 2 0 0 0-5-5L4 14v6Z"/>',
        'trash' => '<path d="M4 6h16M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4M3 5 1 8m20-3 2 3"/>',
        'menu' => '<path d="M4 7h16M4 12h12M4 17h8"/>',
        'sidebar' => '<rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/>',
        'visitors' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 4v2"/>',
        'account' => '<circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="16" rx="3"/><path d="M7.5 3v4m9-4v4m-13 3.5h17M8 14h2m4 0h2m-8 3h2"/>',
        'close' => '<path d="m7 7 10 10M17 7 7 17"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'chevron' => '<path d="m9 6 6 6-6 6"/>',
        'expand' => '<path d="M8 3H3v5m13-5h5v5M3 16v5h5m8 0h5v-5"/>',
        'collapse' => '<path d="M3 8h5V3m8 0v5h5M8 21v-5H3m18 0h-5v5"/>',
        'lock' => '<rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>',
        'shield' => '<path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z"/><path d="m8 12 3 3 5-6"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="m3 3 18 18M10.5 5.1A11 11 0 0 1 12 5c6 0 10 7 10 7a21 21 0 0 1-3.1 3.8M6.2 6.2A22 22 0 0 0 2 12s4 7 10 7a12 12 0 0 0 5.5-1.5M10 10a3 3 0 0 0 4 4"/>',
        'external' => '<path d="M8 16 18 6M9 6h9v9"/>',
        'logout' => '<path d="M10 4H5v16h5m5-12 4 4-4 4M9 12h10"/>',
        'phone' => '<path d="m6 3 3 1 1 4-2 2c1 3 3 5 6 6l2-2 4 1 1 3c0 2-2 3-4 3C10 20 4 14 3 7c0-2 1-4 3-4Z"/>',
        'chart' => '<path d="M4 19h16M6 15l4-5 4 2 5-7"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'audits' => '<path d="M9 5h6"/><path d="M9 3h6a2 2 0 0 1 2 2v1h2a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h2V5a2 2 0 0 1 2-2Z"/><path d="m8 14 2.2 2.2L16.5 10"/>',
        'articles' => '<path d="M6 3h9l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v5h5M8 12h7M8 16h7"/>',
        'portfolio' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/>',
        'prices' => '<path d="M3 4h8l10 10-7 7L3 10V4Z"/><circle cx="7.5" cy="8" r="1"/>',
        'categories' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4z"/><path d="M17 14v6M14 17h6"/>',
        'subscribers' => '<path d="M4 5h16v14H4z"/><path d="m4 7 8 6 8-6"/><path d="M18 3v4M16 5h4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-4V21a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L4.2 17l.1-.1a1.7 1.7 0 0 0 .3-1.9A1.7 1.7 0 0 0 3 14H2.8v-4H3a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L4.2 7 7 4.2l.1.1A1.7 1.7 0 0 0 9 4.6 1.7 1.7 0 0 0 10 3V2.8h4V3a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2v4H21a1.7 1.7 0 0 0-1.6 1Z"/>',
    ];
    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ($paths[$name==='notifications'?'bell':$name] ?? $paths['dashboard']) . '</svg>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_post('action') === 'login') {
    try {
        cms_check_csrf(admin_post('csrf'));
        if (!cms_login(admin_post('username'), (string) ($_POST['password'] ?? ''), $_SERVER['REMOTE_ADDR'] ?? '')) {
            throw new RuntimeException('Utilizator sau parolă incorectă.');
        }
        cms_forget_device($pdo);
        if (admin_post('remember') === '1') {
            cms_remember_device($pdo);
        }
        cms_refresh_indexes($pdo);
        admin_flash('Autentificare reușită.');
        admin_redirect();
    } catch (Throwable $error) {
        $loginError = $error->getMessage();
    }
}

if (!cms_is_admin()) {
    ?><!doctype html>
    <html lang="ro-RO">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width,initial-scale=1">
      <meta name="robots" content="noindex,nofollow">
      <meta name="theme-color" content="#008f84">
      <title>Autentificare CMS | Cab-IT Expert</title>
      <link rel="icon" type="image/png" href="<?= cms_e($base . '/img/logo.png?v=20260719-1') ?>">
      <link rel="apple-touch-icon" href="<?= cms_e($base . '/img/logo.png?v=20260719-1') ?>">
      <link rel="stylesheet" href="styles.css?v=20261201-login"><link rel="manifest" href="app.webmanifest">
    </head>
    <body class="admin-login-page">
      <main class="admin-login-shell">
        <section class="admin-login-intro" aria-label="Cab-IT Expert CMS">
          <div class="admin-login-orbit" aria-hidden="true">
            <span></span><span></span><span></span>
            <img src="<?= cms_e($base . '/img/logo.png') ?>" alt="">
          </div>
          <span class="admin-login-badge"><i aria-hidden="true"></i> CAB-IT CMS</span>
          <div class="admin-login-intro-copy">
            <h2>Conținutul tău,<br><em>într-un singur loc.</em></h2>
            <p>Articole, proiecte, audituri și abonați.</p>
          </div>
        </section>
        <section class="admin-login-card">
          <div class="admin-login-brand">
            <img src="<?= cms_e($base . '/img/logo_home.png') ?>" alt="Cab-IT Expert">
          </div>
          <h1>Bine ai revenit.</h1>
          <p>Autentifică-te în panoul de administrare.</p>
          <?php if (!empty($loginError)): ?><div class="admin-alert is-error" role="alert"><?= cms_e($loginError) ?></div><?php endif; ?>
          <form method="post">
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="csrf" value="<?= cms_e(cms_csrf()) ?>">
            <label>Utilizator
              <span class="admin-login-input"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.6"/><path d="M5 20v-1a7 7 0 0 1 14 0v1"/></svg><input name="username" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Numele de utilizator" value="<?= cms_e(admin_post('username')) ?>" required></span>
            </label>
            <label>Parolă
              <span class="admin-login-input"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4.5" y="10" width="15" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></svg><input type="password" name="password" autocomplete="current-password" placeholder="Parola contului" required></span>
            </label>
            <label class="admin-remember">
              <span><strong>Ține-mă minte</strong><small id="remember-duration">30 de zile pe acest dispozitiv</small></span>
              <input type="checkbox" name="remember" value="1" role="switch" aria-label="Ține-mă minte" aria-describedby="remember-duration" <?= admin_post('remember') === '1' ? 'checked' : '' ?>>
              <i aria-hidden="true"></i>
            </label>
            <button type="submit">Intră în panou <span aria-hidden="true">›</span></button>
          </form>
          <div class="admin-login-foot"><a class="admin-back" href="<?= cms_e($base . '/') ?>"><span aria-hidden="true">‹</span> Înapoi la site</a></div>
        </section>
      </main>
    </body>
    </html><?php
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'subscribers') {
    try {
        $input=$_GET;if(!array_key_exists('status',$input))$input['status']='active';
        $filter=cms_subscriber_filter($input);
        header('Cache-Control: private, no-store');
        cms_subscriber_excel($pdo,$filter)->downloadAs('abonati-cabit-'.date('Y-m-d').'.xlsx');exit;
    }catch(InvalidArgumentException $e){admin_flash($e->getMessage(),'error');admin_redirect('subscribers');}
}

if (isset($_GET['export']) && $_GET['export'] === 'audits') {
    require_once __DIR__ . '/../cabit-cms/audit-excel.php';
    try {
        $filter = cms_audit_filters($_GET);
        $rows = cms_audit_rows($pdo, $filter, false);
        $book = cms_audit_excel($rows, $filter);
        header('Cache-Control: private, no-store');
        $book->downloadAs('audituri-cabit-' . ($filter['from'] ? $filter['from']->format('Y-m-d') . '_' . $filter['until']->format('Y-m-d') : 'toata-perioada') . '.xlsx');
        exit;
    } catch (InvalidArgumentException $exception) {
        admin_flash($exception->getMessage(), 'error');
        admin_redirect('audits');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        cms_check_csrf(admin_post('csrf'));
        $action = admin_post('action');

        if ($action === 'logout') {
            cms_push_revoke_current_device((int)$_SESSION['admin_id']);
            cms_forget_device($pdo);
            cms_logout();
            header('Location: index.php');
            exit;
        }

        if ($action === 'upload_editor_image') {
            $path = cms_upload($_FILES['editor_image'] ?? [], 'editor-content');
            if (!$path) {
                throw new RuntimeException('Selectează o imagine pentru încărcare.');
            }
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => true, 'url' => $path], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'save_editorial' || $action === 'delete_editorial') {
            $slug=admin_post('editorial_slug');$old=cms_editorial_record($slug);
            if(!$old)throw new RuntimeException('Articolul nu mai există.');
            if($action==='delete_editorial'){
                cms_editorial_change($slug,admin_post('editorial_revision'),null,null);
                admin_flash('Articolul a fost șters din calendar și de pe site.');admin_redirect('articles');
            }
            $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',admin_post('date_published'),new DateTimeZone('Europe/Bucharest'));
            if(!$date||$date->format('Y-m-d\TH:i')!==admin_post('date_published'))throw new RuntimeException('Data și ora publicării nu sunt valide.');
            $record=array_replace($old,['title'=>admin_post('title'),'seo_title'=>admin_post('seo_title'),'meta_description'=>admin_post('meta_description'),'excerpt'=>admin_post('excerpt'),'content'=>cms_sanitize_html((string)($_POST['content']??'')),'date_published'=>$date->format('c'),'updated_at'=>date('c')]);
            if(mb_strlen($record['title'])<3||mb_strlen($record['seo_title'])<10||mb_strlen($record['meta_description'])<50||mb_strlen($record['excerpt'])<20||$record['content']==='')throw new RuntimeException('Completează titlul, descrierea SEO, rezumatul și conținutul.');
            if(!empty($_FILES['cover_image'])){$uploaded=cms_upload($_FILES['cover_image'],'blog-'.$slug);if($uploaded)$record['cover_image']=$uploaded;}
            cms_editorial_change($slug,admin_post('editorial_revision'),$record,cms_article_page($record));
            admin_flash($date->getTimestamp()>time()?'Articolul programat a fost salvat. Publicarea rămâne la data aleasă.':'Articolul și informațiile publice au fost actualizate.');
            admin_redirect('articles',['edit_editorial'=>$slug]);
        }

        if ($action === 'save_article') {
            $id = (int) ($_POST['id'] ?? 0);
            $old = $id ? admin_article_by_id($pdo, $id) : null;
            $title = admin_post('title');
            $seoTitle = admin_post('seo_title');
            $description = admin_post('meta_description');
            $slug = cms_slug(admin_post('slug') ?: $title);
            $excerpt = admin_post('excerpt');
            $content = cms_sanitize_html((string) ($_POST['content'] ?? ''));
            $datePublished = admin_post('date_published') ?: date('Y-m-d');
            if (mb_strlen($title) < 3 || mb_strlen($seoTitle) < 10 || mb_strlen($description) < 50 || mb_strlen($excerpt) < 20 || $content === '' || !cms_valid_slug($slug)) {
                throw new RuntimeException('Completează toate câmpurile. Descrierea SEO trebuie să aibă cel puțin 50 de caractere.');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datePublished)) {
                throw new RuntimeException('Data articolului nu este validă.');
            }
            $cover = $old['cover_image'] ?? '/assets/img/hero/hero-3.webp';
            if (!empty($_FILES['cover_image'])) {
                $uploaded = cms_upload($_FILES['cover_image'], 'blog-' . $slug);
                if ($uploaded) {
                    if ($old && $old['cover_image'] !== $uploaded) {
                        admin_delete_upload($old['cover_image']);
                    }
                    $cover = $uploaded;
                }
            }
            $now = date('c');
            $pdo->beginTransaction();
            if ($old) {
                $statement = $pdo->prepare('UPDATE articles SET title=?, seo_title=?, meta_description=?, slug=?, excerpt=?, content=?, cover_image=?, date_published=?, updated_at=? WHERE id=?');
                $statement->execute([$title, $seoTitle, $description, $slug, $excerpt, $content, $cover, $datePublished, $now, $id]);
            } else {
                $statement = $pdo->prepare('INSERT INTO articles (title, seo_title, meta_description, slug, excerpt, content, cover_image, date_published, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $statement->execute([$title, $seoTitle, $description, $slug, $excerpt, $content, $cover, $datePublished, $now, $now]);
                $id = (int) $pdo->lastInsertId();
            }
            $article = admin_article_by_id($pdo, $id);
            if ($old && $old['slug'] !== $slug) {
                cms_remove_generated_page('blog', $old['slug']);
            }
            cms_generate_article($article);
            cms_update_blog_index($pdo);
            cms_update_sitemap($pdo);
            $pdo->commit();
            $draftKey=admin_post('notification_draft_key');
            if($draftKey){cms_notice_db()->prepare('DELETE FROM article_drafts WHERE draft_key=? AND admin_id=?')->execute([$draftKey,(int)$_SESSION['admin_id']]);cms_notice_db()->prepare("DELETE FROM notices WHERE kind='draft' AND url=? AND admin_id=?")->execute(['index.php?section=articles&draft='.rawurlencode($draftKey),(int)$_SESSION['admin_id']]);}
            admin_flash('Articolul a fost salvat și pagina indexabilă a fost generată.');
            admin_redirect('articles', ['edit' => $id]);
        }

        if ($action === 'delete_article') {
            $id = (int) ($_POST['id'] ?? 0);
            $article = admin_article_by_id($pdo, $id);
            if (!$article) {
                throw new RuntimeException('Articolul nu există.');
            }
            $pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
            cms_remove_generated_page('blog', $article['slug']);
            admin_delete_upload($article['cover_image']);
            cms_update_blog_index($pdo);
            cms_update_sitemap($pdo);
            admin_flash('Articolul și pagina lui au fost șterse.');
            admin_redirect('articles');
        }

        if ($action === 'save_category') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = admin_post('name');
            $slug = cms_slug(admin_post('slug') ?: $name);
            if (mb_strlen($name) < 2 || !cms_valid_slug($slug)) {
                throw new RuntimeException('Numele categoriei nu este valid.');
            }
            if ($id) {
                $pdo->prepare('UPDATE categories SET name=?, slug=? WHERE id=?')->execute([$name, $slug, $id]);
            } else {
                $pdo->prepare('INSERT INTO categories (name, slug, created_at) VALUES (?, ?, ?)')->execute([$name, $slug, date('c')]);
            }
            cms_update_portfolio_index($pdo);
            admin_flash('Categoria a fost salvată.');
            admin_redirect('categories');
        }

        if ($action === 'delete_category') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            cms_update_portfolio_index($pdo);
            admin_flash('Categoria a fost ștearsă. Lucrările asociate au rămas fără categorie.');
            admin_redirect('categories');
        }

        if ($action === 'save_work') {
            $id = (int) ($_POST['id'] ?? 0);
            $old = $id ? admin_work_by_id($pdo, $id) : null;
            $title = admin_post('title');
            $seoTitle = admin_post('seo_title');
            $description = admin_post('meta_description');
            $slug = cms_slug(admin_post('slug') ?: $title);
            $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
            $objective = cms_sanitize_html((string) ($_POST['objective'] ?? ''));
            $workDone = cms_sanitize_html((string) ($_POST['work_done'] ?? ''));
            $results = cms_sanitize_html((string) ($_POST['results'] ?? ''));
            $testimonial = cms_sanitize_html((string) ($_POST['testimonial'] ?? ''));
            $externalUrl = admin_post('external_url');
            $dateAdded = admin_post('date_added') ?: date('Y-m-d');
            if (mb_strlen($title) < 3 || mb_strlen($seoTitle) < 10 || mb_strlen($description) < 50 || mb_strlen(strip_tags($objective)) < 20 || mb_strlen(strip_tags($workDone)) < 20 || mb_strlen(strip_tags($results)) < 20 || !cms_valid_slug($slug)) {
                throw new RuntimeException('Completează titlul, câmpurile SEO, obiectivul, lucrările și rezultatele.');
            }
            if ($externalUrl !== '' && !filter_var($externalUrl, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('URL-ul extern nu este valid.');
            }
            $cover = $old['cover_image'] ?? '/assets/img/hero/hero-3.webp';
            if (!empty($_FILES['cover_image'])) {
                $uploaded = cms_upload($_FILES['cover_image'], 'portfolio-' . $slug);
                if ($uploaded) {
                    if ($old && $old['cover_image'] !== $uploaded) {
                        admin_delete_upload($old['cover_image']);
                    }
                    $cover = $uploaded;
                }
            }
            $now = date('c');
            $pdo->beginTransaction();
            if ($old) {
                $statement = $pdo->prepare('UPDATE works SET title=?, seo_title=?, meta_description=?, slug=?, category_id=?, objective=?, work_done=?, results=?, testimonial=?, external_url=?, cover_image=?, date_added=?, updated_at=? WHERE id=?');
                $statement->execute([$title, $seoTitle, $description, $slug, $categoryId, $objective, $workDone, $results, $testimonial, $externalUrl, $cover, $dateAdded, $now, $id]);
            } else {
                $statement = $pdo->prepare('INSERT INTO works (title, seo_title, meta_description, slug, category_id, objective, work_done, results, testimonial, external_url, cover_image, date_added, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $statement->execute([$title, $seoTitle, $description, $slug, $categoryId, $objective, $workDone, $results, $testimonial, $externalUrl, $cover, $dateAdded, $now, $now]);
                $id = (int) $pdo->lastInsertId();
            }
            if (!empty($_FILES['gallery_images'])) {
                $paths = cms_multiple_uploads($_FILES['gallery_images'], 'portfolio-' . $slug);
                $sort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM work_images WHERE work_id = ' . $id)->fetchColumn();
                $insertImage = $pdo->prepare('INSERT INTO work_images (work_id, path, alt_text, sort_order) VALUES (?, ?, ?, ?)');
                foreach ($paths as $path) {
                    $insertImage->execute([$id, $path, $title, ++$sort]);
                }
            }
            $work = admin_work_by_id($pdo, $id);
            if ($old && $old['slug'] !== $slug) {
                cms_remove_generated_page('portofoliu', $old['slug']);
            }
            cms_generate_work($pdo, $work);
            cms_update_portfolio_index($pdo);
            cms_update_sitemap($pdo);
            $pdo->commit();
            admin_flash('Lucrarea a fost salvată, galeria actualizată și pagina indexabilă generată.');
            admin_redirect('portfolio', ['edit' => $id]);
        }

        if ($action === 'delete_work') {
            $id = (int) ($_POST['id'] ?? 0);
            $work = admin_work_by_id($pdo, $id);
            if (!$work) {
                throw new RuntimeException('Lucrarea nu există.');
            }
            foreach (cms_work_images($pdo, $id) as $image) {
                admin_delete_upload($image['path']);
            }
            admin_delete_upload($work['cover_image']);
            $pdo->prepare('DELETE FROM works WHERE id = ?')->execute([$id]);
            cms_remove_generated_page('portofoliu', $work['slug']);
            cms_update_portfolio_index($pdo);
            cms_update_sitemap($pdo);
            admin_flash('Lucrarea și pagina ei au fost șterse.');
            admin_redirect('portfolio');
        }

        if ($action === 'delete_work_image') {
            $imageId = (int) ($_POST['image_id'] ?? 0);
            $statement = $pdo->prepare('SELECT wi.*, w.id AS work_id FROM work_images wi JOIN works w ON w.id = wi.work_id WHERE wi.id = ?');
            $statement->execute([$imageId]);
            $image = $statement->fetch();
            if (!$image) {
                throw new RuntimeException('Imaginea nu există.');
            }
            admin_delete_upload($image['path']);
            $pdo->prepare('DELETE FROM work_images WHERE id = ?')->execute([$imageId]);
            $work = admin_work_by_id($pdo, (int) $image['work_id']);
            cms_generate_work($pdo, $work);
            admin_flash('Imaginea a fost eliminată din galerie.');
            admin_redirect('portfolio', ['edit' => (int) $image['work_id']]);
        }

        if ($action === 'delete_subscriber') {
            cms_subscriber_change($pdo,(int)($_POST['id']??0),'delete',(int)($_POST['version']??0),'admin:'.(int)$_SESSION['admin_id']);
            admin_flash('Contactul a fost șters și dezabonat.');
            admin_redirect('subscribers');
        }

        if ($action === 'update_audit') {
            $id = (int) ($_POST['id'] ?? 0);
            $status = admin_post('status');
            $notes = mb_substr(admin_post('notes'), 0, 3000);
            if (!in_array($status, ['new', 'in_progress', 'delivered'], true)) {
                throw new RuntimeException('Statusul auditului nu este valid.');
            }
            $existingQuery = $pdo->prepare('SELECT delivered_at, status FROM audit_requests WHERE id = ?');
            $existingQuery->execute([$id]);
            $existing = $existingQuery->fetch();
            if (!$existing) throw new RuntimeException('Solicitarea nu mai există. Reîncarcă lista.');
            $deliveredAt = $status === 'delivered' ? ($existing['delivered_at'] ?: date('c')) : null;
            $statement = $pdo->prepare('UPDATE audit_requests SET status = ?, notes = ?, updated_at = ?, delivered_at = ? WHERE id = ?');
            $statement->execute([$status, $notes, date('c'), $deliveredAt, $id]);
            admin_flash('Solicitarea de audit a fost actualizată.');
            admin_redirect('audits', array_intersect_key(array_filter($_GET, 'is_string'), array_flip(['q', 'status', 'period', 'from', 'until', 'sort', 'page', 'per_page'])));
        }

        if ($action === 'delete_audit') {
            $pdo->prepare('DELETE FROM audit_requests WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            admin_flash('Solicitarea de audit a fost ștearsă.');
            admin_redirect('audits', array_intersect_key(array_filter($_GET, 'is_string'), array_flip(['q', 'status', 'period', 'from', 'until', 'sort', 'page', 'per_page'])));
        }

        if ($action === 'change_password') {
            $adminId = (int) $_SESSION['admin_id'];
            $statement = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
            $statement->execute([$adminId]);
            $hash = (string) $statement->fetchColumn();
            $current = (string) ($_POST['current_password'] ?? '');
            $new = (string) ($_POST['new_password'] ?? '');
            $confirmation = (string) ($_POST['confirm_password'] ?? '');
            if (!password_verify($current, $hash) || mb_strlen($new, 'UTF-8') < 6 || $new !== $confirmation) {
                throw new RuntimeException('Parola curentă sau confirmarea nu este corectă. Parola nouă trebuie să aibă minimum 6 caractere.');
            }
            $pdo->prepare('UPDATE admins SET password_hash=?, updated_at=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), date('c'), $adminId]);
            cms_forget_device($pdo);
            cms_notice_event('security','Parola contului a fost schimbată','Dacă nu ai făcut tu schimbarea, verifică imediat securitatea contului.','index.php?section=settings','password:'.$adminId.':'.time());
            cms_notice_db()->prepare("DELETE FROM notices WHERE admin_id=? AND kind='security' AND title='Schimbă parola inițială'")->execute([$adminId]);
            admin_flash('Parola a fost schimbată.');
            admin_redirect('settings');
        }
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMessage = $error instanceof PDOException && str_contains($error->getMessage(), 'UNIQUE') ? 'Slugul sau numele există deja.' : $error->getMessage();
        if (admin_is_ajax()) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => false, 'message' => $errorMessage], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $failedAction = admin_post('action');
        if (in_array($failedAction, ['save_article', 'save_editorial', 'save_work', 'save_category'], true)) {
            $_SESSION['form_recovery'] = ['action' => $failedAction, 'values' => $_POST];
        }
        admin_flash($errorMessage, 'error');
        if ($failedAction === 'save_editorial') admin_redirect('articles',['edit_editorial'=>admin_post('editorial_slug')]);
        if ($failedAction === 'save_article') {
            $articleId = (int) ($_POST['id'] ?? 0);
            admin_redirect('articles', $articleId ? ['edit' => $articleId] : ['new' => 1]);
        }
        if ($failedAction === 'save_work') {
            $workId = (int) ($_POST['id'] ?? 0);
            admin_redirect('portfolio', $workId ? ['edit' => $workId] : ['new' => 1]);
        }
        if ($failedAction === 'save_category') {
            $categoryId = (int) ($_POST['id'] ?? 0);
            admin_redirect('categories', $categoryId ? ['edit' => $categoryId] : []);
        }
        admin_redirect($_GET['section'] ?? admin_post('return_section', 'dashboard'));
    }
}

$section = (string) ($_GET['section'] ?? 'dashboard');
require_once __DIR__.'/../cabit-cms/articles-list.php';
$articleLibrary = cms_article_library($pdo);
if (isset($_GET['preview_editorial'])) {
    $previewSlug=is_string($_GET['preview_editorial'])?$_GET['preview_editorial']:'';
    $previewRows=array_filter($articleLibrary,static fn($row)=>$row['source']==='calendar'&&$row['slug']===$previewSlug);
    header('Cache-Control: private, no-store');header('X-Robots-Tag: noindex, nofollow');
    header('Content-Type: text/html; charset=UTF-8');header('X-Content-Type-Options: nosniff');
    if (!$previewRows || !is_readable(CABIT_EDITORIAL_DIR.'/articles/'.$previewSlug.'.html')) {http_response_code(404);echo 'Previzualizare indisponibilă.';exit;}
    $previewHtml=(string)file_get_contents(CABIT_EDITORIAL_DIR.'/articles/'.$previewSlug.'.html');
    // The preview stays authenticated. A base URL resolves the original article assets.
    $previewHtml=preg_replace('~<head>~','<head><base href="'.cms_e($base.'/blog/'.$previewSlug.'/').'">',$previewHtml,1);
    echo $previewHtml;exit;
}
$sectionNames = ['dashboard' => 'Dashboard', 'notifications'=>'Notificări', 'audits' => 'Audituri', 'articles' => 'Articole', 'portfolio' => 'Portofoliu', 'categories' => 'Categorii', 'prices' => 'Prețuri', 'subscribers' => 'Abonați', 'settings' => 'Securitate'];
if (!isset($sectionNames[$section])) {
    $section = 'dashboard';
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$formRecovery = $_SESSION['form_recovery'] ?? null;
unset($_SESSION['form_recovery']);
$counts = [
    'articles' => count(array_filter($articleLibrary,static fn($row)=>$row['status']==='published')),
    'works' => (int) $pdo->query('SELECT COUNT(*) FROM works')->fetchColumn(),
    'categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'subscribers' => (int) $pdo->query("SELECT COUNT(*) FROM subscribers WHERE status='active' AND is_demo=0")->fetchColumn(),
    'audits' => (int) $pdo->query('SELECT COUNT(*) FROM audit_requests WHERE is_demo = 0')->fetchColumn(),
    'new_audits' => (int) $pdo->query('SELECT COUNT(*) FROM audit_requests WHERE status = "new" AND is_demo = 0')->fetchColumn(),
];
$csrf = cms_csrf();
?><!doctype html>
<html lang="ro-RO">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow">
  <title>Admin Cab-IT Expert · <?= cms_e($sectionNames[$section]) ?></title><link rel="icon" type="image/png" href="<?= cms_e($base . '/img/logo.png?v=20260719-1') ?>"><link rel="apple-touch-icon" href="<?= cms_e($base . '/img/logo.png?v=20260719-1') ?>"><link rel="stylesheet" href="styles.css?v=20261201-mobile-final"><link rel="stylesheet" href="editor.css?v=20260719-4"><link rel="stylesheet" href="cms-dialogs.css?v=20261201-audits3"><?php if ($section === 'audits'): ?><link rel="stylesheet" href="audits.css?v=20261201-audits3"><?php endif; ?>
<link rel="manifest" href="app.webmanifest"><meta name="theme-color" content="#f4f7fc"><meta name="apple-mobile-web-app-capable" content="yes"><link rel="stylesheet" href="notifications.css?v=20261201-notices3">
<?php if ($section === 'prices'): ?><link rel="stylesheet" href="prices.css?v=20261202-2"><?php endif; ?>
<?php if ($section === 'articles'): ?><link rel="stylesheet" href="articles.css?v=20261202-4"><?php endif; ?>
<?php if ($section === 'categories'): ?><link rel="stylesheet" href="categories.css?v=20261201-cats1"><?php endif; ?>
<?php if ($section === 'subscribers'): ?><link rel="stylesheet" href="subscribers.css?v=20261201-subs4"><?php endif; ?>
</head>
<body class="admin-app" data-admin-section="<?= cms_e($section) ?>">
  <aside class="cms-sidebar" id="cms-menu" aria-label="Meniu de administrare">
    <div class="cms-grip" aria-hidden="true"></div>
    <div class="cms-sheet-head">
      <a class="cms-brand" href="?section=dashboard" aria-label="CAB-IT Expert · Dashboard"><img src="<?= cms_e($base . '/assets/img/brand/cab-it-header-symbol-clean.webp') ?>" width="34" height="32" alt=""><span>CAB-IT Expert<small>Administrare</small></span></a>
      <button class="cms-rail-toggle" type="button" aria-controls="cms-menu" aria-expanded="true" aria-label="Restrânge meniul lateral" title="Restrânge meniul lateral" hidden><?= admin_icon('sidebar') ?></button>
      <button class="cms-menu-close" type="button" aria-label="Închide meniul"><?= admin_icon('close') ?></button>
    </div>
    <nav aria-label="Secțiunile panoului">
      <?php $badges = ['audits' => $counts['new_audits'], 'articles' => $counts['articles'], 'portfolio' => $counts['works'], 'categories' => $counts['categories'], 'subscribers' => $counts['subscribers']];
      foreach ($sectionNames as $key => $label): ?>
        <?php if (isset(['dashboard' => 'Activitate', 'articles' => 'Conținut', 'subscribers' => 'Administrare'][$key])): ?><div class="cms-nav-group"><?= ['dashboard' => 'Activitate', 'articles' => 'Conținut', 'subscribers' => 'Administrare'][$key] ?></div><?php endif; ?>
        <a href="?section=<?= $key ?>" class="cms-nav-link" title="<?= cms_e($label) ?>" <?= $key === $section ? 'aria-current="page"' : '' ?>>
          <i class="cms-icon cms-tone-<?= $key ?>"><?= admin_icon($key) ?></i><span class="cms-nav-label"><?= cms_e($label) ?></span>
          <?php if (isset($badges[$key])): ?><span class="cms-count"><?= $badges[$key] ?><?= $key === 'audits' ? '<span class="cms-sr"> noi</span>' : '' ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <a class="cms-nav-link cms-menu-site" href="<?= cms_e($base . '/') ?>" target="_blank" rel="noopener"><i class="cms-icon"><?= admin_icon('external') ?></i><span class="cms-nav-label">Vezi site-ul</span></a>
    </nav>
    <form class="cms-account" method="post">
      <span class="cms-account-identity">
        <i class="cms-account-avatar" aria-hidden="true"><?= admin_icon('account') ?></i>
        <span class="cms-account-name"><small>Conectat ca</small> <strong><?= cms_e((string) $_SESSION['admin_username']) ?></strong></span>
      </span>
      <input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>">
      <button type="submit" title="Ieșire din cont" aria-label="Ieșire din cont"><?= admin_icon('logout') ?><span>Ieșire</span></button>
    </form>
  </aside>
  <noscript><style>@media(max-width:820px){body .cms-sidebar{position:static;width:auto;max-height:none;transform:none;visibility:visible}body .admin-menu-button,body .cms-menu-close,body .cms-grip{display:none}}</style></noscript>
  <div class="cms-menu-backdrop" aria-hidden="true"></div>
  <div class="admin-shell">
    <header class="cms-toolbar">
      <button class="admin-menu-button" type="button" aria-controls="cms-menu" aria-expanded="false" aria-label="Deschide meniul"><?= admin_icon('menu') ?> Meniu</button>
      <a class="cms-toolbar-brand" href="<?= $section === 'dashboard' ? '#content-heading' : '?section=dashboard' ?>" aria-label="CAB-IT Expert · Dashboard"><img src="<?= cms_e($base . '/assets/img/brand/cab-it-header-symbol-clean.webp') ?>" width="27" height="26" alt=""><strong>CAB-IT</strong></a>
      <span class="cms-location">Administrare <span aria-hidden="true">›</span> <b><?= cms_e($sectionNames[$section]) ?></b></span>
      <a class="cms-site-link" href="<?= cms_e($base . '/') ?>" target="_blank" rel="noopener">Vezi site-ul <?= admin_icon('external') ?></a>
      <?php require __DIR__.'/../cabit-cms/notifications-view.php'; ?>
    </header>
    <main class="admin-main">
      <?php if ($flash && $flash['type'] === 'error'): ?><span hidden data-cms-error><?= cms_e($flash['message']) ?></span><?php endif; ?>

      <?php if ($section === 'dashboard'): ?>
        <?php require __DIR__ . '/../cabit-cms/dashboard-view.php'; ?>
      <?php endif; ?>

      <?php if ($section === 'articles'):
          $editArticle = isset($_GET['edit']) ? admin_article_by_id($pdo, (int) $_GET['edit']) : null;
          if(isset($_GET['edit_editorial'])&&is_string($_GET['edit_editorial']))$editArticle=cms_editorial_record($_GET['edit_editorial']);
          $draftFields=null; if(isset($_GET['draft'])&&is_string($_GET['draft'])){$dq=cms_notice_db()->prepare('SELECT fields FROM article_drafts WHERE draft_key=? AND admin_id=?');$dq->execute([$_GET['draft'],(int)$_SESSION['admin_id']]);$df=$dq->fetchColumn();if($df)$draftFields=json_decode($df,true);}
          $articleList=cms_articles_list($articleLibrary,$_GET); ?>
        <header class="article-heading"><div><span class="article-app-icon" aria-hidden="true"><?= admin_icon('articles') ?></span><div><h1><?= $editArticle ? 'Editează articolul' : 'Articole<span>.</span>' ?></h1><p>Idei publicate. Conținut pregătit pentru mâine.</p></div></div><a href="?section=articles&new=1" aria-label="Articol nou" title="Articol nou"><?= admin_icon('plus') ?><span>Articol nou</span></a></header>
        <?php if ($editArticle || isset($_GET['new']) || $draftFields): $article = $editArticle ?: ['id'=>'','title'=>'','seo_title'=>'','meta_description'=>'','slug'=>'','excerpt'=>'','content'=>'','cover_image'=>'','date_published'=>date('Y-m-d')]; if($draftFields)$article=array_replace($article,$draftFields); if (in_array($formRecovery['action'] ?? '', ['save_article','save_editorial'], true)) { $article = array_replace($article, $formRecovery['values']); } ?>
          <form class="admin-panel admin-form" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="<?= isset($article['editorial_slug'])?'save_editorial':'save_article' ?>"><?php if(isset($article['editorial_slug'])): ?><input type="hidden" name="editorial_slug" value="<?= cms_e($article['editorial_slug']) ?>"><input type="hidden" name="editorial_revision" value="<?= cms_e($article['editorial_revision']) ?>"><?php endif; ?><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>"><input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
            <div class="admin-form-grid"><label>Titlul articolului<input name="title" value="<?= cms_e($article['title']) ?>" required></label><label>Data publicării<input type="<?= isset($article['editorial_slug'])?'datetime-local':'date' ?>" name="date_published" value="<?= cms_e((new DateTimeImmutable($article['date_published']))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format(isset($article['editorial_slug'])?'Y-m-d\TH:i':'Y-m-d')) ?>" required></label></div>
            <label>SEO Title <small>recomandat maximum 60 caractere</small><input name="seo_title" maxlength="80" value="<?= cms_e($article['seo_title']) ?>" required></label>
            <label>Meta description <small>recomandat 140–160 caractere</small><textarea name="meta_description" rows="3" maxlength="190" required><?= cms_e($article['meta_description']) ?></textarea></label>
            <label>Slug URL<input name="slug" <?= isset($article['editorial_slug'])?'readonly':'' ?> pattern="[a-z0-9-]+" value="<?= cms_e($article['slug']) ?>" placeholder="titlul-articolului"></label>
            <label>Rezumat pentru card<textarea name="excerpt" rows="3" required><?= cms_e($article['excerpt']) ?></textarea></label>
            <div class="admin-field"><label for="article-content">Conținut <small>Editor vizual avansat, cod HTML, previzualizare, tabele, imagini și blocuri reutilizabile</small></label><textarea id="article-content" class="admin-editor" name="content" rows="18" data-rich-editor data-editor-title="Conținut articol" required><?= cms_e($article['content']) ?></textarea></div>
            <label>Imagine principală<input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp"></label>
            <?php if ($article['cover_image']): ?><img class="admin-preview" src="<?= cms_e($base . $article['cover_image']) ?>" alt="Imagine articol"><?php endif; ?>
            <div class="admin-form-actions"><button type="submit">Salvează articolul</button><a href="?section=articles">Anulează</a></div>
          </form>
        <?php endif; ?>
        <?php require __DIR__.'/../cabit-cms/articles-view.php'; ?>
      <?php endif; ?>

      <?php if ($section === 'portfolio'):
          $editWork = isset($_GET['edit']) ? admin_work_by_id($pdo, (int) $_GET['edit']) : null;
          require_once __DIR__.'/../cabit-cms/content-list.php';$contentList=cms_content_list($pdo,'portfolio');$works=$contentList['rows'];
          $categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll(); ?>
        <div class="admin-heading"><div><span class="admin-kicker">Studii de caz</span><h1><?= $editWork ? 'Editează lucrarea' : 'Portofoliu' ?></h1></div><a class="admin-primary-link" href="?section=portfolio&new=1">Lucrare nouă</a></div>
        <?php if ($editWork || isset($_GET['new'])): $work = $editWork ?: ['id'=>'','title'=>'','seo_title'=>'','meta_description'=>'','slug'=>'','category_id'=>'','objective'=>'','work_done'=>'','results'=>'','testimonial'=>'','external_url'=>'','cover_image'=>'','date_added'=>date('Y-m-d')]; if (($formRecovery['action'] ?? '') === 'save_work') { $work = array_replace($work, $formRecovery['values']); } ?>
          <form class="admin-panel admin-form" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="save_work"><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>"><input type="hidden" name="id" value="<?= (int) $work['id'] ?>">
            <div class="admin-form-grid"><label>Numele lucrării<input name="title" value="<?= cms_e($work['title']) ?>" required></label><label>Data adăugării<input type="date" name="date_added" value="<?= cms_e($work['date_added']) ?>" required></label></div>
            <div class="admin-form-grid"><label>Categorie<select name="category_id"><option value="">Fără categorie</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $work['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= cms_e($category['name']) ?></option><?php endforeach; ?></select></label><label>Slug URL<input name="slug" pattern="[a-z0-9-]+" value="<?= cms_e($work['slug']) ?>"></label></div>
            <label>SEO Title<input name="seo_title" maxlength="80" value="<?= cms_e($work['seo_title']) ?>" required></label><label>Meta description<textarea name="meta_description" rows="3" maxlength="190" required><?= cms_e($work['meta_description']) ?></textarea></label>
            <div class="admin-field"><label for="work-objective">Obiectivul inițial</label><textarea id="work-objective" class="admin-editor" name="objective" rows="5" data-rich-editor data-editor-title="Obiectivul proiectului" required><?= cms_e($work['objective']) ?></textarea></div>
            <div class="admin-field"><label for="work-done">Ce am făcut</label><textarea id="work-done" class="admin-editor" name="work_done" rows="7" data-rich-editor data-editor-title="Implementare" required><?= cms_e($work['work_done']) ?></textarea></div>
            <div class="admin-field"><label for="work-results">Rezultate și măsurare</label><textarea id="work-results" class="admin-editor" name="results" rows="5" data-rich-editor data-editor-title="Rezultate și măsurare" required><?= cms_e($work['results']) ?></textarea></div>
            <div class="admin-field"><label for="work-testimonial">Testimonial client <small>opțional; publică doar citate verificabile</small></label><textarea id="work-testimonial" class="admin-editor" name="testimonial" rows="4" data-rich-editor data-editor-title="Testimonial client"><?= cms_e($work['testimonial']) ?></textarea></div>
            <div class="admin-form-grid"><label>Website extern<input type="url" name="external_url" value="<?= cms_e($work['external_url']) ?>" placeholder="https://"></label><label>Imagine copertă<input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp"></label></div>
            <label>Galerie proiect <small>poți selecta mai multe imagini JPG, PNG sau WebP</small><input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple></label>
            <?php if ($work['cover_image']): ?><img class="admin-preview" src="<?= cms_e($base . $work['cover_image']) ?>" alt="Copertă proiect"><?php endif; ?>
            <div class="admin-form-actions"><button type="submit">Salvează și generează studiul de caz</button><a href="?section=portfolio">Anulează</a></div>
          </form>
          <?php if ($editWork): $gallery = cms_work_images($pdo, (int) $editWork['id']); if ($gallery): ?><section class="admin-panel"><h2>Imagini în galerie</h2><div class="admin-gallery"><?php foreach ($gallery as $image): ?><figure><img src="<?= cms_e($base . $image['path']) ?>" alt="<?= cms_e($image['alt_text']) ?>"><form method="post" data-confirm="Ștergi imaginea?"><input type="hidden" name="action" value="delete_work_image"><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>"><input type="hidden" name="image_id" value="<?= (int) $image['id'] ?>"><button class="is-danger" type="submit">Șterge</button></form></figure><?php endforeach; ?></div></section><?php endif; endif; ?>
        <?php endif; ?>
        <section class="admin-panel"><h2>Toate lucrările</h2><?php cms_content_list_controls($contentList); ?><div class="admin-table-wrap"><table><thead><tr><th>Lucrare</th><th>Categorie</th><th>Data</th><th>Acțiuni</th></tr></thead><tbody><?php foreach ($works as $work): ?><tr><td><strong><?= cms_e($work['title']) ?></strong><small><code>/portofoliu/<?= cms_e($work['slug']) ?>/</code></small></td><td data-label="Categorie"><?= cms_e($work['category_name'] ?: '—') ?></td><td data-label="Adăugat la"><?= cms_e($work['date_added']) ?></td><td class="admin-row-actions"><a href="?section=portfolio&edit=<?= (int) $work['id'] ?>">Editează</a><a href="<?= cms_e($base . '/portofoliu/' . $work['slug'] . '/') ?>" target="_blank">Vezi</a><form method="post" data-confirm="Ștergi lucrarea, imaginile și pagina publică?"><input type="hidden" name="action" value="delete_work"><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>"><input type="hidden" name="id" value="<?= (int) $work['id'] ?>"><button class="is-danger" type="submit">Șterge</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php cms_content_list_controls($contentList,true); ?></section>
      <?php endif; ?>

      <?php if ($section === 'prices') require __DIR__ . '/../cabit-cms/prices-view.php'; ?>
      <?php if ($section === 'categories') require __DIR__ . '/../cabit-cms/categories-view.php'; ?>

      <?php if ($section === 'subscribers') require __DIR__ . '/../cabit-cms/subscribers-view.php'; ?>

      <?php if ($section === 'notifications') require __DIR__.'/../cabit-cms/notifications-page.php'; ?>
      <?php if ($section === 'audits') require __DIR__ . '/../cabit-cms/audits-view.php'; ?>

      <?php if ($section === 'settings'): ?>
        <section class="cms-security" aria-labelledby="security-heading">
          <header class="cms-security-heading">
            <span class="cms-heading-symbol" aria-hidden="true"><?= admin_icon('shield') ?></span>
            <div><h1 id="security-heading">Securitate</h1><p>Gestionează parola contului tău CAB-IT.</p></div>
          </header>
          <div class="cms-security-grid">
            <aside class="cms-security-account" aria-label="Contul conectat">
              <div class="cms-security-orb" aria-hidden="true"><?= admin_icon('shield') ?></div>
              <span class="cms-session-badge"><i aria-hidden="true"></i>Sesiune activă</span>
              <h2>Contul tău.<br><span>Accesul tău.</span></h2>
              <div class="cms-security-identity"><span aria-hidden="true"><?= admin_icon('account') ?></span><div><strong><?= cms_e((string) $_SESSION['admin_username']) ?></strong><small>Administrator CAB-IT</small></div></div>
              <p>Ai nevoie de parola curentă pentru a o schimba. Parola nouă se aplică acestui cont.</p>
            </aside>
            <form class="admin-form cms-password-form" method="post">
              <input type="hidden" name="action" value="change_password"><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>">
              <div class="cms-password-form-head"><span aria-hidden="true"><?= admin_icon('lock') ?></span><div><h2>Schimbă parola</h2><p>Alege o parolă de minimum 6 caractere.</p></div></div>
              <?php foreach (['current_password' => 'Parola curentă', 'new_password' => 'Parola nouă', 'confirm_password' => 'Confirmă parola nouă'] as $name => $label): ?>
                <div class="cms-password-field">
                  <label for="security-<?= $name ?>"><?= $label ?></label>
                  <div class="cms-password-input"><span aria-hidden="true"><?= admin_icon('lock') ?></span><input id="security-<?= $name ?>" type="password" name="<?= $name ?>" autocomplete="<?= $name === 'current_password' ? 'current-password' : 'new-password' ?>" <?= $name === 'current_password' ? '' : 'minlength="6" aria-describedby="password-feedback"' ?> placeholder="<?= $name === 'current_password' ? 'Parola cu care te autentifici' : ($name === 'new_password' ? 'Minimum 6 caractere' : 'Reintrodu parola nouă') ?>" required><button type="button" class="cms-password-toggle" data-password-toggle="security-<?= $name ?>" data-password-label="<?= strtolower($label) ?>" aria-label="Afișează <?= strtolower($label) ?>" aria-pressed="false" hidden><span data-eye><?= admin_icon('eye') ?></span><span data-eye-off hidden><?= admin_icon('eye-off') ?></span></button></div>
                </div>
              <?php endforeach; ?>
              <div class="cms-password-feedback" id="password-feedback" aria-live="polite" hidden><span data-password-length><i aria-hidden="true"></i>Minimum 6 caractere</span><span data-password-match><i aria-hidden="true"></i>Parole identice</span></div>
              <div class="cms-password-actions"><button type="submit"><?= admin_icon('shield') ?>Actualizează parola</button><a href="?section=dashboard">Înapoi la dashboard <?= admin_icon('chevron') ?></a></div>
            </form>
          </div>
        </section>
      <?php endif; ?>
    </main>
  </div>
  <?php if ($flash && $flash['type'] !== 'error'): ?>
    <aside class="cms-toast-region" aria-label="Notificări">
      <div class="cms-toast" data-toast>
        <span class="cms-toast-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span>
        <p role="status" aria-atomic="true"><?= cms_e($flash['message']) ?></p>
        <button type="button" class="cms-toast-close" data-toast-close aria-label="Închide notificarea"><?= admin_icon('close') ?></button>
        <span class="cms-toast-progress" aria-hidden="true"></span>
      </div>
    </aside>
  <?php endif; ?>
  <script src="cms-dialogs.js?v=20261201-audits3"></script>
  <script src="admin.js?v=20261202-articles1"></script>
  <?php if ($section === 'prices'): ?><script src="prices.js?v=20261202-2"></script><?php endif; ?>
  <?php if ($section === 'articles'): ?><script src="articles.js?v=20261202-2"></script><?php endif; ?>
  <?php if ($section === 'categories'): ?><script src="categories.js?v=20261201-cats1"></script><?php endif; ?>
  <?php if ($section === 'subscribers'): ?><script src="subscribers.js?v=20261201-subs2"></script><?php endif; ?>
  <script src="notifications.js?v=20261201-device-auth"></script>
  <?php if ($section === 'audits'): ?><script src="audits.js?v=20261201-audits3"></script><?php endif; ?>
  <?php if ($section === 'dashboard'): ?>
    <script defer src="<?= cms_e($base . '/assets/js/vendor/chartjs-4.6.2/chart.umd.min.js') ?>"></script>
    <script defer src="<?= cms_e($base . '/assets/js/dashboard-chart.js?v=20261201-security-cursor') ?>"></script>
  <?php endif; ?>
</body>
</html>
