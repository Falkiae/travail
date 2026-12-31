<?php
/**
 * Statistiques anonymes pour la plateforme de réservation (Finances › Parcours) :
 * compter une visite et savoir d'où elle vient (Google Ads, Google, Facebook…).
 *
 * Sans cookie, sans stockage dans le navigateur, sans donnée personnelle : l'origine
 * passe d'une page à l'autre par le lien cliqué (?kn_o=…), ajouté au moment du clic et
 * retiré de l'adresse dès l'arrivée. Le HTML, donc Google, ne voit jamais ce paramètre.
 *
 * Seul keepnew.be compte. Ailleurs (test, préproduction, développement), le formulaire
 * lit window.knOrigine === false et ne compte rien non plus.
 * À placer avant Google Tag Manager, pour que l'adresse mesurée soit la bonne.
 */
$__visitOrigin = null;
if (\App\Core\SiteAddress::officialHost($_SERVER) === \App\Core\SiteAddress::MAIN_HOST) {
    $__visitOrigin = 'https://booking.keepnew.be';
    try { $__visitOrigin = \App\Core\BookingApi::publicOrigin(\App\Core\Database::getInstance()); } catch (\Throwable $e) {}
}
?>
<script>
<?php if ($__visitOrigin === null): ?>
window.knOrigine = false;
<?php else: ?>
(function () {
  try {
    var here = new URL(location.href), q = here.searchParams, st = history.state || {};
    var low = function (k) { return (q.get(k) || '').toLowerCase(); };
    var ref = null;
    try { ref = new URL(document.referrer); } catch (e) {}
    var inside = !!ref && ref.origin === location.origin;

    // Mêmes règles que le formulaire (visitSource dans widget.js, côté plateforme)
    function source() {
      var src = low('utm_source'), host = ref ? ref.hostname : '';
      if (low('gclid') || low('gbraid') || low('wbraid') || (/google/.test(src) && /cpc|ppc|paid/.test(low('utm_medium')))) return 'google-ads';
      if (low('kn_cart') || low('utm_medium') === 'email' || /brevo|newsletter/.test(src) || /^mail\.|android\.gm$/.test(host)) return 'mails';
      if (low('fbclid') || /facebook|instagram|meta|^fb$|^ig$/.test(src) || /(^|\.)(facebook|instagram)\.com$/.test(host)) return 'meta';
      if (/google/.test(src) || (!src && /(^|\.)google\./.test(host))) return 'google';
      return src || (host && !/(^|\.)keepnew\.be$/.test(host)) ? 'autres' : 'direct';
    }
    var known = /^(google-ads|google|meta|mails|autres|direct)$/;
    var passed = q.get('kn_o');
    var origin = known.test(passed || '') ? passed : (known.test(st.knO || '') ? st.knO : source());
    window.knOrigine = origin;
    if (passed !== null) q.delete('kn_o');
    // Gardée avec cette page de l'historique : recharger ou revenir en arrière ne la perd pas
    history.replaceState(Object.assign({}, st, { knO: origin }), '', here.pathname + here.search + here.hash);

    // Lien interne qui transmet l'origine (aussi utilisé par la croix du formulaire)
    window.knLien = function (url) {
      try {
        var u = new URL(url, location.href);
        if (u.origin !== location.origin) return url;
        u.searchParams.set('kn_o', origin);
        return u.href;
      } catch (e) { return url; }
    };
    // Sur window, donc après les autres écouteurs : le suivi des clics voit l'adresse d'origine
    function carry(ev) {
      var a = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
      if (!a || ev.defaultPrevented || a.origin !== location.origin || a.hasAttribute('download')) return;
      if (a.hash && a.pathname === location.pathname && a.search === location.search) return;
      var href = a.getAttribute('href');
      a.href = window.knLien(a.href);
      setTimeout(function () { a.setAttribute('href', href); }, 0);
    }
    window.addEventListener('click', carry);
    window.addEventListener('auxclick', carry);

    // Une visite commence : page ouverte depuis l'extérieur, ni rechargée, ni retrouvée en arrière
    var nav = performance.getEntriesByType('navigation')[0];
    if (inside || passed !== null || window.top !== window || !navigator.sendBeacon || (nav && nav.type !== 'navigate')) return;
    var count = function () {
      navigator.sendBeacon(<?php echo json_encode($__visitOrigin . '/api/visite', JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?>,
        JSON.stringify({ d: Math.min(screen.width, screen.height) < 600 ? 'phone' : 'desktop', s: origin }));
    };
    // Page préparée à l'avance par le navigateur : elle ne compte que si on la regarde
    if (document.prerendering) document.addEventListener('prerenderingchange', count, { once: true });
    else count();
  } catch (e) {}
})();
<?php endif; ?>
</script>
