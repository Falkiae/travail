<?php
/** Menus (maquette Menus) : onglets par menu, liste glissable, panneau « Lien », aperçu. */
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
$locLabel = ['header' => 'Menu principal', 'footer' => 'Pied de page', 'footer_legal' => 'Liens légaux'];
$nbFooter = count(array_filter($menus, fn($m) => $m['location'] === 'footer'));
$pagesJs = array_map(fn($p) => ['id' => (int)$p['id'], 'title' => $p['title'], 'url' => $p['slug'] === 'home' ? '/' : '/' . $p['slug'], 'draft' => $p['status'] !== 'published'], $pages);
$postsJs = array_map(fn($p) => ['id' => (int)$p['id'], 'title' => $p['title'], 'url' => '/blog/' . $p['slug'], 'draft' => $p['status'] !== 'published'], $posts);
?>
<div class="page-header">
  <div>
    <h1>Menus</h1>
    <p class="page-sub">Glissez les liens pour les réordonner, ou vers la droite pour en faire un sous-menu.</p>
  </div>
  <div class="page-header__actions">
    <span class="mn-dirty" id="mn-dirty" hidden></span>
    <button type="submit" form="menu-form" class="btn" id="mn-save">Enregistrer le menu</button>
  </div>
</div>

<div class="kn-filters">
  <nav class="kn-tabs" aria-label="Menus">
    <?php foreach ($menus as $m): ?>
      <?php $lab = $m['location'] === 'footer' && $nbFooter > 1 ? 'Pied de page · ' . $m['name'] : ($locLabel[$m['location']] ?? $m['name']); ?>
      <a href="/admin/menus/<?= (int)$m['id'] ?>/edit" class="<?= (int)$m['id'] === (int)$menu['id'] ? 'on' : '' ?>"><?= $h($lab) ?></a>
    <?php endforeach; ?>
    <a href="/admin/menus/new" title="Créer un menu">+ Nouveau</a>
  </nav>
</div>

<form method="post" action="/admin/menus/<?= (int)$menu['id'] ?>/edit" id="menu-form">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
  <textarea name="items_json" id="items_json" hidden></textarea>

  <div class="mn-preview mn-preview--<?= $h($menu['location']) ?>" id="mn-preview" aria-label="Aperçu"></div>

  <div class="mn-layout">
    <div class="card mn-list-card">
      <div class="mn-list" id="mn-list" role="list"></div>
      <button type="button" class="btn btn-secondary btn-sm mn-add" id="mn-add">+ Ajouter un lien</button>
      <details class="kn-more mn-settings">
        <summary>Réglages de ce menu</summary>
        <div class="form-row">
          <div class="form-group">
            <label for="menu_name">Nom<?= $menu['location'] === 'footer' ? ' (titre de la colonne)' : '' ?></label>
            <input type="text" id="menu_name" name="name" value="<?= $h($menu['name']) ?>" required>
          </div>
          <div class="form-group">
            <label for="menu_location">Emplacement</label>
            <select id="menu_location" name="location">
              <option value="header" <?= $menu['location'] === 'header' ? 'selected' : '' ?>>Menu principal (en haut du site)</option>
              <option value="footer" <?= $menu['location'] === 'footer' ? 'selected' : '' ?>>Colonne du pied de page</option>
              <option value="footer_legal" <?= $menu['location'] === 'footer_legal' ? 'selected' : '' ?>>Liens légaux (tout en bas)</option>
            </select>
          </div>
        </div>
        <button type="submit" form="mn-delete" class="btn btn-danger btn-sm">Supprimer ce menu</button>
      </details>
    </div>

    <aside class="card mn-panel" id="mn-panel">
      <p class="mn-panel__empty" id="mn-empty">Cliquez sur un lien pour le modifier.</p>
      <div id="mn-edit" hidden>
        <h2 class="mn-panel__title" id="mn-title"></h2>
        <div class="form-group">
          <label for="mn-label">Texte affiché</label>
          <input type="text" id="mn-label" maxlength="80">
        </div>
        <div class="form-group">
          <label for="mn-kind">Vers</label>
          <select id="mn-kind">
            <option value="page">Une page du site</option>
            <option value="post">Un article</option>
            <option value="booking">La plateforme de réservation</option>
            <option value="url">Une adresse externe</option>
          </select>
        </div>
        <div class="form-group" id="mn-page-g">
          <label for="mn-page" class="sr-only">Page</label>
          <select id="mn-page"></select>
          <small class="form-help">Si la page change d'adresse, le lien suit tout seul.</small>
        </div>
        <div class="form-group" id="mn-post-g">
          <label for="mn-post" class="sr-only">Article</label>
          <select id="mn-post"></select>
        </div>
        <div class="form-group" id="mn-url-g">
          <label for="mn-url" class="sr-only">Adresse</label>
          <input type="text" id="mn-url" placeholder="https://… ou /contact#formulaire">
        </div>
        <p class="form-help" id="mn-booking-help"><?= $booking !== '' ? 'Adresse actuelle : ' . $h($booking) . ' (modifiable dans Réglages).' : 'Adresse à renseigner dans Réglages.' ?></p>

        <div class="form-group" id="mn-style-g">
          <span class="mn-lab">Style</span>
          <div class="mn-seg" role="radiogroup" aria-label="Style">
            <label><input type="radio" name="mn-style" value="0"> Lien</label>
            <label><input type="radio" name="mn-style" value="1"> Bouton</label>
          </div>
        </div>
        <label class="mn-check"><input type="checkbox" id="mn-blank"> Ouvrir dans un nouvel onglet</label>

        <details class="kn-more mn-adv" id="mn-adv-child">
          <summary>Affichage dans le sous-menu</summary>
          <div class="form-group"><label for="mn-icon">Icône</label><input type="text" id="mn-icon" list="kn-icon-list" placeholder="ex. sofa, car, bed"></div>
          <div class="form-group"><label for="mn-desc">Description courte</label><input type="text" id="mn-desc" maxlength="90"></div>
          <div class="form-row">
            <div class="form-group"><label for="mn-badge">Badge</label><input type="text" id="mn-badge" maxlength="20" placeholder="ex. Nouveau"></div>
            <div class="form-group"><label for="mn-col">Colonne</label><select id="mn-col"><option value="">Auto</option><option>1</option><option>2</option><option>3</option><option>4</option></select></div>
          </div>
          <small class="form-help">Avec une icône ou une description, le sous-menu s'affiche en grandes tuiles.</small>
        </details>
        <details class="kn-more mn-adv" id="mn-adv-parent">
          <summary>Lien en bas du sous-menu</summary>
          <div class="form-group"><label for="mn-pl-label">Texte</label><input type="text" id="mn-pl-label" placeholder="ex. Voir tous nos tarifs"></div>
          <div class="form-group"><label for="mn-pl-url">Adresse</label><input type="text" id="mn-pl-url" placeholder="/tarifs"></div>
        </details>

        <div class="mn-move">
          <span class="mn-lab">Position</span>
          <div class="mn-move__btns">
            <button type="button" class="btn btn-secondary btn-sm" data-move="up" aria-label="Monter">↑</button>
            <button type="button" class="btn btn-secondary btn-sm" data-move="down" aria-label="Descendre">↓</button>
            <button type="button" class="btn btn-secondary btn-sm" data-move="in" id="mn-in">→ Sous-menu</button>
            <button type="button" class="btn btn-secondary btn-sm" data-move="out" id="mn-out">← 1er niveau</button>
          </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm" id="mn-remove">Retirer ce lien</button>
      </div>
    </aside>
  </div>
</form>
<form method="post" action="/admin/menus/<?= (int)$menu['id'] ?>/delete" id="mn-delete" onsubmit="return confirm('Supprimer ce menu ? Ses liens disparaîtront du site.');">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
</form>

<script>
(function () {
  var LOC = <?= json_encode($menu['location']) ?>;
  var NAME = <?= json_encode($menu['name'], JSON_UNESCAPED_UNICODE) ?>;
  var PAGES = <?= json_encode($pagesJs, JSON_UNESCAPED_UNICODE) ?>;
  var POSTS = <?= json_encode($postsJs, JSON_UNESCAPED_UNICODE) ?>;
  var SRC = <?= json_encode($items, JSON_UNESCAPED_UNICODE) ?> || [];
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function byUrl(list, url) { for (var i = 0; i < list.length; i++) if (list[i].url === url) return list[i]; return null; }
  function byId(list, id) { for (var i = 0; i < list.length; i++) if (list[i].id === +id) return list[i]; return null; }

  /* Lignes à plat : { it: lien sans enfants, d: 0 ou 1 } */
  function normalize(it) {
    var o = {}; for (var k in it) if (k !== 'children') o[k] = it[k];
    if (!o.kind) {
      var p = byUrl(PAGES, o.url || ''), a = byUrl(POSTS, o.url || '');
      if (p) { o.kind = 'page'; o.page_id = p.id; }
      else if (a) { o.kind = 'post'; o.post_id = a.id; }
      else if (!o.url && o.cta) o.kind = 'booking';
      else o.kind = 'url';
    }
    return o;
  }
  var ROWS = [];
  SRC.forEach(function (it) {
    ROWS.push({ it: normalize(it), d: 0 });
    (it.children || []).forEach(function (c) { ROWS.push({ it: normalize(c), d: 1 }); });
  });
  var sel = -1, dirty = 0;

  function touch() {
    dirty++;
    $('mn-dirty').hidden = false;
    $('mn-dirty').textContent = dirty === 1 ? '1 modification non enregistrée' : dirty + ' modifications non enregistrées';
  }
  function hasKids(i) { return ROWS[i] && ROWS[i].d === 0 && ROWS[i + 1] && ROWS[i + 1].d === 1; }
  function blockEnd(i) { var j = i + 1; if (ROWS[i].d === 0) while (j < ROWS.length && ROWS[j].d === 1) j++; return j; }
  function target(it) {
    if (it.kind === 'page') { var p = byId(PAGES, it.page_id); return p ? 'Page · ' + p.title + (p.draft ? ' (brouillon)' : '') : 'Page introuvable'; }
    if (it.kind === 'post') { var a = byId(POSTS, it.post_id); return a ? 'Article · ' + a.title : 'Article introuvable'; }
    if (it.kind === 'booking') return 'Plateforme de réservation';
    return it.url ? it.url : 'Adresse à compléter';
  }
  function urlOf(it) {
    if (it.kind === 'page') { var p = byId(PAGES, it.page_id); return p ? p.url : (it.url || ''); }
    if (it.kind === 'post') { var a = byId(POSTS, it.post_id); return a ? a.url : (it.url || ''); }
    if (it.kind === 'booking') return '';
    return it.url || '';
  }

  /* ── Liste ── */
  function renderList() {
    var html = '';
    ROWS.forEach(function (r, i) {
      var warn = (r.it.kind === 'page' && !byId(PAGES, r.it.page_id)) || (r.it.kind === 'url' && !r.it.url) || !r.it.label;
      html += '<div class="mn-row' + (r.d ? ' is-kid' : '') + (i === sel ? ' is-on' : '') + '" role="listitem" draggable="true" data-i="' + i + '" tabindex="0">'
        + '<span class="mn-h" aria-hidden="true">⋮⋮</span>'
        + '<span class="mn-l">' + (esc(r.it.label) || '<em>Sans texte</em>') + (r.it.cta ? ' <span class="pill pill--draft">Bouton</span>' : '') + '</span>'
        + '<small class="' + (warn ? 'is-warn' : '') + '">' + esc(target(r.it)) + '</small></div>';
    });
    $('mn-list').innerHTML = html || '<p class="text-muted mn-none">Ce menu est vide. Ajoutez un premier lien.</p>';
    renderPreview();
  }

  /* ── Aperçu ── */
  function renderPreview() {
    var pv = $('mn-preview'), tops = [];
    ROWS.forEach(function (r, i) { if (r.d === 0) tops.push({ r: r, kids: hasKids(i) }); });
    if (LOC === 'header') {
      var links = tops.filter(function (t) { return !t.r.it.cta; }).map(function (t) { return '<span>' + esc(t.r.it.label) + (t.kids ? ' ▾' : '') + '</span>'; }).join('');
      var ctas = tops.filter(function (t) { return t.r.it.cta; }).map(function (t) { return '<span class="mn-pv-btn">' + esc(t.r.it.label) + '</span>'; }).join('');
      pv.innerHTML = '<b class="mn-pv-logo">KEEPNEW</b><nav>' + links + '</nav>' + ctas;
    } else if (LOC === 'footer') {
      pv.innerHTML = '<div class="mn-pv-col"><b>' + esc($('menu_name').value || NAME) + '</b>' + tops.map(function (t) { return '<span>' + esc(t.r.it.label) + '</span>'; }).join('') + '</div>';
    } else {
      pv.innerHTML = '<span class="mn-pv-copy">© Keepnew</span>' + tops.map(function (t) { return '<span>' + esc(t.r.it.label) + '</span>'; }).join('<i>·</i>');
    }
  }

  /* ── Panneau ── */
  function fillSelect(el, list, cur) {
    el.innerHTML = '<option value="">Choisir…</option>' + list.map(function (p) { return '<option value="' + p.id + '"' + (p.id === +cur ? ' selected' : '') + '>' + esc(p.title) + (p.draft ? ' (brouillon)' : '') + '</option>'; }).join('');
  }
  function showKind(k) {
    $('mn-page-g').hidden = k !== 'page'; $('mn-post-g').hidden = k !== 'post';
    $('mn-url-g').hidden = k !== 'url'; $('mn-booking-help').hidden = k !== 'booking';
  }
  function openPanel() {
    if (sel < 0 || !ROWS[sel]) { $('mn-edit').hidden = true; $('mn-empty').hidden = false; return; }
    var r = ROWS[sel], it = r.it;
    $('mn-empty').hidden = true; $('mn-edit').hidden = false;
    $('mn-title').textContent = 'Lien « ' + (it.label || 'sans texte') + ' »';
    $('mn-label').value = it.label || '';
    $('mn-kind').value = it.kind;
    fillSelect($('mn-page'), PAGES, it.page_id); fillSelect($('mn-post'), POSTS, it.post_id);
    $('mn-url').value = it.kind === 'url' ? (it.url || '') : '';
    showKind(it.kind);
    $('mn-style-g').hidden = r.d === 1 || LOC !== 'header';
    document.querySelectorAll('input[name="mn-style"]').forEach(function (x) { x.checked = (x.value === '1') === !!it.cta; });
    $('mn-blank').checked = it.target === '_blank';
    $('mn-adv-child').hidden = r.d !== 1 || LOC !== 'header';
    $('mn-adv-parent').hidden = !(r.d === 0 && hasKids(sel) && LOC === 'header');
    $('mn-icon').value = it.icon || ''; $('mn-desc').value = it.desc || ''; $('mn-badge').value = it.badge || ''; $('mn-col').value = it.col ? String(it.col) : '';
    $('mn-pl-label').value = it.panel_link_label || ''; $('mn-pl-url').value = it.panel_link_url || '';
    $('mn-in').hidden = r.d === 1 || sel === 0 || hasKids(sel) || LOC !== 'header';
    $('mn-out').hidden = r.d === 0;
  }
  function select(i) { sel = i; renderList(); openPanel(); }
  function upd(fn) { if (sel < 0) return; fn(ROWS[sel].it); ROWS[sel].it.url = urlOf(ROWS[sel].it); touch(); renderList(); $('mn-title').textContent = 'Lien « ' + (ROWS[sel].it.label || 'sans texte') + ' »'; }

  $('mn-label').addEventListener('input', function () { var v = this.value; upd(function (it) { it.label = v; }); });
  $('mn-kind').addEventListener('change', function () {
    var k = this.value;
    upd(function (it) { it.kind = k; if (k === 'booking' && LOC === 'header' && ROWS[sel].d === 0) it.cta = true; });
    showKind(k); openPanel();
  });
  $('mn-page').addEventListener('change', function () {
    var v = +this.value, p = byId(PAGES, v);
    upd(function (it) { it.page_id = v || null; if (p && !it.label) it.label = p.title; });
    $('mn-label').value = ROWS[sel].it.label;
  });
  $('mn-post').addEventListener('change', function () {
    var v = +this.value, a = byId(POSTS, v);
    upd(function (it) { it.post_id = v || null; if (a && !it.label) it.label = a.title; });
    $('mn-label').value = ROWS[sel].it.label;
  });
  $('mn-url').addEventListener('input', function () { var v = this.value.trim(); upd(function (it) { it.url = v; }); });
  document.querySelectorAll('input[name="mn-style"]').forEach(function (x) { x.addEventListener('change', function () { var v = x.value === '1'; upd(function (it) { it.cta = v; }); }); });
  $('mn-blank').addEventListener('change', function () { var v = this.checked; upd(function (it) { it.target = v ? '_blank' : '_self'; }); });
  [['mn-icon', 'icon'], ['mn-desc', 'desc'], ['mn-badge', 'badge'], ['mn-pl-label', 'panel_link_label'], ['mn-pl-url', 'panel_link_url']].forEach(function (p) {
    $(p[0]).addEventListener('input', function () { var v = this.value; upd(function (it) { it[p[1]] = v; }); });
  });
  $('mn-col').addEventListener('change', function () { var v = this.value; upd(function (it) { it.col = v ? +v : null; }); });
  $('menu_name').addEventListener('input', function () { touch(); renderPreview(); });
  $('menu_location').addEventListener('change', touch);

  $('mn-add').addEventListener('click', function () {
    ROWS.push({ it: { label: '', kind: 'page', page_id: null, url: '', target: '_self', cta: false }, d: 0 });
    touch(); select(ROWS.length - 1); $('mn-label').focus();
  });
  $('mn-remove').addEventListener('click', function () {
    if (sel < 0) return;
    var end = blockEnd(sel), n = end - sel;
    if (n > 1 && !confirm('Ce lien a ' + (n - 1) + ' sous-lien(s). Les retirer aussi ?')) return;
    ROWS.splice(sel, n); sel = -1; touch(); renderList(); openPanel();
  });

  /* Déplacer un lien (avec ses sous-liens) */
  function moveBlock(from, to, depth) {
    var end = blockEnd(from), block = ROWS.splice(from, end - from);
    if (to > from) to -= block.length;
    to = Math.max(0, Math.min(to, ROWS.length));
    if (block.length === 1) block[0].d = depth && to > 0 ? 1 : 0;
    // un lien de 1er niveau ne peut pas couper un sous-menu en deux
    if (block[0].d === 0) while (to < ROWS.length && ROWS[to].d === 1 && to > 0) to++;
    Array.prototype.splice.apply(ROWS, [to, 0].concat(block));
    if (ROWS[0]) ROWS[0].d = 0;
    sel = to; touch(); renderList(); openPanel();
  }
  document.querySelectorAll('[data-move]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (sel < 0) return;
      var m = b.dataset.move, r = ROWS[sel];
      if (m === 'in') { r.d = 1; touch(); renderList(); openPanel(); return; }
      if (m === 'out') {
        // sort le lien après la fin du sous-menu de son parent
        var j = sel + 1; while (j < ROWS.length && ROWS[j].d === 1) j++;
        var it = ROWS.splice(sel, 1)[0]; it.d = 0; j--; ROWS.splice(j, 0, it); sel = j; touch(); renderList(); openPanel(); return;
      }
      if (m === 'up') {
        if (r.d === 1) { if (sel > 0 && ROWS[sel - 1].d === 1) { ROWS.splice(sel - 1, 0, ROWS.splice(sel, 1)[0]); sel--; touch(); renderList(); openPanel(); } return; }
        var p = sel - 1; while (p > 0 && ROWS[p].d === 1) p--; if (p < 0 || p === sel) return; moveBlock(sel, p, 0); return;
      }
      if (m === 'down') {
        if (r.d === 1) { if (ROWS[sel + 1] && ROWS[sel + 1].d === 1) { ROWS.splice(sel + 1, 0, ROWS.splice(sel, 1)[0]); sel++; touch(); renderList(); openPanel(); } return; }
        var e = blockEnd(sel); if (e >= ROWS.length) return; moveBlock(sel, blockEnd(e), 0);
      }
    });
  });

  /* ── Glisser-déposer ── */
  var list = $('mn-list'), drag = -1, line = document.createElement('div');
  line.className = 'mn-drop';
  list.addEventListener('click', function (e) { var r = e.target.closest('.mn-row'); if (r) select(+r.dataset.i); });
  list.addEventListener('keydown', function (e) { var r = e.target.closest('.mn-row'); if (r && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); select(+r.dataset.i); } });
  list.addEventListener('dragstart', function (e) { var r = e.target.closest('.mn-row'); if (!r) return; drag = +r.dataset.i; e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch (x) {} r.classList.add('is-drag'); });
  list.addEventListener('dragend', function () { drag = -1; line.remove(); list.querySelectorAll('.is-drag').forEach(function (x) { x.classList.remove('is-drag'); }); });
  function spot(e) {
    var rows = list.querySelectorAll('.mn-row'), to = rows.length, ref = null;
    for (var k = 0; k < rows.length; k++) { var b = rows[k].getBoundingClientRect(); if (e.clientY < b.top + b.height / 2) { to = k; ref = rows[k]; break; } }
    var lb = list.getBoundingClientRect();
    var deep = LOC === 'header' && e.clientX - lb.left > 70 && to > 0 && !hasKids(drag);
    return { to: to, ref: ref, deep: deep };
  }
  list.addEventListener('dragover', function (e) {
    if (drag < 0) return; e.preventDefault();
    var s = spot(e);
    line.classList.toggle('is-deep', s.deep);
    if (s.ref) list.insertBefore(line, s.ref); else list.appendChild(line);
  });
  list.addEventListener('drop', function (e) {
    if (drag < 0) return; e.preventDefault();
    var s = spot(e), from = drag; drag = -1; line.remove();
    if (s.to === from && (ROWS[from].d === 1) === s.deep) return;
    moveBlock(from, s.to, s.deep ? 1 : 0);
  });

  /* ── Enregistrer ── */
  $('menu-form').addEventListener('submit', function () {
    var tree = [];
    ROWS.forEach(function (r) {
      var it = {}; for (var k in r.it) it[k] = r.it[k];
      it.url = urlOf(it);
      if (r.d === 1 && tree.length) { var par = tree[tree.length - 1]; (par.children = par.children || []).push(it); }
      else { it.children = []; tree.push(it); }
    });
    $('items_json').value = JSON.stringify(tree);
    dirty = 0;
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  renderList();
  if (ROWS.length) select(0);
})();
</script>
