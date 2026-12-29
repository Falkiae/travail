/* ============================================================
   Keepnew — Public JS (vanilla, no dependencies)
   ============================================================ */

(function () {
  'use strict';

  /* ── FAQ Accordion ─────────────────────────────────────────── */
  function initFaq() {
    var items = document.querySelectorAll('.kn-faq__item');
    if (!items.length) return;

    items.forEach(function (item) {
      var btn = item.querySelector('.kn-faq__question');
      if (!btn) return;

      btn.addEventListener('click', function () {
        var isOpen = item.classList.contains('is-open');

        // Close all
        items.forEach(function (el) {
          el.classList.remove('is-open');
        });

        // Toggle current
        if (!isOpen) {
          item.classList.add('is-open');
        }
      });
    });
  }

  /* ── Smooth Scroll ─────────────────────────────────────────── */
  function initSmoothScroll() {
    var anchors = document.querySelectorAll('a[href^="#"]');
    anchors.forEach(function (link) {
      link.addEventListener('click', function (e) {
        var hash = link.getAttribute('href');
        if (hash === '#') return;
        var target = document.querySelector(hash);
        if (!target) return;
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        // Update URL without jumping
        if (history.pushState) {
          history.pushState(null, '', hash);
        }
      });
    });
  }

  /* ── Mobile Nav Toggle ─────────────────────────────────────── */
  function initMobileNav() {
    var toggle = document.querySelector('.kn-nav__toggle');
    var mobile = document.querySelector('.kn-nav__mobile');
    if (!toggle || !mobile) return;

    var nav = toggle.closest('.kn-nav');
    function place() {
      if (!nav) return;
      var bottom = Math.max(0, Math.round(nav.getBoundingClientRect().bottom));
      document.documentElement.style.setProperty('--kn-mnav-top', bottom + 'px');
    }
    function close() {
      mobile.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function () {
      place();
      mobile.classList.toggle('is-open');
      var expanded = mobile.classList.contains('is-open');
      toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    });
    // Le menu suit la barre si elle bouge (barre du haut qui disparaît au défilement)
    window.addEventListener('scroll', function () { if (mobile.classList.contains('is-open')) place(); }, { passive: true });
    window.addEventListener('resize', place);
    // Un lien d'ancre (#canape…) ferme le menu
    mobile.addEventListener('click', function (e) {
      var a = e.target.closest ? e.target.closest('a') : null;
      if (a && (a.getAttribute('href') || '').indexOf('#') !== -1) close();
    });
  }

  /* ── Transparent Nav Scroll ──────────────────────────────── */
  function initNavScroll() {
    var nav = document.querySelector('.kn-nav--transparent');
    if (!nav) return;
    function onScroll() {
      if (window.scrollY > 40) {
        nav.classList.add('kn-nav--scrolled');
      } else {
        nav.classList.remove('kn-nav--scrolled');
      }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ── Menu masqué en descendant, réaffiché en remontant ────── */
  function initNavAutoHide() {
    var nav = document.querySelector('.kn-nav');
    if (!nav) return;
    var mobile = document.querySelector('.kn-nav__mobile');
    var lastY = Math.max(0, window.scrollY || 0), hidden = false, queued = false;
    function set(h) {
      if (h === hidden) return;
      hidden = h;
      nav.classList.toggle('kn-nav--hidden', h);
      // La barre des tarifs (et tout autre élément calé sous le menu) suit.
      try { window.dispatchEvent(new CustomEvent('kn:nav', { detail: { hidden: h } })); } catch (e) {}
    }
    function upd() {
      queued = false;
      var max = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
      // Rebond iOS (haut ou bas de page) : position bornée, pas de faux mouvement.
      var y = Math.min(max, Math.max(0, window.scrollY || 0));
      var dy = y - lastY;
      var keep = (mobile && mobile.classList.contains('is-open')) ||
        !!nav.querySelector(':focus-visible') ||
        nav.querySelector('.kn-nav__has-mega.is-open, .kn-nav__has-drop.is-open, .kn-nav__has-mega:hover, .kn-nav__has-drop:hover');
      if (y <= nav.offsetHeight + 40 || keep) { set(false); lastY = y; return; }
      if (Math.abs(dy) < 6) return; // petits tremblements du doigt ignorés
      set(dy > 0);
      lastY = y;
    }
    window.addEventListener('scroll', function () { if (!queued) { queued = true; window.requestAnimationFrame(upd); } }, { passive: true });
    // Retour au clavier dans le menu : il réapparaît.
    nav.addEventListener('focusin', function (e) {
      try { if (e.target.matches(':focus-visible')) set(false); } catch (err) {}
    });
    window.KN_navHidden = function () { return hidden; };
  }

  /* ── Vidéos : chargées et lues seulement quand elles sont à l'écran ── */
  function initVideos() {
    var vids = document.querySelectorAll('video[data-kn-autoplay]');
    if (!vids.length) return;
    var net = navigator.connection || {};
    // Animations réduites ou économie de données : l'image d'attente et un bouton de lecture.
    if ((window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) || net.saveData) {
      vids.forEach(function (v) { v.controls = true; v.removeAttribute('aria-hidden'); });
      return;
    }
    function play(v) {
      if (v.hasAttribute('muted')) v.muted = true;
      var p = v.play();
      // Lecture refusée par le téléphone (mode économie d'énergie) : on laisse la main au visiteur.
      if (p && p.catch) p.catch(function (e) { if (e && e.name === 'NotAllowedError') { v.controls = true; v.knDone = true; } });
    }
    if (!('IntersectionObserver' in window)) { vids.forEach(play); return; }
    var io = new IntersectionObserver(function (list) {
      list.forEach(function (x) {
        var v = x.target;
        if (v.knDone) return;
        if (x.intersectionRatio >= 0.2) { if (!v.knSeen || v.knAway) { v.knSeen = true; v.knAway = false; play(v); } }
        else if (!x.isIntersecting && v.knSeen && !v.paused) { v.knAway = true; v.pause(); } // mise en pause par le visiteur respectée
      });
    }, { threshold: [0, 0.2] });
    vids.forEach(function (v) { io.observe(v); });
  }

  /* ── Init ──────────────────────────────────────────────────── */
  document.addEventListener('DOMContentLoaded', function () {
    initFaq();
    initSmoothScroll();
    initMobileNav();
    initNavScroll();
    initNavAutoHide();
  });
  // Après le reste de la page : la vidéo ne retarde ni le texte ni les images.
  if (document.readyState === 'complete') initVideos();
  else window.addEventListener('load', initVideos);
}());

// Dropdown & mega menu toggle
document.querySelectorAll('.kn-nav__has-drop, .kn-nav__has-mega').forEach(function(el) {
  el.addEventListener('mouseenter', function() { el.classList.add('open'); });
  el.addEventListener('mouseleave', function() { el.classList.remove('open'); });
});
