<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Données structurées schema.org (JSON-LD) générées dynamiquement.
 *
 * Un seul graphe par page : entreprise, site, page, fil d'Ariane, puis les
 * nœuds déduits des blocs réellement présents (FAQ, tarifs, zone, contact,
 * avis). Un nœud vide n'est jamais émis ; un prix non numérique (« Sur
 * devis ») est ignoré.
 *
 * Note sur les étoiles : Google n'affiche pas d'étoiles dans ses résultats
 * pour les avis qu'une entreprise publie sur son propre site à propos
 * d'elle-même (LocalBusiness / Organization). La note reste utile (Knowledge
 * Panel, moteurs génératifs) mais n'est volontairement pas rattachée à un
 * Product / Service pour forcer un affichage, ce qui enfreindrait les
 * consignes Google.
 */
class StructuredData
{
    public const BUSINESS_TYPES = array('LocalBusiness', 'ProfessionalService', 'HomeAndConstructionBusiness', 'AutoWash');

    private $base;
    private $settings;
    private $reviews;
    private $blocks;
    private $url;

    /**
     * @param array $o base, settings, reviews, blocks, url, title, description,
     *                 image, breadcrumb [[name, url], …], published, modified,
     *                 lang, is_home, extra (nœuds supplémentaires)
     */
    public static function build(array $o): array
    {
        $sd = new self();
        return $sd->graph($o);
    }

    private function graph(array $o): array
    {
        $this->base     = rtrim((string) $o['base'], '/');
        $this->settings = isset($o['settings']) && is_array($o['settings']) ? $o['settings'] : array();
        $this->reviews  = isset($o['reviews']) && is_array($o['reviews']) ? $o['reviews'] : array();
        $this->blocks   = array_values(array_filter(isset($o['blocks']) && is_array($o['blocks']) ? $o['blocks'] : array(), array($this, 'isShown')));
        $this->url      = (string) $o['url'];
        $lang           = isset($o['lang']) && $o['lang'] === 'nl' ? 'nl-BE' : 'fr-BE';

        $nodes = array();
        $nodes[] = $this->business();
        $nodes[] = $this->clean(array(
            '@type'      => 'WebSite',
            '@id'        => $this->base . '/#website',
            'url'        => $this->base . '/',
            'name'       => $this->siteName(),
            'inLanguage' => $lang,
            'publisher'  => array('@id' => $this->base . '/#business'),
        ));

        $crumbs = isset($o['breadcrumb']) && is_array($o['breadcrumb']) ? $o['breadcrumb'] : array();
        $crumbId = count($crumbs) >= 2 ? $this->url . '#breadcrumb' : null;
        $image = !empty($o['image']) ? $this->abs((string) $o['image']) : '';
        $nodes[] = $this->clean(array(
            '@type'              => 'WebPage',
            '@id'                => $this->url . '#webpage',
            'url'                => $this->url,
            'name'               => $this->text(isset($o['title']) ? $o['title'] : ''),
            'description'        => $this->text(isset($o['description']) ? $o['description'] : ''),
            'inLanguage'         => $lang,
            'isPartOf'           => array('@id' => $this->base . '/#website'),
            'about'              => !empty($o['is_home']) ? array('@id' => $this->base . '/#business') : null,
            'primaryImageOfPage' => $image !== '' ? array('@type' => 'ImageObject', 'url' => $image) : null,
            'datePublished'      => isset($o['published']) ? $o['published'] : null,
            'dateModified'       => isset($o['modified']) ? $o['modified'] : null,
            'breadcrumb'         => $crumbId ? array('@id' => $crumbId) : null,
        ));
        if ($crumbId) {
            $items = array(); $pos = 1;
            foreach ($crumbs as $c) {
                $items[] = $this->clean(array('@type' => 'ListItem', 'position' => $pos++, 'name' => $this->text($c[0]), 'item' => isset($c[1]) && $c[1] !== '' ? $c[1] : null));
            }
            $nodes[] = array('@type' => 'BreadcrumbList', '@id' => $crumbId, 'itemListElement' => $items);
        }

        if ($faq = $this->faq()) $nodes[] = $faq;
        if ($how = $this->howTo()) $nodes[] = $how;
        foreach ($this->services() as $s) $nodes[] = $s;
        if (!empty($o['extra']) && is_array($o['extra'])) foreach ($o['extra'] as $n) if ($n) $nodes[] = $n;

        return array('@context' => 'https://schema.org', '@graph' => array_values(array_filter($nodes)));
    }

    // ── Entreprise ─────────────────────────────────────────────
    private function business(): array
    {
        $s = $this->settings;
        $type = isset($s['business_type']) && in_array($s['business_type'], self::BUSINESS_TYPES, true) ? $s['business_type'] : 'LocalBusiness';
        $logo = !empty($s['logo_url']) ? $this->abs($s['logo_url']) : '';
        $phone = $this->get('footer_phone') ?: $this->get('sticky_cta_phone_number');

        $address = null;
        if ($this->get('business_street') !== '' || $this->get('business_city') !== '') {
            $address = $this->clean(array(
                '@type'           => 'PostalAddress',
                'streetAddress'   => $this->get('business_street'),
                'postalCode'      => $this->get('business_postal_code'),
                'addressLocality' => $this->get('business_city'),
                'addressRegion'   => $this->get('business_region'),
                'addressCountry'  => $this->get('business_country') ?: 'BE',
            ));
        }
        $geo = null;
        $lat = str_replace(',', '.', $this->get('business_lat'));
        $lng = str_replace(',', '.', $this->get('business_lng'));
        if (is_numeric($lat) && is_numeric($lng)) {
            $geo = array('@type' => 'GeoCoordinates', 'latitude' => (float) $lat, 'longitude' => (float) $lng);
        }
        $sameAs = array();
        foreach (array('social_facebook', 'social_instagram', 'social_linkedin', 'social_twitter') as $k) {
            $v = $this->get($k);
            if ($v !== '' && preg_match('#^https?://#i', $v)) $sameAs[] = $v;
        }

        $node = array(
            '@type'        => $type,
            '@id'          => $this->base . '/#business',
            'name'         => $this->siteName(),
            'description'  => $this->get('site_baseline'),
            'url'          => $this->base . '/',
            'logo'         => $logo !== '' ? $logo : null,
            'image'        => $logo !== '' ? $logo : null,
            'telephone'    => $phone,
            'email'        => $this->get('business_email'),
            'address'      => $address,
            'geo'          => $geo,
            'openingHours' => $this->list($this->get('business_opening_hours')),
            'areaServed'   => $this->list($this->get('business_area_served')),
            'priceRange'   => $this->get('business_price_range'),
            'sameAs'       => $sameAs,
        );

        // Atelier (bloc « Domicile ou atelier ») : adresse, plan et établissement rattaché
        if ($w = $this->workshop()) {
            if (empty($node['address'])) $node['address'] = $w['address'];
            if (empty($node['geo']) && !empty($w['geo'])) $node['geo'] = $w['geo'];
            $node['hasMap'] = $w['map'];
            $node['department'] = $this->clean(array(
                '@type'     => 'LocalBusiness',
                '@id'       => $this->base . '/#atelier',
                'name'      => $w['name'],
                'address'   => $w['address'],
                'geo'       => $w['geo'],
                'hasMap'    => $w['map'],
                'telephone' => $phone,
                'url'       => $this->base . '/',
                'description' => $w['description'],
            ));
        }

        // Note Google (cache 24 h) : sur toutes les pages dès qu'elle est connue
        $rating = isset($this->reviews['rating']) ? $this->reviews['rating'] : null;
        $total  = isset($this->reviews['total']) ? $this->reviews['total'] : null;
        if (is_numeric($rating) && is_numeric($total) && (int) $total > 0) {
            $node['aggregateRating'] = array('@type' => 'AggregateRating', 'ratingValue' => (float) $rating, 'reviewCount' => (int) $total, 'bestRating' => 5, 'worstRating' => 1);
        }
        // Textes des avis : seulement si la page affiche un bloc d'avis
        if ($this->has('reviews') && !empty($this->reviews['items']) && is_array($this->reviews['items'])) {
            $list = array();
            $shown = $this->reviews['items'];
            $helpers = APP_PATH . '/views/blocks/_block_helpers.php';
            if (is_file($helpers)) {
                require_once $helpers;
                foreach ($this->blocks as $bl) {
                    if (($bl['type'] ?? '') === 'reviews') { $shown = knReviewsFilter($shown, $bl, 3, 10); break; }
                }
            }
            foreach ($shown as $r) {
                if (!is_array($r) || empty($r['author_name']) || !isset($r['rating'])) continue;
                $list[] = $this->clean(array(
                    '@type'         => 'Review',
                    'author'        => array('@type' => 'Person', 'name' => $this->text($r['author_name'])),
                    'datePublished' => isset($r['time']) && is_numeric($r['time']) ? date('Y-m-d', (int) $r['time']) : null,
                    'reviewBody'    => isset($r['text']) ? $this->text($r['text']) : null,
                    'reviewRating'  => array('@type' => 'Rating', 'ratingValue' => (int) $r['rating'], 'bestRating' => 5, 'worstRating' => 1),
                ));
            }
            if ($list) $node['review'] = $list;
        }
        // Point de contact : si la page propose un formulaire de contact
        if ($this->has('contact') && ($phone !== '' || $this->get('business_email') !== '' || $this->get('contact_notify_email') !== '')) {
            $node['contactPoint'] = $this->clean(array(
                '@type'             => 'ContactPoint',
                'contactType'       => 'customer service',
                'telephone'         => $phone,
                'email'             => $this->get('business_email') ?: $this->get('contact_notify_email'),
                'availableLanguage' => array('French'),
                'areaServed'        => $this->get('business_country') ?: 'BE',
            ));
        }
        return $this->clean($node);
    }

    // ── FAQ ────────────────────────────────────────────────────
    private function faq(): ?array
    {
        $seen = array(); $qs = array();
        foreach ($this->blocks as $b) {
            if (($b['type'] ?? '') !== 'accordion' || empty($b['items']) || !is_array($b['items'])) continue;
            foreach ($b['items'] as $it) {
                if (!is_array($it)) continue;
                $q = $this->text(isset($it['q']) ? $it['q'] : (isset($it['question']) ? $it['question'] : ''));
                $a = $this->text(isset($it['a']) ? $it['a'] : (isset($it['answer']) ? $it['answer'] : ''));
                if ($q === '' || $a === '') continue;
                $k = mb_strtolower($q);
                if (isset($seen[$k])) continue;
                $seen[$k] = true;
                $qs[] = array('@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $a));
            }
        }
        if (!$qs) return null;
        return array('@type' => 'FAQPage', '@id' => $this->url . '#faq', 'isPartOf' => array('@id' => $this->url . '#webpage'), 'mainEntity' => $qs);
    }

    // ── Atelier (bloc domicile-atelier) ─────────────────────────
    /**
     * Adresse de l'atelier tirée du premier bloc « Domicile ou atelier » visible.
     * Les coordonnées GPS ne sont données que pour l'adresse par défaut (Visé).
     */
    private function workshop(): ?array
    {
        foreach ($this->blocks as $b) {
            if (($b['type'] ?? '') !== 'domicile-atelier') continue;
            $v = function ($k, $def) use ($b) {
                $x = isset($b[$k]) ? trim((string) $b[$k]) : '';
                return $x !== '' && $x !== '-' ? $x : $def;
            };
            $street = $v('ws_street', 'Rue des Cyclistes Frontières 24');
            $city   = $v('ws_city', '4600 Visé');
            $postal = ''; $locality = $city;
            if (preg_match('/^(\d{4})\s+(.+)$/u', $city, $m)) { $postal = $m[1]; $locality = $m[2]; }
            $isDefault = $street === 'Rue des Cyclistes Frontières 24' && $postal === '4600';
            $title = $v('ws_title', 'Atelier de Visé');
            return array(
                'name'    => $this->siteName() . ' – ' . $this->text($title),
                'address' => $this->clean(array(
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => $street,
                    'postalCode'      => $postal,
                    'addressLocality' => $locality,
                    'addressRegion'   => $v('ws_region', 'Province de Liège'),
                    'addressCountry'  => 'BE',
                )),
                'geo'     => $isDefault ? array('@type' => 'GeoCoordinates', 'latitude' => 50.7375, 'longitude' => 5.699) : null,
                'map'     => $v('ws_maps_url', 'https://maps.app.goo.gl/cbx4Z6Kn8rx6vNkr7'),
                'description' => rtrim($this->text($v('ws_sub', 'Pour les traitements qui demandent notre équipement')), '. ') . '. ' . rtrim($this->text($v('ws_flag1', 'Uniquement sur rendez-vous')), '. ') . '.',
            );
        }
        return null;
    }

    // ── Étapes de réservation (bloc booking-steps) ─────────────
    /**
     * HowTo « Comment réserver » déduit du premier bloc booking-steps visible.
     * Google n'affiche plus de résultat enrichi HowTo, mais le balisage reste
     * valide et aide les moteurs (et les IA) à comprendre le parcours.
     */
    private function howTo(): ?array
    {
        foreach ($this->blocks as $b) {
            if (($b['type'] ?? '') !== 'booking-steps') continue;
            if (isset($b['seo_howto']) && ($b['seo_howto'] === false || $b['seo_howto'] === '0')) return null;
            $steps = array();
            $src = isset($b['steps']) && is_array($b['steps']) ? array_values(array_filter($b['steps'], function ($s) { return is_array($s) && trim((string) ($s['title'] ?? '')) !== ''; })) : array();
            if (!$src) {
                $src = array(
                    array('title' => 'Où ?', 'desc' => "Chez vous ou à l'atelier de Visé : indiquez simplement votre code postal.", 'tag' => 'Déplacement offert', 'image_url' => '/public/assets/img/reservation/lieu.webp'),
                    array('title' => 'Quoi ?', 'desc' => "Choisissez votre canapé, matelas, véhicule ou tapis. Le prix s'affiche aussitôt.", 'tag' => 'Prix ferme, sans surprise', 'image_url' => '/public/assets/img/reservation/prestation.webp'),
                    array('title' => 'Quand ?', 'desc' => "Les créneaux libres s'affichent en direct. Vous choisissez le jour et l'heure.", 'tag' => 'SMS quand le technicien part', 'image_url' => '/public/assets/img/reservation/creneau.webp'),
                );
            }
            $anchor = !empty($b['anchor']) ? trim(preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim((string) $b['anchor']))), '-') : 'reservation-en-ligne';
            $pos = 1;
            foreach ($src as $s) {
                $name = $this->text($s['title']);
                $text = $this->text($s['desc'] ?? '');
                if (!empty($s['tag'])) $text = trim($text . ' ' . $this->text($s['tag']) . '.');
                $steps[] = $this->clean(array(
                    '@type' => 'HowToStep', 'position' => $pos, 'name' => $name, 'text' => $text !== '' ? $text : $name,
                    'url'   => $this->url . '#' . $anchor . '-etape-' . $pos,
                    'image' => !empty($s['image_url']) ? $this->abs((string) $s['image_url']) : null,
                ));
                $pos++;
            }
            $spaceTitle = trim((string) ($b['space_title'] ?? ''));
            if ($spaceTitle !== '-') {
                $steps[] = $this->clean(array(
                    '@type' => 'HowToStep', 'position' => $pos,
                    'name'  => $this->text($spaceTitle !== '' ? $spaceTitle : 'Ensuite, tout se passe dans votre espace rendez-vous'),
                    'text'  => $this->text(!empty($b['space_body']) ? $b['space_body'] : "Dès la confirmation, vous recevez par e-mail et par SMS un lien personnel vers votre rendez-vous. Il reste valable jusqu'au jour de la prestation."),
                    'url'   => $this->url . '#' . $anchor . '-espace',
                ));
            }
            $min = (int) ($b['seo_minutes'] ?? 0);
            return $this->clean(array(
                '@type'       => 'HowTo',
                '@id'         => $this->url . '#reservation',
                'name'        => $this->text(!empty($b['h2']) ? $b['h2'] : 'Réservez votre nettoyage en 2 minutes'),
                'description' => $this->text(!empty($b['intro']) ? $b['intro'] : 'Vous voyez le prix avant de réserver, vous choisissez votre créneau en direct, et vous suivez tout depuis votre espace rendez-vous.'),
                'totalTime'   => 'PT' . ($min > 0 ? $min : 2) . 'M',
                'inLanguage'  => 'fr-BE',
                'isPartOf'    => array('@id' => $this->url . '#webpage'),
                'provider'    => array('@id' => $this->base . '/#business'),
                'step'        => $steps,
            ));
        }
        return null;
    }

    // ── Services et tarifs ─────────────────────────────────────
    private function services(): array
    {
        $area = $this->pageArea();
        $out = array(); $n = 0;
        foreach ($this->blocks as $b) {
            $type = $b['type'] ?? '';
            if ($type === 'price-finder') {
                // Une fiche = un service, chaque ligne de prix = une offre (2e choix compris : atelier, céramique…)
                require_once APP_PATH . '/views/blocks/_price_finder.php';
                foreach (knPfData($b)['sections'] as $sec) {
                    $offers = array();
                    $ht = (bool) preg_match('/\bHT(VA)?\b/u', implode(' ', $sec['tags']));
                    foreach ($sec['rows'] as $r) {
                        $variants = array(array('', $r['prices']));
                        if ($sec['has_alt'] && $sec['switch'][1] !== '' && $r['alt']) $variants[] = array($sec['switch'][1], $r['alt']);
                        foreach ($variants as $vi => $v) {
                            foreach ($v[1] as $ci => $p) {
                                $pt = knPfPriceText((string) $p);
                                if (strpos($pt, '−') === 0 || strpos($pt, '+') === 0 || strpos($pt, '-') === 0) continue;
                                $label = $r['label'] . ($sec['columns'] ? ' — ' . ($sec['columns'][$ci] ?? '') : '') . ($r['detail'] !== '' && !$sec['columns'] && $sec['kind'] !== 'list' ? ' (' . $r['detail'] . ')' : '') . ($vi > 0 ? ' — ' . $v[0] : ($sec['has_alt'] && $sec['switch'][0] !== '' ? ' — ' . $sec['switch'][0] : ''));
                                $of = $this->offer($label, knPfValue($pt), (bool) preg_match('/\b(dès|à partir)\b/iu', $pt));
                                if ($of && preg_match('~/\s*m(²|2)~u', $pt)) $of['priceSpecification']['unitText'] = 'm²';
                                if ($of) { $of['priceSpecification']['valueAddedTaxIncluded'] = !$ht; $of['url'] = $this->url . '#' . $sec['anchor']; $offers[] = $of; }
                            }
                        }
                    }
                    if (!$offers) continue;
                    $n++;
                    $out[] = $this->clean(array(
                        '@type'           => 'Service',
                        '@id'             => $this->url . '#service-' . $n,
                        'name'            => $sec['title'],
                        'serviceType'     => $sec['title'],
                        'description'     => $this->text($sec['text']),
                        'provider'        => array('@id' => $this->base . '/#business'),
                        'areaServed'      => $area ?: $this->list($this->get('business_area_served')),
                        'url'             => $this->url . '#' . $sec['anchor'],
                        'hasOfferCatalog' => array('@type' => 'OfferCatalog', 'name' => $sec['title'], 'itemListElement' => $offers),
                    ));
                }
                continue;
            }
            if ($type === 'price-range') {
                // Fourchette indicative (sur devis) : une seule offre, prix minimum et maximum annoncés
                $min = $this->price($b['price_min'] ?? ''); $max = $this->price($b['price_max'] ?? '');
                if ($min === null && $max === null) continue;
                $n++;
                $svc = $this->text($b['service_name'] ?? '') ?: $this->text($b['h2'] ?? '') ?: $this->pageTitleFallback();
                $served = !empty($b['area_served']) ? $this->list((string) $b['area_served']) : ($area ?: $this->list($this->get('business_area_served')));
                $out[] = $this->clean(array(
                    '@type'       => 'Service',
                    '@id'         => $this->url . '#service-' . $n,
                    'name'        => $svc,
                    'serviceType' => $svc,
                    'description' => $this->text($b['service_description'] ?? ''),
                    'provider'    => array('@id' => $this->base . '/#business'),
                    'areaServed'  => $served,
                    'url'         => $this->url,
                    'offers'      => $this->clean(array(
                        '@type'              => 'Offer',
                        'priceCurrency'      => 'EUR',
                        'description'        => $this->text($b['note'] ?? ''),
                        'priceSpecification' => $this->clean(array('@type' => 'PriceSpecification', 'priceCurrency' => 'EUR', 'minPrice' => $min, 'maxPrice' => $max)),
                        'availability'       => 'https://schema.org/InStock',
                        'url'                => $this->url,
                    )),
                ));
                continue;
            }
            $offers = array(); $name = ''; $desc = ''; $unit = null; $vat = null;
            switch ($type) {
                case 'pricing':
                    $name = $this->text($b['h2'] ?? '');
                    foreach ((array) ($b['items'] ?? array()) as $it) {
                        if (is_array($it)) $offers[] = $this->offer($it['label'] ?? '', $it['price'] ?? '');
                    }
                    break;
                case 'price-table':
                    $name = $this->text($b['h2'] ?? '');
                    foreach ((array) ($b['cards'] ?? array()) as $c) {
                        if (!is_array($c)) continue;
                        foreach (preg_split('/\r\n|\r|\n|;/', (string) ($c['rows'] ?? '')) as $ln) {
                            $p = array_map('trim', explode('|', trim($ln)));
                            if (count($p) < 2 || $p[0] === '') continue;
                            $offers[] = $this->offer(trim(($c['title'] ?? '') . ' — ' . $p[0], ' —'), end($p));
                        }
                    }
                    break;
                case 'vehicle-pricing':
                    $name = $this->text($b['h2'] ?? '');
                    foreach ((array) ($b['items'] ?? array()) as $it) {
                        if (!is_array($it)) continue;
                        $min = null;
                        foreach ($it as $k => $v) {
                            if (strpos((string) $k, 'price_') !== 0) continue;
                            $pv = $this->price($v);
                            if ($pv !== null && ($min === null || $pv < $min)) $min = $pv;
                        }
                        $offers[] = $this->offer($it['title'] ?? '', $min, true, $it['desc'] ?? '');
                    }
                    break;
                case 'car-advisor':
                    $name = $this->text($b['h2'] ?? '') ?: 'Nettoyage de voiture à domicile';
                    $cfg = $this->carAdvisorConfig($b);
                    foreach ($cfg['formulas'] ?? array() as $f) {
                        $min = null;
                        foreach ((array) ($f['prices'] ?? array()) as $pv) if (is_numeric($pv) && ($min === null || $pv < $min)) $min = (float) $pv;
                        $offers[] = $this->offer($f['name'] ?? '', $min, true, $f['tagline'] ?? '');
                    }
                    break;
                case 'fleet-calculator':
                    $name = $this->text($b['h2'] ?? '') ?: 'Abonnement de nettoyage de flotte';
                    $vat = false;
                    $cats = isset($b['cats']) && is_array($b['cats']) ? $b['cats'] : array(
                        array('label' => 'Citadine', 'price' => 79), array('label' => 'Berline', 'price' => 87),
                        array('label' => 'SUV / Break', 'price' => 91), array('label' => 'Utilitaire / Camionnette', 'price' => 100));
                    foreach ($cats as $c) if (is_array($c)) $offers[] = $this->offer(($c['label'] ?? '') . ' (par passage)', $c['price'] ?? '', true);
                    break;
                case 'terrace-calculator':
                    if (isset($b['schema_enabled']) && empty($b['schema_enabled'])) break;
                    $name = $this->text($b['service_name'] ?? '') ?: 'Nettoyage de terrasse haute pression';
                    $unit = 'm²';
                    $surf = isset($b['surfaces']) && is_array($b['surfaces']) ? $b['surfaces'] : array(
                        array('label' => 'Carrelage / Grès cérame', 'rate' => 6), array('label' => 'Béton brut & Dalle', 'rate' => 7),
                        array('label' => 'Pavés & Autobloquants', 'rate' => 7), array('label' => 'Bois / Résine', 'rate' => 9));
                    foreach ($surf as $sf) if (is_array($sf)) $offers[] = $this->offer($sf['label'] ?? '', $sf['rate'] ?? '', true);
                    $minPrice = $this->price($b['min_price'] ?? 95);
                    $desc = $this->text($b['service_description'] ?? '') ?: ('Nettoyage haute pression de terrasses' . ($minPrice !== null ? ', tarif minimum ' . $this->fmt($minPrice) . ' €' : '') . '. Devis gratuit en ligne.');
                    if (!empty($b['area_served'])) $area = array_values(array_unique(array_merge($this->list((string) $b['area_served']), $area)));
                    break;
                case 'sofa-simulator':
                    $name = $this->text($b['h2'] ?? '') ?: 'Nettoyage de canapé à domicile';
                    foreach ($this->sofaShapes() as $sh) $offers[] = $this->offer($sh['label'] ?? '', $sh['base_price'] ?? '', true);
                    break;
                case 'rug-simulator':
                    require_once APP_PATH . '/views/blocks/_rug_config.php';
                    $rc = knRugLoad();
                    $name = 'Nettoyage de tapis avec enlèvement et retour à domicile';
                    $desc = 'Traitement complet du tapis, enlèvement et retour à domicile inclus, dès ' . $this->fmt((float) $rc['min_order']) . ' € TVAC.';
                    $vat = true;
                    foreach ($rc['sizes'] as $sz) $offers[] = $this->offer('Tapis ' . $sz['w'] . ' × ' . $sz['l'] . ' cm', knRugPrice($rc, $sz['l'], $sz['w']), false);
                    break;
                default:
                    continue 2;
            }
            $offers = array_values(array_filter($offers));
            if ($unit) foreach ($offers as $i => $of) $offers[$i]['priceSpecification']['unitText'] = $unit;
            if ($vat !== null) foreach ($offers as $i => $of) $offers[$i]['priceSpecification']['valueAddedTaxIncluded'] = $vat;
            if (!$offers) continue;
            $n++;
            $svcName = $name !== '' ? $name : $this->pageTitleFallback();
            $out[] = $this->clean(array(
                '@type'           => 'Service',
                '@id'             => $this->url . '#service-' . $n,
                'name'            => $svcName,
                'serviceType'     => $svcName,
                'description'     => $desc !== '' ? $desc : $this->text($b['intro'] ?? ''),
                'provider'        => array('@id' => $this->base . '/#business'),
                'areaServed'      => $area ?: $this->list($this->get('business_area_served')),
                'url'             => $this->url,
                'hasOfferCatalog' => array('@type' => 'OfferCatalog', 'name' => $svcName, 'itemListElement' => $offers),
            ));
        }
        return $out;
    }

    private function offer($name, $price, bool $from = false, $desc = ''): ?array
    {
        $name = $this->text($name);
        $p = is_numeric($price) ? (float) $price : $this->price($price);
        if ($name === '' || $p === null || $p <= 0) return null;
        if (!$from && is_string($price) && preg_match('/\b(dès|des|à partir|a partir)\b/iu', $price)) $from = true;
        $spec = array('@type' => 'PriceSpecification', 'priceCurrency' => 'EUR');
        if ($from) $spec['minPrice'] = $p; else $spec['price'] = $p;
        return $this->clean(array(
            '@type'              => 'Offer',
            'name'               => $name,
            'description'        => $this->text($desc),
            'price'              => $p,
            'priceCurrency'      => 'EUR',
            'priceSpecification' => $spec,
            'availability'       => 'https://schema.org/InStock',
            'url'                => $this->url,
        ));
    }

    // ── Outils ─────────────────────────────────────────────────
    private function pageArea(): array
    {
        $cities = array();
        foreach ($this->blocks as $b) {
            if (($b['type'] ?? '') !== 'zone') continue;
            if (isset($b['zones']) && is_array($b['zones'])) foreach ($b['zones'] as $z) $cities[] = $this->text(is_array($z) ? ($z['label'] ?? '') : $z);
            if (isset($b['pills']) && is_array($b['pills'])) foreach ($b['pills'] as $z) $cities[] = $this->text(is_array($z) ? ($z['label'] ?? '') : $z);
        }
        $cities = array_filter($cities, function ($c) { return $c !== '' && !preg_match('/autres|etc\.?$|\!/iu', $c); });
        return array_values(array_unique($cities));
    }

    private function carAdvisorConfig(array $b): array
    {
        $f = APP_PATH . '/views/blocks/_car_advisor_config.php';
        if (!is_file($f)) return array();
        require_once $f;
        return function_exists('knCaLoad') ? knCaLoad($b) : array();
    }

    private function sofaShapes(): array
    {
        $raw = $this->get('sofa_config');
        $cfg = $raw !== '' ? json_decode($raw, true) : null;
        if (is_array($cfg) && !empty($cfg['shapes'])) return $cfg['shapes'];
        return array();
    }

    private function isShown($b): bool
    {
        if (!is_array($b) || empty($b['type'])) return false;
        return !(isset($b['visible']) && is_array($b['visible']) && count($b['visible']) === 0);
    }

    private function has(string $type): bool
    {
        foreach ($this->blocks as $b) if (($b['type'] ?? '') === $type) return true;
        return false;
    }

    private function siteName(): string { return $this->get('site_name') ?: 'Keepnew'; }
    private function pageTitleFallback(): string { return $this->siteName(); }

    private function get(string $k): string
    {
        return isset($this->settings[$k]) ? trim((string) $this->settings[$k]) : '';
    }

    private function list(string $v): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', $v))));
    }

    private function price($v): ?float
    {
        if ($v === null) return null;
        if (is_int($v) || is_float($v)) return (float) $v;
        $s = str_replace(array(' ', "\xc2\xa0", "\xe2\x80\xaf"), '', (string) $v);
        if (!preg_match('/(\d+(?:[.,]\d{1,2})?)/', $s, $m)) return null;
        return (float) str_replace(',', '.', $m[1]);
    }

    private function fmt(float $n): string { return rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ','); }

    private function text($v): string
    {
        $s = html_entity_decode(strip_tags((string) $v), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    private function abs(string $path): string
    {
        if ($path === '') return '';
        if (preg_match('#^https?://#i', $path)) return $path;
        return $this->base . '/' . ltrim($path, '/');
    }

    /** Retire récursivement les valeurs vides (null, '', tableaux vides). */
    private function clean(array $a): array
    {
        $isList = $a === array() || array_keys($a) === range(0, count($a) - 1);
        foreach ($a as $k => $v) {
            if (is_array($v)) { $v = $this->clean($v); $a[$k] = $v; }
            if ($v === null || $v === '' || (is_array($v) && !$v)) unset($a[$k]);
        }
        return $isList ? array_values($a) : $a;
    }
}
