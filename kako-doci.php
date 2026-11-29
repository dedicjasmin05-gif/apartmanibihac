<?php
/**
 * „Kako doći autom“ – animirana karta rute (29.11.2026., Jasmin).
 * - [abu_kako_doci] na naslovnici (bs/en/de): Zagreb, Split, Sarajevo → centar Bihaća.
 * - Na stranici objekta (bs i en/de verzija), ako objekt ima polje „Koordinate“: Zagreb, Sarajevo, Cazin → do objekta,
 *   na kraju karta se približi zadnjim kilometrima do kuće.
 * Rute: OSRM (OpenStreetMap), računa server jednom i pamti u opciji abu_kd_rute (bez vanjskih skripti i pločica karte).
 * Granice država: sadrzaj/karta-granice.json (Natural Earth, pojednostavljeno).
 */
if (!defined('ABSPATH')) { exit; }

function abu_kd_t($l) {
    $t = array(
        'bs' => array('h' => 'Kako doći do Bihaća autom', 'hO' => 'Kako doći do objekta %s', 'lead' => 'Odaberite odakle dolazite: ruta, mjesta usput, granica, kilometri i vrijeme vožnje.',
            'od' => 'od ukupno', 'voz' => 'vožnje, bez pauza', 'pol' => 'polazak', 'oko' => 'oko %d km', 'gr' => 'Granični prijelaz Izačić (HR/BiH)', 'grE' => 'pasoš ili lična karta; u sezoni moguće čekanje',
            'cilj' => 'stigli ste, dobrodošli', 'opet' => 'Vozi ponovo', 'gm' => 'Otvori u Google Maps', 'izvor' => 'Ruta i vrijeme: OpenStreetMap (OSRM), bez gužvi na granici. Karta © OpenStreetMap suradnici.', 'granica' => 'Izačić (granica)', 'hr' => 'HRVATSKA', 'ba' => 'BOSNA I HERCEGOVINA', 'odakle' => 'Odakle dolazite', 'h1r' => 'Karta rute: %s – %s', 'lead1' => 'Auto vozi cijelu rutu: mjesta usput, granica, kilometri i vrijeme vožnje.', 'si' => 'SLOVENIJA', 'at' => 'AUSTRIJA', 'de' => 'NJEMAČKA'),
        'en' => array('h' => 'How to get to Bihać by car', 'hO' => 'How to get to %s', 'lead' => 'Choose where you are coming from: route, places on the way, border, distance and driving time.',
            'od' => 'of', 'voz' => 'driving, without breaks', 'pol' => 'start', 'oko' => 'about %d km', 'gr' => 'Izačić border crossing (HR/BiH)', 'grE' => 'passport or ID card; queues possible in summer',
            'cilj' => 'you have arrived, welcome', 'opet' => 'Drive again', 'gm' => 'Open in Google Maps', 'izvor' => 'Route and time: OpenStreetMap (OSRM), border waiting not included. Map © OpenStreetMap contributors.', 'granica' => 'Izačić (border)', 'hr' => 'CROATIA', 'ba' => 'BOSNIA AND HERZEGOVINA', 'odakle' => 'Where are you coming from', 'h1r' => 'Route map: %s – %s', 'lead1' => 'Watch the whole drive: places on the way, border, distance and driving time.', 'si' => 'SLOVENIA', 'at' => 'AUSTRIA', 'de' => 'GERMANY'),
        'de' => array('h' => 'Anreise nach Bihać mit dem Auto', 'hO' => 'Anreise zu %s', 'lead' => 'Wählen Sie Ihren Startort: Route, Orte unterwegs, Grenze, Kilometer und Fahrzeit.',
            'od' => 'von', 'voz' => 'Fahrzeit, ohne Pausen', 'pol' => 'Start', 'oko' => 'ca. %d km', 'gr' => 'Grenzübergang Izačić (HR/BiH)', 'grE' => 'Reisepass oder Personalausweis; im Sommer Wartezeiten möglich',
            'cilj' => 'Sie sind angekommen, willkommen', 'opet' => 'Nochmal fahren', 'gm' => 'In Google Maps öffnen', 'izvor' => 'Route und Zeit: OpenStreetMap (OSRM), ohne Wartezeit an der Grenze. Karte © OpenStreetMap-Mitwirkende.', 'granica' => 'Izačić (Grenze)', 'hr' => 'KROATIEN', 'ba' => 'BOSNIEN UND HERZEGOWINA', 'odakle' => 'Woher kommen Sie', 'h1r' => 'Routenkarte: %s – %s', 'lead1' => 'Die ganze Fahrt: Orte unterwegs, Grenze, Kilometer und Fahrzeit.', 'si' => 'SLOWENIEN', 'at' => 'ÖSTERREICH', 'de' => 'DEUTSCHLAND'),
    );
    return isset($t[$l]) ? $t[$l] : $t['bs'];
}

function abu_kd_polazista() {
    $p = array(
        'zagreb' => array('Zagreb', 15.9819, 45.8150), 'split' => array('Split', 16.4402, 43.5081), 'sarajevo' => array('Sarajevo', 18.4131, 43.8563),
        'ljubljana' => array('Ljubljana', 14.5058, 46.0569), 'bec' => array('Beč', 16.3738, 48.2082), 'graz' => array('Graz', 15.4395, 47.0707),
        'munchen' => array('München', 11.5820, 48.1351), 'rijeka' => array('Rijeka', 14.4422, 45.3271), 'zadar' => array('Zadar', 15.2314, 44.1194),
        'banjaluka' => array('Banja Luka', 17.1910, 44.7722), 'karlovac' => array('Karlovac', 15.5547, 45.4929), 'plitvice' => array('Plitvice', 15.6216, 44.8805),
        'cazin' => array('Cazin', 15.9431, 44.9667),
    );
    $p['zg'] = $p['zagreb']; $p['st'] = $p['split']; $p['sa'] = $p['sarajevo']; $p['ca'] = $p['cazin'];
    return $p;
}
function abu_kd_mjesta() {
    return array('Karlovac' => array(15.5547, 45.4929), 'Slunj' => array(15.585, 45.115), 'Rakovica' => array(15.645, 44.995), 'Plitvička jezera' => array(15.6216, 44.8805),
        'Korenica' => array(15.706, 44.744), 'Udbina' => array(15.77, 44.53), 'Gračac' => array(15.846, 44.299), 'Knin' => array(16.197, 44.041), 'Gospić' => array(15.375, 44.546),
        'Otočac' => array(15.237, 44.869), 'Ogulin' => array(15.226, 45.266), 'Delnice' => array(14.80, 45.40), 'Zagreb' => array(15.9819, 45.815), 'Ljubljana' => array(14.5058, 46.0569),
        'Novo Mesto' => array(15.169, 45.80), 'Maribor' => array(15.645, 46.554), 'Graz' => array(15.4395, 47.0707), 'Villach' => array(13.85, 46.61), 'Jesenice' => array(14.06, 46.43),
        'Ptuj' => array(15.87, 46.42), 'Rijeka' => array(14.4422, 45.3271), 'Zadar' => array(15.2314, 44.1194), 'Benkovac' => array(15.61, 44.03), 'Šibenik' => array(15.89, 43.735),
        'Drniš' => array(16.155, 43.862), 'Banja Luka' => array(17.191, 44.772), 'Prijedor' => array(16.714, 44.98), 'Sanski Most' => array(16.667, 44.766), 'Ključ' => array(16.776, 44.533),
        'Bosanski Petrovac' => array(16.37, 44.55), 'Bosanska Krupa' => array(16.155, 44.883), 'Jajce' => array(17.27, 44.342), 'Travnik' => array(17.666, 44.226),
        'Mrkonjić Grad' => array(17.083, 44.417), 'Kulen Vakuf' => array(15.95, 44.56), 'Cazin' => array(15.9431, 44.9667));
}

/** RDP pojednostavljenje linije [[lon,lat],...]. */
function abu_kd_rdp($p, $eps) {
    $n = count($p);
    if ($n < 3) { return $p; }
    $a = $p[0]; $b = $p[$n - 1]; $dx = $b[0] - $a[0]; $dy = $b[1] - $a[1]; $L = sqrt($dx * $dx + $dy * $dy) ?: 1e-12;
    $dm = 0; $ix = 0;
    for ($i = 1; $i < $n - 1; $i++) {
        $d = abs($dy * $p[$i][0] - $dx * $p[$i][1] + $b[0] * $a[1] - $b[1] * $a[0]) / $L;
        if ($d > $dm) { $dm = $d; $ix = $i; }
    }
    if ($dm > $eps) {
        $l = abu_kd_rdp(array_slice($p, 0, $ix + 1), $eps);
        array_pop($l);
        return array_merge($l, abu_kd_rdp(array_slice($p, $ix), $eps));
    }
    return array($a, $b);
}
function abu_kd_km($a, $b) {
    $r = M_PI / 180; $x = ($b[0] - $a[0]) * $r * cos(($a[1] + $b[1]) / 2 * $r); $y = ($b[1] - $a[1]) * $r;
    return sqrt($x * $x + $y * $y) * 6371;
}

/** Ruta od-do (lon,lat), iz cachea ili OSRM. Vraća null ako se ne može dobiti. */
function abu_kd_ruta($od, $do) {
    $key = sprintf('%.4f,%.4f>%.4f,%.4f', $od[0], $od[1], $do[0], $do[1]);
    $c = get_option('abu_kd_rute', array());
    if (isset($c[$key])) { return $c[$key]; }
    if (get_transient('abu_kd_greska_' . md5($key))) { return null; }
    $url = 'https://router.project-osrm.org/route/v1/driving/' . sprintf('%.5f,%.5f;%.5f,%.5f', $od[0], $od[1], $do[0], $do[1]) . '?overview=full&geometries=geojson&steps=true';
    $res = wp_remote_get($url, array('timeout' => 15, 'user-agent' => 'apartmanibihac.com kako-doci'));
    $j = is_wp_error($res) ? null : json_decode(wp_remote_retrieve_body($res), true);
    if (empty($j['routes'][0]['geometry']['coordinates'])) { set_transient('abu_kd_greska_' . md5($key), 1, HOUR_IN_SECONDS); return null; }
    $rt = $j['routes'][0]; $g = $rt['geometry']['coordinates'];
    $cross = null;
    foreach ($rt['legs'][0]['steps'] as $s) { if (($s['name'] ?? '') === 'Heroja Izačića') { $cross = $s['maneuver']['location']; break; } }
    // kilometraža po točkama za položaj mjesta uz rutu
    $cum = array(0); for ($i = 1; $i < count($g); $i++) { $cum[] = $cum[$i - 1] + abu_kd_km($g[$i - 1], $g[$i]); }
    $tot = end($cum) ?: 1; $via = array();
    foreach (abu_kd_mjesta() as $ime => $m) {
        if (abu_kd_km($m, $od) < 4 || abu_kd_km($m, $do) < 4) { continue; }
        $bd = 1e9; $bi = 0; foreach ($g as $i => $q) { $d = abu_kd_km($m, $q); if ($d < $bd) { $bd = $d; $bi = $i; } }
        if ($bd < 5) { $via[] = array($ime, round($cum[$bi] / $tot, 4)); }
    }
    usort($via, function ($a, $b) { return $a[1] <=> $b[1]; });
    $pts = array_map(function ($q) { return array(round($q[0], 5), round($q[1], 5)); }, abu_kd_rdp($g, 0.00015));
    $out = array('km' => (int) round($rt['distance'] / 1000), 'min' => (int) round($rt['duration'] / 60), 'pts' => $pts, 'via' => $via, 'cross' => $cross);
    $c[$key] = $out;
    update_option('abu_kd_rute', $c, false);
    return $out;
}

/** Koordinate objekta iz polja „Koordinate“ (lat, lng kao u Google Maps). */
function abu_kd_koord($oid) {
    $v = trim((string) get_post_meta($oid, '_abu_koordinate', true));
    if (!preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', $v, $m)) { return null; }
    return array((float) $m[2], (float) $m[1]);
}

function abu_kd_blok($l, $oid = 0, $od = '') {
    $t = abu_kd_t($l);
    $do = array(15.8708, 44.8169); $ime = 'Bihać'; $kljucevi = array('zg', 'st', 'sa');
    if ($oid) {
        $k = abu_kd_koord($oid);
        if (!$k) { return ''; }
        $do = $k; $ime = get_the_title($oid); $kljucevi = array('zg', 'sa', 'ca');
    }
    if ($od !== '') { $kljucevi = array_values(array_intersect(array_map('trim', explode(',', strtolower($od))), array_keys(abu_kd_polazista()))); }
    $jedna = count($kljucevi) === 1;
    $P = abu_kd_polazista(); $rute = array();
    foreach ($kljucevi as $k) {
        $r = abu_kd_ruta(array($P[$k][1], $P[$k][2]), $do);
        if ($r) { $r['ime'] = $P[$k][0]; if (!$oid) { $r['pts'] = abu_kd_rdp($r['pts'], $r['km'] > 200 ? 0.0008 : 0.0003); } $rute[] = $r; }
    }
    if (!$rute) { return ''; }
    $f = __DIR__ . '/sadrzaj/karta-granice.json';
    $data = array('rute' => $rute, 'do' => $do, 'cilj' => $ime, 'zoom' => $oid ? 1 : 0, 'mjesta' => abu_kd_mjesta(), 't' => $t,
        'gm' => 'https://www.google.com/maps/dir/?api=1&destination=' . $do[1] . ',' . $do[0] . '&travelmode=driving');
    static $prvi = true;
    $h = '';
    if ($prvi) {
        $prvi = false;
        $h .= '<script>window.ABU_KD_GRU=' . wp_json_encode(plugins_url('sadrzaj/karta-granice.json', __FILE__) . '?v=' . (is_readable($f) ? filemtime($f) : 0)) . ';</script>' . abu_kd_css() . abu_kd_js();
    }
    $naslov = $oid ? sprintf($t['hO'], $ime) : ($jedna && $rute ? sprintf($t['h1r'], $rute[0]['ime'], $ime) : $t['h']);
    $lead = $jedna ? $t['lead1'] : $t['lead'];
    return $h . '<section class="abu-kd" data-kd="' . esc_attr(wp_json_encode($data)) . '"><h2>' . esc_html($naslov) . '</h2><p class="abu-kd-lead">' . esc_html($lead) . '</p>'
        . '<div class="abu-kd-signs" role="group" aria-label="' . esc_attr($t['odakle']) . '"></div><div class="abu-kd-grid"><div class="abu-kd-fig"><svg role="img" aria-label="' . esc_attr($naslov) . '"></svg></div>'
        . '<aside class="abu-kd-card" aria-live="polite"><div class="abu-kd-nums"><div><b class="kd-km">0 km</b><small>' . esc_html($t['od']) . ' <span class="kd-kmt"></span></small></div><div><b class="kd-tm">0 min</b><small>' . esc_html($t['voz']) . '</small></div></div>'
        . '<ol class="kd-via"></ol><div class="abu-kd-row"><button type="button" class="abu-kd-btn kd-opet">' . esc_html($t['opet']) . '</button><a class="abu-kd-btn p kd-gm" target="_blank" rel="noopener" href="' . esc_url($data['gm']) . '">' . esc_html($t['gm']) . '</a></div></aside></div>'
        . '<p class="abu-kd-note">' . esc_html($t['izvor']) . '</p></section>';
}
add_shortcode('abu_kako_doci', function ($a) {
    $a = shortcode_atts(array('lang' => '', 'objekt' => 0, 'od' => ''), $a);
    $l = in_array($a['lang'], array('bs', 'en', 'de'), true) ? $a['lang'] : (function_exists('abu_jezik_stranice') && abu_jezik_stranice() ? abu_jezik_stranice() : 'bs');
    return abu_kd_blok($l, (int) $a['objekt'], (string) $a['od']);
});

/** Naslovnica (bs) i početne /en/ i /de/: blok iza sadržaja. Objekt (bs i prijevod): blok iza opisa. */
add_filter('the_content', function ($c) {
    if (is_admin() || !in_the_loop() || !is_main_query() || strpos($c, 'abu-kd') !== false || strpos($c, '[abu_kako_doci') !== false) { return $c; }
    if (is_front_page()) { return $c . abu_kd_blok('bs'); }
    if (is_page()) {
        $p = get_queried_object();
        if ($p && !$p->post_parent && in_array($p->post_name, array('en', 'de'), true)) { return $c . abu_kd_blok($p->post_name); }
        if (function_exists('abu_oj_tekuca') && ($o = abu_oj_tekuca()) && $o[0]) { return $c . abu_kd_blok($o[1] === 'de' ? 'de' : 'en', $o[0]); }
    }
    if (is_singular('objekt')) { return $c . abu_kd_blok('bs', get_the_ID()); }
    return $c;
}, 19);

/** Nakon izmjene koordinata objekta: obriši zapamćene rute do stare točke ne treba (ključ je točka), samo očisti cache stranica. */

function abu_kd_css() {
    return '<style>.abu-kd{--kd-bg:#e9f3ef;--kd-ink:#0f2a26;--kd-mut:#4f6b65;--kd-hr:#d5e6df;--kd-ba:#c3ddd3;--kd-sea:#bfe1ea;--kd-line:#fff;--kd-sign:#0a6b44;--kd-car:#ff5a36;--kd-card:#fff;'
        . 'margin:36px 0;padding:clamp(18px,3vw,32px);border-radius:18px;background:var(--kd-bg);color:var(--kd-ink);container-type:inline-size;line-height:1.45}'
        . '.abu-kd *{box-sizing:border-box;min-width:0}.abu-kd h2{margin:0 0 6px;font-weight:800;line-height:1.1}.abu-kd-lead{margin:0 0 16px;color:var(--kd-mut)}'
        . '.abu-kd-signs{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px}.abu-kd-signs button{font:700 18px/1 inherit;font-family:inherit;min-height:46px;padding:10px 16px;border-radius:8px;border:3px solid #fff;background:var(--kd-sign);color:#fff;cursor:pointer;box-shadow:0 0 0 2px var(--kd-sign);display:flex;gap:8px;align-items:center}'
        . '.abu-kd-signs button span{font-weight:500;font-size:14px;opacity:.85}.abu-kd-signs button[aria-pressed=true]{background:#fff;color:var(--kd-sign)}.abu-kd-signs button:focus-visible,.abu-kd-btn:focus-visible{outline:3px solid var(--kd-car);outline-offset:3px}'
        . '.abu-kd-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr);gap:18px}.abu-kd-fig{position:relative;min-height:440px;border-radius:14px;overflow:hidden;background:var(--kd-sea)}.abu-kd-fig svg{position:absolute;inset:0;width:100%;height:100%}'
        . '.abu-kd-card{background:var(--kd-card);border-radius:14px;padding:20px;display:flex;flex-direction:column;gap:12px}.abu-kd-nums{display:grid;grid-template-columns:1fr 1fr;gap:8px}.abu-kd-nums b{display:block;font-size:clamp(28px,3.4vw,40px);line-height:1;font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap}.abu-kd-nums small{color:var(--kd-mut);font-size:14px}'
        . '.abu-kd ol{list-style:none;margin:0 0 0 7px;padding:0;border-left:3px solid var(--kd-hr)}.abu-kd ol li{position:relative;margin:0;padding:3px 0 7px 18px;color:var(--kd-mut)}.abu-kd ol li:before{content:"";position:absolute;left:-10px;top:9px;width:13px;height:13px;border-radius:50%;background:var(--kd-card);border:3px solid var(--kd-hr)}'
        . '.abu-kd ol li.on{color:var(--kd-ink);font-weight:600}.abu-kd ol li.on:before{background:var(--kd-car);border-color:var(--kd-car)}.abu-kd ol li em{display:block;font-style:normal;font-weight:400;font-size:14px;color:var(--kd-mut)}'
        . '.abu-kd-row{display:flex;flex-wrap:wrap;gap:10px;margin-top:auto}.abu-kd-btn{font:inherit;font-weight:600;min-height:44px;padding:10px 16px;border-radius:8px;border:2px solid var(--kd-sign);background:transparent;color:var(--kd-ink)!important;cursor:pointer;text-decoration:none!important;display:inline-flex;align-items:center}.abu-kd-btn.p{background:var(--kd-sign);color:#fff!important}'
        . '.abu-kd-note{font-size:13px;color:var(--kd-mut);margin:12px 0 0}.abu-kd .lbl{font-weight:600;fill:var(--kd-ink);paint-order:stroke;stroke:var(--kd-bg);stroke-linejoin:round}.abu-kd .tl{transition:opacity .6s;opacity:0}.abu-kd .tl image{image-rendering:auto}.abu-kd .cn{font-weight:800;fill:var(--kd-mut);opacity:.6;letter-spacing:.04em}'
        . '@container (max-width:760px){.abu-kd-grid{grid-template-columns:minmax(0,1fr)}.abu-kd-fig{min-height:360px}}' . '@media(max-width:820px){.abu-kd-grid{grid-template-columns:minmax(0,1fr)}.abu-kd-fig{min-height:360px}}@media(max-width:480px){.abu-kd-fig{min-height:300px}}</style>';
}

function abu_kd_js() {
    return <<<'JS'
<script>
(function(){
var K=Math.cos(44.6*Math.PI/180),NS='http://www.w3.org/2000/svg';
function P(p){return [p[0]*K*100,-p[1]*100];}
function path(a){return a.map(function(p,i){var q=P(p);return (i?'L':'M')+q[0].toFixed(2)+' '+q[1].toFixed(2);}).join('');}
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return '&#'+c.charCodeAt(0)+';';});}
var reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
function init(el){
 var D=JSON.parse(el.dataset.kd),T=D.t,svg=el.querySelector('svg');
 gr().then(function(GR){init2(el,D,T,svg,GR);});
}
var grP=null;function gr(){if(!grP)grP=(window.fetch?fetch(window.ABU_KD_GRU).then(function(r){return r.json();}).catch(function(){return {};}):Promise.resolve({}));return grP;}
function init2(el,D,T,svg,GR){
 var g='',fills={HRV:'var(--kd-hr)',BIH:'var(--kd-ba)'};
 for(var k in GR) GR[k].forEach(function(r){g+='<path d="'+path(r)+'Z" style="fill:'+(fills[k]||'var(--kd-hr)')+'" stroke="var(--kd-line)" stroke-width="0.6" vector-effect="non-scaling-stroke"/>';});
 [[T.hr,15.25,45.2],[T.ba,17.4,44.55],[T.si,14.75,46.25],[T.at,14.6,47.35],[T.de,11.9,48.55]].forEach(function(c){var q=P([c[1],c[2]]);g+='<text class="cn" x="'+q[0]+'" y="'+q[1]+'" text-anchor="middle">'+esc(c[0])+'</text>';});
 g+='<g class="tl"></g><g class="o"></g><path class="gh" fill="none" stroke="var(--kd-line)" stroke-width="7" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/><path class="rt" fill="none" stroke="var(--kd-car)" stroke-linecap="round" stroke-linejoin="round"/><g class="pi"></g><g class="car"></g>';
 svg.innerHTML=g;
 var q=function(s){return el.querySelector(s);},cur=0,raf=0,vb=null;
 function sc(){var r=svg.getBoundingClientRect();return vb?vb[2]/Math.max(r.width,1):1;}
 var tz=-1,tset={};
 function tiles(){var G=q('.tl'),r=svg.getBoundingClientRect();if(!vb||!r.width)return;
  if(vb[2]>30){if(tz!==-1){G.innerHTML='';tset={};tz=-1;G.style.opacity=0;}return;}
  var ppd=r.width/vb[2]*K*100,z=Math.max(9,Math.min(18,Math.round(Math.log2(ppd*360/256))));
  if(z!==tz){G.innerHTML='';tset={};tz=z;}
  var n=Math.pow(2,z),lon0=vb[0]/(K*100),lon1=(vb[0]+vb[2])/(K*100),lat1=-vb[1]/100,lat0=-(vb[1]+vb[3])/100;
  function tx(lo){return Math.floor((lo+180)/360*n);}function ty(la){var r2=la*Math.PI/180;return Math.floor((1-Math.log(Math.tan(r2)+1/Math.cos(r2))/Math.PI)/2*n);}
  function lo(x){return x/n*360-180;}function la(y){return Math.atan(Math.sinh(Math.PI*(1-2*y/n)))*180/Math.PI;}
  var h='';for(var x=tx(lon0);x<=tx(lon1);x++)for(var y=ty(lat1);y<=ty(lat0);y++){var k=z+'/'+x+'/'+y;if(tset[k])continue;tset[k]=1;
   var a=P([lo(x),la(y)]),b=P([lo(x+1),la(y+1)]);h+='<image href="https://tile.openstreetmap.org/'+k+'.png" x="'+a[0]+'" y="'+a[1]+'" width="'+(b[0]-a[0])+'" height="'+(b[1]-a[1])+'" preserveAspectRatio="none"/>';}
  if(h)G.insertAdjacentHTML('beforeend',h);G.style.opacity=1;}
 function draw(){var s=sc();tiles();
  svg.querySelectorAll('.cn').forEach(function(t){t.style.fontSize=15*s+'px';});
  svg.querySelectorAll('[data-r]').forEach(function(t){t.setAttribute('r',t.dataset.r*s);});
  svg.querySelectorAll('.lbl').forEach(function(t){t.style.fontSize=13*s+'px';t.style.strokeWidth=4*s+'px';t.setAttribute('x',+t.dataset.x+ +t.dataset.dx*s);t.setAttribute('y',+t.dataset.y+ +t.dataset.dy*s);});
  q('.rt').style.strokeWidth=5*s;var c=q('.car').firstChild;if(c&&c.dataset.t)c.setAttribute('transform',c.dataset.t+' scale('+s+')');}
 function bbox(pts,padf){var a=1e9,b=1e9,c=-1e9,d=-1e9;pts.forEach(function(p){var x=P(p);a=Math.min(a,x[0]);b=Math.min(b,x[1]);c=Math.max(c,x[0]);d=Math.max(d,x[1]);});
  var r=svg.getBoundingClientRect(),asp=(r.width||600)/(r.height||400),w=c-a,h=d-b,pad=Math.max(w,h,0.6)*(padf||0.16);a-=pad;b-=pad;w+=2*pad;h+=2*pad;
  if(w/h<asp){var n=h*asp;a-=(n-w)/2;w=n;}else{var m=w/asp;b-=(m-h)/2;h=m;}return [a,b,w,h];}
 function setVB(v){vb=v;svg.setAttribute('viewBox',v.map(function(x){return x.toFixed(3);}).join(' '));draw();}
 function pin(p,txt,big,an){var x=P(p),dx=an==='end'?-10:(big?18:10),dy=4.5;if(an==='up'){an='middle';dx=0;dy=-11;}
  return '<circle cx="'+x[0]+'" cy="'+x[1]+'" data-r="'+(big?7:4.5)+'" fill="'+(big?'var(--kd-car)':'var(--kd-card)')+'" stroke="'+(big?'#fff':'var(--kd-ink)')+'" stroke-width="2" vector-effect="non-scaling-stroke"/><text class="lbl" text-anchor="'+(an||'start')+'" data-x="'+x[0]+'" data-y="'+x[1]+'" data-dx="'+dx+'" data-dy="'+dy+'">'+esc(txt)+'</text>';}
 function ease(t){return t<.5?2*t*t:1-Math.pow(-2*t+2,2)/2;}
 function anim(from,to,ms,done){var t0=performance.now();(function f(n){var z=ms?Math.min(1,(n-t0)/ms):1;setVB(from.map(function(v,i){return v+(to[i]-v)*ease(z);}));if(z<1)raf=requestAnimationFrame(f);else if(done)done();})(t0);}
 function select(i){
  cancelAnimationFrame(raf);cur=i;var r=D.rute[i];
  q('.abu-kd-signs').querySelectorAll('button').forEach(function(b,j){b.setAttribute('aria-pressed',j===i);});
  q('.o').innerHTML=D.rute.map(function(x,j){return j===i?'':'<path d="'+path(x.pts)+'" fill="none" stroke="var(--kd-mut)" stroke-opacity=".35" stroke-width="2" stroke-dasharray="4 5" vector-effect="non-scaling-stroke"/>';}).join('');
  var d=path(r.pts);q('.gh').setAttribute('d',d);q('.rt').setAttribute('d',d);
  var UP={'Bosanski Petrovac':1},pi=pin(r.pts[0],r.ime,false,'end');
  r.via.forEach(function(v){pi+=pin(D.mjesta[v[0]],v[0],false,UP[v[0]]?'up':'start');});
  if(r.cross)pi+=pin(r.cross,T.granica,false,'end');
  pi+=pin(D['do'],D.cilj,true);q('.pi').innerHTML=pi;
  q('.car').innerHTML='<g><circle r="11" fill="var(--kd-car)" stroke="#fff" stroke-width="3"/><path d="M-4 -5 L6 0 L-4 5 Z" fill="#fff"/></g>';
  q('.kd-kmt').textContent=r.km+' km';
  var st=[{n:r.ime,e:T.pol,f:0}],rt=q('.rt'),L=rt.getTotalLength();
  r.via.forEach(function(v){st.push({n:v[0],e:T.oko.replace('%d',Math.round(v[1]*r.km)),f:v[1]});});
  if(r.cross){var cx=P(r.cross),bi=0,bd=1e18;for(var s=0;s<=300;s++){var pt=rt.getPointAtLength(L*s/300),dd=Math.pow(pt.x-cx[0],2)+Math.pow(pt.y-cx[1],2);if(dd<bd){bd=dd;bi=s;}}st.push({n:T.gr,e:T.grE,f:bi/300});}
  st.push({n:D.cilj,e:T.cilj,f:1});st.sort(function(a,b){return a.f-b.f;});
  q('.kd-via').innerHTML=st.map(function(s){return '<li data-f="'+s.f+'">'+esc(s.n)+'<em>'+esc(s.e)+'</em></li>';}).join('');
  var all=[];D.rute.forEach(function(x){all=all.concat(x.pts);});
  var from=vb||bbox(all),to=bbox(r.pts),Z=reduce?0:900,DUR=reduce?0:Math.min(7000,2500+r.km*14),lis=[].slice.call(q('.kd-via').children),car=q('.car').firstChild;
  rt.style.strokeDasharray=L;
  anim(from,to,Z,function(){var t0=performance.now();(function f(n){
   var t=DUR?Math.min(1,(n-t0)/DUR):1,p=ease(t),a=rt.getPointAtLength(L*p),b=rt.getPointAtLength(Math.min(L,L*p+.5)),c0=rt.getPointAtLength(Math.max(0,L*p-.5));
   rt.style.strokeDashoffset=L*(1-p);car.dataset.t='translate('+a.x+' '+a.y+') rotate('+(Math.atan2(b.y-c0.y,b.x-c0.x)*180/Math.PI)+')';draw();
   q('.kd-km').textContent=Math.round(r.km*p)+' km';var m=Math.round(r.min*p);q('.kd-tm').textContent=m<60?m+' min':Math.floor(m/60)+' h '+String(m%60).padStart(2,'0')+' min';
   lis.forEach(function(li){li.classList.toggle('on',p>=+li.dataset.f-0.001);});
   if(t<1)raf=requestAnimationFrame(f);
   else if(D.zoom){var dz=D['do'],near=r.pts.filter(function(p){return Math.abs(p[0]-dz[0])<0.03&&Math.abs(p[1]-dz[1])<0.02;});if(near.length>1)setTimeout(function(){if(cur===i)anim(vb,bbox(near,0.35),reduce?0:1400);},500);}
  })(t0);});
 }
 q('.abu-kd-signs').innerHTML=D.rute.map(function(r,i){return '<button type="button" data-i="'+i+'" aria-pressed="false">'+esc(r.ime)+'<span>'+r.km+' km</span></button>';}).join('');
 if(D.rute.length<2)q('.abu-kd-signs').style.display='none';
 q('.abu-kd-signs').addEventListener('click',function(e){var b=e.target.closest('button');if(b)select(+b.dataset.i);});
 q('.kd-opet').addEventListener('click',function(){vb=null;select(cur);});
 var ok=false,start=function(){if(!ok){ok=true;select(0);}};
 if('IntersectionObserver' in window){var io=new IntersectionObserver(function(en){if(en[0].isIntersecting){io.disconnect();start();}},{threshold:.35});io.observe(el);}else start();
}
function go(){document.querySelectorAll('.abu-kd[data-kd]').forEach(function(el){try{init(el);}catch(e){}});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',go);else go();
})();
</script>
JS;
}
