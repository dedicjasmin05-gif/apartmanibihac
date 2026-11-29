<?php
/**
 * Plugin Name: ABU – STOP mailovi gostima (Jasmin 29.11.2026.)
 * Description: Dok Jasmin ne odobri, sajt NE šalje nijedan mail gostima ni vlasnicima. Svaki takav mail se preusmjerava samo adminu (apartmaniubihacu@gmail.com) s oznakom BLOKIRANO. Za ponovno uključivanje obrisati ovu datoteku (samo uz Jasminovo odobrenje).
 */
if (!defined('ABSPATH')) { exit; }
add_filter('pre_wp_mail', function ($null, $atts) {
    $admin = 'apartmaniubihacu@gmail.com';
    $dozvoljeni = '/^apartmaniubihacu(\+[^@]*)?@gmail\.com$/i';
    $to = $atts['to'];
    if (!is_array($to)) { $to = preg_split('/\s*,\s*/', (string) $to); }
    $vani = array();
    foreach ($to as $t) {
        $e = trim($t);
        if (preg_match('/<([^>]+)>/', $e, $m)) { $e = $m[1]; }
        if ($e !== '' && !preg_match($dozvoljeni, $e)) { $vani[] = $e; }
    }
    if (!$vani) { return $null; } // samo admin – normalno šalji
    // nešto ide van: NE šalji vani, nego adminu s oznakom
    static $u_tijeku = false;
    if ($u_tijeku) { return false; }
    $u_tijeku = true;
    $subj = '[BLOKIRANO – nije poslano: ' . implode(', ', $vani) . '] ' . $atts['subject'];
    $body = "Ova poruka NIJE poslana primatelju (" . implode(', ', $vani) . ").\nSlanje gostima i vlasnicima je isključeno dok Jasmin ne odobri.\n\n----- izvorna poruka -----\n" . (is_string($atts['message']) ? $atts['message'] : '');
    wp_mail($admin, $subj, $body, $atts['headers']);
    $u_tijeku = false;
    @file_put_contents(WP_CONTENT_DIR . '/abu-gosti-stop.log', gmdate('Y-m-d H:i:s') . ' BLOK ' . implode(',', $vani) . ' | ' . $atts['subject'] . "\n", FILE_APPEND);
    return false;
}, 1, 2);
