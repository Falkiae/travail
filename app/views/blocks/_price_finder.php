<?php
/**
 * Données du bloc « Grille de tarifs » (price-finder), partagées par la vue
 * et les données structurées.
 *
 * Lignes de prix, une par ligne :
 *   Libellé | prix
 *   Libellé | précision | prix
 *   Libellé [BADGE] | précision | prix 1 | prix 2 | …   (tableau : un prix par colonne)
 * Un prix en chiffres seuls reçoit « € ». « dès », « /m² » et « HTVA » sont affichés en petit.
 */
require_once __DIR__ . '/_rug_config.php';

if (!function_exists('knPfData')) {
    function knPfData(array $block): array
    {
        $sections = !empty($block['sections']) && is_array($block['sections']) ? $block['sections'] : knPfDefaults();
        $out = array();
        foreach ($sections as $s) {
            if (!is_array($s)) continue;
            $title = trim((string) ($s['title'] ?? ''));
            if ($title === '') continue;
            $kind = in_array($s['kind'] ?? '', array('list', 'table', 'tapis'), true) ? $s['kind'] : 'list';
            $cols = $kind === 'table' ? knPfCells((string) ($s['columns'] ?? '')) : array();
            if ($kind === 'table' && !$cols) $kind = 'list';
            $n = $cols ? count($cols) : 1;
            $rows = knPfRows((string) ($s['rows'] ?? ''), $n);
            $alt = knPfRows((string) ($s['rows_2'] ?? ''), $n);
            if ($kind === 'tapis') $rows = array_merge(knPfRugRows(), $rows);
            foreach ($rows as $i => $r) $rows[$i]['alt'] = isset($alt[$i]) ? $alt[$i]['prices'] : array();
            if (!$rows) continue;
            $anchor = trim(preg_replace('/[^a-z0-9-]+/', '-', strtolower(knPfAscii((string) ($s['anchor'] ?? '') !== '' ? (string) $s['anchor'] : $title))), '-');
            $chip = trim((string) ($s['chip'] ?? ''));
            $out[] = array(
                'anchor'       => $anchor !== '' ? $anchor : 'tarif-' . (count($out) + 1),
                'icon'         => trim((string) ($s['icon'] ?? '')) !== '' ? trim((string) $s['icon']) : 'sparkles',
                'title'        => $title,
                'chip'         => $chip !== '' ? $chip : $title,
                'from'         => trim((string) ($s['from'] ?? '')),
                'tags'         => knPfCells((string) ($s['tags'] ?? ''), ','),
                'text'         => trim((string) ($s['text'] ?? '')),
                'cta_label'    => trim((string) ($s['cta_label'] ?? '')),
                'cta_url'      => trim((string) ($s['cta_url'] ?? '')),
                'more_label'   => trim((string) ($s['more_label'] ?? '')),
                'more_url'     => trim((string) ($s['more_url'] ?? '')),
                'keywords'     => trim((string) ($s['keywords'] ?? '')),
                'kind'         => $kind,
                'columns'      => $cols,
                'first_col'    => trim((string) ($s['first_col'] ?? '')) !== '' ? trim((string) $s['first_col']) : 'Formule',
                'switch'       => array(trim((string) ($s['switch_1'] ?? '')), trim((string) ($s['switch_2'] ?? ''))),
                'has_alt'      => (bool) $alt,
                'rows'         => $rows,
                'hint'         => trim((string) ($s['hint'] ?? '')),
                'note'         => trim((string) ($s['note'] ?? '')),
                'option_title' => trim((string) ($s['option_title'] ?? '')),
                'option_text'  => trim((string) ($s['option_text'] ?? '')),
                'option_price' => trim((string) ($s['option_price'] ?? '')),
            );
        }
        return array('sections' => $out);
    }

    function knPfAscii(string $s): string
    {
        return strtr($s, array('à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','œ'=>'oe','É'=>'e','È'=>'e','À'=>'a','Ç'=>'c'));
    }

    function knPfCells(string $s, string $sep = '|'): array
    {
        return array_values(array_filter(array_map('trim', explode($sep, $s)), function ($c) { return $c !== ''; }));
    }

    /** Lignes « Libellé [BADGE] | précision | prix… » → tableaux. */
    function knPfRows(string $text, int $nPrices): array
    {
        $rows = array();
        foreach (preg_split('/\r\n|\r|\n/', $text) as $ln) {
            $ln = trim($ln);
            if ($ln === '' || strpos($ln, '|') === false) continue;
            $c = array_map('trim', explode('|', $ln));
            $label = array_shift($c);
            if ($label === '') continue;
            $badge = '';
            if (preg_match('/^(.*?)\s*\[([^\]]+)\]\s*$/u', $label, $m)) { $label = $m[1]; $badge = $m[2]; }
            $prices = array_slice($c, -$nPrices);
            $rest = array_slice($c, 0, max(0, count($c) - $nPrices));
            $rows[] = array('label' => $label, 'badge' => $badge, 'detail' => implode(' · ', array_filter($rest)), 'prices' => array_pad($prices, $nPrices, ''));
        }
        return $rows;
    }

    /** Tailles de tapis et minimums repris du simulateur (et de la plateforme si elle est branchée). */
    function knPfRugRows(): array
    {
        $cfg = knRugLoad();
        $rows = array();
        foreach ($cfg['sizes'] as $sz) {
            $p = knRugPrice($cfg, $sz['l'], $sz['w']);
            if ($p <= 0) continue;
            $rows[] = array('label' => 'Tapis ' . $sz['w'] . ' × ' . $sz['l'] . ' cm', 'badge' => (string) ($sz['badge'] ?? ''), 'detail' => '', 'prices' => array(knPfNum($p)));
        }
        if (!empty($cfg['min_order'])) $rows[] = array('label' => 'Minimum par demande', 'badge' => '', 'detail' => 'enlèvement et retour à domicile compris', 'prices' => array(knPfNum((float) $cfg['min_order'])));
        if (!empty($cfg['dropoff_discount'])) $rows[] = array('label' => "Vous le déposez à l'atelier de Visé", 'badge' => '', 'detail' => '', 'prices' => array('− ' . knPfNum((float) $cfg['dropoff_discount'])));
        return $rows;
    }

    function knPfNum(float $n): string
    {
        $s = number_format($n, (floor($n) == $n) ? 0 : 2, ',', "\u{202F}");
        return $s . ' €';
    }

    /** Valeur numérique d'un prix (pour les données structurées), ou null. */
    function knPfValue(string $p): ?float
    {
        $p = str_replace(array("\u{202F}", "\u{00A0}", ' '), '', $p);
        if (!preg_match('/(\d+(?:[.,]\d+)?)/', $p, $m)) return null;
        return (float) str_replace(',', '.', $m[1]);
    }

    function knPfPriceText(string $p): string
    {
        $p = trim($p);
        if ($p !== '' && preg_match('/^\d+(?:[.,]\d+)?$/', str_replace(array(' ', "\u{202F}"), '', $p))) return knPfNum((float) str_replace(',', '.', str_replace(array(' ', "\u{202F}"), '', $p)));
        // « dès 800 », « à partir de 79 » : on ajoute le symbole €
        if (preg_match('/^(dès|à partir de)\s+([\d\s\x{202F}.,]+)$/iu', $p, $m)) return $m[1] . ' ' . knPfPriceText($m[2]);
        return $p;
    }

    function knPfPriceFmt(string $p): string
    {
        $h = htmlspecialchars(knPfPriceText($p), ENT_QUOTES, 'UTF-8');
        $h = preg_replace('/^(dès|à partir de)\s+/iu', '<small>$1</small> ', $h);
        $h = preg_replace('/\s*(\/\s*m²|\/\s*m2|HTVA|TVAC|par m²)$/u', ' <small>$1</small>', $h);
        return $h;
    }

    function knPfPriceHtml(string $p, ?string $alt): string
    {
        if ($alt === null) return knPfPriceFmt($p);
        return '<span data-kpf-v="0">' . knPfPriceFmt($p) . '</span><span data-kpf-v="1" hidden>' . knPfPriceFmt($alt !== '' ? $alt : $p) . '</span>';
    }

    /** Texte échappé, **gras** autorisé. */
    function knPfBold(string $s): string
    {
        return preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', htmlspecialchars($s, ENT_QUOTES, 'UTF-8'));
    }

    /** Contenu de départ : les tarifs du site au 22/12/2026. */
    function knPfDefaults(): array
    {
        return array(
            array('anchor' => 'canape', 'icon' => 'canape', 'title' => 'Canapé', 'from' => 'dès 90 €', 'tags' => 'À domicile, ≈ 1 h 30',
                'text' => "Tous les tissus : microfibre, velours, cuir, Alcantara, canapés d'angle et convertibles.",
                'cta_label' => 'Réserver mon canapé', 'cta_url' => '', 'more_label' => 'Tout savoir sur le nettoyage de canapé', 'more_url' => '/nettoyage-canape-domicile',
                'keywords' => 'canapé sofa divan fauteuil places', 'kind' => 'list',
                'rows' => "Fauteuil 1 place | 90\nCanapé 2 à 3 places | 110\nCanapé 4 à 5 places | 150\nCanapé 6 à 8 places | 180\nCanapé 8 places et + | 220"),
            array('anchor' => 'matelas', 'icon' => 'matelas', 'title' => 'Matelas', 'from' => 'dès 90 €', 'tags' => 'À domicile, ≈ 45 min',
                'text' => 'Nettoyage en profondeur, détachage et assainissement, recto et verso.',
                'cta_label' => 'Réserver mon matelas', 'cta_url' => '', 'more_label' => 'Tout savoir sur le nettoyage de matelas', 'more_url' => '/nettoyage-matelas-domicile',
                'keywords' => 'matelas lit', 'kind' => 'list',
                'rows' => "Matelas 1 personne | 90\nMatelas 2 personnes | 110"),
            array('anchor' => 'voiture', 'icon' => 'voiture', 'title' => 'Voiture', 'from' => 'dès 65 €', 'tags' => 'À domicile, ou atelier de Visé',
                'text' => "Le prix dépend de la formule et du véhicule. À l'atelier de Visé, c'est 15 à 25 € de moins.",
                'cta_label' => 'Réserver ma voiture', 'cta_url' => '', 'more_label' => 'Comparer le contenu des formules', 'more_url' => '/nettoyage-voiture-interieur-exterieur',
                'keywords' => 'voiture auto véhicule intérieur extérieur', 'kind' => 'table',
                'switch_1' => 'Chez vous', 'switch_2' => 'Atelier de Visé', 'hint' => 'Prix TVA comprise, par véhicule',
                'first_col' => 'Formule', 'columns' => 'Citadine | Berline / Break | SUV / 4x4 | Utilitaire',
                'rows' => "Shampoing des sièges | ≈ 1 h | 80 | 80 | 90 | 100\nIntérieur & Extérieur [LE PLUS DEMANDÉ] | ≈ 1 h 30 | 95 | 105 | 110 | 120\nRemise à neuf intérieur | selon l'état | 180 | 190 | 195 | 205\nRemise à neuf complète [FIN DE LEASING] | selon l'état | 240 | 250 | 255 | 280",
                'rows_2' => "Shampoing des sièges | ≈ 1 h | 65 | 65 | 75 | 85\nIntérieur & Extérieur | ≈ 1 h 30 | 80 | 90 | 95 | 105\nRemise à neuf intérieur | selon l'état | 155 | 165 | 170 | 180\nRemise à neuf complète | selon l'état | 215 | 225 | 230 | 255",
                'option_title' => 'Option ozone', 'option_text' => 'supprime les odeurs tenaces (tabac, animaux, humidité)', 'option_price' => '+ 60 €'),
            array('anchor' => 'tapis', 'icon' => 'tapis', 'title' => 'Tapis', 'from' => 'dès 69 €', 'tags' => 'Enlèvement et retour inclus, Province de Liège',
                'text' => "Prix au m², moins cher par m² pour les grands tapis. Le prix exact s'affiche en 10 secondes dans le simulateur.",
                'cta_label' => 'Calculer mon prix', 'cta_url' => '/nettoyage-tapis#simulateur', 'more_label' => 'Comment ça se passe', 'more_url' => '/nettoyage-tapis',
                'keywords' => 'tapis carpette', 'kind' => 'tapis', 'rows' => '',
                'note' => "Le technicien mesure vos tapis à l'enlèvement : le prix ne change que si un tapis est plus grand qu'annoncé."),
            array('anchor' => 'polissage', 'icon' => 'polissage', 'title' => 'Polissage & céramique', 'chip' => 'Polissage', 'from' => 'dès 550 €', 'tags' => 'Atelier de Visé, Prix à partir de',
                'text' => "Prix confirmé après une courte analyse de la carrosserie à l'atelier.",
                'cta_label' => 'Demander un devis', 'cta_url' => '/polissage-voiture-liege', 'more_label' => 'Voir la page polissage', 'more_url' => '/polissage-voiture-liege',
                'keywords' => 'polissage céramique cire carrosserie lustrage', 'kind' => 'list',
                'switch_1' => '+ cire', 'switch_2' => '+ céramique', 'hint' => 'Polissage 1 step, prix à partir de',
                'rows' => "Citadine | Peugeot 208, Renault Clio, Toyota Yaris | dès 550\nBerline | BMW Série 3, Tesla Model 3 | dès 650\nBreak / SUV | Peugeot 3008, VW Tiguan, BMW X1 | dès 720\nPickup / Utilitaire L1 | Ford Ranger, Renault Kangoo, VW Caddy | dès 790\nUtilitaire L2 / L3 | Renault Master, Mercedes Sprinter | dès 890",
                'rows_2' => "Citadine | | dès 800\nBerline | | dès 900\nBreak / SUV | | dès 950\nPickup / Utilitaire L1 | | dès 1050\nUtilitaire L2 / L3 | | dès 1150"),
            array('anchor' => 'terrasse', 'icon' => 'terrasse', 'title' => 'Terrasse', 'from' => 'dès 6 €/m²', 'tags' => 'À domicile, Prix au m²',
                'text' => 'Nettoyage haute pression selon le revêtement.',
                'cta_label' => 'Calculer mon prix', 'cta_url' => '/nettoyage-terrasse#calculateur', 'more_label' => '', 'more_url' => '',
                'keywords' => 'terrasse allée pavés béton bois dalle carrelage', 'kind' => 'list',
                'rows' => "Carrelage / grès cérame | 6 €/m²\nBéton brut & dalle | 7 €/m²\nPavés & autobloquants | joints inclus | 7 €/m²\nBois / résine | 9 €/m²\nOption anti-mousse | protection 12 à 18 mois | + 1 €/m²",
                'note' => 'Minimum 95 € pour les surfaces de moins de 15 m².'),
            array('anchor' => 'camping-car', 'icon' => 'caravan', 'title' => 'Camping-car & caravane', 'chip' => 'Camping-car', 'from' => 'sur devis', 'tags' => 'Sur devis gratuit',
                'text' => 'Chaque véhicule est différent : longueur, aménagement, état.',
                'cta_label' => 'Demander un devis', 'cta_url' => '/nettoyage-camping-car-et-caravane', 'more_label' => '', 'more_url' => '',
                'keywords' => 'camping-car caravane mobilhome van motorhome', 'kind' => 'list',
                'rows' => "Extérieur complet | sur devis\nIntérieur | banquettes, couchages, cuisine, salle d'eau | sur devis\nIntérieur + extérieur | sur devis"),
            array('anchor' => 'entreprises', 'icon' => 'truck', 'title' => 'Entreprises & flottes', 'chip' => 'Entreprises', 'from' => 'dès 79 € HTVA', 'tags' => 'Prix HTVA, Sur votre lieu de travail',
                'text' => 'Intérieur & extérieur, par véhicule et par passage.',
                'cta_label' => 'Estimer mon abonnement', 'cta_url' => '/offre-professionnelle-de-nettoyage-voiture-entreprises-independants#calculateur', 'more_label' => '', 'more_url' => '',
                'keywords' => 'entreprise flotte société pro professionnel indépendant leasing abonnement', 'kind' => 'list',
                'rows' => "Citadine | Polo, Clio, 208… | 79 € HTVA\nBerline | Golf, Passat, 308… | 87 € HTVA\nSUV / Break | Tiguan, Outlander… | 91 € HTVA\nUtilitaire / camionnette | 100 € HTVA",
                'note' => 'Abonnement : −10 % (6 mois), −12 % (12 mois), −15 % (2 ans). −5 % dès 5 véhicules.'),
        );
    }
}
