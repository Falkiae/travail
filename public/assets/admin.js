/* ============================================================
   Keepnew Admin JS — Vanilla, no dependencies
   ============================================================ */

'use strict';

/* ── Slugify ── */
function slugify(str) {
  return str.toLowerCase()
    .normalize('NFD').replace(/[̀-ͯ]/g, '')
    .replace(/[^a-z0-9\s-]/g, '')
    .trim().replace(/\s+/g, '-')
    .replace(/-+/g, '-');
}

/* ── Auto-slug from title ── */
(function initSlugAuto() {
  const titleInput = document.getElementById('title');
  const slugInput  = document.getElementById('slug');
  if (!titleInput || !slugInput) return;

  let slugManuallyEdited = slugInput.value.length > 0 && (slugInput.dataset.existing === '1');

  slugInput.addEventListener('input', () => {
    slugManuallyEdited = slugInput.value.length > 0;
  });

  titleInput.addEventListener('input', () => {
    if (!slugManuallyEdited) {
      slugInput.value = slugify(titleInput.value);
    }
  });

  // Unlock slug button
  const unlockBtn = document.getElementById('slug-unlock');
  if (unlockBtn) {
    unlockBtn.addEventListener('click', () => {
      slugInput.removeAttribute('readonly');
      slugInput.focus();
      slugManuallyEdited = true;
    });
  }
})();

/* ── Character counters ── */
(function initCharCounters() {
  document.querySelectorAll('[data-maxlength]').forEach(input => {
    const max = parseInt(input.dataset.maxlength, 10);
    const counter = document.createElement('div');
    counter.className = 'char-counter';
    input.parentNode.appendChild(counter);

    function update() {
      const len = input.value.length;
      counter.textContent = len + ' / ' + max;
      counter.className = 'char-counter';
      if (len > max) counter.classList.add('char-counter--danger');
      else if (len > max * 0.8) counter.classList.add('char-counter--warning');
    }

    input.addEventListener('input', update);
    update();
  });
})();

/* ============================================================
   Block Editor
   ============================================================ */

const KN_ICONS = [
  'sofa','armchair','bed','car','truck','home','factory','sparkles','wrench',
  'spray','droplets','wind','leaf','calendar','clock','check','check-big',
  'star','shield','award','heart','zap','pin','phone','arrow',
];

const BLOCK_TYPES = {
  heading:   'Titre',
  text:      'Texte',
  image:     'Image',
  cta:       'Bouton CTA',
  html:      'HTML libre',
  video:     'Vidéo',
  file:      'Fichier',
  accordion: 'FAQ',
  quote:     'Citation',
  'hero':      'Hero',
  'services':  'Grille services',
  'two-col':   'Deux colonnes',
  'how':       'Comment ça marche',
  'booking-steps': 'Réservation en ligne (étapes + espace RDV)',
  'domicile-atelier': 'Domicile ou atelier (services + atelier de Visé)',
  'reviews':   'Avis clients',
  'zone':      'Zone d\'intervention',
  'cta-final':    'CTA final',
  'pricing':      'Grille de tarifs',
  'before-after': 'Avant / Apres',
  'logos':        'Logos partenaires',
  'seo-content':  'Contenu SEO',
  'domicile-vs-atelier': 'Domicile vs Atelier',
  'sofa-simulator':      'Simulateur canapé (retiré)',
  'prestation':          'Prestation détaillée',
  'blog-latest':         'Derniers articles',
  'vehicle-pricing':     'Tarifs véhicules (adaptatif)',
  'contact':             'Contact / Devis sur mesure',
  'terrace-calculator':  'Calculateur terrasse',
  'fleet-calculator':    'Calculateur flotte (abonnement)',
  'plan-cards':          'Cartes d\'abonnement',
  'price-table':         'Tableau de tarifs',
  'car-advisor':         'Simulateur auto (conseil & prix)',
  'price-nav':           'Navigation tarifs (sommaire)',
  'price-finder':        'Grille de tarifs complète (recherche + fiches)',
  'rug-simulator':       'Simulateur tapis (prix & enlèvement)',
  'rug-sizes':           'Tapis : prix des tailles courantes',
  'list-cards':          'Cartes avec liste (formules, lieux)',
  'price-range':         'Fourchette de prix (sur devis)',
  'zone-photo':          'Zone par zone (photo à repères)',
  'moments':             'Les bons moments',
  'text-links':          'Texte + liens vers d\'autres pages',
};

/* Présélections du formulaire de devis camping-car (mêmes valeurs que knDevisPicks() côté PHP) */
const KN_DEVIS_PICKS = [['', 'Aucune'],
  ['cv_type:Camping-car', 'Véhicule : Camping-car'], ['cv_type:Caravane', 'Véhicule : Caravane'], ['cv_type:Van aménagé', 'Véhicule : Van aménagé'],
  ['cv_service:Extérieur', 'À nettoyer : Extérieur'], ['cv_service:Intérieur', 'À nettoyer : Intérieur'], ['cv_service:Complet', 'À nettoyer : Complet']];

let dragSrcEl = null;

function buildBlockForm(type, data) {
  data = data || {};
  const d = document.createElement('div');
  d.className = 'block-body';

  function fg(label, html) {
    return '<div class="form-group"><label>' + label + '</label>' + html + '</div>';
  }
  function inp(name, val, placeholder) {
    val = val || '';
    placeholder = placeholder || '';
    return '<input type="text" data-field="' + name + '" value="' + esc(val) + '" placeholder="' + esc(placeholder) + '">';
  }
  function iconInp(name, val, placeholder) {
    val = val || '';
    return '<div class="input-row icon-field">'
      + '<input type="text" list="kn-icon-list" data-field="' + name + '" value="' + esc(val) + '" placeholder="' + esc(placeholder || 'canape') + '" style="flex:1">'
      + '<button type="button" class="btn btn-secondary btn-sm icon-pick-btn">Choisir</button>'
      + '<span class="icon-field__preview"></span>'
      + '</div>';
  }
  function ta(name, val, placeholder, rows) {
    val = val || '';
    placeholder = placeholder || '';
    rows = rows || 4;
    return '<textarea data-field="' + name + '" rows="' + rows + '" placeholder="' + esc(placeholder) + '">' + esc(val) + '</textarea>';
  }
  function sel(name, options, current) {
    current = current || '';
    let html = '<select data-field="' + name + '">';
    options.forEach(function(o) {
      html += '<option value="' + esc(o[0]) + '"' + (o[0] === current ? ' selected' : '') + '>' + esc(o[1]) + '</option>';
    });
    html += '</select>';
    return html;
  }
  function mediaBtn(targetField, labelText) {
    return '<div class="input-row">'
      + '<input type="text" data-field="' + targetField + '" value="" placeholder="/uploads/mon-image.jpg" style="flex:1">'
      + '<button type="button" class="btn btn-secondary btn-sm media-pick-btn" data-target="' + targetField + '" data-filter="image">' + labelText + '</button>'
      + '</div>';
  }

  function mediaBtnVideo(targetField, labelText) {
    return '<div class="input-row">'
      + '<input type="text" data-field="' + targetField + '" value="" placeholder="/uploads/ma-video.mp4" style="flex:1">'
      + '<button type="button" class="btn btn-secondary btn-sm media-pick-btn" data-target="' + targetField + '" data-filter="video">' + labelText + '</button>'
      + '</div>';
  }

  var BG_OPTIONS = [['white','⬜ Blanc (défaut)'],['alt','◽ Ivoire alterné (rythme de page)'],['cream','🟡 Crème éditorial'],['blue','🔷 Navy (fond signature)'],['night','⬛ Navy profond (Night Ink)'],['rose','🌸 Rose poudré (premium)']];
  function bgField(current) {
    return fg('Ambiance de fond', sel('bg', BG_OPTIONS, current || 'white'));
  }

  var LAYOUT_OPTIONS = [
    ['1-1', '½ + ½  (50/50)'],
    ['2-3', '⅖ + ⅗  (40/60)'],
    ['3-2', '⅗ + ⅖  (60/40)'],
    ['1-2', '⅓ + ⅔  (33/67)'],
    ['2-1', '⅔ + ⅓  (67/33)'],
    ['1-3', '¼ + ¾  (25/75)'],
    ['3-1', '¾ + ¼  (75/25)'],
    ['full','Pleine largeur (texte seul)'],
  ];

  function layoutField(current) {
    return fg('Disposition des colonnes', sel('layout', LAYOUT_OPTIONS, current || '1-1'));
  }

  function reviewsFilterFields(data) {
    return fg('Avis à mettre en avant <small style="font-weight:400;opacity:.6">(mots-clés dans le texte des avis Google)</small>', sel('reviews_topic', [['','Tous les avis (les plus récents)'],['canape','Canapé / fauteuil'],['matelas','Matelas'],['voiture','Voiture'],['polissage','Polissage / céramique'],['terrasse','Terrasse'],['custom','Mots-clés personnalisés']], data.reviews_topic || '')) +
      fg('Mots-clés personnalisés <small style="font-weight:400;opacity:.6">(si « personnalisés », séparés par des virgules)</small>', inp('reviews_keywords', data.reviews_keywords, 'camping-car, caravane')) +
      fg('Si trop peu d\'avis correspondent', sel('reviews_fill', [['1','Compléter avec les autres avis récents'],['0','N\'afficher que les avis correspondants']], data.reviews_fill === undefined ? '1' : String(data.reviews_fill === true ? '1' : data.reviews_fill))) +
      fg('Nombre minimum d\'avis affichés <small style="font-weight:400;opacity:.6">(complétés par les plus récents si besoin)</small>', sel('reviews_min', [['6','6 (recommandé)'],['3','3'],['10','10']], data.reviews_min || '6'));
  }

  function visibilityField(current) {
    var vis = current || ['desktop','tablet','mobile'];
    var checks = ['desktop','tablet','mobile'].map(function(v) {
      var labels = {desktop:'🖥 Desktop (>1024px)', tablet:'📱 Tablette (768–1024px)', mobile:'📱 Mobile (<768px)'};
      var checked = vis.indexOf(v) !== -1 ? ' checked' : '';
      return '<label style="display:flex;align-items:center;gap:.4rem;font-weight:normal;margin:.2rem 0;">' +
        '<input type="checkbox" data-vis="' + v + '"' + checked + '> ' + labels[v] + '</label>';
    }).join('');
    return '<div class="form-group"><label>Ancre <small style="font-weight:400;opacity:.6">(optionnel : permet un lien interne #mon-ancre vers ce bloc)</small></label>'
      + '<input type="text" data-field="anchor" value="' + esc((data && data.anchor) || '') + '" placeholder="ex. tarifs" maxlength="60"></div>'
      + '<div class="form-group"><label>Visibilité</label><div class="vis-checks">' + checks + '</div></div>';
  }

  function reverseFields(data) {
    return fg('Options mobile',
      '<label style="display:flex;align-items:center;gap:.4rem;font-weight:normal;margin:.2rem 0;">' +
      '<input type="checkbox" data-field="reverse" value="1"' + (data.reverse ? ' checked' : '') + '> Inverser l\'ordre des colonnes</label>' +
      '<label style="display:flex;align-items:center;gap:.4rem;font-weight:normal;margin:.2rem 0;">' +
      '<input type="checkbox" data-field="mobile_reverse" value="1"' + (data.mobile_reverse ? ' checked' : '') + '> Inverser sur mobile</label>' +
      '<label style="display:flex;align-items:center;gap:.4rem;font-weight:normal;margin:.2rem 0;">' +
      '<input type="checkbox" data-field="mobile_hide_visual" value="1"' + (data.mobile_hide_visual ? ' checked' : '') + '> Masquer l\'image sur mobile</label>'
    );
  }

  switch (type) {
    case 'heading':
      d.innerHTML =
        fg('Niveau', sel('level', [['h2','H2'],['h3','H3'],['h4','H4']], data.level)) +
        fg('Texte <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>',
          ta('text', data.text, 'Ex : Nettoyage de <span class="kn-tape">canapés</span> à domicile', 2) +
          '<div style="font-size:.75rem;color:#888;margin:.5rem 0 0;display:flex;flex-wrap:wrap;gap:.4rem;align-items:center">'
          + '<span>Copier :</span>'
          + '<button type="button" class="kn-copy-snippet btn btn-secondary btn-sm" data-snippet=\'&lt;span class=&quot;kn-tape&quot;&gt;mot&lt;/span&gt;\' style="font-size:.72rem;padding:.2em .55em">kn-tape <small>souligné jaune</small></button>'
          + '<button type="button" class="kn-copy-snippet btn btn-secondary btn-sm" data-snippet=\'&lt;span class=&quot;kn-highlight&quot;&gt;mot&lt;/span&gt;\' style="font-size:.72rem;padding:.2em .55em">kn-highlight <small>fond bleu</small></button>'
          + '<button type="button" class="kn-copy-snippet btn btn-secondary btn-sm" data-snippet=\'&lt;span class=&quot;kn-marker&quot;&gt;mot&lt;/span&gt;\' style="font-size:.72rem;padding:.2em .55em">kn-marker <small>surligné</small></button>'
          + '</div>') +
        fg('Paragraphe <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('body', data.body, 'Description courte sous le titre…', 3)) +
        bgField(data.bg) +
        visibilityField(data.visible);
      break;

    case 'text':
      d.innerHTML =
        fg('Contenu HTML', ta('text', data.text != null ? data.text : data.html, '<p>Votre texte…</p>', 6)) +
        bgField(data.bg) +
        visibilityField(data.visible);
      break;

    case 'image':
      d.innerHTML =
        fg('Image', mediaBtn('image_url', 'Médiathèque')) +
        fg('Alt', inp('alt', data.alt, 'Description de l\'image')) +
        fg('Légende', inp('caption', data.caption, 'Légende optionnelle')) +
        bgField(data.bg) +
        visibilityField(data.visible);
      if (data.image_url || data.src) {
        var f = d.querySelector('[data-field="image_url"]');
        if (f) f.value = data.image_url || data.src || '';
      }
      break;

    case 'cta':
      d.innerHTML =
        fg('Label', inp('label', data.label, 'Cliquez ici')) +
        fg('URL', inp('url', data.url, 'https://…')) +
        fg('Ouverture', sel('target', [['_self','Même onglet'],['_blank','Nouvel onglet']], data.target)) +
        fg('Style', sel('style', [['primary','Primaire'],['outline','Contour']], data.style)) +
        bgField(data.bg) +
        visibilityField(data.visible);
      break;

    case 'html':
      d.innerHTML =
        fg('HTML libre', ta('html', data.html, '<div>…</div>', 8)) +
        visibilityField(data.visible);
      break;

    case 'video':
      d.innerHTML =
        fg('URL (YouTube/Vimeo)', inp('url', data.url, 'https://www.youtube.com/watch?v=…')) +
        fg('Légende', inp('caption', data.caption, 'Légende optionnelle')) +
        visibilityField(data.visible);
      break;

    case 'file':
      d.innerHTML =
        fg('Fichier', mediaBtn('file_url', 'Médiathèque')) +
        fg('Label du lien', inp('label', data.label, 'Télécharger le document')) +
        visibilityField(data.visible);
      if (data.file_url || data.url) {
        var f = d.querySelector('[data-field="file_url"]');
        if (f) f.value = data.file_url || data.url || '';
      }
      break;

    case 'accordion':
      d.innerHTML = bgField(data.bg) +
        visibilityField(data.visible) +
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('eyebrow', data.eyebrow, 'FAQ')) +
        fg('Titre <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('h2', data.h2, 'Ex : Vos questions fréquentes')) +
        fg('Intro <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('intro', data.intro, 'Courte introduction avant les questions…', 2)) +
        fg('Présentation', sel('layout', [['', 'Centrée (défaut)'], ['split', 'Titre à gauche, questions à droite (première ouverte)']], data.layout || '')) +
        '<div class="accordion-items" data-field="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm add-accordion-item-btn" style="margin-top:.5rem">+ Ajouter un item</button>';
      // Add existing items
      (data.items || []).forEach(function(item) {
        addAccordionItem(d.querySelector('.accordion-items'), item);
      });
      d.querySelector('.add-accordion-item-btn').addEventListener('click', function() {
        addAccordionItem(d.querySelector('.accordion-items'), {});
      });
      break;

    case 'quote':
      d.innerHTML =
        fg('Citation', ta('text', data.text, 'Texte de la citation…', 3)) +
        fg('Auteur', inp('author', data.author, 'Prénom Nom')) +
        fg('Fonction / Titre', inp('role', data.role, 'CEO, Entreprise')) +
        bgField(data.bg || 'rose') +
        visibilityField(data.visible);
      break;

    case 'hero':
      d.innerHTML =
        fg('Ambiance de fond', sel('bg', [['cream','🟡 Crème éditorial (défaut)'],['white','⬜ Blanc'],['alt','◽ Ivoire alterné (rythme de page)'],['blue','🔷 Navy (fond signature)'],['night','⬛ Navy profond (Night Ink)'],['rose','🌸 Rose poudré (premium)']], data.bg || 'cream')) +
        layoutField(data.layout || '1-1') +
        reverseFields(data) +
        visibilityField(data.visible) +
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('eyebrow', data.eyebrow, 'CANAPÉ · VOITURE · MATELAS — À DOMICILE', 2)) +
        fg('H1 <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('h1', data.h1, 'Nettoyage à domicile de canapé, matelas et voitures.', 3)) +
        '<div class="form-group"><div style="display:flex;flex-wrap:wrap;gap:.5rem;padding:.6rem .75rem;background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius);font-size:.8rem">' +
          '<span style="display:block;width:100%;font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.08em;color:var(--color-muted);margin-bottom:.25rem">Surbrillances — cliquer pour insérer</span>' +
          '<button type="button" class="btn btn-sm hl-insert-btn" data-hl="hl"         style="background:transparent;border:1px solid #E4DECF;color:#1B2A4A" title=".hl — fond crème/blanc"><span style="background:linear-gradient(transparent 55%,#EFC6CB 55%,#EFC6CB 92%,transparent 92%);padding:0 .08em">.hl</span></button>' +
          '<button type="button" class="btn btn-sm hl-insert-btn" data-hl="hl-strong"  style="background:transparent;border:1px solid #E4DECF;color:#1B2A4A" title=".hl-strong — plus de punch"><span style="background:linear-gradient(transparent 55%,#E4AEB7 55%,#E4AEB7 92%,transparent 92%);padding:0 .08em">.hl-strong</span></button>' +
          '<button type="button" class="btn btn-sm hl-insert-btn" data-hl="hl-inverse" style="background:#24355C;border:1px solid #24355C;color:#F7F4EC"              title=".hl-inverse — sur fond navy"><span style="background:linear-gradient(transparent 55%,#A15D69 55%,#A15D69 92%,transparent 92%);padding:0 .08em">.hl-inverse</span></button>' +
          '<button type="button" class="btn btn-sm hl-insert-btn" data-hl="hl-on-rose" style="background:#EFC6CB;border:1px solid #E4AEB7;color:#1B2A4A"              title=".hl-on-rose — sur fond rose"><span style="background:linear-gradient(transparent 55%,#F7F4EC 55%,#F7F4EC 92%,transparent 92%);padding:0 .08em">.hl-on-rose</span></button>' +
        '</div></div>' +
        fg('Corps de texte (HTML autorisé)', ta('body', data.body, 'Keepnew nettoie vos <strong>canapés</strong>...')) +
        fg('CTA — Eyebrow', inp('cta_eyebrow', data.cta_eyebrow, 'RÉSERVATION EN LIGNE')) +
        fg('CTA — Titre', inp('cta_title', data.cta_title, 'Prendre RDV en 2 min')) +
        fg('CTA — Lien <small style="font-weight:400;opacity:.6">(vide = réservation en ligne)</small>', inp('cta_url', data.cta_url, '#contact')) +
        fg('Preuve sociale', inp('social_proof', data.social_proof, '4,9/5 · +110 avis · +400 canapés · +250 voitures')) +
        fg('Visuel — Type', sel('visual_type', [['photo','Photo (image)'],['video','Video depuis médiathèque'],['video_bg','Video en arrière-plan']], data.visual_type || 'photo')) +
        '<div data-visual-section="photo">' +
          fg('Image (depuis médiathèque)', mediaBtn('image_url', 'Choisir une image')) +
          fg('Alt texte image', inp('image_alt', data.image_alt, 'Description de l\'image')) +
          fg('Cadrage de la photo <small style="font-weight:400;opacity:.6">(la partie à garder si la photo est recoupée)</small>', sel('image_pos', [['', 'Centre (défaut)'], ['top', 'Haut'], ['bottom', 'Bas'], ['left', 'Gauche'], ['right', 'Droite'], ['bottom-left', 'Bas à gauche'], ['bottom-right', 'Bas à droite']], data.image_pos || '')) +
        '</div>' +
        '<div data-visual-section="video">' +
          fg('Vidéo (depuis médiathèque)', mediaBtnVideo('video_url', 'Choisir une vidéo')) +
          fg('Image d\'attente (poster) <small style="font-weight:400;opacity:.6">— affichée le temps que la vidéo charge</small>', mediaBtn('video_poster_url', 'Choisir une image')) +
          fg('Version WebM (optionnel) <small style="font-weight:400;opacity:.6">— plus légère, utilisée en priorité si fournie</small>', mediaBtnVideo('video_webm_url', 'Choisir une vidéo webm')) +
          fg('', '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400"><input type="checkbox" data-field="video_autoplay"> Lecture auto</label>' +
             '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400;margin-top:.25rem"><input type="checkbox" data-field="video_loop" checked> Boucle</label>' +
             '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400;margin-top:.25rem"><input type="checkbox" data-field="video_muted" checked> Muet</label>' +
             '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400;margin-top:.25rem"><input type="checkbox" data-field="video_controls"> Contrôles</label>') +
        '</div>' +
        '<div data-visual-section="video_bg">' +
          fg('Vidéo arrière-plan (depuis médiathèque)', mediaBtnVideo('video_bg_url', 'Choisir une vidéo')) +
          fg('Image d\'attente (poster) <small style="font-weight:400;opacity:.6">— affichée le temps que la vidéo charge</small>', mediaBtn('video_bg_poster_url', 'Choisir une image')) +
          fg('Version WebM (optionnel) <small style="font-weight:400;opacity:.6">— plus légère, utilisée en priorité si fournie</small>', mediaBtnVideo('video_bg_webm_url', 'Choisir une vidéo webm')) +
          '<p style="margin:.25rem 0 0;font-size:.8rem;color:var(--color-muted)">La vidéo jouera en boucle, muette, en plein fond de section.</p>' +
        '</div>' +
        '<div class="form-group"><label>Pills <small style="font-weight:400;opacity:.6">(badges sous le H1)</small></label><div class="block-repeater" data-repeater="pills"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="pills">+ Ajouter un badge</button></div>' +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Question à choix <small style="font-weight:400;opacity:.6">(page de devis camping-car : le choix est repris dans le formulaire ; vide = rien ne s\'affiche)</small></label></div>' +
        fg('Question', inp('choices_title', data.choices_title, 'Quel véhicule faut-il nettoyer ?')) +
        '<div class="form-group"><label>Choix</label><div class="block-repeater" data-repeater="choices"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="choices">+ Ajouter un choix</button></div>';
      knRepeater(d, 'choices', [{ k: 'label', l: 'Libellé', ph: 'Camping-car' }, { k: 'icon', l: 'Icône', t: 'icon' }, { k: 'pick', l: 'Coche dans le formulaire', t: 'select', o: KN_DEVIS_PICKS }], data.choices || []);
      // Pre-fill image field if already set
      if (data.image_url) {
        var heroImgField = d.querySelector('[data-field="image_url"]');
        if (heroImgField) heroImgField.value = data.image_url;
      }
      if (data.video_url) {
        var heroVidField = d.querySelector('[data-field="video_url"]');
        if (heroVidField) heroVidField.value = data.video_url;
      }
      if (data.video_bg_url) {
        var heroVidBgField = d.querySelector('[data-field="video_bg_url"]');
        if (heroVidBgField) heroVidBgField.value = data.video_bg_url;
      }
      ['video_poster_url', 'video_webm_url', 'video_bg_poster_url', 'video_bg_webm_url'].forEach(function(f) {
        if (!data[f]) return;
        var field = d.querySelector('[data-field="' + f + '"]');
        if (field) field.value = data[f];
      });
      // Restore checkboxes
      ['video_autoplay','video_loop','video_muted','video_controls'].forEach(function(f) {
        var cb = d.querySelector('[data-field="' + f + '"]');
        if (cb && data[f] !== undefined) cb.checked = !!data[f];
      });
      // Surbrillance insert buttons
      d.querySelectorAll('.hl-insert-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
          var cls = btn.dataset.hl;
          var ta  = d.querySelector('[data-field="h1"]');
          var snippet = '<span class="' + cls + '">mot</span>';
          var start = ta.selectionStart, end = ta.selectionEnd;
          var selected = ta.value.slice(start, end);
          if (selected) snippet = '<span class="' + cls + '">' + selected + '</span>';
          ta.setRangeText(snippet, start, end, 'end');
          ta.focus();
        });
      });
      // Show/hide visual sections based on visual_type
      function updateHeroVisualSections() {
        var vt = d.querySelector('[data-field="visual_type"]').value;
        d.querySelectorAll('[data-visual-section]').forEach(function(sec) {
          sec.style.display = (sec.dataset.visualSection === vt) ? '' : 'none';
        });
      }
      updateHeroVisualSections();
      d.querySelector('[data-field="visual_type"]').addEventListener('change', updateHeroVisualSections);
      // Load existing pills
      (data.pills || []).forEach(function(pill) {
        addHeroPill(d.querySelector('[data-repeater="pills"]'), pill);
      });
      d.querySelector('[data-repeater-add="pills"]').addEventListener('click', function() {
        addHeroPill(d.querySelector('[data-repeater="pills"]'), {});
      });
      break;

    case 'services':
      d.innerHTML =
        fg('Présentation', sel('layout', [['cartes','Grandes cartes avec bouton « Découvrir »'],['tuiles','Vignettes photo compactes (4 par ligne, 2 sur mobile)']], data.layout || 'cartes')) +
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(petit texte au-dessus du titre ; « - » pour le masquer)</small>', inp('eyebrow', data.eyebrow, 'NOS SERVICES')) +
        fg('Titre (H2)', inp('h2', data.h2, "Tout ce qu'on nettoie, chez vous ou à l'atelier")) +
        fg('Intro <small style="font-weight:400;opacity:.6">(optionnel, HTML autorisé)</small>', ta('intro', data.intro, 'Keepnew propose le <strong>nettoyage de canapé</strong>, de matelas et de voiture à domicile…', 3)) +
        '<div class="svc-tiles-only">'
        + '<div class="form-row">'
        +   fg('Lien après l\'intro <small style="font-weight:400;opacity:.6">(texte, vide = pas de lien)</small>', inp('link_label', data.link_label, 'Voir tous les tarifs'))
        +   fg('Adresse du lien', inp('link_url', data.link_url, '/tarifs'))
        + '</div>'
        + fg('Texte du bas <small style="font-weight:400;opacity:.6">(HTML autorisé ; vide = « Un doute… Appelez-nous » avec le téléphone du site ; « - » pour masquer)</small>', ta('foot_text', data.foot_text, "Un doute sur le service qu'il vous faut ? Appelez-nous au <strong>…</strong>.", 2))
        + '<div class="form-row">'
        +   fg('Bouton du bas <small style="font-weight:400;opacity:.6">(« - » pour masquer)</small>', inp('cta_label', data.cta_label, 'Prendre RDV en 2 min'))
        +   fg('Adresse du bouton <small style="font-weight:400;opacity:.6">(vide = prise de RDV)</small>', inp('cta_url', data.cta_url, ''))
        + '</div>'
        + '</div>' +
        bgField(data.bg) +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Services <small style="font-weight:400;opacity:.6">(↑ ↓ pour changer l\'ordre ; sans photo, la vignette affiche l\'icône)</small></label><div class="block-repeater" data-repeater="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items">+ Ajouter un service</button></div>';
      (data.items || []).forEach(function(item) {
        addServiceItem(d.querySelector('[data-repeater="items"]'), item);
      });
      d.querySelector('[data-repeater-add="items"]').addEventListener('click', function() {
        addServiceItem(d.querySelector('[data-repeater="items"]'), {});
      });
      (function () {
        var layoutSel = d.querySelector('[data-field="layout"]');
        var sync = function () { d.classList.toggle('svc-is-tiles', layoutSel.value === 'tuiles'); };
        layoutSel.addEventListener('change', sync); sync();
      })();
      break;

    case 'prestation':
      d.innerHTML =
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('eyebrow', data.eyebrow, 'CE QUI EST INCLUS')) +
        fg('H2 <small style="font-weight:400;opacity:.6">(HTML autorisé — surbrillance possible)</small>',
          ta('h2', data.h2, 'Ex : Tout est <span class="hl">compris</span> dans la prestation.', 2)) +
        fg('Intro <small style="font-weight:400;opacity:.6">(optionnel, HTML autorisé)</small>',
          ta('intro', data.intro, 'Une phrase qui pose le cadre de la prestation…', 3)) +
        bgField(data.bg) +
        layoutField(data.layout || '2-3') +
        visibilityField(data.visible) +
        '<hr style="margin:1.5rem 0;border:none;border-top:1px solid #e5e7eb">' +
        '<div class="form-group"><label>Bandeau info <small style="font-weight:400;opacity:.6">(durée, garantie, produits…)</small></label>'
        + '<div class="block-repeater" data-repeater="metas"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="metas">+ Ajouter une info</button></div>' +
        '<hr style="margin:1.5rem 0;border:none;border-top:1px solid #e5e7eb">' +
        fg('Titre de la liste <small style="font-weight:400;opacity:.6">(optionnel)</small>',
          inp('list_title', data.list_title, 'Ce que comprend la prestation')) +
        fg('Colonnes de la liste', sel('columns', [['1','1 colonne (liste dense)'],['2','2 colonnes'],['3','3 colonnes']], data.columns || '2')) +
        '<div class="form-group"><label>Points inclus</label><div class="block-repeater" data-repeater="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items">+ Ajouter un point</button></div>' +
        fg('Note bas de liste <small style="font-weight:400;opacity:.6">(optionnel)</small>',
          ta('note', data.note, 'Ex : Devis gratuit, sans engagement. Satisfait ou on revient.', 2)) +
        '<hr style="margin:1.5rem 0;border:none;border-top:1px solid #e5e7eb">' +
        fg('Image <small style="font-weight:400;opacity:.6">(optionnel — la liste passe pleine largeur si vide)</small>',
          mediaBtn('image_url', 'Médiathèque')) +
        fg('Alt de l\'image', inp('image_alt', data.image_alt, 'Nettoyage d\'un canapé en tissu')) +
        fg('Label CTA <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('cta_label', data.cta_label, 'Réserver ma prestation')) +
        fg('URL CTA', inp('cta_url', data.cta_url, '/reservation'));

      if (data.image_url) {
        var prestaImg = d.querySelector('[data-field="image_url"]');
        if (prestaImg) prestaImg.value = data.image_url;
      }
      (data.metas || []).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="metas"]'), 'metas', ['icon','label','value'], ['Icône','Libellé','Valeur'], item);
      });
      d.querySelector('[data-repeater-add="metas"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="metas"]'), 'metas', ['icon','label','value'], ['Icône','Libellé','Valeur'], {});
      });
      (data.items || []).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', ['title','desc'], ['Intitulé','Description (optionnel)'], item);
      });
      d.querySelector('[data-repeater-add="items"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', ['title','desc'], ['Intitulé','Description (optionnel)'], {});
      });
      break;

    case 'two-col':
      d.innerHTML =
        bgField(data.bg) +
        layoutField(data.layout || '1-1') +
        reverseFields(data) +
        visibilityField(data.visible) +
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'DEUX FAÇONS DE TRAVAILLER')) +
        fg('H2', inp('h2', data.h2, 'On vient chez vous — ou vous venez chez nous.')) +
        fg('Titre gauche', inp('left_title', data.left_title, 'À domicile')) +
        fg('Corps gauche', ta('left_body', data.left_body, 'Description…', 3)) +
        fg('Label CTA gauche <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('left_cta_label', data.left_cta_label, 'En savoir plus')) +
        fg('URL CTA gauche', inp('left_cta_url', data.left_cta_url, '/contact')) +
        fg('Titre droite', inp('right_title', data.right_title, 'Atelier à Visé')) +
        fg('Corps droite', ta('right_body', data.right_body, 'Description…', 3)) +
        fg('Image (colonne droite)', mediaBtn('image_url', 'Choisir une image')) +
        fg('Alt texte image', inp('image_alt', data.image_alt, 'Description de l\'image'));
      if (data.image_url) {
        var f = d.querySelector('[data-field="image_url"]');
        if (f) f.value = data.image_url;
      }
      break;

    case 'how':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'RÉSERVATION EN LIGNE')) +
        fg('H2', inp('h2', data.h2, 'Réservez votre nettoyage à domicile en 2 minutes')) +
        fg('Introduction <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('intro', data.intro, 'Une phrase sous le titre', 2)) +
        bgField(data.bg || 'alt') +
        fg('Colonnes (ordinateur)', sel('columns', [['3','3 colonnes (défaut)'],['4','4 colonnes (pour 4 étapes)']], data.columns || '3')) +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Étapes</label><div class="block-repeater" data-repeater="steps"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="steps">+ Ajouter une étape</button></div>'
        + '<fieldset class="form-group" style="border:1px solid var(--adm-border,#e4decf);border-radius:10px;padding:.75rem 1rem">'
        + '<legend style="padding:0 .35rem;font-weight:600">Carte de suivi <small style="font-weight:400;opacity:.6">(optionnelle : laissez le titre vide pour la masquer)</small></legend>'
        + fg('Titre de la carte', inp('track_title', data.track_title, 'Votre lien de suivi'))
        + fg('Texte de la carte', ta('track_body', data.track_body, 'Sans compte ni mot de passe…', 2))
        + fg('Étape mise en avant dans l\'exemple (numéro)', inp('track_current', data.track_current, '3'))
        + '<div class="form-group"><label>Points de progression</label><div class="block-repeater" data-repeater="track_points"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="track_points">+ Ajouter un point</button></div>'
        + '</fieldset>';
      (data.steps || []).forEach(function(item) {
        addHowStepItem(d.querySelector('[data-repeater="steps"]'), item);
      });
      d.querySelector('[data-repeater-add="steps"]').addEventListener('click', function() {
        addHowStepItem(d.querySelector('[data-repeater="steps"]'), {});
      });
      (data.track_points || []).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="track_points"]'), 'track_points', ['label','sub'], ['Libellé','Précision (optionnel)'], item);
      });
      d.querySelector('[data-repeater-add="track_points"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="track_points"]'), 'track_points', ['label','sub'], ['Libellé','Précision (optionnel)'], {});
      });
      break;

    case 'booking-steps':
      d.innerHTML =
        '<p style="color:var(--color-muted);font-size:.85em;margin:0 0 .75rem">Tous les champs sont facultatifs : vide = texte de la maquette. Tapez « - » pour masquer un élément (sur-titre, mention chrono, bandeau espace RDV, badge, phrase téléphone).</p>' +
        fg('Sur-titre', inp('eyebrow', data.eyebrow, 'Réservation en ligne')) +
        fg('Titre H2 <small style="font-weight:400;opacity:.6">(un seul H2 : mettez-y votre mot-clé principal)</small>', inp('h2', data.h2, 'Réservez votre nettoyage en 2 minutes')) +
        fg('Introduction', ta('intro', data.intro, 'Vous voyez le prix avant de réserver…', 2)) +
        fg('Mention chrono', inp('chrono', data.chrono, '3 étapes, environ 2 minutes, sans créer de compte')) +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Étapes <small style="font-weight:400;opacity:.6">(2 à 4 ; capture d\'écran au format téléphone)</small></label><div class="block-repeater" data-repeater="steps"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="steps">+ Ajouter une étape</button></div>'
        + '<fieldset class="form-group" style="border:1px solid var(--adm-border,#e4decf);border-radius:10px;padding:.75rem 1rem">'
        + '<legend style="padding:0 .35rem;font-weight:600">Bandeau « espace rendez-vous » <small style="font-weight:400;opacity:.6">(titre « - » pour le masquer)</small></legend>'
        + fg('Titre', inp('space_title', data.space_title, 'Ensuite, tout se passe dans votre espace rendez-vous'))
        + fg('Texte', ta('space_body', data.space_body, 'Dès la confirmation, vous recevez…', 2))
        + fg('Capture de l\'espace rendez-vous <small style="font-weight:400;opacity:.6">(vide = capture fournie)</small>', mediaBtn('space_image', 'Médiathèque'))
        + fg('Texte alternatif de la capture <small style="font-weight:400;opacity:.6">(SEO et accessibilité)</small>', inp('space_image_alt', data.space_image_alt, 'Espace rendez-vous Keepnew : date, adresse…'))
        + '<div class="form-group"><label>Avantages</label><div class="block-repeater" data-repeater="space_feats"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="space_feats">+ Ajouter un avantage</button></div>'
        + fg('Badge', inp('space_badge', data.space_badge, 'Pas de compte, pas de mot de passe : un seul lien privé'))
        + '</fieldset>'
        + '<div class="form-group"><label>Garanties <small style="font-weight:400;opacity:.6">(4 conseillées)</small></label><div class="block-repeater" data-repeater="trust"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="trust">+ Ajouter une garantie</button></div>'
        + fg('Texte du bouton', inp('cta_label', data.cta_label, 'Réserver mon nettoyage'))
        + fg('Lien du bouton <small style="font-weight:400;opacity:.6">(vide = lien de réservation des réglages)</small>', inp('cta_url', data.cta_url, ''))
        + fg('Phrase avant le téléphone', inp('phone_label', data.phone_label, 'Vous préférez parler à quelqu\'un ?'))
        + fg('Téléphone <small style="font-weight:400;opacity:.6">(vide = téléphone du pied de page)</small>', inp('phone', data.phone, ''))
        + '<fieldset class="form-group" style="border:1px solid var(--adm-border,#e4decf);border-radius:10px;padding:.75rem 1rem">'
        + '<legend style="padding:0 .35rem;font-weight:600">Référencement</legend>'
        + '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400"><input type="checkbox" data-field="seo_howto" value="1"' + (data.seo_howto === false || data.seo_howto === '0' ? '' : ' checked') + '> Décrire ces étapes aux moteurs de recherche (données structurées HowTo)</label>'
        + fg('Durée annoncée (minutes)', inp('seo_minutes', data.seo_minutes, '2'))
        + '</fieldset>';
      (function () {
        var img = d.querySelector('[data-field="space_image"]'); if (img) img.value = data.space_image || '';
        var defs = {
          steps: [
            { title: 'Où ?', desc: "Chez vous ou à l'atelier de Visé : indiquez simplement votre code postal.", tag_icon: 'home', tag: 'Déplacement offert', image_url: '/public/assets/img/reservation/lieu.webp', image_alt: 'Formulaire Keepnew, étape 1 : choix du lieu et du code postal' },
            { title: 'Quoi ?', desc: "Choisissez votre canapé, matelas, véhicule ou tapis. Le prix s'affiche aussitôt.", tag_icon: 'tag', tag: 'Prix ferme, sans surprise', image_url: '/public/assets/img/reservation/prestation.webp', image_alt: 'Formulaire Keepnew, étape 2 : modèle de canapé et prix ferme' },
            { title: 'Quand ?', desc: "Les créneaux libres s'affichent en direct. Vous choisissez le jour et l'heure.", tag_icon: 'sms', tag: 'SMS quand le technicien part', image_url: '/public/assets/img/reservation/creneau.webp', image_alt: 'Formulaire Keepnew, étape 3 : calendrier et créneau disponible' }
          ],
          space_feats: [
            { icon: 'calendar', title: 'Changer la date', sub: 'Un autre créneau en quelques clics' },
            { icon: 'agenda', title: 'Ajouter à votre agenda', sub: 'Google, Apple ou Outlook' },
            { icon: 'sms', title: 'Être prévenu', sub: 'Rappel la veille, SMS au départ du technicien' },
            { icon: 'list', title: 'Votre récapitulatif', sub: 'Prestations, adresse et prix ferme' }
          ],
          trust: [
            { icon: 'clock', title: '2 minutes', sub: 'Sans compte à créer' },
            { icon: 'tag', title: 'Prix ferme', sub: 'Aucun supplément sur place' },
            { icon: 'card', title: 'Payez après', sub: 'Cash, QR code ou virement' },
            { icon: 'home', title: 'Déplacement offert', sub: 'Aucun frais kilométrique' }
          ]
        };
        ['steps', 'space_feats', 'trust'].forEach(function (k) {
          var box = d.querySelector('[data-repeater="' + k + '"]');
          (Array.isArray(data[k]) && data[k].length ? data[k] : defs[k]).forEach(function (item) { addBsRow(box, k, item); });
          d.querySelector('[data-repeater-add="' + k + '"]').addEventListener('click', function () { addBsRow(box, k, {}); });
        });
      })();
      break;

    case 'domicile-atelier':
      d.innerHTML =
        '<p style="color:var(--color-muted);font-size:.85em;margin:0 0 .75rem">Tous les champs sont facultatifs : vide = texte de la maquette. Tapez « - » pour masquer un élément (sur-titre, étiquette, conseil, bouton, phrase téléphone…). Une ligne de service sans lien s\'affiche sans être cliquable.</p>' +
        fg('Sur-titre', inp('eyebrow', data.eyebrow, 'À domicile ou en atelier')) +
        fg('Titre H2', inp('h2', data.h2, 'On vient chez vous, ou vous venez à notre atelier de Visé')) +
        fg('Introduction', ta('intro', data.intro, 'Même équipe, mêmes produits, même prix ferme…', 2)) +
        bgField(data.bg || 'rose') +
        visibilityField(data.visible)
        + '<fieldset class="form-group" style="border:1px solid var(--adm-border,#e4decf);border-radius:10px;padding:.75rem 1rem">'
        + '<legend style="padding:0 .35rem;font-weight:600">Carte « À domicile »</legend>'
        + fg('Titre', inp('home_title', data.home_title, 'À domicile'))
        + fg('Sous-titre', inp('home_sub', data.home_sub, 'Chez vous, au bureau ou sur le parking de votre entreprise'))
        + '<div class="input-row" style="gap:.5rem">' + fg('Étiquette 1', inp('home_flag1', data.home_flag1, 'Déplacement offert')) + fg('Étiquette 2', inp('home_flag2', data.home_flag2, 'Nous apportons tout le matériel')) + '</div>'
        + fg('Intitulé de la liste', inp('home_label', data.home_label, 'Ce que nous nettoyons chez vous'))
        + '<div class="form-group"><label>Services à domicile</label><div class="block-repeater" data-repeater="home_services"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="home_services">+ Ajouter un service</button></div>'
        + fg('Conseil', ta('home_tip', data.home_tip, 'Pour un véhicule, prévoyez simplement un accès à l\'eau…', 2))
        + '<div class="input-row" style="gap:.5rem">' + fg('Texte du bouton', inp('home_cta_label', data.home_cta_label, 'Réserver à domicile')) + fg('Lien <small style="font-weight:400;opacity:.6">(vide = réservation)</small>', inp('home_cta_url', data.home_cta_url, '')) + '</div>'
        + '</fieldset>'
        + '<fieldset class="form-group" style="border:1px solid var(--adm-border,#e4decf);border-radius:10px;padding:.75rem 1rem">'
        + '<legend style="padding:0 .35rem;font-weight:600">Carte « Atelier »</legend>'
        + fg('Titre', inp('ws_title', data.ws_title, 'Atelier de Visé'))
        + fg('Sous-titre', inp('ws_sub', data.ws_sub, 'Pour les traitements qui demandent notre équipement'))
        + '<div class="input-row" style="gap:.5rem">' + fg('Étiquette 1', inp('ws_flag1', data.ws_flag1, 'Uniquement sur rendez-vous')) + fg('Étiquette 2', inp('ws_flag2', data.ws_flag2, 'Moins cher qu\'à domicile')) + '</div>'
        + fg('Rue et numéro', inp('ws_street', data.ws_street, 'Rue des Cyclistes Frontières 24'))
        + '<div class="input-row" style="gap:.5rem">' + fg('Code postal et ville', inp('ws_city', data.ws_city, '4600 Visé')) + fg('Région', inp('ws_region', data.ws_region, 'Province de Liège')) + '</div>'
        + fg('Lien Itinéraire <small style="font-weight:400;opacity:.6">(lien « Partager » de Google Maps ; vide = fiche Keepnew à Visé)</small>', inp('ws_maps_url', data.ws_maps_url, ''))
        + fg('Carte Google intégrée <small style="font-weight:400;opacity:.6">(facultatif : dans Google Maps, Partager → Intégrer une carte, collez le code ; vide = carte de « Keepnew » à cette adresse)</small>', inp('ws_map_embed', data.ws_map_embed, '<iframe src="https://www.google.com/maps/embed?pb=…"'))
        + '<div class="input-row" style="gap:.5rem">' + fg('Nom sur le plan', inp('map_label', data.map_label, 'Atelier Keepnew')) + fg('Rivière sur le plan', inp('map_river', data.map_river, 'Meuse')) + '</div>'
        + fg('Intitulé de la liste', inp('ws_label', data.ws_label, 'Ce que nous faisons à l\'atelier'))
        + '<div class="form-group"><label>Services à l\'atelier</label><div class="block-repeater" data-repeater="ws_services"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="ws_services">+ Ajouter un service</button></div>'
        + '<div class="form-group"><label>Atouts de l\'atelier <small style="font-weight:400;opacity:.6">(début en gras + suite)</small></label><div class="block-repeater" data-repeater="ws_perks"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="ws_perks">+ Ajouter un atout</button></div>'
        + '<div class="input-row" style="gap:.5rem">' + fg('Texte du bouton', inp('ws_cta_label', data.ws_cta_label, 'Réserver à l\'atelier')) + fg('Lien <small style="font-weight:400;opacity:.6">(vide = réservation)</small>', inp('ws_cta_url', data.ws_cta_url, '')) + '</div>'
        + '</fieldset>'
        + fg('Phrase avant le téléphone', inp('phone_label', data.phone_label, 'Vous hésitez entre les deux ? Appelez-nous au'))
        + '<div class="input-row" style="gap:.5rem">' + fg('Téléphone <small style="font-weight:400;opacity:.6">(vide = pied de page)</small>', inp('phone', data.phone, '')) + fg('Fin de phrase', inp('phone_after', data.phone_after, ', on vous conseille.')) + '</div>';
      (function () {
        var defs = {
          home_services: [
            { icon: 'sofa', title: 'Canapés & fauteuils', sub: 'Tissu, cuir, velours', badge: '', url: '' },
            { icon: 'bed', title: 'Matelas', sub: 'Anti-acariens, taches', badge: '', url: '' },
            { icon: 'car', title: 'Voitures', sub: 'Intérieur & extérieur', badge: '', url: '/nettoyage-voiture-interieur-exterieur' },
            { icon: 'rug', title: 'Tapis', sub: 'Enlevé et ramené chez vous', badge: '', url: '/nettoyage-tapis' },
            { icon: 'terrace', title: 'Terrasses', sub: 'Haute pression, anti-mousse', badge: 'Sur devis', url: '/nettoyage-terrasse' },
            { icon: 'van', title: 'Camping-cars & caravanes', sub: 'Intérieur et extérieur', badge: 'Sur devis', url: '/nettoyage-camping-car-et-caravane' },
            { icon: 'fleet', title: "Flottes d'entreprise", sub: 'Sur votre parking, abonnement', badge: 'Sur devis', url: '/offre-professionnelle-de-nettoyage-voiture-entreprises-independants' }
          ],
          ws_services: [
            { icon: 'car', title: 'Voitures', sub: "Jusqu'à 25 € de moins", badge: '', url: '/nettoyage-voiture-interieur-exterieur' },
            { icon: 'spark', title: 'Polissage & céramique', sub: 'Uniquement en atelier', badge: 'Sur devis', url: '/polissage-voiture-liege' },
            { icon: 'van', title: 'Camping-cars & caravanes', sub: 'Intérieur et extérieur', badge: 'Sur devis', url: '/nettoyage-camping-car-et-caravane' },
            { icon: 'rug', title: 'Tapis', sub: 'Vous le déposez et le reprenez', badge: '−20 €', url: '/nettoyage-tapis' }
          ],
          ws_perks: [
            { icon: 'coffee', title: "Espace d'attente", text: 'pour travailler ou vous détendre pendant le nettoyage.' },
            { icon: 'cal', title: "Pas d'accueil sans rendez-vous :", text: "réservez votre créneau en ligne, quelqu'un vous attend." }
          ]
        };
        ['home_services', 'ws_services', 'ws_perks'].forEach(function (k) {
          var box = d.querySelector('[data-repeater="' + k + '"]');
          (Array.isArray(data[k]) ? data[k] : defs[k]).forEach(function (item) { addLxRow(box, k, item); });
          d.querySelector('[data-repeater-add="' + k + '"]').addEventListener('click', function () { addLxRow(box, k, {}); });
        });
      })();
      break;

    case 'reviews':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'ILS NOUS FONT CONFIANCE')) +
        fg('H2', inp('h2', data.h2, '4,9/5 · +110 avis · +400 canapés nettoyés')) +
        reviewsFilterFields(data) +
        bgField(data.bg) +
        visibilityField(data.visible) +
        '<p style="color:var(--color-muted);font-size:.85em;margin:.5rem 0">Les avis sont chargés automatiquement depuis Google (jusqu\'à 10 affichés).</p>';
      break;

    case 'zone':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'OÙ ON INTERVIENT')) +
        fg('H2', inp('h2', data.h2, 'Nettoyage à domicile à Liège, Namur, Bruxelles et Luxembourg')) +
        fg('Corps', ta('body', data.desc || data.body, 'Description de la zone…', 3)) +
        bgField(data.bg || 'night') +
        fg('Carte illustrée', sel('show_map', [['1','Afficher la carte'],['0','Masquer la carte']], data.show_map || '1')) +
        fg('Cadrage de la carte', sel('map_view', [['belgique','Toute la Belgique'],['zone','Zoom sur les communes affichées']], data.map_view || 'belgique')) +
        fg('Légende des provinces', inp('legend_prov', data.legend_prov, 'Intervention à domicile dans toute la province')) +
        fg('Légende des points', inp('legend_city', data.legend_city, 'Villes repères')) +
        fg('Provinces mises en avant sur la carte <small style="font-weight:400;opacity:.6">(séparées par des virgules : liege, namur, luxembourg, hainaut, brabant-wallon, bruxelles…)</small>', inp('provinces', data.provinces, 'liege, namur, luxembourg')) +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Zones (pills) <small style="font-weight:400;opacity:.6">(les grandes villes et communes de la région sont placées automatiquement sur la carte ; latitude/longitude seulement pour une commune absente)</small></label><div class="block-repeater" data-repeater="pills"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="pills">+ Ajouter une zone</button></div>';
      (data.pills || []).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="pills"]'), 'pills', ['label','lat','lng'], ['Libellé','Latitude (option.)','Longitude (option.)'], item);
      });
      d.querySelector('[data-repeater-add="pills"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="pills"]'), 'pills', ['label','lat','lng'], ['Libellé','Latitude (option.)','Longitude (option.)'], {});
      });
      break;

    case 'cta-final':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'RÉSERVATION EN LIGNE')) +
        fg('Titre <small style="font-weight:400;opacity:.6">(HTML autorisé — surbrillance : &lt;span class="hl-inverse"&gt;…&lt;/span&gt;)</small>', ta('title', data.title, 'Qu\'attendez-vous pour <span class="hl-inverse">prendre RDV</span> ?', 2)) +
        fg('Texte sous le titre', ta('intro', data.intro, 'Rejoignez nos nombreux clients satisfaits : intervention à domicile, résultat garanti.', 2)) +
        fg('Petite ligne au-dessus du texte du bouton', inp('cta_eyebrow', data.cta_eyebrow, 'Réservation en ligne')) +
        fg('Texte du bouton de réservation', inp('cta_title', data.cta_title, 'Prendre RDV en 2 min')) +
        fg('Lien du bouton <small style="font-weight:400;opacity:.6">(vide = réservation en ligne)</small>', inp('cta_url', data.cta_url, '#contact')) +
        fg('Téléphone', inp('phone', data.phone, '+32 (0)4 55 13 84 19')) +
        fg('Présentation sans avis', sel('layout', [['', 'Centrée (défaut)'], ['side', 'Titre à gauche, bouton à droite']], data.layout || '')) +
        fg('', '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400"><input type="checkbox" data-field="show_reviews" checked> Afficher la note et deux avis Google <small style="opacity:.6">(nécessite l\'API Google configurée dans les réglages)</small></label>') +
        reviewsFilterFields(data) +
        visibilityField(data.visible);
      var ctaShowRev = d.querySelector('[data-field="show_reviews"]');
      if (ctaShowRev && data.show_reviews !== undefined) ctaShowRev.checked = !!data.show_reviews;
      break;

    case 'blog-latest':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'LE JOURNAL')) +
        fg('Titre <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('h2', data.h2, 'Conseils d\'entretien & <span class="hl">actualités</span>', 2)) +
        fg('Description', ta('intro', data.intro, 'Nos astuces d\'artisans pour prendre soin de vos canapés, matelas et véhicules.', 2)) +
        fg('Nombre d\'articles', sel('count', [['3','3 (défaut)'],['2','2'],['4','4'],['6','6']], String(data.count || '3'))) +
        fg('Texte du lien « tous les articles »', inp('cta_label', data.cta_label, 'Voir tous les articles')) +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible) +
        '<p style="color:var(--color-muted);font-size:.85em;margin:.5rem 0">Les articles affichés sont les derniers publiés du blog, automatiquement.</p>';
      break;

    case 'vehicle-pricing':
      d.innerHTML =
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('eyebrow', data.eyebrow, 'NOS TARIFS', 1)) +
        fg('Titre <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('h2', data.h2, 'Le bon prix pour <span class="hl">votre véhicule</span>', 2)) +
        fg('Paragraphe intro <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('intro', data.intro, 'Choisissez votre véhicule et le lieu : vous voyez le prix exact de chaque formule. Prix ferme et sans surprise.', 2)) +
        fg('Sélecteur', sel('selector_style', [['pills','Pastilles cliquables (recommandé)'],['select','Listes déroulantes']], data.selector_style || 'pills')) +
        fg('Libellé « véhicule »', inp('label_vehicle', data.label_vehicle, 'Mon véhicule')) +
        fg('Libellé « lieu »', inp('label_place', data.label_place, 'Lieu')) +
        fg('Petite mention sous « À domicile » <small style="font-weight:400;opacity:.6">(« - » = aucune)</small>', inp('place_note_domicile', data.place_note_domicile, 'déplacement offert')) +
        fg('Petite mention sous « À l\'atelier » <small style="font-weight:400;opacity:.6">(« - » = aucune)</small>', inp('place_note_atelier', data.place_note_atelier, 'Visé, moins cher')) +
        fg('Ligne sous le prix, vue domicile <small style="font-weight:400;opacity:.6">(« ou 65 € … » — lien qui bascule vers l\'atelier)</small>', inp('alt_atelier', data.alt_atelier, 'à l\'atelier de Visé')) +
        fg('Ligne sous le prix, vue atelier <small style="font-weight:400;opacity:.6">(« ou 95 € … » — lien qui bascule vers le domicile)</small>', inp('alt_domicile', data.alt_domicile, 'chez vous, déplacement offert')) +
        fg('Mention devant le prix <small style="font-weight:400;opacity:.6">(vide recommandé : le prix affiché est le prix exact)</small>', inp('price_prefix', data.price_prefix, '')) +
        fg('Libellé du détail déroulant', inp('detail_label', data.detail_label, 'Voir le détail')) +
        fg('Détail des prestations', sel('details_default', [['closed','Fermé par défaut'],['open_desktop','Ouvert sur ordinateur, fermé sur mobile']], data.details_default || 'closed')) +
        fg('Option ozone — titre <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('ozone_title', data.ozone_title === undefined ? 'Option ozone' : data.ozone_title, 'Option ozone')) +
        fg('Option ozone — texte <small style="font-weight:400;opacity:.6">(vide = bandeau masqué)</small>', ta('ozone_text', data.ozone_text === undefined ? 'Supprime les odeurs tenaces (tabac, animaux, humidité). S\'ajoute à toutes les formules, au moment de la réservation.' : data.ozone_text, '', 2)) +
        fg('Option ozone — prix <small style="font-weight:400;opacity:.6">(étiquette à droite, ex. « + 60 € » ; vide = masquée)</small>', inp('ozone_price', data.ozone_price, '+ 60 €')) +
        fg('Garanties sous les formules <small style="font-weight:400;opacity:.6">(une par ligne ; « - » = aucune)</small>', ta('trust', data.trust === undefined ? 'Prix ferme et sans surprise\nPaiement après la prestation\nDéplacement offert à domicile' : data.trust, 'Prix ferme et sans surprise\nPaiement après la prestation\nDéplacement offert à domicile', 3)) +
        fg('Mention sous la grille <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('note', data.note, 'Ex : Prix TVAC. Supplément possible selon l\'état du véhicule.', 2)) +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Formules <small style="font-weight:400;opacity:.6">(un prix par type de véhicule et par lieu ; vide = « Sur devis »)</small></label><div class="block-repeater" data-repeater="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items">+ Ajouter une formule</button> '
        + '<button type="button" class="btn btn-secondary btn-sm" data-vp-apply>Appliquer la répartition par zone proposée</button>'
        + '<p style="color:var(--color-muted);font-size:.8rem;margin:.4rem 0 0">Remplit les résumés et détails par zone des formules existantes (même titre, sinon même position) sans toucher aux prix.</p></div>';
      (data.items === undefined ? VEHICLE_PRICING_DEFAULTS : data.items).forEach(function(item) {
        addVehiclePriceItem(d.querySelector('[data-repeater="items"]'), item);
      });
      d.querySelector('[data-repeater-add="items"]').addEventListener('click', function() {
        addVehiclePriceItem(d.querySelector('[data-repeater="items"]'), {});
      });
      d.querySelector('[data-vp-apply]').addEventListener('click', function() {
        if (!confirm('Remplacer les résumés et détails par zone des formules par la répartition proposée ? Les prix ne sont pas modifiés.')) return;
        var box = d.querySelector('[data-repeater="items"]');
        var norm = function(t) { return String(t || '').trim().toLowerCase(); };
        var rows = Array.prototype.slice.call(box.querySelectorAll('.block-repeater-row'));
        var used = [];
        var titleOf = function(r) { return norm(r.querySelector('[data-rfield="title"]').value); };
        // 1) correspondance par titre ; 2) à défaut, par position (si la ligne n'est pas déjà prise)
        var targets = VEHICLE_PRICING_DEFAULTS.map(function(def) {
          var m = rows.filter(function(r) { return used.indexOf(r) === -1 && titleOf(r) === norm(def.title); })[0];
          if (m) used.push(m);
          return m || null;
        });
        VEHICLE_PRICING_DEFAULTS.forEach(function(def, i) {
          var row = targets[i] || (rows[i] && used.indexOf(rows[i]) === -1 ? rows[i] : null);
          if (row) used.push(row);
          if (!row) { addVehiclePriceItem(box, def); return; }
          Object.keys(def).forEach(function(k) {
            if (!/^(sum|det)_/.test(k) && k !== 'badge' && k !== 'desc' && k !== 'note' && k !== 'base' && k !== 'base_scope') return;
            var f = row.querySelector('[data-rfield="' + k + '"]');
            if (!f) return;
            if (f.tagName === 'SELECT' && !Array.prototype.some.call(f.options, function(o) { return o.value === def[k]; })) {
              f.insertAdjacentHTML('beforeend', '<option value="' + esc(def[k]) + '">' + esc(def[k]) + '</option>');
            }
            f.value = def[k];
          });
          if (def.base === undefined) { var bf = row.querySelector('[data-rfield="base"]'); if (bf) bf.value = ''; }
          ['sieges','habitacle','ext','finitions'].forEach(function(z) {
            ['sum_', 'det_'].forEach(function(pre) {
              var f = row.querySelector('[data-rfield="' + pre + z + '"]');
              if (f && def[pre + z] === undefined) f.value = '';
            });
          });
        });
      });
      break;

    case 'contact':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'UNE QUESTION OU UN PROJET ?')) +
        fg('Titre <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('h2', data.h2, 'Parlons de <span class="hl">votre besoin</span>', 2)) +
        fg('Texte d\'introduction', ta('intro', data.intro, 'Le formulaire de réservation ne correspond pas tout à fait à votre situation ? …', 3)) +
        '<div class="form-group"><label>Points rassurants <small style="font-weight:400;opacity:.6">(icône + texte)</small></label><div class="block-repeater" data-repeater="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items">+ Ajouter un point</button></div>' +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Contact direct <small style="font-weight:400;opacity:.6">(les numéros et liens se règlent dans Réglages › Contact &amp; messagerie)</small></label></div>' +
        fg('Titre de la zone', inp('channels_title', data.channels_title, 'Ou contactez-nous directement')) +
        fg('Texte de la zone <small style="font-weight:400;opacity:.6">(formulaire en 3 étapes uniquement)</small>', inp('channels_text', data.channels_text, 'Envoyez 2 ou 3 photos par WhatsApp, ou appelez-nous.')) +
        fg('Message WhatsApp prérempli', inp('whatsapp_text', data.whatsapp_text, 'Bonjour, j\'aimerais avoir des informations / un devis sur mesure.')) +
        fg('Boutons à afficher', ['whatsapp:WhatsApp','messenger:Messenger','phone:Téléphone','email:E-mail','socials:Réseaux sociaux'].map(function(o) {
          var k = o.split(':');
          return '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400;margin-top:.2rem"><input type="checkbox" data-field="show_' + k[0] + '" checked> ' + k[1] + '</label>';
        }).join('')) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Formulaire</label></div>' +
        fg('Titre du formulaire', inp('form_title', data.form_title, 'Écrivez-nous')) +
        fg('Sous-titre', inp('form_intro', data.form_intro, 'Quelques mots suffisent, nous revenons vers vous rapidement.')) +
        fg('Sujets proposés <small style="font-weight:400;opacity:.6">(un par ligne)</small>', ta('subjects', data.subjects === undefined ? 'Devis sur mesure\nUne question\nAutre' : data.subjects, '', 4)) +
        fg('Où arrivent les demandes ?', sel('send_to', [['', 'Messages du site (questions générales)'], ['quote', 'Plateforme de réservation : demande de devis libre'], ['caravan', 'Plateforme de réservation : formulaire camping-car / caravane'], ['polish', 'Plateforme de réservation : formulaire polissage (atelier)']], data.send_to || '')) +
        fg('Présentation du formulaire camping-car', sel('form_layout', [['', 'Une seule page'], ['steps', 'En 3 étapes, avec le déroulé du devis à côté']], data.form_layout || '')) +
        '<div class="form-group"><label>Déroulé du devis <small style="font-weight:400;opacity:.6">(formulaire en 3 étapes : remplace l\'introduction et les points rassurants)</small></label><div class="block-repeater" data-repeater="how_steps"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="how_steps">+ Ajouter une étape</button></div>' +
        fg('Options camping-car <small style="font-weight:400;opacity:.6">(formulaire camping-car uniquement ; une par ligne, « Libellé | précision » ; vide = pas de rubrique Options)</small>', ta('caravan_options', data.caravan_options, 'Toit\nDémoussage\nProtection | cire ou céramique', 4)) +
        fg('Intitulé de la demande sur la plateforme <small style="font-weight:400;opacity:.6">(demande de devis libre ; ex. « Polissage carrosserie » ; vide = sujet choisi par le client)</small>', inp('quote_title', data.quote_title, 'Polissage carrosserie')) +
        fg('', '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400"><input type="checkbox" data-field="allow_photos"' + (data.allow_photos ? ' checked' : '') + '> Permettre d\'ajouter des photos (demandes de devis vers la plateforme)</label>') +
        fg('Texte du bouton', inp('submit_label', data.submit_label, 'Envoyer mon message')) +
        fg('Mention rassurante sous le bouton', inp('note', data.note, 'Réponse personnelle sous 24 h ouvrées. Vos données ne servent qu\'à répondre à votre demande.')) +
        fg('Texte de la case de consentement', inp('consent_text', data.consent_text, 'J\'accepte que mes données soient utilisées pour répondre à ma demande.')) +
        fg('Lien de confidentialité — libellé', inp('privacy_label', data.privacy_label, 'Politique de confidentialité')) +
        fg('Lien de confidentialité — URL <small style="font-weight:400;opacity:.6">(vide = politique de cookies des réglages)</small>', inp('privacy_url', data.privacy_url, '/politique-de-confidentialite')) +
        fg('Message de succès — titre', inp('success_title', data.success_title, 'Message bien reçu !')) +
        fg('Message de succès — texte', ta('success_text', data.success_text, 'Merci, nous vous répondons personnellement sous 24 h ouvrées…', 2)) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Page de devis</label></div>' +
        fg('', '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400"><input type="checkbox" data-field="quote_page"' + (data.quote_page ? ' checked' : '') + '> Sur cette page, le bouton du menu et la barre du bas mènent à ce formulaire <small style="opacity:.6">(au lieu de la prise de RDV)</small></label>') +
        fg('Bouton du menu', inp('quote_nav_label', data.quote_nav_label, 'Mon devis')) +
        fg('Bouton de la barre du bas et du menu mobile', inp('quote_sticky_label', data.quote_sticky_label, 'Demander mon devis')) +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible);
      knRepeater(d, 'how_steps', [{ k: 'title', l: 'Titre', ph: 'Vous décrivez votre véhicule' }, { k: 'text', l: 'Texte', t: 'area', rows: 2 }], data.how_steps || []);
      (data.items === undefined ? [
        { icon: 'clock', text: 'Réponse sous 24 h ouvrées' },
        { icon: 'shield-check', text: 'Devis gratuit et sans engagement' },
        { icon: 'lock', text: 'Vos données restent confidentielles' }
      ] : data.items).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', ['icon','text'], ['Icône','Texte'], item);
      });
      d.querySelector('[data-repeater-add="items"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', ['icon','text'], ['Icône','Texte'], {});
      });
      ['whatsapp','messenger','phone','email','socials'].forEach(function(k) {
        var cb = d.querySelector('[data-field="show_' + k + '"]');
        if (cb && data['show_' + k] !== undefined) cb.checked = !!data['show_' + k];
      });
      break;

    case 'list-cards':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'Trois formules')) +
        fg('Titre (H2)', inp('h2', data.h2, 'Nettoyage extérieur, intérieur ou complet ?')) +
        fg('Introduction <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('intro', data.intro, '', 2)) +
        '<div class="form-group"><label>Cartes</label><div class="block-repeater" data-repeater="cards"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="cards">+ Ajouter une carte</button></div>' +
        bgField(data.bg || 'white') +
        visibilityField(data.visible);
      knRepeater(d, 'cards', [
        { k: 'title', l: 'Titre', ph: 'Complet' },
        { k: 'highlight', l: 'Mise en avant', t: 'select', o: [['', 'Non'], ['1', 'Oui (encadrée, en premier sur mobile)']] },
        { k: 'text', l: 'Texte court', t: 'area', rows: 2 },
        { k: 'lines', l: 'Liste à coches (une ligne par point)', t: 'area', rows: 3, ph: 'Toit et carrosserie\nVitres et rétroviseurs' },
        { k: 'btn_label', l: 'Bouton : texte (vide = pas de bouton)', ph: 'Devis complet' },
        { k: 'btn_url', l: 'Bouton : lien (vide = réservation)', ph: '#devis' },
        { k: 'pick', l: 'Coche dans le formulaire de devis', t: 'select', o: KN_DEVIS_PICKS },
        { k: 'foot_title', l: 'Bas de carte : titre (facultatif)', ph: 'À prévoir sur place' },
        { k: 'foot_lines', l: 'Bas de carte : une ligne par élément, « icône | texte »', t: 'area', rows: 3, ph: 'robinet | un robinet\nprise | une prise électrique\npin | adresse' }
      ], data.cards || [], { fold: 'title', name: 'Nouvelle carte' });
      break;

    case 'price-range':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'Tarif')) +
        fg('Titre (H2)', inp('h2', data.h2, 'Combien coûte le nettoyage d\'un camping-car ?')) +
        fg('Prix le plus bas (€)', inp('price_min', data.price_min, '120')) +
        fg('Prix le plus haut (€)', inp('price_max', data.price_max, '600')) +
        fg('Repère de gauche <small style="font-weight:400;opacity:.6">(sous le prix le plus bas)</small>', inp('scale_min', data.scale_min, 'Extérieur seul')) +
        fg('Repère de droite', inp('scale_max', data.scale_max, 'Complet, intérieur et extérieur')) +
        fg('Mention avec astérisque <small style="font-weight:400;opacity:.6">(l\'astérisque s\'ajoute tout seul au prix)</small>', ta('note', data.note, 'Prix théorique : chaque camping-car est différent…', 3)) +
        fg('Phrase en gras', inp('strong', data.strong, 'Ce prix est ferme, et connu avant de vous engager.')) +
        '<div class="form-group"><label>Ce qui fait varier le prix</label><div class="block-repeater" data-repeater="factors"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="factors">+ Ajouter une ligne</button></div>' +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Référencement <small style="font-weight:400;opacity:.6">(invisible sur la page, lu par Google)</small></label></div>' +
        fg('Nom du service', inp('service_name', data.service_name, 'Nettoyage de camping-car, caravane et van aménagé')) +
        fg('Description du service', ta('service_description', data.service_description, '', 2)) +
        fg('Zones desservies <small style="font-weight:400;opacity:.6">(séparées par des virgules)</small>', inp('area_served', data.area_served, 'Province de Liège, Province de Namur, Province de Luxembourg')) +
        bgField(data.bg || 'rose') +
        visibilityField(data.visible);
      knRepeater(d, 'factors', [{ k: 'title', l: 'Titre', ph: 'La taille et le type' }, { k: 'text', l: 'Texte', t: 'area', rows: 2 }], data.factors || []);
      break;

    case 'zone-photo':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'Ce qui est compris')) +
        fg('Titre (H2)', inp('h2', data.h2, 'Du toit aux banquettes, zone par zone')) +
        fg('Introduction <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('intro', data.intro, '', 2)) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Première partie</label></div>' +
        fg('Photo', mediaBtn('image_url', 'Choisir une image')) +
        fg('Description de la photo <small style="font-weight:400;opacity:.6">(référencement)</small>', inp('image_alt', data.image_alt, 'Nettoyage extérieur d\'un camping-car')) +
        fg('Titre de la liste', inp('list1_title', data.list1_title, 'Nettoyage extérieur')) +
        '<div class="form-group"><label>Zones numérotées</label><div class="zp-adm" data-zp-adm hidden><div class="zp-adm__pic"><img alt=""></div><p class="zp-adm__hint">Cliquez sur « Placer » dans une zone, puis sur la photo.</p></div>'
        + '<div class="block-repeater" data-repeater="items1"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items1">+ Ajouter une zone</button></div>' +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Deuxième partie</label></div>' +
        fg('Titre de la liste', inp('list2_title', data.list2_title, 'Nettoyage intérieur')) +
        '<div class="form-group"><label>Zones <small style="font-weight:400;opacity:.6">(la numérotation continue)</small></label><div class="block-repeater" data-repeater="items2"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items2">+ Ajouter une zone</button></div>' +
        fg('Photo <small style="font-weight:400;opacity:.6">(vide = la liste passe sur deux colonnes)</small>', mediaBtn('image2_url', 'Choisir une image')) +
        fg('Description de la photo <small style="font-weight:400;opacity:.6">(référencement)</small>', inp('image2_alt', data.image2_alt, 'Banquettes d\'un camping-car après nettoyage')) +
        bgField(data.bg || 'white') +
        visibilityField(data.visible);
      ['image_url', 'image2_url'].forEach(function(k) { d.querySelector('[data-field="' + k + '"]').value = data[k] || ''; });
      knRepeater(d, 'items1', [{ k: 'title', l: 'Zone', ph: 'Toit et lanterneaux' }, { k: 'text', l: 'Texte', t: 'area', rows: 2 }, { k: 'pos', l: 'Repère sur la photo (gauche,haut en %)', t: 'pos', ph: '62,28.5 — vide = pas de repère' }], data.items1 || []);
      knRepeater(d, 'items2', [{ k: 'title', l: 'Zone', ph: 'Banquettes, sièges et couchages' }, { k: 'text', l: 'Texte', t: 'area', rows: 2 }], data.items2 || []);
      knZonePlacer(d);
      break;

    case 'moments':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'Le bon moment')) +
        fg('Titre (H2)', inp('h2', data.h2, 'Quand faire nettoyer son camping-car ou sa caravane ?')) +
        fg('Introduction <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('intro', data.intro, '', 2)) +
        '<div class="form-group"><label>Moments <small style="font-weight:400;opacity:.6">(2 à 4)</small></label><div class="block-repeater" data-repeater="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items">+ Ajouter un moment</button></div>' +
        bgField(data.bg || 'white') +
        visibilityField(data.visible);
      knRepeater(d, 'items', [{ k: 'when', l: 'Quand', ph: 'Octobre et novembre' }, { k: 'title', l: 'Titre', ph: 'Avant l\'hivernage' }, { k: 'text', l: 'Texte', t: 'area', rows: 2 }], data.items || []);
      break;

    case 'text-links':
      d.innerHTML =
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('eyebrow', data.eyebrow, '')) +
        fg('Titre (H2)', inp('h2', data.h2, 'Nettoyage de camping-car en province de Liège, Namur et Luxembourg')) +
        fg('Texte <small style="font-weight:400;opacity:.6">(une ligne vide = nouveau paragraphe)</small>', ta('body', data.body, '', 7)) +
        '<div class="form-group"><label>Liens</label><div class="block-repeater" data-repeater="links"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="links">+ Ajouter un lien</button></div>' +
        bgField(data.bg || 'white') +
        visibilityField(data.visible);
      knRepeater(d, 'links', [{ k: 'label', l: 'Texte', ph: 'Nettoyage de voiture' }, { k: 'url', l: 'Adresse', ph: '/nettoyage-voiture-domicile' }], data.links || []);
      break;

    case 'terrace-calculator':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'CALCULATEUR GRATUIT')) +
        fg('Titre', inp('h2', data.h2, 'Combien coûte le nettoyage de ma terrasse ?')) +
        fg('Introduction', ta('intro', data.intro, 'Obtenez une estimation en 30 secondes — sans engagement…', 2)) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Tarifs</label></div>' +
        fg('Prix minimum (€)', inp('min_price', data.min_price, '95')) +
        fg('Surface minimale (m²) <small style="font-weight:400;opacity:.6">(pour l\'alerte « petite surface »)</small>', inp('min_m2', data.min_m2, '15')) +
        fg('Curseur : maximum (m²)', inp('slider_max', data.slider_max, '200')) +
        '<div class="form-group"><label>Types de revêtement <small style="font-weight:400;opacity:.6">(libellé, détail, icône, prix par m²)</small></label><div class="block-repeater" data-repeater="surfaces"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="surfaces">+ Ajouter un revêtement</button></div>' +
        '<div class="form-group"><label>Options <small style="font-weight:400;opacity:.6">(libellé, description, supplément par m²)</small></label><div class="block-repeater" data-repeater="options"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="options">+ Ajouter une option</button></div>' +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Textes du calculateur</label></div>' +
        fg('Étape 1 — titre', inp('step1_title', data.step1_title, 'Quel est le type de revêtement ?')) +
        fg('Étape 2 — titre', inp('step2_title', data.step2_title, 'Quelle est la superficie de votre terrasse ?')) +
        fg('Étape 3 — titre', inp('step3_title', data.step3_title, 'Options supplémentaires')) +
        fg('Titre du résultat', inp('result_label', data.result_label, 'Estimation de votre devis')) +
        fg('Pastilles du résultat <small style="font-weight:400;opacity:.6">(une par ligne)</small>', ta('badges', data.badges === undefined ? 'Déplacement offert\nPaiement après prestation\nRéponse sous 24h' : data.badges, '', 3)) +
        fg('Bouton vers le formulaire', inp('cta_label', data.cta_label, 'Demander un RDV avec ce devis')) +
        fg('Mention sous le calculateur', ta('note', data.note, '* Prix indicatifs. Le devis définitif est confirmé sous 24h…', 2)) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Formulaire de demande de RDV <small style="font-weight:400;opacity:.6">(les messages arrivent dans Messages, comme le bloc Contact)</small></label></div>' +
        fg('Fond de la section du formulaire', sel('form_bg', [['white','Blanc (comme le bloc Contact)'],['cream','Crème'],['alt','Ivoire alterné'],['rose','Rose poudré'],['blue','Navy'],['night','Navy profond']], data.form_bg || 'white')) +
        fg('Eyebrow du formulaire', inp('form_eyebrow', data.form_eyebrow, 'VOTRE DEVIS EST PRÊT')) +
        fg('Titre du formulaire (H2)', inp('form_h2', data.form_h2, 'Votre devis est prêt. Demandez votre RDV !')) +
        fg('Texte d\'introduction', ta('form_intro', data.form_intro, 'Remplissez le formulaire ci-dessous…', 2)) +
        fg('Titre de la carte', inp('form_title', data.form_title, 'Fixons un RDV — nous vous rappelons sous 24h')) +
        fg('Texte du bouton', inp('submit_label', data.submit_label, 'Envoyer ma demande de RDV')) +
        fg('Mention sous le bouton', inp('form_note', data.form_note, 'Gratuit · Sans engagement · Paiement uniquement après la prestation')) +
        fg('Case de consentement', inp('consent_text', data.consent_text, 'J\'accepte que mes données soient utilisées pour répondre à ma demande.')) +
        fg('Lien de confidentialité — URL <small style="font-weight:400;opacity:.6">(vide = politique de cookies des réglages)</small>', inp('privacy_url', data.privacy_url, '/politique-de-confidentialite')) +
        '<div class="form-group"><label>Points rassurants <small style="font-weight:400;opacity:.6">(colonne de gauche, icône + texte)</small></label><div class="block-repeater" data-repeater="reassure"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="reassure">+ Ajouter un point</button></div>' +
        fg('Titre « contact direct »', inp('channels_title', data.channels_title, 'Ou contactez-nous directement')) +
        fg('Message WhatsApp prérempli', inp('whatsapp_text', data.whatsapp_text, 'Bonjour, je souhaite un devis pour le nettoyage de ma terrasse.')) +
        fg('Boutons à afficher <small style="font-weight:400;opacity:.6">(numéros et liens : Réglages › Contact &amp; messagerie)</small>', ['whatsapp:WhatsApp','messenger:Messenger','phone:Téléphone','email:E-mail','socials:Réseaux sociaux'].map(function(o) {
          var k = o.split(':');
          return '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400;margin-top:.2rem"><input type="checkbox" data-field="show_' + k[0] + '" checked> ' + k[1] + '</label>';
        }).join('')) +
        fg('Message de succès — titre', inp('success_title', data.success_title, 'Demande envoyée avec succès !')) +
        fg('Message de succès — texte <small style="font-weight:400;opacity:.6">({nom} et {tel} sont remplacés)</small>', ta('success_text', data.success_text, 'Merci {nom} — nous avons bien reçu votre demande…', 2)) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Référencement Google</label></div>' +
        fg('', '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400"><input type="checkbox" data-field="schema_enabled" checked> Ajouter le balisage « Service » (tarif au m²) pour Google</label>') +
        fg('Nom du service', inp('service_name', data.service_name, 'Nettoyage de terrasse haute pression')) +
        fg('Zone desservie', inp('area_served', data.area_served, 'Liège, Namur, Belgique')) +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible);
      (data.surfaces === undefined ? [
        { label: 'Carrelage / Grès cérame', detail: 'Surface lisse', icon: 'terrasse', rate: '6' },
        { label: 'Béton brut & Dalle', detail: 'Terrasse, allée', icon: 'terrasse', rate: '7' },
        { label: 'Pavés & Autobloquants', detail: 'Joints inclus', icon: 'terrasse', rate: '7' },
        { label: 'Bois / Résine', detail: 'Nettoyage manuel et basse pression', icon: 'terrasse', rate: '9' }
      ] : data.surfaces).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="surfaces"]'), 'surfaces', ['label','detail','icon','rate'], ['Libellé','Détail','Icône','Prix €/m²'], item);
      });
      d.querySelector('[data-repeater-add="surfaces"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="surfaces"]'), 'surfaces', ['label','detail','icon','rate'], ['Libellé','Détail','Icône','Prix €/m²'], {});
      });
      (data.options === undefined ? [
        { label: 'Anti-mousse longue durée', desc: 'Protection 12–18 mois contre le retour des mousses et algues', rate: '1' }
      ] : data.options).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="options"]'), 'options', ['label','desc','rate'], ['Libellé','Description','Supplément €/m²'], item);
      });
      d.querySelector('[data-repeater-add="options"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="options"]'), 'options', ['label','desc','rate'], ['Libellé','Description','Supplément €/m²'], {});
      });
      (data.reassure === undefined ? [
        { icon: 'clock', text: 'Réponse sous 24 h ouvrées' },
        { icon: 'shield-check', text: 'Paiement uniquement après la prestation' },
        { icon: 'lock', text: 'Devis gratuit et sans engagement' }
      ] : data.reassure).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="reassure"]'), 'reassure', ['icon','text'], ['Icône','Texte'], item);
      });
      d.querySelector('[data-repeater-add="reassure"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="reassure"]'), 'reassure', ['icon','text'], ['Icône','Texte'], {});
      });
      ['whatsapp','messenger','phone','email','socials'].forEach(function(k) {
        var cb = d.querySelector('[data-field="show_' + k + '"]');
        if (cb && data['show_' + k] !== undefined) cb.checked = !!data['show_' + k];
      });
      var tcSchema = d.querySelector('[data-field="schema_enabled"]');
      if (tcSchema && data.schema_enabled !== undefined) tcSchema.checked = !!data.schema_enabled;
      break;

    case 'fleet-calculator':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'CALCULATEUR DE PRIX')) +
        fg('Titre (H2)', inp('h2', data.h2, 'Estimez votre budget en temps réel')) +
        fg('Introduction', ta('intro', data.intro, 'Configurez votre flotte…', 2)) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Tarifs et remises</label></div>' +
        '<div class="form-group"><label>Catégories de véhicules <small style="font-weight:400;opacity:.6">(libellé, exemples, icône, prix HTVA par passage)</small></label><div class="block-repeater" data-repeater="cats"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="cats">+ Ajouter une catégorie</button></div>' +
        '<div class="form-group"><label>Fréquences <small style="font-weight:400;opacity:.6">(libellé, passages par mois)</small></label><div class="block-repeater" data-repeater="freqs"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="freqs">+ Ajouter une fréquence</button></div>' +
        '<div class="form-group"><label>Engagements <small style="font-weight:400;opacity:.6">(libellé, durée en mois — 0 = sans engagement —, remise %)</small></label><div class="block-repeater" data-repeater="engs"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="engs">+ Ajouter un engagement</button></div>' +
        fg('Engagement présélectionné <small style="font-weight:400;opacity:.6">(position dans la liste, 0 = le premier)</small>', inp('eng_default', data.eng_default, '1')) +
        fg('Remise flotte — à partir de (véhicules)', inp('fleet_threshold', data.fleet_threshold, '5')) +
        fg('Remise flotte — taux (%) <small style="font-weight:400;opacity:.6">(0 = désactivée)</small>', inp('fleet_discount', data.fleet_discount, '5')) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Textes du calculateur</label></div>' +
        fg('Étape 1 — titre', inp('step1_title', data.step1_title, 'Votre flotte')) +
        fg('Étape 1 — précision', inp('step1_hint', data.step1_hint, 'Combinez les catégories de véhicules.')) +
        fg('Étape 2 — titre', inp('step2_title', data.step2_title, 'Fréquence des passages')) +
        fg('Étape 3 — titre', inp('step3_title', data.step3_title, 'Engagement')) +
        fg('Titre du résultat', inp('result_label', data.result_label, 'Votre estimation')) +
        fg('Encadré fiscal', ta('fiscal_text', data.fiscal_text, 'En tant que professionnel, cette dépense est jusqu\'à 100 % déductible fiscalement.', 2)) +
        fg('Bouton vers le formulaire', inp('cta_label', data.cta_label, 'Recevoir mon devis personnalisé')) +
        fg('Mention sous le calculateur', ta('disclaimer', data.disclaimer, '* Estimation indicative…', 2)) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem"><label style="font-weight:700">Formulaire de demande <small style="font-weight:400;opacity:.6">(les messages arrivent dans Messages, comme le bloc Contact)</small></label></div>' +
        fg('Fond de la section du formulaire', sel('form_bg', [['white','Blanc (comme le bloc Contact)'],['cream','Crème'],['alt','Ivoire alterné'],['rose','Rose poudré'],['blue','Navy'],['night','Navy profond']], data.form_bg || 'white')) +
        fg('Eyebrow du formulaire', inp('form_eyebrow', data.form_eyebrow, 'VOTRE DEVIS PERSONNALISÉ')) +
        fg('Titre du formulaire (H2)', inp('form_h2', data.form_h2, 'Recevoir mon estimation par e-mail')) +
        fg('Texte d\'introduction', ta('form_intro', data.form_intro, 'Remplissez vos coordonnées…', 2)) +
        fg('Titre de la carte', inp('form_title', data.form_title, 'Recevoir mon estimation')) +
        fg('Texte du bouton', inp('submit_label', data.submit_label, 'Envoyer ma demande')) +
        fg('Mention sous le bouton', inp('form_note', data.form_note, 'Gratuit · Sans engagement · Paiement après chaque prestation')) +
        fg('Case de consentement', inp('consent_text', data.consent_text, 'J\'accepte que mes données soient utilisées pour répondre à ma demande.')) +
        fg('Lien de confidentialité — URL <small style="font-weight:400;opacity:.6">(vide = politique de cookies des réglages)</small>', inp('privacy_url', data.privacy_url, '/politique-de-confidentialite')) +
        '<div class="form-group"><label>Points rassurants <small style="font-weight:400;opacity:.6">(colonne de gauche, icône + texte)</small></label><div class="block-repeater" data-repeater="reassure"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="reassure">+ Ajouter un point</button></div>' +
        fg('Titre « contact direct »', inp('channels_title', data.channels_title, 'Ou contactez-nous directement')) +
        fg('Message WhatsApp prérempli', inp('whatsapp_text', data.whatsapp_text, 'Bonjour, je souhaite un devis pour l\'entretien de ma flotte.')) +
        fg('Boutons à afficher <small style="font-weight:400;opacity:.6">(numéros et liens : Réglages › Contact &amp; messagerie)</small>', ['whatsapp:WhatsApp','messenger:Messenger','phone:Téléphone','email:E-mail','socials:Réseaux sociaux'].map(function(o) {
          var k = o.split(':');
          return '<label style="display:flex;align-items:center;gap:.4rem;font-weight:400;margin-top:.2rem"><input type="checkbox" data-field="show_' + k[0] + '" checked> ' + k[1] + '</label>';
        }).join('')) +
        fg('Message de succès — titre', inp('success_title', data.success_title, 'Demande envoyée avec succès !')) +
        fg('Message de succès — texte <small style="font-weight:400;opacity:.6">({nom} et {tel} sont remplacés)</small>', ta('success_text', data.success_text, 'Merci {nom}…', 2)) +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible);
      var fcSets = {
        cats: { f: ['label','sub','icon','price'], l: ['Libellé','Exemples','Icône','Prix € HTVA'], def: [
          { label: 'Citadine', sub: 'Polo, Clio, 208…', icon: 'voiture', price: '79' },
          { label: 'Berline', sub: 'Golf, Passat, 308…', icon: 'voiture', price: '87' },
          { label: 'SUV / Break', sub: 'Tiguan, Outlander…', icon: 'voiture', price: '91' },
          { label: 'Utilitaire / Camionnette', sub: 'Van, camionnette…', icon: 'truck', price: '100' }] },
        freqs: { f: ['label','per'], l: ['Libellé','Passages / mois'], def: [
          { label: '1 fois par mois', per: '1' }, { label: '2 fois par mois', per: '2' }, { label: '1 fois par semaine (×4/mois)', per: '4' }] },
        engs: { f: ['label','months','discount'], l: ['Libellé','Durée (mois)','Remise %'], def: [
          { label: 'Sans engagement', months: '0', discount: '0' }, { label: '6 mois', months: '6', discount: '10' },
          { label: '12 mois', months: '12', discount: '12' }, { label: '2 ans', months: '24', discount: '15' }] },
        reassure: { f: ['icon','text'], l: ['Icône','Texte'], def: [
          { icon: 'clock', text: 'Réponse sous 24 h ouvrées' }, { icon: 'shield-check', text: 'Paiement après chaque prestation' }, { icon: 'lock', text: 'Devis gratuit et sans engagement' }] }
      };
      Object.keys(fcSets).forEach(function(k) {
        var set = fcSets[k], box = d.querySelector('[data-repeater="' + k + '"]');
        (data[k] === undefined ? set.def : data[k]).forEach(function(item) { addRepeaterRow(box, k, set.f, set.l, item); });
        d.querySelector('[data-repeater-add="' + k + '"]').addEventListener('click', function() { addRepeaterRow(box, k, set.f, set.l, {}); });
      });
      ['whatsapp','messenger','phone','email','socials'].forEach(function(k) {
        var cb = d.querySelector('[data-field="show_' + k + '"]');
        if (cb && data['show_' + k] !== undefined) cb.checked = !!data['show_' + k];
      });
      break;

    case 'plan-cards':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'NOS ABONNEMENTS')) +
        fg('Titre (H2)', inp('h2', data.h2, 'Plus vous vous engagez, plus vous économisez.')) +
        fg('Introduction', ta('intro', data.intro, '', 2)) +
        '<div class="form-group"><label>Cartes <small style="font-weight:400;opacity:.6">(points : séparés par « | » ; commencer par « - » = point non inclus, barré ; « mise en avant » : 1 pour oui)</small></label><div class="block-repeater" data-repeater="plans"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="plans">+ Ajouter une carte</button></div>' +
        bgField(data.bg || 'alt') +
        visibilityField(data.visible);
      var pcF = ['duration','name','discount','sub','points','cta_label','cta_url','featured','badge'];
      var pcL = ['Durée (petit titre)','Nom','Remise (grand chiffre)','Sous le chiffre','Points (séparés par |)','Bouton — texte','Bouton — lien','Mise en avant (1 = oui)','Pastille (si mise en avant)'];
      (data.plans === undefined ? [
        { duration: 'ABONNEMENT 6 MOIS', name: 'Découverte', discount: '−10 %', sub: 'sur chaque passage', points: 'Remise de 10 % sur chaque passage | Planification flexible | Facture mensuelle HTVA | - Remise flotte étendue', cta_label: 'Calculer mon tarif', cta_url: '#calculateur' },
        { duration: 'ABONNEMENT 12 MOIS', name: 'Recommandé', discount: '−12 %', sub: 'sur chaque passage', points: 'Remise de 12 % sur chaque passage | Planification prioritaire | Facture mensuelle HTVA | Remise flotte : 5 % à partir de 5 véhicules', cta_label: 'Calculer mon tarif', cta_url: '#calculateur', featured: '1', badge: 'Le plus choisi' },
        { duration: 'ABONNEMENT 2 ANS', name: 'Partenaire', discount: '−15 %', sub: 'sur chaque passage', points: 'Remise de 15 % sur chaque passage | Planification prioritaire | Facture mensuelle HTVA | Remise flotte : 5 % à partir de 5 véhicules', cta_label: 'Calculer mon tarif', cta_url: '#calculateur' }
      ] : data.plans).forEach(function(item) { addRepeaterRow(d.querySelector('[data-repeater="plans"]'), 'plans', pcF, pcL, item); });
      d.querySelector('[data-repeater-add="plans"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="plans"]'), 'plans', pcF, pcL, {});
      });
      break;

    case 'price-table':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'NOS TARIFS')) +
        fg('Titre (H2)', inp('h2', data.h2, 'Tarifs')) +
        fg('Introduction', ta('intro', data.intro, '', 2)) +
        '<div class="form-group"><label>Cartes <small style="font-weight:400;opacity:.6">(lignes séparées par « ; » : « libellé | exemple | prix »)</small></label><div class="block-repeater" data-repeater="cards"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="cards">+ Ajouter une carte</button></div>' +
        fg('Mention sous les cartes', ta('note', data.note, '', 3)) +
        bgField(data.bg || 'alt') +
        visibilityField(data.visible);
      var ptF = ['title','sub','rows','cta_label','cta_url'];
      var ptL = ['Titre de la carte (H3)','Sous-titre','Lignes (séparées par « ; »)','Bouton — texte','Bouton — lien'];
      (data.cards || []).forEach(function(item) { addRepeaterRow(d.querySelector('[data-repeater="cards"]'), 'cards', ptF, ptL, item); });
      d.querySelector('[data-repeater-add="cards"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="cards"]'), 'cards', ptF, ptL, {});
      });
      break;

    case 'car-advisor':
      d.innerHTML =
        '<div class="form-group" style="background:rgba(0,0,0,.03);border-radius:8px;padding:.75rem 1rem">'
        + '<strong>Formules, prix, questions et conseils</strong><br><span style="font-size:.85rem;opacity:.75">Ils se gèrent une seule fois pour tout le site.</span><br>'
        + '<a href="/admin/car-advisor" target="_blank" class="btn btn-secondary btn-sm" style="margin-top:.5rem">Gérer le simulateur auto →</a></div>' +
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'Vous hésitez ?')) +
        fg('Titre (H2)', inp('h2', data.h2, 'Trouvez la formule idéale en 2 questions')) +
        fg('Introduction', ta('intro', data.intro, 'Répondez : la formule qui convient et son prix exact s\'affichent aussitôt.', 2)) +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible);
      break;

    case 'rug-simulator':
      d.innerHTML =
        '<div class="form-group"><p style="margin:0;color:var(--color-muted);font-size:.875rem">Prix, tailles affichées, jours et créneaux de passage, textes : tout se règle dans l\'écran dédié.</p>'
        + '<a href="/admin/rug" target="_blank" class="btn btn-secondary btn-sm" style="margin-top:.5rem">Gérer le simulateur tapis →</a></div>' +
        fg('Tailles courantes <small style="font-weight:400;opacity:.6">(pour les placer ailleurs, ajoutez le bloc « Tapis : prix des tailles courantes » : celles-ci disparaissent alors d\'ici automatiquement)</small>', sel('show_sizes', [['1','Afficher au-dessus du simulateur'],['0','Ne pas afficher']], data.show_sizes || '1')) +
        fg('Simulateur : eyebrow', inp('sim_eyebrow', data.sim_eyebrow, 'SIMULATEUR · DEMANDE D\'ENLÈVEMENT')) +
        fg('Simulateur : titre (H2)', inp('sim_h2', data.sim_h2, 'Votre prix exact, puis on passe le chercher')) +
        fg('Simulateur : introduction', ta('sim_intro', data.sim_intro, 'Entrez les dimensions de vos tapis…', 2)) +
        bgField(data.bg || 'white') +
        visibilityField(data.visible);
      break;

    case 'rug-sizes':
      d.innerHTML =
        '<p style="margin:0 0 .75rem;color:var(--color-muted);font-size:.8rem">Tailles, prix, badge (« Le plus courant ») et phrase dégressive : <a href="/admin/rug" target="_blank">Admin › Simulateur tapis</a>. Un clic sur une taille remplit le simulateur de la page, placé avant ou après ce bloc. Laissez un champ vide pour garder le texte par défaut ; <code>**texte**</code> = gras.</p>' +
        fg('Eyebrow', inp('sizes_eyebrow', data.sizes_eyebrow, 'PRIX FIXES · ENLÈVEMENT ET RETOUR INCLUS')) +
        fg('Titre (H2)', inp('sizes_h2', data.sizes_h2, 'Le prix de votre tapis, en un coup d\'œil')) +
        fg('Introduction', ta('sizes_intro', data.sizes_intro, 'Repérez la taille de votre tapis…', 2)) +
        fg('Texte sous chaque prix', inp('sizes_pick', data.sizes_pick, 'Choisir cette taille')) +
        fg('Bandeau « autre taille » : titre', inp('other_title', data.other_title, 'Votre tapis a une autre taille ?')) +
        fg('Bandeau « autre taille » : sous-titre', inp('other_text', data.other_text, 'Rond, couloir, petit ou très grand tapis : prix exact en 10 secondes.')) +
        fg('Bandeau « autre taille » : bouton', inp('other_btn', data.other_btn, 'Calculer mon prix')) +
        fg('Phrase forfait minimum <small style="font-weight:400;opacity:.6">({minimum} = forfait réglé dans Admin › Simulateur tapis)</small>', ta('sizes_forfait', data.sizes_forfait, 'Petit tapis ? Forfait **dès {minimum}**, enlèvement et retour compris.', 2)) +
        fg('Phrase dépôt atelier <small style="font-weight:400;opacity:.6">({reduction} = réduction réglée dans Admin › Simulateur tapis ; masquée si 0)</small>', ta('sizes_atelier', data.sizes_atelier, "Vous déposez et reprenez votre tapis à l'atelier ? **{reduction} de réduction.**", 2)) +
        bgField(data.bg || 'alt') +
        visibilityField(data.visible);
      break;

    case 'price-nav':
      d.innerHTML =
        fg('Eyebrow', inp('eyebrow', data.eyebrow, 'TARIFS')) +
        fg('Titre de la page (H1) <small style="font-weight:400;opacity:.6">(optionnel : laissez vide si la page a déjà un H1)</small>', inp('h1', data.h1, 'Nos tarifs')) +
        fg('Introduction', ta('intro', data.intro, 'Tous nos prix, sans surprise…', 2)) +
        fg('Pastilles <small style="font-weight:400;opacity:.6">(une par ligne)</small>', ta('pills_text', data.pills ? data.pills.join('\n') : (data.pills_text || ''), 'Paiement après la prestation', 3)) +
        fg('Texte au-dessus des tuiles', inp('title', data.title, 'Je cherche le prix pour…')) +
        '<div class="form-group"><label>Tuiles <small style="font-weight:400;opacity:.6">(ancre = champ « Ancre » de la section ciblée, ex. canape)</small></label><div class="block-repeater" data-repeater="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items">+ Ajouter une tuile</button></div>' +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible);
      var pnF = ['icon','label','price','anchor'], pnL = ['Icône','Prestation','Prix d\'appel','Ancre'];
      (data.items || []).forEach(function(item) { addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', pnF, pnL, item); });
      d.querySelector('[data-repeater-add="items"]').addEventListener('click', function() { addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', pnF, pnL, {}); });
      break;

    case 'price-finder':
      d.innerHTML =
        '<p style="color:var(--color-muted);font-size:.85em;margin:0 0 .75rem">Un seul bloc pour toute la page Tarifs : en-tête, recherche, barre de catégories et une fiche par service. Champ vide = texte par défaut ; « - » masque l\'élément.</p>' +
        fg('Sur-titre', inp('eyebrow', data.eyebrow, 'Tarifs')) +
        fg('Titre de la page (H1)', inp('h1', data.h1, 'Nos tarifs')) +
        fg('Introduction', ta('intro', data.intro, 'Tous nos prix au même endroit, TVA comprise…', 2)) +
        fg('Pastilles <small style="font-weight:400;opacity:.6">(une par ligne ; la note Google se met à jour seule)</small>', ta('pills_text', data.pills_text, 'Paiement après la prestation\nDéplacement offert\n4,9/5 sur Google', 3)) +
        '<div class="input-row" style="gap:.5rem">' + fg('Recherche : intitulé', inp('search_label', data.search_label, 'Trouver un prix')) + fg('Recherche : exemple dans le champ', inp('search_placeholder', data.search_placeholder, 'Ex. canapé 4 places, SUV, tapis…')) + '</div>' +
        fg('Suggestions <small style="font-weight:400;opacity:.6">(séparées par des virgules)</small>', inp('suggestions', data.suggestions, 'canapé, SUV, tapis, céramique')) +
        '<div class="input-row" style="gap:.5rem">' + fg('Bandeau remise : pastille', inp('promo_badge', data.promo_badge, '−10 %')) + fg('Bandeau remise : texte <small style="font-weight:400;opacity:.6">(**gras**)</small>', inp('promo_text', data.promo_text, '**Plusieurs prestations ?** −10 % sur chaque prestation supplémentaire, dès la 2ᵉ…')) + '</div>' +
        '<div class="input-row" style="gap:.5rem">' + fg('Aucun résultat : titre', inp('empty_title', data.empty_title, 'Pas de prix pour')) + fg('Aucun résultat : texte', inp('empty_text', data.empty_text, 'Dites-nous ce que vous souhaitez nettoyer : on vous répond avec un prix ferme.')) + '</div>' +
        '<div class="input-row" style="gap:.5rem">' + fg('Aucun résultat : bouton', inp('empty_cta_label', data.empty_cta_label, 'Demander un devis')) + fg('Lien du bouton', inp('empty_cta_url', data.empty_cta_url, '/contact')) + fg('Téléphone <small style="font-weight:400;opacity:.6">(vide = pied de page)</small>', inp('phone', data.phone, '')) + '</div>' +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Fiches de prix <small style="font-weight:400;opacity:.6">(une par service, dans l\'ordre de la barre de catégories)</small></label>'
        + (Array.isArray(data.sections) && data.sections.length ? '' : '<p style="font-size:.85em;opacity:.75;margin:.2rem 0 .5rem">Aucune fiche enregistrée : la grille de départ du site s\'affiche. Ajoutez des fiches pour la remplacer.</p>')
        + '<div class="block-repeater" data-repeater="sections"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="sections">+ Ajouter une fiche</button></div>';
      (data.sections || []).forEach(function(item) { addPriceFinderSection(d.querySelector('[data-repeater="sections"]'), item); });
      d.querySelector('[data-repeater-add="sections"]').addEventListener('click', function() {
        addPriceFinderSection(d.querySelector('[data-repeater="sections"]'), { kind: 'list' }, true);
      });
      break;

    case 'pricing':
      d.innerHTML =
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('eyebrow', data.eyebrow, 'NOS TARIFS', 1)) +
        fg('H2 <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('h2', data.h2, 'Choisissez votre formule', 2)) +
        fg('Paragraphe intro <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('intro', data.intro, 'Courte description sous le titre…', 2)) +
        fg('Mention <small style="font-weight:400;opacity:.6">(optionnel — sous la grille)</small>', ta('note', data.note, 'Ex : * Prix HTVA. Déplacement inclus dans un rayon de 30 km.', 2)) +
        fg('Mise en page', sel('layout', [['', 'Classique (cartes simples)'], ['detail', 'Détaillée (durée, « compris », séchage, garanties ; lignes compactes sur mobile)']], data.layout || '')) +
        '<div class="pricing-detail-fields">' +
        '<p style="margin:.25rem 0 .75rem;font-size:.85rem;opacity:.7">Options de la mise en page détaillée. Laissez vide ce que vous ne voulez pas afficher.</p>' +
        fg('Titre « compris »', inp('included_title', data.included_title, 'Compris dans chaque nettoyage')) +
        fg('Ce qui est compris <small style="font-weight:400;opacity:.6">(une ligne par point)</small>', ta('included', data.included, 'Aspiration en profondeur\nTraitement des taches', 4)) +
        fg('Titre séchage', inp('drying_title', data.drying_title, 'Séchage')) +
        fg('Temps de séchage', inp('drying', data.drying, '12 à 24 h')) +
        fg('Précision séchage', inp('drying_sub', data.drying_sub, "selon le tissu et l'humidité de la pièce")) +
        fg('Titre « après le clic »', inp('after_title', data.after_title, 'Après votre clic')) +
        fg('Texte « après le clic » <small style="font-weight:400;opacity:.6">(&lt;b&gt; autorisé)</small>', ta('after_text', data.after_text, 'Code postal → taille du canapé → jour et heure. <b>2 minutes</b>, sans créer de compte.', 3)) +
        fg('Garanties <small style="font-weight:400;opacity:.6">(une ligne par garantie)</small>', ta('trust', data.trust, 'Prix ferme et sans surprise !\nPaiement après la prestation\nDéplacement offert', 3)) +
        fg('Bouton sous la grille : texte', inp('cta_label', data.cta_label, 'Prendre RDV en 2 min')) +
        fg('Bouton sous la grille : lien <small style="font-weight:400;opacity:.6">(vide = pas de bouton)</small>', inp('cta_url', data.cta_url, '/rendez-vous-en-ligne')) +
        '</div>' +
        bgField(data.bg) +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Offres</label><div class="block-repeater" data-repeater="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items">+ Ajouter une offre</button></div>';
      (data.items || []).forEach(function(item) {
        addPricingItem(d.querySelector('[data-repeater="items"]'), item);
      });
      d.querySelector('[data-repeater-add="items"]').addEventListener('click', function() {
        addPricingItem(d.querySelector('[data-repeater="items"]'), {});
      });
      (function() {
        var lay = d.querySelector('[data-field="layout"]'), box = d.querySelector('.pricing-detail-fields');
        function sync() { box.style.display = lay.value === 'detail' ? '' : 'none'; }
        lay.addEventListener('change', sync); sync();
      })();
      break;

    case 'before-after':
      d.innerHTML =
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('eyebrow', data.eyebrow, 'AVANT / APRES', 1)) +
        fg('H2 <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('h2', data.h2, 'Voyez la différence', 2)) +
        bgField(data.bg || 'alt') +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Paires d\'images</label><div class="block-repeater" data-repeater="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items">+ Ajouter une paire</button></div>';
      (data.items || []).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', ['image_before_url','image_after_url','caption'], ['Image avant','Image après','Légende'], item);
      });
      d.querySelector('[data-repeater-add="items"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', ['image_before_url','image_after_url','caption'], ['Image avant','Image après','Légende'], {});
      });
      break;

    case 'logos':
      d.innerHTML =
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('eyebrow', data.eyebrow, 'ILS NOUS FONT CONFIANCE', 1)) +
        fg('H2 <small style="font-weight:400;opacity:.6">(optionnel, HTML autorisé)</small>', ta('h2', data.h2, '', 2)) +
        bgField(data.bg || 'alt') +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Logos</label><div class="block-repeater" data-repeater="items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="items">+ Ajouter un logo</button></div>';
      (data.items || []).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', ['image_url','alt','url'], ['Image','Texte alternatif','URL (optionnel)'], item);
      });
      d.querySelector('[data-repeater-add="items"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="items"]'), 'items', ['image_url','alt','url'], ['Image','Texte alternatif','URL (optionnel)'], {});
      });
      break;

    case 'domicile-vs-atelier':
      d.innerHTML =
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('eyebrow', data.eyebrow, 'KEEPNEW')) +
        fg('H2 <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('h2', data.h2, 'Réservez rapidement en ligne…', 2)) +
        fg('Intro <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('intro', data.intro, 'Courte intro sous le titre…', 2)) +
        bgField(data.bg) +
        visibilityField(data.visible) +
        '<div class="form-group"><label>Étapes (pills)</label><div class="block-repeater" data-repeater="steps"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="steps">+ Ajouter une étape</button></div>' +
        '<hr style="margin:1.5rem 0;border:none;border-top:1px solid #e5e7eb">' +
        '<h4 style="margin:.5rem 0 1rem">Carte « À domicile »</h4>' +
        fg('Icône', iconInp('home_icon', data.home_icon, 'domicile')) +
        fg('Titre', inp('home_title', data.home_title, 'À domicile')) +
        fg('Description', ta('home_desc', data.home_desc, 'Pour un service pratique…', 2)) +
        '<div class="form-group"><label>Prestations</label><div class="block-repeater" data-repeater="home_items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="home_items">+ Ajouter une prestation</button></div>' +
        fg('Note bas de carte', inp('home_note', data.home_note, 'RDV en ligne disponible.')) +
        fg('CTA — Eyebrow', inp('home_cta_eyebrow', data.home_cta_eyebrow, '📅 RÉSERVATION EN LIGNE')) +
        fg('CTA — Titre', inp('home_cta_title', data.home_cta_title, 'Prendre RDV en 2 min')) +
        fg('CTA — URL', inp('home_cta_url', data.home_cta_url, '/reservation')) +
        '<hr style="margin:1.5rem 0;border:none;border-top:1px solid #e5e7eb">' +
        '<h4 style="margin:.5rem 0 1rem">Carte « En atelier »</h4>' +
        fg('Icône', iconInp('workshop_icon', data.workshop_icon, 'atelier')) +
        fg('Titre', inp('workshop_title', data.workshop_title, 'En atelier Keepnew')) +
        fg('Description', ta('workshop_desc', data.workshop_desc, 'Idéal si vous n\'avez pas d\'espace…', 2)) +
        fg('Adresse', inp('workshop_address', data.workshop_address, 'Rue des Cyclistes Frontières 24, 4600 Visé')) +
        '<div class="form-group"><label>Prestations</label><div class="block-repeater" data-repeater="workshop_items"></div>'
        + '<button type="button" class="btn btn-secondary btn-sm block-repeater-add" data-repeater-add="workshop_items">+ Ajouter une prestation</button></div>' +
        fg('Note bas de carte', inp('workshop_note', data.workshop_note, 'RDV en ligne disponible…')) +
        fg('CTA — Eyebrow', inp('workshop_cta_eyebrow', data.workshop_cta_eyebrow, '📅 RÉSERVATION EN LIGNE')) +
        fg('CTA — Titre', inp('workshop_cta_title', data.workshop_cta_title, 'Prendre RDV à l\'atelier')) +
        fg('CTA — URL', inp('workshop_cta_url', data.workshop_cta_url, '/atelier'));
      (data.steps || []).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="steps"]'), 'steps', ['icon','label'], ['Icône','Libellé'], item);
      });
      d.querySelector('[data-repeater-add="steps"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="steps"]'), 'steps', ['icon','label'], ['Icône','Libellé'], {});
      });
      (data.home_items || []).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="home_items"]'), 'home_items', ['icon','label'], ['Icône','Libellé'], item);
      });
      d.querySelector('[data-repeater-add="home_items"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="home_items"]'), 'home_items', ['icon','label'], ['Icône','Libellé'], {});
      });
      (data.workshop_items || []).forEach(function(item) {
        addRepeaterRow(d.querySelector('[data-repeater="workshop_items"]'), 'workshop_items', ['icon','label'], ['Icône','Libellé'], item);
      });
      d.querySelector('[data-repeater-add="workshop_items"]').addEventListener('click', function() {
        addRepeaterRow(d.querySelector('[data-repeater="workshop_items"]'), 'workshop_items', ['icon','label'], ['Icône','Libellé'], {});
      });
      break;

    case 'sofa-simulator':
      d.innerHTML =
        fg('Eyebrow <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('eyebrow', data.eyebrow, 'SIMULATEUR')) +
        fg('H2', inp('h2', data.h2, 'Estimez le nettoyage de votre canapé')) +
        fg('Intro <small style="font-weight:400;opacity:.6">(optionnel)</small>', ta('intro', data.intro, 'Sélectionnez la forme, le nombre de places et de méridiennes pour obtenir une estimation.', 2)) +
        bgField(data.bg || 'cream') +
        visibilityField(data.visible);
      break;

    case 'seo-content':
      d.innerHTML =
        fg('H2 <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('h2', data.h2, 'Titre de la section', 2)) +
        fg('Contenu <small style="font-weight:400;opacity:.6">(HTML autorisé)</small>', ta('body', data.body, '<p>Votre contenu…</p>', 8)) +
        fg('Disposition', sel('layout', [['text-only','Texte seul (pleine largeur)'],['image-right','Image à droite'],['image-left','Image à gauche']], data.layout || 'text-only')) +
        fg('Image', mediaBtn('image_url', 'Choisir une image')) +
        fg('Alt texte image', inp('image_alt', data.image_alt, 'Description de l\'image')) +
        '<div class="form-group" style="border-top:1px solid var(--color-border);padding-top:.75rem;margin-top:.5rem"><label style="font-weight:700">Bouton d\'appel à l\'action <small style="font-weight:400;opacity:.6">(optionnel — laisser le libellé vide pour ne pas en afficher)</small></label></div>' +
        fg('Libellé du bouton', inp('cta_label', data.cta_label, 'Ex : Demander un devis gratuit')) +
        fg('Lien <small style="font-weight:400;opacity:.6">(vide = lien de réservation du site)</small>', inp('cta_url', data.cta_url, '/reserver ou https://…')) +
        fg('Ouverture', sel('cta_target', [['_self','Même onglet'],['_blank','Nouvel onglet']], data.cta_target || '_self')) +
        fg('Style', sel('cta_style', [['primary','Bouton plein'],['outline','Bouton contour'],['card','Carte de réservation (grande, avec flèche)'],['link','Lien texte avec flèche']], data.cta_style || 'primary')) +
        fg('Alignement', sel('cta_align', [['left','À gauche'],['center','Centré'],['right','À droite']], data.cta_align || 'left')) +
        fg('Icône <small style="font-weight:400;opacity:.6">(optionnel)</small>', iconInp('cta_icon', data.cta_icon, 'calendar')) +
        fg('Mention sous le bouton <small style="font-weight:400;opacity:.6">(optionnel)</small>', inp('cta_note', data.cta_note, 'Ex : Devis gratuit, réponse en moins de 2 heures')) +
        bgField(data.bg) +
        visibilityField(data.visible);
      if (data.image_url) {
        var scImgField = d.querySelector('[data-field="image_url"]');
        if (scImgField) scImgField.value = data.image_url;
      }
      break;
  }

  // Copy snippet buttons (heading block)
  d.querySelectorAll('.kn-copy-snippet').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var snippet = btn.dataset.snippet;
      navigator.clipboard.writeText(snippet).then(function() {
        var orig = btn.innerHTML;
        btn.textContent = '✓ Copié !';
        setTimeout(function() { btn.innerHTML = orig; }, 1500);
      });
    });
  });

  // Init media pick buttons
  d.querySelectorAll('.media-pick-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var mediaFilter = btn.dataset.filter || null;
      openMediaModal(function(media) {
        var target = btn.dataset.target;
        var hiddenField = d.querySelector('[data-field="' + target + '"]');
        var displayField = d.querySelector('[data-field="' + target + '_display"]');
        var isUrlField = target.endsWith('_url') || target.endsWith('url');
        if (hiddenField) hiddenField.value = isUrlField ? (media.webp_path || media.path) : media.id;
        if (displayField) displayField.value = media.original_name || media.filename;
      }, mediaFilter);
    });
  });

  // Aperçu des champs icône déjà renseignés
  d.querySelectorAll('.icon-field input').forEach(function(f) { refreshIconPreview(f); });

  // Restore media display values
  if (data.media_id) {
    var hf = d.querySelector('[data-field="media_id"]');
    if (hf) hf.value = data.media_id;
  }

  return d;
}

function addRepeaterRow(container, repeaterName, fields, labels, data) {
  data = data || {};
  var row = document.createElement('div');
  row.className = 'block-repeater-row';
  var html = '<div class="block-repeater-row__fields">';
  for (var i = 0; i < fields.length; i++) {
    var f = fields[i];
    var l = labels[i] || f;
    if (f === 'icon') {
      html += '<label class="block-repeater-row__label">' + esc(l)
        + '<span class="input-row icon-field">'
        +   '<input type="text" list="kn-icon-list" data-rfield="icon" placeholder="canape, voiture…" value="' + esc(data[f] || '') + '" style="flex:1;min-width:0">'
        +   '<button type="button" class="btn btn-secondary btn-sm icon-pick-btn">Choisir</button>'
        +   '<span class="icon-field__preview"></span>'
        + '</span></label>';
    } else if (/^image(_\w+)?_url$/.test(f)) {
      html += '<label class="block-repeater-row__label">' + esc(l)
        + '<div class="input-row" style="gap:.35rem">'
        +   '<input type="text" data-rfield="' + esc(f) + '" placeholder="/uploads/…" value="' + esc(data[f] || '') + '" style="flex:1;min-width:0">'
        +   '<button type="button" class="btn btn-secondary btn-sm repeater-media-btn" data-target="' + esc(f) + '">Médiathèque</button>'
        + '</div></label>';
    } else {
      html += '<label class="block-repeater-row__label">' + esc(l) + '<input type="text" data-rfield="' + esc(f) + '" placeholder="' + esc(l) + '" value="' + esc(data[f] || '') + '"></label>';
    }
  }
  html += '</div><button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer">×</button>';
  row.innerHTML = html;
  row.querySelectorAll('.repeater-media-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var field = row.querySelector('[data-rfield="' + btn.dataset.target + '"]');
      openMediaModal(function(media) {
        field.value = media.webp_path || media.path || '';
      });
    });
  });
  row.querySelector('.remove-repeater-row').addEventListener('click', function() {
    row.remove();
  });
  container.appendChild(row);
}

/* Liste modifiable générique : champs { k: clé, l: libellé, t: 'area'|'select'|'icon'|'pos', o: options, ph, rows }.
   opts.fold = champ qui sert de titre à une fiche repliable (listes longues). */
function knRepeater(form, name, fields, rows, opts) {
  var box = form.querySelector('[data-repeater="' + name + '"]');
  rows.forEach(function(r) { knRepeaterRow(box, fields, r, opts); });
  form.querySelector('[data-repeater-add="' + name + '"]').addEventListener('click', function() {
    knRepeaterRow(box, fields, {}, opts, true);
    box.dispatchEvent(new Event('input', { bubbles: true }));
  });
}
function knRepeaterRow(container, fields, data, opts, open) {
  data = data || {}; opts = opts || {};
  var fold = opts.fold || '';
  var row = document.createElement(fold ? 'details' : 'div');
  row.className = 'block-repeater-row' + (fold ? ' kn-row-fold' : '');
  if (fold && open) row.open = true;
  var html = fields.map(function(f) {
    var v = data[f.k] === undefined || data[f.k] === null ? '' : String(data[f.k]), a = ' data-rfield="' + f.k + '"';
    var lab = '<label class="block-repeater-row__label"' + (f.t === 'area' ? ' style="flex:1 1 100%;grid-column:1/-1"' : '') + '>' + esc(f.l);
    if (f.t === 'area') return lab + '<textarea' + a + ' rows="' + (f.rows || 3) + '" placeholder="' + esc(f.ph || '') + '">' + esc(v) + '</textarea></label>';
    if (f.t === 'select') return lab + '<select' + a + '>' + f.o.map(function(o) { return '<option value="' + esc(o[0]) + '"' + (o[0] === v ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select></label>';
    if (f.t === 'icon') return lab + '<span class="input-row icon-field"><input type="text" list="kn-icon-list"' + a + ' placeholder="canape, voiture…" value="' + esc(v) + '" style="flex:1;min-width:0"><button type="button" class="btn btn-secondary btn-sm icon-pick-btn">Choisir</button><span class="icon-field__preview"></span></span></label>';
    if (f.t === 'pos') return lab + '<span class="input-row"><input type="text"' + a + ' placeholder="' + esc(f.ph || '') + '" value="' + esc(v) + '" style="flex:1;min-width:0"><button type="button" class="btn btn-secondary btn-sm" data-zp-place>Placer</button></span></label>';
    return lab + '<input type="text"' + a + ' placeholder="' + esc(f.ph || '') + '" value="' + esc(v) + '"></label>';
  }).join('');
  var acts = '<span class="svc-row__actions"><button type="button" class="btn btn-secondary btn-sm" data-row-up title="Monter" aria-label="Monter">↑</button>'
    + '<button type="button" class="btn btn-secondary btn-sm" data-row-down title="Descendre" aria-label="Descendre">↓</button>'
    + '<button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer" aria-label="Supprimer">×</button></span>';
  row.innerHTML = fold
    ? '<summary><span data-row-title>' + esc(data[fold] || opts.name || 'Nouvel élément') + '</span>' + acts + '</summary><div class="block-repeater-row__fields">' + html + '</div>'
    : '<div class="block-repeater-row__fields">' + html + '</div>' + acts;
  var changed = function(el) { (el || container).dispatchEvent(new Event('input', { bubbles: true })); };
  row.querySelector('[data-row-up]').addEventListener('click', function(ev) {
    ev.preventDefault();
    var p = row.previousElementSibling;
    if (p) { container.insertBefore(row, p); changed(); }
  });
  row.querySelector('[data-row-down]').addEventListener('click', function(ev) {
    ev.preventDefault();
    var n = row.nextElementSibling;
    if (n) { container.insertBefore(n, row); changed(); }
  });
  row.querySelector('.remove-repeater-row').addEventListener('click', function(ev) {
    ev.preventDefault();
    if (fold && !confirm('Supprimer « ' + (row.querySelector('[data-row-title]').textContent) + ' » ?')) return;
    row.remove(); changed();
  });
  if (fold) {
    var ti = row.querySelector('[data-rfield="' + fold + '"]');
    ti.addEventListener('input', function() { row.querySelector('[data-row-title]').textContent = ti.value || opts.name || ''; });
  }
  container.appendChild(row);
}

/* Bloc « Zone par zone » : aperçu de la photo avec ses repères ; « Placer » puis un clic sur la photo règle la position. */
function knZonePlacer(form) {
  var box = form.querySelector('[data-zp-adm]'), pic = box.querySelector('.zp-adm__pic'), img = box.querySelector('img'), hint = box.querySelector('.zp-adm__hint');
  var url = form.querySelector('[data-field="image_url"]'), list = form.querySelector('[data-repeater="items1"]'), active = null, last = null;
  var say = function(t) { hint.textContent = t; };
  function draw() {
    var v = url.value.trim();
    if (v !== last) { last = v; box.hidden = !v; if (v) img.src = v; }
    box.querySelectorAll('.zp-adm__dot').forEach(function(x) { x.remove(); });
    Array.prototype.forEach.call(list.children, function(row, i) {
      var f = row.querySelector('[data-rfield="pos"]'), m = f && f.value.match(/^\s*(\d{1,3}(?:[.,]\d+)?)\s*[;,\s]\s*(\d{1,3}(?:\.\d+)?)\s*$/);
      if (!m) return;
      var dot = document.createElement('span');
      dot.className = 'zp-adm__dot' + (row === active ? ' is-active' : '');
      dot.style.left = parseFloat(m[1].replace(',', '.')) + '%'; dot.style.top = parseFloat(m[2]) + '%';
      dot.textContent = i + 1; pic.appendChild(dot);
    });
  }
  list.addEventListener('click', function(ev) {
    var b = ev.target.closest('[data-zp-place]');
    if (!b) return;
    ev.preventDefault();
    if (box.hidden) { alert('Choisissez d\'abord la photo.'); return; }
    active = b.closest('.block-repeater-row');
    box.classList.add('is-placing');
    say('Cliquez sur la photo pour placer le repère n° ' + (Array.prototype.indexOf.call(list.children, active) + 1) + '.');
    draw(); box.scrollIntoView({ block: 'center', behavior: 'smooth' });
  });
  img.addEventListener('click', function(ev) {
    if (!active || !active.isConnected) return;
    var r = img.getBoundingClientRect(), pc = function(n) { return Math.round(Math.max(0, Math.min(100, n)) * 10) / 10; };
    var f = active.querySelector('[data-rfield="pos"]');
    f.value = pc((ev.clientX - r.left) / r.width * 100) + ',' + pc((ev.clientY - r.top) / r.height * 100);
    active = null; box.classList.remove('is-placing');
    say('Repère placé. Cliquez sur « Placer » dans une autre zone pour la déplacer.');
    f.dispatchEvent(new Event('input', { bubbles: true }));
  });
  form.addEventListener('input', draw);
  // Le choix d'une photo dans la médiathèque ne déclenche pas « input » : on relit le champ au retour dans le formulaire
  form.addEventListener('mouseover', function() { if (url.value.trim() !== last) draw(); });
  draw();
}

function addServiceItem(container, data) {
  data = data || {};
  var row = document.createElement('div');
  row.className = 'block-repeater-row svc-row';
  var img = data.image_url || '';
  row.innerHTML =
    '<div class="svc-row__thumb" title="Photo">' + (img ? '<img src="' + esc(img) + '" alt="">' : '<span>Pas de photo</span>') + '</div>'
    + '<div class="block-repeater-row__fields">'
    + '<label class="block-repeater-row__label">Nom<input type="text" data-rfield="title" value="' + esc(data.title || data.name || '') + '" placeholder="Ex : Canapés & fauteuils"></label>'
    + '<label class="block-repeater-row__label">Phrase courte<input type="text" data-rfield="desc" value="' + esc(data.desc || '') + '" placeholder="Ex : Tissu, cuir, velours : taches et odeurs."></label>'
    + '<label class="block-repeater-row__label">Lien<input type="text" data-rfield="url" value="' + esc(data.url || '') + '" placeholder="Ex : /nettoyage-tapis (vide = prise de RDV)"></label>'
    + '<label class="block-repeater-row__label">Photo'
    +   '<div class="input-row" style="gap:.35rem">'
    +     '<input type="text" data-rfield="image_url" value="' + esc(img) + '" placeholder="/uploads/…" style="flex:1;min-width:0">'
    +     '<button type="button" class="btn btn-secondary btn-sm service-media-btn">Médiathèque</button>'
    +   '</div>'
    + '</label>'
    + '<label class="block-repeater-row__label">Texte alternatif de la photo <small style="font-weight:400;opacity:.6">(référencement ; vide = le nom)</small><input type="text" data-rfield="image_alt" value="' + esc(data.image_alt || '') + '" placeholder="Ex : Canapé en tissu nettoyé à domicile"></label>'
    + '<label class="block-repeater-row__label svc-tiles-only">Étiquette blanche <small style="font-weight:400;opacity:.6">(optionnel)</small><input type="text" data-rfield="tag" value="' + esc(data.tag || '') + '" placeholder="Ex : Aussi en atelier"></label>'
    + '<label class="block-repeater-row__label svc-tiles-only">Étiquette rose <small style="font-weight:400;opacity:.6">(optionnel)</small><input type="text" data-rfield="tag_alt" value="' + esc(data.tag_alt || '') + '" placeholder="Ex : Sur devis"></label>'
    + '<label class="block-repeater-row__label">Icône <small style="font-weight:400;opacity:.6">(si pas de photo)</small>'
    +   '<span class="input-row icon-field">'
    +     '<input type="text" list="kn-icon-list" data-rfield="icon" placeholder="canape, tapis, caravane…" value="' + esc(data.icon || '') + '" style="flex:1;min-width:0">'
    +     '<button type="button" class="btn btn-secondary btn-sm icon-pick-btn">Choisir</button>'
    +     '<span class="icon-field__preview"></span>'
    +   '</span></label>'
    + '<label class="block-repeater-row__label svc-tiles-only">Fond sans photo<select data-rfield="ph">'
    +   '<option value=""' + (data.ph === 'rose' ? '' : ' selected') + '>Bleu nuit</option>'
    +   '<option value="rose"' + (data.ph === 'rose' ? ' selected' : '') + '>Rose</option>'
    + '</select></label>'
    + '<label class="block-repeater-row__label svc-cards-only">Texte du bouton <small style="font-weight:400;opacity:.6">(optionnel)</small><input type="text" data-rfield="cta_label" value="' + esc(data.cta_label || '') + '" placeholder="Découvrir"></label>'
    + '</div>'
    + '<div class="svc-row__actions">'
    +   '<button type="button" class="btn btn-secondary btn-sm svc-row-up" title="Monter" aria-label="Monter">↑</button>'
    +   '<button type="button" class="btn btn-secondary btn-sm svc-row-down" title="Descendre" aria-label="Descendre">↓</button>'
    +   '<button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer" aria-label="Supprimer">×</button>'
    + '</div>';
  var imgField = row.querySelector('[data-rfield="image_url"]');
  var thumb = row.querySelector('.svc-row__thumb');
  function refreshThumb() {
    var v = imgField.value.trim();
    thumb.innerHTML = v ? '<img src="' + esc(v) + '" alt="">' : '<span>Pas de photo</span>';
  }
  function changed() { imgField.dispatchEvent(new Event('input', { bubbles: true })); }
  imgField.addEventListener('input', refreshThumb);
  row.querySelector('.remove-repeater-row').addEventListener('click', function() {
    var parent = row.parentNode; row.remove();
    if (parent) parent.dispatchEvent(new Event('input', { bubbles: true }));
  });
  row.querySelector('.service-media-btn').addEventListener('click', function() {
    openMediaModal(function(media) {
      imgField.value = media.webp_path || media.path || '';
      refreshThumb(); changed();
    });
  });
  thumb.addEventListener('click', function () { row.querySelector('.service-media-btn').click(); });
  row.querySelector('.svc-row-up').addEventListener('click', function () {
    var prev = row.previousElementSibling;
    if (prev) { row.parentNode.insertBefore(row, prev); changed(); }
  });
  row.querySelector('.svc-row-down').addEventListener('click', function () {
    var next = row.nextElementSibling;
    if (next) { row.parentNode.insertBefore(next, row); changed(); }
  });
  container.appendChild(row);
}

var BS_ICONS = [['check','Coche'],['home','Maison'],['tag','Prix'],['sms','Message / SMS'],['calendar','Calendrier'],['agenda','Agenda +'],['list','Liste'],['card','Paiement'],['clock','Chrono'],['lock','Cadenas'],['phone','Téléphone'],['star','Étoile']];
function addBsRow(container, kind, data) {
  data = data || {};
  var iconKey = kind === 'steps' ? 'tag_icon' : 'icon';
  var iconSel = '<select data-rfield="' + iconKey + '" style="flex:none;width:auto">'
    + BS_ICONS.map(function (o) { return '<option value="' + o[0] + '"' + ((data[iconKey] || (kind === 'steps' ? 'check' : 'check')) === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('')
    + '</select>';
  var row = document.createElement('div');
  row.className = 'block-repeater-row';
  var h = '<div class="block-repeater-row__fields">'
    + '<label class="block-repeater-row__label">Titre<input type="text" data-rfield="title" value="' + esc(data.title || '') + '" placeholder="' + (kind === 'steps' ? 'Ex : Où ?' : 'Ex : Prix ferme') + '"></label>';
  if (kind === 'steps') {
    h += '<label class="block-repeater-row__label">Description<input type="text" data-rfield="desc" value="' + esc(data.desc || '') + '" placeholder="Une phrase courte"></label>'
      + '<label class="block-repeater-row__label">Étiquette <small style="font-weight:400;opacity:.6">(optionnel)</small><div class="input-row" style="gap:.35rem">' + iconSel
      + '<input type="text" data-rfield="tag" value="' + esc(data.tag || '') + '" placeholder="Ex : Déplacement offert" style="flex:1;min-width:0"></div></label>'
      + '<label class="block-repeater-row__label">Capture (format téléphone)<div class="input-row" style="gap:.35rem">'
      + '<input type="text" data-rfield="image_url" value="' + esc(data.image_url || '') + '" placeholder="/uploads/…" style="flex:1;min-width:0">'
      + '<button type="button" class="btn btn-secondary btn-sm bs-media-btn">Médiathèque</button></div></label>'
      + '<label class="block-repeater-row__label">Texte alternatif de la capture<input type="text" data-rfield="image_alt" value="' + esc(data.image_alt || '') + '" placeholder="Décrivez l\'écran (SEO et accessibilité)"></label>';
  } else {
    h += '<label class="block-repeater-row__label">Précision<input type="text" data-rfield="sub" value="' + esc(data.sub || '') + '" placeholder="Une ligne"></label>'
      + '<label class="block-repeater-row__label">Icône<div class="input-row">' + iconSel + '</div></label>';
  }
  h += '</div><button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer">×</button>';
  row.innerHTML = h;
  row.querySelector('.remove-repeater-row').addEventListener('click', function () { row.remove(); });
  var mb = row.querySelector('.bs-media-btn');
  if (mb) mb.addEventListener('click', function () {
    var f = row.querySelector('[data-rfield="image_url"]');
    openMediaModal(function (media) { f.value = media.webp_path || media.path || ''; });
  });
  container.appendChild(row);
}

var LX_ICONS = [['sofa','Canapé'],['bed','Matelas'],['car','Voiture'],['rug','Tapis'],['terrace','Terrasse'],['van','Camping-car'],['fleet','Flotte / pro'],['spark','Polissage'],['home','Maison'],['ws','Atelier'],['coffee','Café / attente'],['cal','Rendez-vous'],['tag','Prix'],['gift','Cadeau'],['drop','Eau'],['shield','Protection'],['clock','Horloge'],['phone','Téléphone'],['pin','Lieu'],['check','Coche']];
function addLxRow(container, kind, data) {
  data = data || {};
  var iconSel = '<select data-rfield="icon" style="flex:none;width:auto">'
    + LX_ICONS.map(function (o) { return '<option value="' + o[0] + '"' + ((data.icon || 'check') === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('')
    + '</select>';
  var row = document.createElement('div');
  row.className = 'block-repeater-row';
  var h = '<div class="block-repeater-row__fields">';
  if (kind === 'ws_perks') {
    h += '<label class="block-repeater-row__label">Début (en gras)<input type="text" data-rfield="title" value="' + esc(data.title || '') + '" placeholder="Ex : Espace d\'attente"></label>'
      + '<label class="block-repeater-row__label">Suite<input type="text" data-rfield="text" value="' + esc(data.text || '') + '" placeholder="pour travailler ou vous détendre…"></label>';
  } else {
    h += '<label class="block-repeater-row__label">Service<input type="text" data-rfield="title" value="' + esc(data.title || '') + '" placeholder="Ex : Matelas"></label>'
      + '<label class="block-repeater-row__label">Précision<input type="text" data-rfield="sub" value="' + esc(data.sub || '') + '" placeholder="Une ligne courte"></label>'
      + '<label class="block-repeater-row__label">Badge <small style="font-weight:400;opacity:.6">(optionnel)</small><input type="text" data-rfield="badge" value="' + esc(data.badge || '') + '" placeholder="Ex : Sur devis"></label>'
      + '<label class="block-repeater-row__label">Lien <small style="font-weight:400;opacity:.6">(optionnel)</small><input type="text" data-rfield="url" value="' + esc(data.url || '') + '" placeholder="/nettoyage-tapis"></label>';
  }
  h += '<label class="block-repeater-row__label">Icône<div class="input-row">' + iconSel + '</div></label>'
    + '</div><button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer">×</button>';
  row.innerHTML = h;
  row.querySelector('.remove-repeater-row').addEventListener('click', function () { row.remove(); });
  container.appendChild(row);
}

function addHowStepItem(container, data) {
  data = data || {};
  var row = document.createElement('div');
  row.className = 'block-repeater-row';
  row.innerHTML =
    '<div class="block-repeater-row__fields">'
    + '<label class="block-repeater-row__label">Titre<input type="text" data-rfield="title" value="' + esc(data.title || '') + '" placeholder="Ex : Réservez en ligne"></label>'
    + '<label class="block-repeater-row__label">Description<input type="text" data-rfield="body" value="' + esc(data.body || data.desc || '') + '" placeholder="Choisissez votre service et votre créneau…"></label>'
    + '<label class="block-repeater-row__label">Note secondaire <small style="font-weight:400;opacity:.6">(optionnel, en gris)</small><input type="text" data-rfield="alt" value="' + esc(data.alt || '') + '" placeholder="Ex : Ou déposez-les à l\'atelier…"></label>'
    + '<label class="block-repeater-row__label">Étiquette <small style="font-weight:400;opacity:.6">(optionnel)</small>'
    +   '<div class="input-row" style="gap:.35rem">'
    +     '<select data-rfield="tag_icon" style="flex:none;width:auto">'
    +       [['mail','E-mail'],['sms','SMS'],['both','E-mail + SMS']].map(function(o) { return '<option value="' + o[0] + '"' + ((data.tag_icon || 'mail') === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('')
    +     '</select>'
    +     '<input type="text" data-rfield="tag" value="' + esc(data.tag || '') + '" placeholder="Ex : SMS : heure de passage" style="flex:1;min-width:0">'
    +   '</div>'
    + '</label>'
    + '<label class="block-repeater-row__label">Photo <small style="font-weight:400;opacity:.6">(optionnel, petit format)</small>'
    +   '<div class="input-row" style="gap:.35rem">'
    +     '<input type="text" data-rfield="image_url" value="' + esc(data.image_url || '') + '" placeholder="/uploads/…" style="flex:1;min-width:0">'
    +     '<button type="button" class="btn btn-secondary btn-sm how-media-btn">Médiathèque</button>'
    +   '</div>'
    + '</label>'
    + '</div>'
    + '<button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer">×</button>';
  row.querySelector('.remove-repeater-row').addEventListener('click', function() { row.remove(); });
  row.querySelector('.how-media-btn').addEventListener('click', function() {
    var imgField = row.querySelector('[data-rfield="image_url"]');
    openMediaModal(function(media) {
      imgField.value = media.webp_path || media.path || '';
    });
  });
  container.appendChild(row);
}

var VEHICLE_PRICING_DEFAULTS = [
  { title: 'Shampoing des sièges', badge: 'NOUVEAU', featured: 'no', base: '', base_scope: 'all', ideal: 'des sièges tachés', duration: '≈ 1 h',
    desc: 'La formule parfaite pour nettoyer en profondeur vos sièges et faire disparaître les tâches.',
    sum_sieges: 'Aspiration + shampoing des sièges', sum_finitions: 'Parfum longue durée',
    det_sieges: 'Aspiration des sièges\nShampoing des sièges\nShampoing des carpettes (supplément)',
    det_finitions: 'Parfum longue durée',
    price_citadine_domicile: '80' },
  { title: 'Intérieur & Extérieur', badge: 'LE PLUS DEMANDÉ', featured: 'yes', base: '', base_scope: 'all', ideal: 'l\'entretien régulier', duration: '≈ 1 h 30',
    desc: 'Nettoyage intérieur et extérieur pour préserver votre véhicule dans les meilleures conditions.',
    sum_sieges: 'Aspiration des sièges', sum_habitacle: 'Aspiration complète, vitres, plastiques',
    sum_ext: 'Lavage manuel, jantes, brillant pneus, protection hydrophobe', sum_finitions: 'Parfum d\'ambiance',
    det_sieges: 'Aspiration des sièges',
    det_habitacle: 'Dépoussiérage minutieux & aspiration complète de l\'habitacle\nTraitement léger des plastiques intérieurs\nNettoyage intérieur des vitres sans traces',
    det_ext: 'Prélavage mousse active et rinçage\nNettoyage jantes et passages de roues\nLavage manuel délicat\nSéchage complet + seuils de portes\nApplication brillant pneus\nProtection hydrophobe',
    det_finitions: 'Parfum d\'ambiance',
    price_citadine_domicile: '95' },
  { title: 'Remise à neuf Intérieur', badge: '', featured: 'no', base: 'Intérieur & Extérieur', base_scope: 'interior', ideal: 'un intérieur très marqué', duration: 'selon l\'état',
    desc: 'Retrouvez un intérieur de véhicule comme neuf !',
    sum_sieges: 'Shampoing des sièges, cuirs et carpettes', sum_habitacle: 'Nettoyage complet, vitres + pare-brise, volant dégraissé',
    sum_finitions: 'Parfum longue durée',
    det_sieges: 'Shampoing des sièges\nNettoyage des cuirs\nShampoing des carpettes',
    det_habitacle: 'Nettoyage de l\'habitacle\nNettoyage des vitres + pare-brise\nDégraissage du volant',
    det_finitions: 'Parfum longue durée',
    price_citadine_domicile: '180' },
  { title: 'Remise à neuf complète', badge: 'IDÉAL FINS DE LEASING', badge_color: 'rose', featured: 'no', base: 'Remise à neuf Intérieur', base_scope: 'all', ideal: 'une revente, une fin de leasing', duration: 'jusqu\'à ≈ 4 h',
    desc: 'La remise à neuf intérieur, plus le nettoyage extérieur complet.',
    sum_sieges: 'Shampoing des sièges, cuirs et carpettes', sum_habitacle: 'Nettoyage complet, vitres + pare-brise, volant dégraissé',
    sum_ext: 'Lavage complet, jantes, brillant pneus, plastiques ext., hydrophobe', sum_finitions: 'Parfum longue durée',
    det_ext: 'Prélavage mousse active et rinçage\nNettoyage jantes et passages de roues\nLavage manuel délicat\nSéchage complet + seuils de portes\nApplication brillant pneus\nTraitement des plastiques extérieurs\nProtection hydrophobe',
    price_citadine_domicile: '240' }
];

function addVehiclePriceItem(container, data) {
  data = data || {};
  var sizes  = [['citadine','Citadine'],['berline','Berline / Break'],['suv','SUV / 4x4'],['utilitaire','Camionnette / Utilitaire']];
  var places = [['domicile','À domicile'],['atelier','En atelier']];
  var grid = '<div style="display:grid;grid-template-columns:auto 1fr 1fr;gap:.35rem .5rem;align-items:center">'
    + '<span></span><strong style="font-size:.75rem">À domicile (€)</strong><strong style="font-size:.75rem">En atelier (€)</strong>';
  sizes.forEach(function(sz) {
    grid += '<span style="font-size:.8rem">' + esc(sz[1]) + '</span>';
    places.forEach(function(pl) {
      var key = 'price_' + sz[0] + '_' + pl[0];
      grid += '<input type="text" inputmode="decimal" data-rfield="' + key + '" value="' + esc(data[key] || '') + '" placeholder="—" style="min-width:0">';
    });
  });
  grid += '</div>';
  var zonesDef = [['sieges','Sièges & textiles'],['habitacle','Habitacle'],['ext','Extérieur'],['finitions','Finitions']];
  var zoneFields = '';
  zonesDef.forEach(function(z) {
    zoneFields += '<div class="block-repeater-row__label" style="border-top:1px solid var(--color-border);padding-top:.5rem">'
      + '<strong>' + esc(z[1]) + '</strong> <small style="font-weight:400;opacity:.6">(laisser vide = « Non inclus »)</small>'
      + '<input type="text" data-rfield="sum_' + z[0] + '" value="' + esc(data['sum_' + z[0]] || '') + '" placeholder="Résumé affiché sur la carte" style="margin:.25rem 0">'
      + '<textarea data-rfield="det_' + z[0] + '" rows="3" placeholder="Détail déroulant — une prestation par ligne">' + esc(data['det_' + z[0]] || '') + '</textarea></div>';
  });
  if (data.features) {
    zoneFields += '<label class="block-repeater-row__label" style="border-top:1px solid var(--color-border);padding-top:.5rem">Ancienne liste de prestations <small style="font-weight:400;opacity:.6">(affichée seulement si aucune zone ci-dessus n\'est remplie)</small><textarea data-rfield="features" rows="3">' + esc(data.features) + '</textarea></label>';
  }
  var row = document.createElement('div');
  row.className = 'block-repeater-row';
  row.innerHTML =
    '<div class="block-repeater-row__fields">'
    + '<label class="block-repeater-row__label">Titre<input type="text" data-rfield="title" value="' + esc(data.title || '') + '" placeholder="Ex : Intérieur & Extérieur"></label>'
    + '<label class="block-repeater-row__label">Étiquette <small style="font-weight:400;opacity:.6">(optionnel)</small><input type="text" data-rfield="badge" value="' + esc(data.badge || '') + '" placeholder="LE PLUS DEMANDÉ"></label>'
    + '<label class="block-repeater-row__label">Couleur de l\'étiquette'
    +   '<select data-rfield="badge_color"><option value="blue"' + (data.badge_color === 'rose' ? '' : ' selected') + '>Bleu</option><option value="rose"' + (data.badge_color === 'rose' ? ' selected' : '') + '>Rose</option></select></label>'
    + '<label class="block-repeater-row__label">Mise en avant'
    +   '<select data-rfield="featured"><option value="no"' + (data.featured === 'yes' ? '' : ' selected') + '>Non</option><option value="yes"' + (data.featured === 'yes' ? ' selected' : '') + '>Oui (ruban en haut avec l\'étiquette + bouton plein)</option></select></label>'
    + '<label class="block-repeater-row__label">Idéal pour… <small style="font-weight:400;opacity:.6">(affiché sous le titre : « Idéal pour <b>…</b> »)</small><input type="text" data-rfield="ideal" value="' + esc(data.ideal || '') + '" placeholder="l\'entretien régulier"></label>'
    + '<label class="block-repeater-row__label">Durée <small style="font-weight:400;opacity:.6">(pastille à côté du prix ; vide = masquée)</small><input type="text" data-rfield="duration" value="' + esc(data.duration || '') + '" placeholder="≈ 1 h 30"></label>'
    + '<label class="block-repeater-row__label">Description <small style="font-weight:400;opacity:.6">(affichée seulement si « Idéal pour » est vide ; sert aussi au référencement)</small><textarea data-rfield="desc" rows="2">' + esc(data.desc || '') + '</textarea></label>'
    + (data.note ? '<input type="hidden" data-rfield="note" value="' + esc(data.note) + '">' : '')
    + '<label class="block-repeater-row__label">Reprend le contenu d\'une autre formule <small style="font-weight:400;opacity:.6">(optionnel : la carte affichera « Tout de … plus : » et marquera ce qui s\'ajoute ; ne listez alors dans les zones que ce qui est EN PLUS)</small>'
    +   '<select data-rfield="base"><option value="">— Aucune —</option>' + (data.base ? '<option value="' + esc(data.base) + '" selected>' + esc(data.base) + '</option>' : '') + '</select></label>'
    + '<label class="block-repeater-row__label">Ce qui est repris de cette formule'
    +   '<select data-rfield="base_scope"><option value="all"' + (data.base_scope === 'interior' ? '' : ' selected') + '>Tout (intérieur et extérieur)</option><option value="interior"' + (data.base_scope === 'interior' ? ' selected' : '') + '>La partie intérieure seulement</option></select></label>'
    + zoneFields
    + '<div class="block-repeater-row__label">Prix exact (€) <small style="font-weight:400;opacity:.6">(vide = « Sur devis »)</small>' + grid + '</div>'
    + '<label class="block-repeater-row__label">Texte du bouton<input type="text" data-rfield="cta_text" value="' + esc(data.cta_text || '') + '" placeholder="Prendre RDV"></label>'
    + '<label class="block-repeater-row__label">Lien du bouton <small style="font-weight:400;opacity:.6">(vide = lien de réservation)</small><input type="text" data-rfield="cta_url" value="' + esc(data.cta_url || '') + '" placeholder="/reserver"></label>'
    + '</div>'
    + '<button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer">×</button>';
  row.querySelector('.remove-repeater-row').addEventListener('click', function() { row.remove(); });
  var baseSel = row.querySelector('[data-rfield="base"]');
  function refreshBaseOptions() {
    var own = row.querySelector('[data-rfield="title"]').value.trim().toLowerCase();
    var cur = baseSel.value;
    var titles = [];
    container.querySelectorAll('[data-rfield="title"]').forEach(function(t) {
      var v = t.value.trim();
      if (v && v.toLowerCase() !== own && titles.indexOf(v) === -1) titles.push(v);
    });
    if (cur && titles.indexOf(cur) === -1) titles.push(cur);
    baseSel.innerHTML = '<option value="">— Aucune —</option>' + titles.map(function(t) {
      return '<option value="' + esc(t) + '"' + (t === cur ? ' selected' : '') + '>' + esc(t) + '</option>';
    }).join('');
  }
  baseSel.addEventListener('focus', refreshBaseOptions);
  baseSel.addEventListener('mousedown', refreshBaseOptions);
  container.appendChild(row);
}

function addPricingItem(container, data) {
  data = data || {};
  var row = document.createElement('div');
  row.className = 'block-repeater-row';
  row.innerHTML =
    '<div class="block-repeater-row__fields">'
    + '<label class="block-repeater-row__label">Label<input type="text" data-rfield="label" value="' + esc(data.label || '') + '" placeholder="Ex: 1 à 3 places"></label>'
    + '<label class="block-repeater-row__label">Prix<input type="text" data-rfield="price" value="' + esc(data.price || '') + '" placeholder="99 €"></label>'
    + '<label class="block-repeater-row__label">Durée <small style="font-weight:400;opacity:.6">(optionnel)</small><input type="text" data-rfield="duration" value="' + esc(data.duration || '') + '" placeholder="≈ 1 h 30"></label>'
    + '<label class="block-repeater-row__label">Mise en avant<select data-rfield="featured"><option value="">Non</option><option value="1"' + (data.featured ? ' selected' : '') + '>Oui (contour foncé)</option></select></label>'
    + '<label class="block-repeater-row__label">URL CTA<input type="text" data-rfield="cta_url" value="' + esc(data.cta_url || '') + '" placeholder="#"></label>'
    + '<label class="block-repeater-row__label">Texte CTA<input type="text" data-rfield="cta_text" value="' + esc(data.cta_text || '') + '" placeholder="Réserver"></label>'
    + '<label class="block-repeater-row__label">Image'
    +   '<div class="input-row" style="gap:.35rem">'
    +     '<input type="text" data-rfield="image_url" value="' + esc(data.image_url || '') + '" placeholder="/uploads/…" style="flex:1;min-width:0">'
    +     '<button type="button" class="btn btn-secondary btn-sm pricing-media-btn">Médiathèque</button>'
    +   '</div>'
    + '</label>'
    + '</div>'
    + '<button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer">×</button>';
  row.querySelector('.remove-repeater-row').addEventListener('click', function() { row.remove(); });
  row.querySelector('.pricing-media-btn').addEventListener('click', function() {
    var imgField = row.querySelector('[data-rfield="image_url"]');
    openMediaModal(function(media) {
      imgField.value = media.webp_path || media.path || '';
    });
  });
  container.appendChild(row);
}

/* Fiche du bloc « Grille de tarifs complète » (price-finder) */
function addPriceFinderSection(container, data, open) {
  data = data || {};
  var row = document.createElement('details');
  row.className = 'block-repeater-row';
  row.style.cssText = 'display:block;border:1px solid var(--adm-border,#e4decf);border-radius:10px;padding:.5rem .75rem;margin:.5rem 0';
  if (open) row.open = true;
  function f(name, label, ph) { return '<label class="block-repeater-row__label">' + label + '<input type="text" data-rfield="' + name + '" value="' + esc(data[name] || '') + '" placeholder="' + esc(ph || '') + '"></label>'; }
  function t(name, label, ph, rows) { return '<label class="block-repeater-row__label" style="grid-column:1/-1">' + label + '<textarea data-rfield="' + name + '" rows="' + (rows || 4) + '" placeholder="' + esc(ph || '') + '" style="font-family:ui-monospace,monospace;font-size:.85em">' + esc(data[name] || '') + '</textarea></label>'; }
  var kind = data.kind || 'list';
  var kinds = [['list', 'Liste de prix'], ['table', 'Tableau par véhicule (une colonne par type)'], ['tapis', 'Tapis : tailles et minimums repris du simulateur']];
  row.innerHTML =
    '<summary style="cursor:pointer;font-weight:600;display:flex;justify-content:space-between;align-items:center;gap:.5rem"><span data-pf-title>' + esc(data.title || 'Nouvelle fiche') + '</span>'
    + '<button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer cette fiche">×</button></summary>'
    + '<div class="block-repeater-row__fields" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.5rem;margin-top:.6rem">'
    + f('title', 'Titre (H2)', 'Canapé') + f('chip', 'Nom court dans la barre', 'Canapé') + f('from', 'Prix « dès » dans la barre', 'dès 90 €')
    + f('anchor', 'Ancre (lien #…)', 'canape')
    + '<label class="block-repeater-row__label">Icône<span class="input-row icon-field"><input type="text" list="kn-icon-list" data-rfield="icon" placeholder="canape, voiture…" value="' + esc(data.icon || '') + '" style="flex:1;min-width:0"><button type="button" class="btn btn-secondary btn-sm icon-pick-btn">Choisir</button><span class="icon-field__preview"></span></span></label>'
    + f('tags', 'Étiquettes (séparées par des virgules)', 'À domicile, ≈ 1 h 30')
    + t('text', 'Texte court', '', 2)
    + f('cta_label', 'Bouton : texte', 'Réserver') + f('cta_url', 'Bouton : lien (vide = réservation)', '') + f('more_label', 'Lien secondaire : texte', 'Tout savoir…') + f('more_url', 'Lien secondaire : adresse', '/…')
    + f('keywords', 'Mots pour la recherche', 'canapé sofa divan fauteuil')
    + '<label class="block-repeater-row__label">Type de prix<select data-rfield="kind">' + kinds.map(function(k) { return '<option value="' + k[0] + '"' + (k[0] === kind ? ' selected' : '') + '>' + k[1] + '</option>'; }).join('') + '</select></label>'
    + f('columns', 'Tableau : colonnes (séparées par |)', 'Citadine | Berline / Break | SUV / 4x4 | Utilitaire') + f('first_col', 'Tableau : titre 1re colonne', 'Formule')
    + t('rows', 'Lignes de prix, une par ligne : « Libellé | prix » ou « Libellé | précision | prix ». Tableau : un prix par colonne. Badge : « Libellé [LE PLUS DEMANDÉ] ». Tapis : lignes ajoutées après les tailles du simulateur.', 'Canapé 2 à 3 places | 110', 6)
    + f('switch_1', 'Bouton à 2 choix : 1er choix (facultatif)', 'Chez vous') + f('switch_2', 'Bouton à 2 choix : 2e choix', 'Atelier de Visé') + f('hint', 'Petite mention à côté', 'Prix TVA comprise')
    + t('rows_2', 'Prix du 2e choix : mêmes lignes, dans le même ordre', '', 4)
    + f('option_title', 'Option : titre', 'Option ozone') + f('option_text', 'Option : texte', 'supprime les odeurs tenaces') + f('option_price', 'Option : prix', '+ 60 €')
    + t('note', 'Mention sous les prix', '', 2)
    + '</div>';
  row.querySelector('.remove-repeater-row').addEventListener('click', function(ev) { ev.preventDefault(); if (confirm('Supprimer cette fiche de prix ?')) row.remove(); });
  var ti = row.querySelector('[data-rfield="title"]');
  ti.addEventListener('input', function() { row.querySelector('[data-pf-title]').textContent = ti.value || 'Nouvelle fiche'; });
  container.appendChild(row);
}

function addHeroPill(container, data) {
  data = data || {};
  var styleOptions = [['white','⬜ Blanc'],['night','⬛ Sombre'],['blue','🔵 Bleu'],['cream','🟤 Cream'],['rose','🌸 Rose poudré']];
  var selHtml = '<select data-rfield="style">';
  styleOptions.forEach(function(o) {
    selHtml += '<option value="' + o[0] + '"' + (data.style === o[0] ? ' selected' : '') + '>' + o[1] + '</option>';
  });
  selHtml += '</select>';
  var row = document.createElement('div');
  row.className = 'block-repeater-row';
  row.innerHTML = '<div class="block-repeater-row__fields">'
    + '<label class="block-repeater-row__label">Texte<input type="text" data-rfield="text" value="' + esc(data.text || '') + '" placeholder="✓ À domicile"></label>'
    + '<label class="block-repeater-row__label">Style' + selHtml + '</label>'
    + '</div><button type="button" class="btn btn-danger btn-sm remove-repeater-row" title="Supprimer">×</button>';
  row.querySelector('.remove-repeater-row').addEventListener('click', function() { row.remove(); });
  container.appendChild(row);
}

function addAccordionItem(container, data) {
  data = data || {};
  var item = document.createElement('div');
  item.className = 'accordion-item';
  item.innerHTML =
    '<div class="form-group"><label>Question</label><input type="text" data-subfield="question" value="' + esc(data.question || data.q || '') + '" placeholder="Question…"></div>' +
    '<div class="form-group"><label>Réponse</label><textarea data-subfield="answer" rows="2" placeholder="Réponse…">' + esc(data.answer || data.a || '') + '</textarea></div>' +
    '<button type="button" class="remove-accordion-item" title="Supprimer">×</button>';
  item.querySelector('.remove-accordion-item').addEventListener('click', function() {
    item.remove();
  });
  container.appendChild(item);
}

/* Les formulaires ne connaissent pas toujours tous les champs d'un bloc (anciens contenus,
   champs posés à la main) : on conserve ce qu'ils n'ont pas lu au lieu de l'effacer à l'enregistrement. */
var KN_BLOCK_ALIASES = { text: ['html'], zone: ['desc'], 'price-nav': ['pills'] };
function knTagOriginals(item, form, data) {
  item._knOrig = data ? JSON.parse(JSON.stringify(data)) : {};
  form.querySelectorAll('[data-repeater]').forEach(function(box) {
    var src = item._knOrig[box.dataset.repeater];
    if (!Array.isArray(src)) return;
    var rows = Array.prototype.filter.call(box.querySelectorAll('.block-repeater-row'), function(r) { return r.closest('[data-repeater]') === box; });
    rows.forEach(function(r, i) { if (src[i] && typeof src[i] === 'object' && !Array.isArray(src[i])) r._knOrig = src[i]; });
  });
}
function serializeBlock(blockItem) {
  var data = knSerializeForm(blockItem);
  var orig = blockItem._knOrig;
  if (!orig || typeof orig !== 'object') return data;
  var skip = KN_BLOCK_ALIASES[data.type] || [];
  Object.keys(orig).forEach(function(k) {
    if (k === 'visible' || k === 'type' || k in data || skip.indexOf(k) !== -1) return;
    data[k] = orig[k];
  });
  var body = blockItem.querySelector('.block-body');
  if (body) body.querySelectorAll('[data-repeater]').forEach(function(box) {
    var key = box.dataset.repeater, out = data[key];
    if (!Array.isArray(out)) return;
    var rows = Array.prototype.filter.call(box.querySelectorAll('.block-repeater-row'), function(r) { return r.closest('[data-repeater]') === box; });
    if (rows.length !== out.length) return;
    rows.forEach(function(r, i) {
      if (!r._knOrig || !out[i] || typeof out[i] !== 'object') return;
      Object.keys(r._knOrig).forEach(function(k) { if (!(k in out[i])) out[i][k] = r._knOrig[k]; });
    });
  });
  return data;
}

function knSerializeForm(blockItem) {
  var type = blockItem.dataset.blockType;
  var body = blockItem.querySelector('.block-body');
  var data = { type: type };

  if (type === 'accordion') {
    data.items = [];
    body.querySelectorAll('.accordion-item').forEach(function(item) {
      data.items.push({
        question: item.querySelector('[data-subfield="question"]') ? item.querySelector('[data-subfield="question"]').value : '',
        answer:   item.querySelector('[data-subfield="answer"]')   ? item.querySelector('[data-subfield="answer"]').value   : '',
      });
    });
    // also collect bg + visible for accordion (skip the items container div)
    body.querySelectorAll('[data-field]').forEach(function(el) {
      if (el.dataset.field === 'items') return;
      if (el.type === 'checkbox') { if (el.checked) data[el.dataset.field] = true; return; }
      data[el.dataset.field] = el.value;
    });
    var vis = [];
    body.querySelectorAll('.vis-checks input[data-vis]').forEach(function(cb) { if (cb.checked) vis.push(cb.dataset.vis); });
    if (vis.length) data.visible = vis;
    return data;
  }

  // Types with repeater sub-items (string or array of keys)
  var repeaterTypes = {
    'services':     'items',
    'how':          ['steps','track_points'],
    'booking-steps': ['steps','space_feats','trust'],
    'domicile-atelier': ['home_services','ws_services','ws_perks'],
    'zone':         'pills',
    'hero':         ['pills','choices'],
    'list-cards':   'cards',
    'price-range':  'factors',
    'zone-photo':   ['items1','items2'],
    'moments':      'items',
    'text-links':   'links',
    'pricing':      'items',
    'vehicle-pricing': 'items',
    'contact':      ['items','how_steps'],
    'terrace-calculator': ['surfaces','options','reassure'],
    'fleet-calculator': ['cats','freqs','engs','reassure'],
    'plan-cards':   'plans',
    'price-table':  'cards',
    'price-nav':    'items',
    'price-finder': 'sections',
    'before-after': 'items',
    'logos':        'items',
    'prestation':   ['items','metas'],
    'domicile-vs-atelier': ['steps','home_items','workshop_items'],
  };

  if (repeaterTypes[type]) {
    var keys = repeaterTypes[type];
    if (typeof keys === 'string') keys = [keys];
    // Collect regular fields first
    body.querySelectorAll('[data-field]').forEach(function(el) {
      if (el.dataset.field.endsWith('_display')) return;
      if (el.type === 'checkbox') { data[el.dataset.field] = el.checked; return; }
      data[el.dataset.field] = el.value;
    });
    // Collect each repeater
    keys.forEach(function(repeaterKey) {
      var rows = [];
      body.querySelectorAll('[data-repeater="' + repeaterKey + '"] .block-repeater-row').forEach(function(row) {
        var obj = {};
        row.querySelectorAll('[data-rfield]').forEach(function(inp) {
          obj[inp.dataset.rfield] = inp.value;
        });
        rows.push(obj);
      });
      data[repeaterKey] = rows;
    });
    var vis2 = [];
    body.querySelectorAll('.vis-checks input[data-vis]').forEach(function(cb) { if (cb.checked) vis2.push(cb.dataset.vis); });
    if (vis2.length) data.visible = vis2;
    return data;
  }

  // Default: collect all data-field elements
  body.querySelectorAll('[data-field]').forEach(function(el) {
    if (el.dataset.field.endsWith('_display')) return;
    if (el.type === 'checkbox') { data[el.dataset.field] = el.checked; return; }
    data[el.dataset.field] = el.value;
  });

  // Visibility checkboxes
  var vis3 = [];
  body.querySelectorAll('.vis-checks input[data-vis]').forEach(function(cb) { if (cb.checked) vis3.push(cb.dataset.vis); });
  if (vis3.length) data.visible = vis3;

  return data;
}

/* ── Blocs types enregistrés (réutilisables d'une page à l'autre) ── */
function presetCsrf() {
  var editor = document.getElementById('block-editor');
  var form = editor ? editor.closest('form') : null;
  var inp = (form && form.querySelector('[name="csrf_token"]')) || document.getElementById('csrf-token-value');
  return inp ? inp.value : '';
}

function presetRequest(url, params) {
  var body = new URLSearchParams();
  Object.keys(params || {}).forEach(function(k) { body.set(k, params[k]); });
  body.set('csrf_token', presetCsrf());
  return fetch(url, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
    .then(function(r) { return r.json().then(function(j) { return { status: r.status, json: j }; }); });
}

function saveBlockPreset(item, btn, name, overwrite) {
  var type = item.dataset.blockType;
  if (name === undefined) {
    name = window.prompt('Nom sous lequel enregistrer ce bloc (pour le retrouver sur une autre page) :', BLOCK_TYPES[type] || type);
    if (name === null) return;
    name = name.trim();
    if (!name) return;
  }
  var params = { name: name, type: type, content: JSON.stringify(serializeBlock(item)) };
  if (overwrite) params.overwrite = '1';
  presetRequest('/admin/block-presets', params).then(function(res) {
    if (res.status === 409 && res.json.exists) {
      if (window.confirm('Un bloc porte déjà le nom « ' + name + ' ». Le remplacer ?')) saveBlockPreset(item, btn, name, true);
      return;
    }
    if (res.json && res.json.ok) {
      var orig = btn.textContent;
      btn.textContent = '✓ Enregistré';
      setTimeout(function() { btn.textContent = orig; }, 2000);
    } else {
      window.alert((res.json && res.json.error) || 'Impossible d\'enregistrer ce bloc.');
    }
  }).catch(function() { window.alert('Impossible d\'enregistrer ce bloc (erreur réseau).'); });
}

function createBlockItem(type, data) {
  var item = document.createElement('div');
  item.className = 'block-item';
  item.dataset.blockType = type;
  item.draggable = false;

  var header = document.createElement('div');
  header.className = 'block-header';
  header.innerHTML =
    '<label class="block-checkbox-wrap" title="Sélectionner">' +
      '<input type="checkbox" class="block-checkbox">' +
    '</label>' +
    '<span class="block-handle" title="Déplacer">⠿</span>' +
    '<span class="block-type-label">' + (BLOCK_TYPES[type] || type) + '</span>' +
    '<div class="block-controls">' +
      '<button type="button" class="btn btn-secondary btn-sm save-preset-btn" title="Enregistrer ce bloc pour le réutiliser sur une autre page">☆ Enregistrer</button>' +
      '<button type="button" class="btn btn-secondary btn-sm toggle-block-btn" title="Ouvrir/Fermer">▾</button>' +
    '</div>';

  var form = buildBlockForm(type, data);
  knTagOriginals(item, form, data);
  // Start collapsed
  form.style.display = 'none';
  item.classList.add('collapsed');

  item.appendChild(header);
  item.appendChild(form);

  // Le bloc entier n'est "draggable" qu'au moment où on clique sur la
  // poignée : sinon avoir draggable=true sur tout le bloc empêche de
  // sélectionner du texte à la souris dans les champs du formulaire
  // (le navigateur démarre un drag natif dès le mousedown).
  header.querySelector('.block-handle').addEventListener('mousedown', function() {
    item.draggable = true;
  });
  item.addEventListener('dragend', function() { item.draggable = false; });
  document.addEventListener('mouseup', function() { item.draggable = false; });

  header.querySelector('.toggle-block-btn').addEventListener('click', function() {
    var collapsed = item.classList.toggle('collapsed');
    form.style.display = collapsed ? 'none' : '';
    this.textContent = collapsed ? '▾' : '▴';
  });

  header.querySelector('.save-preset-btn').addEventListener('click', function(e) {
    e.stopPropagation();
    saveBlockPreset(item, this);
  });

  // Click on header label also toggles
  header.querySelector('.block-type-label').addEventListener('click', function() {
    header.querySelector('.toggle-block-btn').click();
  });

  // Checkbox selection: update bulk bar and highlight
  header.querySelector('.block-checkbox').addEventListener('change', function() {
    item.classList.toggle('selected', this.checked);
    updateBlockBulkBar();
  });

  // Drag & drop
  item.addEventListener('dragstart', function(e) {
    dragSrcEl = item;
    item.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
  });
  item.addEventListener('dragend', function() {
    item.classList.remove('dragging');
    document.querySelectorAll('.block-item').forEach(function(el) {
      el.classList.remove('drag-over');
    });
  });
  item.addEventListener('dragover', function(e) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
    if (dragSrcEl && dragSrcEl !== item) {
      item.classList.add('drag-over');
    }
  });
  item.addEventListener('dragleave', function() {
    item.classList.remove('drag-over');
  });
  item.addEventListener('drop', function(e) {
    e.preventDefault();
    item.classList.remove('drag-over');
    if (dragSrcEl && dragSrcEl !== item) {
      var list = item.parentNode;
      var items = Array.from(list.children);
      var srcIdx = items.indexOf(dragSrcEl);
      var dstIdx = items.indexOf(item);
      if (srcIdx < dstIdx) {
        list.insertBefore(dragSrcEl, item.nextSibling);
      } else {
        list.insertBefore(dragSrcEl, item);
      }
    }
  });

  return item;
}

(function initBlockEditor() {
  var editor = document.getElementById('block-editor');
  if (!editor) return;

  var toolbar = document.getElementById('block-editor-toolbar');
  var blockList = document.getElementById('block-list');
  var addBtn = document.getElementById('add-block-btn');
  var addMenu = document.getElementById('block-add-menu');
  var parentForm = editor.closest('form');

  if (!blockList || !addBtn || !addMenu) return;

  // Toggle dropdown
  addBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    addMenu.classList.toggle('open');
    if (addMenu.classList.contains('open')) loadPresets();
  });

  document.addEventListener('click', function() {
    addMenu.classList.remove('open');
  });

  // Section « Mes blocs enregistrés », rechargée à chaque ouverture du menu
  var presetBox = document.createElement('div');
  presetBox.className = 'block-add-menu__presets';
  presetBox.hidden = true;
  addMenu.appendChild(presetBox);

  function renderPresets(items) {
    presetBox.innerHTML = '';
    if (!items.length) { presetBox.hidden = true; return; }
    var title = document.createElement('div');
    title.className = 'block-add-menu__title';
    title.textContent = 'Mes blocs enregistrés';
    presetBox.appendChild(title);
    items.forEach(function(preset) {
      var row = document.createElement('div');
      row.className = 'block-add-menu__preset';
      var use = document.createElement('button');
      use.type = 'button';
      use.className = 'block-add-menu__use';
      use.innerHTML = esc(preset.name) + ' <small>' + esc(BLOCK_TYPES[preset.type] || preset.type) + '</small>';
      use.addEventListener('click', function() {
        // copie indépendante : modifier le bloc inséré ne change pas le modèle
        var copy = JSON.parse(JSON.stringify(preset.content));
        blockList.appendChild(createBlockItem(preset.type, copy));
        addMenu.classList.remove('open');
      });
      var del = document.createElement('button');
      del.type = 'button';
      del.className = 'block-add-menu__del';
      del.title = 'Supprimer ce bloc enregistré';
      del.textContent = '×';
      del.addEventListener('click', function(e) {
        e.stopPropagation();
        if (!window.confirm('Supprimer le bloc enregistré « ' + preset.name + ' » ? (les pages qui l\'utilisent ne sont pas modifiées)')) return;
        presetRequest('/admin/block-presets/' + preset.id + '/delete', {}).then(loadPresets);
      });
      row.appendChild(use);
      row.appendChild(del);
      presetBox.appendChild(row);
    });
    presetBox.hidden = false;
  }

  function loadPresets() {
    return fetch('/admin/block-presets/json', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function(r) { return r.json(); })
      .then(function(j) { renderPresets(j && j.ok ? j.items : []); })
      .catch(function() { renderPresets([]); });
  }

  // Type buttons in dropdown
  addMenu.querySelectorAll('[data-type]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var type = btn.dataset.type;
      var item = createBlockItem(type, {});
      blockList.appendChild(item);
      addMenu.classList.remove('open');
    });
  });

  // Load existing blocks
  if (window.existingBlocks && Array.isArray(window.existingBlocks)) {
    window.existingBlocks.forEach(function(blockData) {
      var item = createBlockItem(blockData.type, blockData);
      blockList.appendChild(item);
    });
  }

  // Bulk delete bar
  var bulkBar = document.createElement('div');
  bulkBar.id = 'block-bulk-bar';
  bulkBar.className = 'block-bulk-bar hidden';
  bulkBar.innerHTML =
    '<span class="block-bulk-count"></span>' +
    '<div style="display:flex;gap:.5rem">' +
      '<button type="button" class="btn btn-secondary btn-sm" id="block-deselect-btn">Désélectionner tout</button>' +
      '<button type="button" class="btn btn-danger btn-sm" id="block-delete-selected-btn">Supprimer la sélection</button>' +
    '</div>';
  editor.appendChild(bulkBar);

  window.updateBlockBulkBar = function() {
    var checked = blockList.querySelectorAll('.block-checkbox:checked');
    if (checked.length > 0) {
      bulkBar.classList.remove('hidden');
      bulkBar.querySelector('.block-bulk-count').textContent = checked.length + ' bloc' + (checked.length > 1 ? 's' : '') + ' sélectionné' + (checked.length > 1 ? 's' : '');
    } else {
      bulkBar.classList.add('hidden');
    }
  };

  bulkBar.querySelector('#block-deselect-btn').addEventListener('click', function() {
    blockList.querySelectorAll('.block-checkbox').forEach(function(cb) { cb.checked = false; });
    window.updateBlockBulkBar();
  });

  bulkBar.querySelector('#block-delete-selected-btn').addEventListener('click', function() {
    var checked = blockList.querySelectorAll('.block-checkbox:checked');
    var n = checked.length;
    if (!n) return;
    if (!confirm('Supprimer ' + n + ' bloc' + (n > 1 ? 's' : '') + ' ? Cette action est irréversible.')) return;
    checked.forEach(function(cb) { cb.closest('.block-item').remove(); });
    window.updateBlockBulkBar();
  });

  // Serialize on form submit
  if (parentForm) {
    parentForm.addEventListener('submit', function() {
      var blocks = [];
      blockList.querySelectorAll('.block-item').forEach(function(item) {
        blocks.push(serializeBlock(item));
      });
      var hidden = parentForm.querySelector('input[name="content"]');
      if (!hidden) {
        hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'content';
        parentForm.appendChild(hidden);
      }
      hidden.value = JSON.stringify(blocks);
    });
  }
})();

/* ============================================================
   Media Modal
   ============================================================ */

var mediaModalCallback = null;
var mediaModalCache    = null;  // cached items array
var mediaModalTotal    = 0;
var mediaModalOffset   = 0;
var mediaModalFilter   = null;

function openMediaModal(callback, filter) {
  mediaModalCallback = callback;
  mediaModalFilter   = filter || null;
  var overlay = document.getElementById('media-modal');
  if (!overlay) return;
  overlay.classList.remove('hidden');

  var grid = overlay.querySelector('#media-modal-grid');

  // Use cache if already loaded for same filter context
  if (mediaModalCache) {
    renderModalItems(grid, mediaModalCache, filter);
    return;
  }

  grid.innerHTML = '<p>Chargement…</p>';
  mediaModalOffset = 0;
  fetchModalPage(grid, 0, filter, true);
}

function fetchModalPage(grid, offset, filter, replace) {
  fetch('/admin/media/json?offset=' + offset)
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (replace) {
        mediaModalCache  = data.items;
        grid.innerHTML   = '';
      } else {
        mediaModalCache  = (mediaModalCache || []).concat(data.items);
      }
      mediaModalTotal  = data.total;
      mediaModalOffset = offset + data.items.length;

      // Remove existing load-more button before re-rendering
      var prev = grid.querySelector('.modal-load-more');
      if (prev) prev.remove();

      renderModalItems(grid, replace ? data.items : data.items, filter);

      if (mediaModalOffset < mediaModalTotal) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-secondary btn-sm modal-load-more';
        btn.style.cssText = 'display:block;margin:1rem auto 0;';
        btn.textContent = 'Charger plus (' + (mediaModalTotal - mediaModalOffset) + ' restants)';
        btn.addEventListener('click', function() {
          btn.textContent = 'Chargement…';
          btn.disabled = true;
          fetchModalPage(grid, mediaModalOffset, filter, false);
        });
        grid.appendChild(btn);
      }
    })
    .catch(function() {
      grid.innerHTML = '<p style="color:var(--color-danger)">Erreur lors du chargement.</p>';
    });
}

function renderModalItems(grid, items, filter) {
  var filtered = items;
  if (filter === 'image') filtered = items.filter(function(m) { return m.mime_type && m.mime_type.startsWith('image/'); });
  else if (filter === 'video') filtered = items.filter(function(m) { return m.mime_type && m.mime_type.startsWith('video/'); });

  if (!filtered.length && !grid.querySelector('.media-card')) {
    grid.innerHTML = '<p style="color:var(--color-muted)">Aucun fichier dans la médiathèque.</p>';
    return;
  }

  // Insert before load-more button
  var loadMoreBtn = grid.querySelector('.modal-load-more');
  filtered.forEach(function(m) {
    var card = document.createElement('div');
    card.className = 'media-card';
    var isImage = m.mime_type && m.mime_type.startsWith('image/');
    var isSvg   = m.mime_type === 'image/svg+xml';
    var isVideo = m.mime_type && m.mime_type.startsWith('video/');
    if (isImage) {
      var mSizes = m.sizes ? JSON.parse(m.sizes) : {};
      var mSrc   = isSvg ? m.path : (mSizes.thumb_webp || mSizes.thumb || m.path);
      card.innerHTML = '<img src="' + esc(mSrc) + '" alt="' + esc(m.alt || '') + '" loading="lazy"' + (isSvg ? ' style="object-fit:contain;background:#f5f5f5"' : '') + '>';
    } else if (isVideo) {
      var mExt = (m.original_name || '').split('.').pop().toUpperCase();
      card.innerHTML = '<div class="media-video-thumb media-video-placeholder" data-src="' + esc(m.path) + '" style="cursor:pointer"><div class="media-video-icon">&#9654;</div><span class="media-video-ext">' + mExt + '</span></div>';
    } else {
      card.innerHTML = '<div class="media-icon">📄</div>';
    }
    card.innerHTML += '<div class="media-info"><div class="media-name">' + esc(m.original_name) + '</div></div>';
    card.addEventListener('click', function() {
      var cb = mediaModalCallback;
      closeMediaModal();
      if (cb) cb(m);
    });
    if (loadMoreBtn) {
      grid.insertBefore(card, loadMoreBtn);
    } else {
      grid.appendChild(card);
    }
  });
}

function closeMediaModal() {
  var overlay = document.getElementById('media-modal');
  if (overlay) overlay.classList.add('hidden');
  mediaModalCallback = null;
}

function invalidateMediaCache() {
  mediaModalCache  = null;
  mediaModalTotal  = 0;
  mediaModalOffset = 0;
}

// Délégation au niveau du document : admin.js est chargé avant le balisage
// de #media-modal (layout admin), donc un getElementById exécuté ici
// renvoyait null et le bouton de fermeture n'était jamais branché.
document.addEventListener('click', function(e) {
  var overlay = document.getElementById('media-modal');
  if (!overlay || overlay.classList.contains('hidden')) return;
  if (e.target === overlay || e.target.closest('#media-modal .modal-close')) {
    closeMediaModal();
  }
});
document.addEventListener('keydown', function(e) {
  var overlay = document.getElementById('media-modal');
  if (e.key === 'Escape' && overlay && !overlay.classList.contains('hidden')) closeMediaModal();
});

/* ── Menu drag & drop ── */
(function initMenuDrag() {
  var list = document.getElementById('menu-items-list');
  if (!list) return;

  var menuDragSrc = null;

  function bindDrag(row) {
    row.draggable = false;
    var handle = row.querySelector('.block-handle');
    if (handle) {
      handle.addEventListener('mousedown', function() { row.draggable = true; });
    }
    document.addEventListener('mouseup', function() { row.draggable = false; });
    row.addEventListener('dragstart', function(e) {
      menuDragSrc = row;
      row.classList.add('dragging');
      e.dataTransfer.effectAllowed = 'move';
    });
    row.addEventListener('dragend', function() {
      row.classList.remove('dragging');
      list.querySelectorAll('.menu-item-row').forEach(function(r) { r.classList.remove('drag-over'); });
    });
    row.addEventListener('dragover', function(e) {
      e.preventDefault();
      if (menuDragSrc !== row) row.classList.add('drag-over');
    });
    row.addEventListener('dragleave', function() { row.classList.remove('drag-over'); });
    row.addEventListener('drop', function(e) {
      e.preventDefault();
      row.classList.remove('drag-over');
      if (menuDragSrc && menuDragSrc !== row) {
        var rows = Array.from(list.children);
        var si = rows.indexOf(menuDragSrc);
        var di = rows.indexOf(row);
        if (si < di) list.insertBefore(menuDragSrc, row.nextSibling);
        else list.insertBefore(menuDragSrc, row);
        updateMenuOrder();
      }
    });
  }

  function updateMenuOrder() {
    list.querySelectorAll('.menu-item-row').forEach(function(row, i) {
      var orderInput = row.querySelector('[data-sort-order]');
      if (orderInput) orderInput.value = i;
    });
  }

  list.querySelectorAll('.menu-item-row').forEach(bindDrag);

  // Add item button
  var addItemBtn = document.getElementById('add-menu-item-btn');
  if (addItemBtn) {
    addItemBtn.addEventListener('click', function() {
      var row = buildMenuItemRow({ label: '', url: '', target: '_self' });
      list.appendChild(row);
      bindDrag(row);
      updateMenuOrder();
    });
  }

  function buildMenuItemRow(data) {
    var row = document.createElement('li');
    row.className = 'menu-item-row';
    var order = list.children.length;
    row.innerHTML =
      '<span class="block-handle" title="Déplacer">⠿</span>' +
      '<input type="hidden" data-sort-order name="items[' + order + '][sort_order]" value="' + order + '">' +
      '<input type="text" name="items[' + order + '][label]" value="' + esc(data.label || '') + '" placeholder="Label" style="flex:1">' +
      '<input type="text" name="items[' + order + '][url]" value="' + esc(data.url || '') + '" placeholder="URL" style="flex:2">' +
      '<select name="items[' + order + '][target]" style="width:130px">' +
        '<option value="_self"' + (data.target === '_self' ? ' selected' : '') + '>Même onglet</option>' +
        '<option value="_blank"' + (data.target === '_blank' ? ' selected' : '') + '>Nouvel onglet</option>' +
      '</select>' +
      '<button type="button" class="btn btn-danger btn-sm" onclick="this.closest(\'li\').remove()">×</button>';
    return row;
  }
})();

/* ── Escape helper ── */
function esc(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/"/g, '&quot;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

/* ── Upload drag & drop on media index ── */
(function initUploadZone() {
  var zone = document.getElementById('upload-zone');
  var fileInput = document.getElementById('upload-file');
  var uploadForm = document.getElementById('upload-form');
  if (!zone || !fileInput || !uploadForm) return;

  var label = zone.querySelector('label');
  var labelHtml = label ? label.innerHTML : '';

  function isHeic(file) {
    return /^image\/hei[cf]/i.test(file.type || '') || /\.hei[cf]$/i.test(file.name || '');
  }

  // libheif (WebAssembly, LGPL-3.0 — voir assets/vendor/libheif-LICENSE.txt), chargé uniquement
  // quand une photo HEIC est choisie : le décodage se fait dans le navigateur, rien n'est envoyé à un tiers.
  function loadHeicLib() {
    // Le bundle expose une fabrique `libheif()` ; on attend que le décodeur WebAssembly soit prêt.
    // (le module est renvoyé dans un objet : il possède une méthode then(), qui perturberait la promesse)
    function init() {
      return new Promise(function(resolve, reject) {
        var mod = window.libheif();
        var tries = 0;
        (function wait() {
          if (typeof mod.HeifDecoder === 'function') return resolve({ lib: mod });
          if (++tries > 200) return reject(new Error('lib'));
          setTimeout(wait, 50);
        })();
      });
    }
    if (window.__heifBox) return Promise.resolve(window.__heifBox);
    var ready = typeof window.libheif === 'function' ? Promise.resolve() : new Promise(function(resolve, reject) {
      var sc = document.createElement('script');
      sc.src = '/public/assets/vendor/libheif-bundle.js';
      sc.onload = function() { typeof window.libheif === 'function' ? resolve() : reject(new Error('lib')); };
      sc.onerror = function() { reject(new Error('lib')); };
      document.head.appendChild(sc);
    });
    return ready.then(init).then(function(box) { window.__heifBox = box; return box; });
  }

  // Décode le HEIC en pixels (orientation appliquée par libheif), puis réduit à 2560 px max
  // (le serveur ramène ensuite à 1920 px) pour rester sous la limite d'envoi avec les gros fichiers d'iPhone.
  function convertHeic(file) {
    return Promise.all([loadHeicLib(), file.arrayBuffer()]).then(function(r) {
      var images = new r[0].lib.HeifDecoder().decode(new Uint8Array(r[1]));
      if (!images || !images.length) throw new Error('heic');
      var image = images[0];
      var w = image.get_width(), h = image.get_height();
      var full = document.createElement('canvas');
      full.width = w; full.height = h;
      var ctx = full.getContext('2d');
      var data = ctx.createImageData(w, h);
      return new Promise(function(resolve, reject) {
        image.display(data, function(out) { out ? resolve() : reject(new Error('heic')); });
      }).then(function() {
        ctx.putImageData(data, 0, 0);
        var scale = Math.min(1, 2560 / Math.max(w, h));
        var out = full;
        if (scale < 1) {
          out = document.createElement('canvas');
          out.width = Math.round(w * scale); out.height = Math.round(h * scale);
          out.getContext('2d').drawImage(full, 0, 0, out.width, out.height);
        }
        return new Promise(function(resolve, reject) {
          out.toBlob(function(b) { b ? resolve(b) : reject(new Error('canvas')); }, 'image/jpeg', 0.88);
        });
      });
    }).then(function(jpeg) {
      var name = (file.name || 'photo').replace(/\.hei[cf]$/i, '') + '.jpg';
      return new File([jpeg], name, { type: 'image/jpeg', lastModified: Date.now() });
    });
  }

  function send(file) {
    if (!isHeic(file)) { uploadForm.submit(); return; }
    if (label) label.innerHTML = '<strong>Conversion de la photo iPhone (HEIC) en JPEG…</strong><br><small>Quelques secondes, ne fermez pas la page.</small>';
    convertHeic(file).then(function(jpegFile) {
      var dt = new DataTransfer();
      dt.items.add(jpegFile);
      fileInput.files = dt.files;
      uploadForm.submit();
    }).catch(function() {
      if (label) label.innerHTML = labelHtml;
      fileInput.value = '';
      window.alert('Cette photo HEIC n\'a pas pu être convertie. Exportez-la en JPEG depuis votre iPhone (Réglages › Appareil photo › Formats › « Le plus compatible »), puis réessayez.');
    });
  }

  zone.addEventListener('dragover', function(e) {
    e.preventDefault();
    zone.classList.add('drag-over');
  });
  zone.addEventListener('dragleave', function() { zone.classList.remove('drag-over'); });
  zone.addEventListener('drop', function(e) {
    e.preventDefault();
    zone.classList.remove('drag-over');
    if (e.dataTransfer.files.length) {
      fileInput.files = e.dataTransfer.files;
      send(fileInput.files[0]);
    }
  });
  fileInput.addEventListener('change', function() {
    if (fileInput.files.length) send(fileInput.files[0]);
  });
})();

/* ── Name + Alt AJAX save (media library) ── */
(function initMetaSave() {
  var csrf = document.getElementById('csrf-token-value');
  if (!csrf) return;
  document.querySelectorAll('.meta-save-btn').forEach(function(btn) {
    if (btn.dataset.bound) return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', function() {
      var card = btn.closest('[data-media-id]');
      var id   = card ? card.dataset.mediaId : null;
      if (!id) return;
      var name = (card.querySelector('.name-input') || {}).value || '';
      var alt  = (card.querySelector('.alt-input')  || {}).value || '';
      btn.textContent = '…'; btn.disabled = true;
      fetch('/admin/media/meta', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + encodeURIComponent(id) + '&name=' + encodeURIComponent(name) + '&alt=' + encodeURIComponent(alt) + '&csrf_token=' + encodeURIComponent(csrf.value),
      }).then(function(r) { return r.json(); }).then(function(data) {
        btn.textContent = data.ok ? 'Sauvegardé ✓' : 'Erreur';
        btn.disabled = false;
        setTimeout(function() { btn.textContent = 'Sauvegarder'; }, 2000);
      }).catch(function() { btn.textContent = 'Erreur'; btn.disabled = false; });
    });
  });
})();

/* ── Delete confirmation ── */
document.querySelectorAll('.confirm-delete').forEach(function(form) {
  form.addEventListener('submit', function(e) {
    if (!confirm('Confirmer la suppression ?')) e.preventDefault();
  });
});

/* ── Highlight active sidebar link ── */
(function highlightSidebarLink() {
  var path = window.location.pathname;
  document.querySelectorAll('.sidebar nav a').forEach(function(a) {
    if (a.getAttribute('href') === path) {
      a.classList.add('active');
    }
  });
})();

/* ── Sélecteur d'icônes ─────────────────────────────────────── */
var iconModalCallback = null;

function knIconSvg(name) {
  var lib = window.KN_ICON_LIBRARY || [];
  for (var i = 0; i < lib.length; i++) {
    if (lib[i].name === name) return lib[i].svg;
  }
  return '';
}

/* Aperçu à droite du champ, mis à jour à chaque frappe */
function refreshIconPreview(field) {
  var wrap = field.closest('.icon-field');
  if (!wrap) return;
  var prev = wrap.querySelector('.icon-field__preview');
  if (!prev) return;
  var svg = knIconSvg(field.value.trim());
  prev.innerHTML = svg;
  prev.classList.toggle('is-empty', !svg);
  prev.title = svg ? field.value.trim() : 'Icône inconnue';
}

function openIconModal(callback) {
  iconModalCallback = callback;
  var overlay = document.getElementById('icon-modal');
  if (!overlay) return;
  overlay.classList.remove('hidden');
  var search = document.getElementById('icon-modal-search');
  if (search) { search.value = ''; search.focus(); }
  renderIconGrid('');
}

function renderIconGrid(query) {
  var grid = document.getElementById('icon-modal-grid');
  if (!grid) return;
  var lib = window.KN_ICON_LIBRARY || [];
  query = (query || '').toLowerCase().trim();

  var groups = {};
  lib.forEach(function(ic) {
    if (query && ic.name.toLowerCase().indexOf(query) === -1) return;
    (groups[ic.group] = groups[ic.group] || []).push(ic);
  });

  var html = '';
  Object.keys(groups).forEach(function(g) {
    html += '<p class="icon-grid__group">' + g + '</p><div class="icon-grid__items">';
    groups[g].forEach(function(ic) {
      html += '<button type="button" class="icon-grid__item" data-icon-name="' + esc(ic.name) + '" title="' + esc(ic.name) + '">'
           +    ic.svg + '<span>' + esc(ic.name) + '</span></button>';
    });
    html += '</div>';
  });
  if (html === '') html = '<p style="color:var(--color-muted)">Aucune icône ne correspond.</p>';
  grid.innerHTML = html;
}

document.addEventListener('DOMContentLoaded', function() {
  var overlay = document.getElementById('icon-modal');
  if (!overlay) return;

  var search = document.getElementById('icon-modal-search');
  if (search) search.addEventListener('input', function() { renderIconGrid(search.value); });

  overlay.querySelector('.modal-close').addEventListener('click', function() { overlay.classList.add('hidden'); });
  overlay.addEventListener('click', function(e) { if (e.target === overlay) overlay.classList.add('hidden'); });

  overlay.addEventListener('click', function(e) {
    var item = e.target.closest('.icon-grid__item');
    if (!item) return;
    if (iconModalCallback) iconModalCallback(item.dataset.iconName);
    overlay.classList.add('hidden');
  });
});

/* Aperçu des champs icône déjà présents au chargement (formulaires
   statiques comme les Réglages — le bloc éditeur gère les siens lui-même) */
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.icon-field input').forEach(function(f) { refreshIconPreview(f); });
});

/* Délégation : vaut pour les champs créés dynamiquement */
document.addEventListener('click', function(e) {
  var btn = e.target.closest('.icon-pick-btn');
  if (!btn) return;
  var wrap  = btn.closest('.icon-field');
  var field = wrap && wrap.querySelector('input');
  if (!field) return;
  openIconModal(function(name) {
    field.value = name;
    refreshIconPreview(field);
  });
});

document.addEventListener('input', function(e) {
  if (e.target.closest('.icon-field')) refreshIconPreview(e.target);
});
