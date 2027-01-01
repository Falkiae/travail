<?php
declare(strict_types=1);

namespace App\Controllers;

class FrontController extends BaseController
{
    public function home(): void
    {
        $pdo      = $this->db();
        $settings = $this->fetchSettings($pdo);

        $booking_url = isset($settings['booking_url']) && $settings['booking_url']
            ? $settings['booking_url']
            : '#';

        $site_name = isset($settings['site_name']) && $settings['site_name']
            ? $settings['site_name']
            : 'Keepnew';

        $reviews = $this->fetchGoogleReviews($pdo, $settings);

        $blocks = array();
        try {
            $stmt = $pdo->prepare("SELECT content FROM kn_pages WHERE slug = 'home' AND lang = 'fr' LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row && isset($row['content']) && $row['content']) {
                $decoded = json_decode($row['content'], true);
                if (is_array($decoded)) {
                    $blocks = $decoded;
                }
            }
        } catch (\Exception $e) {
            $blocks = array();
        }

        $block_types = ['hero','services','two-col','how','booking-steps','domicile-atelier','reviews','zone','accordion','cta-final','heading','text','image','cta','html','video','file','quote','pricing','before-after','logos','seo-content','domicile-vs-atelier','sofa-simulator','prestation','blog-latest','vehicle-pricing','contact','terrace-calculator','fleet-calculator','plan-cards','price-table','car-advisor','price-nav','price-finder','rug-simulator','rug-sizes','list-cards','price-range','zone-photo','moments','text-links'];
        $block_styles = '';
        foreach ($block_types as $bt) {
            $css_key = 'block_css_' . $bt;
            if (!empty($settings[$css_key])) {
                $block_styles .= '/* ' . $bt . " */\n" . $settings[$css_key] . "\n";
            }
        }

        $lang      = isset($settings['lang']) ? $settings['lang'] : 'fr';
        $nav_items = $this->fetchNavItems($pdo, $lang);
        $latestPosts = $this->fetchLatestPosts($pdo, $lang, $blocks);

        $structuredData = $this->structuredGraph($settings, $reviews, $blocks, $this->baseUrl() . '/', array(
            'title'       => 'Nettoyage de canapés, matelas & voitures à domicile | ' . $site_name,
            'description' => 'Keepnew — Service de nettoyage professionnel à domicile en Belgique. Canapés, matelas, voitures, terrasses. Zone Liège, Namur, Bruxelles, Luxembourg. Devis gratuit.',
            'image'       => isset($settings['og_image_default']) ? $settings['og_image_default'] : '',
            'is_home'     => true,
        ));

        $this->view->render('home', [
            'title'       => 'Nettoyage à domicile — Canapés, Matelas &amp; Voitures | Keepnew',
            'meta_title'  => 'Nettoyage de canapés, matelas & voitures à domicile | Keepnew',
            'meta_description' => 'Keepnew — Service de nettoyage professionnel à domicile en Belgique. Canapés, matelas, voitures, terrasses. Zone Liège, Namur, Bruxelles, Luxembourg. Devis gratuit.',
            'booking_url' => $booking_url,
            'site_name'   => $site_name,
            'structured_data' => $structuredData,
            'logo_url'       => isset($settings['logo_url']) ? $settings['logo_url'] : '',
            'logo_light_url' => isset($settings['logo_light_url']) ? $settings['logo_light_url'] : '',
            'logo_rose_url'  => isset($settings['logo_rose_url'])  ? $settings['logo_rose_url']  : '',
            'logo_alt'       => isset($settings['logo_alt']) ? $settings['logo_alt'] : $site_name,
            'reviews'     => $reviews,
            'contact_channels' => $this->buildContactChannels($settings),
            'latest_posts' => $latestPosts,
            'blocks'      => $blocks,
            'nav_items'   => $nav_items,
            'gtm_id'       => isset($settings['gtm_id']) ? $settings['gtm_id'] : null,
            'head_custom_code' => isset($settings['head_custom_code']) ? (string) $settings['head_custom_code'] : '',
            'body_custom_code' => isset($settings['body_custom_code']) ? (string) $settings['body_custom_code'] : '',
            'noindex_all'  => isset($settings['noindex_all']) && $settings['noindex_all'] === '1',
            'robots_global' => isset($settings['robots_global']) ? $settings['robots_global'] : 'index,follow',
            'block_styles'  => $block_styles,
            'cache_version' => isset($settings['cache_version']) ? $settings['cache_version'] : '',
            'footer_menus'      => $this->fetchFooterMenus($pdo, $lang),
            'footer_tagline'    => isset($settings['footer_tagline']) ? $settings['footer_tagline'] : '',
            'footer_phone'      => isset($settings['footer_phone']) ? $settings['footer_phone'] : '',
            'footer_legal_text' => isset($settings['footer_legal_text']) ? $settings['footer_legal_text'] : '',
            'sticky_cta_enabled'      => ($settings['sticky_cta_enabled'] ?? '1') === '1',
            'sticky_cta_threshold'    => isset($settings['sticky_cta_threshold']) && $settings['sticky_cta_threshold'] !== '' ? (float) $settings['sticky_cta_threshold'] : 40,
            'sticky_cta_phone_label'  => isset($settings['sticky_cta_phone_label']) ? $settings['sticky_cta_phone_label'] : '',
            'sticky_cta_phone_number' => isset($settings['sticky_cta_phone_number']) && $settings['sticky_cta_phone_number'] !== '' ? $settings['sticky_cta_phone_number'] : (isset($settings['footer_phone']) ? $settings['footer_phone'] : ''),
            'sticky_cta_phone_icon'   => isset($settings['sticky_cta_phone_icon']) && $settings['sticky_cta_phone_icon'] !== '' ? $settings['sticky_cta_phone_icon'] : 'phone',
            'sticky_cta_book_label'   => isset($settings['sticky_cta_book_label']) && $settings['sticky_cta_book_label'] !== '' ? $settings['sticky_cta_book_label'] : 'Réserver un créneau',
            'sticky_cta_book_url'     => isset($settings['sticky_cta_book_url']) && $settings['sticky_cta_book_url'] !== '' ? $settings['sticky_cta_book_url'] : (isset($settings['booking_url']) && $settings['booking_url'] ? $settings['booking_url'] : '#'),
            'sticky_cta_book_icon'    => isset($settings['sticky_cta_book_icon']) && $settings['sticky_cta_book_icon'] !== '' ? $settings['sticky_cta_book_icon'] : 'calendar',
            'sticky_cta_mobile_hide'  => isset($settings['sticky_cta_mobile_hide']) ? (string) $settings['sticky_cta_mobile_hide'] : "/tarifs\n/polissage-voiture-liege\n/nettoyage-terrasse\n/nettoyage-tapis",
            'topbar'                  => $this->topbarData($settings, isset($reviews) && is_array($reviews) ? $reviews : array()),
            'cookie_banner_enabled' => ($settings['cookie_banner_enabled'] ?? '1') === '1',
            'cookie_banner_title'   => trim((string) ($settings['cookie_banner_title'] ?? '')) ?: 'Des cookies, si vous le voulez',
            'cookie_banner_text'    => self::cookieBannerText($settings),
            'cookie_policy_url'     => $settings['cookie_policy_url'] ?? '/politique-cookies',
        ], 'public');
    }

    private function fetchFooterMenus(\PDO $pdo, string $lang = 'fr'): array
    {
        try {
            $stmt = $pdo->prepare("SELECT name, items FROM kn_menus WHERE location = 'footer' AND lang = ? ORDER BY id");
            $stmt->execute([$lang]);
            $out = [];
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $items = json_decode($row['items'] ?? '[]', true);
                $out[] = [
                    'name'  => $row['name'],
                    'items' => is_array($items) ? \App\Models\Menu::resolveLinks($items) : [],
                ];
            }
            return $out;
        } catch (\Exception $e) {
            return [];
        }
    }

    private function slugifyMenuName(string $name): string
    {
        $name = mb_strtolower($name, 'UTF-8');
        if (function_exists('transliterator_transliterate')) {
            $name = transliterator_transliterate('Any-Latin; Latin-ASCII', $name);
        }
        $name = preg_replace('/[^a-z0-9]+/', '-', $name);
        return trim($name, '-');
    }

    /**
     * Fetch nav items from kn_menus for the given location and lang.
     */
    private function fetchNavItems(\PDO $pdo, string $lang = 'fr'): array
    {
        try {
            $stmt = $pdo->prepare(
                "SELECT items FROM kn_menus WHERE location = 'header' AND lang = ? LIMIT 1"
            );
            $stmt->execute(array($lang));
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row || empty($row['items'])) {
                return array();
            }
            $decoded = json_decode($row['items'], true);
            return is_array($decoded) ? \App\Models\Menu::resolveLinks($decoded) : array();
        } catch (\Exception $e) {
            return array();
        }
    }

    /**
     * Load all kn_settings key→value pairs into a flat array.
     */
    private function fetchSettings(\PDO $pdo): array
    {
        try {
            $stmt = $pdo->query("SELECT `key`, `value` FROM kn_settings");
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $out  = array();
            foreach ($rows as $row) {
                $out[$row['key']] = $row['value'];
            }
            return $out;
        } catch (\Exception $e) {
            return array();
        }
    }

    /**
     * Fetch Google reviews, using a 24h cache stored in kn_settings.
     * Returns array of up to 3 reviews with rating >= 4.
     */
    /**
     * Renvoie ['items' => [...avis...], 'rating' => 4.9, 'total' => 110].
     *
     * Limite dure de l'API Place Details (legacy) : Google ne renvoie
     * jamais plus de 5 avis par appel, quel que soit le tri demandé —
     * ce n'est pas un choix de ce code, impossible d'en obtenir plus par
     * cette voie. « rating » et « total » en revanche portent sur
     * l'intégralité des avis de la fiche, pas seulement les 5 renvoyés.
     */
    /** Nombre d'avis conservés dans l'archive glissante (voir plus bas). */
    private const REVIEWS_ARCHIVE_SIZE = 100;

    /**
     * Renvoie ['items' => [...avis...], 'rating' => 4.9, 'total' => 110].
     *
     * Limite dure de l'API Place Details (legacy) : Google ne renvoie
     * jamais plus de 5 avis par appel, quel que soit le tri demandé — ce
     * n'est pas un choix de ce code. Pour afficher un historique plus
     * large sans passer par l'API payante Business Profile (OAuth), on
     * cumule une archive glissante : chaque rafraîchissement (au plus une
     * fois par 24h grâce au cache) ajoute les avis pas encore vus à un
     * historique conservé en base, jusqu'à REVIEWS_ARCHIVE_SIZE. Cette
     * archive grossit donc progressivement (5 au départ, jusqu'à 15 au
     * fil des semaines si de nouveaux avis arrivent), elle n'affiche pas
     * 15 avis dès le premier chargement.
     */
    private function fetchGoogleReviews(\PDO $pdo, array $settings): array
    {
        $empty = array('items' => array(), 'rating' => null, 'total' => null);

        $cache    = isset($settings['google_reviews_cache']) ? $settings['google_reviews_cache'] : '';
        $cache_at = isset($settings['google_reviews_cache_at']) ? $settings['google_reviews_cache_at'] : '';
        $archive  = isset($settings['google_reviews_archive']) ? $settings['google_reviews_archive'] : '';
        // Le formulaire des réglages enregistre la clé sous google_reviews_api_key —
        // c'était lu ici sous google_api_key, une clé qu'aucun champ n'a jamais
        // écrite : l'appel API ne s'est donc jamais déclenché, quelle que soit la
        // valeur saisie dans l'admin.
        $api_key  = isset($settings['google_reviews_api_key']) ? trim($settings['google_reviews_api_key']) : '';
        $place_id = isset($settings['google_place_id']) ? trim($settings['google_place_id']) : '';

        $archiveItems = array();
        $decodedArchive = json_decode($archive, true);
        if (is_array($decodedArchive)) $archiveItems = $decodedArchive;

        // Check whether cache is still valid (< 24h old)
        $cache_valid = false;
        if ($cache && $cache_at) {
            $age = time() - strtotime($cache_at);
            if ($age !== false && $age < 86400) {
                $cache_valid = true;
            }
        }

        if ($cache_valid) {
            $data = json_decode($cache, true);
            if (is_array($data) && isset($data['items'])) {
                return array(
                    'items'  => $this->filterReviews($archiveItems ?: $data['items']),
                    'rating' => isset($data['rating']) ? $data['rating'] : null,
                    'total'  => isset($data['total']) ? $data['total'] : null,
                );
            }
        }

        // Pas de cache valide : on retente l'API, mais seulement si les deux
        // réglages sont réellement configurés.
        if ($api_key === '' || $place_id === '') {
            return $empty;
        }

        $url = 'https://maps.googleapis.com/maps/api/place/details/json'
             . '?place_id=' . rawurlencode($place_id)
             . '&fields=reviews,rating,user_ratings_total'
             . '&reviews_sort=newest'
             . '&key=' . rawurlencode($api_key)
             . '&language=fr';

        $ctx = stream_context_create(array(
            'http' => array(
                'timeout'       => 5,
                'method'        => 'GET',
                'ignore_errors' => true, // pour lire le corps même sur 4xx
            ),
        ));

        $response = @file_get_contents($url, false, $ctx);
        if ($response === false) {
            error_log('[Keepnew] Google Reviews : échec de connexion à l\'API Google Places.');
            // On sert l'archive existante plutôt que de tout vider sur un
            // simple accroc réseau.
            return array('items' => $this->filterReviews($archiveItems), 'rating' => null, 'total' => null);
        }

        $decoded = json_decode($response, true);
        $status  = isset($decoded['status']) ? $decoded['status'] : 'UNKNOWN';

        if (!is_array($decoded) || $status !== 'OK' || !isset($decoded['result'])) {
            // Toujours renvoyé silencieusement au visiteur (le bloc affiche
            // simplement son message de repli), mais consigné pour pouvoir
            // diagnostiquer une clé invalide, une API non activée, un Place
            // ID incorrect ou un quota dépassé.
            $message = isset($decoded['error_message']) ? $decoded['error_message'] : '';
            error_log('[Keepnew] Google Reviews : réponse API status=' . $status . ($message !== '' ? ' — ' . $message : ''));
            return array('items' => $this->filterReviews($archiveItems), 'rating' => null, 'total' => null);
        }

        $result   = $decoded['result'];
        $freshRaw = isset($result['reviews']) && is_array($result['reviews']) ? $result['reviews'] : array();
        $rating   = isset($result['rating']) ? (float) $result['rating'] : null;
        $total    = isset($result['user_ratings_total']) ? (int) $result['user_ratings_total'] : null;

        // Second lot : les avis « les plus pertinents » (souvent plus anciens et
        // plus détaillés) pour enrichir plus vite l'archive utilisée par le
        // filtre par prestation. Un seul appel de plus par période de cache.
        $relevantRaw = array();
        $relUrl = str_replace('&reviews_sort=newest', '&reviews_sort=most_relevant', str_replace('fields=reviews,rating,user_ratings_total', 'fields=reviews', $url));
        $relResponse = @file_get_contents($relUrl, false, $ctx);
        if ($relResponse !== false) {
            $relDecoded = json_decode($relResponse, true);
            if (is_array($relDecoded) && isset($relDecoded['status']) && $relDecoded['status'] === 'OK'
                && isset($relDecoded['result']['reviews']) && is_array($relDecoded['result']['reviews'])) {
                $relevantRaw = $relDecoded['result']['reviews'];
            }
        }

        $mergedArchive = $this->mergeReviewsArchive($archiveItems, array_merge($freshRaw, $relevantRaw));

        // Persist to cache
        try {
            $now = date('Y-m-d H:i:s');
            $this->upsertSetting($pdo, 'google_reviews_cache', json_encode(array(
                'items'  => $freshRaw,
                'rating' => $rating,
                'total'  => $total,
            )));
            $this->upsertSetting($pdo, 'google_reviews_cache_at', $now);
            $this->upsertSetting($pdo, 'google_reviews_archive', json_encode($mergedArchive));
        } catch (\Exception $e) {
            // Non-fatal — continue without caching
        }

        return array(
            'items'  => $this->filterReviews($mergedArchive),
            'rating' => $rating,
            'total'  => $total,
        );
    }

    /**
     * Fusionne un lot d'avis fraîchement récupéré dans l'archive existante :
     * dédoublonne (auteur + horodatage — un même avis renvoyé deux jours de
     * suite ne doit pas apparaître deux fois), trie du plus récent au plus
     * ancien, et conserve au maximum REVIEWS_ARCHIVE_SIZE entrées.
     */
    private function mergeReviewsArchive(array $existing, array $fresh): array
    {
        $byKey = array();
        foreach (array_merge($existing, $fresh) as $r) {
            if (!isset($r['author_name']) || !isset($r['time'])) continue;
            $key = $r['author_name'] . '|' . $r['time'];
            $byKey[$key] = $r; // la version la plus récemment vue écrase l'ancienne
        }
        $merged = array_values($byKey);
        usort($merged, function ($a, $b) {
            return (int) $b['time'] - (int) $a['time'];
        });
        return array_slice($merged, 0, self::REVIEWS_ARCHIVE_SIZE);
    }

    /**
     * Filtre les avis (note >= 4, les plus récents en premier, jusqu'à
     * REVIEWS_ARCHIVE_SIZE). L'archive fait déjà ce tri/cette limite ; cette
     * méthode reste le filet de sécurité pour toute source d'avis passée
     * directement (cache legacy, réponse API brute non archivée…).
     */
    private function filterReviews(array $reviews): array
    {
        $filtered = array();
        foreach ($reviews as $r) {
            if (isset($r['rating']) && (int)$r['rating'] >= 4) {
                $filtered[] = $r;
            }
        }
        usort($filtered, function ($a, $b) {
            $ta = isset($a['time']) ? (int)$a['time'] : 0;
            $tb = isset($b['time']) ? (int)$b['time'] : 0;
            return $tb - $ta;
        });
        return array_slice($filtered, 0, self::REVIEWS_ARCHIVE_SIZE);
    }

    /**
     * Barre de réassurance au-dessus du menu (Réglages › Barre de réassurance).
     * Chaque zone : icône, texte (plusieurs éléments séparés par « | », **gras** possible), lien facultatif.
     * Champs automatiques : {note}, {avis} (avis Google, sinon valeurs de secours), {telephone}.
     */
    private function topbarData(array $settings, array $reviews): array
    {
        $g = function ($k, $def) use ($settings) { return isset($settings[$k]) ? (string) $settings[$k] : $def; };
        if (empty($reviews['rating']) || empty($reviews['total'])) {
            $c = json_decode($g('google_reviews_cache', ''), true);
            if (is_array($c)) $reviews = array('rating' => !empty($reviews['rating']) ? $reviews['rating'] : (isset($c['rating']) ? $c['rating'] : null), 'total' => !empty($reviews['total']) ? $reviews['total'] : (isset($c['total']) ? $c['total'] : null));
        }
        $note = isset($reviews['rating']) && $reviews['rating'] ? number_format((float) $reviews['rating'], 1, ',', '') : $g('topbar_note', '4,9');
        $avis = isset($reviews['total']) && $reviews['total'] ? (string) (int) $reviews['total'] : $g('topbar_avis', '159');
        $phone = $g('footer_phone', '+32 (0)4 55 13 84 19');
        $vars = array('{note}' => $note, '{avis}' => $avis, '{telephone}' => $phone);
        $zones = array();
        $defs = array(
            'left'   => array('star',  '**{note}/5** · +{avis} avis Google', ''),
            'center' => array('check', 'Déplacement offert | Paiement après la prestation', ''),
            'right'  => array('phone', '**{telephone}**', 'tel:{telephone}'),
        );
        foreach ($defs as $z => $d) {
            $text = trim(strtr($g('topbar_' . $z, $d[1]), $vars));
            $url  = trim(strtr($g('topbar_' . $z . '_url', $d[2]), $vars));
            if (strpos($url, 'tel:') === 0) $url = 'tel:' . preg_replace('/[^+0-9]/', '', substr($url, 4));
            $zones[$z] = array('icon' => $g('topbar_' . $z . '_icon', $d[0]), 'items' => array_values(array_filter(array_map('trim', explode('|', $text)), 'strlen')), 'url' => $url);
        }
        return array(
            'enabled' => $g('topbar_enabled', '1') === '1',
            'mobile'  => in_array($g('topbar_mobile', 'short'), array('short', 'left', 'none'), true) ? $g('topbar_mobile', 'short') : 'short',
            'zones'   => $zones,
        );
    }

    /**
     * Graphe schema.org de la page (entreprise, site, page, fil d'Ariane,
     * FAQ, services/tarifs, note Google…), déduit des blocs présents.
     */
    private function structuredGraph(array $settings, array $reviews, array $blocks, string $url, array $opts = array()): array
    {
        return array(\App\Core\StructuredData::build(array_merge(array(
            'base'     => $this->baseUrl(),
            'settings' => $settings,
            'reviews'  => $reviews,
            'blocks'   => $blocks,
            'url'      => $url,
            'lang'     => isset($settings['lang']) ? $settings['lang'] : 'fr',
        ), $opts)));
    }

    /**
     * INSERT or UPDATE a kn_settings row.
     */
    private function upsertSetting(\PDO $pdo, string $key, string $value): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO kn_settings (`key`, `value`) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)"
        );
        $stmt->execute(array($key, $value));
    }

    /**
     * Convertit un chemin relatif (/uploads/x.jpg) en URL absolue. Laisse
     * intactes les URLs déjà absolues. Requis par les données structurées,
     * que les moteurs ne doivent jamais recevoir en chemin relatif.
     */
    private function absUrl(string $path): string
    {
        if ($path === '') return '';
        if (preg_match('#^https?://#i', $path)) return $path;
        return $this->baseUrl() . '/' . ltrim($path, '/');
    }

    /**
     * Variables communes à toutes les pages publiques (nav, footer, logo…),
     * pour éviter de les répéter dans chaque action qui rend le layout public.
     */
    private function commonPublicData(\PDO $pdo, array $settings, string $lang): array
    {
        $site_name = isset($settings['site_name']) && $settings['site_name'] ? $settings['site_name'] : 'Keepnew';
        return array(
            'booking_url'    => isset($settings['booking_url']) && $settings['booking_url'] ? $settings['booking_url'] : '#',
            'site_name'      => $site_name,
            'logo_url'       => isset($settings['logo_url']) ? $settings['logo_url'] : '',
            'logo_light_url' => isset($settings['logo_light_url']) ? $settings['logo_light_url'] : '',
            'logo_rose_url'  => isset($settings['logo_rose_url'])  ? $settings['logo_rose_url']  : '',
            'logo_alt'       => isset($settings['logo_alt']) ? $settings['logo_alt'] : $site_name,
            'nav_items'      => $this->fetchNavItems($pdo, $lang),
            'gtm_id'         => isset($settings['gtm_id']) ? $settings['gtm_id'] : null,
            'head_custom_code' => isset($settings['head_custom_code']) ? (string) $settings['head_custom_code'] : '',
            'body_custom_code' => isset($settings['body_custom_code']) ? (string) $settings['body_custom_code'] : '',
            'noindex_all'    => isset($settings['noindex_all']) && $settings['noindex_all'] === '1',
            'robots_global'  => isset($settings['robots_global']) ? $settings['robots_global'] : 'index,follow',
            'cache_version'  => isset($settings['cache_version']) ? $settings['cache_version'] : '',
            'footer_menus'      => $this->fetchFooterMenus($pdo, $lang),
            'footer_tagline'    => isset($settings['footer_tagline']) ? $settings['footer_tagline'] : '',
            'footer_phone'      => isset($settings['footer_phone']) ? $settings['footer_phone'] : '',
            'footer_legal_text' => isset($settings['footer_legal_text']) ? $settings['footer_legal_text'] : '',
            'sticky_cta_enabled'      => ($settings['sticky_cta_enabled'] ?? '1') === '1',
            'sticky_cta_threshold'    => isset($settings['sticky_cta_threshold']) && $settings['sticky_cta_threshold'] !== '' ? (float) $settings['sticky_cta_threshold'] : 40,
            'sticky_cta_phone_label'  => isset($settings['sticky_cta_phone_label']) ? $settings['sticky_cta_phone_label'] : '',
            'sticky_cta_phone_number' => isset($settings['sticky_cta_phone_number']) && $settings['sticky_cta_phone_number'] !== '' ? $settings['sticky_cta_phone_number'] : (isset($settings['footer_phone']) ? $settings['footer_phone'] : ''),
            'sticky_cta_phone_icon'   => isset($settings['sticky_cta_phone_icon']) && $settings['sticky_cta_phone_icon'] !== '' ? $settings['sticky_cta_phone_icon'] : 'phone',
            'sticky_cta_book_label'   => isset($settings['sticky_cta_book_label']) && $settings['sticky_cta_book_label'] !== '' ? $settings['sticky_cta_book_label'] : 'Réserver un créneau',
            'sticky_cta_book_url'     => isset($settings['sticky_cta_book_url']) && $settings['sticky_cta_book_url'] !== '' ? $settings['sticky_cta_book_url'] : (isset($settings['booking_url']) && $settings['booking_url'] ? $settings['booking_url'] : '#'),
            'sticky_cta_book_icon'    => isset($settings['sticky_cta_book_icon']) && $settings['sticky_cta_book_icon'] !== '' ? $settings['sticky_cta_book_icon'] : 'calendar',
            'sticky_cta_mobile_hide'  => isset($settings['sticky_cta_mobile_hide']) ? (string) $settings['sticky_cta_mobile_hide'] : "/tarifs\n/polissage-voiture-liege\n/nettoyage-terrasse\n/nettoyage-tapis",
            'topbar'                  => $this->topbarData($settings, array()),
            'cookie_banner_enabled' => ($settings['cookie_banner_enabled'] ?? '1') === '1',
            'cookie_banner_title'   => trim((string) ($settings['cookie_banner_title'] ?? '')) ?: 'Des cookies, si vous le voulez',
            'cookie_banner_text'    => self::cookieBannerText($settings),
            'cookie_policy_url'     => $settings['cookie_policy_url'] ?? '/politique-cookies',
        );
    }

    /**
     * Ajoute l'URL de la vignette (webp de préférence) et le nom de la
     * catégorie à une liste d'articles issue de kn_posts.
     */
    /**
     * Canaux de contact lus dans les réglages, pour le bloc « contact »
     * (les blocs ne reçoivent pas $settings).
     */
    private function buildContactChannels(array $settings): array
    {
        $get = function ($k) use ($settings) { return isset($settings[$k]) ? trim((string) $settings[$k]) : ''; };
        $wa = preg_replace('/\D+/', '', $get('whatsapp_number'));
        $m  = $get('messenger_page');
        if ($m !== '' && !preg_match('#^https?://#i', $m)) {
            $m = 'https://m.me/' . rawurlencode(ltrim(preg_replace('#^.*facebook\.com/#i', '', $m), '/@'));
        } elseif ($m !== '' && !preg_match('#^https://(m\.me|www\.messenger\.com|www\.facebook\.com|facebook\.com)/#i', $m)) {
            $m = '';
        }
        $url = function ($v) { return preg_match('#^https?://#i', $v) ? $v : ''; };
        return array(
            'phone'     => $get('footer_phone'),
            'email'     => $get('contact_notify_email'),
            'whatsapp'  => $wa,
            'messenger' => $m,
            'socials'   => array_filter(array(
                'facebook'  => $url($get('social_facebook')),
                'instagram' => $url($get('social_instagram')),
                'linkedin'  => $url($get('social_linkedin')),
                'twitter'   => $url($get('social_twitter')),
            )),
            'privacy_url' => $get('cookie_policy_url'),
        );
    }

    /**
     * Derniers articles publiés pour le bloc « blog-latest » ; ne requête
     * la base que si un tel bloc figure sur la page.
     */
    private function fetchLatestPosts(\PDO $pdo, string $lang, array $blocks): array
    {
        $limit = 0;
        foreach ($blocks as $b) {
            if (isset($b['type']) && $b['type'] === 'blog-latest') {
                $n = isset($b['count']) ? (int) $b['count'] : 3;
                $limit = max($limit, max(1, min(6, $n)));
            }
        }
        if ($limit === 0) return array();
        try {
            $stmt = $pdo->prepare(
                "SELECT * FROM kn_posts WHERE status = ? AND lang = ? ORDER BY COALESCE(published_at, created_at) DESC LIMIT $limit"
            );
            $stmt->execute(array('published', $lang));
            return $this->hydratePosts($pdo, $stmt->fetchAll(\PDO::FETCH_ASSOC));
        } catch (\Exception $e) {
            return array();
        }
    }

    private function hydratePosts(\PDO $pdo, array $posts): array
    {
        if (!$posts) return $posts;

        $mediaIds = array_values(array_unique(array_filter(array_map(function ($p) {
            return isset($p['featured_image']) ? (int) $p['featured_image'] : 0;
        }, $posts))));
        $media = array();
        if ($mediaIds) {
            $in   = implode(',', array_fill(0, count($mediaIds), '?'));
            $stmt = $pdo->prepare("SELECT id, path, webp_path FROM kn_media WHERE id IN ($in)");
            $stmt->execute($mediaIds);
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $media[(int) $row['id']] = $row;
            }
        }

        $catIds = array_values(array_unique(array_filter(array_map(function ($p) {
            return isset($p['category_id']) ? (int) $p['category_id'] : 0;
        }, $posts))));
        $cats = array();
        if ($catIds) {
            $in   = implode(',', array_fill(0, count($catIds), '?'));
            $stmt = $pdo->prepare("SELECT id, name, slug FROM kn_categories WHERE id IN ($in)");
            $stmt->execute($catIds);
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $cats[(int) $row['id']] = $row;
            }
        }

        foreach ($posts as &$p) {
            $imgId = isset($p['featured_image']) ? (int) $p['featured_image'] : 0;
            $p['image_url'] = ($imgId && isset($media[$imgId]))
                ? (!empty($media[$imgId]['webp_path']) ? $media[$imgId]['webp_path'] : $media[$imgId]['path'])
                : '';
            $catId = isset($p['category_id']) ? (int) $p['category_id'] : 0;
            $p['category_name'] = ($catId && isset($cats[$catId])) ? $cats[$catId]['name'] : '';
            $p['category_slug'] = ($catId && isset($cats[$catId])) ? $cats[$catId]['slug'] : '';
        }
        unset($p);

        return $posts;
    }

    public function blogList(): void
    {
        $pdo      = $this->db();
        $settings = $this->fetchSettings($pdo);
        $lang     = isset($settings['lang']) ? $settings['lang'] : 'fr';

        $perPage = 9;
        $page    = max(1, (int) (isset($_GET['page']) ? $_GET['page'] : 1));
        $catSlug = trim((string) (isset($_GET['cat']) ? $_GET['cat'] : ''));

        $where  = 'status = ? AND lang = ?';
        $params = array('published', $lang);

        $activeCategory = null;
        if ($catSlug !== '') {
            $stmt = $pdo->prepare('SELECT id, name, slug FROM kn_categories WHERE slug = ? AND lang = ? LIMIT 1');
            $stmt->execute(array($catSlug, $lang));
            $activeCategory = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
            if ($activeCategory) {
                $where   .= ' AND category_id = ?';
                $params[] = (int) $activeCategory['id'];
            } else {
                // Catégorie inconnue : aucun résultat plutôt qu'une liste non filtrée trompeuse
                $where   .= ' AND 1 = 0';
            }
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM kn_posts WHERE $where");
        $countStmt->execute($params);
        $total      = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;

        $stmt = $pdo->prepare(
            "SELECT * FROM kn_posts WHERE $where ORDER BY COALESCE(published_at, created_at) DESC LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);
        $posts = $this->hydratePosts($pdo, $stmt->fetchAll(\PDO::FETCH_ASSOC));

        $catStmt = $pdo->prepare('SELECT id, name, slug FROM kn_categories WHERE lang = ? ORDER BY name');
        $catStmt->execute(array($lang));
        $categories = $catStmt->fetchAll(\PDO::FETCH_ASSOC);

        $metaTitle = $activeCategory
            ? $activeCategory['name'] . ' — Blog | ' . (isset($settings['site_name']) && $settings['site_name'] ? $settings['site_name'] : 'Keepnew')
            : 'Blog — Conseils d\'entretien';
        $canonicalUrl = $this->baseUrl() . '/blog' . ($activeCategory ? '?cat=' . urlencode($activeCategory['slug']) : '');

        $crumbs = array(array('Accueil', $this->baseUrl() . '/'), array('Blog', $this->baseUrl() . '/blog'));
        if ($activeCategory) $crumbs[] = array($activeCategory['name'], $canonicalUrl);
        $structuredData = $this->structuredGraph($settings, $this->fetchGoogleReviews($pdo, $settings), array(), $canonicalUrl, array(
            'title'       => $metaTitle,
            'description' => $activeCategory ? 'Articles de la catégorie ' . $activeCategory['name'] : 'Conseils, astuces et actualités Keepnew pour l\'entretien de vos canapés, matelas et véhicules.',
            'breadcrumb'  => $crumbs,
            'extra'       => array(array(
                '@type'      => 'CollectionPage',
                '@id'        => $canonicalUrl . '#collection',
                'url'        => $canonicalUrl,
                'name'       => $metaTitle,
                'isPartOf'   => array('@id' => $this->baseUrl() . '/#website'),
                'hasPart'    => array_values(array_map(function ($p) { return array('@type' => 'BlogPosting', 'headline' => $p['title'], 'url' => $this->baseUrl() . '/blog/' . $p['slug']); }, $posts)),
            )),
        ));

        $data = array_merge($this->commonPublicData($pdo, $settings, $lang), array(
            'title'             => $metaTitle,
            'meta_title'        => $metaTitle,
            'meta_description'  => $activeCategory
                ? 'Tous les articles Keepnew de la catégorie ' . $activeCategory['name'] . ' — conseils d\'entretien, actualités et coulisses de l\'atelier.'
                : 'Conseils, astuces et actualités Keepnew pour l\'entretien de vos canapés, matelas et véhicules.',
            'canonical_url'     => $canonicalUrl,
            'structured_data'   => $structuredData,
            'posts'             => $posts,
            'categories'        => $categories,
            'active_category'   => $activeCategory,
            'page'              => $page,
            'total_pages'       => $totalPages,
            'block_styles'      => '',
        ));
        $this->view->render('blog-list', $data);
    }

    /** CSS personnalisé par type de bloc (Réglages), pour les articles. */
    private function blockStylesFor(array $settings): string
    {
        $types = ['hero','services','two-col','how','booking-steps','domicile-atelier','reviews','zone','accordion','cta-final','heading','text','image','cta','html','video','file','quote','pricing','before-after','logos','seo-content','domicile-vs-atelier','sofa-simulator','prestation','blog-latest','vehicle-pricing','contact','terrace-calculator','fleet-calculator','plan-cards','price-table','car-advisor','price-nav','price-finder','rug-simulator','rug-sizes','list-cards','price-range','zone-photo','moments','text-links'];
        $css = '';
        foreach ($types as $bt) {
            $key = 'block_css_' . $bt;
            if (!empty($settings[$key])) {
                $css .= '/* ' . $bt . " */\n" . $settings[$key] . "\n";
            }
        }
        return $css;
    }

    public function blogPost(string $slug): void
    {
        $pdo      = $this->db();
        $settings = $this->fetchSettings($pdo);
        $lang     = isset($settings['lang']) ? $settings['lang'] : 'fr';

        $stmt = $pdo->prepare('SELECT * FROM kn_posts WHERE slug = ? AND lang = ? LIMIT 1');
        $stmt->execute(array($slug, $lang));
        $post = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$post || ($post['status'] !== 'published' && !\App\Core\Auth::isLoggedIn())) {
            \App\Core\NotFoundLog::log('/blog/' . $slug);
            http_response_code(404);
            $data = array_merge($this->commonPublicData($pdo, $settings, $lang), array(
                'title' => 'Article introuvable',
            ));
            $this->view->render('blog-not-found', $data);
            return;
        }

        $posts = $this->hydratePosts($pdo, array($post));
        $post  = $posts[0];

        $blocks = array();
        if (!empty($post['content'])) {
            $decoded = json_decode($post['content'], true);
            if (is_array($decoded)) $blocks = $decoded;
        }

        // Articles liés : même catégorie de préférence, sinon les plus récents
        $related = array();
        if (!empty($post['category_id'])) {
            $stmt = $pdo->prepare(
                "SELECT * FROM kn_posts WHERE status = 'published' AND lang = ? AND category_id = ? AND id != ?
                 ORDER BY COALESCE(published_at, created_at) DESC LIMIT 3"
            );
            $stmt->execute(array($lang, (int) $post['category_id'], (int) $post['id']));
            $related = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }
        if (count($related) < 3) {
            $stmt = $pdo->prepare(
                "SELECT * FROM kn_posts WHERE status = 'published' AND lang = ? AND id != ?
                 ORDER BY COALESCE(published_at, created_at) DESC LIMIT ?"
            );
            $need = 3 - count($related);
            $excludeIds = array_merge(array((int) $post['id']), array_column($related, 'id'));
            $placeholders = implode(',', array_fill(0, count($excludeIds), '?'));
            $stmt = $pdo->prepare(
                "SELECT * FROM kn_posts WHERE status = 'published' AND lang = ? AND id NOT IN ($placeholders)
                 ORDER BY COALESCE(published_at, created_at) DESC LIMIT $need"
            );
            $stmt->execute(array_merge(array($lang), $excludeIds));
            $related = array_merge($related, $stmt->fetchAll(\PDO::FETCH_ASSOC));
        }
        $related = $this->hydratePosts($pdo, $related);

        // Temps de lecture estimé (~200 mots/min) à partir du texte des blocs
        $wordCount = 0;
        array_walk_recursive($blocks, function ($v) use (&$wordCount) {
            if (is_string($v)) $wordCount += str_word_count(strip_tags($v));
        });
        $readingMinutes = max(1, (int) ceil($wordCount / 200));

        $siteName     = isset($settings['site_name']) && $settings['site_name'] ? $settings['site_name'] : 'Keepnew';
        $canonicalUrl = $this->baseUrl() . '/blog/' . $slug;
        $ogImageUrl   = isset($post['og_image']) && $post['og_image'] ? $post['og_image'] : $post['image_url'];
        $ogImageAbs   = $ogImageUrl ? $this->absUrl($ogImageUrl) : '';
        $publishedIso = date('c', strtotime(!empty($post['published_at']) ? $post['published_at'] : $post['created_at']));
        $modifiedIso  = date('c', strtotime(!empty($post['updated_at']) ? $post['updated_at'] : $publishedIso));
        $metaDesc     = isset($post['meta_description']) && $post['meta_description'] ? $post['meta_description'] : $post['excerpt'];

        // BlogPosting : les moteurs classiques comme les moteurs génératifs
        // (GEO) s'appuient sur ces champs pour citer la page avec ses faits
        // exacts — auteur, dates, temps de lecture, catégorie.
        $blogPosting = array(
            '@type'            => 'BlogPosting',
            '@id'              => $canonicalUrl . '#article',
            'headline'         => $post['title'],
            'description'      => $metaDesc,
            'mainEntityOfPage' => array('@id' => $canonicalUrl . '#webpage'),
            'url'              => $canonicalUrl,
            'datePublished'    => $publishedIso,
            'dateModified'     => $modifiedIso,
            'inLanguage'       => $lang === 'nl' ? 'nl-BE' : 'fr-BE',
            'author'           => array('@id' => $this->baseUrl() . '/#business'),
            'publisher'        => array('@id' => $this->baseUrl() . '/#business'),
            'wordCount'        => $wordCount,
            'timeRequired'     => 'PT' . $readingMinutes . 'M',
        );
        if ($ogImageAbs) $blogPosting['image'] = $ogImageAbs;
        if (!empty($post['category_name'])) $blogPosting['articleSection'] = $post['category_name'];

        $crumbs = array(array('Accueil', $this->baseUrl() . '/'), array('Blog', $this->baseUrl() . '/blog'));
        if (!empty($post['category_name'])) $crumbs[] = array($post['category_name'], $this->baseUrl() . '/blog?cat=' . urlencode($post['category_slug']));
        $crumbs[] = array($post['title'], $canonicalUrl);

        // Blocs « données » : mêmes variables que sur une page (avis Google,
        // canaux de contact, derniers articles), chargées seulement si utiles.
        $blockTypesUsed = array();
        foreach ($blocks as $bl) {
            if (isset($bl['type'])) $blockTypesUsed[$bl['type']] = true;
        }
        $extraData = array();
        // Note Google : lue dans le cache (24 h), publiée dans le graphe de toutes les pages
        $postReviews = $this->fetchGoogleReviews($pdo, $settings);
        if (isset($blockTypesUsed['reviews'])) $extraData['reviews'] = $postReviews;
        $structuredData = $this->structuredGraph($settings, $postReviews, $blocks, $canonicalUrl, array(
            'title'       => $post['title'],
            'description' => $metaDesc,
            'image'       => $ogImageAbs,
            'published'   => $publishedIso,
            'modified'    => $modifiedIso,
            'breadcrumb'  => $crumbs,
            'extra'       => array($blogPosting),
        ));
        if (isset($blockTypesUsed['contact'])) {
            $extraData['contact_channels'] = $this->buildContactChannels($settings);
        }
        if (isset($blockTypesUsed['blog-latest'])) {
            $extraData['latest_posts'] = $this->fetchLatestPosts($pdo, $lang, $blocks);
        }

        $data = array_merge($this->commonPublicData($pdo, $settings, $lang), $extraData, array(
            'title'             => isset($post['meta_title']) && $post['meta_title'] ? $post['meta_title'] : $post['title'],
            'meta_title'        => isset($post['meta_title']) ? $post['meta_title'] : $post['title'],
            'meta_description'  => $metaDesc,
            'og_image'          => $ogImageAbs,
            'og_type'           => 'article',
            'canonical_url'     => $canonicalUrl,
            'article_published_time' => $publishedIso,
            'article_modified_time'  => $modifiedIso,
            'article_section'        => isset($post['category_name']) ? $post['category_name'] : '',
            'structured_data'   => $structuredData,
            'slug'              => $slug,
            'post'              => $post,
            'blocks'            => $blocks,
            'related_posts'     => $related,
            'reading_minutes'   => $readingMinutes,
            'block_styles'      => $this->blockStylesFor($settings),
        ));
        $this->view->render('blog-post', $data);
    }

    /** Page « Réalisations » : en ligne seulement une fois remplie (une page vide n'a rien à montrer). */
    public function portfolioList(): void
    {
        $st = $this->db()->prepare("SELECT content FROM kn_pages WHERE slug = 'portfolio' AND status = 'published' LIMIT 1");
        $st->execute();
        if (!json_decode((string) $st->fetchColumn(), true)) {
            \App\Core\NotFoundLog::log('/portfolio');
            $this->notFound();
            return;
        }
        $this->page('portfolio');
    }

    public function portfolioItem(string $slug): void
    {
        $pdo = $this->db();
        $st  = $pdo->prepare("SELECT title, content FROM kn_projects WHERE slug = ? AND status = 'published' LIMIT 1");
        $st->execute(array($slug));
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        $blocks = $row ? json_decode((string) $row['content'], true) : null;
        if (!is_array($blocks) || $blocks === array()) {
            \App\Core\NotFoundLog::log('/portfolio/' . $slug);
            $this->notFound();
            return;
        }
        $settings = $this->fetchSettings($pdo);
        $this->view->render('portfolio', array_merge($this->commonPublicData($pdo, $settings, $settings['lang'] ?? 'fr'), array(
            'title' => $row['title'], 'slug' => 'portfolio/' . $slug, 'blocks' => $blocks,
        )), 'public');
    }

    public function page(string $slug, ?array $previewRow = null): void
    {
        $pdo      = $this->db();
        $settings = $this->fetchSettings($pdo);
        if ($previewRow !== null) {
            // Aperçu de l'éditeur : pas de suivi, pas de bannière cookies
            $settings['gtm_id'] = '';
            $settings['head_custom_code'] = '';
            $settings['body_custom_code'] = '';
            $settings['cookie_banner_enabled'] = '0';
        }

        $booking_url = isset($settings['booking_url']) && $settings['booking_url']
            ? $settings['booking_url']
            : '#';

        $site_name = isset($settings['site_name']) && $settings['site_name']
            ? $settings['site_name']
            : 'Keepnew';

        $lang      = isset($settings['lang']) ? $settings['lang'] : 'fr';
        $nav_items = $this->fetchNavItems($pdo, $lang);

        $blocks = array();
        $page_row = null;
        $template = 'page';
        try {
            if ($previewRow !== null) {
                $page_row = $previewRow;
            } else {
                $stmt = $pdo->prepare("SELECT * FROM kn_pages WHERE slug = ? AND lang = ? LIMIT 1");
                $stmt->execute([$slug, $lang]);
                $page_row = $stmt->fetch(\PDO::FETCH_ASSOC);
            }
            if ($page_row && isset($page_row['content']) && $page_row['content']) {
                $decoded = json_decode($page_row['content'], true);
                if (is_array($decoded)) {
                    $blocks = $decoded;
                }
            }
            if ($page_row && isset($page_row['template']) && in_array($page_row['template'], array('home', 'page', 'service', 'blog-list', 'portfolio', 'reservation'), true)) {
                $template = $page_row['template'];
            }
        } catch (\Exception $e) {
            $blocks = array();
        }

        // Page inexistante, ou brouillon vu par un visiteur : vraie 404 (et non une page vide en 200)
        if (!$page_row || (isset($page_row['status']) && $page_row['status'] !== 'published' && !\App\Core\Auth::isLoggedIn())) {
            \App\Core\NotFoundLog::log('/' . $slug);
            $this->notFound();
            return;
        }

        $block_types = ['hero','services','two-col','how','booking-steps','domicile-atelier','reviews','zone','accordion','cta-final','heading','text','image','cta','html','video','file','quote','pricing','before-after','logos','seo-content','domicile-vs-atelier','sofa-simulator','prestation','blog-latest','vehicle-pricing','contact','terrace-calculator','fleet-calculator','plan-cards','price-table','car-advisor','price-nav','price-finder','rug-simulator','rug-sizes','list-cards','price-range','zone-photo','moments','text-links'];
        $block_styles = '';
        foreach ($block_types as $bt) {
            $css_key = 'block_css_' . $bt;
            if (!empty($settings[$css_key])) {
                $block_styles .= '/* ' . $bt . " */\n" . $settings[$css_key] . "\n";
            }
        }

        $reviews = $this->fetchGoogleReviews($pdo, $settings);

        $pageCanonical = isset($page_row['canonical_url']) && $page_row['canonical_url']
            ? $page_row['canonical_url']
            : $this->baseUrl() . '/' . $slug;
        $pageTitle = isset($page_row['title']) && $page_row['title'] ? $page_row['title'] : $slug;
        $pageStructuredData = $this->structuredGraph($settings, $reviews, $blocks, $pageCanonical, array(
            'title'       => isset($page_row['meta_title']) && $page_row['meta_title'] ? $page_row['meta_title'] : $pageTitle,
            'description' => isset($page_row['meta_description']) ? $page_row['meta_description'] : '',
            'image'       => isset($page_row['og_image']) && $page_row['og_image'] ? $page_row['og_image'] : (isset($settings['og_image_default']) ? $settings['og_image_default'] : ''),
            'modified'    => !empty($page_row['updated_at']) ? date('c', strtotime($page_row['updated_at'])) : null,
            'breadcrumb'  => array(array('Accueil', $this->baseUrl() . '/'), array($pageTitle, $pageCanonical)),
        ));

        $this->view->render($template, array(
            'title'       => isset($page_row['meta_title']) && $page_row['meta_title'] ? $page_row['meta_title'] : (isset($page_row['title']) ? $page_row['title'] : $slug),
            'meta_title'  => isset($page_row['meta_title']) ? $page_row['meta_title'] : '',
            'meta_description' => isset($page_row['meta_description']) ? $page_row['meta_description'] : '',
            // Adresse complète : Facebook, WhatsApp… n'acceptent pas les chemins relatifs
            'og_image'    => isset($page_row['og_image']) && strpos((string) $page_row['og_image'], '/') === 0 ? $this->baseUrl() . $page_row['og_image'] : (isset($page_row['og_image']) ? $page_row['og_image'] : ''),
            'canonical_url' => isset($page_row['canonical_url']) ? $page_row['canonical_url'] : '',
            'robots'      => isset($page_row['robots']) ? $page_row['robots'] : '',
            'slug'        => $slug,
            'booking_url' => $booking_url,
            'site_name'   => $site_name,
            'structured_data' => $pageStructuredData,
            'logo_url'       => isset($settings['logo_url']) ? $settings['logo_url'] : '',
            'logo_light_url' => isset($settings['logo_light_url']) ? $settings['logo_light_url'] : '',
            'logo_rose_url'  => isset($settings['logo_rose_url'])  ? $settings['logo_rose_url']  : '',
            'logo_alt'       => isset($settings['logo_alt']) ? $settings['logo_alt'] : $site_name,
            'nav_items'   => $nav_items,
            'blocks'      => $blocks,
            'reviews'     => $reviews,
            'latest_posts' => $this->fetchLatestPosts($pdo, $lang, $blocks),
            'contact_channels' => $this->buildContactChannels($settings),
            'gtm_id'      => isset($settings['gtm_id']) ? $settings['gtm_id'] : null,
            'head_custom_code' => isset($settings['head_custom_code']) ? (string) $settings['head_custom_code'] : '',
            'body_custom_code' => isset($settings['body_custom_code']) ? (string) $settings['body_custom_code'] : '',
            'noindex_all' => isset($settings['noindex_all']) && $settings['noindex_all'] === '1',
            'robots_global' => isset($settings['robots_global']) ? $settings['robots_global'] : 'index,follow',
            'block_styles'  => $block_styles,
            'cache_version' => isset($settings['cache_version']) ? $settings['cache_version'] : '',
            'footer_menus'      => $this->fetchFooterMenus($pdo, $lang),
            'footer_tagline'    => isset($settings['footer_tagline']) ? $settings['footer_tagline'] : '',
            'footer_phone'      => isset($settings['footer_phone']) ? $settings['footer_phone'] : '',
            'footer_legal_text' => isset($settings['footer_legal_text']) ? $settings['footer_legal_text'] : '',
            'sticky_cta_enabled'      => ($settings['sticky_cta_enabled'] ?? '1') === '1',
            'sticky_cta_threshold'    => isset($settings['sticky_cta_threshold']) && $settings['sticky_cta_threshold'] !== '' ? (float) $settings['sticky_cta_threshold'] : 40,
            'sticky_cta_phone_label'  => isset($settings['sticky_cta_phone_label']) ? $settings['sticky_cta_phone_label'] : '',
            'sticky_cta_phone_number' => isset($settings['sticky_cta_phone_number']) && $settings['sticky_cta_phone_number'] !== '' ? $settings['sticky_cta_phone_number'] : (isset($settings['footer_phone']) ? $settings['footer_phone'] : ''),
            'sticky_cta_phone_icon'   => isset($settings['sticky_cta_phone_icon']) && $settings['sticky_cta_phone_icon'] !== '' ? $settings['sticky_cta_phone_icon'] : 'phone',
            'sticky_cta_book_label'   => isset($settings['sticky_cta_book_label']) && $settings['sticky_cta_book_label'] !== '' ? $settings['sticky_cta_book_label'] : 'Réserver un créneau',
            'sticky_cta_book_url'     => isset($settings['sticky_cta_book_url']) && $settings['sticky_cta_book_url'] !== '' ? $settings['sticky_cta_book_url'] : (isset($settings['booking_url']) && $settings['booking_url'] ? $settings['booking_url'] : '#'),
            'sticky_cta_book_icon'    => isset($settings['sticky_cta_book_icon']) && $settings['sticky_cta_book_icon'] !== '' ? $settings['sticky_cta_book_icon'] : 'calendar',
            'sticky_cta_mobile_hide'  => isset($settings['sticky_cta_mobile_hide']) ? (string) $settings['sticky_cta_mobile_hide'] : "/tarifs\n/polissage-voiture-liege\n/nettoyage-terrasse\n/nettoyage-tapis",
            'topbar'                  => $this->topbarData($settings, isset($reviews) && is_array($reviews) ? $reviews : array()),
            'cookie_banner_enabled' => ($settings['cookie_banner_enabled'] ?? '1') === '1',
            'cookie_banner_title'   => trim((string) ($settings['cookie_banner_title'] ?? '')) ?: 'Des cookies, si vous le voulez',
            'cookie_banner_text'    => self::cookieBannerText($settings),
            'cookie_policy_url'     => $settings['cookie_policy_url'] ?? '/politique-cookies',
        ), 'public');
    }

    public function notFound(): void
    {
        http_response_code(404);
        $pdo = $this->db();
        $settings = $this->fetchSettings($pdo);
        $lang = isset($settings['lang']) ? $settings['lang'] : 'fr';
        $this->view->render('not-found', array_merge($this->commonPublicData($pdo, $settings, $lang), array(
            'title'         => 'Page introuvable',
            'robots_global' => 'noindex,follow',
        )));
    }

    /** Texte du bandeau cookies : l'ancien texte par défaut (trop vague) est remplacé par le texte conforme. */
    private static function cookieBannerText(array $settings): string
    {
        $t = trim((string) ($settings['cookie_banner_text'] ?? ''));
        $legacy = array('', 'Nous utilisons des cookies pour améliorer votre expérience.',
            'Nous utilisons des cookies pour améliorer votre expérience. Vous pouvez accepter ou refuser les cookies analytiques et publicitaires.');
        if (in_array($t, $legacy, true)) {
            return "Avec votre accord, Keepnew et ses partenaires (Google, Meta) utilisent des cookies pour mesurer l'audience, "
                . "suivre nos publicités et afficher les cartes. Vous pouvez changer d'avis à tout moment via « Gérer les cookies ».";
        }
        return $t;
    }
}
