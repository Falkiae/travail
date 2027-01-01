<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\SiteAddress;

/** Fichiers destinés aux moteurs de recherche : plan du site et robots.txt. */
class SeoController extends BaseController
{
    public function robots(): void
    {
        // Rien n'est interdit ici : une page « noindex » doit rester lisible pour que Google voie la consigne.
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nDisallow:\n";
        if (!SiteAddress::isTestSite($_SERVER)) {
            echo "\nSitemap: " . $this->baseUrl() . "/sitemap.xml\n";
        }
    }

    /** Ancienne adresse du plan (WordPress), connue de Google. */
    public function oldSitemap(): void
    {
        $this->redirect('/sitemap.xml', 301);
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($this->entries() as $path => $modified) {
            $time = $modified !== null ? strtotime($modified) : false;
            echo '  <url><loc>' . htmlspecialchars($this->baseUrl() . $path, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
                . ($time !== false ? '<lastmod>' . date('Y-m-d', $time) . '</lastmod>' : '') . "</url>\n";
        }
        echo "</urlset>\n";
    }

    /**
     * Pages et articles en ligne. Sont laissés de côté : ce qui est masqué à Google,
     * ce qui renvoie ailleurs (redirection) ou dont la version officielle est une autre page.
     *
     * @return array<string, ?string> chemin => dernière modification
     */
    private function entries(): array
    {
        $pdo   = $this->db();
        $moved = array_flip($pdo->query('SELECT from_url FROM kn_redirections')->fetchAll(\PDO::FETCH_COLUMN));
        $out   = array('/' => null);
        $rows  = $pdo->query("SELECT slug, robots, canonical_url, updated_at FROM kn_pages WHERE status = 'published' AND lang = 'fr'
            AND NOT (slug = 'portfolio' AND (content IS NULL OR JSON_LENGTH(content) = 0)) ORDER BY sort_order, id");
        foreach ($rows->fetchAll(\PDO::FETCH_ASSOC) as $p) {
            $path = $p['slug'] === 'home' ? '/' : '/' . $p['slug'];
            if (stripos((string) $p['robots'], 'noindex') !== false) {
                continue;
            }
            $canonical = trim((string) $p['canonical_url']);
            if ($canonical !== '' && rtrim((string) parse_url($canonical, PHP_URL_PATH), '/') !== rtrim($path, '/')) {
                continue;
            }
            $out[$path] = $p['updated_at'];
        }
        $posts = $pdo->query("SELECT slug, updated_at FROM kn_posts WHERE status = 'published' AND lang = 'fr' ORDER BY id")->fetchAll(\PDO::FETCH_ASSOC);
        if ($posts !== array()) {
            $out['/blog'] = max(array_column($posts, 'updated_at'));
        }
        foreach ($posts as $p) {
            $out['/blog/' . $p['slug']] = $p['updated_at'];
        }
        return array_diff_key($out, $moved);
    }
}
