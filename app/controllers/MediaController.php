<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Media;

class MediaController extends BaseController
{
    /** Filtres lus dans l'adresse : ?type=image|video|document, ?sans=alt, ?q= */
    private function filters(): array
    {
        $type = (string)($_GET['type'] ?? '');
        return [
            'type' => in_array($type, ['image', 'video', 'document'], true) ? $type : '',
            'sans' => ($_GET['sans'] ?? '') === 'alt' ? 'alt' : '',
            'q'    => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
        ];
    }

    public function index(): void
    {
        $this->requireLogin();
        $limit      = 60;
        $mediaModel = new Media();
        $f          = $this->filters();
        $media      = $mediaModel->findFiltered($f, $limit, 0);
        $total      = $mediaModel->countFiltered($f);
        $csrfToken  = Auth::generateCsrfToken();
        $this->view->render('admin/media/index', [
            'title'      => 'Médias',
            'media'      => $media,
            'total'      => $total,
            'counts'     => $mediaModel->tabCounts(),
            'to_shrink'  => count($mediaModel->withoutSizes()),
            'filters'    => $f,
            'has_more'   => $total > $limit,
            'csrf_token' => $csrfToken,
        ], 'admin');
    }

    /** Où ce fichier est utilisé (panneau de détail). */
    public function usage(): void
    {
        $this->requireLogin();
        $m = (new Media())->findById((int)($_GET['id'] ?? 0));
        $this->jsonResponse(['ok' => (bool)$m, 'items' => $m ? (new Media())->usage($m) : []]);
    }

    public function upload(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token invalide.');
            $this->redirect('/' . ADMIN_PATH . '/media');
        }
        $file = isset($_FILES['file']) ? $_FILES['file'] : null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            Auth::setFlash('error', 'Erreur upload.');
            $this->redirect('/' . ADMIN_PATH . '/media');
        }
        $finfo   = new \finfo(FILEINFO_MIME_TYPE);
        $mime    = $finfo->file($file['tmp_name']);
        $isVideo = (strncmp($mime, 'video/', 6) === 0);
        $maxSize = $isVideo ? 100 * 1024 * 1024 : MAX_UPLOAD_SIZE;
        if ($file['size'] > $maxSize) {
            $maxLabel = $isVideo ? '100 Mo' : '5 Mo';
            Auth::setFlash('error', 'Fichier trop lourd (max ' . $maxLabel . ').');
            $this->redirect('/' . ADMIN_PATH . '/media');
        }
        if (in_array($mime, ['image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'], true)) {
            Auth::setFlash('error', 'Les photos iPhone (HEIC) sont converties en JPEG par le navigateur au moment de l\'envoi depuis la page Médiathèque : réessayez avec JavaScript activé, ou exportez la photo en JPEG.');
            $this->redirect('/' . ADMIN_PATH . '/media');
        }
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml', 'application/pdf', 'video/mp4', 'video/webm', 'video/ogg'];
        if (!in_array($mime, $allowed, true)) {
            Auth::setFlash('error', 'Type de fichier non autorisé.');
            $this->redirect('/' . ADMIN_PATH . '/media');
        }
        // SVG : nettoyé avant enregistrement (un SVG peut contenir du JavaScript)
        if ($mime === 'image/svg+xml') {
            $clean = self::sanitizeSvg((string) file_get_contents($file['tmp_name']));
            if ($clean === null) {
                Auth::setFlash('error', 'Ce fichier SVG contient des éléments non autorisés (scripts, liens externes) et a été refusé. Exportez-le à nouveau ou utilisez un PNG.');
                $this->redirect('/' . ADMIN_PATH . '/media');
            }
            file_put_contents($file['tmp_name'], $clean);
        }
        switch ($mime) {
            case 'image/jpeg':      $ext = 'jpg';  break;
            case 'image/png':       $ext = 'png';  break;
            case 'image/gif':       $ext = 'gif';  break;
            case 'image/webp':      $ext = 'webp'; break;
            case 'image/svg+xml':   $ext = 'svg';  break;
            case 'application/pdf': $ext = 'pdf';  break;
            case 'video/mp4':       $ext = 'mp4';  break;
            case 'video/webm':      $ext = 'webm'; break;
            case 'video/ogg':       $ext = 'ogv';  break;
            default:                $ext = 'bin';  break;
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest     = UPLOAD_DIR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Auth::setFlash('error', 'Erreur déplacement fichier.');
            $this->redirect('/' . ADMIN_PATH . '/media');
        }
        $width = null; $height = null;
        $webpPath = null;
        $sizesJson = null;
        $isImage = !$isVideo && strncmp($mime, 'image/', 6) === 0 && $mime !== 'image/svg+xml';
        $photo   = $isImage ? $this->optimizePhoto($filename, $mime) : null;
        if ($photo) {
            $width     = $photo['width'];
            $height    = $photo['height'];
            $webpPath  = $photo['webp_path'];
            $sizesJson = $photo['sizes'];
        } elseif ($isImage) {
            $size   = @getimagesize($dest);
            $width  = $size ? $size[0] : null;
            $height = $size ? $size[1] : null;
        }
        if ($isImage && !$sizesJson) $sizesJson = '[]'; // vue, rien à réduire
        clearstatcache(true, $dest);

        (new Media())->create([
            'filename'      => $filename,
            'original_name' => basename($file['name']),
            'path'          => '/uploads/' . $filename,
            'webp_path'     => $webpPath,
            'sizes'         => $sizesJson,
            'alt'           => '',
            'mime_type'     => $mime,
            'size'          => filesize($dest),
            'width'         => $width,
            'height'        => $height,
        ]);
        if ($isVideo && filesize($dest) > 1500 * 1024) {
            Auth::setFlash('success', 'Vidéo ajoutée. Elle pèse ' . number_format(filesize($dest) / 1048576, 1, ',', ' ') . ' Mo et le site ne compresse pas les vidéos : visez moins de 1,5 Mo pour une page rapide sur téléphone.');
        } else {
            Auth::setFlash('success', 'Fichier ajouté.');
        }
        $this->redirect('/' . ADMIN_PATH . '/media');
    }

    public function updateAlt(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            $this->jsonResponse(['error' => 'Token invalide'], 403);
        }
        $id  = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        $alt = trim(isset($_POST['alt']) ? $_POST['alt'] : '');
        (new Media())->update($id, ['alt' => $alt]);
        $this->jsonResponse(['ok' => true]);
    }

    public function updateMeta(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            $this->jsonResponse(['error' => 'Token invalide'], 403);
        }
        $id   = (int)(isset($_POST['id'])   ? $_POST['id']   : 0);
        $name = trim(isset($_POST['name'])  ? $_POST['name'] : '');
        $alt  = trim(isset($_POST['alt'])   ? $_POST['alt']  : '');
        $data = ['alt' => $alt];
        if ($name !== '') {
            $data['original_name'] = $name;
        }
        (new Media())->update($id, $data);
        $this->jsonResponse(['ok' => true]);
    }

    public function deleteMedia(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token invalide.');
            $this->redirect('/' . ADMIN_PATH . '/media');
        }
        $id    = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        $media = (new Media())->findById($id);
        if ($media) {
            @unlink(UPLOAD_DIR . $media['filename']);
            if (!empty($media['webp_path'])) {
                @unlink(UPLOAD_DIR . basename($media['webp_path']));
            }
            if (!empty($media['sizes'])) {
                $sizes = json_decode($media['sizes'], true);
                if (is_array($sizes)) {
                    foreach ($sizes as $path) {
                        @unlink(UPLOAD_DIR . basename($path));
                    }
                }
            }
            (new Media())->delete($id);
        }
        Auth::setFlash('success', 'Fichier supprimé.');
        $this->redirect('/' . ADMIN_PATH . '/media');
    }

    public function jsonList(): void
    {
        $this->requireLogin();
        $limit      = 60;
        $offset     = max(0, (int)($_GET['offset'] ?? 0));
        $mediaModel = new Media();
        $f          = $this->filters();
        $items      = $mediaModel->findFiltered($f, $limit, $offset);
        $total      = $mediaModel->countFiltered($f);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['items' => $items, 'total' => $total, 'offset' => $offset, 'limit' => $limit]);
        exit;
    }

    public function reprocessAll(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token invalide.');
            $this->redirect('/' . ADMIN_PATH . '/media');
        }

        set_time_limit(300);
        $mediaModel = new Media();
        $start = microtime(true);
        $done = 0; $left = 0;
        foreach ($mediaModel->withoutSizes() as $row) {
            // Par lots d'une vingtaine de secondes : l'hébergement coupe les pages trop longues
            if (microtime(true) - $start > 20) { $left++; continue; }
            $dest = UPLOAD_DIR . $row['filename'];
            if (!is_file($dest)) continue;
            $photo = $this->optimizePhoto($row['filename'], (string) $row['mime_type']);
            clearstatcache(true, $dest);
            // « [] » : déjà vue, rien à réduire (petite image, image animée)
            $mediaModel->update((int) $row['id'], $photo ? [
                'webp_path' => $photo['webp_path'],
                'sizes'     => $photo['sizes'] ?: '[]',
                'width'     => $photo['width'],
                'height'    => $photo['height'],
                'size'      => filesize($dest),
            ] : ['sizes' => '[]']);
            $done++;
        }

        Auth::setFlash('success', ($done > 1 ? $done . ' photos traitées.' : $done . ' photo traitée.')
            . ($left ? ' Il en reste ' . $left . ' : relancez pour continuer.' : ''));
        $this->redirect('/' . ADMIN_PATH . '/media');
    }

    /**
     * Allège une photo JPG, PNG, GIF ou WebP : 1920 px de large au plus, une copie WebP
     * et des versions de 400, 800 et 1400 px servies selon l'écran.
     * Rend null si l'image n'est pas lisible ou si elle est animée : elle est alors gardée telle quelle.
     */
    private function optimizePhoto(string $filename, string $mime): ?array
    {
        $dest = UPLOAD_DIR . $filename;
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true) || $this->isAnimated($dest, $mime)) return null;
        $img = $this->loadImage($dest, $mime);
        if (!$img) return null;
        if ($mime === 'image/jpeg') $img = $this->applyExifOrientation($img, $dest);
        $width  = imagesx($img);
        $height = imagesy($img);
        $isWebp = $mime === 'image/webp';
        $shrunk = $width > 1920;

        if ($shrunk) {
            $newH = (int) round($height * (1920 / $width));
            $resized = imagecreatetruecolor(1920, $newH);
            $this->preserveTransparency($resized, $mime);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, 1920, $newH, $width, $height);
            imagedestroy($img);
            $img = $resized;
            $width = 1920;
            $height = $newH;
        }
        // Un WebP déjà à la bonne taille n'est pas réenregistré : il perdrait en qualité pour rien
        if (!$isWebp || $shrunk) $this->saveImage($img, $dest, $mime);

        $webpPath = $isWebp ? '/uploads/' . $filename : null;
        if (!$isWebp && function_exists('imagewebp')) {
            $webpFilename = pathinfo($filename, PATHINFO_FILENAME) . '.webp';
            imagewebp($img, UPLOAD_DIR . $webpFilename, 82);
            $webpPath = '/uploads/' . $webpFilename;
        }
        $sizes = $this->generateSizes($img, $filename, $mime, $width, $height);
        imagedestroy($img);

        return ['width' => $width, 'height' => $height, 'webp_path' => $webpPath, 'sizes' => $sizes];
    }

    /** Image animée (GIF à plusieurs images, WebP animé) : la réduire la figerait. */
    private function isAnimated(string $path, string $mime): bool
    {
        if ($mime === 'image/webp') return strpos((string) file_get_contents($path, false, null, 0, 64), 'ANIM') !== false;
        if ($mime === 'image/gif')  return preg_match_all('#\x00\x21\xF9\x04.{4}\x00[\x2C\x21]#s', (string) file_get_contents($path)) > 1;
        return false;
    }

    private function loadImage(string $path, string $mime)
    {
        switch ($mime) {
            case 'image/jpeg': return imagecreatefromjpeg($path);
            case 'image/png':  return imagecreatefrompng($path);
            case 'image/gif':  return imagecreatefromgif($path);
            case 'image/webp': return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null;
            default: return null;
        }
    }

    // GD ignore l'orientation EXIF : sans ceci, les photos d'iPhone prises en
    // portrait s'affichent couchées (et l'EXIF est perdu à l'enregistrement).
    private function applyExifOrientation($img, string $path)
    {
        if (!function_exists('exif_read_data')) return $img;
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) && isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
        $angle = 0;
        if ($orientation === 3) $angle = 180;
        elseif ($orientation === 6) $angle = -90;
        elseif ($orientation === 8) $angle = 90;
        if ($angle === 0) return $img;
        $rotated = imagerotate($img, $angle, 0);
        if (!$rotated) return $img;
        imagedestroy($img);
        return $rotated;
    }

    private function saveImage($img, string $path, string $mime): void
    {
        switch ($mime) {
            case 'image/jpeg': imagejpeg($img, $path, 82); break;
            case 'image/png':  imagepng($img, $path, 6); break;
            case 'image/gif':  imagegif($img, $path); break;
            case 'image/webp': imagewebp($img, $path, 82); break;
        }
    }

    private function preserveTransparency($img, string $mime): void
    {
        if ($mime === 'image/png' || $mime === 'image/gif' || $mime === 'image/webp') {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
            imagefilledrectangle($img, 0, 0, imagesx($img), imagesy($img), $transparent);
        }
    }

    private function generateSizes($img, string $filename, string $mime, int $origW, int $origH): ?string
    {
        $breakpoints = ['thumb' => 400, 'medium' => 800, 'large' => 1400];
        $baseName = pathinfo($filename, PATHINFO_FILENAME);
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $sizes = [];

        foreach ($breakpoints as $label => $maxW) {
            if ($origW <= $maxW) {
                continue;
            }
            $newH = (int) round($origH * ($maxW / $origW));
            $resized = imagecreatetruecolor($maxW, $newH);
            $this->preserveTransparency($resized, $mime);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $maxW, $newH, $origW, $origH);

            $sizedFilename = $baseName . '-' . $label . '.' . $ext;
            $this->saveImage($resized, UPLOAD_DIR . $sizedFilename, $mime);
            $sizes[$label] = '/uploads/' . $sizedFilename;

            if ($mime === 'image/webp') {
                $sizes[$label . '_webp'] = $sizes[$label];
            } elseif (function_exists('imagewebp')) {
                $webpFilename = $baseName . '-' . $label . '.webp';
                imagewebp($resized, UPLOAD_DIR . $webpFilename, 78);
                $sizes[$label . '_webp'] = '/uploads/' . $webpFilename;
            }

            imagedestroy($resized);
        }

        return $sizes ? json_encode($sizes) : null;
    }

    public function serveFile(string $file): void
    {
        $file = basename($file); // pas de remontée de dossier
        $path = UPLOAD_DIR . $file;
        if ($file === '' || $file[0] === '.' || !is_file($path)) {
            http_response_code(404);
            exit;
        }
        self::sendFile($path);
        exit;
    }

    /**
     * Envoie une photo ou une vidéo, gardée un an par le navigateur (le nom d'un fichier envoyé ne sert qu'une fois).
     * Gère « pas modifié » (304) et la lecture par morceaux (206), nécessaire aux vidéos sur iPhone.
     * Appelée par Router avant l'ouverture de la session.
     */
    public static function sendFile(string $path): void
    {
        $size  = (int) filesize($path);
        $mtime = (int) filemtime($path);
        $etag  = '"' . dechex($mtime) . '-' . dechex($size) . '"';
        $mime  = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        header_remove('Pragma');
        header_remove('Expires');
        header('Cache-Control: public, max-age=31536000, immutable');
        header('ETag: ' . $etag);
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('X-Content-Type-Options: nosniff');
        // Aucun script ne peut s'exécuter dans un fichier envoyé (SVG, PDF ouverts directement)
        header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; font-src 'self' data:; sandbox");

        $match = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) : '';
        $since = isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) ? strtotime((string) $_SERVER['HTTP_IF_MODIFIED_SINCE']) : false;
        if ($match !== '' ? ($match === '*' || strpos($match, $etag) !== false) : ($since !== false && $since >= $mtime)) {
            http_response_code(304);
            return;
        }

        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        if (!preg_match('#^(image/(jpeg|png|gif|webp|svg\+xml)|video/|application/pdf)#', $mime)) {
            header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        }

        $from = 0; $to = $size - 1;
        $range   = isset($_SERVER['HTTP_RANGE']) ? trim((string) $_SERVER['HTTP_RANGE']) : '';
        $ifRange = isset($_SERVER['HTTP_IF_RANGE']) ? trim((string) $_SERVER['HTTP_IF_RANGE']) : '';
        if ($range !== '' && $size > 0 && ($ifRange === '' || $ifRange === $etag || strtotime($ifRange) === $mtime)
            && preg_match('/^bytes=(\d*)-(\d*)$/', $range, $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') {
                $from = max(0, $size - (int) $m[2]);
            } else {
                $from = (int) $m[1];
                if ($m[2] !== '') $to = min($to, (int) $m[2]);
            }
            if ($from > $to || ($m[1] === '' && (int) $m[2] === 0)) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                return;
            }
            http_response_code(206);
            header('Content-Range: bytes ' . $from . '-' . $to . '/' . $size);
        }
        header('Content-Length: ' . ($to - $from + 1));
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') return;

        while (ob_get_level() > 0) ob_end_clean();
        $f = fopen($path, 'rb');
        if (!$f) return;
        fseek($f, $from);
        $left = $to - $from + 1;
        while ($left > 0 && !feof($f) && !connection_aborted()) {
            $buf = (string) fread($f, min(65536, $left));
            if ($buf === '') break;
            $left -= strlen($buf);
            echo $buf;
            flush();
        }
        fclose($f);
    }

    /**
     * Nettoie un SVG : supprime scripts, objets externes, gestionnaires on*, liens javascript:/data: externes.
     * Retourne null si le fichier n'est pas un SVG valide ou reste dangereux.
     */
    public static function sanitizeSvg(string $svg): ?string
    {
        if ($svg === '' || stripos($svg, '<!ENTITY') !== false) return null;
        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $ok = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors(); libxml_use_internal_errors($prev);
        if (!$ok || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') return null;

        $banned = array('script', 'foreignobject', 'iframe', 'embed', 'object', 'audio', 'video', 'handler', 'listener', 'set', 'animate', 'animatemotion', 'animatetransform');
        $xp = new \DOMXPath($dom);
        foreach (iterator_to_array($xp->query('//*')) as $el) {
            if (in_array(strtolower($el->localName), $banned, true)) { $el->parentNode->removeChild($el); continue; }
            foreach (iterator_to_array($el->attributes) as $attr) {
                $n = strtolower($attr->nodeName); $v = strtolower(preg_replace('/\s+/', '', $attr->nodeValue));
                if (strpos($n, 'on') === 0) { $el->removeAttributeNode($attr); continue; }
                if (in_array($n, array('href', 'xlink:href', 'src'), true) && $v !== '' && $v[0] !== '#' && strpos($v, 'data:image/') !== 0) { $el->removeAttributeNode($attr); continue; }
                if (strpos($v, 'javascript:') !== false || strpos($v, 'expression(') !== false) { $el->removeAttributeNode($attr); }
            }
            if (strtolower($el->localName) === 'style' && preg_match('/@import|url\(\s*[\'"]?\s*(https?:|\/\/|javascript:)/i', $el->textContent)) $el->parentNode->removeChild($el);
        }
        $out = $dom->saveXML($dom->documentElement);
        if ($out === false || preg_match('/<script|javascript:|\son[a-z]+\s*=/i', $out)) return null;
        return $out;
    }
}
