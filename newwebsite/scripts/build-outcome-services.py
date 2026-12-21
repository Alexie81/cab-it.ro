"""Refresh the two public measurement services, retaining the shared site shell."""
from pathlib import Path
import gzip, html, json, re, sys

ROOT = Path(__file__).resolve().parents[1]
PATHS = {
 'chart':'<path d="M4 4v16h16M8 15l4-5 4 2 4-6"/>',
 'form':'<rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8M8 12h5m-5 4h3"/>',
 'bag':'<path d="M4 8h16l1 13H3L4 8Z"/><path d="M8 9V7a4 4 0 0 1 8 0v2"/>',
 'check':'<path d="m5 12 4 4L19 6"/>',
 'search':'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
 'target':'<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><path d="M12 12 21 3m-5 0h5v5"/>',
 'phone':'<path d="m7 3 3 5-2 2c1 3 3 5 6 6l2-2 5 3c0 3-2 4-4 4C10 20 4 14 3 7c0-2 1-4 4-4Z"/>',
 'layers':'<path d="m12 3 10 5-10 5L2 8l10-5Zm-10 9 10 5 10-5M2 16l10 5 10-5"/>',
 'shield':'<path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z"/><path d="m8 12 3 3 5-6"/>',
 'code':'<path d="m8 6-6 6 6 6m8-12 6 6-6 6m-2-14-4 16"/>',
 'clock':'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 'spark':'<path d="m12 2 3 7 7 3-7 3-3 7-3-7-7-3 7-3 3-7Z"/>',
}
def icon(name): return '<svg class="out-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'+PATHS[name]+'</svg>'
def card(symbol,title,text): return f'<article class="out-card" data-seo-reveal><span class="out-tile">{icon(symbol)}</span><h3>{title}</h3><p>{text}</p></article>'
def heading(kicker,title,text=''): return f'<header class="out-section-head"><span class="out-kicker">{kicker}</span><h2>{title}</h2>'+ (f'<p>{text}</p>' if text else '')+'</header>'
def actions(label): return f'<div class="out-actions"><a class="out-call" href="tel:+40771532949">{icon("phone")}<span><small>Sună și discutăm despre proiect</small><strong>0771 532 949</strong></span></a><a class="out-secondary" href="/contact/#formular">{label}</a></div>'
def timeline(items):
 return '<div class="seo-timeline" data-seo-timeline><span class="seo-timeline-rail" aria-hidden="true"></span><ol>'+''.join(f'<li data-seo-step><span class="seo-step-node" aria-hidden="true">{i:02}</span><article class="seo-step-card" data-seo-reveal><span class="seo-tile">{icon(sym)}</span><div><h3>{title}</h3><p>{text}</p></div></article></li>' for i,(sym,title,text) in enumerate(items,1))+'</ol></div>'
def faq(items):
 return '<section class="seo-wrap seo-section out-faq" id="intrebari">'+heading('RĂSPUNSURI CLARE','Înainte să începem.')+'<div class="out-faq-grid">'+''.join(f'<details><summary>{q}<span aria-hidden="true">+</span></summary><p>{a}</p></details>' for q,a in items)+'</div></section>'

CRO_FAQ=[
 ('Ce înseamnă optimizarea ratei de conversie (CRO)?','CRO înseamnă îmbunătățirea traseului prin care un vizitator devine o cerere validă, o programare sau o comandă. Analizăm blocajele, formulăm o ipoteză, implementăm o variantă și verificăm rezultatul folosind indicatorii stabiliți înainte de test.'),
 ('Ce include oferta pentru optimizarea conversiilor?','Oferta stabilește paginile și dispozitivele analizate, verificarea măsurării, recomandările, variantele de design și modificările pe care le implementăm. Durata testului și raportarea sunt precizate separat. Prețul este personalizat după complexitatea formularului, checkoutului și platformei.'),
 ('Pot începe dacă am puțini vizitatori?','Da. Putem remedia erori reproductibile, probleme de afișare și obstacole de utilizare. Pentru un test A/B concludent este nevoie de trafic suficient; la volum mic folosim verificări de utilizare și observații documentate, fără să prezentăm diferențele întâmplătoare ca rezultate demonstrate.'),
 ('Cum calculați rata de conversie?','Stabilim mai întâi unitatea: de exemplu, sesiuni cu cel puțin o cerere validă împărțite la toate sesiunile eligibile din aceeași perioadă, înmulțit cu 100. Pentru checkout putem măsura separat comenzile confirmate raportate la sesiunile care au început checkoutul. Păstrăm aceeași definiție între variante.'),
 ('Un clic pe telefon sau WhatsApp este o conversie finală?','Clicul indică intenția de contact, nu dovedește o convorbire sau o vânzare. Îl raportăm separat de formularul salvat, leadul calificat sau comanda confirmată. Unde sistemele permit și accesul este agreat, corelăm solicitările cu rezultatele din CRM.'),
 ('Cum decideți dacă păstrați modificarea?','Definim înainte indicatorul principal, pragul de îmbunătățire relevant, volumul și perioada testului. Verificăm incertitudinea rezultatului și indicatorii de protecție, precum calitatea cererilor, valoarea comenzilor și erorile. Păstrăm, ajustăm sau revenim la varianta anterioară; un rezultat neconcludent nu este declarat câștigător.'),
]
ANALYSIS_FAQ=[
 ('Care este diferența dintre auditul gratuit și analiza digitală?','Auditul gratuit este o evaluare inițială a website-ului accesibil public. Analiza digitală aprofundată poate include GA4, Google Search Console, măsurarea conversiilor, campanii și trasee de utilizare. Stabilim sursele, perioada și livrabilele printr-o ofertă personalizată.'),
 ('Ce primesc la finalul analizei?','Primești un rezumat pentru decizie, constatările cu pagini și dovezi, lista de priorități și recomandările de implementare. Pentru fiecare acțiune stabilim motivul, responsabilul propus, efortul estimat și modul de verificare. Formatul raportului și eventualul dashboard sunt convenite în ofertă.'),
 ('Aveți nevoie de acces la GA4 sau Search Console?','Pentru analiza traficului și a căutărilor sunt utile accesuri de citire la proprietățile relevante. Solicităm doar accesul necesar și perioada agreată. Dacă datele lipsesc sau măsurarea este incompletă, explicăm limitele și propunem întâi configurarea și validarea ei.'),
 ('Cum alegeți ce trebuie reparat mai întâi?','Începem cu blocajele care împiedică trimiterea unei solicitări sau finalizarea unei comenzi. Apoi comparăm impactul probabil, numărul de utilizatori afectați, certitudinea dovezilor, efortul și dependențele. Scorurile ajută discuția; o eroare critică nu este amânată doar pentru că are un scor mai mic.'),
 ('Implementarea este inclusă în raport?','Analiza și implementarea sunt livrabile distincte. Putem realiza și corecțiile, dar stabilim separat ce modificăm, costul, responsabilitățile și verificările de după lansare. Poți folosi raportul și cu echipa ta de dezvoltare.'),
 ('Analiza digitală este disponibilă în toată România?','Da. Lucrăm online cu site-uri de servicii, magazine online și echipe din toată România, inclusiv firme care se adresează piețelor externe. Aria de analiză și piețele urmărite se stabilesc la început.'),
]

def cro_chart(index, a, b):
    # The paths illustrate two simulations. Their endpoints use the same rates as the legend.
    y_a, y_b = (7 - a) * 32, (7 - b) * 32
    ticks = ''.join(f'<span style="top:{i * 20}%">{7 - i},0%</span>' for i in range(6))
    if index == 0:
        before = 'M0 158 C48 147 66 137 110 133 S173 130 210 111 S285 112 326 87 S380 69 440'
        after = 'M0 151 C47 111 66 147 113 105 S177 114 230 68 S301 75 354 39 S397 18 440'
    else:
        before = 'M0 146 C43 130 65 134 107 109 S163 119 213 87 S280 83 331 58 S408 34 440'
        after = 'M0 142 C38 127 79 116 122 90 S184 97 237 60 S301 73 351 42 S412 23 440'
    def marker(key, rate):
        label = f'{rate:.1f}'.replace('.', ',') + '%'
        return f'<span class="cro-pin {key}" style="top:{(7-rate)*20:g}%"><b>{key} · {label}</b></span>'
    return f'''<div class="cro-plot" aria-hidden="true">
        <div class="cro-ticks">{ticks}</div>
        <svg viewBox="0 0 440 160" preserveAspectRatio="none" fill="none">
          <defs><linearGradient id="wash-{index}" x1="0" x2="0" y1="0" y2="1">
            <stop stop-color="#20d294" stop-opacity=".36"/><stop offset="1" stop-color="#20d294" stop-opacity=".05"/>
          </linearGradient></defs>
          <path d="{after} {y_b:g} V160 H0Z" fill="url(#wash-{index})"/>
          <path d="{before} {y_a:g}" stroke="#748b98" stroke-width="2.3" stroke-linecap="round" stroke-dasharray="2 6" vector-effect="non-scaling-stroke"/>
          <path d="{after} {y_b:g}" stroke="#00996f" stroke-width="3" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
        </svg>
        {marker('A', a)}{marker('B', b)}
    </div>'''

def cro_demo():
    scenarios = [
        ('Formular', 'Cerere de ofertă', 'În varianta B cerem doar datele necesare pentru primul contact.', 'cereri', 1200, 60, 78),
        ('Checkout', 'Finalizarea comenzii', 'În varianta B afișăm costul livrării înainte de pasul de plată.', 'comenzi', 2000, 120, 128),
    ]
    tabs, panels = '', ''
    for i, (label, title, change, unit, sessions, a, b) in enumerate(scenarios):
        tabs += f'<button type="button" data-out-tab="cro-{i}" aria-controls="cro-{i}" aria-pressed="{str(i == 0).lower()}">{label}</button>'
        ra, rb = (n * 100 / sessions for n in (a, b))
        sample = f'{sessions:,}'.replace(',', '.')
        legend = ''
        for key, name, total, rate in [('A', 'Inițial', a, ra), ('B', 'Test', b, rb)]:
            percent = f'{rate:.1f}%'.replace('.', ',')
            legend += f'<span><b>{key} · {name}</b> {total} {unit} ({percent})</span>'
        panels += f'''<article class="cro-scenario" id="cro-{i}">
            <h2>{title}</h2><p>{change}</p>
            {cro_chart(i, ra, rb)}
            <div class="cro-key">{legend}</div>
            <p class="cro-note">Simulare cu {sample} de sesiuni pe variantă. Rezultatele sunt fictive.</p>
        </article>'''
    return f'''<div class="cro-demo" data-out-tabs>
        <div class="cro-chooser"><div class="out-tabs" role="group" aria-label="Alege traseul de conversie" hidden>{tabs}</div>
        <span>{icon('chart')} Exemplu interactiv</span></div>{panels}</div>'''

def analysis_demo():
 findings=[('form','Formular','Critic','Cererea nu ajunge la echipă.','După trimitere apare confirmarea, dar solicitarea de test nu se regăsește în sistem.','Reproducem pe mobil și desktop. Verificăm răspunsul serverului și înregistrarea solicitării.','Restabilim salvarea cererii și notificarea echipei.','O cerere de test se salvează o singură dată, cu toate câmpurile, iar echipa o poate prelua.'),('chart','Măsurare','Prioritar','Același eveniment se numără de două ori.','Raportul poate arăta mai multe conversii decât solicitările înregistrate.','Comparăm evenimentul din instrumentul de analiză cu înregistrarea din formular sau comandă.','Corectăm declanșarea și regula de deduplicare înainte de a compara campaniile.','Aceeași acțiune generează un singur eveniment, iar reîncărcarea paginii nu dublează rezultatul.'),('bag','Checkout','De testat','Costul de livrare apare prea târziu.','Clientul află totalul final abia după ce completează datele.','Notăm pașii pe dispozitive și verificăm abandonul unde există măsurare validă.','Propunem afișarea costurilor mai devreme și o ipoteză de test.','Comparăm finalizarea comenzilor și valoarea lor, cu aceleași reguli de măsurare.')]
 tabs=''.join(f'<button type="button" data-out-tab="finding-{i}" aria-controls="finding-{i}" aria-pressed="{str(i==0).lower()}">{icon(f[0])}{f[1]}</button>' for i,f in enumerate(findings))
 panels=''
 for i,(_,label,priority,title,observation,evidence,action,acceptance) in enumerate(findings):
  panels+=f'<article class="out-demo-panel out-report" id="finding-{i}"><div class="out-report-heading"><span class="out-priority is-p{i}">{priority}</span><span>Fișă de constatare</span></div><h3>{title}</h3><dl><div><dt>{icon("search")}Observăm</dt><dd>{observation}</dd></div><div><dt>{icon("form")}Verificăm</dt><dd>{evidence}</dd></div><div><dt>{icon("code")}Acționăm</dt><dd>{action}</dd></div></dl><div class="out-report-done">{icon("check")}<p><strong>Când considerăm rezolvat</strong>{acceptance}</p></div></article>'
 return '<div class="out-experiment" data-out-tabs><div class="out-demo-top"><span>'+icon('layers')+'RAPORT DIGITAL</span><span class="out-demo-status">Exemplu de livrabil</span></div><div class="out-tabs" role="group" aria-label="Explorează constatările din raport" hidden>'+tabs+'</div>'+panels+'<p class="out-demo-foot">Exemplu ilustrativ. Raportul tău folosește paginile, datele și obiectivele afacerii tale.</p></div>'

def hero(slug,title,intro,demo):
 label='Optimizarea conversiilor' if slug=='optimizare-conversii' else 'Analiză digitală'
 return f'''<section class="seo-wrap out-hero"><div class="out-hero-copy"><nav class="seo-crumbs" aria-label="Navigare ierarhică"><a href="/">Acasă</a><span aria-hidden="true">›</span><a href="/servicii/">Servicii</a><span aria-hidden="true">›</span><span aria-current="page">{label}</span></nav><span class="out-kicker">DECIZII SUSȚINUTE DE DATE</span><h1>{title}</h1><p class="out-lead">{intro}</p><div class="out-hero-price">{icon('layers')}<div><strong>Ofertă personalizată</strong><span>Scop, livrabile și cost stabilite înainte de lucru.</span></div></div>{actions('Cere o ofertă')}<div class="out-trust"><span>{icon('check')}Site-uri și magazine online</span><span>{icon('check')}Toată România</span></div></div>{demo}</section>'''

def offer(kind):
 analysis=kind=='analysis'
 text='Începem cu auditul inițial gratuit. Pentru analiza aprofundată stabilim sursele de date, paginile, perioada, raportul și prezentarea concluziilor.' if analysis else 'Pornim de la un traseu concret: formular, programare sau checkout. Estimăm analiza, designul, dezvoltarea, instrumentele și verificarea rezultatului.'
 includes=['Sursele, perioada și limitele datelor','Raport cu dovezi și priorități','Pașii de implementare și verificare'] if analysis else ['Pagini și acțiuni incluse în analiză','Variantele și modificările agreate','Planul de măsurare și raportul testului']
 return '<section class="seo-wrap seo-section out-offer" id="tarife">'+heading('INVESTIȚIE CLARĂ','Un scop precis.<br><em>O ofertă pe măsura lui.</em>')+f'<div class="out-offer-grid"><div><span class="out-tile">{icon("layers")}</span><h3>Preț la ofertă personalizată</h3><p>{text}</p><ul>'+''.join(f'<li>{icon("check")}{v}</li>' for v in includes)+'</ul><p class="out-offer-note">Implementările și costurile instrumentelor se clarifică separat în ofertă.</p></div><aside><span class="out-kicker">DISCUTĂ DIRECT CU ECHIPA</span><h3>Spune-ne unde se blochează lucrurile.</h3>'+actions('Trimite detaliile proiectului')+('</aside></div><a class="out-audit-link" href="/#audit">'+icon('search')+'Vrei un prim punct de plecare? Cere auditul gratuit.</a>' if analysis else '</aside></div>')+'</section>'

def cro(source):
    def price(key, fallback):
        binding = re.search(f'<!--cms-price:{key}-->.*?<!--/cms-price:{key}-->', source, re.S)
        return binding[0] if binding else f'<!--cms-price:{key}-->{fallback}<!--/cms-price:{key}-->'
    def contact(label='Cere o ofertă'):
        return f'''<div class="cro-actions"><a href="tel:+40771532949">{icon('phone')}0771 532 949</a>
            <a href="/contact/#formular">{label}</a></div>'''
    services = [
        ('form', 'Formulare și programări', 'Testăm fiecare câmp pe telefon și urmărim cererea până ajunge la echipa ta.'),
        ('bag', 'Coș și checkout', 'Verificăm când apar costurile, ce se întâmplă dacă plata eșuează și cum se confirmă comanda.'),
        ('target', 'Pagini de destinație', 'Verificăm dacă oferta din reclamă se regăsește pe pagină și dacă următorul pas e ușor de găsit.'),
        ('chart', 'Calitatea cererilor', 'Verificăm câte solicitări sunt valide, câte sunt acceptate și câte se încheie cu un contract.'),
    ]
    method = [
        ('Găsim blocajul', 'Parcurgem site-ul pe telefon și calculator. Comparăm erorile cu datele de trafic și întrebările clienților.'),
        ('Definim testul', 'Stabilim ce schimbăm, pentru ce vizitatori, cât durează testul și cum vom lua decizia.'),
        ('Verificăm variantele', 'Testăm formularele, plățile și măsurarea. Într-un test A/B comparăm grupuri similare de vizitatori.'),
        ('Decidem ce păstrăm', 'Analizăm volumul și calitatea rezultatelor. Dacă datele sunt insuficiente, documentăm ce mai trebuie verificat.'),
    ]
    delivery = [
        ('Lista blocajelor', 'Primești paginile, capturile și pașii de reproducere în ordinea priorității.'),
        ('Modificările agreate', 'Verificăm varianta pe telefon și calculator și pregătim revenirea la cea inițială.'),
        ('Raportul testului', 'Vezi perioada, indicatorii, limitele rezultatului și recomandarea pentru următorul pas.'),
    ]
    items = ''.join(f'<article><span>{icon(symbol)}</span><h3>{name}</h3><p>{text}</p></article>' for symbol, name, text in services)
    steps = ''.join(f'<li><span aria-hidden="true">{i}</span><h3>{name}</h3><p>{text}</p></li>' for i, (name, text) in enumerate(method, 1))
    checklist = ''.join(f'<li>{icon("check")}<h3>{name}</h3><p>{text}</p></li>' for name, text in delivery)
    questions = ''.join(f'<details><summary>{q}<span aria-hidden="true">+</span></summary><p>{a}</p></details>' for q,a in CRO_FAQ)
    body = f'''<main class="seo-page cro-page" id="continut">
    <section class="cro-hero">
      <div class="cro-wrap">
        <div class="cro-copy">
          <nav class="seo-crumbs" aria-label="Navigare ierarhică"><a href="/">Acasă</a><span aria-hidden="true">›</span><a href="/servicii/">Servicii</a><span aria-hidden="true">›</span><span aria-current="page">Optimizarea conversiilor</span></nav>
          <h1>Optimizarea conversiilor.<em>De la vizită la acțiune.</em></h1>
          <p>Ai trafic, dar prea puține cereri sau comenzi? Aflăm unde se opresc vizitatorii, simplificăm pașii și măsurăm câte cereri valide sau comenzi primești.</p>
          <div class="cro-price">{price('p2','<strong>Ofertă personalizată</strong>')} <a href="#tarife">Ce include?</a></div>
          {contact()}
        </div>
        {cro_demo()}
      </div>
    </section>
    <section class="cro-wrap cro-intro"><h2>Ce include serviciul de optimizare a conversiilor</h2>
      <p>Analizăm tot traseul, de la prima pagină până la confirmarea primită de client.</p>
      <div class="cro-services">{items}</div>
    </section>
    <section class="cro-wrap cro-method"><h2>Cum lucrăm în patru pași</h2><ol>{steps}</ol></section>
    <section class="cro-wrap cro-impact">
      <div><h2>Cum măsurăm impactul</h2>
        <p>Un clic pe telefon sau WhatsApp arată intenție. Pentru decizii comparăm ce se întâmplă după acel clic.</p>
        <a href="/servicii/analiza-digitala/">Analiză digitală și audit <span aria-hidden="true">→</span></a>
      </div>
      <table aria-label="Indicatori pentru formulare și magazine online">
        <thead><tr><th scope="col">Ce urmărim</th><th scope="col">Formular</th><th scope="col">Magazin online</th></tr></thead>
        <tbody>
          <tr><th scope="row">Conversie</th><td>Cereri valide raportate la vizite</td><td>Comenzi confirmate raportate la sesiunile de checkout</td></tr>
          <tr><th scope="row">Blocaje</th><td>Câmpuri cu erori, formulare abandonate</td><td>Plăți eșuate, costuri de livrare neașteptate</td></tr>
          <tr><th scope="row">Calitate</th><td>Cereri acceptate, duplicate și spam</td><td>Valoarea comenzilor, marja și retururile</td></tr>
        </tbody>
      </table>
    </section>
    <section class="cro-wrap cro-offer" id="tarife">
      <div><h2>Ce include oferta pentru site-ul tău?</h2>
        {price('p3','<h3 data-cms-price-mode="quote">Ofertă personalizată</h3>')}
        <p>Stabilim paginile, modificările și planul de măsurare. Precizăm separat costurile pentru implementare și instrumente.</p>
      </div>{contact('Trimite detaliile')}
    </section>
    <div class="cro-wrap cro-lower">
      <section><h2>Ce primești</h2><ul>{checklist}</ul>
        <nav aria-label="Servicii complementare"><a href="/servicii/reclame-platite/">Google și Social Ads</a><a href="/servicii/creare-magazin-online/">Creare magazin online</a></nav>
      </section>
      <section id="intrebari"><h2>Întrebări frecvente</h2><div class="out-faq-grid">{questions}</div></section>
    </div>
    <section class="cro-wrap cro-final"><div><h2>Vrei o rată de conversie mai bună?</h2>
      <p>Trimite adresa site-ului și spune-ne ce acțiune vrei să facă vizitatorii.</p></div>{contact()}</section>
    </main>'''
    return re.sub(r'\n\s*', '', body)

def analysis():
 content=hero('analiza-digitala','Analiză digitală.<br><em>Claritate înainte de investiție.</em>','Unde pierzi cereri, ce date poți folosi și ce merită reparat întâi? Verificăm website-ul, traficul și măsurarea, apoi transformăm constatările într-un plan de lucru.',analysis_demo())
 content+='<section class="seo-wrap seo-section">'+heading('DINCOLO DE UN SCOR','Vedem întregul traseu.<br><em>Explicăm fiecare constatare.</em>','Un raport util leagă problema de pagina afectată, dovadă, impact și următoarea acțiune.')+'<div class="out-cards">'+''.join([card('search','Website și experiență mobilă','Verificăm paginile importante, navigarea, formularele, coșul și mesajele de confirmare. Documentăm blocajele reproductibile.'),card('chart','GA4 și conversii','Verificăm evenimentele, dublurile și legătura cu cererile sau comenzile. Comparăm perioade și segmente doar când datele permit.'),card('target','Search Console și trafic','Analizăm paginile, interogările, afișările și clicurile organice. Separăm vizibilitatea în Google de vizitele și conversiile din site.'),card('layers','Campanii și pagini de destinație','Conectăm mesajul reclamei cu oferta și acțiunea așteptată. Identificăm neconcordanțe între promisiune, pagină și măsurare.')])+'</div></section>'
 content+='<section class="seo-wrap seo-section out-priorities">'+heading('CUM ALEGEM ORDINEA','De la constatare<br><em>la următoarea acțiune.</em>')+'<div class="out-priority-grid">'+card('shield','Mai întâi: blocajele','Un formular care pierde solicitări sau un checkout care nu finalizează plata se tratează înaintea ajustărilor vizuale.')+card('chart','Apoi: măsurarea corectă','Verificăm evenimentele și datele. O decizie bazată pe conversii duplicate poate muta bugetul în direcția greșită.')+card('spark','După aceea: oportunitățile','Comparăm impactul probabil, efortul, certitudinea și dependențele. Formulăm ipoteze de test, fără câștiguri inventate.')+'</div><div class="out-plan"><div><span class="out-kicker">EXEMPLU DE LISTĂ DE PRIORITĂȚI</span><h3>Un plan pe care îl poți da echipei.</h3><p>Responsabilul și termenul se confirmă împreună. Estimările se ajustează după accesul la platformă.</p></div><ol><li><span class="out-priority is-p0">Critic</span><div><strong>Restabilește trimiterea formularului</strong><span>Dezvoltare · verificare prin cerere de test</span></div></li><li><span class="out-priority is-p1">Prioritar</span><div><strong>Elimină conversiile duplicate</strong><span>Analiză + dezvoltare · un eveniment per acțiune</span></div></li><li><span class="out-priority is-p2">De testat</span><div><strong>Arată costurile înainte de checkout</strong><span>Design + dezvoltare · compară comenzile confirmate</span></div></li></ol></div></section>'
 content+='<section class="seo-wrap seo-section out-method">'+heading('CUM LUCRĂM','De la întrebarea ta<br><em>la un plan aplicabil.</em>')+timeline([('target','Stabilim întrebarea','Alegem ce vrei să afli: de ce scad cererile, unde se pierde o comandă sau ce pagini merită îmbunătățite. Definim aria și perioada.'),('shield','Verificăm datele și accesul','Pornim de la paginile publice. Pentru analiza aprofundată cerem acces de citire la sursele agreate și verificăm ce este măsurat corect.'),('search','Documentăm constatările','Fiecare observație are pagină, dovadă și limită. Separăm erorile confirmate de ipotezele care cer testare sau date suplimentare.'),('layers','Predăm prioritățile','Primești raportul și lista de acțiuni, cu impact, efort, responsabil propus și verificare. Alegem împreună ce intră în implementare.')])+'</section>'
 content+='<section class="seo-wrap seo-section out-delivery">'+heading('LIVRABILE','Raport pentru decizie.<br><em>Detalii pentru implementare.</em>')+'<div class="out-cards three">'+card('form','Rezumat executiv','Ce funcționează, ce blochează rezultatul și care sunt primele decizii recomandate.')+card('search','Dovezi și constatări','URL-uri, capturi, indicatori și condiții de reproducere. Precizăm sursa și perioada datelor.')+card('layers','Listă de lucru prioritizată','Acțiune, impact, efort, dependențe și criteriu de acceptare. Raportul și eventualul dashboard sunt stabilite în ofertă.')+'</div><div class="out-note">'+icon('shield')+'<p><strong>Date insuficiente? Spunem exact ce lipsește.</strong> Nu completăm golurile cu cifre presupuse. Propunem întâi ce trebuie măsurat și când poate fi reevaluată situația.</p></div></section>'
 content+=offer('analysis')
 content+='<section class="seo-wrap seo-section out-related">'+heading('URMĂTORUL PAS','Din analiză,<br><em>în îmbunătățiri concrete.</em>')+'<nav class="out-links" aria-label="Servicii după audit"><a href="/servicii/optimizare-conversii/">'+icon('target')+'Optimizarea conversiilor</a><a href="/servicii/seo/">'+icon('search')+'Optimizare SEO</a><a href="/servicii/reclame-platite/">'+icon('chart')+'Google și Social Ads</a></nav></section>'
 return content+faq(ANALYSIS_FAQ)

DATA={
 'optimizare-conversii':('Optimizare conversii (CRO) pentru site și magazin | CAB-IT','Optimizăm formulare, pagini și checkout: audit CRO, implementare, teste și măsurarea cererilor sau comenzilor. Cere o ofertă personalizată CAB-IT.',CRO_FAQ,cro),
 'analiza-digitala':('Analiză digitală și audit website, GA4 și SEO | CAB-IT','Audit website și analiză digitală: GA4, Search Console, conversii și priorități de implementare. Vezi un exemplu de raport și cere ofertă CAB-IT.',ANALYSIS_FAQ,analysis),
}
selected = sys.argv[1:] or DATA
outcome_script = '<script defer src="/assets/js/service-outcomes.js?v=20261221-2"></script>'
for slug in selected:
 title,description,questions,build = DATA[slug]
 path=ROOT/'servicii'/slug/'index.html';source=path.read_text('utf8');url='https://cab-it.ro/servicii/'+slug+'/'
 source=re.sub(r'<script defer src="/assets/js/service-outcomes.js\?v=[^"]+"></script>','',source)
 if slug == 'optimizare-conversii':
  source=source.replace('</body>',outcome_script+'</body>')
  # The CMS owns price placeholders, schema and the seasonal shell.
  source=re.sub(r'<main\b.*?</main>',lambda _:build(source),source,count=1,flags=re.S)
  source=re.sub(r'<link rel="stylesheet" href="/assets/css/(?:service-outcomes|conversion-page)\.css[^"]*">','',source)
  source=source.replace('</head>','<link rel="stylesheet" href="/assets/css/conversion-page.css?v=20261221-2"></head>')
  path.write_text(source,'utf8')
  Path(str(path)+'.gz').write_bytes(gzip.compress(source.encode(),mtime=0))
  print('Updated:',slug)
  continue
 source=re.sub(r'<title>.*?</title>',f'<title>{html.escape(title)}</title>',source,count=1)
 for key,value in [('description',description),('og:title',title),('og:description',description),('twitter:title',title),('twitter:description',description)]:
  source=re.sub(r'(<meta (?:name|property)="'+re.escape(key)+r'" content=")[^"]*(">)',lambda m:m[1]+html.escape(value,quote=True)+m[2],source,count=1)
 schema=json.loads(re.search(r'<script type="application/ld\+json">(.*?)</script>',source,re.S)[1])
 for item in schema['@graph']:
  if item['@type']=='Service':item.update(description=description,name='Optimizarea conversiilor (CRO)' if slug=='optimizare-conversii' else 'Analiză digitală și audit website')
  if item['@type']=='FAQPage':item['mainEntity']=[{'@type':'Question','name':q,'acceptedAnswer':{'@type':'Answer','text':a}} for q,a in questions]
 schema['@graph']=[i for i in schema['@graph'] if i['@type']!='WebPage']+[{'@type':'WebPage','@id':url+'#webpage','url':url,'name':title,'description':description,'inLanguage':'ro-RO','about':{'@id':url+'#service'},'isPartOf':{'@id':'https://cab-it.ro/#website'}}]
 source=re.sub(r'<script type="application/ld\+json">.*?</script>','<script type="application/ld+json">'+json.dumps(schema,ensure_ascii=False,separators=(',',':'))+'</script>',source,count=1,flags=re.S)
 source=source.replace('body class="seo-service service-studio','body class="seo-service service-studio service-outcomes') if 'service-outcomes' not in source else source
 source=re.sub(r'<link rel="stylesheet" href="/assets/css/service-outcomes.css\?v=[^"]+">','',source)
 source=source.replace('</head>','<link rel="stylesheet" href="/assets/css/service-outcomes.css?v=20261201-1"></head>')
 final='<section class="seo-final seo-wrap out-final"><div class="seo-final-copy"><span class="out-kicker">URMĂTORUL PAS</span><h2>Hai să vedem<br>ce putem îmbunătăți.</h2><p>Spune-ne ce vrei să obții și trimite adresa website-ului. Stabilim împreună primul pas.</p>'+actions('Cere o ofertă personalizată')+'</div><span class="seo-final-orb" aria-hidden="true"></span></section>'
 source=re.sub(r'<main\b.*?</main>','<main class="seo-page" id="continut">'+build()+final+'</main>',source,count=1,flags=re.S)
 source=source.replace('</body>',outcome_script+'</body>')
 path.write_text(source,'utf8');Path(str(path)+'.gz').write_bytes(gzip.compress(source.encode(),mtime=0))
 print('Updated:',slug)

# Keep the commercial GA4 scope when rebuilding the measurement service.
import runpy
if 'analiza-digitala' in selected:
 runpy.run_path(str(ROOT/'scripts/build-commercial-services.py'))['build'](['analiza-digitala'])
