<?php
/**
 * Simulateur tapis : configuration unique (kn_settings.rug_config), calcul du prix
 * et génération des dates de passage. Utilisé par le bloc rug-simulator, l'admin
 * (RugController) et le contrôle serveur des demandes (ContactController).
 *
 * La grille au m² reste côté serveur : la page publique ne reçoit que des prix calculés.
 */

if (!function_exists('knRugDefaultConfig')) {

function knRugDefaultConfig(): array
{
    return array(
        // Dégressif par paliers : chaque m² est payé au tarif de sa tranche. 'to' vide = au-delà.
        'tiers'     => array(
            array('to' => 4,  'rate' => 27),
            array('to' => 8,  'rate' => 20),
            array('to' => 15, 'rate' => 17),
            array('to' => '', 'rate' => 16),
        ),
        'min_rug'   => 39,   // minimum par tapis
        'min_order' => 89,   // forfait minimum par demande (enlèvement + retour)
        'sizes'     => array(
            array('w' => 160, 'l' => 230, 'badge' => ''),
            array('w' => 200, 'l' => 290, 'badge' => 'Le plus courant'),
            array('w' => 240, 'l' => 340, 'badge' => ''),
            array('w' => 300, 'l' => 400, 'badge' => ''),
        ),
        'days'      => array(2, 4, 6),          // jours de tournée (1 = lundi … 7 = dimanche)
        'lead_days' => 2,                       // délai minimum avant le premier passage
        'count'     => 8,                       // nombre de dates proposées
        'blocked'   => array(),                 // dates bloquées (AAAA-MM-JJ)
        'dropoff_discount' => 20,               // réduction si le client dépose et reprend à l'atelier (0 = option masquée)
        'zone_postcodes'   => '4000-4999',      // codes postaux desservis à domicile (vide = pas de contrôle)
        'slots'     => array(
            array('label' => '8 h – 12 h',  'days' => array()),
            array('label' => '12 h – 16 h', 'days' => array()),
            array('label' => '16 h – 19 h', 'days' => array()),
        ),
        // Dépôt à l'atelier par le client : jours, délai, nombre de dates et créneaux proposés
        'drop_days'      => array(1),
        'drop_lead_days' => 1,
        'drop_count'     => 6,
        'drop_slots'     => array('10 h – 11 h 30'),
        'txt'       => array(
            'included'   => "Enlèvement et retour à domicile\nDépoussiérage intégral\nLavage à plat recto-verso\nBrossage manuel\nTraitement bactéricide - désinfection\nEmballage pour le transport",
            'reserves'   => "Le plastique d'emballage n'est pas adapté à la conservation de votre tapis : déballez-le au maximum 3 semaines après le traitement.\nPas de garantie de résultat pour les taches d'urine, de café ou de vin.",
            'degressive' => 'Plus votre tapis est grand, moins le m² est cher : de 27 €/m² à moins de 19 €/m² pour les grands formats.',
            'engagement' => "Je m'engage à être présent lors de l'enlèvement et de la remise de mon tapis. En cas d'absence, des frais de déplacement seront facturés, conformément aux conditions générales.",
            'cgv_url'    => '/conditions-generales',
            'return'     => "Vos tapis vous sont rendus sous 10 jours après l'enlèvement.",
            'return_atelier' => 'Ils sont prêts sous 10 jours. Vous choisissez quand les reprendre.',
            'zone'       => 'Service disponible pour le moment uniquement dans la province de Liège. Bientôt disponible dans les autres zones.',
            'zone_out'   => "Nous ne passons pas encore à cette adresse : l'enlèvement est réservé à la province de Liège.",
            'home_label' => 'On vient le chercher',
            'home_info'  => 'Enlèvement et retour chez vous, en province de Liège',
            'dropoff_label' => "Je le dépose à l'atelier",
            'dropoff_place' => 'Dépôt et retrait à Visé',
            'dropoff_info'  => "Atelier Keepnew, Rue des Cyclistes Frontières 24, 4600 Visé",
            'dropoff_maps'  => 'https://maps.app.goo.gl/cbx4Z6Kn8rx6vNkr7',
            'cta'        => "Demander l'enlèvement",
            'cta_atelier' => 'Demander le dépôt',
            'success'    => 'Merci ! Nous vous contactons rapidement pour confirmer le passage.',
            'success_atelier' => 'Merci ! Nous vous contactons rapidement pour confirmer le dépôt.',
            // E-mail de confirmation envoyé au client
            'mail_enabled' => '1',
            'mail_subject' => "Votre demande d'enlèvement de tapis est bien reçue",
            'mail_body'    => "Bonjour {prenom},\n\nMerci pour votre confiance ! Nous avons bien reçu votre demande de nettoyage de tapis.\n\n{recapitulatif}\n\nNous vous contactons rapidement pour **confirmer votre demande**.\n\n{infos_pratiques}\n\n**Bon à savoir**\n- Le plastique d'emballage n'est pas adapté à la conservation de votre tapis : déballez-le au maximum 3 semaines après le traitement.\n- Pas de garantie de résultat pour les taches d'urine, de café ou de vin.\n\nUne question ? Répondez simplement à cet e-mail ou appelez-nous.\n\nÀ bientôt,\nL'équipe Keepnew",
            // E-mail quand le client choisit le dépôt à l'atelier
            'mail_subject_atelier' => "Votre dépôt de tapis à l'atelier est bien noté",
            'mail_body_atelier'    => "Bonjour {prenom},\n\nMerci pour votre confiance ! Votre dépôt de tapis à notre atelier est bien noté.\n\n{recapitulatif}\n\n{infos_pratiques}\n\n**Le jour du dépôt**\n- Présentez-vous pendant le créneau choisi : nous vous accueillons à l'atelier.\n- Nous photographions votre tapis à son arrivée pour assurer son suivi.\n- Nous vous prévenons dès qu'il est prêt à être repris.\n\n**Bon à savoir**\n- Le plastique d'emballage n'est pas adapté à la conservation de votre tapis : déballez-le au maximum 3 semaines après le traitement.\n- Pas de garantie de résultat pour les taches d'urine, de café ou de vin.\n\nUn empêchement ? Répondez simplement à cet e-mail ou appelez-nous.\n\nÀ bientôt,\nL'équipe Keepnew",
        ),
    );
}

function knRugNum($v, float $min, float $max, $def)
{
    if ($v === '' || $v === null) return $def;
    $v = str_replace(',', '.', trim((string) $v));
    if (!is_numeric($v)) return $def;
    return max($min, min($max, (float) $v));
}

function knRugStr($v, int $max): string
{
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', (string) $v);
    return trim(mb_substr((string) $v, 0, $max));
}

function knRugDaysList($v): array
{
    $out = array();
    foreach ((array) $v as $d) { $d = (int) $d; if ($d >= 1 && $d <= 7 && !in_array($d, $out, true)) $out[] = $d; }
    sort($out);
    return $out;
}

/** Anciens textes par défaut : remplacés par les nouveaux s'ils n'ont jamais été personnalisés. */
function knRugOldDefaults(): array
{
    return array(
        'return'    => array("La date de retour est convenue avec vous lors de l'enlèvement.", 'Vos tapis vous sont rendus sous 10 jours après la collecte.'),
        'zone_out'  => array("Nous ne passons pas encore à cette adresse : l'enlèvement à domicile est pour le moment réservé à la province de Liège. Vous pouvez déposer votre tapis à notre atelier."),
        'dropoff_label' => array("Je dépose et je reprends mon tapis à l'atelier"),
        'cta'       => array("Demander l'enlèvement de mon tapis"),
        'success'   => array("Merci ! Votre demande d'enlèvement est bien reçue. Nous vous contactons rapidement pour confirmer le passage."),
        'dropoff_info' => array("Atelier Keepnew, Rue des Cyclistes Frontières 24, 4600 Visé. Les horaires de dépôt et de retrait vous sont communiqués lors de la confirmation."),
        'mail_body' => array("Bonjour {prenom},\n\nMerci pour votre confiance ! Nous avons bien reçu votre demande de nettoyage de tapis.\n\n{recapitulatif}\n\nNous vous contactons rapidement pour **confirmer ce passage**.\n\n**Rappel :** votre présence est requise lors de l'enlèvement et de la remise du tapis. En cas d'absence, des frais de déplacement seront facturés, conformément à nos conditions générales.\n\n**Bon à savoir**\n- Le plastique d'emballage n'est pas adapté à la conservation de votre tapis : déballez-le au maximum 3 semaines après le traitement.\n- Pas de garantie de résultat pour les taches d'urine, de café ou de vin.\n\nUne question ? Répondez simplement à cet e-mail ou appelez-nous.\n\nÀ bientôt,\nL'équipe Keepnew"),
    );
}

/** Plages de codes postaux « 4000-4999, 6900 » → [[4000, 4999], [6900, 6900]] */
function knRugZoneRanges(string $spec): array
{
    $out = array();
    foreach (preg_split('/[\s,;]+/', $spec) as $p) {
        if (preg_match('/^(\d{4})(?:-(\d{4}))?$/', $p, $m)) { $a = (int) $m[1]; $b = isset($m[2]) ? (int) $m[2] : $a; $out[] = array(min($a, $b), max($a, $b)); }
    }
    return $out;
}

/** Code postal d'une adresse (dernier nombre à 4 chiffres) : null si absent. */
function knRugPostcode(string $address): ?int
{
    return preg_match_all('/(?<!\d)(\d{4})(?!\d)/', $address, $m) ? (int) end($m[1]) : null;
}

/** true si l'adresse est desservie (ou si on ne peut pas le savoir). */
function knRugInZone(array $cfg, string $address): bool
{
    $ranges = knRugZoneRanges((string) $cfg['zone_postcodes']);
    $pc = knRugPostcode($address);
    if (!$ranges || $pc === null) return true;
    foreach ($ranges as $r) if ($pc >= $r[0] && $pc <= $r[1]) return true;
    return false;
}

function knRugNormalize(array $in): array
{
    $def = knRugDefaultConfig();
    $c   = array();

    $tiers = array();
    foreach (isset($in['tiers']) && is_array($in['tiers']) ? $in['tiers'] : $def['tiers'] as $t) {
        if (!is_array($t)) continue;
        $rate = knRugNum(isset($t['rate']) ? $t['rate'] : '', 0, 1000, null);
        if ($rate === null) continue;
        $to = isset($t['to']) ? trim((string) $t['to']) : '';
        $to = $to === '' ? '' : knRugNum($to, 0.1, 1000, '');
        $tiers[] = array('to' => $to, 'rate' => $rate);
    }
    // Tranches dans l'ordre, une seule tranche ouverte, en dernier
    usort($tiers, function ($a, $b) { $x = $a['to'] === '' ? INF : $a['to']; $y = $b['to'] === '' ? INF : $b['to']; return $x <=> $y; });
    $clean = array();
    foreach ($tiers as $t) { $clean[] = $t; if ($t['to'] === '') break; }
    if (!$clean) $clean = $def['tiers'];
    if (end($clean)['to'] !== '') $clean[] = array('to' => '', 'rate' => end($clean)['rate']);
    $c['tiers'] = $clean;

    $c['min_rug']   = knRugNum(isset($in['min_rug']) ? $in['min_rug'] : '', 0, 10000, $def['min_rug']);
    $c['min_order'] = knRugNum(isset($in['min_order']) ? $in['min_order'] : '', 0, 10000, $def['min_order']);

    $sizes = array();
    foreach (isset($in['sizes']) && is_array($in['sizes']) ? $in['sizes'] : $def['sizes'] as $s) {
        if (!is_array($s)) continue;
        $w = (int) knRugNum(isset($s['w']) ? $s['w'] : '', 0, 2000, 0);
        $l = (int) knRugNum(isset($s['l']) ? $s['l'] : '', 0, 2000, 0);
        if ($w < 20 || $l < 20) continue;
        $sizes[] = array('w' => min($w, $l), 'l' => max($w, $l), 'badge' => knRugStr(isset($s['badge']) ? $s['badge'] : '', 30));
        if (count($sizes) >= 6) break;
    }
    $c['sizes'] = $sizes;

    $c['days'] = knRugDaysList(isset($in['days']) ? $in['days'] : $def['days']);
    if (!$c['days']) $c['days'] = $def['days'];
    $c['lead_days'] = (int) knRugNum(isset($in['lead_days']) ? $in['lead_days'] : '', 0, 60, $def['lead_days']);
    $c['count']     = (int) knRugNum(isset($in['count']) ? $in['count'] : '', 1, 30, $def['count']);

    $blocked = isset($in['blocked']) ? $in['blocked'] : $def['blocked'];
    if (is_string($blocked)) $blocked = preg_split('/[\s,;]+/', $blocked);
    $c['blocked'] = array();
    foreach ((array) $blocked as $b) {
        $b = trim((string) $b);
        if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $b, $m)) $b = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $b) && !in_array($b, $c['blocked'], true)) $c['blocked'][] = $b;
    }
    sort($c['blocked']);

    $c['dropoff_discount'] = (int) round(knRugNum(isset($in['dropoff_discount']) ? $in['dropoff_discount'] : '', 0, 1000, $def['dropoff_discount']));
    $zp = isset($in['zone_postcodes']) ? (string) $in['zone_postcodes'] : $def['zone_postcodes'];
    $c['zone_postcodes'] = implode(', ', array_map(function ($r) { return $r[0] === $r[1] ? (string) $r[0] : $r[0] . '-' . $r[1]; }, knRugZoneRanges($zp)));

    $slots = array();
    foreach (isset($in['slots']) && is_array($in['slots']) ? $in['slots'] : $def['slots'] as $s) {
        if (is_string($s)) $s = array('label' => $s);
        if (!is_array($s)) continue;
        $label = knRugStr(isset($s['label']) ? $s['label'] : '', 40);
        if ($label === '') continue;
        $slots[] = array('label' => $label, 'days' => knRugDaysList(isset($s['days']) ? $s['days'] : array()));
        if (count($slots) >= 8) break;
    }
    $c['slots'] = $slots ? $slots : $def['slots'];

    $c['drop_days'] = knRugDaysList(isset($in['drop_days']) ? $in['drop_days'] : $def['drop_days']);
    if (!$c['drop_days']) $c['drop_days'] = $def['drop_days'];
    $c['drop_lead_days'] = (int) knRugNum(isset($in['drop_lead_days']) ? $in['drop_lead_days'] : '', 0, 60, $def['drop_lead_days']);
    $c['drop_count']     = (int) knRugNum(isset($in['drop_count']) ? $in['drop_count'] : '', 1, 20, $def['drop_count']);
    $ds = isset($in['drop_slots']) ? $in['drop_slots'] : $def['drop_slots'];
    if (is_string($ds)) $ds = preg_split('/\R/', $ds);
    $c['drop_slots'] = array();
    foreach ((array) $ds as $x) { $x = knRugStr((string) $x, 40); if ($x !== '' && !in_array($x, $c['drop_slots'], true)) $c['drop_slots'][] = $x; if (count($c['drop_slots']) >= 6) break; }
    if (!$c['drop_slots']) $c['drop_slots'] = $def['drop_slots'];

    $c['txt'] = array();
    $old = knRugOldDefaults();
    foreach ($def['txt'] as $k => $v) {
        $c['txt'][$k] = isset($in['txt'][$k]) && trim((string) $in['txt'][$k]) !== '' ? knRugStr($in['txt'][$k], strpos($k, 'mail_body') === 0 ? 5000 : 1200) : $v;
        if (isset($old[$k]) && in_array(str_replace("\r\n", "\n", $c['txt'][$k]), $old[$k], true)) $c['txt'][$k] = $v;
    }
    $c['txt']['mail_enabled'] = $c['txt']['mail_enabled'] === '0' ? '0' : '1';
    if (!preg_match('#^https://#i', $c['txt']['dropoff_maps'])) $c['txt']['dropoff_maps'] = $def['txt']['dropoff_maps'];
    return $c;
}

function knRugLoad(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $cfg = null;
    try {
        $st = \App\Core\Database::getInstance()->prepare("SELECT `value` FROM kn_settings WHERE `key` = 'rug_config' LIMIT 1");
        $st->execute();
        $v = $st->fetchColumn();
        if ($v) { $d = json_decode((string) $v, true); if (is_array($d)) $cfg = knRugNormalize($d); }
    } catch (\Throwable $e) {}
    $cfg = $cfg !== null ? $cfg : knRugNormalize(knRugDefaultConfig());
    return $cache = knRugLiveOverlay($cfg);
}

/**
 * Plateforme de réservation branchée : la grille de prix, les minimums, la
 * remise atelier et la zone viennent d'elle (Tapis › Réglages), pour que les
 * prix des tailles affichées soient ceux du simulateur. Copie gardée 10 min ;
 * si la plateforme ne répond pas, on garde la dernière copie connue, sinon
 * les réglages du site.
 */
function knRugLiveOverlay(array $cfg): array
{
    $cfg['live'] = false;
    try {
        $pdo = \App\Core\Database::getInstance();
        if (!\App\Core\BookingApi::enabled($pdo)) return $cfg;
        $cfg['live'] = true;
        $st = $pdo->prepare("SELECT `value` FROM kn_settings WHERE `key` = 'rug_live_prices' LIMIT 1");
        $st->execute();
        $c = json_decode((string) $st->fetchColumn(), true);
        $c = is_array($c) ? $c : array();
        if (empty($c['at']) || (int) $c['at'] < time() - 600) {
            $res = \App\Core\BookingApi::get($pdo, '/tapis/tarifs');
            if ($res['status'] === 200 && !empty($res['data']['tiers'])) $c['data'] = $res['data'];
            $c['at'] = time(); // même en cas d'échec : pas un appel par page vue
            $json = json_encode($c, JSON_UNESCAPED_UNICODE);
            $pdo->prepare("INSERT INTO kn_settings (`key`,`value`) VALUES ('rug_live_prices',?) ON DUPLICATE KEY UPDATE `value`=?")->execute(array($json, $json));
        }
        if (empty($c['data']['tiers']) || !is_array($c['data']['tiers'])) return $cfg;
        $d = $c['data'];
        $tiers = array();
        foreach ($d['tiers'] as $t) {
            if (!is_array($t) || !isset($t['rate'])) continue;
            $tiers[] = array('to' => isset($t['to']) && $t['to'] !== null ? (float) $t['to'] : '', 'rate' => round((int) $t['rate'] / 100, 2));
        }
        if (!$tiers) return $cfg;
        $cfg['tiers'] = $tiers;
        $cfg['min_rug'] = round((int) ($d['min_rug_cents'] ?? 0) / 100, 2);
        $cfg['min_order'] = round((int) ($d['min_order_cents'] ?? 0) / 100, 2);
        $cfg['dropoff_discount'] = (int) round((int) ($d['atelier_discount_cents'] ?? 0) / 100);
        $cfg['zone_postcodes'] = (string) ($d['zone'] ?? '');
        if (isset($d['multi_bp'])) $cfg['multi_bp'] = max(0, min(10000, (int) $d['multi_bp']));
    } catch (\Throwable $e) {}
    return $cfg;
}

/** Prix d'un tapis (cm), arrondi à l'euro, minimum par tapis appliqué. */
function knRugPrice(array $cfg, $lengthCm, $widthCm): int
{
    $m2 = max(0, (float) $lengthCm) * max(0, (float) $widthCm) / 10000;
    if ($m2 <= 0) return 0;
    $total = 0.0; $from = 0.0;
    foreach ($cfg['tiers'] as $t) {
        $to = $t['to'] === '' ? INF : (float) $t['to'];
        if ($m2 <= $from) break;
        $total += (min($m2, $to) - $from) * (float) $t['rate'];
        $from = $to;
    }
    return (int) max(round($total), (float) $cfg['min_rug']);
}

/** Total d'une demande : somme des tapis, forfait minimum appliqué. */
function knRugQuote(array $cfg, array $rugs, string $mode = 'home'): array
{
    $lines = array(); $sum = 0; $m2 = 0.0;
    foreach ($rugs as $r) {
        $l = isset($r[0]) ? (int) $r[0] : 0; $w = isset($r[1]) ? (int) $r[1] : 0;
        if ($l < 20 || $w < 20 || $l > 2000 || $w > 2000) { $lines[] = 0; continue; }
        $p = knRugPrice($cfg, $l, $w);
        $lines[] = $p; $sum += $p; $m2 += $l * $w / 10000;
    }
    // Comme la plateforme : dès le 2e tapis, chaque tapis sauf le plus cher a −10 % (réglable sur la plateforme).
    $bp = isset($cfg['multi_bp']) ? (int) $cfg['multi_bp'] : 1000;
    $multi = 0.0;
    $priced = array_filter($lines);
    if ($bp > 0 && count($priced) > 1) {
        $full = array_search(max($priced), $lines, true);
        foreach ($lines as $i => $p) if ($p > 0 && $i !== $full) $multi += round($p * $bp / 10000, 2);
    }
    $after = round($sum - $multi, 2);
    $min   = (float) $cfg['min_order'];
    $total = $after > 0 ? max($after, $min) : 0;
    $disc  = ($mode === 'atelier' && $total > 0) ? min((int) $cfg['dropoff_discount'], $total) : 0;
    return array('lines' => $lines, 'sum' => $sum, 'multi' => $multi, 'total' => round($total - $disc, 2), 'discount' => $disc, 'm2' => round($m2, 2), 'min_applied' => $after > 0 && $after < $min);
}

/** Prochaines dates de passage : [['date' => 'AAAA-MM-JJ', 'dow' => 1-7, 'slots' => [libellés]], …] */
function knRugDates(array $cfg, ?int $now = null): array
{
    return knRugDateList($cfg['days'], $cfg['slots'], (int) $cfg['lead_days'], (int) $cfg['count'], $cfg['blocked'], $now);
}

/** Prochains créneaux de dépôt à l'atelier (même format que knRugDates). */
function knRugDropDates(array $cfg, ?int $now = null): array
{
    $slots = array();
    foreach ($cfg['drop_slots'] as $l) $slots[] = array('label' => $l, 'days' => array());
    return knRugDateList($cfg['drop_days'], $slots, (int) $cfg['drop_lead_days'], (int) $cfg['drop_count'], $cfg['blocked'], $now);
}

function knRugDateList(array $days, array $slotDefs, int $lead, int $count, array $blocked, ?int $now = null): array
{
    $now = $now === null ? time() : $now;
    $out = array();
    $day = strtotime(date('Y-m-d', $now) . ' 00:00:00') + 86400 * max(0, $lead);
    for ($i = 0; $i < 180 && count($out) < $count; $i++, $day += 86400) {
        $dow = (int) date('N', $day); $ymd = date('Y-m-d', $day);
        if (!in_array($dow, $days, true) || in_array($ymd, $blocked, true)) continue;
        $slots = array();
        foreach ($slotDefs as $s) if (!$s['days'] || in_array($dow, $s['days'], true)) $slots[] = $s['label'];
        if (!$slots) continue;
        $out[] = array('date' => $ymd, 'dow' => $dow, 'slots' => $slots);
    }
    return $out;
}

/** « Lundi 15 décembre 2026, 10 h – 11 h 30 » */
function knRugWhen(array $d, string $slot): string
{
    $ts = strtotime($d['date']);
    return ucfirst(knRugDayName($d['dow'])) . ' ' . (int) date('j', $ts) . ' ' . knRugMonth((int) date('n', $ts)) . ' ' . date('Y', $ts) . ($slot !== '' ? ', ' . $slot : '');
}

function knRugDayName(int $dow, bool $short = false): string
{
    $l = array(1 => 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche');
    $s = array(1 => 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.');
    return $short ? $s[$dow] : $l[$dow];
}

function knRugMonth(int $m, bool $short = false): string
{
    $l = array(1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre');
    $s = array(1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.');
    return $short ? $s[$m] : $l[$m];
}

/**
 * E-mail de confirmation client : objet, version HTML aux couleurs Keepnew et version texte.
 * Le message accepte du texte simple (lignes vides = paragraphes, « - » = liste, **gras**)
 * ou du HTML. Les valeurs saisies par le client sont toujours échappées.
 *
 * $v : prenom, nom, rugs [[libellé, prix]], total, passage, adresse, telephone, remarques
 * $id : site, phone, url
 */
function knRugMail(array $cfg, array $v, array $id): array
{
    $esc = function ($x) { return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8'); };
    $navy = '#24355C'; $cream = '#F7F4EC'; $rose = '#EFC6CB'; $rose6 = '#A15D69'; $muted = '#6E7891'; $border = '#E4DECF';

    $rugsTxt = array(); $rugsHtml = '';
    foreach ($v['rugs'] as $r) {
        $rugsTxt[] = '- ' . $r[0] . ' : ' . $r[1];
        $rugsHtml .= '<tr><td style="padding:6px 0;color:' . $navy . ';font-size:15px">' . $esc($r[0]) . '</td><td align="right" style="padding:6px 0;color:' . $navy . ';font-size:15px;white-space:nowrap">' . $esc($r[1]) . '</td></tr>';
    }
    $atelier = isset($v['mode']) && $v['mode'] === 'atelier';
    $maps = (string) $cfg['txt']['dropoff_maps'];
    $delay = (string) $cfg['txt'][$atelier ? 'return_atelier' : 'return'];
    $passLab = $atelier ? "Dépôt à l'atelier" : 'Enlèvement souhaité';
    $infoTxt = $atelier ? "Adresse de l'atelier : " . $cfg['txt']['dropoff_info'] . "\nItinéraire : " . $maps
        : "Rappel : votre présence est requise lors de l'enlèvement et de la remise du tapis. En cas d'absence, des frais de déplacement peuvent être facturés, conformément à nos conditions générales.";
    $mapsBtn = '<a href="' . $esc($maps) . '" style="display:inline-block;margin-top:10px;background:' . $navy . ';color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:11px 20px;border-radius:999px">📍 Itinéraire Google Maps</a>';
    $infoHtml = $atelier ? '<strong>Adresse de l\'atelier :</strong> ' . $esc($cfg['txt']['dropoff_info']) . '<br>' . $mapsBtn
        : '<strong>Rappel :</strong> votre présence est requise lors de l\'enlèvement et de la remise du tapis. En cas d\'absence, des frais de déplacement peuvent être facturés, conformément à nos conditions générales.';
    $plain = array(
        '{prenom}' => $v['prenom'], '{nom}' => $v['nom'], '{tapis}' => implode("\n", $rugsTxt), '{total}' => $v['total'],
        '{passage}' => $v['passage'], '{adresse}' => $v['adresse'], '{telephone}' => $v['telephone'], '{remarques}' => $v['remarques'],
        '{delai}' => $delay, '{infos_pratiques}' => $infoTxt, '{itineraire}' => $maps,
        '{recapitulatif}' => "Récapitulatif\n" . implode("\n", $rugsTxt) . "\nTotal TVAC : " . $v['total'] . "\n\n" . $passLab . ' : ' . $v['passage'] . ($atelier ? '' : "\nAdresse : " . $v['adresse']) . ($delay !== '' ? "\n" . $delay : ''),
    );
    $recap = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $cream . ';border-radius:12px;margin:6px 0 18px"><tr><td style="padding:18px 20px">'
        . '<p style="margin:0 0 8px;font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;color:' . $rose6 . '">Votre demande</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $rugsHtml
        . '<tr><td style="padding:10px 0 0;border-top:1px solid ' . $border . ';font-weight:bold;color:' . $navy . ';font-size:15px">Total TVAC</td><td align="right" style="padding:10px 0 0;border-top:1px solid ' . $border . ';font-family:Georgia,serif;font-size:22px;font-weight:bold;color:' . $navy . '">' . $esc($v['total']) . '</td></tr></table>'
        . '<p style="margin:14px 0 0;font-size:14px;line-height:1.6;color:' . $navy . '"><strong>' . $passLab . ' :</strong> ' . $esc($v['passage']) . ($atelier ? '' : '<br><strong>Adresse :</strong> ' . $esc($v['adresse'])) . ($delay !== '' ? '<br>' . $esc($delay) : '') . '</p>'
        . '</td></tr></table>';
    $html = array(
        '{prenom}' => $esc($v['prenom']), '{nom}' => $esc($v['nom']), '{total}' => $esc($v['total']), '{passage}' => $esc($v['passage']),
        '{adresse}' => $esc($v['adresse']), '{telephone}' => $esc($v['telephone']), '{remarques}' => nl2br($esc($v['remarques'])),
        '{delai}' => $esc($delay), '{infos_pratiques}' => $infoHtml,
        '{itineraire}' => '<a href="' . $esc($maps) . '" style="color:' . $rose6 . '">Itinéraire Google Maps</a>',
        '{tapis}' => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $rugsHtml . '</table>',
        '{recapitulatif}' => $recap,
    );

    $sfx = $atelier ? '_atelier' : '';
    $body = str_replace(array("\r\n", "\r"), "\n", (string) $cfg['txt']['mail_body' . $sfx]);
    $pStyle = 'margin:0 0 16px;font-size:15px;line-height:1.65;color:' . $navy;
    if (preg_match('/<\/?(p|br|div|table|strong|b|em|a|ul|ol|li|h[1-6]|span|img)\b/i', $body)) {
        // HTML saisi dans l'admin : utilisé tel quel (contenu de confiance), champs client échappés
        $content = strtr($body, $html);
        $text = strtr($body, $plain);
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = preg_replace('/<\/(p|div|h[1-6]|li|tr)>/i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
    } else {
        // Texte simple mis en forme : paragraphes, listes « - », **gras**
        $content = '';
        foreach (preg_split('/\n\s*\n/', trim($body)) as $para) {
            $para = trim($para);
            if ($para === '') continue;
            if ($para === '{recapitulatif}' || $para === '{tapis}') { $content .= $html[$para]; continue; } // encadré seul sur sa ligne
            if ($para === '{infos_pratiques}' && $atelier) { $content .= '<p style="' . $pStyle . '">' . $infoHtml . '</p>'; continue; }
            $lines = explode("\n", $para); $buf = ''; $list = '';
            foreach ($lines as $ln) {
                $e = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $esc($ln));
                $e = strtr($e, $html);
                if (preg_match('/^\s*[-•]\s+(.*)$/u', $e, $m)) { $list .= '<li style="margin:0 0 6px">' . $m[1] . '</li>'; continue; }
                if ($list !== '') { $buf .= '<ul style="margin:0 0 16px;padding-left:20px;font-size:15px;line-height:1.6;color:' . $navy . '">' . $list . '</ul>'; $list = ''; }
                $buf .= ($buf !== '' && substr($buf, -5) !== '</ul>' ? '<br>' : '') . $e;
            }
            if ($list !== '') $buf .= '<ul style="margin:0 0 16px;padding-left:20px;font-size:15px;line-height:1.6;color:' . $navy . '">' . $list . '</ul>';
            $content .= preg_match('/^<(ul|table)/', $buf) ? $buf : (strpos($buf, '<ul') !== false ? '<div style="' . $pStyle . '">' . $buf . '</div>' : '<p style="' . $pStyle . '">' . $buf . '</p>');
        }
        $text = str_replace('**', '', strtr($body, $plain));
    }

    $site = $id['site'] !== '' ? $id['site'] : 'Keepnew';
    $foot = $esc($site) . ($id['phone'] !== '' ? ' · ' . $esc($id['phone']) : '') . ($id['url'] !== '' ? ' · <a href="' . $esc($id['url']) . '" style="color:' . $muted . '">' . $esc(preg_replace('#^https?://#', '', $id['url'])) . '</a>' : '');
    $subject = strtr((string) $cfg['txt']['mail_subject' . $sfx], $plain);
    $page = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $esc($subject) . '</title></head>'
        . '<body style="margin:0;padding:0;background:' . $cream . '">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $cream . '"><tr><td align="center" style="padding:28px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;font-family:Helvetica,Arial,sans-serif">'
        . '<tr><td style="background:' . $navy . ';border-radius:14px 14px 0 0;padding:26px 32px;text-align:center">'
        . '<span style="font-family:Georgia,\'Times New Roman\',serif;font-size:24px;letter-spacing:7px;color:' . $cream . '">KEEPNEW</span>'
        . '<div style="width:40px;height:3px;background:' . $rose . ';margin:12px auto 0;border-radius:2px"></div></td></tr>'
        . '<tr><td style="background:#ffffff;padding:32px 32px 18px;border-left:1px solid ' . $border . ';border-right:1px solid ' . $border . ';color:' . $navy . ';font-size:15px;line-height:1.65">' . $content . '</td></tr>'
        . '<tr><td style="background:#ffffff;border:1px solid ' . $border . ';border-top:0;border-radius:0 0 14px 14px;padding:0 32px 26px">'
        . '<p style="margin:0;padding-top:16px;border-top:1px solid ' . $border . ';font-size:12px;line-height:1.6;color:' . $muted . ';text-align:center">' . $foot . '</p></td></tr>'
        . '</table></td></tr></table></body></html>';

    return array('subject' => $subject, 'html' => $page, 'text' => trim(preg_replace("/\n{3,}/", "\n\n", $text)));
}

/** Valeurs d'exemple pour l'aperçu et l'e-mail de test dans l'admin. */
function knRugMailDemo(string $mode = 'home'): array
{
    if ($mode === 'atelier') {
        return array('prenom' => 'Marie', 'nom' => 'Marie Dupont', 'rugs' => array(array('200 × 290 cm (5,80 m²)', '144 €'), array("Dépôt et retrait à l'atelier", '−20 €')),
            'total' => '124 €', 'passage' => 'Lundi 21 décembre 2026, 10 h – 11 h 30', 'adresse' => '',
            'telephone' => '0470 12 34 56', 'remarques' => 'Tapis en laine, une tache de café', 'mode' => 'atelier');
    }
    return array('prenom' => 'Marie', 'nom' => 'Marie Dupont', 'rugs' => array(array('200 × 290 cm (5,80 m²)', '144 €'), array('60 × 100 cm (0,60 m²)', '39 €')),
        'total' => '183 €', 'passage' => 'Jeudi 17 décembre 2026, 12 h – 16 h', 'adresse' => 'Rue de la Station 12, 4600 Visé',
        'telephone' => '0470 12 34 56', 'remarques' => 'Tapis en laine, une tache de café', 'mode' => 'home');
}

function knRugLines(string $txt): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $txt)), 'strlen'));
}

}
