<?php
$cfg = isset($config) && is_array($config) ? $config : knRugNormalize(knRugDefaultConfig());
$h   = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$fmt = function ($v) { return $v === '' || $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
$dayNames = array(1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche');

$tierRow = function ($i, $t, $from) use ($h, $fmt) {
    ob_start(); ?>
    <tr class="rg-item" data-i="<?= $h($i) ?>">
      <td class="rg-from"><?= $h($from) ?></td>
      <td><input type="text" inputmode="decimal" name="tiers[<?= $h($i) ?>][to]" value="<?= $h($fmt($t['to'])) ?>" placeholder="au-delà" data-to></td>
      <td><input type="text" inputmode="decimal" name="tiers[<?= $h($i) ?>][rate]" value="<?= $h($fmt($t['rate'])) ?>" required data-rate></td>
      <td class="rg-tools"><button type="button" class="btn btn-danger btn-sm" data-remove title="Supprimer">×</button></td>
    </tr>
    <?php return ob_get_clean();
};
$sizeRow = function ($i, $s) use ($h) {
    ob_start(); ?>
    <tr class="rg-item" data-i="<?= $h($i) ?>">
      <td><input type="number" min="20" max="2000" name="sizes[<?= $h($i) ?>][w]" value="<?= $h($s['w']) ?>" required data-sw></td>
      <td><input type="number" min="20" max="2000" name="sizes[<?= $h($i) ?>][l]" value="<?= $h($s['l']) ?>" required data-sl></td>
      <td><input type="text" name="sizes[<?= $h($i) ?>][badge]" value="<?= $h($s['badge']) ?>" maxlength="30" placeholder="Le plus courant"></td>
      <td class="rg-price" data-sp>—</td>
      <td class="rg-tools"><button type="button" class="btn btn-secondary btn-sm" data-up>↑</button> <button type="button" class="btn btn-secondary btn-sm" data-down>↓</button> <button type="button" class="btn btn-danger btn-sm" data-remove>×</button></td>
    </tr>
    <?php return ob_get_clean();
};
$slotRow = function ($i, $s) use ($h, $dayNames) {
    ob_start(); ?>
    <div class="card rg-item rg-slot" data-i="<?= $h($i) ?>">
      <div class="rg-slot__bar">
        <input type="text" name="slots[<?= $h($i) ?>][label]" value="<?= $h($s['label']) ?>" maxlength="40" required placeholder="8 h – 12 h" aria-label="Libellé du créneau">
        <span class="rg-tools"><button type="button" class="btn btn-secondary btn-sm" data-up>↑</button> <button type="button" class="btn btn-secondary btn-sm" data-down>↓</button> <button type="button" class="btn btn-danger btn-sm" data-remove>×</button></span>
      </div>
      <div class="rg-checks"><span class="rg-mini">Seulement le :</span>
        <?php foreach ($dayNames as $dk => $dl): if ($dk === 7) continue; ?>
        <label><input type="checkbox" name="slots[<?= $h($i) ?>][days][]" value="<?= $dk ?>"<?= in_array($dk, $s['days'], true) ? ' checked' : '' ?>> <?= $h(mb_substr($dl, 0, 3)) ?>.</label>
        <?php endforeach; ?>
        <span class="rg-mini">(rien de coché = tous les jours de tournée)</span>
      </div>
    </div>
    <?php return ob_get_clean();
};
$txtLabels = array(
    'included'   => array('Ce qui est compris (un point par ligne)', 6),
    'reserves'   => array('Réserves « Bon à savoir » (une par ligne)', 3),
    'degressive' => array('Phrase sur le dégressif (affichée dans le bloc « Tapis : prix des tailles courantes »)', 2),
    'engagement' => array("Case d'engagement de présence (obligatoire dans le formulaire)", 3),
    'cgv_url'    => array('Lien vers les conditions générales', 0),
    'return'     => array('Délai de retour, enlèvement à domicile (formulaire et e-mail ; accordé tout seul au singulier ou au pluriel dans le formulaire)', 0),
    'return_atelier' => array("Délai et retrait, dépôt à l'atelier (formulaire et e-mail)", 0),
    'zone'       => array('Zone desservie (affichée dans « Bon à savoir » ; vide = masqué)', 2),
    'zone_out'   => array('Message si l\'adresse est hors zone', 2),
    'home_label' => array('Option domicile : libellé du choix', 0),
    'home_info'  => array('Option domicile : précision sous le libellé', 0),
    'dropoff_label' => array('Option atelier : libellé du choix', 0),
    'dropoff_place' => array('Option atelier : précision sous le libellé', 0),
    'dropoff_info'  => array("Option atelier : adresse de l'atelier (formulaire et e-mail)", 2),
    'dropoff_maps'  => array("Option atelier : lien Google Maps vers l'atelier (bouton « Itinéraire »)", 0),
    'cta'        => array("Bouton d'envoi : enlèvement à domicile", 0),
    'cta_atelier' => array("Bouton d'envoi : dépôt à l'atelier", 0),
    'success'    => array("Message affiché après l'envoi : enlèvement à domicile", 2),
    'success_atelier' => array("Message affiché après l'envoi : dépôt à l'atelier", 2),
);
?>
<div class="page-header">
  <div>
    <h1>Simulateur tapis</h1>
    <p class="page-sub">Le calculateur de prix et la demande d'enlèvement. Ces réglages valent pour tous les blocs « Simulateur tapis » du site.</p>
  </div>
  <?php if (!empty($preview_url)): ?><div class="page-header__actions"><a class="btn btn-secondary" href="<?= $h($preview_url) ?>" target="_blank" rel="noopener">Tester sur le site ↗</a></div><?php endif; ?>
</div>
<?php if (!empty($live)): ?>
<div class="rg-live">
  <strong>Liaison avec la plateforme active.</strong> Les prix, la zone desservie, les jours de tournée et les créneaux de dépôt du simulateur viennent de la plateforme de réservation : modifiez-les dans <em>Tapis › Réglages</em>, l'encadré « Ce que le site propose » y montre aussi pourquoi aucune date n'apparaîtrait. Les e-mails de confirmation partent de la plateforme. Ici, il reste les tailles affichées (prix calculés par la plateforme), les textes du simulateur et l'e-mail de secours utilisé si la plateforme ne répond pas.
</div>
<?php endif; ?>
<?php if ($source === 'default' && empty($live)): ?>
<div class="flash-success">Valeurs par défaut chargées (grille 27 / 20 / 17 / 16 €/m², minimum 39 € par tapis et 89 € par demande). Vérifiez-les puis enregistrez.</div>
<?php endif; ?>

<form method="POST" action="/admin/rug" id="rg-form">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
  <input type="hidden" name="tab" value="prix" data-tabfield>

  <nav class="ca-tabs" role="tablist">
    <?php foreach (array('prix' => 'Prix', 'tailles' => 'Tailles affichées', 'passages' => 'Jours & créneaux', 'textes' => 'Textes', 'email' => empty($live) ? 'E-mail client' : 'E-mail de secours') as $tk => $tl): if (!empty($live) && ($tk === 'prix' || $tk === 'passages')) continue; ?>
    <button type="button" role="tab" class="ca-tab" data-tab="<?= $tk ?>"><?= $h($tl) ?></button>
    <?php endforeach; ?>
  </nav>

  <section data-panel="prix">
    <div class="card">
      <div class="card-title">Prix au m², par tranche</div>
      <p class="ca-help">Dégressif par paliers : chaque m² est payé au tarif de sa tranche (les 4 premiers m² à 27 €, du 5e au 8e à 20 €, etc.). Laissez « jusqu'à » vide pour la dernière tranche. Prix TVAC, arrondis à l'euro.</p>
      <div class="ca-table-wrap"><table class="ca-table rg-table" style="min-width:0">
        <thead><tr><th>De (m²)</th><th>Jusqu'à (m²)</th><th>Prix client €/m²</th><th></th></tr></thead>
        <tbody data-list="tiers">
        <?php $from = 0; foreach ($cfg['tiers'] as $i => $t) { echo $tierRow($i, $t, $fmt($from)); $from = $t['to']; } ?>
        </tbody>
      </table></div>
      <button type="button" class="btn btn-secondary btn-sm" data-add="tiers" style="margin-top:.6rem">+ Ajouter une tranche</button>
    </div>
    <div class="card">
      <div class="card-title">Minimums</div>
      <div class="form-row">
        <div class="form-group"><label>Minimum par tapis (€)</label><input type="text" inputmode="decimal" name="min_rug" value="<?= $h($fmt($cfg['min_rug'])) ?>" data-minrug></div>
        <div class="form-group"><label>Forfait minimum par demande (€) <small>(couvre l'enlèvement et le retour)</small></label><input type="text" inputmode="decimal" name="min_order" value="<?= $h($fmt($cfg['min_order'])) ?>" data-minorder></div>
      </div>
    </div>
    <div class="card">
      <div class="card-title">Option « Dépôt et retrait à l'atelier »</div>
      <p class="ca-help">Le client qui dépose et reprend lui-même son tapis à l'atelier bénéficie de cette réduction sur le prix global (forfait minimum compris). Mettez 0 pour masquer l'option. Adresse et horaires : onglet Textes.</p>
      <div class="form-group" style="max-width:260px"><label>Réduction (€)</label><input type="number" min="0" max="1000" name="dropoff_discount" value="<?= $h($cfg['dropoff_discount']) ?>"></div>
    </div>
    <div class="card">
      <div class="card-title">Tester un prix</div>
      <div class="form-row" style="align-items:end">
        <div class="form-group"><label>Largeur (cm)</label><input type="number" value="200" data-tw></div>
        <div class="form-group"><label>Longueur (cm)</label><input type="number" value="300" data-tl></div>
        <div class="form-group"><label>Prix client</label><div class="rg-test" data-tp>—</div></div>
      </div>
      <p class="ca-help" style="margin:0">Calcul en direct avec les valeurs saisies ci-dessus (avant enregistrement).</p>
    </div>
  </section>

  <section data-panel="tailles" hidden>
    <div class="card">
      <div class="card-title">Tailles affichées sur la page</div>
      <p class="ca-help">Les formats que vos clients reconnaissent. Le prix est calculé automatiquement avec la grille (jamais saisi à la main), il est donc toujours identique à celui du simulateur. 6 tailles maximum.</p>
      <div class="ca-table-wrap"><table class="ca-table rg-table" style="min-width:0">
        <thead><tr><th>Largeur (cm)</th><th>Longueur (cm)</th><th>Badge <small>(optionnel)</small></th><th>Prix</th><th></th></tr></thead>
        <tbody data-list="sizes"><?php foreach ($cfg['sizes'] as $i => $s) echo $sizeRow($i, $s); ?></tbody>
      </table></div>
      <button type="button" class="btn btn-secondary btn-sm" data-add="sizes" style="margin-top:.6rem">+ Ajouter une taille</button>
    </div>
  </section>

  <section data-panel="passages" hidden>
    <div class="card">
      <div class="card-title">Jours de tournée</div>
      <div class="rg-checks rg-checks--big">
        <?php foreach ($dayNames as $dk => $dl): ?>
        <label><input type="checkbox" name="days[]" value="<?= $dk ?>"<?= in_array($dk, $cfg['days'], true) ? ' checked' : '' ?>> <?= $h($dl) ?></label>
        <?php endforeach; ?>
      </div>
      <div class="form-row" style="margin-top:1rem">
        <div class="form-group"><label>Délai minimum avant le premier passage (jours)</label><input type="number" min="0" max="60" name="lead_days" value="<?= $h($cfg['lead_days']) ?>"></div>
        <div class="form-group"><label>Nombre de dates proposées</label><input type="number" min="1" max="30" name="count" value="<?= $h($cfg['count']) ?>"></div>
      </div>
      <div class="form-group"><label>Dates bloquées <small>(congés, jours fériés… une par ligne, format JJ/MM/AAAA)</small></label>
        <textarea name="blocked" rows="4" placeholder="25/12/2026&#10;01/01/2027"><?= $h(implode("\n", array_map(function ($d) { return date('d/m/Y', strtotime($d)); }, $cfg['blocked']))) ?></textarea></div>
    </div>
    <div class="card">
      <div class="card-title">Zone desservie à domicile</div>
      <p class="ca-help">Codes postaux où l'enlèvement à domicile est proposé : plages et codes séparés par des virgules (ex. <code>4000-4999</code> pour la province de Liège, <code>4000-4999, 5000-5680</code> pour ajouter Namur). Une adresse hors zone est refusée avec le message de l'onglet Textes, et le client peut choisir le dépôt à l'atelier. Laissez vide pour ne pas contrôler.</p>
      <div class="form-group" style="max-width:420px"><label>Codes postaux desservis</label><input type="text" name="zone_postcodes" value="<?= $h($cfg['zone_postcodes']) ?>" placeholder="4000-4999"></div>
    </div>
    <div class="card">
      <div class="card-title">Créneaux horaires proposés</div>
      <p class="ca-help">Ajoutez, renommez, réordonnez ou supprimez les créneaux. Cochez des jours pour réserver un créneau à certains jours seulement (ex. « 16 h – 19 h » uniquement le jeudi).</p>
      <div data-list="slots"><?php foreach ($cfg['slots'] as $i => $s) echo $slotRow($i, $s); ?></div>
      <button type="button" class="btn btn-secondary btn-sm" data-add="slots">+ Ajouter un créneau</button>
    </div>
    <div class="card">
      <div class="card-title">Dépôt à l'atelier par le client</div>
      <p class="ca-help">Jours et créneaux proposés au client qui dépose lui-même son tapis (option « −<?= $h($cfg['dropoff_discount']) ?> € »). Les dates bloquées ci-dessus s'appliquent aussi.</p>
      <div class="rg-checks rg-checks--big">
        <?php foreach ($dayNames as $dk => $dl): ?>
        <label><input type="checkbox" name="drop_days[]" value="<?= $dk ?>"<?= in_array($dk, $cfg['drop_days'], true) ? ' checked' : '' ?>> <?= $h($dl) ?></label>
        <?php endforeach; ?>
      </div>
      <div class="form-row" style="margin-top:1rem">
        <div class="form-group"><label>Délai minimum avant le premier dépôt (jours)</label><input type="number" min="0" max="60" name="drop_lead_days" value="<?= $h($cfg['drop_lead_days']) ?>"></div>
        <div class="form-group"><label>Nombre de dates proposées</label><input type="number" min="1" max="20" name="drop_count" value="<?= $h($cfg['drop_count']) ?>"></div>
      </div>
      <div class="form-group" style="max-width:420px"><label>Créneaux de dépôt <small>(un par ligne)</small></label>
        <textarea name="drop_slots" rows="3" placeholder="10 h – 11 h 30"><?= $h(implode("\n", $cfg['drop_slots'])) ?></textarea></div>
      <p class="ca-help" style="margin:0"><strong>Prochains dépôts proposés :</strong>
        <?php $dd = knRugDropDates($cfg); echo $dd ? $h(implode(' · ', array_map(function ($d) { $t = strtotime($d['date']); return knRugDayName($d['dow']) . ' ' . (int) date('j', $t) . ' ' . knRugMonth((int) date('n', $t), true); }, $dd))) . ' (' . $h(implode(', ', $cfg['drop_slots'])) . ')' : 'aucun'; ?></p>
    </div>
    <div class="card">
      <div class="card-title">Aperçu des prochaines dates</div>
      <ul class="rg-preview">
        <?php foreach (knRugDates($cfg) as $d): $t = strtotime($d['date']); ?>
        <li><strong><?= $h(ucfirst(knRugDayName($d['dow'])) . ' ' . (int) date('j', $t) . ' ' . knRugMonth((int) date('n', $t))) ?></strong> : <?= $h(implode(' · ', $d['slots'])) ?></li>
        <?php endforeach; ?>
      </ul>
      <p class="ca-help" style="margin:0">Aperçu des réglages enregistrés : enregistrez pour mettre à jour.</p>
    </div>
  </section>

  <section data-panel="textes" hidden>
    <div class="card">
      <?php foreach ($txtLabels as $k => $l): ?>
      <div class="form-group"><label><?= $h($l[0]) ?></label>
        <?php if ($l[1] > 0): ?><textarea name="txt[<?= $k ?>]" rows="<?= $l[1] ?>"><?= $h($cfg['txt'][$k]) ?></textarea>
        <?php else: ?><input type="text" name="txt[<?= $k ?>]" value="<?= $h($cfg['txt'][$k]) ?>" maxlength="300"><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section data-panel="email" hidden>
    <div class="card">
      <div class="card-title">E-mail de confirmation envoyé au client</div>
      <p class="ca-help">Envoyé automatiquement à l'adresse saisie par le client, juste après sa demande. Il part de l'adresse d'expédition des Réglages (Formulaire de contact) ; si le client répond, sa réponse arrive sur l'adresse qui reçoit les notifications.</p>
      <div class="form-group" style="max-width:320px"><label>Envoi</label>
        <select name="txt[mail_enabled]"><option value="1"<?= $cfg['txt']['mail_enabled'] === '1' ? ' selected' : '' ?>>Activé</option><option value="0"<?= $cfg['txt']['mail_enabled'] === '0' ? ' selected' : '' ?>>Désactivé</option></select></div>
      <div class="rg-variants" role="radiogroup" aria-label="Version de l'e-mail">
        <label><input type="radio" name="_mailvar" value="home" checked> Enlèvement à domicile</label>
        <label><input type="radio" name="_mailvar" value="atelier"> Dépôt à l'atelier</label>
      </div>
      <?php foreach (array('home' => '', 'atelier' => '_atelier') as $vk => $sfx): ?>
      <div data-variant="<?= $vk ?>"<?= $vk === 'atelier' ? ' hidden' : '' ?>>
        <div class="form-group"><label>Objet</label><input type="text" name="txt[mail_subject<?= $sfx ?>]" value="<?= $h($cfg['txt']['mail_subject' . $sfx]) ?>" maxlength="200" data-mail-subject></div>
        <div class="form-group"><label>Message</label><textarea name="txt[mail_body<?= $sfx ?>]" rows="18" data-mail-body style="font-family:ui-monospace,Menlo,monospace;font-size:.85rem;line-height:1.55"><?= $h($cfg['txt']['mail_body' . $sfx]) ?></textarea></div>
      </div>
      <?php endforeach; ?>
      <div class="rg-howto">
        <strong>Mise en forme</strong> : l'e-mail est envoyé dans le gabarit Keepnew (bandeau bleu nuit, carte blanche, pied de page).
        <ul>
          <li><b>Texte simple</b> : une ligne vide = nouveau paragraphe, une ligne qui commence par <code>- </code> = liste à puces, <code>**texte**</code> = gras.</li>
          <li><b>HTML</b> : vous pouvez aussi écrire directement du HTML (<code>&lt;p&gt;</code>, <code>&lt;strong&gt;</code>, <code>&lt;a href="…"&gt;</code>, <code>&lt;h2&gt;</code>, <code>&lt;img&gt;</code>…). Il est alors utilisé tel quel, avec des styles en ligne de préférence (<code>style="color:#A15D69"</code>).</li>
          <li><code>{recapitulatif}</code> seul sur sa ligne affiche l'encadré crème avec les tapis, le total, le jour de passage et l'adresse.</li>
        </ul>
      </div>
      <p class="ca-help" style="margin-bottom:.5rem">Champs remplis automatiquement (cliquez pour insérer à l'endroit du curseur) :</p>
      <div class="rg-vars">
        <?php foreach (array('{recapitulatif}' => 'Encadré récapitulatif', '{prenom}' => 'Prénom', '{nom}' => 'Nom complet', '{tapis}' => 'Liste des tapis et prix', '{total}' => 'Total TVAC', '{passage}' => 'Jour et créneau', '{adresse}' => "Adresse d'enlèvement", '{telephone}' => 'Téléphone', '{remarques}' => 'Remarques du client', '{infos_pratiques}' => "Rappel de présence (domicile) ou adresse de l'atelier + bouton Itinéraire (dépôt)", '{itineraire}' => "Lien Google Maps vers l'atelier", '{delai}' => 'Délai de retour') as $vk => $vl): ?>
        <button type="button" class="btn btn-secondary btn-sm" data-var="<?= $h($vk) ?>" title="<?= $h($vl) ?>"><?= $h($vk) ?> <small>· <?= $h($vl) ?></small></button>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-title">Aperçu avec un exemple</div>
      <div class="rg-mail"><p class="rg-mail__subj" data-mail-prev-subj></p><iframe class="rg-mail__frame" data-mail-frame title="Aperçu de l'e-mail" sandbox=""></iframe></div>
      <div class="rg-test-row"><button type="button" class="btn btn-secondary" data-mail-test>M'envoyer un e-mail de test</button><span class="rg-test-msg" data-mail-test-msg></span></div>
      <p class="ca-help" style="margin:.5rem 0 0">L'aperçu et le test utilisent le texte affiché ci-dessus, même avant l'enregistrement. Le test part vers l'adresse qui reçoit les notifications (Réglages).</p>
    </div>
  </section>

  <div class="ca-savebar"><span class="ca-dirty" data-dirty hidden>Modifications non enregistrées</span><button type="button" class="btn btn-secondary" data-cancel hidden>Annuler</button><button type="submit" class="btn">Enregistrer</button></div>
</form>

<template id="rg-tpl-tiers"><?= $tierRow('__I__', array('to' => '', 'rate' => ''), '') ?></template>
<template id="rg-tpl-sizes"><?= $sizeRow('__I__', array('w' => '', 'l' => '', 'badge' => '')) ?></template>
<template id="rg-tpl-slots"><?= $slotRow('__I__', array('label' => '', 'days' => array())) ?></template>

<style>
.ca-tabs { display: inline-flex; flex-wrap: wrap; gap: 4px; background: #EFEAE0; padding: 4px; border-radius: 12px; margin-bottom: 18px; }
.ca-tab { appearance: none; border: 0; background: none; font: inherit; font-size: 14px; font-weight: 600; padding: 7px 14px; border-radius: 9px; cursor: pointer; color: var(--ink-2); }
.ca-tab.is-active { background: #fff; color: var(--navy); box-shadow: 0 1px 2px rgba(27,42,74,.12); }
.ca-help { color: var(--color-muted); font-size: .875rem; margin: 0 0 1rem; }
.ca-table-wrap { overflow-x: auto; }
.ca-table { border-collapse: collapse; width: 100%; font-size: .875rem; }
.ca-table th, .ca-table td { border: 1px solid var(--color-border); padding: .4rem .5rem; text-align: left; }
.ca-table thead th { background: rgba(0,0,0,.03); white-space: nowrap; }
.rg-table td input { width: 7rem; }
.rg-table td input[name$="[badge]"] { width: 12rem; }
.rg-from { color: var(--color-muted); white-space: nowrap; }
.rg-price { font-weight: 700; white-space: nowrap; }
.rg-tools { white-space: nowrap; text-align: right; }
.rg-test { font-size: 1.5rem; font-weight: 700; padding: .3rem 0; }
.rg-checks { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem 1rem; }
.rg-checks label { display: inline-flex; align-items: center; gap: .3rem; font-weight: 400; margin: 0; }
.rg-checks--big label { font-weight: 600; }
.rg-mini { font-size: .78rem; color: var(--color-muted); }
.rg-slot { padding: .8rem 1rem; margin-bottom: .6rem; }
.rg-slot__bar { display: flex; gap: .6rem; align-items: center; margin-bottom: .5rem; }
.rg-slot__bar input { flex: 1; max-width: 260px; }
.rg-preview { margin: 0 0 .75rem; padding-left: 1.1rem; line-height: 1.8; }
.rg-vars { display: flex; flex-wrap: wrap; gap: .35rem; }
.rg-variants { display: inline-flex; gap: .25rem; padding: .25rem; margin-bottom: 1rem; border: 1px solid var(--color-border); border-radius: 999px; }
.rg-variants label { display: inline-flex; align-items: center; gap: .35rem; margin: 0; padding: .4rem .9rem; border-radius: 999px; cursor: pointer; font-weight: 600; }
.rg-variants label:has(input:checked) { background: var(--color-primary, #24355C); color: #fff; }
.rg-variants input { position: absolute; opacity: 0; pointer-events: none; }
.rg-vars small { font-weight: 400; opacity: .7; }
.rg-mail { border: 1px solid var(--color-border); border-radius: 8px; background: #fff; }
.rg-mail__subj { margin: 0; padding: .7rem 1rem; border-bottom: 1px solid var(--color-border); font-weight: 700; }
.rg-mail__frame { display: block; width: 100%; height: 720px; border: 0; border-radius: 0 0 8px 8px; background: #F7F4EC; }
.rg-howto { font-size: .85rem; color: var(--color-muted); background: rgba(0,0,0,.025); border-radius: 8px; padding: .75rem 1rem; margin: -.25rem 0 1rem; line-height: 1.55; }
.rg-howto ul { margin: .35rem 0 0; padding-left: 1.1rem; }
.rg-howto code { font-size: .8rem; background: rgba(0,0,0,.05); padding: 0 .25rem; border-radius: 3px; }
.rg-test-row { display: flex; align-items: center; gap: .75rem; margin-top: .9rem; flex-wrap: wrap; }
.rg-test-msg { font-size: .875rem; }
.rg-live { background: #EEF4FF; box-shadow: 0 0 0 1px #BFD3F6; color: #1F3A68; border-radius: 12px; padding: 14px 16px; margin: 0 0 18px; line-height: 1.55; font-size: 14px; }
.ca-savebar { position: sticky; bottom: 0; display: flex; align-items: center; justify-content: flex-end; gap: 10px; padding: 14px 0; background: var(--cream, #F7F4EC); border-top: 1px solid var(--line); margin-top: 18px; z-index: 5; }
.ca-dirty { margin-right: auto; font-size: 14px; font-weight: 600; color: #B45309; }
</style>
<script>
(function () {
  var form = document.getElementById('rg-form');
  var tabs = form.querySelectorAll('[data-tab]'), panels = form.querySelectorAll('[data-panel]'), tabField = form.querySelector('[data-tabfield]');
  function show(name) {
    var ok = false; tabs.forEach(function (t) { if (t.dataset.tab === name) ok = true; });
    if (!ok) name = tabs[0].dataset.tab;
    tabs.forEach(function (t) { var on = t.dataset.tab === name; t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
    panels.forEach(function (p) { p.hidden = p.dataset.panel !== name; });
    tabField.value = name;
  }
  tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.tab); history.replaceState(null, '', '#' + t.dataset.tab); }); });
  show((location.hash || '').slice(1));

  function num(v) { v = String(v || '').replace(',', '.').trim(); return v === '' ? null : parseFloat(v); }
  // Même calcul que knRugPrice() (PHP), pour l'aperçu dans l'admin
  function tiers() {
    var out = [];
    form.querySelectorAll('[data-list="tiers"] .rg-item').forEach(function (r) {
      var rate = num(r.querySelector('[data-rate]').value), to = num(r.querySelector('[data-to]').value);
      if (rate !== null) out.push({ to: to === null ? Infinity : to, rate: rate });
    });
    out.sort(function (a, b) { return a.to - b.to; });
    return out;
  }
  function price(w, l) {
    var m2 = Math.max(0, w) * Math.max(0, l) / 10000, t = tiers(), tot = 0, from = 0;
    if (m2 <= 0) return 0;
    for (var i = 0; i < t.length && m2 > from; i++) { tot += (Math.min(m2, t[i].to) - from) * t[i].rate; from = t[i].to; }
    return Math.max(Math.round(tot), num(form.querySelector('[data-minrug]').value) || 0);
  }
  function refresh() {
    var from = 0;
    form.querySelectorAll('[data-list="tiers"] .rg-item').forEach(function (r) {
      r.querySelector('.rg-from').textContent = String(from).replace('.', ',');
      var to = num(r.querySelector('[data-to]').value); if (to !== null) from = to;
    });
    form.querySelectorAll('[data-list="sizes"] .rg-item').forEach(function (r) {
      var w = parseInt(r.querySelector('[data-sw]').value, 10) || 0, l = parseInt(r.querySelector('[data-sl]').value, 10) || 0;
      r.querySelector('[data-sp]').textContent = w && l ? price(w, l) + ' €' : '—';
    });
    var tw = parseInt(form.querySelector('[data-tw]').value, 10) || 0, tl = parseInt(form.querySelector('[data-tl]').value, 10) || 0;
    var p = price(tw, tl), mo = num(form.querySelector('[data-minorder]').value) || 0;
    form.querySelector('[data-tp]').textContent = p ? p + ' €' + (p < mo ? ' (seul : ' + mo + ' € avec le forfait)' : '') : '—';
  }
  form.addEventListener('input', refresh);

  // E-mail client : insertion des champs et aperçu
  var variant = 'home', mb, ms, lastField;
  function setVariant(v) {
    variant = v;
    form.querySelectorAll('[data-variant]').forEach(function (b) { b.hidden = b.dataset.variant !== v; });
    var box = form.querySelector('[data-variant="' + v + '"]');
    mb = box.querySelector('[data-mail-body]'); ms = box.querySelector('[data-mail-subject]'); lastField = mb;
  }
  setVariant('home');
  form.querySelectorAll('[data-mail-body], [data-mail-subject]').forEach(function (el) {
    el.addEventListener('focus', function () { lastField = el; });
    el.addEventListener('input', function () { mailPrev(); });
  });
  form.querySelectorAll('input[name="_mailvar"]').forEach(function (r) { r.addEventListener('change', function () { setVariant(r.value); mailPrev(); }); });
  form.querySelectorAll('[data-var]').forEach(function (b) {
    b.addEventListener('click', function () {
      var el = lastField, v = b.dataset.var, a = el.selectionStart != null ? el.selectionStart : el.value.length, z = el.selectionEnd != null ? el.selectionEnd : a;
      el.value = el.value.slice(0, a) + v + el.value.slice(z); el.focus(); el.selectionStart = el.selectionEnd = a + v.length; mailPrev();
    });
  });
  var frame = form.querySelector('[data-mail-frame]'), pt = null, pseq = 0;
  function draft() { var fd = new FormData(); fd.append('variant', variant); fd.append('mail_subject', ms.value); fd.append('mail_body', mb.value); fd.append('csrf_token', form.querySelector('[name="csrf_token"]').value); return fd; }
  function mailPrev() {
    clearTimeout(pt);
    pt = setTimeout(function () {
      var id = ++pseq;
      fetch('/admin/rug/mail-preview', { method: 'POST', body: draft(), credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
        if (id !== pseq) return;
        form.querySelector('[data-mail-prev-subj]').textContent = j.subject || '';
        frame.srcdoc = j.html || '';
      }).catch(function () {});
    }, 300);
  }
  mailPrev();
  var tb = form.querySelector('[data-mail-test]'), tm = form.querySelector('[data-mail-test-msg]');
  tb.addEventListener('click', function () {
    tb.disabled = true; tm.textContent = 'Envoi…'; tm.style.color = '';
    fetch('/admin/rug/mail-test', { method: 'POST', body: draft(), credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      tm.textContent = j.ok ? j.message : j.error; tm.style.color = j.ok ? '#3E7C4F' : '#B3453E';
    }).catch(function () { tm.textContent = 'Erreur réseau.'; tm.style.color = '#B3453E'; }).then(function () { tb.disabled = false; });
  });

  var seq = Date.now();
  function wire(item) {
    var up = item.querySelector('[data-up]'), down = item.querySelector('[data-down]'), rm = item.querySelector('[data-remove]');
    if (up) up.addEventListener('click', function () { var p = item.previousElementSibling; if (p) item.parentNode.insertBefore(item, p); });
    if (down) down.addEventListener('click', function () { var n = item.nextElementSibling; if (n) item.parentNode.insertBefore(n, item); });
    if (rm) rm.addEventListener('click', function () {
      var list = item.parentNode;
      if (list.dataset.list !== 'sizes' && list.querySelectorAll('.rg-item').length <= 1) { alert('Il faut garder au moins un élément.'); return; }
      if (!confirm('Supprimer cet élément ?')) return;
      item.remove(); refresh();
    });
  }
  ['tiers', 'sizes', 'slots'].forEach(function (list) {
    var box = form.querySelector('[data-list="' + list + '"]');
    box.querySelectorAll('.rg-item').forEach(wire);
    form.querySelector('[data-add="' + list + '"]').addEventListener('click', function () {
      if (list === 'sizes' && box.querySelectorAll('.rg-item').length >= 6) { alert('6 tailles maximum.'); return; }
      box.insertAdjacentHTML('beforeend', document.getElementById('rg-tpl-' + list).innerHTML.replace(/__I__/g, 'n' + (seq++)));
      var it = box.lastElementChild; wire(it); var f = it.querySelector('input'); if (f) f.focus(); refresh();
    });
  });
  refresh();
})();
</script>
<script>
(function () {
  var f = document.getElementById('rg-form'); if (!f) return;
  var d = false, bar = f.querySelector('[data-dirty]'), c = f.querySelector('[data-cancel]');
  function on() { if (d) return; d = true; bar.hidden = false; c.hidden = false; }
  f.addEventListener('input', on); f.addEventListener('change', on);
  f.addEventListener('click', function (e) { if (e.target.closest('[data-add],[data-remove],[data-up],[data-down]')) on(); });
  c.addEventListener('click', function () { if (confirm('Annuler les modifications non enregistrées ?')) { d = false; location.reload(); } });
  f.addEventListener('submit', function () { d = false; });
  window.addEventListener('beforeunload', function (e) { if (d) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
