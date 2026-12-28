<?php
/**
 * Configuration du simulateur auto (bloc car-advisor) : valeurs par défaut,
 * normalisation et chargement. Partagé entre la vue publique et l'admin
 * (CarAdvisorController). Stockée en JSON dans kn_settings (car_advisor_config).
 * Version 2 : deux questions, réponse immédiate, option ozone, rappel pour la réservation.
 */

if (!function_exists('knCaDefaultConfig')) {

function knCaSizes(): array  { return array('citadine' => 'Citadine', 'berline' => 'Berline / Break', 'suv' => 'SUV / 4x4', 'utilitaire' => 'Utilitaire'); }
function knCaPlaces(): array { return array('domicile' => 'Domicile', 'atelier' => 'Atelier'); }
function knCaInteriorKeys(): array { return array('propre', 'taches', 'sale', 'encrasse'); }
function knCaExteriorKeys(): array { return array('non', 'lavage', 'neuf'); }

function knCaDefaultConfig(): array
{
    $p = function (array $dom, array $at) {
        $out = array();
        foreach (array_keys(knCaSizes()) as $i => $s) { $out[$s . '_domicile'] = $dom[$i]; $out[$s . '_atelier'] = $at[$i]; }
        return $out;
    };
    // Une case du tableau : formule conseillée, pourquoi, autre possibilité et son intitulé
    $g = function ($rec, $why, $alt = '', $altLabel = '', $recAddon = '', $duration = '') {
        return array('rec' => $rec, 'rec_addon' => $recAddon, 'why' => $why, 'duration' => $duration, 'alt' => $alt, 'alt_addon' => '', 'alt_label' => $altLabel, 'url' => '');
    };
    $neuf = 'Sièges, habitacle et extérieur : tout est repris avant une revente ou une fin de leasing.';
    return array(
        'v' => 2,
        'formulas' => array(
            array('key' => 'shampoing', 'name' => 'Shampoing des sièges', 'duration' => '≈ 1 h', 'cta_url' => '',
                  'tagline' => "Aspiration et shampoing des sièges. L'habitacle et l'extérieur ne sont pas compris.",
                  'prices' => $p(array(80, 80, 90, 100), array(65, 65, 75, 85))),
            array('key' => 'ie', 'name' => 'Intérieur & Extérieur', 'duration' => '≈ 1 h 30', 'cta_url' => '',
                  'tagline' => "L'entretien complet, dedans comme dehors, sans shampoing des sièges.",
                  'prices' => $p(array(95, 105, 110, 120), array(80, 90, 95, 105))),
            array('key' => 'ran_int', 'name' => 'Remise à neuf intérieur', 'duration' => "selon l'état", 'cta_url' => '',
                  'tagline' => "Shampoing des sièges, cuirs, carpettes et habitacle complet. L'extérieur n'est pas compris.",
                  'prices' => $p(array(180, 190, 195, 205), array(155, 165, 170, 180))),
            array('key' => 'ran_full', 'name' => 'Remise à neuf complète', 'duration' => "jusqu'à ≈ 4 h", 'cta_url' => '',
                  'tagline' => "Toute la remise à neuf intérieure, et l'extérieur complet.",
                  'prices' => $p(array(240, 250, 255, 280), array(215, 225, 230, 255))),
        ),
        // « booking » : intitulé de la taille dans le formulaire de réservation
        'vehicles' => array(
            array('key' => 'citadine',   'label' => 'Citadine',        'sub' => 'Polo, Clio, 208…',       'booking' => 'Citadine'),
            array('key' => 'berline',    'label' => 'Berline / Break', 'sub' => 'Golf, Série 3, Passat…', 'booking' => 'Berline / Break'),
            array('key' => 'suv',        'label' => 'SUV / 4x4',       'sub' => '3008, Tiguan, X1…',      'booking' => 'SUV / 4x4'),
            array('key' => 'utilitaire', 'label' => 'Utilitaire',      'sub' => 'Kangoo, Transit…',       'booking' => 'Camionnette / Utilitaire'),
        ),
        'interior' => array(
            array('key' => 'propre',   'label' => 'Propre, un coup de frais suffit', 'sub' => 'Pas de taches sur les sièges'),
            array('key' => 'taches',   'label' => 'Sièges tachés',                   'sub' => 'Le reste est propre'),
            array('key' => 'sale',     'label' => 'Sièges tachés, habitacle sale',   'sub' => 'Poussière, plastiques, tapis'),
            array('key' => 'encrasse', 'label' => 'Très encrassé',                   'sub' => 'Longtemps sans nettoyage, enfants, animaux'),
        ),
        'exterior' => array(
            array('key' => 'non',    'label' => 'Pas besoin',     'sub' => "Seulement l'intérieur"),
            array('key' => 'lavage', 'label' => 'Lavage complet', 'sub' => 'Carrosserie, jantes, vitres'),
            array('key' => 'neuf',   'label' => 'Comme neuve',    'sub' => 'Revente ou fin de leasing'),
        ),
        'grid' => array(
            'propre' => array(
                'non'    => $g('ie', "Vos sièges ne sont pas tachés : un entretien suffit. Le lavage extérieur est compris dans le prix : nous n'avons pas d'entretien intérieur seul."),
                'lavage' => $g('ie', 'Vos sièges ne sont pas tachés : un entretien suffit, dedans comme dehors.', 'ran_full', 'Plus complet'),
                'neuf'   => $g('ran_full', 'Avant une revente ou une fin de leasing, tout est repris, dedans comme dehors.', 'ie', 'Un simple entretien')),
            'taches' => array(
                'non'    => $g('shampoing', 'Vos sièges sont tachés et le reste est propre : le shampoing suffit, sans payer un nettoyage complet.', 'ran_int', "Pour tout l'intérieur"),
                'lavage' => $g('ie', "L'entretien complet, dedans comme dehors, et un shampoing en plus pour vos sièges tachés.", 'ran_full', 'Plus complet', 'shampoing', '≈ 2 h 30'),
                'neuf'   => $g('ran_full', $neuf, 'ran_int', "Sans l'extérieur")),
            'sale' => array(
                'non'    => $g('ran_int', "Sièges tachés et habitacle sale : tout l'intérieur est repris en profondeur.", 'shampoing', 'Seulement les sièges'),
                'lavage' => $g('ran_full', "Sièges tachés et habitacle sale : l'intérieur est repris en profondeur, et l'extérieur est compris.", 'ran_int', "Sans l'extérieur"),
                'neuf'   => $g('ran_full', $neuf, 'ran_int', "Sans l'extérieur")),
            'encrasse' => array(
                'non'    => $g('ran_int', 'Un intérieur très encrassé demande une remise à neuf : sièges, cuirs, carpettes et habitacle complet.', 'ran_full', "Avec l'extérieur"),
                'lavage' => $g('ran_full', "Un intérieur très encrassé demande une remise à neuf, et l'extérieur est compris.", 'ran_int', "Sans l'extérieur"),
                'neuf'   => $g('ran_full', $neuf, 'ran_int', "Sans l'extérieur")),
        ),
        'addon_discount' => 10,
        'ozone' => array('on' => true, 'label' => 'Il y a une odeur tenace', 'sub' => "Tabac, animaux, humidité : l'option ozone la supprime.", 'price' => 60, 'name' => 'Option ozone', 'booking' => 'Ozone', 'with' => "avec l'ozone"),
        'txt' => array_map(function ($t) { return $t[1]; }, knCaTexts()),
    );
}

/** Textes de l'interface : clé => [libellé dans l'admin, texte par défaut, groupe]. */
function knCaTexts(): array
{
    return array(
        'l_vehicle'     => array('Titre du choix du véhicule', 'Mon véhicule', 'Questions'),
        'l_place'       => array('Titre du choix du lieu', 'Lieu', 'Questions'),
        'place_dom'     => array('Lieu 1', 'À domicile', 'Questions'),
        'place_dom_sub' => array('Précision du lieu 1', 'Déplacement offert', 'Questions'),
        'place_at'      => array('Lieu 2', "À l'atelier de Visé", 'Questions'),
        'place_at_sub'  => array('Précision du lieu 2', 'Moins cher', 'Questions'),
        'q_int'         => array('Question 1', "Dans quel état est l'intérieur ?", 'Questions'),
        'q_ext'         => array('Question 2', "Et l'extérieur ?", 'Questions'),
        'wait_title'    => array('Avant les réponses : titre', "Votre formule s'affiche ici", 'Avant la réponse'),
        'wait_text'     => array('Avant les réponses : texte', 'Deux réponses suffisent pour connaître la formule et son prix exact.', 'Avant la réponse'),
        'one_title'     => array('Après une réponse : titre', "Plus qu'une question", 'Avant la réponse'),
        'one_text'      => array('Après une réponse : texte', 'Encore une réponse, et vous voyez la formule et son prix.', 'Avant la réponse'),
        'trust'         => array('Garanties (séparées par ;)', 'Prix ferme et sans surprise ; Paiement après la prestation ; Déplacement offert à domicile', 'Avant la réponse'),
        'kick'          => array('Au-dessus de la formule conseillée', 'Notre conseil', 'Réponse'),
        'kick_alt'      => array('Au-dessus de la formule choisie par le visiteur', 'Votre choix', 'Réponse'),
        'for_dom'       => array('Sous le prix, à domicile (après le véhicule)', 'à domicile', 'Réponse'),
        'for_at'        => array("Sous le prix, à l'atelier (après le véhicule)", "à l'atelier de Visé", 'Réponse'),
        'vat'           => array('Mention sous le prix', 'TVA comprise.', 'Réponse'),
        'go_at'         => array("Lien vers l'autre prix : « ou 90 € … »", "à l'atelier de Visé", 'Réponse'),
        'go_dom'        => array("Lien vers l'autre prix : « ou 105 € … »", 'chez vous, déplacement offert', 'Réponse'),
        'quote'         => array("Quand un prix n'est pas rempli", 'Sur devis', 'Réponse'),
        'cta'           => array('Bouton de réservation', 'Prendre RDV', 'Réponse'),
        'see'           => array("Lien vers l'autre formule", 'Voir', 'Réponse'),
        'back'          => array('Lien de retour vers le conseil', 'Revenir', 'Réponse'),
        'mem'           => array('Titre du rappel', 'Dans la réservation, choisissez :', 'Rappel sous le bouton'),
        'mem_formula'   => array('Avant le nom de la formule', 'la formule', 'Rappel sous le bouton'),
        'mem_size'      => array('Avant la taille du véhicule', 'la taille', 'Rappel sous le bouton'),
        'mem_option'    => array("Avant l'option", "l'option", 'Rappel sous le bouton'),
        'mem_second'    => array('Avant la 2e formule', 'une 2e prestation :', 'Rappel sous le bouton'),
    );
}

function knCaStr($v, int $max = 300): string
{
    $v = trim(str_replace(array("\r", "\0"), '', (string) $v));
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}
function knCaKey($v): string
{
    $v = strtolower(knCaStr($v, 40));
    $v = strtr($v, array('é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ç' => 'c', 'ô' => 'o', 'î' => 'i', 'û' => 'u'));
    return trim(preg_replace('/[^a-z0-9_]+/', '_', $v), '_');
}
function knCaPrice($v): ?float
{
    if ($v === null) return null;
    $v = str_replace(array(',', '€', ' ', "\xc2\xa0"), array('.', '', '', ''), trim((string) $v));
    if ($v === '' || !is_numeric($v)) return null;
    $f = (float) $v;
    return $f >= 0 && $f < 100000 ? round($f, 2) : null;
}
/**
 * Réglages enregistrés avant la version « 2 questions » : on garde les formules, les prix,
 * les liens et le tableau ; les textes, les durées et la case sans solution passent aux nouveaux.
 */
function knCaUpgrade(array $cfg): array
{
    if (isset($cfg['v']) && (int) $cfg['v'] >= 2) return $cfg;
    $def = knCaDefaultConfig();
    $defF = array(); foreach ($def['formulas'] as $f) $defF[$f['key']] = $f;
    foreach (isset($cfg['formulas']) && is_array($cfg['formulas']) ? $cfg['formulas'] : array() as $i => $f) {
        $k = is_array($f) && isset($f['key']) ? $f['key'] : '';
        if (isset($defF[$k])) { $cfg['formulas'][$i]['tagline'] = $defF[$k]['tagline']; $cfg['formulas'][$i]['duration'] = $defF[$k]['duration']; }
    }
    if (isset($cfg['grid']['propre']['non']['alt']) && $cfg['grid']['propre']['non']['alt'] === 'shampoing') {
        $cfg['grid']['propre']['non']['alt'] = ''; // un shampoing ne répond pas à des sièges sans taches
    }
    unset($cfg['interior'], $cfg['exterior'], $cfg['extras'], $cfg['txt']);
    $cfg['v'] = 2;
    return $cfg;
}

/** Normalise une configuration (y compris les anciens formats). */
function knCaNormalize($cfg): array
{
    $def = knCaDefaultConfig();
    $cfg = is_array($cfg) ? knCaUpgrade($cfg) : $def;

    // Formules
    $formulas = array(); $seen = array();
    foreach ((isset($cfg['formulas']) && is_array($cfg['formulas']) && $cfg['formulas'] ? $cfg['formulas'] : $def['formulas']) as $i => $f) {
        if (!is_array($f) || knCaStr(isset($f['name']) ? $f['name'] : '') === '') continue;
        $key = knCaKey(isset($f['key']) && $f['key'] !== '' ? $f['key'] : $f['name']);
        if ($key === '' || isset($seen[$key])) $key = 'formule_' . ($i + 1);
        $seen[$key] = true;
        $prices = array();
        foreach (array_keys(knCaSizes()) as $s) foreach (array_keys(knCaPlaces()) as $p) {
            $k = $s . '_' . $p;
            $raw = isset($f['prices'][$k]) ? $f['prices'][$k] : (isset($f['price_' . $k]) ? $f['price_' . $k] : null);
            $prices[$k] = knCaPrice($raw);
        }
        $formulas[] = array(
            'key' => $key, 'name' => knCaStr($f['name'], 80),
            'tagline' => knCaStr(isset($f['tagline']) ? $f['tagline'] : '', 200),
            'duration' => knCaStr(isset($f['duration']) ? $f['duration'] : '', 40),
            'cta_url' => knCaStr(isset($f['cta_url']) ? $f['cta_url'] : '', 300),
            'prices' => $prices,
        );
    }
    if (!$formulas) return $def;
    $fKeys = array_column($formulas, 'key');

    // Véhicules, états de l'intérieur, choix pour l'extérieur : clés fixes, textes modifiables
    $pick = function ($list, array $defList, array $fields) {
        $byKey = array();
        if (is_array($list)) foreach ($list as $it) if (is_array($it) && isset($it['key'])) $byKey[$it['key']] = $it;
        $out = array();
        foreach ($defList as $d) {
            $row = array('key' => $d['key']);
            foreach ($fields as $f => $max) {
                $has = isset($byKey[$d['key']][$f]);
                $v = $has ? knCaStr($byKey[$d['key']][$f], $max) : '';
                $row[$f] = $v !== '' || ($has && $f === 'sub') ? $v : $d[$f];
            }
            $out[] = $row;
        }
        return $out;
    };
    $vehicles = $pick(isset($cfg['vehicles']) ? $cfg['vehicles'] : null, $def['vehicles'], array('label' => 40, 'sub' => 60, 'booking' => 60));
    $interior = $pick(isset($cfg['interior']) ? $cfg['interior'] : null, $def['interior'], array('label' => 60, 'sub' => 80));
    $exterior = $pick(isset($cfg['exterior']) ? $cfg['exterior'] : null, $def['exterior'], array('label' => 60, 'sub' => 80));

    // Tableau intérieur × extérieur → formule conseillée + autre possibilité
    $valid = function ($k, $fallback, $allowEmpty) use ($fKeys) {
        $k = (string) $k;
        if ($allowEmpty && $k === '') return '';
        if (in_array($k, $fKeys, true)) return $k;
        if (in_array($fallback, $fKeys, true)) return $fallback;
        return $allowEmpty ? '' : $fKeys[0];
    };
    $grid = array();
    foreach (knCaInteriorKeys() as $in) foreach (knCaExteriorKeys() as $ex) {
        $d = $def['grid'][$in][$ex];
        $c = isset($cfg['grid'][$in][$ex]) && is_array($cfg['grid'][$in][$ex]) ? $cfg['grid'][$in][$ex] : $d;
        $rec = $valid(isset($c['rec']) ? $c['rec'] : '', $d['rec'], false);
        $alt = $valid(isset($c['alt']) ? $c['alt'] : $d['alt'], isset($c['alt']) ? '' : $d['alt'], true);
        $recAddon = $valid(isset($c['rec_addon']) ? $c['rec_addon'] : '', '', true);
        $altAddon = $valid(isset($c['alt_addon']) ? $c['alt_addon'] : '', '', true);
        if ($recAddon === $rec) $recAddon = '';
        if ($alt === '' || $altAddon === $alt) $altAddon = '';
        if ($alt === $rec && $altAddon === $recAddon) { $alt = ''; $altAddon = ''; }
        // Les textes par défaut d'une case ne valent que pour la formule qu'ils décrivent
        $sameRec = $rec === $d['rec'] && $recAddon === $d['rec_addon'];
        $sameAlt = $alt === $d['alt'] && $altAddon === $d['alt_addon'];
        $grid[$in][$ex] = array(
            'rec' => $rec, 'rec_addon' => $recAddon,
            'why' => knCaStr(isset($c['why']) ? $c['why'] : ($sameRec ? $d['why'] : ''), 300),
            'duration' => knCaStr(isset($c['duration']) ? $c['duration'] : ($sameRec ? $d['duration'] : ''), 40),
            'alt' => $alt, 'alt_addon' => $altAddon,
            'alt_label' => knCaStr(isset($c['alt_label']) ? $c['alt_label'] : ($sameAlt ? $d['alt_label'] : ''), 60),
            'url' => knCaStr(isset($c['url']) ? $c['url'] : '', 300));
    }
    $disc = isset($cfg['addon_discount']) && is_numeric(str_replace(',', '.', (string) $cfg['addon_discount'])) ? (float) str_replace(',', '.', (string) $cfg['addon_discount']) : (float) $def['addon_discount'];
    $disc = max(0.0, min(90.0, $disc));

    // Option ozone
    $o = isset($cfg['ozone']) && is_array($cfg['ozone']) ? $cfg['ozone'] : $def['ozone'];
    $ozone = array('on' => !empty($o['on']), 'price' => knCaPrice(isset($o['price']) ? $o['price'] : null));
    foreach (array('label' => 80, 'sub' => 160, 'name' => 60, 'booking' => 60, 'with' => 40) as $f => $max) {
        $v = isset($o[$f]) ? knCaStr($o[$f], $max) : '';
        $ozone[$f] = $v !== '' ? $v : $def['ozone'][$f];
    }
    if ($ozone['price'] === null) $ozone['on'] = false; // jamais d'option sans prix

    $txt = array();
    foreach ($def['txt'] as $k => $d) {
        $v = isset($cfg['txt'][$k]) ? knCaStr($cfg['txt'][$k], 300) : '';
        $txt[$k] = $v !== '' ? $v : $d;
    }

    return array('v' => 2, 'formulas' => $formulas, 'vehicles' => $vehicles, 'interior' => $interior, 'exterior' => $exterior, 'grid' => $grid, 'addon_discount' => $disc, 'ozone' => $ozone, 'txt' => $txt);
}

/** Lit la configuration globale ; à défaut, reprend celle d'un ancien bloc ($legacy). */
function knCaLoad(?array $legacy = null): array
{
    try {
        $db = \App\Core\Database::getInstance();
        $st = $db->prepare("SELECT `value` FROM kn_settings WHERE `key` = 'car_advisor_config' LIMIT 1");
        $st->execute();
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        if ($row && $row['value'] !== '') {
            $cfg = json_decode($row['value'], true);
            if (is_array($cfg)) return knCaNormalize($cfg);
        }
    } catch (\Throwable $e) {
        // base indisponible : on continue avec le repli
    }
    if ($legacy && !empty($legacy['formulas'])) return knCaNormalize(array('formulas' => $legacy['formulas']));
    return knCaNormalize(knCaDefaultConfig());
}

}
