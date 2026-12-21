<?php
/**
 * Modèle « Réservation (plein écran) » : la page n'affiche que le formulaire de la
 * plateforme de réservation (widget.js), sans menu, pied de page ni bouton collant
 * (voir le layout public, qui masque ces éléments pour ce modèle).
 *
 * Le formulaire est chargé depuis la plateforme (adresse reprise de Réglages ›
 * Plateforme de réservation) : une mise à jour de la plateforme s'applique ici d'office.
 * Les blocs éventuels de la page ne sont pas affichés (le formulaire couvre l'écran).
 * La croix « Quitter » du formulaire ramène à la page du site d'où vient le client.
 */
$__bkOrigin = 'https://booking.keepnew.be';
try { $__bkOrigin = \App\Core\BookingApi::publicOrigin(\App\Core\Database::getInstance()); } catch (\Throwable $e) {}
$__bkTitle = isset($title) && $title ? $title : 'Prendre rendez-vous en ligne';
$__bkPhone = isset($footer_phone) && trim((string) $footer_phone) !== '' ? trim((string) $footer_phone) : '+32 (0)4 55 13 84 19';
$__bkTel   = preg_replace('/[^+0-9]/', '', $__bkPhone);
$__bkMail  = function_exists('knSettings') ? trim((string) (knSettings()['business_email'] ?? '')) : '';
if ($__bkMail === '') $__bkMail = 'info@keepnew.be';
?>
<main class="kn-booking-page">
  <h1 class="kn-sr-only"><?php echo htmlspecialchars($__bkTitle); ?></h1>

  <div id="keepnew-booking" data-api="<?php echo htmlspecialchars($__bkOrigin); ?>">
    <div class="kn-booking-page__loading" aria-live="polite">
      <span class="kn-booking-page__spinner" aria-hidden="true"></span>
      Chargement du formulaire de réservation…
    </div>
  </div>

  <div class="kn-booking-page__fallback" id="kn-booking-fallback" hidden>
    <p class="kn-booking-page__fb-title">Le formulaire de réservation ne s'affiche pas&nbsp;?</p>
    <p>Rechargez la page dans quelques instants, ou contactez-nous&nbsp;: nous fixons le rendez-vous avec vous.</p>
    <p class="kn-booking-page__fb-actions">
      <a class="kn-btn" href="tel:<?php echo htmlspecialchars($__bkTel); ?>">Appeler le <?php echo htmlspecialchars($__bkPhone); ?></a>
      <a class="kn-booking-page__fb-link" href="mailto:<?php echo htmlspecialchars($__bkMail); ?>"><?php echo htmlspecialchars($__bkMail); ?></a>
    </p>
    <p><a class="kn-booking-page__fb-link" href="/">Revenir à l'accueil</a></p>
  </div>

  <noscript>
    <div class="kn-booking-page__fallback">
      <p class="kn-booking-page__fb-title">La réservation en ligne a besoin de JavaScript.</p>
      <p>Activez JavaScript, ou appelez-nous au <a href="tel:<?php echo htmlspecialchars($__bkTel); ?>"><?php echo htmlspecialchars($__bkPhone); ?></a>.</p>
      <p><a href="/">Revenir à l'accueil</a></p>
    </div>
  </noscript>
</main>
<script>
(function () {
  function fail() {
    var m = document.getElementById('keepnew-booking');
    var fb = document.getElementById('kn-booking-fallback');
    if (m) m.hidden = true;
    if (fb) fb.hidden = false;
  }
  var s = document.createElement('script');
  s.src = <?php echo json_encode($__bkOrigin . '/widget.js', JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?>;
  s.async = true;
  s.onerror = fail;
  // Plateforme injoignable ou trop lente : on propose le téléphone plutôt qu'un écran vide.
  setTimeout(function () {
    var m = document.getElementById('keepnew-booking');
    if (m && !m.shadowRoot && m.querySelector('.kn-booking-page__loading')) fail();
  }, 15000);
  document.body.appendChild(s);
})();
</script>
