<?php

if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

$name = i18n::localizeValue($_G['setting']['bbname'], $_G['setting']['i18n_default'] ?? 'EN');
$name = html_entity_decode(strip_tags($name), ENT_QUOTES | ENT_HTML5, 'UTF-8');
dheader('Content-Type: application/manifest+json; charset=utf-8');
echo json_encode([
	'id' => './',
	'name' => $name,
	'short_name' => $name,
	'start_url' => './forum.php',
	'scope' => './',
	'display' => 'standalone',
	'background_color' => '#ffffff',
	'icons' => [
		['src' => 'static/image/common/pwa-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
		['src' => 'static/image/common/pwa-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
	],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
