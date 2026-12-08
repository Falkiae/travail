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
        'slots'     => array(
            array('label' => '8 h – 12 h',  'days' => array()),
            array('label' => '12 h – 16 h', 'days' => array()),
            array('label' => '16 h – 19 h', 'days' => array()),
        ),
        'txt'       => array(
            'included'   => "Enlèvement et retour à domicile\nDépoussiérage intégral\nLavage à plat recto-verso\nBrossage manuel\nTraitement bactéricide - désinfection\nEmballage pour le transport",
            'reserves'   => "Le plastique d'emballage n'est pas adapté à la conservation de votre tapis : déballez-le au maximum 3 semaines après le traitement.\nPas de garantie de résultat pour les taches d'urine, de café ou de vin.",
            'degressive' => 'Plus votre tapis est grand, moins le m² est cher : de 27 €/m² à moins de 19 €/m² pour les grands formats.',
            'engagement' => "Je m'engage à être présent lors de l'enlèvement et de la remise de mon tapis. En cas d'absence, des frais de déplacement seront facturés, conformément aux conditions générales.",
            'cgv_url'    => '/conditions-generales',
            'return'     => "La date de retour est convenue avec vous lors de l'enlèvement.",
            'cta'        => "Demander l'enlèvement de mon tapis",
            'success'    => "Merci ! Votre demande d'enlèvement est bien reçue. Nous vous contactons rapidement pour confirmer le passage.",
            // E-mail de confirmation envoyé au client
            'mail_enabled' => '1',
            'mail_subject' => "Votre demande d'enlèvement de tapis est bien reçue",
            'mail_body'    => "Bonjour {prenom},\n\nMerci pour votre confiance ! Nous avons bien reçu votre demande de nettoyage de tapis.\n\nRécapitulatif :\n{tapis}\nTotal TVAC : {total}\n\nEnlèvement souhaité : {passage}\nAdresse : {adresse}\n\nNous vous contactons rapidement pour confirmer ce passage.\n\nRappel : votre présence est requise lors de l'enlèvement et de la remise du tapis. En cas d'absence, des frais de déplacement seront facturés, conformément à nos conditions générales.\n\nBon à savoir :\n- Le plastique d'emballage n'est pas adapté à la conservation de votre tapis : déballez-le au maximum 3 semaines après le traitement.\n- Pas de garantie de résultat pour les taches d'urine, de café ou de vin.\n\nUne question ? Répondez simplement à cet e-mail ou appelez-nous au +32 (0)4 55 13 84 19.\n\nÀ bientôt,\nL'équipe Keepnew",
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

    $c['txt'] = array();
    foreach ($def['txt'] as $k => $v) {
        $c['txt'][$k] = isset($in['txt'][$k]) && trim((string) $in['txt'][$k]) !== '' ? knRugStr($in['txt'][$k], $k === 'mail_body' ? 5000 : 1200) : $v;
    }
    $c['txt']['mail_enabled'] = $c['txt']['mail_enabled'] === '0' ? '0' : '1';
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
    return $cache = ($cfg !== null ? $cfg : knRugNormalize(knRugDefaultConfig()));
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
function knRugQuote(array $cfg, array $rugs): array
{
    $lines = array(); $sum = 0; $m2 = 0.0;
    foreach ($rugs as $r) {
        $l = isset($r[0]) ? (int) $r[0] : 0; $w = isset($r[1]) ? (int) $r[1] : 0;
        if ($l < 20 || $w < 20 || $l > 2000 || $w > 2000) { $lines[] = 0; continue; }
        $p = knRugPrice($cfg, $l, $w);
        $lines[] = $p; $sum += $p; $m2 += $l * $w / 10000;
    }
    $total = $sum > 0 ? (int) max($sum, (int) round((float) $cfg['min_order'])) : 0;
    return array('lines' => $lines, 'sum' => $sum, 'total' => $total, 'm2' => round($m2, 2), 'min_applied' => $sum > 0 && $sum < (float) $cfg['min_order']);
}

/** Prochaines dates de passage : [['date' => 'AAAA-MM-JJ', 'dow' => 1-7, 'slots' => [libellés]], …] */
function knRugDates(array $cfg, ?int $now = null): array
{
    $now = $now === null ? time() : $now;
    $out = array();
    $day = strtotime(date('Y-m-d', $now) . ' 00:00:00') + 86400 * max(0, (int) $cfg['lead_days']);
    for ($i = 0; $i < 120 && count($out) < (int) $cfg['count']; $i++, $day += 86400) {
        $dow = (int) date('N', $day); $ymd = date('Y-m-d', $day);
        if (!in_array($dow, $cfg['days'], true) || in_array($ymd, $cfg['blocked'], true)) continue;
        $slots = array();
        foreach ($cfg['slots'] as $s) if (!$s['days'] || in_array($dow, $s['days'], true)) $slots[] = $s['label'];
        if (!$slots) continue;
        $out[] = array('date' => $ymd, 'dow' => $dow, 'slots' => $slots);
    }
    return $out;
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

function knRugLines(string $txt): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $txt)), 'strlen'));
}

}
