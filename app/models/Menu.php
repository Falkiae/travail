<?php
declare(strict_types=1);

namespace App\Models;

class Menu extends BaseModel
{
    protected string $table = 'kn_menus';

    public function findAll(string $lang = 'fr'): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM kn_menus WHERE lang = ? ORDER BY id ASC');
        $stmt->execute([$lang]);
        return $stmt->fetchAll();
    }

    public function getItemsByMenu(int $menuId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM kn_menu_items WHERE menu_id = ? ORDER BY sort_order ASC');
        $stmt->execute([$menuId]);
        return $stmt->fetchAll();
    }

    /**
     * Met à jour l'adresse des liens de menu qui pointent vers une page, un article ou la plateforme
     * de réservation : si la page change d'adresse, le lien suit tout seul.
     */
    public static function resolveLinks(array $items): array
    {
        static $pages = null, $posts = null, $booking = null;
        if ($pages === null) {
            $pages = $posts = [];
            $booking = '';
            try {
                $pdo = \App\Core\Database::getInstance();
                foreach ($pdo->query('SELECT id, slug FROM kn_pages')->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                    $pages[(int)$r['id']] = $r['slug'] === 'home' ? '/' : '/' . $r['slug'];
                }
                foreach ($pdo->query('SELECT id, slug FROM kn_posts')->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                    $posts[(int)$r['id']] = '/blog/' . $r['slug'];
                }
                $booking = (string)($pdo->query("SELECT `value` FROM kn_settings WHERE `key` = 'booking_url'")->fetchColumn() ?: '');
            } catch (\Throwable $e) {
            }
        }
        foreach ($items as $k => $it) {
            if (!is_array($it)) { continue; }
            $kind = $it['kind'] ?? '';
            if ($kind === 'page' && !empty($it['page_id']) && isset($pages[(int)$it['page_id']])) {
                $items[$k]['url'] = $pages[(int)$it['page_id']];
            } elseif ($kind === 'post' && !empty($it['post_id']) && isset($posts[(int)$it['post_id']])) {
                $items[$k]['url'] = $posts[(int)$it['post_id']];
            } elseif ($kind === 'booking' && $booking !== '') {
                $items[$k]['url'] = $booking;
            }
            if (!empty($it['children']) && is_array($it['children'])) {
                $items[$k]['children'] = self::resolveLinks($it['children']);
            }
        }
        return $items;
    }
}
