<?php
require_once __DIR__ . '/_block_helpers.php';

static $knContactCount = 0;
$knContactCount++;
$uid      = 'kn-contact-' . $knContactCount;
$anchorId = $knContactCount === 1 ? 'contact' : $uid;
if (!empty($block['anchor']) && preg_match('/^\s*id="([^"]+)"/', blockAnchor($block), $__am)) $anchorId = $__am[1];

$bg     = isset($block['bg']) ? $block['bg'] : 'cream';
$isDark = ($bg === 'blue' || $bg === 'night');

$ch = isset($contact_channels) && is_array($contact_channels) ? $contact_channels : array();
$on = function ($key) use ($block) { return !isset($block[$key]) || !empty($block[$key]); };

// Destination : messages du site, demande de devis libre, ou formulaire dédié camping-car / polissage
$sendTo  = isset($block['send_to']) ? (string) $block['send_to'] : '';
$variant = in_array($sendTo, array('caravan', 'polish'), true) ? $sendTo : '';
// Camping-car : présentation en 3 étapes, avec le déroulé du devis à côté du formulaire
$steps   = $variant === 'caravan' && isset($block['form_layout']) && $block['form_layout'] === 'steps';
$V = function ($generic, $caravan, $polish) use ($variant) { return $variant === 'caravan' ? $caravan : ($variant === 'polish' ? $polish : $generic); };

$t = function ($key, $default) use ($block) {
    return isset($block[$key]) && trim((string) $block[$key]) !== '' ? (string) $block[$key] : $default;
};
$eyebrow    = $t('eyebrow', $V('UNE QUESTION OU UN PROJET ?', 'DEVIS CAMPING-CAR ET CARAVANE', 'DEVIS POLISSAGE ET CÉRAMIQUE'));
$h2         = $t('h2', $V('Parlons de <span class="hl">votre besoin</span>', 'Votre camping-car <span class="hl">comme neuf</span>, chez vous', 'Retrouvez l\'éclat de <span class="hl">votre carrosserie</span>'));
$intro      = $t('intro', $V('Le formulaire de réservation ne correspond pas tout à fait à votre situation ? Devis sur mesure, question, cas particulier : écrivez-nous, nous vous répondons personnellement.',
    'Répondez à quelques questions et ajoutez des photos : nous vous envoyons un prix ferme, puis nous fixons ensemble le rendez-vous par téléphone.',
    'Indiquez votre véhicule, l\'état de la peinture et ajoutez quelques photos : nous vous répondons avec un prix ferme et la formule adaptée.'));
$formTitle  = $t('form_title', $V('Écrivez-nous', 'Votre devis camping-car', 'Votre devis polissage'));
$formIntro  = $t('form_intro', $V('Quelques mots suffisent, nous revenons vers vous rapidement.', 'Quelques questions pour chiffrer au plus juste. Nous vous appelons ensuite pour fixer le rendez-vous.', 'Décrivez votre véhicule et l\'état de la peinture. Nous revenons vers vous avec un prix ferme.'));
$submit     = $t('submit_label', $V('Envoyer mon message', 'Demander mon devis', 'Demander mon devis'));
$note       = $t('note', $V('Réponse personnelle sous 24 h ouvrées. Vos données ne servent qu\'à répondre à votre demande.', 'Devis personnel sous 24 h ouvrées. Vos données ne servent qu\'à répondre à votre demande.', 'Devis personnel sous 24 h ouvrées. Vos données ne servent qu\'à répondre à votre demande.'));
$okTitle    = $t('success_title', $V('Message bien reçu !', 'Demande bien reçue !', 'Demande bien reçue !'));
$okText     = $t('success_text', $V('Merci, nous vous répondons personnellement sous 24 h ouvrées. Pour une demande urgente, appelez-nous.', 'Merci, nous préparons votre devis et vous appelons pour fixer le rendez-vous.', 'Merci, nous préparons votre devis et vous appelons pour convenir de la date de dépôt à l\'atelier.'));
$consent    = $t('consent_text', 'J\'accepte que mes données soient utilisées pour répondre à ma demande.');
$privLabel  = $t('privacy_label', 'Politique de confidentialité');
$privUrl    = $t('privacy_url', isset($ch['privacy_url']) ? (string) $ch['privacy_url'] : '');
$chanTitle  = $t('channels_title', 'Ou contactez-nous directement');
$waText     = $t('whatsapp_text', 'Bonjour, j\'aimerais avoir des informations / un devis sur mesure.');

// Déroulé affiché à gauche du formulaire en étapes
$howSteps = array();
if ($steps) {
    foreach (isset($block['how_steps']) && is_array($block['how_steps']) ? $block['how_steps'] : array() as $h) {
        if (is_array($h) && trim((string) ($h['title'] ?? '')) !== '') $howSteps[] = $h;
    }
    $chanTitle = $t('channels_title', 'Plus simple pour vous ?');
    $formTitle = $t('form_title', 'Mon devis gratuit');
    $submit    = $t('submit_label', 'Recevoir mon devis');
    $note      = $t('note', 'Réponse sous 24 h ouvrées, sans engagement.');
}

$reassure = isset($block['items']) && is_array($block['items']) ? $block['items'] : $V(array(
    array('icon' => 'clock',        'text' => 'Réponse sous 24 h ouvrées'),
    array('icon' => 'shield-check', 'text' => 'Devis gratuit et sans engagement'),
    array('icon' => 'lock',         'text' => 'Vos données restent confidentielles'),
), array(
    array('icon' => 'check',        'text' => 'Prix ferme annoncé avant l\'intervention'),
    array('icon' => 'phone',        'text' => 'Rendez-vous fixé ensemble par téléphone'),
    array('icon' => 'home',         'text' => 'Nous venons là où le véhicule est garé'),
), array(
    array('icon' => 'check',        'text' => 'Prix ferme annoncé avant l\'intervention'),
    array('icon' => 'atelier',      'text' => 'Travail réalisé dans notre atelier'),
    array('icon' => 'phone',        'text' => 'Date de dépôt fixée ensemble par téléphone'),
));
$subjectsRaw = $t('subjects', "Devis sur mesure\nUne question\nAutre");
$subjects    = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $subjectsRaw)), 'strlen'));
if (!$subjects) $subjects = array('Devis sur mesure', 'Une question', 'Autre');

// Canaux de contact direct (n'apparaissent que s'ils sont renseignés dans les réglages et activés dans le bloc)
$channels = array();
if ($on('show_whatsapp') && !empty($ch['whatsapp'])) {
    $channels[] = array('cls' => 'whatsapp', 'icon' => 'whatsapp', 'label' => 'WhatsApp', 'href' => 'https://wa.me/' . $ch['whatsapp'] . '?text=' . rawurlencode($waText), 'ext' => true);
}
if ($on('show_messenger') && !empty($ch['messenger'])) {
    $channels[] = array('cls' => 'messenger', 'icon' => 'messenger', 'label' => 'Messenger', 'href' => $ch['messenger'], 'ext' => true);
}
if ($on('show_phone') && !empty($ch['phone'])) {
    $channels[] = array('cls' => 'phone', 'icon' => 'phone', 'label' => $ch['phone'], 'href' => 'tel:' . preg_replace('/[^+0-9]/', '', $ch['phone']), 'ext' => false);
}
if ($on('show_email') && !empty($ch['email'])) {
    $channels[] = array('cls' => 'mail', 'icon' => 'mail', 'label' => $ch['email'], 'href' => 'mailto:' . $ch['email'], 'ext' => false);
}
$socials = ($on('show_socials') && !empty($ch['socials']) && is_array($ch['socials'])) ? $ch['socials'] : array();
$socialLabels = array('facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'twitter' => 'X (Twitter)');

$isQuote   = $sendTo === 'quote';
$quoteTtl  = $t('quote_title', '');
$askPhotos = ($isQuote && !empty($block['allow_photos'])) || $variant !== '';
// Options camping-car : réglées dans l'éditeur du bloc (une par ligne, « Libellé | précision ») ; rien n'est affiché si la liste est vide
$cvOptions = array();
foreach (preg_split('/\r\n|\r|\n/', isset($block['caravan_options']) ? (string) $block['caravan_options'] : '') as $line) {
    $parts = array_map('trim', explode('|', $line, 2));
    if ($parts[0] !== '') $cvOptions[] = array('label' => mb_substr($parts[0], 0, 60), 'detail' => isset($parts[1]) ? mb_substr($parts[1], 0, 80) : '');
    if (count($cvOptions) >= 12) break;
}

$flag    = isset($_GET['contact']) ? (string) $_GET['contact'] : '';
$showOk  = $flag === 'ok';
$showErr = $flag === 'err';

$stamp   = \App\Controllers\ContactController::stamp();
$token   = \App\Controllers\ContactController::token();
$pageUrl = isset($_SERVER['REQUEST_URI']) ? (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
?>
<?php
// En étapes, les boutons « devis » mènent droit au formulaire : l'ancre est sur la carte.
// La section garde « contact » (liens existants et retour après un envoi sans script).
$sectionId = $steps && $anchorId !== 'contact' ? ($knContactCount === 1 ? 'contact' : $uid . '-section') : ($steps ? $uid . '-section' : $anchorId);
?>
<section class="<?php echo blockClasses($block, 'cream', 'kn-contact'); ?>" id="<?php echo $sectionId; ?>">
  <div class="container">
    <div class="kn-contact__grid<?php echo $steps ? ' kn-qs__layout' : ''; ?>">

      <div class="kn-contact__info">
        <span class="kn-eyebrow"><?php echo htmlspecialchars($eyebrow); ?></span>
        <h2 class="kn-section__title"><?php echo $h2; ?></h2>
        <?php if (!$steps || !$howSteps): ?>
        <p class="kn-contact__intro"><?php echo htmlspecialchars($intro); ?></p>
        <?php else: ?>
        <ol class="kn-qs__how">
          <?php foreach ($howSteps as $hi => $h): ?>
          <li><span class="kn-qs__how-num" aria-hidden="true"><?php echo $hi + 1; ?></span><div><b><?php echo htmlspecialchars($h['title']); ?></b><?php if (trim((string) ($h['text'] ?? '')) !== ''): ?><span><?php echo htmlspecialchars($h['text']); ?></span><?php endif; ?></div></li>
          <?php endforeach; ?>
        </ol>
        <?php endif; ?>

        <?php if ($steps): ?>
      </div>
      <div class="kn-qs__chan">
        <?php endif; ?>
        <?php if ($reassure && !$steps): ?>
        <ul class="kn-contact__reassure">
          <?php foreach ($reassure as $r):
            $txt = is_array($r) ? (isset($r['text']) ? (string) $r['text'] : '') : (string) $r;
            if (trim($txt) === '') continue;
            $ico = is_array($r) && !empty($r['icon']) ? $r['icon'] : 'check';
          ?>
          <li><span class="kn-contact__reassure-ico" aria-hidden="true"><?php echo knIcon($ico, array('size' => 18, 'fallback' => 'check')); ?></span><span><?php echo htmlspecialchars($txt); ?></span></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <?php if ($channels): ?>
        <div class="kn-contact__channels">
          <p class="kn-contact__channels-title"><?php echo htmlspecialchars($chanTitle); ?></p>
          <?php if ($steps && !empty($block['channels_text'])): ?><p class="kn-qs__chan-text"><?php echo htmlspecialchars($block['channels_text']); ?></p><?php endif; ?>
          <div class="kn-contact__chan-list">
            <?php foreach ($channels as $c): ?>
            <a class="kn-contact__chan kn-contact__chan--<?php echo $c['cls']; ?>" href="<?php echo htmlspecialchars($c['href']); ?>"<?php echo $c['ext'] ? ' target="_blank" rel="noopener"' : ''; ?>>
              <?php echo knIcon($c['icon'], array('size' => 20)); ?><span><?php echo htmlspecialchars($c['label']); ?></span>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($socials): ?>
        <div class="kn-contact__socials" aria-label="Nos réseaux sociaux">
          <?php foreach ($socials as $net => $url): if (!isset($socialLabels[$net])) continue; ?>
          <a href="<?php echo htmlspecialchars($url); ?>" target="_blank" rel="noopener" aria-label="<?php echo htmlspecialchars($socialLabels[$net]); ?>" title="<?php echo htmlspecialchars($socialLabels[$net]); ?>"><?php echo knIcon($net, array('size' => 20)); ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="kn-contact__card"<?php echo $steps ? ' id="' . $anchorId . '"' : ''; ?>>
        <div class="kn-contact__success" tabindex="-1" role="status"<?php echo $showOk ? '' : ' hidden'; ?>>
          <span class="kn-contact__success-ico" aria-hidden="true"><?php echo knIcon('check', array('size' => 28)); ?></span>
          <h3><?php echo htmlspecialchars($okTitle); ?></h3>
          <p><?php echo htmlspecialchars($okText); ?></p>
        </div>

        <form class="kn-contact__form<?php echo $variant !== '' ? ' kn-qf' : ''; ?><?php echo $steps ? ' kn-qs' : ''; ?>" method="post" action="/contact/send"<?php echo $askPhotos ? ' enctype="multipart/form-data"' : ''; ?><?php echo $variant !== '' ? ' data-variant="' . $variant . '"' : ''; ?> novalidate data-contact-form<?php echo $showOk ? ' hidden' : ''; ?>>
          <?php if ($steps): ?><div class="kn-qs__head"><?php endif; ?>
          <h3 class="kn-contact__form-title"><?php echo htmlspecialchars($formTitle); ?></h3>
          <?php if ($steps): ?><span class="kn-qs__count" data-qs-count aria-live="polite" hidden>Étape 1 sur 3</span></div><div class="kn-qs__bar" data-qs-bar aria-hidden="true" hidden><i class="is-done"></i><i></i><i></i></div><?php endif; ?>
          <?php if ($formIntro !== '' && !$steps): ?><p class="kn-contact__form-intro"><?php echo htmlspecialchars($formIntro); ?></p><?php endif; ?>

          <input type="hidden" name="_token" value="<?php echo htmlspecialchars($token); ?>">
          <input type="hidden" name="ts" value="<?php echo htmlspecialchars($stamp['ts']); ?>">
          <input type="hidden" name="sig" value="<?php echo htmlspecialchars($stamp['sig']); ?>">
          <input type="hidden" name="page" value="<?php echo htmlspecialchars($pageUrl); ?>">
          <div class="kn-contact__trap" aria-hidden="true"><label>Ne pas remplir<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <?php if ($isQuote): ?><input type="hidden" name="form" value="quote"><input type="hidden" name="qt" value="<?php echo htmlspecialchars($quoteTtl); ?>"><?php endif; ?>
          <?php if ($variant !== ''): ?><input type="hidden" name="form" value="<?php echo $variant; ?>"><?php include __DIR__ . ($steps ? '/_contact_caravan_steps.php' : '/_contact_variant.php'); else: ?>

          <div class="kn-contact__row">
            <div class="kn-contact__field">
              <label for="<?php echo $uid; ?>-name"><?php echo $isQuote ? 'Prénom et nom' : 'Votre nom'; ?></label>
              <input type="text" id="<?php echo $uid; ?>-name" name="name" autocomplete="name" required maxlength="100">
              <p class="kn-contact__error" data-error-for="name"></p>
            </div>
            <div class="kn-contact__field">
              <label for="<?php echo $uid; ?>-email">Votre e-mail</label>
              <input type="email" id="<?php echo $uid; ?>-email" name="email" autocomplete="email" inputmode="email" required maxlength="190">
              <p class="kn-contact__error" data-error-for="email"></p>
            </div>
          </div>

          <div class="kn-contact__row">
            <div class="kn-contact__field">
              <label for="<?php echo $uid; ?>-phone">Téléphone <small>(facultatif)</small></label>
              <input type="tel" id="<?php echo $uid; ?>-phone" name="phone" autocomplete="tel" inputmode="tel" maxlength="30">
              <p class="kn-contact__error" data-error-for="phone"></p>
            </div>
            <div class="kn-contact__field">
              <label for="<?php echo $uid; ?>-subject">Votre demande</label>
              <select id="<?php echo $uid; ?>-subject" name="subject">
                <?php foreach ($subjects as $s): ?><option value="<?php echo htmlspecialchars($s); ?>"><?php echo htmlspecialchars($s); ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="kn-contact__field">
            <label for="<?php echo $uid; ?>-message">Votre message</label>
            <textarea id="<?php echo $uid; ?>-message" name="message" rows="5" required minlength="10" maxlength="3000" placeholder="Décrivez votre besoin : type de véhicule ou de mobilier, lieu, délais…"></textarea>
            <p class="kn-contact__error" data-error-for="message"></p>
          </div>

          <?php if ($isQuote): ?>
          <div class="kn-contact__row">
            <div class="kn-contact__field">
              <label for="<?php echo $uid; ?>-commune">Commune <small>(facultatif)</small></label>
              <input type="text" id="<?php echo $uid; ?>-commune" name="commune" autocomplete="address-level2" maxlength="120" placeholder="Ex : Visé, Liège…">
            </div>
            <?php if ($askPhotos): ?>
            <div class="kn-contact__field">
              <label for="<?php echo $uid; ?>-photos">Photos <small>(facultatif, 5 maximum)</small></label>
              <input type="file" id="<?php echo $uid; ?>-photos" name="photos[]" accept="image/*" multiple data-contact-photos>
              <p class="kn-contact__error" data-error-for="photos"></p>
            </div>
            <?php endif; ?>
          </div>
          <?php endif; ?>
          <?php endif; /* variante */ ?>
          <?php if (!$steps): /* en étapes : consentement et envoi sont dans la 3e étape */ ?>

          <div class="kn-contact__field kn-contact__field--check">
            <label class="kn-contact__consent">
              <input type="checkbox" name="consent" value="1" required>
              <span><?php echo htmlspecialchars($consent); ?><?php if ($privUrl !== ''): ?> <a href="<?php echo htmlspecialchars($privUrl); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($privLabel); ?></a><?php endif; ?></span>
            </label>
            <p class="kn-contact__error" data-error-for="consent"></p>
          </div>

          <p class="kn-contact__status" role="alert" aria-live="polite"<?php echo $showErr ? '' : ' hidden'; ?>><?php echo $showErr ? 'Merci de vérifier les champs puis de réessayer.' : ''; ?></p>
          <button type="submit" class="kn-btn kn-contact__submit"><?php echo knIcon('send', array('size' => 16)); ?><span><?php echo htmlspecialchars($submit); ?></span></button>
          <?php if ($note !== ''): ?><p class="kn-contact__note"><?php echo knIcon('lock', array('size' => 14)); ?><span><?php echo htmlspecialchars($note); ?></span></p><?php endif; ?>
          <?php endif; /* !$steps */ ?>
        </form>
      </div>

    </div>
  </div>
</section>
<script>
(function () {
  var root = document.getElementById('<?php echo $sectionId; ?>');
  if (!root || root.dataset.init) return;
  root.dataset.init = '1';
  var form = root.querySelector('[data-contact-form]');
  var okBox = root.querySelector('.kn-contact__success');
  var status = root.querySelector('.kn-contact__status');
  var btn = root.querySelector('.kn-contact__submit');
  if (!form) return;

  function clearErrors() {
    form.querySelectorAll('[data-error-for]').forEach(function (p) { p.textContent = ''; });
    form.querySelectorAll('[aria-invalid]').forEach(function (i) { i.removeAttribute('aria-invalid'); });
    status.hidden = true; status.textContent = '';
  }
  function setError(name, msg) {
    var p = form.querySelector('[data-error-for="' + name + '"]');
    if (p) p.textContent = msg;
    var f = form.elements[name];
    if (f && f.setAttribute) f.setAttribute('aria-invalid', 'true');
  }
  function showStatus(msg) { status.textContent = msg; status.hidden = false; }
  // scope : une étape du formulaire (seuls ses champs sont vérifiés) ; absent = tout le formulaire
  function clientValidate(scope) {
    var within = function (el) { return !scope || (el && scope.contains(el)); };
    var bad = null, v = function (n, m) { if (!within(form.elements[n])) return; if (!bad) bad = form.elements[n]; setError(n, m); };
    var n = form.elements.name.value.trim(), e = form.elements.email.value.trim();
    var variant = form.getAttribute('data-variant') || '';
    var pick = function (name, msg) { if (!within(form.querySelector('input[name="' + name + '"]'))) return; if (!form.querySelector('input[name="' + name + '"]:checked')) { setError(name, msg); if (!bad) bad = form.querySelector('input[name="' + name + '"]'); } };
    if (variant === 'caravan') {
      pick('cv_type', 'Choisissez le type de véhicule.');
      pick('cv_length', 'Choisissez la longueur approximative.');
      pick('cv_service', 'Choisissez la prestation.');
      if (form.elements.street.value.trim().length < 3) v('street', 'Indiquez la rue et le numéro.');
      if (!/^\d{4}$/.test(form.elements.postal_code.value.trim())) v('postal_code', 'Code postal à 4 chiffres.');
      if (form.elements.city.value.trim().length < 2) v('city', 'Indiquez la commune.');
    } else if (variant === 'polish') {
      if (form.elements.brand.value.trim().length < 2) v('brand', 'Indiquez la marque.');
      if (form.elements.model.value.trim().length < 1) v('model', 'Indiquez le modèle.');
      pick('po_formula', 'Choisissez une formule.');
    }
    if (n.length < 2) v('name', 'Indiquez votre nom.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e)) v('email', 'Indiquez une adresse e-mail valide.');
    if (variant) {
      if (form.elements.phone.value.replace(/[^0-9]/g, '').length < 8) v('phone', 'Indiquez un numéro pour fixer le rendez-vous.');
    } else {
      var m = form.elements.message.value.trim();
      if (m.length < 10) v('message', 'Décrivez votre demande en quelques mots (10 caractères minimum).');
    }
    if (!form.elements.consent.checked) v('consent', 'Merci de cocher la case pour que nous puissions vous répondre.');
    if (bad) { showStepOf(bad); bad.focus(); return false; }
    return true;
  }

  // Formulaire en étapes (camping-car) : sans script, tout reste affiché l'un sous l'autre
  var stepEls = Array.prototype.slice.call(form.querySelectorAll('[data-qs-step]')), stepCur = 0;
  function showStep(i, move) {
    if (!stepEls.length) return;
    stepCur = Math.max(0, Math.min(stepEls.length - 1, i));
    stepEls.forEach(function (s, k) { s.hidden = k !== stepCur; });
    var count = form.querySelector('[data-qs-count]'), bar = form.querySelector('[data-qs-bar]');
    if (count) count.textContent = 'Étape ' + (stepCur + 1) + ' sur ' + stepEls.length;
    if (bar) Array.prototype.forEach.call(bar.children, function (b, k) { b.classList.toggle('is-done', k <= stepCur); });
    if (!move) return;
    var card = form.closest('.kn-contact__card') || form, f = stepEls[stepCur].querySelector('[data-qs-focus]');
    if (f) f.focus({ preventScroll: true });
    var top = card.getBoundingClientRect().top;
    if (top < 0 || top > window.innerHeight * .6) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  function showStepOf(el) {
    var s = el && el.closest ? el.closest('[data-qs-step]') : null;
    if (s && stepEls.indexOf(s) !== stepCur) showStep(stepEls.indexOf(s));
  }
  function nextStep() {
    clearErrors();
    if (clientValidate(stepEls[stepCur])) showStep(stepCur + 1, true);
  }
  if (stepEls.length) {
    form.querySelectorAll('[data-qs-next], [data-qs-prev], [data-qs-hint], [data-qs-count], [data-qs-bar]').forEach(function (e) { e.hidden = false; });
    form.classList.add('is-steps');
    showStep(0);
    form.addEventListener('click', function (ev) {
      if (ev.target.closest('[data-qs-next]')) nextStep();
      else if (ev.target.closest('[data-qs-prev]')) { clearErrors(); showStep(stepCur - 1, true); }
    });

    // Un message d'erreur disparaît dès que le champ est corrigé
    var clearOne = function (ev) {
      var name = ev.target && ev.target.name, p = name ? form.querySelector('[data-error-for="' + name + '"]') : null;
      if (p) p.textContent = '';
      if (ev.target.removeAttribute) ev.target.removeAttribute('aria-invalid');
    };
    form.addEventListener('input', clearOne);
    form.addEventListener('change', clearOne);

    // Choix faits plus haut dans la page (type de véhicule, formule) : repris dans le formulaire
    var pickOf = function (el) { var p = (el.getAttribute('data-kn-pick') || '').split(':'); return { name: p[0], value: p.slice(1).join(':') }; };
    var syncPicks = function () {
      document.querySelectorAll('button[data-kn-pick]').forEach(function (b) {
        var p = pickOf(b), i = form.querySelector('input[name="' + p.name + '"]:checked');
        b.setAttribute('aria-pressed', i && i.value === p.value ? 'true' : 'false');
      });
    };
    document.addEventListener('click', function (ev) {
      var b = ev.target.closest ? ev.target.closest('[data-kn-pick]') : null;
      if (!b || form.hidden) return;
      var p = pickOf(b);
      Array.prototype.forEach.call(form.querySelectorAll('input[name="' + p.name + '"]'), function (i) {
        if (i.value !== p.value) return;
        i.checked = true;
        i.dispatchEvent(new Event('change', { bubbles: true }));
        showStep(0);
      });
    });
    form.addEventListener('change', syncPicks);
    window.addEventListener('pageshow', syncPicks);
    syncPicks();
  }

  // Photos réduites dans le navigateur (1600 px, JPEG) : envoi rapide, même depuis un téléphone
  var photoIn = form.querySelector('[data-contact-photos]');
  function shrink(file) {
    return new Promise(function (ok) {
      if (!/^image\//.test(file.type) || !window.URL || !document.createElement('canvas').toBlob) { ok(file); return; }
      var img = new Image(), url = URL.createObjectURL(file);
      img.onload = function () {
        var k = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas');
        c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(url);
        c.toBlob(function (b) { ok(b ? new File([b], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.82);
      };
      img.onerror = function () { URL.revokeObjectURL(url); ok(file); };
      img.src = url;
    });
  }
  function preparedData() {
    var fd = new FormData(form);
    if (!photoIn || !photoIn.files.length) return Promise.resolve(fd);
    fd.delete('photos[]');
    return Promise.all(Array.prototype.slice.call(photoIn.files, 0, 5).map(shrink)).then(function (files) {
      files.forEach(function (f) { fd.append('photos[]', f, f.name); });
      return fd;
    });
  }
  form.addEventListener('change', function (ev) {
    var t = ev.target;
    if (!t || !t.matches('.kn-qf__choice input')) return;
    form.querySelectorAll('input[name="' + t.name + '"]').forEach(function (i) { i.closest('.kn-qf__choice').classList.toggle('is-selected', i.checked); });
    var p = form.querySelector('[data-error-for="' + t.name + '"]'); if (p) p.textContent = '';
  });
  if (photoIn) photoIn.addEventListener('change', function () {
    setError('photos', photoIn.files.length > 5 ? 'Seules les 5 premières photos seront envoyées.' : '');
    var list = form.querySelector('[data-contact-files]');
    if (list) list.textContent = photoIn.files.length ? photoIn.files.length + ' photo(s) : ' + Array.prototype.slice.call(photoIn.files, 0, 5).map(function (f) { return f.name; }).join(', ') : '';
    photoIn.removeAttribute('aria-invalid');
  });

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    // Touche Entrée au milieu du formulaire : on passe à l'étape suivante
    if (stepEls.length && stepCur < stepEls.length - 1) { nextStep(); return; }
    clearErrors();
    if (!clientValidate()) return;
    btn.disabled = true; btn.classList.add('is-loading');
    preparedData().then(function (fd) { return fetch(form.action, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }); }).then(function (r) {
      return r.json().then(function (j) { return { status: r.status, json: j }; }, function () { return { status: r.status, json: {} }; });
    }).then(function (res) {
      if (res.json && res.json.ok) {
        // GTM : type de demande seulement, aucune donnée personnelle
        try {
          var fType = form.querySelector('input[name="form"]'), fSubj = form.querySelector('[name="subject"]'), fPh = form.querySelector('input[name="photos[]"]');
          window.dataLayer = window.dataLayer || [];
          window.dataLayer.push({ event: 'demande_contact', type_formulaire: fType ? fType.value : 'contact', sujet: fSubj ? fSubj.value : '', avec_photos: !!(fPh && fPh.files && fPh.files.length) });
        } catch (e) {}
        form.hidden = true; okBox.hidden = false; okBox.focus();
        okBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        form.reset();
        return;
      }
      var errs = (res.json && res.json.errors) || {};
      Object.keys(errs).forEach(function (k) { setError(k, errs[k]); });
      var first = Object.keys(errs)[0];
      if (first && form.elements[first]) {
        var fEl = form.elements[first].length && !form.elements[first].tagName ? form.elements[first][0] : form.elements[first];
        showStepOf(fEl);
        if (fEl.focus) fEl.focus();
      }
      showStatus((res.json && res.json.error) || 'Une erreur est survenue. Réessayez ou contactez-nous directement.');
    }).catch(function () {
      showStatus('Connexion impossible pour le moment. Réessayez ou contactez-nous directement.');
    }).then(function () { btn.disabled = false; btn.classList.remove('is-loading'); });
  });
})();
</script>
