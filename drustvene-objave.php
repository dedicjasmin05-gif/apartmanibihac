<?php
/**
 * Objave na Facebook stranicu i Instagram (Meta Graph API).
 * - Upiti → Društvene mreže: ID stranice, token stranice, Instagram Business ID, uključivanje automatike,
 *   popis članaka sa stanjem objave, gumbi "Objavi na Facebook/Instagram" i gotovi tekstovi za ručno kopiranje.
 * - Kad je automatika uključena, svaki NOVI članak objavljen nakon uključivanja ide na FB i IG 10 minuta nakon objave,
 *   a uz uključene storyje i kao story na FB stranicu i IG (grafika 1080×1920; story nema link, link je u običnoj objavi).
 * - Token se čuva u bazi (opcija abu_meta), nikad u kodu ni u gitu.
 * Bez tokena modul samo priprema tekstove. Povrat: ukloniti require_once u apartmani-upiti.php.
 */
if (!defined('ABSPATH')) { exit; }

define('ABU_GRAPH', 'https://graph.facebook.com/v22.0/');
if (!defined('ABU_DR_RAZMAK')) { define('ABU_DR_RAZMAK', 5400); } // razmak između automatskih objava na mreže
if (!defined('ABU_DR_DNEVNO')) { define('ABU_DR_DNEVNO', 5); }                  // najviše automatskih objava dnevno

function abu_meta_opt($k = null) {
    $o = wp_parse_args((array) get_option('abu_meta', array()), array('page_id' => '', 'token' => '', 'ig_id' => '', 'auto' => 0, 'story' => 1, 'od' => '', 'ads_token' => '', 'ads_racun' => ''));
    return $k === null ? $o : $o[$k];
}

/** Tekst objave: iz članka (meta _abu_fb_tekst / _abu_ig_tekst) ili složen iz naslova i sažetka. */
function abu_dr_tekst($id, $mreza) {
    $t = trim((string) get_post_meta($id, $mreza === 'ig' ? '_abu_ig_tekst' : '_abu_fb_tekst', true));
    if ($t === '') {
        $izvod = has_excerpt($id) ? get_the_excerpt($id) : wp_trim_words(wp_strip_all_tags(strip_shortcodes(get_post_field('post_content', $id))), 30, '…');
        $t = get_the_title($id) . "\n\n" . wp_strip_all_tags($izvod) . "\n\n" . ($mreza === 'ig' ? '#Bihać #Una #rijekaUna #BiH #BosnaiHercegovina #apartmani #vikendice' : '#Bihać #Una #BiH');
        if ($mreza === 'ig') { $t .= "\n\nViše na apartmanibihac.com"; }
    }
    // Objave o smještaju: broj telefona na vrhu teksta, iznad vijesti (vijesti i vodiči bez broja; na slici nikad).
    if (function_exists('abu_je_smjestaj') && abu_je_smjestaj($id) && strpos(preg_replace('/\s+/', '', $t), '61591320') === false) {
        $t = "📞 +387 61 591 320 (poziv, WhatsApp, Viber)\n\n" . $t;
    }
    return $t;
}

/** Slika za Instagram: originalna JPG istaknuta slika (Instagram ne prima WebP). */
function abu_dr_slika($id) {
    if (function_exists('abu_grafika') && ($g = abu_grafika($id, 'ig'))) { return $g; } // grafika s logom (grafike.php)
    $att = get_post_thumbnail_id($id);
    if (!$att) { return ''; }
    $u = wp_get_attachment_image_url($att, 'large');
    return $u ? $u : (string) wp_get_attachment_url($att);
}

/** Instagram: pričekaj da kontejner bude spreman (status FINISHED) prije media_publish – inače „Media ID is not available“. */
function abu_dr_ig_cekaj($cid, $token, $puta = 12) {
    for ($i = 0; $i < $puta; $i++) {
        $r = wp_remote_get(ABU_GRAPH . rawurlencode($cid) . '?fields=status_code&access_token=' . rawurlencode($token), array('timeout' => 20));
        $j = is_wp_error($r) ? array() : json_decode((string) wp_remote_retrieve_body($r), true);
        $st = (string) ($j['status_code'] ?? '');
        if ($st === 'FINISHED') { return ''; }
        if ($st === 'ERROR' || $st === 'EXPIRED') { return 'Instagram kontejner: ' . $st; }
        sleep(5);
    }
    return 'Instagram kontejner nije spreman nakon 60 s';
}

function abu_dr_graph($put, $polja) {
    $r = wp_remote_post(ABU_GRAPH . $put, array('timeout' => 30, 'body' => $polja));
    if (is_wp_error($r)) { return array(null, $r->get_error_message()); }
    $j = json_decode((string) wp_remote_retrieve_body($r), true);
    if (!empty($j['error'])) { return array(null, (string) ($j['error']['message'] ?? 'greška')); }
    return array($j, '');
}

/** Link članka za Facebook s oznakom kampanje fb-ID, da se u Mjerenju vide dolasci, kontakti i upiti s te objave (i njenog boosta). */
function abu_dr_link($id) {
    return add_query_arg(array('utm_source' => 'facebook', 'utm_medium' => 'social', 'utm_campaign' => 'fb-' . (int) $id), get_permalink($id));
}

/** Objavi jedan članak na odabranu mrežu; sprema ID objave ili grešku u meta polja. */
function abu_dr_objavi_jedan($id, $mreza) {
    $o = abu_meta_opt();
    if (!$o['token']) { return 'Nema tokena.'; }
    $link = abu_dr_link($id);
    if ($mreza === 'fb') {
        if (!$o['page_id']) { return 'Nema ID-a Facebook stranice.'; }
        if (get_post_meta($id, '_abu_fb_id', true)) { return 'Već objavljeno na Facebooku.'; }
        list($j, $e) = abu_dr_graph(rawurlencode($o['page_id']) . '/feed', array('message' => abu_dr_tekst($id, 'fb'), 'link' => $link, 'access_token' => $o['token']));
        if ($e) { update_post_meta($id, '_abu_fb_greska', $e); return 'Facebook: ' . $e; }
        update_post_meta($id, '_abu_fb_id', $j['id'] ?? '1'); delete_post_meta($id, '_abu_fb_greska');
        return 'Objavljeno na Facebooku.';
    }
    if (!$o['ig_id']) { return 'Nema Instagram Business ID-a.'; }
    if (get_post_meta($id, '_abu_ig_id', true)) { return 'Već objavljeno na Instagramu.'; }
    $img = abu_dr_slika($id);
    if (!$img) { update_post_meta($id, '_abu_ig_greska', 'Članak nema istaknutu sliku.'); return 'Instagram: članak nema istaknutu sliku.'; }
    list($j, $e) = abu_dr_graph(rawurlencode($o['ig_id']) . '/media', array('image_url' => $img, 'caption' => abu_dr_tekst($id, 'ig'), 'access_token' => $o['token']));
    if (!$e) { $e = abu_dr_ig_cekaj($j['id'] ?? '', $o['token']); }
    if (!$e) { list($j, $e) = abu_dr_graph(rawurlencode($o['ig_id']) . '/media_publish', array('creation_id' => $j['id'] ?? '', 'access_token' => $o['token'])); }
    if ($e) { update_post_meta($id, '_abu_ig_greska', $e); return 'Instagram: ' . $e; }
    update_post_meta($id, '_abu_ig_id', $j['id'] ?? '1'); delete_post_meta($id, '_abu_ig_greska');
    return 'Objavljeno na Instagramu.';
}

/** Slika za story: grafika 1080×1920 (grafike.php); ako je nema, ista slika kao za Instagram. */
function abu_dr_story_slika($id) {
    if (function_exists('abu_grafika') && ($g = abu_grafika($id, 'story'))) { return $g; }
    return abu_dr_slika($id);
}

/** Story jednog članka: 'fb' = story na Facebook stranici, 'ig' = Instagram story. ID ili greška u _abu_fbs_* / _abu_igs_*. */
function abu_dr_story_jedan($id, $mreza) {
    $o = abu_meta_opt();
    if (!$o['token']) { return 'Nema tokena.'; }
    $k = $mreza === 'ig' ? 'igs' : 'fbs';
    $ime = $mreza === 'ig' ? 'Instagram story' : 'Facebook story';
    if ($mreza === 'ig' && !$o['ig_id']) { return 'Nema Instagram Business ID-a.'; }
    if ($mreza !== 'ig' && !$o['page_id']) { return 'Nema ID-a Facebook stranice.'; }
    if (get_post_meta($id, '_abu_' . $k . '_id', true)) { return $ime . ': već objavljen.'; }
    $img = abu_dr_story_slika($id);
    if (!$img) { update_post_meta($id, '_abu_' . $k . '_greska', 'Članak nema istaknutu sliku.'); return $ime . ': članak nema istaknutu sliku.'; }
    if ($mreza === 'ig') {
        list($j, $e) = abu_dr_graph(rawurlencode($o['ig_id']) . '/media', array('image_url' => $img, 'media_type' => 'STORIES', 'access_token' => $o['token']));
        if (!$e) { $e = abu_dr_ig_cekaj($j['id'] ?? '', $o['token']); }
    if (!$e) { list($j, $e) = abu_dr_graph(rawurlencode($o['ig_id']) . '/media_publish', array('creation_id' => $j['id'] ?? '', 'access_token' => $o['token'])); }
    } else {
        // Facebook: fotografija se učita neobjavljena (ne pojavljuje se na zidu), zatim se od nje napravi story.
        list($j, $e) = abu_dr_graph(rawurlencode($o['page_id']) . '/photos', array('url' => $img, 'published' => 'false', 'access_token' => $o['token']));
        if (!$e) { list($j, $e) = abu_dr_graph(rawurlencode($o['page_id']) . '/photo_stories', array('photo_id' => $j['id'] ?? '', 'access_token' => $o['token'])); }
        if (!$e && empty($j['success']) && empty($j['post_id']) && empty($j['id'])) { $e = 'story nije potvrđen'; }
    }
    if ($e) { update_post_meta($id, '_abu_' . $k . '_greska', $e); return $ime . ': ' . $e; }
    update_post_meta($id, '_abu_' . $k . '_id', (string) ($j['post_id'] ?? ($j['id'] ?? '1'))); delete_post_meta($id, '_abu_' . $k . '_greska');
    return $ime . ' objavljen.';
}

/** Automatika: novi članak (objavljen nakon uključivanja) → FB i IG nakon 10 minuta. */
add_action('transition_post_status', 'abu_dr_auto_zakazi', 20, 3);
function abu_dr_auto_zakazi($novi, $stari, $post) {
    if ($novi !== 'publish' || $stari === 'publish' || $post->post_type !== 'post') { return; }
    $o = abu_meta_opt();
    if (empty($o['auto']) || !$o['token'] || ($o['od'] && $post->post_date_gmt && strtotime($post->post_date_gmt) < strtotime($o['od']) - DAY_IN_SECONDS)) { return; }
    // Zaštita od rafala (16.11.2026.): članak s datumom starijim od 12 h (uvoz unazad) ne ide automatski na mreže.
    if ($post->post_date_gmt && $post->post_date_gmt !== '0000-00-00 00:00:00' && strtotime($post->post_date_gmt . ' UTC') < time() - 43200) {
        update_post_meta($post->ID, '_abu_auto_preskoceno', 'stari datum'); return;
    }
    // Najviše ABU_DR_DNEVNO automatskih objava dnevno; višak se ne objavljuje automatski (može ručno iz admina).
    $dan = wp_date('Y-m-d'); $br = (array) get_option('abu_meta_dan', array());
    $br = array($dan => (int) ($br[$dan] ?? 0));
    if ($br[$dan] >= ABU_DR_DNEVNO) { update_post_meta($post->ID, '_abu_auto_preskoceno', 'dnevni limit'); return; }
    $br[$dan]++; update_option('abu_meta_dan', $br, false);
    // najmanje 10 minuta nakon objave i ABU_DR_RAZMAK između dvije automatske objave
    $kad = max(time() + 600, (int) get_option('abu_meta_zadnji', 0) + ABU_DR_RAZMAK);
    update_option('abu_meta_zadnji', $kad, false);
    wp_schedule_single_event($kad, 'abu_dr_auto', array((int) $post->ID));
}
add_action('abu_dr_auto', function ($id) {
    abu_dr_objavi_jedan($id, 'fb');
    abu_dr_objavi_jedan($id, 'ig');
    if (abu_meta_opt('story')) { abu_dr_story_jedan($id, 'fb'); abu_dr_story_jedan($id, 'ig'); }
});

/* ---------- Admin ---------- */
add_action('admin_menu', function () {
    add_submenu_page('abu-upiti', 'Društvene mreže', 'Društvene mreže', 'edit_posts', 'abu-drustvene', 'abu_dr_admin');
}, 21);

function abu_dr_admin() {
    $poruka = '';
    if (isset($_POST['abu_meta_spremi']) && current_user_can('manage_options') && check_admin_referer('abu_meta')) {
        $o = abu_meta_opt();
        $novo = array('page_id' => sanitize_text_field(wp_unslash($_POST['page_id'] ?? '')), 'ig_id' => sanitize_text_field(wp_unslash($_POST['ig_id'] ?? '')),
            'auto' => empty($_POST['auto']) ? 0 : 1, 'story' => empty($_POST['story']) ? 0 : 1, 'token' => $o['token'], 'od' => $o['od'],
            'ads_token' => $o['ads_token'], 'ads_racun' => preg_replace('/[^0-9]/', '', (string) wp_unslash($_POST['ads_racun'] ?? '')));
        $at = trim((string) wp_unslash($_POST['ads_token'] ?? ''));
        if ($at !== '') { $novo['ads_token'] = sanitize_text_field($at); }
        if (!empty($_POST['ads_token_brisi'])) { $novo['ads_token'] = ''; }
        $tok = trim((string) wp_unslash($_POST['token'] ?? ''));
        if ($tok !== '') { $novo['token'] = sanitize_text_field($tok); }
        if (!empty($_POST['token_brisi'])) { $novo['token'] = ''; }
        if ($novo['auto'] && !$o['auto']) { $novo['od'] = current_time('mysql', true); }
        update_option('abu_meta', $novo, false);
        $poruka = 'Spremljeno.';
        if ($novo['token'] && $novo['page_id']) {
            $r = wp_remote_get(ABU_GRAPH . rawurlencode($novo['page_id']) . '?fields=name,followers_count&access_token=' . rawurlencode($novo['token']), array('timeout' => 20));
            $jj = is_wp_error($r) ? null : json_decode((string) wp_remote_retrieve_body($r), true);
            $poruka .= !empty($jj['name']) ? ' Facebook stranica: ' . esc_html($jj['name']) . (isset($jj['followers_count']) ? ' (' . number_format_i18n($jj['followers_count']) . ' pratitelja)' : '') . '.' : ' Provjera stranice nije uspjela: ' . esc_html($jj['error']['message'] ?? 'nepoznato') . '.';
        }
        if ($novo['ads_token'] && $novo['ads_racun']) {
            $r = wp_remote_get(ABU_GRAPH . 'act_' . $novo['ads_racun'] . '?fields=name,account_status,currency&access_token=' . rawurlencode($novo['ads_token']), array('timeout' => 20));
            $ja = is_wp_error($r) ? null : json_decode((string) wp_remote_retrieve_body($r), true);
            $poruka .= !empty($ja['name']) ? ' Reklamni račun: ' . esc_html($ja['name']) . ' (' . esc_html($ja['currency'] ?? '') . ', status ' . (int) ($ja['account_status'] ?? 0) . ').' : ' Provjera reklamnog računa nije uspjela: ' . esc_html($ja['error']['message'] ?? 'nepoznato') . '.';
        }
    }
    if (isset($_POST['abu_dr_objavi'], $_POST['id'], $_POST['mreza']) && check_admin_referer('abu_dr_objavi')) {
        $mr = sanitize_key(wp_unslash($_POST['mreza']));
        $poruka = in_array($mr, array('fbs', 'igs'), true) ? abu_dr_story_jedan((int) $_POST['id'], $mr === 'igs' ? 'ig' : 'fb') : abu_dr_objavi_jedan((int) $_POST['id'], $mr === 'ig' ? 'ig' : 'fb');
    }
    $o = abu_meta_opt();
    echo '<div class="wrap"><h1>Društvene mreže</h1>';
    if ($poruka) { echo '<div class="notice notice-info"><p>' . esc_html($poruka) . '</p></div>'; }
    echo '<p>Kad su uneseni ID Facebook stranice, token stranice (s pravima <code>pages_manage_posts</code>, <code>pages_read_engagement</code>, <code>instagram_basic</code>, <code>instagram_content_publish</code>) i Instagram Business ID, članci se mogu objaviti jednim klikom, a uz uključenu automatiku svaki novi članak ide na obje mreže 10 minuta nakon objave (uz uključene storyje i kao story na obje mreže). Bez tokena ispod su gotovi tekstovi za kopiranje.</p>';
    if (current_user_can('manage_options')) {
        echo '<form method="post"><table class="form-table">';
        wp_nonce_field('abu_meta');
        echo '<tr><th>ID Facebook stranice</th><td><input class="regular-text" name="page_id" value="' . esc_attr($o['page_id']) . '"></td></tr>';
        echo '<tr><th>Token stranice</th><td><input class="regular-text" type="password" name="token" placeholder="' . ($o['token'] ? 'spremljen (unesite novi za zamjenu)' : '') . '" autocomplete="off"> ' . ($o['token'] ? '<label><input type="checkbox" name="token_brisi" value="1"> obriši</label>' : '') . '</td></tr>';
        echo '<tr><th>Instagram Business ID</th><td><input class="regular-text" name="ig_id" value="' . esc_attr($o['ig_id']) . '"></td></tr>';
        echo '<tr><th>Token za reklame (boost)</th><td><input class="regular-text" type="password" name="ads_token" placeholder="' . ($o['ads_token'] ? 'spremljen (unesite novi za zamjenu)' : 'token sistemskog korisnika s ads_management') . '" autocomplete="off"> ' . ($o['ads_token'] ? '<label><input type="checkbox" name="ads_token_brisi" value="1"> obriši</label>' : '') . '</td></tr>';
        echo '<tr><th>ID reklamnog računa</th><td><input class="regular-text" name="ads_racun" value="' . esc_attr($o['ads_racun']) . '" placeholder="samo brojevi, bez act_"></td></tr>';
        echo '<tr><th>Automatika</th><td><label><input type="checkbox" name="auto" value="1"' . checked($o['auto'], 1, false) . '> novi članci automatski na Facebook i Instagram</label>' . ($o['od'] ? ' <small>(uključeno od ' . esc_html($o['od']) . ' UTC)</small>' : '') . '</td></tr>';
        echo '<tr><th>Storyji</th><td><label><input type="checkbox" name="story" value="1"' . checked($o['story'], 1, false) . '> uz automatsku objavu i story na Facebook stranici i Instagramu</label> <small>(slika 1080×1920 s naslovom; story nema link)</small></td></tr>';
        echo '</table><p><button class="button button-primary" name="abu_meta_spremi" value="1">Spremi</button></p></form>';
    }
    echo '<h2>Članci</h2><table class="widefat striped"><thead><tr><th>Članak</th><th>Facebook</th><th>Instagram</th><th>Story (FB / IG)</th><th>Tekst za kopiranje (Facebook)</th></tr></thead><tbody>';
    foreach (get_posts(array('post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 40)) as $p) {
        $st = function ($m) use ($p, $o) {
            $id = get_post_meta($p->ID, '_abu_' . $m . '_id', true);
            if ($id) { return '✓ objavljeno'; }
            $g = get_post_meta($p->ID, '_abu_' . $m . '_greska', true);
            $b = $o['token'] ? '<form method="post" style="display:inline">' . wp_nonce_field('abu_dr_objavi', '_wpnonce', true, false) . '<input type="hidden" name="id" value="' . (int) $p->ID . '"><input type="hidden" name="mreza" value="' . $m . '"><button class="button" name="abu_dr_objavi" value="1">Objavi</button></form>' : '—';
            return ($g ? '<span style="color:#b32d2e">' . esc_html($g) . '</span><br>' : '') . $b;
        };
        echo '<tr><td><a href="' . esc_url(get_permalink($p)) . '" target="_blank">' . esc_html($p->post_title) . '</a><br><small>' . esc_html(get_the_date('', $p)) . '</small></td><td>' . $st('fb') . '</td><td>' . $st('ig') . '</td><td>FB: ' . $st('fbs') . '<br>IG: ' . $st('igs') . '</td>'
            . '<td><textarea readonly rows="4" style="width:100%" onclick="this.select()">' . esc_textarea(abu_dr_tekst($p->ID, 'fb') . "\n\n" . abu_dr_link($p->ID)) . '</textarea></td></tr>';
    }
    echo '</tbody></table></div>';
}

/** Samopopravka: jednom dnevno ponovi Instagram objavu za članke iz zadnja 3 dana kojima je IG pao (npr. timeout), najviše 2. */
add_action('init', function () {
    if (!wp_next_scheduled('abu_dr_popravi')) { wp_schedule_event(time() + 3600, 'daily', 'abu_dr_popravi'); }
});
add_action('abu_dr_popravi', function () {
    $o = abu_meta_opt();
    if (empty($o['auto']) || !$o['token'] || !$o['ig_id']) { return; }
    $n = 0;
    foreach (get_posts(array('post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 15, 'date_query' => array(array('after' => '3 days ago')))) as $p) {
        if ($n >= 2) { break; }
        if (get_post_meta($p->ID, '_abu_ig_id', true) || !get_post_meta($p->ID, '_abu_ig_greska', true)) { continue; }
        $pok = (int) get_post_meta($p->ID, '_abu_ig_pokusaji', true);
        if ($pok >= 2) { continue; }
        update_post_meta($p->ID, '_abu_ig_pokusaji', $pok + 1);
        abu_dr_objavi_jedan($p->ID, 'ig');
        $n++;
    }
});
