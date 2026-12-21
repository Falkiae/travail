<?php
$isEdit = !empty($page);
$action = $isEdit ? '/admin/pages/' . (int)$page['id'] . '/edit' : '/admin/pages/new';
$existingBlocks = $isEdit && !empty($page['content']) ? json_decode($page['content'], true) : [];
if (!is_array($existingBlocks)) $existingBlocks = [];
$status   = $page['status'] ?? 'draft';
$isLive   = $status === 'published';
$slugVal  = $page['slug'] ?? '';
$template = $page['template'] ?? 'page';
$robots   = $page['robots'] ?? 'index,follow';
$publicUrl = $template === 'home' ? '/' : '/' . $slugVal;
$pe = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
?>
<script>window.existingBlocks = <?= json_encode($existingBlocks, JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>

<form method="POST" action="<?= $pe($action) ?>" id="pe-form" class="pe" data-live="<?= $isLive ? '1' : '0' ?>">
  <input type="hidden" name="csrf_token" value="<?= $pe($csrf_token) ?>">
  <input type="hidden" name="content" value="<?= $pe($page['content'] ?? '') ?>">
  <input type="hidden" name="_tab" id="pe-tab-field" value="content">

  <div class="pe-top">
    <a href="/admin/pages" class="pe-back" title="Retour aux pages">←</a>
    <div class="pe-titlebox">
      <input type="text" id="title" name="title" class="pe-title" value="<?= $pe($page['title'] ?? '') ?>" placeholder="Titre de la page" required aria-label="Titre de la page">
      <div class="pe-statusline">
        <span class="pe-chip <?= $isLive ? 'pe-chip--live' : 'pe-chip--draft' ?>"><?= $isLive ? 'En ligne' : 'Brouillon' ?></span>
        <span id="pe-dirty" class="pe-dirty">Tout est enregistré</span>
        <?php if ($isEdit && $isLive): ?>
        <a href="<?= $pe($publicUrl) ?>" target="_blank" rel="noopener" class="pe-url">keepnew.be<?= $pe($publicUrl === '/' ? '' : $publicUrl) ?> ↗</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="pe-actions">
      <button type="button" id="pe-open-preview" class="btn btn-secondary">Voir l'aperçu</button>
      <?php if ($isLive): ?>
      <button type="submit" class="btn">Publier les modifications</button>
      <?php else: ?>
      <button type="submit" class="btn btn-secondary">Enregistrer le brouillon</button>
      <button type="submit" name="publish" value="1" class="btn">Publier</button>
      <?php endif; ?>
    </div>
  </div>

  <nav class="kn-tabs pe-tabs" aria-label="Sections de l'éditeur">
    <a href="#contenu" data-pe-tab="content" class="on">Contenu</a>
    <a href="#seo" data-pe-tab="seo">Référencement &amp; réglages</a>
  </nav>

  <!-- ===== Contenu : structure / aperçu / bloc sélectionné ===== -->
  <section class="pe-work" data-pe-panel="content">
    <aside class="pe-outline">
      <div class="pe-colhead">Structure <span id="pe-count"></span></div>
      <ol id="pe-outline-list" class="pe-olist"></ol>
      <button type="button" class="pe-addbtn" data-pe-add="end">+ Ajouter un bloc</button>
    </aside>

    <div class="pe-stage">
      <div class="pe-stagebar">
        <div class="pe-seg" role="group" aria-label="Taille de l'aperçu">
          <button type="button" class="on" data-pe-device="desktop">Ordinateur</button>
          <button type="button" data-pe-device="mobile">Mobile</button>
        </div>
        <span id="pe-pstate" class="pe-pstate">Aperçu en direct</span>
      </div>
      <div class="pe-framewrap" id="pe-framewrap">
        <iframe class="pe-frame is-front" title="Aperçu de la page" tabindex="-1"></iframe>
        <iframe class="pe-frame" title="Aperçu de la page (chargement)" tabindex="-1" aria-hidden="true"></iframe>
        <div class="pe-empty" id="pe-empty" hidden>
          <p><strong>La page est vide.</strong><br>Ajoutez un premier bloc : un bandeau, un texte, une grille de tarifs…</p>
          <button type="button" class="btn" data-pe-add="end">+ Ajouter un bloc</button>
        </div>
      </div>
    </div>

    <aside class="pe-inspector" id="pe-inspector">
      <div class="pe-inspector__none" id="pe-none">
        <p>Cliquez sur un bloc dans l'aperçu ou dans la structure pour le modifier ici.</p>
      </div>
      <div class="pe-inspector__head" id="pe-head" hidden>
        <div>
          <small>Bloc sélectionné</small>
          <strong id="pe-sel-type"></strong>
        </div>
        <button type="button" class="pe-x" data-pe-act="close" title="Fermer">✕</button>
      </div>
      <div class="pe-inspector__acts" id="pe-acts" hidden>
        <button type="button" data-pe-act="up" title="Monter">↑</button>
        <button type="button" data-pe-act="down" title="Descendre">↓</button>
        <button type="button" data-pe-act="dup">Dupliquer</button>
        <button type="button" data-pe-act="preset" title="Le réutiliser sur une autre page">☆ Modèle</button>
        <button type="button" data-pe-act="del" class="pe-danger">Supprimer</button>
      </div>
      <div id="block-editor">
        <div class="block-editor-toolbar" id="block-editor-toolbar" hidden>
          <button type="button" id="add-block-btn">+</button>
          <div id="block-add-menu" class="block-add-menu">
            <?php /* menu historique gardé caché : l'éditeur utilise la fenêtre « Ajouter un bloc » */ ?>
            <button type="button" data-type="heading">Titre</button>
          </div>
        </div>
        <div id="block-list"></div>
      </div>
    </aside>
  </section>

  <!-- ===== Référencement & réglages ===== -->
  <section class="pe-seo" data-pe-panel="seo" hidden>
    <div class="pe-seo__main">
      <div class="card">
        <div class="card-title">Sur Google</div>
        <div class="form-group">
          <label for="meta_title">Titre affiché dans Google</label>
          <input type="text" id="meta_title" name="meta_title" maxlength="70" value="<?= $pe($page['meta_title'] ?? '') ?>" placeholder="Si vide : le titre de la page">
          <div class="pe-count" id="pe-mt-count"></div>
        </div>
        <div class="form-group">
          <label for="meta_description">Description affichée dans Google</label>
          <textarea id="meta_description" name="meta_description" maxlength="160" rows="3" placeholder="Deux phrases qui donnent envie de cliquer : ce que vous faites, où, et pourquoi vous."><?= $pe($page['meta_description'] ?? '') ?></textarea>
          <div class="pe-count" id="pe-md-count"></div>
        </div>
        <div class="form-group">
          <label for="slug">Adresse de la page</label>
          <div class="pe-slug">
            <span>keepnew.be/</span>
            <input type="text" id="slug" name="slug" value="<?= $pe($slugVal) ?>" <?= $isEdit ? 'readonly data-existing="1"' : '' ?> placeholder="creee-depuis-le-titre">
            <?php if ($isEdit): ?><button type="button" id="slug-unlock" class="btn btn-secondary btn-sm">Modifier l'adresse</button><?php endif; ?>
          </div>
          <?php if ($isEdit): ?><p class="pe-help">Si vous changez l'adresse, l'ancienne redirige automatiquement vers la nouvelle : les liens existants continuent de marcher.</p><?php endif; ?>
        </div>
      </div>

      <div class="card">
        <div class="card-title">Partage sur les réseaux</div>
        <div class="pe-og">
          <div class="pe-og__img" id="pe-og-img"></div>
          <div>
            <p class="pe-help">L'image qui s'affiche quand quelqu'un partage la page sur Facebook, WhatsApp ou LinkedIn.</p>
            <input type="hidden" id="og_image" name="og_image" value="<?= $pe($page['og_image'] ?? '') ?>">
            <div class="pe-row">
              <button type="button" class="btn btn-secondary btn-sm" id="pe-og-pick">Choisir une image</button>
              <button type="button" class="btn btn-secondary btn-sm" id="pe-og-hero">Utiliser celle du bandeau</button>
              <button type="button" class="btn btn-secondary btn-sm" id="pe-og-clear">Retirer</button>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-title">Réglages de la page</div>
        <div class="form-row">
          <div class="form-group">
            <label for="template">Mise en page</label>
            <select id="template" name="template">
              <?php foreach (['page' => 'Page standard', 'service' => 'Page prestation', 'home' => "Page d'accueil", 'blog-list' => 'Liste des articles', 'portfolio' => 'Réalisations', 'reservation' => 'Réservation (plein écran, sans menu)'] as $v => $l): ?>
              <option value="<?= $pe($v) ?>" <?= $template === $v ? 'selected' : '' ?>><?= $pe($l) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="lang">Langue</label>
            <select id="lang" name="lang">
              <option value="fr" <?= ($page['lang'] ?? 'fr') === 'fr' ? 'selected' : '' ?>>Français</option>
              <option value="nl" <?= ($page['lang'] ?? 'fr') === 'nl' ? 'selected' : '' ?>>Nederlands</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="status">Statut</label>
            <select id="status" name="status">
              <option value="published" <?= $isLive ? 'selected' : '' ?>>En ligne</option>
              <option value="draft" <?= !$isLive ? 'selected' : '' ?>>Brouillon (invisible pour les visiteurs)</option>
            </select>
          </div>
          <div class="form-group">
            <label>&nbsp;</label>
            <label class="pe-check"><input type="checkbox" id="pe-indexable" <?= strpos($robots, 'noindex') === false ? 'checked' : '' ?>> Visible dans Google</label>
            <input type="hidden" id="robots" name="robots" value="<?= $pe($robots) ?>">
          </div>
        </div>
        <details class="pe-adv">
          <summary>Avancé</summary>
          <div class="form-group">
            <label for="canonical_url">Adresse canonique <small>(seulement si cette page copie le contenu d'une autre)</small></label>
            <input type="text" id="canonical_url" name="canonical_url" value="<?= $pe($page['canonical_url'] ?? '') ?>" placeholder="https://keepnew.be/…">
          </div>
        </details>
      </div>
    </div>

    <aside class="pe-seo__side">
      <div class="card">
        <div class="card-title">Aperçu dans Google</div>
        <div class="pe-serp">
          <div class="pe-serp__site"><span class="pe-serp__fav">K</span><div><b>Keepnew</b><small id="pe-serp-url">keepnew.be</small></div></div>
          <div class="pe-serp__title" id="pe-serp-title"></div>
          <div class="pe-serp__desc" id="pe-serp-desc"></div>
        </div>
      </div>
      <div class="card">
        <div class="card-title">À vérifier</div>
        <ul class="pe-checks" id="pe-checks"></ul>
      </div>
    </aside>
  </section>
</form>

<!-- Fenêtre « Ajouter un bloc » -->
<div class="pe-modal" id="pe-addmodal" hidden>
  <div class="pe-modal__box" role="dialog" aria-modal="true" aria-labelledby="pe-addmodal-t">
    <div class="pe-modal__head">
      <div>
        <h2 id="pe-addmodal-t">Ajouter un bloc</h2>
        <p id="pe-addmodal-sub"></p>
      </div>
      <button type="button" class="pe-x" data-pe-close>✕</button>
    </div>
    <div class="pe-modal__body">
      <nav class="pe-cats" id="pe-cats"></nav>
      <div class="pe-modal__main">
        <input type="search" id="pe-search" class="pe-search" placeholder="Rechercher un bloc…" autocomplete="off">
        <div class="pe-cards" id="pe-cards"></div>
        <p class="pe-tip">Astuce : un bloc bien réglé peut être gardé avec « ☆ Modèle » pour le réutiliser sur une autre page.</p>
      </div>
    </div>
  </div>
</div>
<script src="/public/assets/page-editor.js?v=<?= @filemtime(ROOT_PATH . '/public/assets/page-editor.js') ?: 1 ?>" defer></script>
