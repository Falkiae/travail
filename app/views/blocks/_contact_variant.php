<?php
/**
 * Formulaires de devis dédiés du bloc Contact : camping-car / caravane et polissage.
 * Inclus par contact.php (variables $variant, $uid, $cvOptions disponibles).
 * Les choix sont de vrais boutons radio / cases à cocher : le formulaire fonctionne sans script.
 */
$knChoice = function ($type, $name, $value, $label, $detail = '', $icon = '') {
    $multi = $type === 'checkbox';
    $out  = '<label class="kn-qf__choice' . ($multi ? ' kn-qf__choice--multi' : '') . '">';
    $out .= '<input type="' . $type . '" name="' . $name . ($multi ? '[]' : '') . '" value="' . htmlspecialchars($value) . '">';
    if ($multi) $out .= '<span class="kn-qf__check" aria-hidden="true">' . knIcon('check', array('size' => 14)) . '</span>';
    elseif ($icon !== '') $out .= '<span class="kn-tc__pill-ico" aria-hidden="true">' . knIcon($icon, array('size' => 20, 'fallback' => 'sparkles')) . '</span>';
    $out .= '<span class="kn-qf__txt"><strong>' . htmlspecialchars($label) . '</strong>' . ($detail !== '' ? '<small>' . htmlspecialchars($detail) . '</small>' : '') . '</span>';
    return $out . '</label>';
};
$knStep = function ($n, $title, $small = '') {
    return '<div class="kn-tc__step kn-qf__step"><span class="kn-tc__num">' . $n . '</span><h3>' . htmlspecialchars($title) . ($small !== '' ? ' <small>' . htmlspecialchars($small) . '</small>' : '') . '</h3></div>';
};
$knField = function ($id, $name, $label, $attrs = '', $small = '') use ($uid) {
    return '<div class="kn-contact__field"><label for="' . $uid . '-' . $id . '">' . $label . ($small !== '' ? ' <small>' . htmlspecialchars($small) . '</small>' : '') . '</label>'
        . '<input type="text" id="' . $uid . '-' . $id . '" name="' . $name . '" ' . $attrs . '><p class="kn-contact__error" data-error-for="' . $name . '"></p></div>';
};
$n = 0;
?>
<?php if ($variant === 'caravan'): ?>
  <?php echo $knStep(++$n, 'Votre véhicule'); ?>
  <div class="kn-qf__grid kn-qf__grid--3" role="radiogroup" aria-label="Type de véhicule">
    <?php echo $knChoice('radio', 'cv_type', 'Caravane', 'Caravane', '', 'truck'), $knChoice('radio', 'cv_type', 'Camping-car', 'Camping-car', '', 'truck'), $knChoice('radio', 'cv_type', 'Van aménagé', 'Van aménagé', '', 'car'); ?>
  </div>
  <p class="kn-contact__error" data-error-for="cv_type"></p>
  <span class="kn-tc__lab kn-qf__lab">Longueur approximative</span>
  <div class="kn-qf__grid kn-qf__grid--4" role="radiogroup" aria-label="Longueur approximative">
    <?php foreach (array('moins de 6 m', '6 à 7 m', '7 à 8 m', 'plus de 8 m') as $l) echo $knChoice('radio', 'cv_length', $l, $l); ?>
  </div>
  <p class="kn-contact__error" data-error-for="cv_length"></p>

  <?php echo $knStep(++$n, 'La prestation'); ?>
  <div class="kn-qf__grid kn-qf__grid--3" role="radiogroup" aria-label="Prestation">
    <?php echo $knChoice('radio', 'cv_service', 'Extérieur', 'Extérieur', 'carrosserie, vitres, jantes'),
               $knChoice('radio', 'cv_service', 'Intérieur', 'Intérieur', 'sols, textiles, cuisine, sanitaires'),
               $knChoice('radio', 'cv_service', 'Complet', 'Complet', 'intérieur et extérieur'); ?>
  </div>
  <p class="kn-contact__error" data-error-for="cv_service"></p>
  <?php if ($cvOptions): ?>
  <span class="kn-tc__lab kn-qf__lab">Options <span class="kn-qf__lab-note">(plusieurs choix possibles)</span></span>
  <div class="kn-qf__grid kn-qf__grid--3">
    <?php foreach ($cvOptions as $o) echo $knChoice('checkbox', 'cv_options', $o['label'], $o['label'], $o['detail']); ?>
  </div>
  <?php endif; ?>

  <?php echo $knStep(++$n, 'Où se trouve le véhicule ?'); ?>
  <div class="kn-qf__addr">
    <?php echo $knField('street', 'street', 'Rue et numéro', 'autocomplete="street-address" maxlength="150" required'); ?>
    <?php echo $knField('postal', 'postal_code', 'Code postal', 'autocomplete="postal-code" inputmode="numeric" maxlength="4" required'); ?>
  </div>
  <?php echo $knField('city', 'city', 'Commune', 'autocomplete="address-level2" maxlength="120" required'); ?>
  <div class="kn-qf__ticks">
    <label class="kn-qf__choice kn-qf__choice--multi kn-qf__choice--tick"><input type="checkbox" name="cv_water" value="1"><span class="kn-qf__check" aria-hidden="true"><?php echo knIcon('check', array('size' => 14)); ?></span><span class="kn-qf__txt"><strong>Accès à l'eau sur place</strong></span></label>
    <label class="kn-qf__choice kn-qf__choice--multi kn-qf__choice--tick"><input type="checkbox" name="cv_power" value="1"><span class="kn-qf__check" aria-hidden="true"><?php echo knIcon('check', array('size' => 14)); ?></span><span class="kn-qf__txt"><strong>Prise électrique à proximité</strong></span></label>
  </div>

<?php else: ?>
  <?php echo $knStep(++$n, 'Votre véhicule'); ?>
  <div class="kn-contact__row">
    <?php echo $knField('brand', 'brand', 'Marque', 'maxlength="60" required placeholder="Ex : Volkswagen"'); ?>
    <?php echo $knField('model', 'model', 'Modèle', 'maxlength="60" required placeholder="Ex : Golf 7"'); ?>
  </div>
  <div class="kn-contact__row">
    <?php echo $knField('year', 'year', 'Année', 'inputmode="numeric" maxlength="4"', '(facultatif)'); ?>
    <?php echo $knField('color', 'color', 'Couleur', 'maxlength="60" placeholder="Ex : gris foncé métallisé"', '(facultatif)'); ?>
  </div>

  <?php echo $knStep(++$n, 'La prestation souhaitée'); ?>
  <div class="kn-qf__grid kn-qf__grid--1" role="radiogroup" aria-label="Formule">
    <?php echo $knChoice('radio', 'po_formula', 'cire', 'Polissage 1 step + cire', 'redonne de l\'éclat et retire les micro-rayures légères', 'sparkles'),
               $knChoice('radio', 'po_formula', 'ceramique', 'Polissage 1 step + céramique', 'même polissage, avec une protection longue durée', 'shield'),
               $knChoice('radio', 'po_formula', 'conseil', 'Je ne sais pas, conseillez-moi', 'nous vous proposons la formule adaptée à vos photos', 'message-circle'); ?>
  </div>
  <p class="kn-contact__error" data-error-for="po_formula"></p>

  <?php echo $knStep(++$n, 'État de la peinture', '(plusieurs choix possibles)'); ?>
  <div class="kn-qf__grid kn-qf__grid--2">
    <?php echo $knChoice('checkbox', 'po_state', 'Micro-rayures', 'Micro-rayures', 'visibles au soleil'),
               $knChoice('checkbox', 'po_state', 'Rayures', 'Rayures', 'accrochent l\'ongle'),
               $knChoice('checkbox', 'po_state', 'Peinture terne', 'Peinture terne', 'a perdu sa brillance'),
               $knChoice('checkbox', 'po_state', 'Traces', 'Traces', 'fientes, résine, insectes'); ?>
  </div>
<?php endif; ?>

  <?php echo $knStep(++$n, 'Photos et précisions', '(facultatif)'); ?>
  <div class="kn-contact__field">
    <label class="kn-qf__drop" for="<?php echo $uid; ?>-photos">
      <span class="kn-qf__drop-ico" aria-hidden="true">+</span>
      <span><strong>Ajouter des photos</strong> <small>(5 maximum)</small><br><span class="kn-qf__drop-help">Une vue d'ensemble et les zones abîmées nous aident à chiffrer juste.</span></span>
    </label>
    <input class="kn-qf__file" type="file" id="<?php echo $uid; ?>-photos" name="photos[]" accept="image/*" multiple data-contact-photos>
    <p class="kn-qf__files" data-contact-files></p>
    <p class="kn-contact__error" data-error-for="photos"></p>
  </div>
  <div class="kn-contact__field">
    <label for="<?php echo $uid; ?>-message">Précisions <small>(facultatif)</small></label>
    <textarea id="<?php echo $uid; ?>-message" name="message" rows="4" maxlength="3000" placeholder="<?php echo $variant === 'caravan' ? 'Ex : beaucoup de traces vertes sur le toit, idéalement avant Pâques…' : 'Ex : rayures autour des poignées, voiture garée dehors…'; ?>"></textarea>
    <p class="kn-contact__error" data-error-for="message"></p>
  </div>
  <?php if ($variant === 'polish'): ?>
  <p class="kn-qf__info"><span aria-hidden="true"><?php echo knIcon('atelier', array('size' => 18, 'fallback' => 'home')); ?></span><span>Le polissage se fait dans <strong>notre atelier</strong>. Vous déposez la voiture et la reprenez le jour convenu ensemble par téléphone.</span></p>
  <?php endif; ?>

  <?php echo $knStep(++$n, 'Vos coordonnées'); ?>
  <div class="kn-contact__row">
    <div class="kn-contact__field">
      <label for="<?php echo $uid; ?>-name">Prénom et nom</label>
      <input type="text" id="<?php echo $uid; ?>-name" name="name" autocomplete="name" required maxlength="100">
      <p class="kn-contact__error" data-error-for="name"></p>
    </div>
    <div class="kn-contact__field">
      <label for="<?php echo $uid; ?>-email">Votre e-mail</label>
      <input type="email" id="<?php echo $uid; ?>-email" name="email" autocomplete="email" inputmode="email" required maxlength="190">
      <p class="kn-contact__error" data-error-for="email"></p>
    </div>
  </div>
  <div class="kn-contact__field">
    <label for="<?php echo $uid; ?>-phone">Téléphone <small>(pour fixer le rendez-vous ensemble)</small></label>
    <input type="tel" id="<?php echo $uid; ?>-phone" name="phone" autocomplete="tel" inputmode="tel" required maxlength="30">
    <p class="kn-contact__error" data-error-for="phone"></p>
  </div>
