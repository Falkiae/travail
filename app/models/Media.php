<?php
declare(strict_types=1);

namespace App\Models;

class Media extends BaseModel
{
    protected string $table = 'kn_media';

    public function findPaginated(int $limit = 60, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM kn_media ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit',  $limit,  \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function count(): int
    {
        return (int)$this->pdo->query('SELECT COUNT(*) FROM kn_media')->fetchColumn();
    }

    /** Filtres de la médiathèque : type (image|video|document), sans=alt, q (nom ou texte alternatif). */
    private function where(array $f): array
    {
        $w = []; $p = [];
        $type = $f['type'] ?? '';
        if ($type === 'image')    { $w[] = "mime_type LIKE 'image/%'"; }
        if ($type === 'video')    { $w[] = "mime_type LIKE 'video/%'"; }
        if ($type === 'document') { $w[] = "mime_type NOT LIKE 'image/%' AND mime_type NOT LIKE 'video/%'"; }
        if (($f['sans'] ?? '') === 'alt') { $w[] = "mime_type LIKE 'image/%' AND (alt IS NULL OR alt = '')"; }
        $q = trim((string)($f['q'] ?? ''));
        if ($q !== '') { $w[] = '(original_name LIKE :q OR alt LIKE :q2)'; $p[':q'] = '%' . $q . '%'; $p[':q2'] = '%' . $q . '%'; }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    public function findFiltered(array $f, int $limit = 60, int $offset = 0): array
    {
        [$where, $params] = $this->where($f);
        $stmt = $this->pdo->prepare('SELECT * FROM kn_media' . $where . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
        $stmt->bindValue(':limit',  $limit,  \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countFiltered(array $f): int
    {
        [$where, $params] = $this->where($f);
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM kn_media' . $where);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /** Photos qui n'ont pas encore de versions réduites (« [] » = rien à réduire). */
    public function withoutSizes(): array
    {
        return $this->pdo->query("SELECT * FROM kn_media WHERE mime_type IN ('image/jpeg','image/png','image/gif','image/webp') AND (sizes IS NULL OR sizes = '') ORDER BY id")->fetchAll();
    }

    /** Nombre de fichiers par onglet. */
    public function tabCounts(): array
    {
        $r = $this->pdo->query("SELECT COUNT(*) AS tout,
            SUM(mime_type LIKE 'image/%') AS image,
            SUM(mime_type LIKE 'video/%') AS video,
            SUM(mime_type NOT LIKE 'image/%' AND mime_type NOT LIKE 'video/%') AS document,
            SUM(mime_type LIKE 'image/%' AND (alt IS NULL OR alt = '')) AS sans_alt
            FROM kn_media")->fetch() ?: [];
        return array_map('intval', $r + ['tout' => 0, 'image' => 0, 'video' => 0, 'document' => 0, 'sans_alt' => 0]);
    }

    /** Pages, articles, réalisations et blocs communs qui utilisent ce fichier. */
    public function usage(array $m): array
    {
        $stem = pathinfo((string)$m['filename'], PATHINFO_FILENAME);
        if ($stem === '') { return []; }
        $like = '%' . $stem . '%';
        $id   = (int)$m['id'];
        $out  = [];
        $q = function (string $sql, array $p, string $kind, callable $url, callable $edit) use (&$out) {
            $st = $this->pdo->prepare($sql);
            $st->execute($p);
            foreach ($st->fetchAll() as $r) {
                $out[] = ['kind' => $kind, 'title' => $r['title'], 'url' => $url($r), 'edit' => $edit($r)];
            }
        };
        $admin = '/' . ADMIN_PATH;
        $q('SELECT id, title, slug FROM kn_pages WHERE content LIKE :a OR og_image LIKE :b', [':a' => $like, ':b' => $like], 'Page',
            fn($r) => $r['slug'] === 'home' ? '/' : '/' . $r['slug'], fn($r) => $admin . '/pages/' . $r['id'] . '/edit');
        $q('SELECT id, title, slug FROM kn_posts WHERE content LIKE :a OR og_image LIKE :b OR featured_image = :id', [':a' => $like, ':b' => $like, ':id' => $id], 'Article',
            fn($r) => '/blog/' . $r['slug'], fn($r) => $admin . '/posts/' . $r['id'] . '/edit');
        $q('SELECT id, title, slug FROM kn_projects WHERE content LIKE :a OR og_image LIKE :b OR thumbnail = :id', [':a' => $like, ':b' => $like, ':id' => $id], 'Réalisation',
            fn($r) => '/portfolio/' . $r['slug'], fn($r) => $admin . '/projects/' . $r['id'] . '/edit');
        $q('SELECT id, name AS title FROM kn_block_presets WHERE content LIKE :a', [':a' => $like], 'Bloc commun',
            fn($r) => '', fn($r) => $admin . '/blocks');
        return $out;
    }
}
