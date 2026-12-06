<?php
declare(strict_types=1);
if (!defined('CABIT_STORAGE_DIR') || !cms_is_admin()) { http_response_code(403); exit; }
require_once __DIR__.'/acquisition-report.php';
$acquisition=cms_acquisition_report($pdo,$from,$until);
$acquisitionLabels=['visits'=>'Vizite estimate','phone'=>'Clicuri pe apel','whatsapp'=>'Clicuri spre WhatsApp','handoffs'=>'Formular → WhatsApp','audits'=>'Audituri primite'];
?>
<section class="acquisition" aria-labelledby="acquisition-title">
  <header class="acquisition-head"><div><h3 id="acquisition-title"><?= admin_icon('chart') ?>De unde vin contactele</h3><p><?= cms_e($from->format('d.m.Y').' – '.$until->format('d.m.Y')) ?> · aceeași perioadă ca graficul</p></div><span class="cms-period-badge">Surse și pagini</span></header>
  <p class="acquisition-explain">Apelurile și WhatsApp-ul sunt <strong>clicuri de contact</strong>, nu convorbiri sau mesaje confirmate. Formularul de contact deschide WhatsApp și <strong>nu salvează cereri în CMS</strong>. Auditul este numărat numai după înregistrarea solicitării.</p>
  <?php if (!$acquisition['available']): ?><p role="alert">Raportul surselor nu este disponibil momentan. Totalul auditurilor salvate rămâne disponibil.</p><?php endif; ?>
  <div class="acquisition-totals"><?php foreach($acquisitionLabels as $key=>$label): ?><div><strong><?= $acquisition['available'] || $key==='audits' ? number_format($acquisition['totals'][$key],0,',','.') : '—' ?></strong><span><?= $label ?></span></div><?php endforeach; ?></div>
  <p class="acquisition-note">„Formular → WhatsApp” este inclus în clicurile WhatsApp; nu se adună încă o dată. Sursele sunt măsurate din <?= $acquisition['since'] ? cms_e((new DateTimeImmutable($acquisition['since']))->format('d.m.Y')) : 'momentul activării noii măsurători' ?>. Istoricul fără sursă rămâne necunoscut.</p>
  <?php foreach(['sources'=>'Surse și campanii','landings'=>'Paginile de intrare','pages'=>'Pagini vizitate și acțiuni de contact'] as $group=>$heading): ?>
  <details class="acquisition-breakdown" <?= $group==='sources'?'open':'' ?>><summary><?= $heading ?><span><?= count($acquisition[$group]) ?></span></summary>
    <?php if (!$acquisition[$group]): ?><p class="acquisition-empty">Nu există încă date atribuite în acest interval.</p><?php else: ?>
    <div class="acquisition-table" tabindex="0" role="region" aria-label="<?= $heading ?>"><table><thead><tr><th><?= $group==='sources'?'Sursă / campanie':'Pagina' ?></th><th>Vizite</th><th>Apel · clicuri</th><th>WhatsApp · clicuri</th><th>Formular → WhatsApp</th><th>Audituri primite</th></tr></thead><tbody>
    <?php foreach($acquisition[$group] as $row): ?><tr><th scope="row"><?php if($group==='sources'): ?><?= cms_e(cms_lead_context_label($row)) ?><?php else: ?><?= cms_e($row['page'] ?: 'Pagină necunoscută') ?><?php endif; ?></th><?php foreach(['visits','phone','whatsapp','handoffs','audits'] as $key): ?><td><?= (int)$row[$key] ?></td><?php endforeach; ?></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </details><?php endforeach; ?>
  <details class="acquisition-breakdown"><summary>Butoanele și numerele folosite<span><?= count($acquisition['targets']) ?></span></summary>
    <div class="acquisition-targets"><?php foreach($acquisition['targets'] as $row): ?><p><strong><?= cms_e(['phone'=>'Telefon','whatsapp'=>'WhatsApp','email'=>'Email'][$row['kind']] ?? $row['kind']) ?><?= $row['target']!=='other'?' · +'.cms_e($row['target']):'' ?></strong><span><?= cms_e(['header'=>'Meniu','footer'=>'Subsol','assistant'=>'Asistent AI','contact-form'=>'Formular de contact','page'=>'În pagină','hero'=>'Introducere','sticky'=>'Buton fix','final'=>'Final pagină','mid-page'=>'În pagină'][$row['placement']] ?? $row['placement']) ?></span><b><?= (int)$row[$row['kind']] ?></b></p><?php endforeach; ?><?php if(!$acquisition['targets']): ?><p>Niciun clic în interval.</p><?php endif; ?></div>
  </details>
  <details class="acquisition-method"><summary>Cum se interpretează raportul</summary><p>Sursa este cea a vizitei curente, păstrată la navigarea între pagini. O campanie nouă sau 30 de minute de inactivitate începe o vizită nouă. Identificarea fără cookie-uri este aproximativă: dispozitivele care împart aceeași conexiune și același browser pot fi grupate. Nu urmărim persoane între dispozitive.</p><p>„Direct / sursă indisponibilă” poate include linkuri din aplicații care nu transmit sursa. Pentru postări folosește linkuri UTM. Referințele Google fără UTM nu disting sigur Maps de căutarea obișnuită. Vizitele cu preferințe de confidențialitate restrictive și browserul autentificat în CMS sunt excluse. Evenimentele locale se păstrează 90 de zile. Formularele de contact nu sunt stocate. Nu trimitem nume, emailuri sau mesaje la Google Analytics.</p></details>
</section>
