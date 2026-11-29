<?php
/** Pošalji sve adrese iz mape sajta na IndexNow (Bing, Yandex, Seznam, Naver). Samo CLI. */
if (php_sapi_name() !== 'cli') { http_response_code(404); exit; }
$_SERVER['HTTP_HOST'] = 'apartmanibihac.com'; $_SERVER['REQUEST_URI'] = '/';
set_time_limit(300);
require dirname(__DIR__, 4) . '/wp-load.php';
$urls = array(home_url('/'), home_url('/llms.txt'), home_url('/llms-full.txt'));
$idx = wp_remote_get(home_url('/wp-sitemap.xml?c=' . time()), array('timeout' => 30));
preg_match_all('#<loc>([^<]+)</loc>#', (string) wp_remote_retrieve_body($idx), $m);
foreach ($m[1] as $sm) {
    $r = wp_remote_get(html_entity_decode($sm) . '?c=' . time(), array('timeout' => 30));
    preg_match_all('#<loc>([^<]+)</loc>#', (string) wp_remote_retrieve_body($r), $u);
    echo basename($sm) . ': ' . count($u[1]) . "\n";
    foreach ($u[1] as $x) { $urls[] = html_entity_decode($x); }
}
$urls = array_values(array_unique($urls));
echo 'ukupno: ' . count($urls) . "\n";
echo 'odgovor IndexNow: ' . abu_in_posalji($urls, 'ručno: sve iz mape sajta') . " (200 ili 202 = primljeno)\n";
