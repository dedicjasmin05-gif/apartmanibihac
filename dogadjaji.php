<?php
/**
 * Kalendar događaja u Bihaću i USK (bs/en/de) s Event schemom za Google („Događaji u Bihaću“).
 * - Podaci: seo/dogadjaji.json (samo potvrđeni događaji s izvorom); prikazuju se oni koji još nisu završili.
 * - Stranice: /dogadjaji-bihac/, /en/events-bihac/, /de/veranstaltungen-bihac/ (stvaraju se same), hreflang između njih.
 * - [abu_dogadjaji lang="bs" broj="0"] može se staviti i na druge stranice.
 * Povrat: ukloniti require_once u apartmani-upiti.php (stranice ostaju kao obične stranice).
 */
if (!defined('ABSPATH')) { exit; }

function abu_dg_putevi() { return array('bs' => 'dogadjaji-bihac', 'en' => 'en/events-bihac', 'de' => 'de/veranstaltungen-bihac'); }

function abu_dg_t($l) {
    $t = array(
        'bs' => array('naslov' => 'Događaji u Bihaću: festivali, koncerti i manifestacije', 'h1' => 'Događaji u Bihaću i Unsko-sanskom kantonu',
            'meta' => 'Kalendar događaja u Bihaću i okolini: festivali, koncerti, Winter Park, ljetne manifestacije uz Unu. Provjereni datumi, mjesto i smještaj u blizini.',
            'uvod' => 'Spisak potvrđenih događaja u Bihaću i okolini, s datumom, mjestom i izvorom. Kalendar dopunjavamo čim organizatori objave nove datume.',
            'kad' => 'Kada', 'gdje' => 'Gdje', 'izvor' => 'Izvor', 'vise' => 'Više', 'nema' => 'Trenutno nema potvrđenih događaja u kalendaru. Pogledajte naše vodiče i novosti.',
            'smjestaj' => 'Dolazite na događaj? Smještaj u Bihaću i uz Unu od 25 € po noći za cijeli objekt, plaćanje gotovinom po dolasku: ', 'smj_link' => 'smjestaj-bihac', 'smj_t' => 'pogledajte smještaj'),
        'en' => array('naslov' => 'Events in Bihać: festivals, concerts and fairs', 'h1' => 'Events in Bihać and the Una-Sana Canton',
            'meta' => 'Events calendar for Bihać and the area: festivals, concerts, Winter Park and summer events on the Una river. Confirmed dates, venue and places to stay nearby.',
            'uvod' => 'Confirmed events in Bihać and the surrounding area, with date, venue and source. We add new dates as soon as organisers announce them.',
            'kad' => 'When', 'gdje' => 'Where', 'izvor' => 'Source', 'vise' => 'More', 'nema' => 'There are no confirmed events in the calendar right now. See our guides and news.',
            'smjestaj' => 'Coming for an event? Places to stay in Bihać and on the Una from €25 a night for the whole property, cash on arrival: ', 'smj_link' => 'en/accommodation-bihac', 'smj_t' => 'see accommodation'),
        'de' => array('naslov' => 'Veranstaltungen in Bihać: Festivals und Konzerte', 'h1' => 'Veranstaltungen in Bihać und im Una-Sana-Kanton',
            'meta' => 'Veranstaltungskalender für Bihać und Umgebung: Festivals, Konzerte, Winter Park und Sommerevents an der Una. Bestätigte Termine, Ort und Unterkünfte in der Nähe.',
            'uvod' => 'Bestätigte Veranstaltungen in Bihać und Umgebung mit Datum, Ort und Quelle. Neue Termine tragen wir ein, sobald die Veranstalter sie bekanntgeben.',
            'kad' => 'Wann', 'gdje' => 'Wo', 'izvor' => 'Quelle', 'vise' => 'Mehr', 'nema' => 'Derzeit sind keine bestätigten Veranstaltungen eingetragen. Sehen Sie sich unsere Reiseführer und Nachrichten an.',
            'smjestaj' => 'Sie kommen zu einer Veranstaltung? Unterkünfte in Bihać und an der Una ab 25 € pro Nacht für die ganze Unterkunft, Barzahlung bei Ankunft: ', 'smj_link' => 'de/unterkunft-bihac', 'smj_t' => 'Unterkünfte ansehen'),
    );
    return $t[$l];
}

/** Potvrđeni događaji koji još nisu završili (po datumu kraja ili početka), sortirani po početku. */
function abu_dg_lista() {
    static $c = null;
    if ($c !== null) { return $c; }
    $f = __DIR__ . '/seo/dogadjaji.json';
    $d = is_readable($f) ? json_decode((string) file_get_contents($f), true) : array();
    $danas = current_time('Y-m-d');
    $c = array_values(array_filter((array) $d, function ($e) use ($danas) {
        return is_array($e) && !empty($e['pocetak']) && !empty($e['bs']['naziv']) && (!empty($e['kraj']) ? $e['kraj'] : $e['pocetak']) >= $danas;
    }));
    usort($c, function ($a, $b) { return strcmp($a['pocetak'], $b['pocetak']); });
    return $c;
}

function abu_dg_mjesto($e) {
    $m = trim((string) ($e['mjesto'] ?? '')); $g = trim((string) ($e['grad'] ?? 'Bihać'));
    return ($m === '' ? $g : (mb_stripos($m, $g) !== false ? $m : $m . ', ' . $g));
}

function abu_dg_datum($e, $l) {
    $f = function ($d) use ($l) { $t = strtotime($d); return $l === 'en' ? date('j M Y', $t) : date('j. n. Y.', $t); };
    $s = $f($e['pocetak']);
    if (!empty($e['kraj']) && $e['kraj'] !== $e['pocetak']) { $s .= ' – ' . $f($e['kraj']); }
    if (!empty($e['vrijeme'])) { $s .= ', ' . $e['vrijeme']; }
    return $s;
}

/** Event schema za jedan događaj. */
function abu_dg_schema($e, $l) {
    $x = isset($e[$l]['naziv']) ? $e[$l] : $e['bs'];
    $start = $e['pocetak'] . (!empty($e['vrijeme']) ? 'T' . $e['vrijeme'] . ':00+01:00' : '');
    $d = array('@context' => 'https://schema.org', '@type' => 'Event', 'name' => $x['naziv'], 'startDate' => $start,
        'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'location' => array('@type' => 'Place', 'name' => abu_dg_mjesto($e),
            'address' => array('@type' => 'PostalAddress', 'addressLocality' => $e['grad'] ?? 'Bihać', 'addressCountry' => 'BA')),
        'inLanguage' => $l);
    if (!empty($e['kraj'])) { $d['endDate'] = $e['kraj']; }
    if (!empty($x['opis'])) { $d['description'] = $x['opis']; }
    if (!empty($e['izvor'])) { $d['url'] = $e['izvor']; }
    $img = function_exists('ab_hero_slike') ? ab_hero_slike() : array();
    if ($img) { $d['image'] = $img[0]['src']; }
    return $d;
}

add_shortcode('abu_dogadjaji', function ($a) {
    $a = shortcode_atts(array('lang' => 'bs', 'broj' => 0), $a);
    $l = in_array($a['lang'], array('bs', 'en', 'de'), true) ? $a['lang'] : 'bs';
    $T = abu_dg_t($l);
    $lista = abu_dg_lista();
    if ((int) $a['broj'] > 0) { $lista = array_slice($lista, 0, (int) $a['broj']); }
    if (!$lista) { return '<p>' . esc_html($T['nema']) . '</p>'; }
    $h = '<div class="abu-dogadjaji">';
    $sch = array();
    foreach ($lista as $e) {
        $x = isset($e[$l]['naziv']) ? $e[$l] : $e['bs'];
        $h .= '<div class="abu-dg" style="border-top:1px solid rgba(0,0,0,.12);padding:14px 0"><h3 style="margin:0 0 6px">' . esc_html($x['naziv']) . '</h3>'
            . '<p style="margin:0 0 6px"><strong>' . esc_html($T['kad']) . ':</strong> ' . esc_html(abu_dg_datum($e, $l)) . ' · <strong>' . esc_html($T['gdje']) . ':</strong> ' . esc_html(abu_dg_mjesto($e)) . '</p>'
            . (!empty($x['opis']) ? '<p style="margin:0 0 6px">' . esc_html($x['opis']) . '</p>' : '')
            . '<p style="margin:0"><small>' . (!empty($e['link']) ? '<a href="' . esc_url($e['link']) . '">' . esc_html($T['vise']) . '</a> · ' : '')
            . (!empty($e['izvor']) ? esc_html($T['izvor']) . ': <a href="' . esc_url($e['izvor']) . '" target="_blank" rel="noopener">' . esc_html(wp_parse_url($e['izvor'], PHP_URL_HOST)) . '</a>' : '') . '</small></p></div>';
        $sch[] = abu_dg_schema($e, $l);
    }
    $h .= '</div>';
    foreach ($sch as $s) { $h .= '<script type="application/ld+json">' . wp_json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>'; }
    return $h;
});

/** Stranice kalendara na tri jezika (stvori ako ne postoje; osvježi naslov/opis kad se promijeni verzija dodatka). */
add_action('init', function () {
    $ver = ABU_VER . '|dg1';
    if (get_option('abu_dg_ver') === $ver || get_transient('abu_dg_lock')) { return; }
    set_transient('abu_dg_lock', 1, 120);
    foreach (abu_dg_putevi() as $l => $put) {
        $T = abu_dg_t($l);
        $dij = explode('/', $put); $slug = array_pop($dij);
        $rod = $dij ? get_page_by_path(implode('/', $dij)) : null;
        if ($dij && !$rod) { continue; }
        $p = get_page_by_path($put);
        $T2 = abu_dg_t($l);
        $html = '<p class="lead">' . esc_html($T['uvod']) . '</p>' . "\n" . '[abu_dogadjaji lang="' . $l . '"]' . "\n"
            . '<p>' . esc_html($T['smjestaj']) . '<a href="' . esc_url(home_url('/' . $T2['smj_link'] . '/')) . '">' . esc_html($T['smj_t']) . '</a>.</p>';
        $pd = array('post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $rod ? $rod->ID : 0, 'post_name' => $slug,
            'post_title' => $T['h1'], 'post_excerpt' => $T['meta'], 'post_content' => $html);
        if ($p) { $pd['ID'] = $p->ID; wp_update_post($pd); $id = $p->ID; } else { $id = wp_insert_post($pd); }
        if ($id && !is_wp_error($id)) { update_post_meta($id, '_abu_dg_lang', $l); }
    }
    update_option('abu_dg_ver', $ver);
    delete_transient('abu_dg_lock');
}, 47);

/** hreflang između tri stranice kalendara; naslov stranice (title) za SEO. */
add_action('wp_head', function () {
    if (!is_page()) { return; }
    $l = get_post_meta(get_queried_object_id(), '_abu_dg_lang', true);
    if (!$l) { return; }
    foreach (abu_dg_putevi() as $j => $put) {
        $p = get_page_by_path($put);
        if ($p && $p->post_status === 'publish') {
            echo '<link rel="alternate" hreflang="' . esc_attr($j) . '" href="' . esc_url(get_permalink($p)) . '">' . "\n";
            if ($j === 'bs') { echo '<link rel="alternate" hreflang="x-default" href="' . esc_url(get_permalink($p)) . '">' . "\n"; }
        }
    }
}, 4);
add_filter('document_title_parts', function ($t) {
    if (!is_page()) { return $t; }
    $l = get_post_meta(get_queried_object_id(), '_abu_dg_lang', true);
    if ($l) { $T = abu_dg_t($l); $t = array('title' => $T['naslov']); }
    return $t;
}, 20);

/** Stranice kalendara se mijenjaju s datumom: cache 6 h. */
add_action('template_redirect', function () {
    if (is_page() && get_post_meta(get_queried_object_id(), '_abu_dg_lang', true)) { do_action('litespeed_control_set_ttl', 21600); }
}, 3);

/** llms.txt */
add_filter('abu_llms_dodatak', function ($o) {
    $lista = abu_dg_lista();
    $p = get_page_by_path('dogadjaji-bihac');
    if (!$p) { return $o; }
    $o .= "\n## Događaji u Bihaću\n- [Kalendar događaja](" . get_permalink($p) . "): potvrđeni festivali i manifestacije s datumima\n";
    foreach (array_slice($lista, 0, 10) as $e) { $o .= '- ' . $e['bs']['naziv'] . ' (' . abu_dg_datum($e, 'bs') . ', ' . abu_dg_mjesto($e) . ')' . "\n"; }
    return $o;
});
