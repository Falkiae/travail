<?php
require_once APP_PATH . '/views/blocks/_block_helpers.php';
$__book = isset($booking_url) ? $booking_url : '#';
// Raccourcis : les services du menu principal (panneau « Nos services ») s'ils existent
$__svc = array();
foreach (isset($nav_items) && is_array($nav_items) ? $nav_items : array() as $__it) {
    foreach (isset($__it['children']) && is_array($__it['children']) ? $__it['children'] : array() as $__c) {
        if (!empty($__c['icon']) || !empty($__c['desc'])) $__svc[] = $__c;
    }
}
?>
<section class="kn-section kn-bg--cream kn-404">
  <div class="container">
    <div class="kn-404__head">
      <span class="kn-eyebrow">ERREUR 404</span>
      <h1 class="kn-section__title">Cette page n'existe pas ou plus</h1>
      <p class="kn-404__intro">Le lien est peut-être ancien ou mal recopié. Voici de quoi retrouver votre chemin.</p>
      <div class="kn-404__actions">
        <a class="kn-btn kn-rdv" href="<?php echo htmlspecialchars($__book); ?>"><?php echo knRdvIco(16); ?>Prendre RDV</a>
        <a class="kn-btn-outline" href="/">Retour à l'accueil</a>
        <a class="kn-btn-outline" href="/tarifs">Voir nos tarifs</a>
      </div>
    </div>
    <?php if ($__svc): ?>
    <div class="kn-404__grid">
      <?php foreach ($__svc as $__c): ?>
      <a class="kn-404__card" href="<?php echo htmlspecialchars(isset($__c['url']) ? $__c['url'] : '#'); ?>">
        <span class="kn-404__ico"><?php echo knIcon(!empty($__c['icon']) ? $__c['icon'] : 'sparkles', array('size' => 26, 'fallback' => 'sparkle')); ?></span>
        <span><b><?php echo htmlspecialchars($__c['label']); ?></b><?php if (!empty($__c['desc'])): ?><small><?php echo htmlspecialchars($__c['desc']); ?></small><?php endif; ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
