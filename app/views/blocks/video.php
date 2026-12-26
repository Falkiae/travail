<?php
$url = isset($block['url']) ? $block['url'] : '';
$embed = '';
$provider = '';
if (preg_match('/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/', $url, $m) || preg_match('/youtu\.be\/([a-zA-Z0-9_-]+)/', $url, $m) || preg_match('/youtube\.com\/shorts\/([a-zA-Z0-9_-]+)/', $url, $m)) {
    $embed = 'https://www.youtube-nocookie.com/embed/' . $m[1];
    $provider = 'YouTube';
} elseif (preg_match('/vimeo\.com\/(\d+)/', $url, $m)) {
    $embed = 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1';
    $provider = 'Vimeo';
}
require_once __DIR__ . '/_block_helpers.php';
?>
<?php if ($embed): ?>
<section class="<?php echo blockClasses($block, 'white'); ?>">
  <div class="container">
    <?php /* Vidéo chargée seulement après accord « Contenus externes » ou clic sur « Lire la vidéo » */ ?>
    <div class="kn-video" data-kn-video="<?php echo htmlspecialchars($embed); ?>" data-kn-video-title="<?php echo htmlspecialchars(!empty($block['caption']) ? $block['caption'] : 'Vidéo ' . $provider); ?>">
      <div class="kn-video__ph">
        <button type="button" class="kn-video__play" data-kn-video-play>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg>
          Lire la vidéo
        </button>
        <p class="kn-video__note">La vidéo est hébergée par <?php echo htmlspecialchars($provider); ?>, qui peut déposer des cookies. <a href="#gerer-cookies">Gérer les cookies</a></p>
      </div>
    </div>
    <?php if (!empty($block['caption'])): ?>
    <p style="color:var(--kn-muted);font-size:.875rem;margin-top:.5rem;text-align:center;"><?php echo htmlspecialchars($block['caption']); ?></p>
    <?php endif; ?>
  </div>
</section>
<?php if (empty($GLOBALS['__kn_video_js'])): $GLOBALS['__kn_video_js'] = true; ?>
<script>
(function () {
  function load(box, autoplay) {
    if (!box || box.dataset.knVideoOn) return;
    box.dataset.knVideoOn = '1';
    var src = box.getAttribute('data-kn-video');
    if (autoplay) src += (src.indexOf('?') < 0 ? '?' : '&') + 'autoplay=1';
    var f = document.createElement('iframe');
    f.src = src; f.title = box.getAttribute('data-kn-video-title') || 'Vidéo';
    f.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture'); f.setAttribute('allowfullscreen', '');
    box.innerHTML = ''; box.appendChild(f);
  }
  function loadAll() { document.querySelectorAll('[data-kn-video]').forEach(function (b) { load(b, false); }); }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest ? ev.target.closest('[data-kn-video-play]') : null;
    if (b) load(b.closest('[data-kn-video]'), true);
  });
  document.addEventListener('kn:consent', function (ev) { if (ev.detail && ev.detail.e) loadAll(); });
  if (window.knConsentCat && window.knConsentCat('e')) loadAll();
})();
</script>
<?php endif; ?>
<?php endif; ?>
