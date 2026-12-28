/* Éditeur de page avec aperçu en direct.
   Les blocs restent ceux d'admin.js (#block-list .block-item, serializeBlock) :
   ce script ne fait qu'en changer la présentation (structure / aperçu / bloc sélectionné). */
(function () {
  'use strict';
  var form = document.getElementById('pe-form');
  var list = document.getElementById('block-list');
  if (!form || !list || typeof serializeBlock !== 'function' || typeof createBlockItem !== 'function') return;

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var csrf = form.querySelector('[name=csrf_token]').value;
  var TYPES = (typeof BLOCK_TYPES !== 'undefined') ? BLOCK_TYPES : {};

  /* ---------- Catalogue des blocs (fenêtre « Ajouter un bloc ») ---------- */
  var CATS = [['all', 'Tous'], ['base', 'Essentiels'], ['sec', 'Sections'], ['prix', 'Tarifs & simulateurs'], ['contact', 'Contact'], ['mine', 'Mes blocs enregistrés']];
  var CATALOG = [
    ['heading', 'base', 'Titre', 'Un intertitre pour découper la page'],
    ['text', 'base', 'Texte', 'Paragraphes, listes, liens'],
    ['image', 'base', 'Image', 'Une photo avec légende'],
    ['cta', 'base', 'Bouton', 'Vers la réservation ou une page'],
    ['video', 'base', 'Vidéo', 'YouTube ou fichier vidéo'],
    ['file', 'base', 'Fichier à télécharger', 'Brochure, conditions…'],
    ['quote', 'base', 'Citation', 'Un avis ou une phrase forte'],
    ['html', 'base', 'Code HTML', 'Pour un besoin particulier'],
    ['hero', 'sec', 'Bandeau d\'ouverture', 'Grand titre, photo et bouton en haut de page'],
    ['services', 'sec', 'Grille de prestations', 'Vos services en cartes cliquables'],
    ['two-col', 'sec', 'Texte et image', 'Deux colonnes côte à côte'],
    ['how', 'sec', 'Comment ça marche', 'Les étapes, de la réservation au résultat'],
    ['booking-steps', 'sec', 'Réservation en ligne', 'Étapes du formulaire, espace rendez-vous et garanties'],
    ['domicile-atelier', 'sec', 'Domicile ou atelier', 'Services à domicile, atelier de Visé, adresse et itinéraire'],
    ['reviews', 'sec', 'Avis clients', 'Les avis Google de vos clients'],
    ['zone', 'sec', 'Zone d\'intervention', 'Les communes desservies'],
    ['accordion', 'sec', 'Questions fréquentes', 'Questions et réponses repliables'],
    ['before-after', 'sec', 'Avant / après', 'Deux photos à comparer'],
    ['logos', 'sec', 'Logos', 'Partenaires ou clients'],
    ['domicile-vs-atelier', 'sec', 'Domicile ou atelier', 'Comparer les deux formules'],
    ['seo-content', 'sec', 'Texte de référencement', 'Un long texte, repliable'],
    ['blog-latest', 'sec', 'Derniers articles', 'Les articles récents du blog'],
    ['list-cards', 'sec', 'Cartes avec liste', 'Formules ou lieux, avec coches et bouton'],
    ['zone-photo', 'sec', 'Zone par zone', 'Une photo avec des repères numérotés'],
    ['moments', 'sec', 'Les bons moments', 'Saisons et occasions, en colonnes'],
    ['text-links', 'sec', 'Texte et liens', 'Zone desservie et liens vers vos autres pages'],
    ['cta-final', 'sec', 'Appel à l\'action final', 'Le dernier bouton avant le pied de page'],
    ['prestation', 'prix', 'Prestation détaillée', 'Photo, inclus, prix « dès »'],
    ['price-table', 'prix', 'Tableau de tarifs', 'Prix par taille ou formule'],
    ['pricing', 'prix', 'Grille de tarifs', 'Formules en colonnes'],
    ['price-range', 'prix', 'Fourchette de prix', 'De … à … €, pour une prestation sur devis'],
    ['plan-cards', 'prix', 'Cartes d\'abonnement', '2 à 4 formules côte à côte'],
    ['vehicle-pricing', 'prix', 'Tarifs véhicules', 'Le prix change selon le véhicule choisi'],
    ['price-nav', 'prix', 'Sommaire des tarifs', 'Liens vers chaque grille de la page'],
    ['price-finder', 'prix', 'Grille de tarifs complète', 'Recherche de prix, barre de catégories et une fiche par service'],
    ['car-advisor', 'prix', 'Simulateur auto', 'Conseil et prix en quelques questions'],
    ['rug-simulator', 'prix', 'Simulateur tapis', 'Tailles, prix, créneaux'],
    ['rug-sizes', 'prix', 'Tapis : tailles courantes', 'Prix des formats les plus fréquents'],
    ['terrace-calculator', 'prix', 'Calculateur terrasse', 'Prix selon la surface'],
    ['fleet-calculator', 'prix', 'Calculateur flotte', 'Abonnement selon le nombre de véhicules'],
    ['contact', 'contact', 'Contact / devis sur mesure', 'Formulaire envoyé à la plateforme']
  ];
  var LABEL = {};
  CATALOG.forEach(function (c) { LABEL[c[0]] = c[2]; });
  var label = function (t) { return LABEL[t] || TYPES[t] || t; };

  /* ---------- État ---------- */
  var items = function () { return $$('#block-list > .block-item'); };
  var selected = null;
  var lastPayload = null, initialPayload = null, submitting = false;

  /* ---------- Résumé d'un bloc pour la structure ---------- */
  function summary(item) {
    var fields = $$('input[type=text]:not([data-field=anchor]), input:not([type]):not([data-field=anchor]), textarea', item.querySelector('.block-body'));
    for (var i = 0; i < fields.length; i++) {
      var v = (fields[i].value || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
      if (v && !/^(\/|https?:|#)/.test(v) && !/\.(jpe?g|png|webp|avif|gif|svg|mp4|pdf)$/i.test(v)) return v.length > 52 ? v.slice(0, 50) + '…' : v;
    }
    return '';
  }

  /* ---------- Structure (colonne de gauche) ---------- */
  var olist = document.getElementById('pe-outline-list');
  var dragFrom = null;
  function renderOutline() {
    var all = items();
    document.getElementById('pe-count').textContent = '· ' + all.length + ' bloc' + (all.length > 1 ? 's' : '');
    olist.innerHTML = '';
    all.forEach(function (item, i) {
      var li = document.createElement('li');
      li.className = 'pe-oitem' + (item === selected ? ' on' : '');
      li.draggable = true;
      li.innerHTML = '<span class="pe-grip" aria-hidden="true">⋮⋮</span><span class="pe-otext"><b>' + esc(label(item.dataset.blockType)) + '</b><small>' + esc(summary(item) || ' ') + '</small></span>' +
        '<button type="button" class="pe-oins" title="Insérer un bloc après celui-ci">+</button>';
      li.addEventListener('click', function (e) {
        if (e.target.closest('.pe-oins')) { openAdd(item); return; }
        select(item, true);
      });
      li.addEventListener('dragstart', function (e) { dragFrom = item; li.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', String(i)); } catch (x) {} });
      li.addEventListener('dragend', function () { dragFrom = null; li.classList.remove('dragging'); $$('.pe-oitem', olist).forEach(function (n) { n.classList.remove('over-top', 'over-bot'); }); });
      li.addEventListener('dragover', function (e) {
        if (!dragFrom || dragFrom === item) return;
        e.preventDefault();
        var r = li.getBoundingClientRect(), top = e.clientY < r.top + r.height / 2;
        li.classList.toggle('over-top', top); li.classList.toggle('over-bot', !top);
      });
      li.addEventListener('dragleave', function () { li.classList.remove('over-top', 'over-bot'); });
      li.addEventListener('drop', function (e) {
        e.preventDefault();
        if (!dragFrom || dragFrom === item) return;
        var r = li.getBoundingClientRect();
        list.insertBefore(dragFrom, e.clientY < r.top + r.height / 2 ? item : item.nextSibling);
        changed(true);
      });
      olist.appendChild(li);
    });
    document.getElementById('pe-empty').hidden = all.length > 0;
  }

  /* ---------- Sélection / panneau de droite ---------- */
  function select(item, scrollPreview) {
    selected = item || null;
    items().forEach(function (it) {
      var on = it === selected;
      it.classList.toggle('pe-sel', on);
      if (on) { it.classList.remove('collapsed'); var b = it.querySelector('.block-body'); if (b) b.style.display = ''; }
    });
    document.getElementById('pe-none').hidden = !!selected;
    document.getElementById('pe-head').hidden = !selected;
    document.getElementById('pe-acts').hidden = !selected;
    if (selected) {
      document.getElementById('pe-sel-type').textContent = label(selected.dataset.blockType);
      document.getElementById('pe-inspector').scrollTop = 0;
      if (window.innerWidth <= 900 && !scrollPreview) document.getElementById('pe-inspector').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    renderOutline();
    highlight(scrollPreview);
  }

  $$('[data-pe-act]').forEach(function (b) {
    b.addEventListener('click', function () {
      var act = b.dataset.peAct;
      if (act === 'close') { select(null); return; }
      if (!selected) return;
      if (act === 'up' && selected.previousElementSibling) list.insertBefore(selected, selected.previousElementSibling);
      else if (act === 'down' && selected.nextElementSibling) list.insertBefore(selected.nextElementSibling, selected);
      else if (act === 'dup') {
        var copy = createBlockItem(selected.dataset.blockType, JSON.parse(JSON.stringify(serializeBlock(selected))));
        list.insertBefore(copy, selected.nextSibling);
        select(copy, true);
      } else if (act === 'preset') {
        var sp = selected.querySelector('.save-preset-btn'); if (sp) sp.click(); return;
      } else if (act === 'del') {
        if (!window.confirm('Supprimer le bloc « ' + label(selected.dataset.blockType) + ' » ?')) return;
        var next = selected.nextElementSibling || selected.previousElementSibling;
        selected.remove();
        select(next && next.classList.contains('block-item') ? next : null);
      } else return;
      changed(true);
    });
  });

  /* ---------- Fenêtre « Ajouter un bloc » ---------- */
  var modal = document.getElementById('pe-addmodal'), insertAfter = null, cat = 'all', presets = null;
  function openAdd(after) {
    insertAfter = after || null;
    document.getElementById('pe-addmodal-sub').textContent = insertAfter ? 'Il sera inséré après « ' + label(insertAfter.dataset.blockType) + ' ».' : 'Il sera ajouté à la fin de la page.';
    modal.hidden = false;
    var s = document.getElementById('pe-search'); s.value = ''; renderCards(); setTimeout(function () { s.focus(); }, 30);
    if (presets === null) {
      fetch('/admin/block-presets/json', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json(); }).then(function (j) { presets = j && j.ok ? j.items : []; renderCards(); })
        .catch(function () { presets = []; renderCards(); });
    }
  }
  function closeAdd() { modal.hidden = true; }
  $$('[data-pe-add]').forEach(function (b) { b.addEventListener('click', function () { openAdd(b.dataset.peAdd === 'end' ? null : selected); }); });
  modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('[data-pe-close]')) closeAdd(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) closeAdd(); });
  document.getElementById('pe-search').addEventListener('input', renderCards);

  function insert(type, data) {
    var it = createBlockItem(type, data || {});
    if (insertAfter && insertAfter.parentNode === list) list.insertBefore(it, insertAfter.nextSibling); else list.appendChild(it);
    closeAdd();
    select(it, true);
    changed(true);
  }
  function renderCards() {
    var q = document.getElementById('pe-search').value.trim().toLowerCase();
    var mine = presets || [];
    var counts = { all: CATALOG.length, mine: mine.length };
    CATALOG.forEach(function (c) { counts[c[1]] = (counts[c[1]] || 0) + 1; });
    var cats = document.getElementById('pe-cats');
    cats.innerHTML = CATS.map(function (c) { return '<button type="button" data-cat="' + c[0] + '" class="' + (c[0] === cat ? 'on' : '') + '">' + esc(c[1]) + ' <small>' + (counts[c[0]] || 0) + '</small></button>'; }).join('');
    $$('button', cats).forEach(function (b) { b.addEventListener('click', function () { cat = b.dataset.cat; renderCards(); }); });
    var match = function (txt) { return !q || txt.toLowerCase().indexOf(q) !== -1; };
    var html = '';
    if (cat === 'mine' || (cat === 'all' && q)) {
      mine.forEach(function (p, i) {
        if (!match(p.name + ' ' + label(p.type))) return;
        html += '<button type="button" class="pe-card pe-card--mine" data-preset="' + i + '"><b>☆ ' + esc(p.name) + '</b><small>' + esc(label(p.type)) + '</small></button>';
      });
      if (cat === 'mine' && !mine.length) html = '<p class="pe-help">Aucun bloc enregistré pour l\'instant. Sélectionnez un bloc puis « ☆ Modèle » pour le garder.</p>';
    }
    if (cat !== 'mine') {
      CATALOG.forEach(function (c) {
        if ((cat !== 'all' && c[1] !== cat) || !match(c[2] + ' ' + c[3] + ' ' + (TYPES[c[0]] || ''))) return;
        html += '<button type="button" class="pe-card" data-type="' + c[0] + '"><b>' + esc(c[2]) + '</b><small>' + esc(c[3]) + '</small></button>';
      });
    }
    var box = document.getElementById('pe-cards');
    box.innerHTML = html || '<p class="pe-help">Aucun bloc ne correspond à « ' + esc(q) + ' ».</p>';
    $$('[data-type]', box).forEach(function (b) { b.addEventListener('click', function () { insert(b.dataset.type, {}); }); });
    $$('[data-preset]', box).forEach(function (b) { b.addEventListener('click', function () { var p = mine[+b.dataset.preset]; insert(p.type, JSON.parse(JSON.stringify(p.content || {}))); }); });
  }

  /* ---------- Aperçu en direct (deux cadres : on charge derrière, puis on échange) ---------- */
  var wrap = document.getElementById('pe-framewrap');
  var frames = $$('.pe-frame', wrap);
  var device = 'desktop', pending = null, inflight = false, timer = null;
  var pstate = document.getElementById('pe-pstate');
  var front = function () { return frames[0].classList.contains('is-front') ? frames[0] : frames[1]; };
  var back = function () { return front() === frames[0] ? frames[1] : frames[0]; };

  function fitFrames() {
    var w = wrap.clientWidth, h = wrap.clientHeight, dw = device === 'mobile' ? 390 : 1280;
    var s = Math.min(1, w / dw);
    frames.forEach(function (f) {
      f.style.width = dw + 'px';
      f.style.height = Math.ceil(h / s) + 'px';
      f.style.transform = 'scale(' + s + ')';
      f.style.left = Math.max(0, (w - dw * s) / 2) + 'px';
    });
  }
  if (window.ResizeObserver) new ResizeObserver(fitFrames).observe(wrap); else window.addEventListener('resize', fitFrames);
  $$('[data-pe-device]').forEach(function (b) {
    b.addEventListener('click', function () {
      device = b.dataset.peDevice;
      $$('[data-pe-device]').forEach(function (x) { x.classList.toggle('on', x === b); });
      fitFrames();
      setTimeout(function () { highlight(false); }, 60);
    });
  });

  function payload() {
    var blocks = items().map(function (it) { return serializeBlock(it); });
    return {
      content: JSON.stringify(blocks),
      title: form.title.value, template: form.template.value, slug: form.slug.value,
      meta_title: form.meta_title.value, meta_description: form.meta_description.value, og_image: form.og_image.value,
      lang: form.lang.value, status: form.status.value, robots: form.robots.value, canonical_url: form.canonical_url.value
    };
  }

  function loadPreview(p) {
    if (inflight) { pending = p; return; }
    inflight = true;
    pstate.textContent = 'Mise à jour…'; pstate.className = 'pe-pstate is-busy';
    var body = new URLSearchParams();
    body.set('csrf_token', csrf);
    ['content', 'title', 'template', 'slug', 'meta_title', 'meta_description', 'og_image'].forEach(function (k) { body.set(k, p[k]); });
    fetch('/admin/pages/preview', { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status === 403 ? 'Session expirée : rechargez la page.' : 'Erreur ' + r.status); return r.text(); })
      .then(function (html) {
        var f = back(), old = front();
        var y = 0; try { y = old.contentWindow.scrollY || 0; } catch (x) {}
        f.onload = function () {
          f.onload = null;
          try { prepFrame(f); f.contentWindow.scrollTo(0, y); } catch (x) {}
          f.classList.add('is-front'); f.removeAttribute('aria-hidden');
          old.classList.remove('is-front'); old.setAttribute('aria-hidden', 'true');
          highlight(false);
          done(true);
        };
        f.srcdoc = html;
      })
      .catch(function (e) { done(false, e.message); });
  }
  function done(ok, msg) {
    inflight = false;
    pstate.textContent = ok ? 'Aperçu à jour' : (msg || 'Aperçu indisponible');
    pstate.className = 'pe-pstate' + (ok ? ' is-ok' : ' is-err');
    if (pending) { var p = pending; pending = null; loadPreview(p); }
  }

  function prepFrame(f) {
    var doc = f.contentDocument;
    var st = doc.createElement('style');
    st.textContent = '[data-kn-block]{cursor:pointer}' +
      '.pe-hl{position:absolute;pointer-events:none;z-index:2147483000;border:2px solid #4A63E7;border-radius:4px;box-shadow:0 0 0 4px rgba(74,99,231,.15);transition:all .12s}' +
      '.pe-hv{position:absolute;pointer-events:none;z-index:2147482999;border:2px dashed rgba(74,99,231,.55);border-radius:4px}' +
      '.pe-tag{position:absolute;z-index:2147483001;pointer-events:none;background:#4A63E7;color:#fff;font:600 12px/1 Jost,system-ui,sans-serif;padding:5px 8px;border-radius:3px 3px 0 0;transform:translateY(-100%)}' +
      'html{scroll-behavior:auto!important}';
    doc.head.appendChild(st);
    // Pas de navigation depuis l'aperçu : un clic sélectionne le bloc.
    doc.addEventListener('click', function (e) {
      var a = e.target.closest('a, button, [type=submit], label');
      var blk = e.target.closest('[data-kn-block]');
      if (a) e.preventDefault();
      if (blk) {
        var it = items()[+blk.getAttribute('data-kn-block')];
        if (it) { e.preventDefault(); select(it, false); }
      }
    }, true);
    doc.addEventListener('submit', function (e) { e.preventDefault(); }, true);
    var hv = doc.createElement('div'); hv.className = 'pe-hv'; hv.hidden = true; doc.body.appendChild(hv);
    doc.addEventListener('mousemove', function (e) {
      var blk = e.target.closest && e.target.closest('[data-kn-block]');
      var r = blk && rectOf(blk, f.contentWindow);
      if (!r || (selected && items()[+blk.getAttribute('data-kn-block')] === selected)) { hv.hidden = true; return; }
      place(hv, r); hv.hidden = false;
    });
    doc.addEventListener('mouseleave', function () { hv.hidden = true; });
  }
  function rectOf(blk, win) {
    var kids = blk.children, top = Infinity, left = Infinity, right = -Infinity, bottom = -Infinity;
    for (var i = 0; i < kids.length; i++) {
      var cs = win.getComputedStyle(kids[i]);
      if (cs.display === 'none' || cs.position === 'fixed') continue;
      var r = kids[i].getBoundingClientRect();
      if (!r.width && !r.height) continue;
      top = Math.min(top, r.top); left = Math.min(left, r.left); right = Math.max(right, r.right); bottom = Math.max(bottom, r.bottom);
    }
    if (top === Infinity) return null;
    return { top: top + win.scrollY, left: left + win.scrollX, width: right - left, height: bottom - top };
  }
  function place(el, r) { el.style.top = r.top + 'px'; el.style.left = r.left + 'px'; el.style.width = r.width + 'px'; el.style.height = r.height + 'px'; }
  function highlight(scroll) {
    var f = front(), doc, win;
    try { doc = f.contentDocument; win = f.contentWindow; } catch (x) { return; }
    if (!doc || !doc.body) return;
    var hl = doc.querySelector('.pe-hl'), tag = doc.querySelector('.pe-tag');
    var idx = selected ? items().indexOf(selected) : -1;
    var blk = idx >= 0 ? doc.querySelector('[data-kn-block="' + idx + '"]') : null;
    var r = blk && rectOf(blk, win);
    if (!r) { if (hl) hl.remove(); if (tag) tag.remove(); return; }
    if (!hl) { hl = doc.createElement('div'); hl.className = 'pe-hl'; doc.body.appendChild(hl); }
    if (!tag) { tag = doc.createElement('div'); tag.className = 'pe-tag'; doc.body.appendChild(tag); }
    place(hl, r);
    tag.textContent = label(selected.dataset.blockType);
    tag.style.top = Math.max(r.top, 22) + 'px'; tag.style.left = r.left + 'px';
    if (scroll) win.scrollTo({ top: Math.max(0, r.top - 60), behavior: 'smooth' });
  }

  /* ---------- Détection des changements ---------- */
  var dirtyEl = document.getElementById('pe-dirty');
  function tick(force) {
    var p = payload(), s = JSON.stringify(p);
    if (initialPayload === null) initialPayload = s;
    var dirty = s !== initialPayload;
    dirtyEl.textContent = dirty ? 'Modifications non enregistrées' : 'Tout est enregistré';
    dirtyEl.classList.toggle('is-dirty', dirty);
    if (s !== lastPayload || force) {
      var contentChanged = !lastPayload || JSON.parse(lastPayload).content !== p.content || JSON.parse(lastPayload).title !== p.title || JSON.parse(lastPayload).template !== p.template;
      lastPayload = s;
      renderOutline();
      seo();
      if (contentChanged || force) { clearTimeout(timer); timer = setTimeout(function () { loadPreview(p); }, force ? 0 : 650); }
    }
  }
  function changed(now) { tick(!!now); }
  form.addEventListener('input', function () { setTimeout(tick, 0); });
  form.addEventListener('change', function () { setTimeout(tick, 0); });
  setInterval(tick, 1000); // les sélecteurs d'image et d'icône remplissent les champs sans événement
  form.addEventListener('submit', function () { submitting = true; form.querySelector('[name=content]').value = payload().content; });
  window.addEventListener('beforeunload', function (e) {
    if (submitting || lastPayload === initialPayload) return;
    e.preventDefault(); e.returnValue = '';
  });

  /* ---------- Onglets ---------- */
  function showTab(t) {
    $$('[data-pe-tab]').forEach(function (a) { a.classList.toggle('on', a.dataset.peTab === t); });
    $$('[data-pe-panel]').forEach(function (p) { p.hidden = p.dataset.pePanel !== t; });
    document.getElementById('pe-tab-field').value = t;
    if (t === 'content') setTimeout(function () { fitFrames(); highlight(false); }, 30);
  }
  $$('[data-pe-tab]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); showTab(a.dataset.peTab); history.replaceState(null, '', a.dataset.peTab === 'seo' ? '#seo' : '#contenu'); }); });

  /* ---------- Référencement ---------- */
  var ogImg = document.getElementById('pe-og-img');
  function imgLike(v) { return typeof v === 'string' && /\.(jpe?g|png|webp|avif|gif)(\?.*)?$/i.test(v); }
  function heroImage() {
    var found = '';
    (function walk(o) {
      if (found || !o || typeof o !== 'object') return;
      for (var k in o) { if (imgLike(o[k])) { found = o[k]; return; } }
      for (var k2 in o) walk(o[k2]);
    })(items().map(function (it) { return serializeBlock(it); }));
    return found;
  }
  function missingAlt() {
    var n = 0;
    (function walk(o) {
      if (!o || typeof o !== 'object') return;
      var hasImg = ['image', 'image_url', 'src', 'photo'].some(function (k) { return imgLike(o[k]); });
      if (hasImg && ('alt' in o || 'image_alt' in o) && !String(o.alt || o.image_alt || '').trim()) n++;
      for (var k in o) if (o[k] && typeof o[k] === 'object') walk(o[k]);
    })(items().map(function (it) { return serializeBlock(it); }));
    return n;
  }
  function seo() {
    var title = form.meta_title.value.trim() || form.title.value.trim();
    var full = title ? title + ' — Keepnew' : 'Keepnew — Nettoyage à domicile';
    var desc = form.meta_description.value.trim();
    var mtc = document.getElementById('pe-mt-count'), mdc = document.getElementById('pe-md-count');
    var tl = full.length, dl = desc.length;
    mtc.textContent = tl + ' / 60 caractères dans Google (« — Keepnew » compris) · ' + (tl > 60 ? 'trop long, Google va couper' : tl < 30 ? 'un peu court' : 'bonne longueur');
    mtc.className = 'pe-count ' + (tl > 60 ? 'is-warn' : tl < 30 ? 'is-meh' : 'is-ok');
    mdc.textContent = dl + ' / 155 caractères · ' + (!dl ? 'vide : Google choisira lui-même un extrait' : dl > 155 ? 'un peu long, Google va couper' : dl < 70 ? 'un peu court' : 'bonne longueur');
    mdc.className = 'pe-count ' + (!dl || dl > 155 ? 'is-warn' : dl < 70 ? 'is-meh' : 'is-ok');
    var path = form.template.value === 'home' ? '' : (form.slug.value || '');
    document.getElementById('pe-serp-url').textContent = 'https://keepnew.be' + (path ? ' › ' + path : '');
    document.getElementById('pe-serp-title').textContent = full.length > 62 ? full.slice(0, 60) + '…' : full;
    document.getElementById('pe-serp-desc').textContent = desc ? (desc.length > 158 ? desc.slice(0, 155) + '…' : desc) : 'Google affichera un extrait de la page, choisi par lui.';
    var og = form.og_image.value.trim();
    ogImg.innerHTML = og ? '<img src="' + esc(og) + '" alt="">' : '<span>Aucune image</span>';
    var idx = document.getElementById('pe-indexable').checked;
    var alt = missingAlt();
    var checks = [
      [tl >= 30 && tl <= 60, tl > 60 ? 'Titre trop long pour Google (' + tl + ' caractères)' : tl < 30 ? 'Titre un peu court : ajoutez la prestation et la ville' : 'Titre de bonne longueur'],
      [dl >= 70 && dl <= 155, !dl ? 'Pas de description : écrivez-en une pour donner envie de cliquer' : dl > 155 ? 'Description un peu longue, Google va couper' : dl < 70 ? 'Description un peu courte' : 'Description de bonne longueur'],
      [!!og, og ? 'Image de partage choisie' : 'Pas d\'image de partage : choisissez-en une'],
      [alt === 0, alt === 0 ? 'Toutes les images ont un texte alternatif' : alt + ' image' + (alt > 1 ? 's' : '') + ' sans texte alternatif (utile à Google et aux malvoyants)'],
      [idx, idx ? 'La page peut apparaître dans Google' : 'La page est masquée de Google'],
      [!/keepnew/i.test(form.meta_title.value), /keepnew/i.test(form.meta_title.value) ? '« Keepnew » est déjà ajouté automatiquement à la fin du titre : retirez-le du titre Google' : 'Le nom Keepnew est ajouté automatiquement au titre'],
      [form.status.value === 'published', form.status.value === 'published' ? 'La page est en ligne' : 'Brouillon : les visiteurs ne la voient pas']
    ];
    document.getElementById('pe-checks').innerHTML = checks.map(function (c) { return '<li class="' + (c[0] ? 'ok' : 'warn') + '"><span>' + (c[0] ? '✓' : '!') + '</span>' + esc(c[1]) + '</li>'; }).join('');
  }
  document.getElementById('pe-indexable').addEventListener('change', function () {
    var r = form.robots;
    r.value = this.checked ? 'index,follow' : (r.value === 'noindex,nofollow' ? 'noindex,nofollow' : 'noindex,follow');
    tick();
  });
  document.getElementById('pe-og-pick').addEventListener('click', function () {
    if (typeof openMediaModal !== 'function') return;
    openMediaModal(function (url) { form.og_image.value = typeof url === 'object' && url ? (url.url || url.path || '') : url; tick(); }, 'image');
  });
  document.getElementById('pe-og-hero').addEventListener('click', function () {
    var h = heroImage();
    if (!h) { window.alert('Aucune image trouvée dans les blocs de la page.'); return; }
    form.og_image.value = h; tick();
  });
  document.getElementById('pe-og-clear').addEventListener('click', function () { form.og_image.value = ''; tick(); });

  // Libellé du bouton principal selon le statut choisi
  var mainBtn = form.querySelector('.pe-actions .btn:not(.btn-secondary)');
  if (form.dataset.live === '1' && mainBtn) {
    form.status.addEventListener('change', function () { mainBtn.textContent = this.value === 'published' ? 'Publier les modifications' : 'Enregistrer hors ligne'; });
  }

  /* ---------- « Voir l'aperçu » : nouvel onglet ---------- */
  document.getElementById('pe-open-preview').addEventListener('click', function () {
    var p = payload(), body = new URLSearchParams();
    body.set('csrf_token', csrf);
    ['content', 'title', 'template', 'slug', 'meta_title', 'meta_description', 'og_image'].forEach(function (k) { body.set(k, p[k]); });
    var w = window.open('', '_blank');
    fetch('/admin/pages/preview', { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
      if (!w) return;
      var banner = '<div style="position:fixed;bottom:16px;left:50%;transform:translateX(-50%);z-index:2147483647;background:#1B2A4A;color:#F7F4EC;font:500 14px Jost,system-ui,sans-serif;padding:10px 16px;border-radius:999px;box-shadow:0 8px 24px rgba(0,0,0,.25)">Aperçu : modifications pas encore enregistrées</div>';
      w.document.open(); w.document.write(html.replace(/<\/body>/i, banner + '</body>')); w.document.close();
    });
  });

  /* ---------- Démarrage ---------- */
  // Les blocs d'admin.js démarrent repliés ; dans l'éditeur, seul le bloc sélectionné est visible.
  showTab(location.hash === '#seo' ? 'seo' : 'content');
  fitFrames();
  renderOutline();
  tick(true);
})();
