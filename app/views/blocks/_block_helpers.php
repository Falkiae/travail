<?php

function knGetMediaByPath(string $path): ?array
{
    static $cache = [];
    if (isset($cache[$path])) return $cache[$path];
    try {
        $pdo = \App\Core\Database::getInstance();
        $stmt = $pdo->prepare('SELECT path, webp_path, sizes, width, height FROM kn_media WHERE path = ? OR webp_path = ? LIMIT 1');
        $stmt->execute([$path, $path]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        $cache[$path] = $row;
        return $row;
    } catch (\Exception $e) {
        $cache[$path] = null;
        return null;
    }
}

function knImage(string $src, string $alt = '', array $opts = []): string
{
    if (!$src) return '';
    $loading  = isset($opts['loading']) ? $opts['loading'] : 'lazy';
    $class    = isset($opts['class']) ? $opts['class'] : '';
    $imgSizes = isset($opts['imgSizes']) ? $opts['imgSizes'] : '100vw';
    $style    = isset($opts['style']) ? $opts['style'] : '';

    $media = knGetMediaByPath($src);

    $origPath = $media && !empty($media['path']) ? $media['path'] : $src;
    $webp  = $media && !empty($media['webp_path']) ? $media['webp_path'] : null;
    $w     = $media && !empty($media['width']) ? (int) $media['width'] : null;
    $h     = $media && !empty($media['height']) ? (int) $media['height'] : null;
    $sizes = $media && !empty($media['sizes']) ? json_decode($media['sizes'], true) : null;

    $dimAttr = '';
    if ($w && $h) $dimAttr = ' width="' . $w . '" height="' . $h . '"';

    $classAttr = $class ? ' class="' . htmlspecialchars($class) . '"' : '';

    $baseStyle = 'max-width:100%;height:auto';
    if ($style) $baseStyle .= ';' . $style;
    $styleAttr = ' style="' . htmlspecialchars($baseStyle) . '"';

    $escapedOrig = htmlspecialchars($origPath);
    $escapedAlt  = htmlspecialchars($alt);

    if ($sizes && is_array($sizes)) {
        $webpSrcset = [];
        $origSrcset = [];
        $widths = ['thumb' => 400, 'medium' => 800, 'large' => 1400];
        foreach ($widths as $label => $px) {
            if (isset($sizes[$label . '_webp'])) {
                $webpSrcset[] = htmlspecialchars($sizes[$label . '_webp']) . ' ' . $px . 'w';
            }
            if (isset($sizes[$label])) {
                $origSrcset[] = htmlspecialchars($sizes[$label]) . ' ' . $px . 'w';
            }
        }
        if ($webp) $webpSrcset[] = htmlspecialchars($webp) . ' ' . ($w ?: 1920) . 'w';
        $origSrcset[] = $escapedOrig . ' ' . ($w ?: 1920) . 'w';

        $html = '<picture>';
        if ($webpSrcset) {
            $html .= '<source type="image/webp" srcset="' . implode(', ', $webpSrcset) . '" sizes="' . htmlspecialchars($imgSizes) . '">';
        }
        $html .= '<img src="' . $escapedOrig . '" srcset="' . implode(', ', $origSrcset) . '" sizes="' . htmlspecialchars($imgSizes) . '" alt="' . $escapedAlt . '" loading="' . $loading . '"' . $dimAttr . $classAttr . $styleAttr . '>';
        $html .= '</picture>';
        return $html;
    }

    if ($webp) {
        $html = '<picture>';
        $html .= '<source type="image/webp" srcset="' . htmlspecialchars($webp) . '">';
        $html .= '<img src="' . $escapedOrig . '" alt="' . $escapedAlt . '" loading="' . $loading . '"' . $dimAttr . $classAttr . $styleAttr . '>';
        $html .= '</picture>';
        return $html;
    }

    // Images livrées avec le site (/public/assets/img/…) : dimensions lues sur le fichier (pas de saut
    // de mise en page) et version réduite « nom-800.webp » servie aux téléphones si elle existe.
    $srcset = '';
    if (!$media && strpos($src, '/public/assets/img/') === 0 && strpos($src, '..') === false && defined('APP_PATH')) {
        $local = dirname(APP_PATH) . $src;
        $info  = is_file($local) ? @getimagesize($local) : false;
        if ($info) {
            $dimAttr = ' width="' . (int) $info[0] . '" height="' . (int) $info[1] . '"';
            $small = preg_replace('/(\.[a-z]+)$/i', '-800$1', $src);
            if ($small !== $src && is_file(dirname(APP_PATH) . $small)) {
                $srcset = ' srcset="' . htmlspecialchars($small) . ' 800w, ' . $escapedOrig . ' ' . (int) $info[0] . 'w" sizes="' . htmlspecialchars($imgSizes) . '"';
            }
        }
    }

    return '<img src="' . $escapedOrig . '"' . $srcset . ' alt="' . $escapedAlt . '" loading="' . $loading . '"' . $dimAttr . $classAttr . $styleAttr . '>';
}

/**
 * Icône du site (onglet, Google, écran d'accueil) : celle de Réglages › Identité, sinon le K Keepnew.
 * Un fichier de la médiathèque qui n'existe plus est ignoré.
 */
function knSiteIcon(): array
{
    $custom = trim((string) (knSettings()['favicon'] ?? ''));
    if (strpos($custom, '/uploads/') === 0 && !is_file(UPLOAD_DIR . basename($custom))) $custom = '';
    if ($custom !== '' && preg_match('#^(/|https://)#', $custom)) {
        return array('icon' => $custom, 'type' => '', 'fallback' => '', 'touch' => $custom);
    }
    return array('icon' => '/public/assets/favicon/keepnew.svg', 'type' => 'image/svg+xml', 'fallback' => '/favicon.ico', 'touch' => '/public/assets/favicon/keepnew-180.png');
}

/**
 * Vidéo d'un bloc. Elle ne se charge qu'une fois visible (public.js) ; l'image d'attente s'affiche tout de suite.
 * Quand le site fournit une version légère de la vidéo choisie (/public/assets/video/<même nom>.mp4 et .webp,
 * cadrée en 3/4), c'est elle qui est servie : passer 'light' => true dans un cadre 3/4.
 * Clés : src, webm, poster, class, autoplay, loop, muted, controls, hidden, light.
 */
function knVideo(array $o): string
{
    $src = (string) ($o['src'] ?? ''); $webm = (string) ($o['webm'] ?? ''); $poster = (string) ($o['poster'] ?? '');
    if ($src === '') return '';
    if (!empty($o['light']) && preg_match('#^/uploads/([A-Za-z0-9_-]+)\.mp4$#', $src, $m)) {
        $base = '/public/assets/video/' . $m[1];
        if (is_file(ROOT_PATH . $base . '.mp4')) $src = $base . '.mp4';
        if ($poster === '' && is_file(ROOT_PATH . $base . '.webp')) $poster = $base . '.webp';
    }
    $auto = !empty($o['autoplay']);
    $h = '<video' . (!empty($o['class']) ? ' class="' . htmlspecialchars($o['class']) . '"' : '')
        . ($auto ? ' data-kn-autoplay' : '') . (!empty($o['loop']) ? ' loop' : '') . (!empty($o['muted']) ? ' muted' : '')
        . (!empty($o['controls']) ? ' controls' : '') . (!empty($o['hidden']) ? ' aria-hidden="true"' : '')
        . ' playsinline preload="' . ($auto || $poster !== '' ? 'none' : 'metadata') . '"'
        . ($poster !== '' ? ' poster="' . htmlspecialchars($poster) . '"' : '') . '>';
    if ($webm !== '') $h .= '<source src="' . htmlspecialchars($webm) . '" type="video/webm">';
    return $h . '<source src="' . htmlspecialchars($src) . '" type="video/mp4"></video>';
}

/**
 * Jeu d'icônes Lucide (stroke 1.5) — seule icônothèque autorisée par la charte.
 * Tracés en 24x24, sans remplissage : « pas d'icônes pleines colorées ».
 */
function knIconPaths(): array
{
    static $paths = array(
        'sofa'      => '<path d="M20 9V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v3"/><path d="M2 11v5a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v2H6v-2a2 2 0 0 0-4 0Z"/><path d="M4 18v2"/><path d="M20 18v2"/><path d="M12 4v9"/>',
        'armchair'  => '<path d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3"/><path d="M3 11v5a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v2H7v-2a2 2 0 0 0-4 0Z"/><path d="M5 18v2"/><path d="M19 18v2"/>',
        'bed'       => '<path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M12 4v6"/><path d="M2 18h20"/>',
        'car'       => '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
        'truck'     => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
        'caravan'   => '<path d="M18 19V9a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v8a2 2 0 0 0 2 2h2"/><path d="M2 9h3a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H2"/><path d="M22 17v1a1 1 0 0 1-1 1H10v-9a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v9"/><circle cx="8" cy="19" r="2"/>',
        'home'      => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'factory'   => '<path d="M12 16h.01"/><path d="M16 16h.01"/><path d="M3 19a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9.5a.5.5 0 0 0-.769-.422l-4.462 2.844A.5.5 0 0 1 15 11.5v-2a.5.5 0 0 0-.769-.422L9.77 11.922A.5.5 0 0 1 9 11.5V3a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/><path d="M8 16h.01"/>',
        'sparkles'  => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/>',
        'wrench'    => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'spray'     => '<path d="M3 3h.01"/><path d="M7 5h.01"/><path d="M11 7h.01"/><path d="M3 7h.01"/><path d="M7 9h.01"/><path d="M3 11h.01"/><rect width="4" height="4" x="15" y="5"/><path d="m19 9 2 2v10c0 .6-.4 1-1 1h-6c-.6 0-1-.4-1-1V11l2-2"/><path d="m13 14 8-2"/><path d="m13 19 8-2"/>',
        'droplets'  => '<path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z"/><path d="M12.56 6.6A10.97 10.97 0 0 0 14 3.02c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a6.98 6.98 0 0 1-11.91 4.97"/>',
        'wind'      => '<path d="M12.8 19.6A2 2 0 1 0 14 16H2"/><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"/><path d="M9.8 4.4A2 2 0 1 1 11 8H2"/>',
        'leaf'      => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        'calendar'  => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/><path d="M16 18h.01"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'check'     => '<path d="M20 6 9 17l-5-5"/>',
        'check-big' => '<path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>',
        'star'      => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'shield'    => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'award'     => '<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"/><circle cx="12" cy="8" r="6"/>',
        'heart'     => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'zap'       => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
        'pin'       => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
        'mail'      => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'message-circle' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
        'whatsapp'  => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/><path d="M9 10c0 3 2 5 5 5l1.2-1.4a.8.8 0 0 0-.1-1.1l-1.2-.7a.8.8 0 0 0-1 .2l-.4.5a4 4 0 0 1-1.6-1.6l.5-.4a.8.8 0 0 0 .2-1l-.7-1.2a.8.8 0 0 0-1.1-.1z"/>',
        'messenger' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/><path d="m8 13 3-3 2 2 3-3"/>',
        'lock'      => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'x'         => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'send'      => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
        'shield-check' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'map-pin'   => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'facebook'  => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'instagram' => '<rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>',
        'linkedin'  => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect width="4" height="12" x="2" y="9"/><circle cx="4" cy="4" r="2"/>',
        'twitter'   => '<path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"/>',
        'phone'     => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'arrow'     => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        // Devis et véhicules de loisirs
        'document'  => '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/>',
        'camera'    => '<path d="M4 8h4l2-3h4l2 3h4v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
        'robinet'   => '<path d="M12 3s6 7 6 11a6 6 0 0 1-12 0c0-4 6-11 6-11z"/>',
        'prise'     => '<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0zM12 17v4"/>',
        'espace'    => '<path d="M12 3v18M3 12h18M12 3l-3 3M12 3l3 3M12 21l-3-3M12 21l3-3M3 12l3-3M3 12l3 3M21 12l-3-3M21 12l-3 3"/>',
        'motorhome' => '<path d="M2 17V7a2 2 0 0 1 2-2h12.5c2 0 3 1 3.3 2.5L20 9l2.5 4.5V17h-2.3M16 17H9M4.5 17H2"/><circle cx="6.7" cy="17.5" r="2"/><circle cx="18" cy="17.5" r="2"/><path d="M6 8.5h5v3H6zM14.5 9H20M14.5 9v4.5h8"/>',
        'caravane-profil' => '<path d="M3 17V9a4 4 0 0 1 4-4h9a4 4 0 0 1 4 4v8h-6M9 17H3M20 15h3"/><circle cx="11.5" cy="17.5" r="2.2"/><path d="M6 9h5v3.5H6zM14.5 14V9h3v5"/>',
        'van'       => '<path d="M2 17V8a2 2 0 0 1 2-2h10l5 5 3 1.5V17h-2M15.5 17H9M4.5 17H2"/><circle cx="6.7" cy="17.5" r="2"/><circle cx="17.8" cy="17.5" r="2"/><path d="M13 6v5h6M5 9h5"/>',
    );
    return $paths;
}

/**
 * Résout un nom d'icône : accepte les noms Lucide, des alias français,
 * et les emoji historiquement stockés en base (contenu existant).
 */
function knIconName(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') return '';

    static $alias = array(
        // Emoji hérités du contenu déjà enregistré
        '🛋' => 'sofa',   '🛋️' => 'sofa',   '🪑' => 'armchair',
        '🛏' => 'bed',    '🛏️' => 'bed',
        '🚗' => 'car',    '🚙' => 'car',     '🚚' => 'truck',
        '🏠' => 'home',   '🏡' => 'home',    '🏭' => 'factory',
        '✨' => 'sparkles', '🔧' => 'wrench', '🧴' => 'spray',
        '💧' => 'droplets', '🚿' => 'droplets', '🌿' => 'leaf', '♻' => 'leaf',
        '📅' => 'calendar', '🗓' => 'calendar', '⏱' => 'clock', '⏰' => 'clock',
        '✓' => 'check',  '✔' => 'check',    '✅' => 'check-big',
        '★' => 'star',   '⭐' => 'star',     '🛡' => 'shield',
        '🏆' => 'award', '💙' => 'heart',   '❤' => 'heart',  '❤️' => 'heart',
        '⚡' => 'zap',    '📍' => 'pin',     '📞' => 'phone', '☎' => 'phone',
        '→' => 'arrow',
        // Alias français
        'canape' => 'sofa', 'canapé' => 'sofa', 'fauteuil' => 'armchair',
        'matelas' => 'bed', 'lit' => 'bed',
        'voiture' => 'car', 'auto' => 'car', 'camion' => 'truck',
        'camping-car' => 'caravan', 'campingcar' => 'caravan', 'caravane' => 'caravan', 'camping' => 'caravan',
        'flotte' => 'truck', 'utilitaire' => 'truck', 'entreprise' => 'truck',
        'domicile' => 'home', 'maison' => 'home', 'terrasse' => 'home',
        'atelier' => 'factory', 'usine' => 'factory',
        'polissage' => 'sparkles', 'etincelle' => 'sparkles', 'brillance' => 'sparkles',
        'outil' => 'wrench', 'cle' => 'wrench',
        'vaporisateur' => 'spray', 'produit' => 'spray',
        'eau' => 'droplets', 'vapeur' => 'droplets', 'sechage' => 'wind', 'séchage' => 'wind',
        'ecologique' => 'leaf', 'écologique' => 'leaf', 'nature' => 'leaf',
        'rdv' => 'calendar', 'reservation' => 'calendar', 'réservation' => 'calendar', 'agenda' => 'calendar',
        'duree' => 'clock', 'durée' => 'clock', 'temps' => 'clock', 'heure' => 'clock',
        'valide' => 'check', 'coche' => 'check', 'inclus' => 'check',
        'garantie' => 'shield', 'bouclier' => 'shield',
        'etoile' => 'star', 'étoile' => 'star', 'avis' => 'star', 'note' => 'star',
        'recompense' => 'award', 'récompense' => 'award', 'trophee' => 'award', 'trophée' => 'award',
        'coeur' => 'heart', 'cœur' => 'heart',
        'rapide' => 'zap', 'eclair' => 'zap', 'éclair' => 'zap',
        'adresse' => 'pin', 'lieu' => 'pin', 'zone' => 'pin', 'localisation' => 'pin',
        'telephone' => 'phone', 'téléphone' => 'phone', 'appel' => 'phone',
        'fleche' => 'arrow', 'flèche' => 'arrow',
        // Variantes Lucide
        'bed-double' => 'bed', 'house' => 'home', 'map-pin' => 'pin',
        'calendar-days' => 'calendar', 'shield-check' => 'shield',
        'spray-can' => 'spray', 'arrow-right' => 'arrow',
    );

    $paths = knIconPaths();
    if (isset($paths[$raw])) return $raw;

    // Sans le sélecteur de variante emoji
    $stripped = str_replace("\xEF\xB8\x8F", '', $raw);
    if (isset($alias[$stripped])) return $alias[$stripped];

    $lower = function_exists('mb_strtolower') ? mb_strtolower($stripped, 'UTF-8') : strtolower($stripped);
    if (isset($alias[$lower])) return $alias[$lower];
    if (isset($paths[$lower])) return $lower;

    return '';
}

/**
 * Rend une icône Lucide en SVG inline (stroke 1.5, currentColor).
 * Retourne l'étincelle ✦ de la marque si le nom est inconnu et qu'un
 * repli est demandé.
 */
/**
 * Correspondance entre les noms génériques employés dans le code et les
 * fichiers réellement dessinés pour Keepnew. Permet à un bloc qui demande
 * « sofa » d'obtenir canape.svg plutôt que le tracé Lucide de secours.
 */
function knIconBrandFile(string $name): string
{
    static $map = array(
        'sofa' => 'canape', 'armchair' => 'canape', 'fauteuil' => 'canape',
        'bed' => 'matelas', 'lit' => 'matelas',
        'car' => 'voiture', 'auto' => 'voiture',
        'home' => 'domicile', 'maison' => 'domicile',
        'factory' => 'atelier', 'wrench' => 'atelier', 'outil' => 'atelier',
        'sparkles' => 'polissage', 'brillance' => 'polissage',
        'calendar' => 'devis', 'rdv' => 'devis', 'reservation' => 'devis',
        'droplets' => 'vapeur', 'spray' => 'vapeur', 'eau' => 'vapeur',
        'key' => 'cles', 'keys' => 'cles', 'cle' => 'cles',
        'window' => 'vitres', 'vitre' => 'vitres', 'glass' => 'vitres',
        'wheel' => 'jantes', 'jante' => 'jantes',
        'leather' => 'cuir',
        'ceramic' => 'ceramique', 'coating' => 'ceramique',
        'subscription' => 'abonnement', 'abo' => 'abonnement',
    );
    $k = strtolower(trim($name));
    return isset($map[$k]) ? $map[$k] : '';
}

/**
 * Cherche un fichier SVG fourni par la marque dans public/assets/icons/.
 * Ces fichiers priment toujours sur le jeu Lucide de secours.
 */
function knIconFile(string $name): ?string
{
    static $cache = array();
    if (array_key_exists($name, $cache)) return $cache[$name];

    $publicDir = dirname(__DIR__, 3) . '/public';
    $file      = null;

    if (substr(strtolower(trim($name)), -4) === '.svg') {
        // Chemin de fichier : médiathèque (/uploads/…) ou tout SVG servi par le site
        $rel  = '/' . ltrim(parse_url(trim($name), PHP_URL_PATH) ?: '', '/');
        $real = realpath($publicDir . $rel);
        // Confiné à public/ : pas de remontée d'arborescence
        if ($real !== false && strpos($real, $publicDir . DIRECTORY_SEPARATOR) === 0 && is_file($real)) {
            $file = $real;
        }
    } else {
        // Nom court : fichier de la bibliothèque d'icônes
        $slug = preg_replace('/[^a-z0-9_-]/', '', strtolower($name));
        if ($slug !== '') {
            $candidate = $publicDir . '/assets/icons/' . $slug . '.svg';
            if (is_file($candidate)) $file = $candidate;
        }
    }

    if ($file === null) { $cache[$name] = null; return null; }

    $svg = file_get_contents($file);
    if ($svg === false || stripos($svg, '<svg') === false) { $cache[$name] = null; return null; }

    // Un SVG inline peut porter du script : on retire ce qui est exécutable
    $svg = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $svg);
    $svg = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg);

    $cache[$name] = $svg;
    return $svg;
}

/**
 * Remplace les couleurs de marque codées en dur dans les SVG fournis par
 * des variables CSS, avec la valeur d'origine en repli. Le dessin bicolore
 * est conservé tel quel sur fond clair, et devient adaptable sur fond
 * sombre (voir --kn-icon-stroke / --kn-icon-accent dans public.css).
 */
function knIconTokenizeColors(string $svg): string
{
    static $map = array(
        '#24355c' => 'var(--kn-icon-stroke, #24355C)', // navy — trait
        '#d08e99' => 'var(--kn-icon-accent, #D08E99)', // rose 400 — accent
    );

    return preg_replace_callback('/#[0-9A-Fa-f]{6}\b/', function ($m) use ($map) {
        $key = strtolower($m[0]);
        return isset($map[$key]) ? $map[$key] : $m[0];
    }, $svg);
}

/**
 * Réécrit les attributs d'un SVG fourni : taille et classe imposées,
 * viewBox et tracés conservés tels que dessinés.
 */
function knIconInline(string $svg, int $size, string $class): string
{
    // Retire prologue XML, DOCTYPE et commentaires
    $svg = preg_replace('/<\?xml.*?\?>|<!DOCTYPE.*?>|<!--.*?-->/is', '', $svg);

    if (!preg_match('/<svg\b([^>]*)>/i', $svg, $m)) return '';
    $attrs = $m[1];

    $viewBox = preg_match('/viewBox\s*=\s*"([^"]*)"/i', $attrs, $vb) ? $vb[1] : '0 0 24 24';

    // Conserve les attributs de rendu du fichier d'origine
    $keep = '';
    foreach (array('fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin') as $a) {
        if (preg_match('/\b' . preg_quote($a, '/') . '\s*=\s*"([^"]*)"/i', $attrs, $k)) {
            $keep .= ' ' . $a . '="' . htmlspecialchars($k[1]) . '"';
        }
    }

    $inner = preg_replace('/^.*?<svg\b[^>]*>/is', '', $svg);
    $inner = preg_replace('/<\/svg>\s*$/i', '', $inner);

    $out = '<svg class="' . htmlspecialchars($class) . '" width="' . $size . '" height="' . $size . '"'
         . ' viewBox="' . htmlspecialchars($viewBox) . '"' . $keep
         . ' aria-hidden="true" focusable="false">' . trim($inner) . '</svg>';

    return knIconTokenizeColors($out);
}

function knIcon(string $name, array $opts = array()): string
{
    $size     = isset($opts['size']) ? (int) $opts['size'] : 24;
    $class    = isset($opts['class']) ? trim('kn-icon ' . $opts['class']) : 'kn-icon';
    $fallback = isset($opts['fallback']) ? $opts['fallback'] : '';

    $resolved = knIconName($name);

    // 1. Fichier SVG fourni par la marque — sous le nom demandé ou son alias
    foreach (array(trim($name), $resolved, knIconBrandFile($name), knIconBrandFile($resolved)) as $candidate) {
        if ($candidate === '') continue;
        $file = knIconFile($candidate);
        if ($file !== null) {
            $out = knIconInline($file, $size, $class);
            if ($out !== '') return $out;
        }
    }

    // 2. Jeu Lucide intégré
    if ($resolved !== '') {
        $paths = knIconPaths();
        // 'fill' => un tracé plein (étoile de notation, coche pleine…) plutôt
        // que le contour par défaut — sans quoi une étoile "active" ne se
        // distingue pas visuellement d'une étoile vide, juste un contour fin.
        $filled = !empty($opts['fill']);
        return '<svg class="' . htmlspecialchars($class) . '" width="' . $size . '" height="' . $size . '"'
             . ' viewBox="0 0 24 24" fill="' . ($filled ? 'currentColor' : 'none') . '" stroke="currentColor" stroke-width="1.5"'
             . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
             . $paths[$resolved]
             . '</svg>';
    }

    // 3. Étincelle de la marque
    if ($fallback === 'sparkle') {
        return '<span class="kn-icon kn-icon--sparkle" aria-hidden="true">&#10022;</span>';
    }
    return '';
}

/**
 * Returns CSS classes for a block's <section> element.
 * Handles: bg ambiance + responsive visibility.
 */
/**
 * Attribut id optionnel (ancre) d'un bloc : ` id="mon-ancre"` si le champ
 * « Ancre » est renseigné, chaîne vide sinon (aucun changement de rendu).
 */
function blockAnchor(array $block): string
{
    if (empty($block['anchor'])) return '';
    $id = strtolower(trim((string) $block['anchor']));
    $id = preg_replace('/[^a-z0-9-]+/', '-', $id);
    $id = trim(substr($id, 0, 60), '-');
    return $id !== '' ? ' id="' . $id . '"' : '';
}

function blockClasses(array $block, string $defaultBg = 'white', string $extra = ''): string
{
    $bg = isset($block['bg']) ? $block['bg'] : $defaultBg;
    if (!in_array($bg, ['white','alt','blue','night','cream','rose'], true)) {
        $bg = $defaultBg;
    }
    $classes = ['kn-section', 'kn-bg--' . $bg];

    if (!empty($extra)) {
        $classes[] = $extra;
    }

    // Titres plus grands et marges plus aérées (pages de service récentes)
    if (!empty($block['title_lg'])) $classes[] = 'kn-section--lg';

    // Responsive visibility
    $visible = isset($block['visible']) && is_array($block['visible']) ? $block['visible'] : ['desktop','tablet','mobile'];
    if (!in_array('mobile',  $visible, true)) $classes[] = 'kn-hide-mobile';
    if (!in_array('tablet',  $visible, true)) $classes[] = 'kn-hide-tablet';
    if (!in_array('desktop', $visible, true)) $classes[] = 'kn-hide-desktop';

    return implode(' ', $classes);
}

/**
 * Returns CSS classes for a two-column grid inside a block.
 * Handles: column ratio + reverse + mobile options.
 */
function gridClasses(array $block, string $defaultLayout = '1-1'): string
{
    $layout = isset($block['layout']) ? $block['layout'] : $defaultLayout;
    $allowed = ['1-1','1-2','2-1','1-3','3-1','3-2','2-3','full'];
    if (!in_array($layout, $allowed, true)) $layout = $defaultLayout;

    $classes = ['kn-grid', 'kn-grid--' . $layout];

    if (!empty($block['reverse']))       $classes[] = 'kn-grid--reverse';
    if (!empty($block['mobile_reverse'])) $classes[] = 'kn-grid--mobile-reverse';
    if (!empty($block['mobile_hide_visual'])) $classes[] = 'kn-grid--mobile-hide-visual';

    return implode(' ', $classes);
}

/**
 * Canaux de contact direct (WhatsApp, Messenger, téléphone, e-mail) et réseaux sociaux
 * à afficher dans un bloc, d'après les réglages ($channels) et les interrupteurs show_* du bloc.
 */
if (!function_exists('knContactChannels')) {
    function knContactChannels(array $block, array $channels, string $waText): array
    {
        $on = function ($key) use ($block) { return !isset($block[$key]) || !empty($block[$key]); };
        $out = array();
        if ($on('show_whatsapp') && !empty($channels['whatsapp'])) {
            $out[] = array('cls' => 'whatsapp', 'icon' => 'whatsapp', 'label' => 'WhatsApp', 'href' => 'https://wa.me/' . $channels['whatsapp'] . '?text=' . rawurlencode($waText), 'ext' => true);
        }
        if ($on('show_messenger') && !empty($channels['messenger'])) {
            $out[] = array('cls' => 'messenger', 'icon' => 'messenger', 'label' => 'Messenger', 'href' => $channels['messenger'], 'ext' => true);
        }
        if ($on('show_phone') && !empty($channels['phone'])) {
            $out[] = array('cls' => 'phone', 'icon' => 'phone', 'label' => $channels['phone'], 'href' => 'tel:' . preg_replace('/[^+0-9]/', '', $channels['phone']), 'ext' => false);
        }
        if ($on('show_email') && !empty($channels['email'])) {
            $out[] = array('cls' => 'mail', 'icon' => 'mail', 'label' => $channels['email'], 'href' => 'mailto:' . $channels['email'], 'ext' => false);
        }
        $socials = ($on('show_socials') && !empty($channels['socials']) && is_array($channels['socials'])) ? $channels['socials'] : array();
        return array('channels' => $out, 'socials' => $socials);
    }
}

/**
 * Avis Google filtrés par type de prestation (mots-clés dans le texte).
 *
 * Réglages du bloc : reviews_topic (canape|matelas|voiture|polissage|terrasse|custom,
 * vide = tous), reviews_keywords (si custom, séparés par des virgules),
 * reviews_fill (compléter avec d'autres avis si trop peu correspondent, oui par défaut).
 *
 * Renvoie les avis correspondants (les plus récents d'abord), complétés si besoin
 * jusqu'à $min avec les autres avis récents, le tout limité à $limit.
 */
if (!function_exists('knReviewsFilter')) {
    function knReviewsKeywords(): array
    {
        return array(
            'canape'    => array('canape', 'sofa', 'fauteuil', 'divan', 'meridienne', 'salon', 'banquette'),
            'matelas'   => array('matelas', 'literie', 'lit', 'acarien', 'sommier'),
            'voiture'   => array('voiture', 'vehicule', 'auto', 'camionnette', 'utilitaire', 'leasing', 'jante', 'carrosserie', 'habitacle', 'tapis de sol', 'camping-car'),
            'polissage' => array('polissage', 'polir', 'ceramique', 'rayure', 'carrosserie', 'brillance', 'lustrage'),
            'terrasse'  => array('terrasse', 'dalle', 'pave', 'haute pression', 'allee', 'mousse'),
        );
    }
    function knReviewsNorm(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        return strtr($s, array('à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','í'=>'i','ô'=>'o','ö'=>'o','ó'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u','ÿ'=>'y','œ'=>'oe','æ'=>'ae','’'=>"'"));
    }
    function knReviewsFilter(array $items, array $block, int $min = 3, int $limit = 10, bool $chrono = true): array
    {
        $topic = isset($block['reviews_topic']) ? (string) $block['reviews_topic'] : '';
        $kw = array();
        if ($topic === 'custom') {
            foreach (preg_split('/[,;\n]+/', (string) (isset($block['reviews_keywords']) ? $block['reviews_keywords'] : '')) as $k) {
                $k = trim(knReviewsNorm($k));
                if ($k !== '') $kw[] = $k;
            }
        } else {
            $all = knReviewsKeywords();
            if (isset($all[$topic])) $kw = $all[$topic];
        }
        $items = array_values(array_filter($items, 'is_array'));
        if (!$kw) return array_slice($items, 0, $limit);

        $fill = !isset($block['reviews_fill']) || !empty($block['reviews_fill']);
        $re = '/\b(' . implode('|', array_map(function ($k) { return preg_quote($k, '/'); }, $kw)) . ')/u';
        $match = array(); $other = array();
        foreach ($items as $r) {
            $txt = knReviewsNorm(isset($r['text']) ? (string) $r['text'] : '');
            if ($txt !== '' && preg_match($re, $txt)) $match[] = $r; else $other[] = $r;
        }
        // Nombre minimum d'avis affichés (réglage du bloc, sinon $min)
        if (isset($block['reviews_min']) && (int) $block['reviews_min'] > 0) $min = min($limit, (int) $block['reviews_min']);
        $out = array_slice($match, 0, $limit);
        if ($fill && count($out) < $min) {
            foreach ($other as $r) { if (count($out) >= $min) break; $out[] = $r; }
        }
        // Du plus récent au plus ancien (sauf si l'appelant veut les avis de la prestation en premier)
        if ($chrono) usort($out, function ($a, $b) { return (int) (isset($b['time']) ? $b['time'] : 0) - (int) (isset($a['time']) ? $a['time'] : 0); });
        return $out;
    }
}

if (!function_exists('knIsRdv')) {
    /** Le lien mène-t-il à la prise de rendez-vous ? (vide, ou URL de réservation) */
    function knIsRdv($url, $booking): bool
    {
        $u = trim((string) $url);
        $b = trim((string) $booking);
        if ($u === '') return true;
        if ($u === $b) return true;
        if ($b !== '' && $b !== '#' && strpos($u, $b) === 0) return true;
        // Pages ou outils de réservation reconnus, même saisis à la main dans un bloc
        return (bool) preg_match('~(^|[/#])(rendez-vous|reservation|reserver|rdv)([-/?#.]|$)|calendly\.com|planity\.com|setmore\.com|simplybook|booksy\.com~i', $u);
    }
    /** Pastille rose + calendrier des boutons RDV. */
    function knRdvIco(int $size = 18): string
    {
        return '<span class="kn-rdv__ico" aria-hidden="true"><svg class="kn-icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="M9 14.5l2 2 4-4"/></svg></span>';
    }
}

if (!function_exists('knTitle')) {
    /** Titre échappé, sans coupure au trait d'union des mots courts (« camping-car », « car-wash »). */
    function knTitle($s): string
    {
        return preg_replace('/(?<![\p{L}\p{N}-])[\p{L}\p{N}]{2,9}-[\p{L}\p{N}]{2,6}(?![\p{L}\p{N}-])/u', '<span class="kn-nb">$0</span>', htmlspecialchars((string) $s));
    }
}
if (!function_exists('knIsDevis')) {
    /** Le lien mène-t-il à un formulaire de devis de la page (ancre #devis…) ? */
    function knIsDevis($url): bool
    {
        return (bool) preg_match('~#(mon-)?devis(-[a-z0-9-]+)?$~i', trim((string) $url));
    }
    /** Pastille rose + document : même bouton que « Prendre RDV », pour une demande de devis. */
    function knDevisIco(int $size = 18): string
    {
        return '<span class="kn-rdv__ico" aria-hidden="true">' . knIcon('document', array('size' => $size)) . '</span>';
    }
    /** Classes du bouton de marque selon la destination (RDV, devis, ou rien de particulier). */
    function knCtaClass($url, $booking, bool $dark = false): string
    {
        $on = $dark ? ' kn-rdv--on-dark' : '';
        if (knIsDevis($url)) return ' kn-rdv kn-rdv--devis' . $on;
        return knIsRdv($url, $booking) ? ' kn-rdv' . $on : '';
    }
    function knCtaIco($url, $booking, int $size = 18): string
    {
        if (knIsDevis($url)) return knDevisIco($size);
        return knIsRdv($url, $booking) ? knRdvIco($size) : '';
    }
    /**
     * Présélections possibles du formulaire camping-car : « champ:valeur ».
     * Mêmes champs et mêmes valeurs que ContactController::variantRequest('caravan').
     */
    function knDevisPicks(): array
    {
        return array(
            'cv_type:Camping-car', 'cv_type:Caravane', 'cv_type:Van aménagé',
            'cv_service:Extérieur', 'cv_service:Intérieur', 'cv_service:Complet',
        );
    }
    function knPickAttr($pick): string
    {
        $p = trim((string) $pick);
        return in_array($p, knDevisPicks(), true) ? ' data-kn-pick="' . htmlspecialchars($p) . '"' : '';
    }
    /**
     * Page « devis » : le bloc Contact qui le demande transforme le bouton RDV du menu
     * et la barre collante en boutons vers son formulaire. null = page ordinaire.
     */
    function knQuotePage($blocks): ?array
    {
        foreach (is_array($blocks) ? $blocks : array() as $b) {
            if (!is_array($b) || ($b['type'] ?? '') !== 'contact' || empty($b['quote_page'])) continue;
            if (isset($b['visible']) && is_array($b['visible']) && !$b['visible']) continue;
            $id = preg_match('/^\s*id="([^"]+)"/', blockAnchor($b), $m) ? $m[1] : 'contact';
            $t = function ($k, $d) use ($b) { return trim((string) ($b[$k] ?? '')) !== '' ? trim((string) $b[$k]) : $d; };
            return array('url' => '#' . $id, 'nav' => $t('quote_nav_label', 'Mon devis'), 'sticky' => $t('quote_sticky_label', 'Demander mon devis'));
        }
        return null;
    }
}
if (!function_exists('knZoneNorm')) {
    /** Clé de ville : minuscules, sans accents ni ponctuation (« Liège » → « liege »). */
    function knZoneNorm($s): string
    {
        $s = trim((string) $s);
        $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
        $s = strtr($s, array('à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','í'=>'i','ô'=>'o','ö'=>'o','ó'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u','ÿ'=>'y','œ'=>'oe'));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        return trim($s, '-');
    }
    /** Coordonnées [lat, lng, grande ville ?] des communes de la zone, pour la carte du bloc zone. */
    function knZoneCities(): array
    {
        return array(
            'liege' => array(50.633, 5.567, 1), 'namur' => array(50.466, 4.867, 1), 'bruxelles' => array(50.847, 4.352, 1), 'brussels' => array(50.847, 4.352, 1),
            'luxembourg' => array(49.95, 5.6, 1), 'province-de-luxembourg' => array(49.95, 5.6, 1), 'arlon' => array(49.683, 5.817, 1),
            'charleroi' => array(50.411, 4.444, 1), 'mons' => array(50.454, 3.952, 1), 'verviers' => array(50.589, 5.862, 1),
            'leuven' => array(50.880, 4.700, 1), 'louvain' => array(50.880, 4.700, 1), 'hasselt' => array(50.930, 5.338, 1),
            'gand' => array(51.054, 3.717, 1), 'gent' => array(51.054, 3.717, 1), 'anvers' => array(51.219, 4.402, 1), 'antwerpen' => array(51.219, 4.402, 1),
            'bruges' => array(51.209, 3.225, 1), 'brugge' => array(51.209, 3.225, 1), 'tournai' => array(50.606, 3.388, 1),
            'vise' => array(50.737, 5.698, 0), 'herstal' => array(50.664, 5.623, 0), 'seraing' => array(50.600, 5.500, 0), 'huy' => array(50.519, 5.240, 0),
            'spa' => array(50.492, 5.864, 0), 'waremme' => array(50.697, 5.255, 0), 'ans' => array(50.660, 5.518, 0), 'chaudfontaine' => array(50.587, 5.640, 0),
            'esneux' => array(50.533, 5.567, 0), 'flemalle' => array(50.604, 5.457, 0), 'saint-nicolas' => array(50.627, 5.535, 0), 'grace-hollogne' => array(50.640, 5.483, 0),
            'oupeye' => array(50.708, 5.645, 0), 'dalhem' => array(50.713, 5.727, 0), 'blegny' => array(50.672, 5.723, 0), 'fleron' => array(50.615, 5.682, 0),
            'soumagne' => array(50.614, 5.746, 0), 'beyne-heusay' => array(50.622, 5.655, 0), 'juprelle' => array(50.709, 5.531, 0), 'awans' => array(50.667, 5.463, 0),
            'neupre' => array(50.548, 5.488, 0), 'sprimont' => array(50.508, 5.659, 0), 'aywaille' => array(50.473, 5.676, 0), 'theux' => array(50.533, 5.817, 0),
            'pepinster' => array(50.567, 5.800, 0), 'herve' => array(50.640, 5.794, 0), 'trooz' => array(50.570, 5.690, 0), 'eupen' => array(50.628, 6.036, 0),
            'malmedy' => array(50.426, 6.028, 0), 'stavelot' => array(50.395, 5.931, 0), 'hannut' => array(50.672, 5.078, 0), 'wanze' => array(50.540, 5.208, 0),
            'engis' => array(50.582, 5.397, 0), 'amay' => array(50.549, 5.315, 0), 'andenne' => array(50.490, 5.097, 0), 'tongres' => array(50.781, 5.464, 0),
            'tongeren' => array(50.781, 5.464, 0), 'genk' => array(50.965, 5.500, 0), 'saint-trond' => array(50.816, 5.186, 0), 'sint-truiden' => array(50.816, 5.186, 0),
            'wavre' => array(50.717, 4.601, 0), 'louvain-la-neuve' => array(50.668, 4.612, 0), 'ottignies' => array(50.668, 4.612, 0), 'nivelles' => array(50.598, 4.328, 0),
            'waterloo' => array(50.715, 4.399, 0), 'braine-l-alleud' => array(50.683, 4.368, 0), 'gembloux' => array(50.561, 4.698, 0), 'jambes' => array(50.456, 4.875, 0),
            'dinant' => array(50.261, 4.912, 0), 'ciney' => array(50.295, 5.100, 0), 'marche-en-famenne' => array(50.227, 5.344, 0), 'marche' => array(50.227, 5.344, 0),
            'durbuy' => array(50.352, 5.456, 0), 'hotton' => array(50.268, 5.446, 0), 'la-roche-en-ardenne' => array(50.183, 5.576, 0), 'bastogne' => array(50.003, 5.720, 0),
            'libramont' => array(49.920, 5.379, 0), 'neufchateau' => array(49.841, 5.435, 0), 'virton' => array(49.568, 5.533, 0), 'maastricht' => array(50.851, 5.691, 0),
            'vielsalm' => array(50.284, 5.915, 0), 'eghezee' => array(50.591, 4.911, 0), 'dison' => array(50.610, 5.853, 0), 'welkenraedt' => array(50.660, 5.970, 0),
            'la-calamine' => array(50.718, 6.011, 0), 'raeren' => array(50.673, 6.115, 0), 'profondeville' => array(50.376, 4.869, 0), 'hamoir' => array(50.427, 5.533, 0),
        );
    }
}

if (!function_exists('knReviewStats')) {
    /**
     * Note et nombre d'avis Google à jour : depuis les avis chargés pour la page,
     * sinon depuis les valeurs de secours des Réglages (barre de réassurance).
     */
    function knReviewStats($reviews = null): array
    {
        static $fallback = null;
        $rating = is_array($reviews) && !empty($reviews['rating']) ? (float) $reviews['rating'] : null;
        $total  = is_array($reviews) && !empty($reviews['total']) ? (int) $reviews['total'] : null;
        if ($rating === null || $total === null) {
            if ($fallback === null) {
                $fallback = array();
                try {
                    $st = \App\Core\Database::getInstance()->query("SELECT `key`, `value` FROM kn_settings WHERE `key` IN ('topbar_note','topbar_avis','google_reviews_cache')");
                    foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $r) $fallback[$r['key']] = (string) $r['value'];
                } catch (\Throwable $e) {}
            }
            if (!empty($fallback['google_reviews_cache'])) {
                $c = json_decode($fallback['google_reviews_cache'], true);
                if ($rating === null && is_array($c) && !empty($c['rating'])) $rating = (float) $c['rating'];
                if ($total === null && is_array($c) && !empty($c['total'])) $total = (int) $c['total'];
            }
            if ($rating === null && isset($fallback['topbar_note']) && is_numeric(str_replace(',', '.', $fallback['topbar_note']))) $rating = (float) str_replace(',', '.', $fallback['topbar_note']);
            if ($total === null && isset($fallback['topbar_avis']) && ctype_digit(trim($fallback['topbar_avis']))) $total = (int) $fallback['topbar_avis'];
        }
        return array('note' => $rating !== null ? number_format($rating, 1, ',', '') : null, 'avis' => $total);
    }

    /**
     * Met à jour un texte qui cite la note ou le nombre d'avis :
     * champs {note} et {avis}, et anciens textes écrits en dur (« 4,9/5 », « +159 avis »).
     */
    function knReviewText($text, $reviews = null): string
    {
        $text = (string) $text;
        if ($text === '' || (strpos($text, 'avis') === false && strpos($text, '/5') === false && strpos($text, '{') === false)) return $text;
        $s = knReviewStats($reviews);
        if ($s['note'] !== null) {
            $text = str_replace('{note}', $s['note'], $text);
            $text = preg_replace('/\b\d[,.]\d\s*\/\s*5\b/u', $s['note'] . '/5', $text);
        }
        if ($s['avis'] !== null) {
            $text = str_replace('{avis}', (string) $s['avis'], $text);
            $text = preg_replace('/(\+?\s?)\d{2,6}(\s+avis\b)/u', '${1}' . $s['avis'] . '${2}', $text);
        }
        return $text;
    }
}

if (!function_exists('knSettings')) {
    /** Tous les réglages (kn_settings), lus une seule fois par page. */
    function knSettings(): array
    {
        static $s = null;
        if ($s !== null) return $s;
        $s = array();
        try { foreach (\App\Core\Database::getInstance()->query("SELECT `key`, `value` FROM kn_settings")->fetchAll(\PDO::FETCH_ASSOC) as $r) $s[$r['key']] = (string) $r['value']; } catch (\Throwable $e) {}
        return $s;
    }
    /** Menus d'un emplacement (footer, footer_legal…). */
    function knMenus(string $location, string $lang = 'fr'): array
    {
        $out = array();
        try {
            $st = \App\Core\Database::getInstance()->prepare("SELECT name, items FROM kn_menus WHERE location = ? AND lang = ? ORDER BY id");
            $st->execute(array($location, $lang));
            foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $r) { $i = json_decode((string) $r['items'], true); $out[] = array('name' => $r['name'], 'items' => is_array($i) ? \App\Models\Menu::resolveLinks($i) : array()); }
        } catch (\Throwable $e) {}
        return $out;
    }
}
