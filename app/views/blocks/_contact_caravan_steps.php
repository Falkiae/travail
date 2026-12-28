<?php
/**
 * Formulaire camping-car / caravane en 3 étapes (présentation « steps » du bloc Contact).
 * Inclus par contact.php ($uid, $cvOptions, $consent, $privUrl, $privLabel, $submit, $note, $showErr…).
 * Champs et valeurs identiques à _contact_variant.php : ContactController ne change pas.
 * Sans script, les trois étapes s'affichent l'une sous l'autre et le formulaire s'envoie normalement.
 */
$qsChoice = function ($type, $name, $value, $label, $detail = '', $icon = '', $cls = '') {
    return '<label class="kn-qf__choice kn-qs__choice' . ($cls !== '' ? ' ' . $cls : '') . '">'
        . '<input type="' . $type . '" name="' . $name . '" value="' . htmlspecialchars($value) . '">'
        . ($icon !== '' ? knIcon($icon, array('size' => 30)) : '')
        . '<span class="kn-qf__txt"><strong>' . htmlspecialchars($label) . '</strong>' . ($detail !== '' ? '<small>' . htmlspecialchars($detail) . '</small>' : '') . '</span></label>';
};
$qsNext = function ($label) {
    return '<button type="button" class="kn-qs__btn" data-qs-next hidden>' . knDevisIco(19) . '<span>' . htmlspecialchars($label) . '</span></button>';
};
$qsField = function ($id, $name, $label, $attrs, $small = '', $type = 'text') use ($uid) {
    return '<div class="kn-contact__field"><label for="' . $uid . '-' . $id . '">' . htmlspecialchars($label) . ($small !== '' ? ' <small>' . htmlspecialchars($small) . '</small>' : '') . '</label>'
        . '<input type="' . $type . '" id="' . $uid . '-' . $id . '" name="' . $name . '" ' . $attrs . '><p class="kn-contact__error" data-error-for="' . $name . '"></p></div>';
};
?>
<fieldset class="kn-qs__step" data-qs-step>
  <legend class="sr-only">Votre véhicule</legend>
  <p class="kn-qs__q">Votre véhicule</p>
  <div class="kn-qs__grid kn-qs__grid--type" role="radiogroup" aria-label="Votre véhicule">
    <?php echo $qsChoice('radio', 'cv_type', 'Camping-car', 'Camping-car', '', 'motorhome'), $qsChoice('radio', 'cv_type', 'Caravane', 'Caravane', '', 'caravane-profil'), $qsChoice('radio', 'cv_type', 'Van aménagé', 'Van aménagé', '', 'van'); ?>
  </div>
  <p class="kn-contact__error" data-error-for="cv_type"></p>

  <p class="kn-qs__q">Sa longueur <small>à peu près</small></p>
  <div class="kn-qs__grid kn-qs__grid--len" role="radiogroup" aria-label="Sa longueur, à peu près">
    <?php foreach (array('moins de 6 m' => 'Moins de 6 m', '6 à 7 m' => '6 à 7 m', '7 à 8 m' => '7 à 8 m', 'plus de 8 m' => 'Plus de 8 m') as $qsV => $qsL) echo $qsChoice('radio', 'cv_length', $qsV, $qsL); ?>
  </div>
  <p class="kn-contact__error" data-error-for="cv_length"></p>

  <p class="kn-qs__q">À nettoyer</p>
  <div class="kn-qs__grid kn-qs__grid--svc" role="radiogroup" aria-label="À nettoyer">
    <?php echo $qsChoice('radio', 'cv_service', 'Extérieur', 'Extérieur', 'toit, carrosserie, vitres, jantes'),
               $qsChoice('radio', 'cv_service', 'Intérieur', 'Intérieur', 'banquettes, cuisine, salle d\'eau'),
               $qsChoice('radio', 'cv_service', 'Complet', 'Complet', 'intérieur et extérieur'); ?>
  </div>
  <p class="kn-contact__error" data-error-for="cv_service"></p>

  <?php if ($cvOptions): ?>
  <p class="kn-qs__q">Options <small>plusieurs choix possibles</small></p>
  <div class="kn-qs__grid kn-qs__grid--svc">
    <?php foreach ($cvOptions as $qsO) echo $qsChoice('checkbox', 'cv_options[]', $qsO['label'], $qsO['label'], $qsO['detail']); ?>
  </div>
  <?php endif; ?>

  <?php echo $qsNext('Continuer'); ?>
  <p class="kn-qs__hint" data-qs-hint hidden>Ensuite : l'adresse et vos photos, puis vos coordonnées.</p>
</fieldset>

<fieldset class="kn-qs__step" data-qs-step>
  <legend class="sr-only">Où se trouve le véhicule ?</legend>
  <p class="kn-qs__q" tabindex="-1" data-qs-focus>Où se trouve le véhicule ?</p>
  <?php echo $qsField('street', 'street', 'Rue et numéro', 'autocomplete="street-address" maxlength="150" required'); ?>
  <div class="kn-qs__two">
    <?php echo $qsField('city', 'city', 'Commune', 'autocomplete="address-level2" maxlength="120" required'),
               $qsField('postal', 'postal_code', 'Code postal', 'autocomplete="postal-code" inputmode="numeric" maxlength="4" required'); ?>
  </div>

  <p class="kn-qs__q">Sur place, il y a</p>
  <div class="kn-qs__grid kn-qs__grid--two">
    <?php echo $qsChoice('checkbox', 'cv_water', '1', 'Un robinet'), $qsChoice('checkbox', 'cv_power', '1', 'Une prise électrique'); ?>
  </div>

  <p class="kn-qs__q" id="<?php echo $uid; ?>-photos-lab">Vos photos <small>facultatif, 5 maximum</small></p>
  <div class="kn-contact__field kn-qs__photos">
    <input class="kn-qf__file" type="file" id="<?php echo $uid; ?>-photos" name="photos[]" accept="image/*" multiple data-contact-photos aria-labelledby="<?php echo $uid; ?>-photos-lab">
    <label class="kn-qs__drop" for="<?php echo $uid; ?>-photos"><?php echo knIcon('camera', array('size' => 24)); ?><span>Une vue d'ensemble et les zones abîmées</span></label>
    <p class="kn-qf__files" data-contact-files></p>
    <p class="kn-contact__error" data-error-for="photos"></p>
  </div>

  <?php echo $qsNext('Continuer'); ?>
  <button type="button" class="kn-qs__back" data-qs-prev hidden>Retour à l'étape 1</button>
</fieldset>

<fieldset class="kn-qs__step" data-qs-step>
  <legend class="sr-only">À qui envoyer le devis ?</legend>
  <p class="kn-qs__q" tabindex="-1" data-qs-focus>À qui envoyer le devis ?</p>
  <?php echo $qsField('name', 'name', 'Prénom et nom', 'autocomplete="name" maxlength="100" required'),
             $qsField('email', 'email', 'E-mail', 'autocomplete="email" inputmode="email" maxlength="190" required', '', 'email'),
             $qsField('phone', 'phone', 'Téléphone', 'autocomplete="tel" inputmode="tel" maxlength="30" required', 'pour fixer la date ensemble', 'tel'); ?>
  <div class="kn-contact__field">
    <label for="<?php echo $uid; ?>-message">Une précision ? <small>facultatif</small></label>
    <textarea id="<?php echo $uid; ?>-message" name="message" rows="2" maxlength="3000"></textarea>
    <p class="kn-contact__error" data-error-for="message"></p>
  </div>
  <div class="kn-contact__field kn-contact__field--check">
    <label class="kn-contact__consent">
      <input type="checkbox" name="consent" value="1" required>
      <span><?php echo htmlspecialchars($consent); ?><?php if ($privUrl !== ''): ?> <a href="<?php echo htmlspecialchars($privUrl); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($privLabel); ?></a><?php endif; ?></span>
    </label>
    <p class="kn-contact__error" data-error-for="consent"></p>
  </div>
  <p class="kn-contact__status" role="alert" aria-live="polite"<?php echo $showErr ? '' : ' hidden'; ?>><?php echo $showErr ? 'Merci de vérifier les champs puis de réessayer.' : ''; ?></p>
  <button type="submit" class="kn-qs__btn kn-contact__submit"><?php echo knDevisIco(19); ?><span><?php echo htmlspecialchars($submit); ?></span></button>
  <?php if ($note !== ''): ?><p class="kn-qs__hint"><?php echo htmlspecialchars($note); ?></p><?php endif; ?>
  <button type="button" class="kn-qs__back" data-qs-prev hidden>Retour à l'étape 2</button>
</fieldset>
