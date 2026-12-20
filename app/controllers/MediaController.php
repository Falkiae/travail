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
        $isImage    = !$isVideo && strncmp($mime, 'image/', 6) === 0;
        $isSvg      = ($mime === 'image/svg+xml');
        $canProcess = $isImage && !$isSvg && in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true);

        if ($canProcess) {
            $img = $this->loadImage($dest, $mime);
            if ($img) {
                if ($mime === 'image/jpeg') {
                    $img = $this->applyExifOrientation($img, $dest);
                }
                $width  = imagesx($img);
                $height = imagesy($img);

                if ($width > 1920) {
                    $newH = (int) round($height * (1920 / $width));
                    $resized = imagecreatetruecolor(1920, $newH);
                    $this->preserveTransparency($resized, $mime);
                    imagecopyresampled($resized, $img, 0, 0, 0, 0, 1920, $newH, $width, $height);
                    imagedestroy($img);
                    $img = $resized;
                    $width = 1920;
                    $height = $newH;
                }

                $this->saveImage($img, $dest, $mime);

                if (function_exists('imagewebp')) {
                    $webpFilename = pathinfo($filename, PATHINFO_FILENAME) . '.webp';
                    imagewebp($img, UPLOAD_DIR . $webpFilename, 82);
                    $webpPath = '/uploads/' . $webpFilename;
                }

                $sizesJson = $this->generateSizes($img, $filename, $mime, $width, $height);

                imagedestroy($img);
            }
        } elseif ($isImage && !$isSvg && $mime !== 'image/webp') {
            $size   = getimagesize($dest);
            $width  = $size ? $size[0] : null;
            $height = $size ? $size[1] : null;
        }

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
        Auth::setFlash('success', 'Fichier uploadé.');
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

        $pdo = $this->db();
        $stmt = $pdo->prepare(
            "SELECT * FROM kn_media WHERE mime_type IN ('image/jpeg','image/png','image/gif') AND (sizes IS NULL OR sizes = '')"
        );
        $stmt->execute();
        $images = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $count = 0;
        $mediaModel = new Media();

        foreach ($images as $row) {
            $dest = UPLOAD_DIR . $row['filename'];
            if (!file_exists($dest)) continue;

            $mime = $row['mime_type'];
            $img = $this->loadImage($dest, $mime);
            if (!$img) continue;

            $width  = imagesx($img);
            $height = imagesy($img);

            if ($width > 1920) {
                $newH = (int) round($height * (1920 / $width));
                $resized = imagecreatetruecolor(1920, $newH);
                $this->preserveTransparency($resized, $mime);
                imagecopyresampled($resized, $img, 0, 0, 0, 0, 1920, $newH, $width, $height);
                imagedestroy($img);
                $img = $resized;
                $width = 1920;
                $height = $newH;
            }

            $this->saveImage($img, $dest, $mime);

            $webpPath = $row['webp_path'];
            if (function_exists('imagewebp')) {
                $webpFilename = pathinfo($row['filename'], PATHINFO_FILENAME) . '.webp';
                imagewebp($img, UPLOAD_DIR . $webpFilename, 82);
                $webpPath = '/uploads/' . $webpFilename;
            }

            $sizesJson = $this->generateSizes($img, $row['filename'], $mime, $width, $height);

            imagedestroy($img);

            $mediaModel->update((int) $row['id'], [
                'webp_path' => $webpPath,
                'sizes'     => $sizesJson,
                'width'     => $width,
                'height'    => $height,
                'size'      => filesize($dest),
            ]);

            $count++;
        }

        Auth::setFlash('success', $count . ' image(s) retraitée(s) avec succès.');
        $this->redirect('/' . ADMIN_PATH . '/media');
    }

    private function loadImage(string $path, string $mime)
    {
        switch ($mime) {
            case 'image/jpeg': return imagecreatefromjpeg($path);
            case 'image/png':  return imagecreatefrompng($path);
            case 'image/gif':  return imagecreatefromgif($path);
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
        }
    }

    private function preserveTransparency($img, string $mime): void
    {
        if ($mime === 'image/png' || $mime === 'image/gif') {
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

            if (function_exists('imagewebp')) {
                $webpFilename = $baseName . '-' . $label . '.webp';
                imagewebp($resized, UPLOAD_DIR . $webpFilename, 82);
                $sizes[$label . '_webp'] = '/uploads/' . $webpFilename;
            }

            imagedestroy($resized);
        }

        return $sizes ? json_encode($sizes) : null;
    }

    public function serveFile(string $file): void
    {
        // Sanitize: no path traversal
        $file = basename($file);
        $path = UPLOAD_DIR . $file;
        if (!$file || !file_exists($path) || !is_file($path)) {
            http_response_code(404);
            exit;
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($path);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        // Aucun script ne peut s'exécuter dans un fichier envoyé (SVG, PDF ouverts directement)
        header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; font-src 'self' data:; sandbox");
        if (!preg_match('#^(image/(jpeg|png|gif|webp|svg\+xml)|video/|application/pdf)#', $mime)) {
            header('Content-Disposition: attachment; filename="' . $file . '"');
        }
        header('Cache-Control: public, max-age=31536000');
        readfile($path);
        exit;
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
