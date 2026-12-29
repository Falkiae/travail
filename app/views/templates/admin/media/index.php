<?php
/** Médias : onglets, recherche, grille et panneau de détail (maquette Medias). */
$f      = $filters ?? ['type' => '', 'sans' => '', 'q' => ''];
$counts = $counts ?? ['tout' => 0, 'image' => 0, 'video' => 0, 'document' => 0, 'sans_alt' => 0];
$h      = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
$tabUrl = function (array $set) use ($f) {
    $q = array_filter(array_merge(['type' => '', 'sans' => '', 'q' => $f['q']], $set), fn($v) => $v !== '');
    return '/admin/media' . ($q ? '?' . http_build_query($q) : '');
};
$active = $f['sans'] === 'alt' ? 'alt' : ($f['type'] ?: 'tout');
$tabs = [
    'tout'     => ['Tout', $counts['tout'], ['type' => '']],
    'image'    => ['Images', $counts['image'], ['type' => 'image']],
    'video'    => ['Vidéos', $counts['video'], ['type' => 'video']],
    'document' => ['Documents', $counts['document'], ['type' => 'document']],
    'alt'      => ['Sans texte alternatif', $counts['sans_alt'], ['sans' => 'alt']],
];
/** Données d'une tuile, lues par le panneau de détail. */
$tile = function (array $m): array {
    $mime  = (string)($m['mime_type'] ?? '');
    $sizes = !empty($m['sizes']) ? (json_decode($m['sizes'], true) ?: []) : [];
    $isImg = strncmp($mime, 'image/', 6) === 0;
    $isSvg = $mime === 'image/svg+xml';
    $kind  = $isImg ? 'image' : (strncmp($mime, 'video/', 6) === 0 ? 'video' : 'document');
    return [
        'id'      => (int)$m['id'],
        'kind'    => $kind,
        'svg'     => $isSvg,
        'name'    => (string)$m['original_name'],
        'ext'     => strtoupper(pathinfo((string)$m['original_name'], PATHINFO_EXTENSION) ?: pathinfo((string)$m['filename'], PATHINFO_EXTENSION)),
        'path'    => (string)$m['path'],
        'thumb'   => $isSvg ? $m['path'] : ($sizes['thumb_webp'] ?? $sizes['thumb'] ?? $m['path']),
        'preview' => $isSvg ? $m['path'] : ($sizes['medium_webp'] ?? $sizes['medium'] ?? ($m['webp_path'] ?: $m['path'])),
        'alt'     => (string)($m['alt'] ?? ''),
        'w'       => (int)($m['width'] ?? 0),
        'h'       => (int)($m['height'] ?? 0),
        'size'    => (int)($m['size'] ?? 0),
        'date'    => !empty($m['created_at']) ? date('d/m/Y', strtotime($m['created_at'])) : '',
    ];
};
?>
<div class="page-header">
  <div>
    <h1>Médias</h1>
    <p class="page-sub">Photos, vidéos et documents utilisés sur le site.</p>
  </div>
  <div class="page-header__actions">
    <label for="upload-file" class="btn">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
      Ajouter un fichier
    </label>
  </div>
</div>

<div class="kn-filters">
  <nav class="kn-tabs" aria-label="Type de fichier">
    <?php foreach ($tabs as $key => [$label, $n, $set]): ?>
      <a href="<?= $h($tabUrl($set)) ?>" class="<?= $active === $key ? 'on' : '' ?><?= $key === 'alt' && $n > 0 ? ' kn-tab--warn' : '' ?>"><?= $h($label) ?> <small><?= (int)$n ?></small></a>
    <?php endforeach; ?>
  </nav>
  <form class="kn-search" method="GET" action="/admin/media" role="search">
    <?php if ($f['type']): ?><input type="hidden" name="type" value="<?= $h($f['type']) ?>"><?php endif; ?>
    <?php if ($f['sans']): ?><input type="hidden" name="sans" value="alt"><?php endif; ?>
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <label class="sr-only" for="media-q">Rechercher un fichier</label>
    <input type="search" id="media-q" name="q" value="<?= $h($f['q']) ?>" placeholder="Nom ou description…">
  </form>
</div>

<?php $toShrink = (int) ($to_shrink ?? 0); if ($toShrink): ?>
<div class="card" id="md-alleger" style="margin-bottom:1.25rem">
  <div class="card-title">Alléger les photos</div>
  <p class="text-muted" style="margin-top:0"><?= $toShrink > 1 ? $toShrink . " photos n'ont" : "1 photo n'a" ?> pas encore de versions réduites : les téléphones <?= $toShrink > 1 ? 'les chargent' : 'la chargent' ?> en grand.</p>
  <form method="POST" action="/admin/media/reprocess">
    <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
    <button type="submit" class="btn btn-secondary btn-sm">Alléger <?= $toShrink > 1 ? 'les ' . $toShrink . ' photos' : 'la photo' ?></button>
  </form>
</div>
<?php endif; ?>

<form id="upload-form" method="POST" action="/admin/media/upload" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
  <div id="upload-zone" class="drop-zone md-drop">
    <label for="upload-file">
      <strong>Glissez un fichier ici</strong> ou <u>cliquez pour choisir</u><br>
      <small>Les photos sont réduites et converties automatiquement pour un site rapide. Photos iPhone acceptées.<br>Images et PDF : 5 Mo max · Vidéos MP4/WebM : 100 Mo max</small>
    </label>
    <input type="file" id="upload-file" name="file" accept="image/*,.heic,.heif,image/heic,image/heif,.svg,application/pdf,video/mp4,video/webm,video/ogg" style="display:none">
  </div>
</form>

<input type="hidden" id="csrf-token-value" value="<?= $h($csrf_token) ?>">

<?php if ($f['sans'] === 'alt' && $total > 0): ?>
  <div class="kn-notice kn-notice--warn">Ces images n'ont pas de description. Ajoutez-en une courte (ex. « Canapé d'angle gris après nettoyage ») : c'est utile pour Google et pour les personnes malvoyantes.</div>
<?php endif; ?>

<div class="md-layout">
  <div class="md-main">
    <?php if (empty($media)): ?>
      <div class="card md-empty">
        <?php if ($f['q'] !== ''): ?>
          <p>Aucun fichier ne correspond à « <?= $h($f['q']) ?> ».</p>
          <a class="btn btn-secondary btn-sm" href="<?= $h($tabUrl(['q' => ''])) ?>">Effacer la recherche</a>
        <?php elseif ($active === 'alt'): ?>
          <p>Toutes les images ont une description. Bravo !</p>
        <?php else: ?>
          <p>Aucun fichier pour l'instant. Glissez une photo dans la zone ci-dessus.</p>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="md-grid" id="md-grid">
        <?php foreach ($media as $m): $t = $tile($m); ?>
          <button type="button" class="md-tile" data-media='<?= $h(json_encode($t, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' aria-label="<?= $h($t['name']) ?>">
            <?php if ($t['kind'] === 'image'): ?>
              <img src="<?= $h($t['thumb']) ?>" alt="" loading="lazy"<?= $t['svg'] ? ' class="is-svg"' : '' ?>>
              <?php if ($t['alt'] === ''): ?><span class="md-tag">Sans texte alt.</span><?php endif; ?>
            <?php elseif ($t['kind'] === 'video'): ?>
              <span class="md-file md-file--video"><svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg><small><?= $h($t['ext']) ?></small></span>
            <?php else: ?>
              <span class="md-file"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/></svg><small><?= $h($t['ext']) ?></small></span>
            <?php endif; ?>
            <span class="md-name"><?= $h($t['name']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($has_more)): ?>
        <div class="md-more">
          <button type="button" id="load-more-btn" class="btn btn-secondary" data-offset="60" data-total="<?= (int)$total ?>">
            Afficher plus <span>(<?= max(0, (int)$total - 60) ?> restants)</span>
          </button>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <aside class="card md-panel" id="md-panel" aria-live="polite">
    <div class="md-panel__empty" id="md-panel-empty">
      <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/></svg>
      <p>Choisissez un fichier pour voir ses détails, modifier sa description ou copier son lien.</p>
    </div>
    <div class="md-panel__body" id="md-panel-body" hidden>
      <button type="button" class="btn-icon md-panel__close" id="md-close" aria-label="Fermer">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
      </button>
      <div class="md-preview" id="md-preview"></div>
      <div class="form-group">
        <label for="md-name">Nom du fichier</label>
        <input type="text" id="md-name">
      </div>
      <p class="md-meta" id="md-meta"></p>
      <div class="form-group" id="md-alt-group">
        <label for="md-alt">Texte alternatif</label>
        <input type="text" id="md-alt" maxlength="250" placeholder="Ex. Canapé d'angle gris après nettoyage">
        <small class="form-help">Décrit l'image pour Google et les personnes malvoyantes.</small>
      </div>
      <button type="button" class="btn btn-sm" id="md-save">Enregistrer</button>
      <span class="md-saved" id="md-saved" role="status"></span>

      <h3 class="card-title md-h3">Utilisé sur</h3>
      <ul class="md-usage" id="md-usage"><li class="text-muted">…</li></ul>

      <div class="md-actions">
        <button type="button" class="btn btn-secondary btn-sm" id="md-copy">Copier le lien</button>
        <a class="btn btn-secondary btn-sm" id="md-open" href="#" target="_blank" rel="noopener">Ouvrir</a>
        <form method="POST" action="/admin/media/delete" id="md-delete">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
          <input type="hidden" name="id" id="md-delete-id" value="">
          <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
        </form>
      </div>
      <p class="md-warn" id="md-warn" hidden>Ce fichier est utilisé : s'il est supprimé, il disparaîtra de ces pages.</p>
    </div>
  </aside>
</div>
<div class="md-scrim" id="md-scrim" hidden></div>


<script>
(function () {
  var csrf = document.getElementById('csrf-token-value').value;
  var grid = document.getElementById('md-grid');
  var panel = document.getElementById('md-panel');
  var body = document.getElementById('md-panel-body');
  var empty = document.getElementById('md-panel-empty');
  var scrim = document.getElementById('md-scrim');
  var cur = null, curTile = null;
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function size(b) { return b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' Mo' : Math.max(1, Math.round(b / 1024)) + ' Ko'; }

  function open(tile) {
    var m = JSON.parse(tile.dataset.media);
    cur = m; curTile = tile;
    document.querySelectorAll('.md-tile.is-on').forEach(function (t) { t.classList.remove('is-on'); });
    tile.classList.add('is-on');
    empty.hidden = true; body.hidden = false;
    var abs = location.origin + m.path;
    $('md-preview').innerHTML = m.kind === 'image'
      ? '<img src="' + esc(m.preview) + '" alt="">'
      : m.kind === 'video'
        ? '<video src="' + esc(m.path) + '" controls preload="metadata" muted playsinline></video>'
        : '<span class="md-file md-file--big">' + esc(m.ext || 'FICHIER') + '</span>';
    $('md-name').value = m.name;
    var bits = [];
    if (m.w && m.h) bits.push(m.w + ' × ' + m.h);
    if (m.size) bits.push(size(m.size));
    if (m.date) bits.push('ajouté le ' + m.date);
    $('md-meta').textContent = bits.join(' · ');
    $('md-alt-group').hidden = m.kind !== 'image';
    $('md-alt').value = m.alt;
    $('md-saved').textContent = '';
    $('md-open').href = m.path;
    $('md-copy').dataset.url = abs;
    $('md-delete-id').value = m.id;
    $('md-warn').hidden = true;
    $('md-usage').innerHTML = '<li class="text-muted">Recherche…</li>';
    panel.classList.add('is-open'); scrim.hidden = false;
    fetch('/admin/media/usage?id=' + m.id, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (!cur || cur.id !== m.id) return;
      var items = d.items || [];
      $('md-usage').innerHTML = items.length ? items.map(function (u) {
        return '<li><span class="pill pill--draft">' + esc(u.kind) + '</span> <a href="' + esc(u.edit) + '">' + esc(u.title) + '</a></li>';
      }).join('') : '<li class="text-muted">Utilisé nulle part pour l\u2019instant.</li>';
      $('md-warn').hidden = !items.length;
    }).catch(function () { $('md-usage').innerHTML = '<li class="text-muted">Impossible de vérifier.</li>'; });
  }
  function close() {
    panel.classList.remove('is-open'); scrim.hidden = true;
    if (window.matchMedia('(max-width: 960px)').matches) {
      document.querySelectorAll('.md-tile.is-on').forEach(function (t) { t.classList.remove('is-on'); });
    }
  }
  if (grid) grid.addEventListener('click', function (e) { var t = e.target.closest('.md-tile'); if (t) open(t); });
  $('md-close').addEventListener('click', close);
  scrim.addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

  $('md-save').addEventListener('click', function () {
    if (!cur) return;
    var btn = this, name = $('md-name').value.trim(), alt = $('md-alt').value.trim();
    btn.disabled = true;
    fetch('/admin/media/meta', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'id=' + cur.id + '&name=' + encodeURIComponent(name) + '&alt=' + encodeURIComponent(alt) + '&csrf_token=' + encodeURIComponent(csrf)
    }).then(function (r) { return r.json(); }).then(function (d) {
      btn.disabled = false;
      if (!d.ok) { $('md-saved').textContent = 'Erreur, réessayez.'; return; }
      $('md-saved').textContent = 'Enregistré ✓';
      if (name) cur.name = name;
      cur.alt = alt;
      curTile.dataset.media = JSON.stringify(cur);
      curTile.querySelector('.md-name').textContent = cur.name;
      var tag = curTile.querySelector('.md-tag');
      if (alt && tag) tag.remove();
      if (!alt && !tag && cur.kind === 'image') curTile.insertAdjacentHTML('beforeend', '<span class="md-tag">Sans texte alt.</span>');
    }).catch(function () { btn.disabled = false; $('md-saved').textContent = 'Erreur, réessayez.'; });
  });
  $('md-alt').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('md-save').click(); } });

  $('md-copy').addEventListener('click', function () {
    var btn = this, url = btn.dataset.url;
    var done = function () { btn.textContent = 'Lien copié ✓'; setTimeout(function () { btn.textContent = 'Copier le lien'; }, 1800); };
    if (navigator.clipboard) navigator.clipboard.writeText(url).then(done, function () { prompt('Copiez ce lien :', url); });
    else prompt('Copiez ce lien :', url);
  });
  $('md-delete').addEventListener('submit', function (e) {
    var used = !$('md-warn').hidden;
    if (!confirm(used ? 'Ce fichier est utilisé sur le site. Le supprimer quand même ?' : 'Supprimer définitivement ce fichier ?')) e.preventDefault();
  });

  var more = $('load-more-btn');
  if (more) more.addEventListener('click', function () {
    var offset = parseInt(more.dataset.offset, 10), total = parseInt(more.dataset.total, 10);
    var qs = new URLSearchParams(location.search); qs.set('offset', offset);
    more.disabled = true; more.textContent = 'Chargement…';
    fetch('/admin/media/json?' + qs.toString(), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      d.items.forEach(function (m) {
        var sizes = {}; try { sizes = m.sizes ? JSON.parse(m.sizes) : {}; } catch (e) {}
        var mime = m.mime_type || '', img = mime.indexOf('image/') === 0, svg = mime === 'image/svg+xml';
        var kind = img ? 'image' : (mime.indexOf('video/') === 0 ? 'video' : 'document');
        var ext = ((m.original_name || m.filename || '').split('.').pop() || '').toUpperCase();
        var t = { id: +m.id, kind: kind, svg: svg, name: m.original_name || '', ext: ext, path: m.path,
          thumb: svg ? m.path : (sizes.thumb_webp || sizes.thumb || m.path),
          preview: svg ? m.path : (sizes.medium_webp || sizes.medium || m.webp_path || m.path),
          alt: m.alt || '', w: +m.width || 0, h: +m.height || 0, size: +m.size || 0,
          date: m.created_at ? m.created_at.slice(8, 10) + '/' + m.created_at.slice(5, 7) + '/' + m.created_at.slice(0, 4) : '' };
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'md-tile'; b.dataset.media = JSON.stringify(t); b.setAttribute('aria-label', t.name);
        b.innerHTML = (kind === 'image'
          ? '<img src="' + esc(t.thumb) + '" alt="" loading="lazy"' + (svg ? ' class="is-svg"' : '') + '>' + (t.alt ? '' : '<span class="md-tag">Sans texte alt.</span>')
          : '<span class="md-file' + (kind === 'video' ? ' md-file--video' : '') + '"><small>' + esc(ext) + '</small></span>')
          + '<span class="md-name">' + esc(t.name) + '</span>';
        grid.appendChild(b);
      });
      var next = offset + d.items.length;
      if (next >= total || !d.items.length) { more.parentNode.remove(); return; }
      more.dataset.offset = next; more.disabled = false;
      more.innerHTML = 'Afficher plus <span>(' + (total - next) + ' restants)</span>';
    }).catch(function () { more.disabled = false; more.textContent = 'Erreur, réessayer'; });
  });
})();
</script>
