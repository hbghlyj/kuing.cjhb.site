<?php
define('IN_DISCUZ', true);
require 'source/class/class_i18n.php';
function getglobal($key) {
	return $key === 'setting/i18n_default' ? 'EN' : null;
}
function dheader($header) {
	if($header !== 'Content-Type: application/manifest+json; charset=utf-8') throw new RuntimeException('Incorrect manifest content type');
}
$_G = ['setting' => ['bbname' => '{"SC":"Math CN","EN":"Math &amp; \\"Forum\\""}', 'i18n_default' => 'EN']];
ob_start();
require 'source/app/misc/module/pwa.php';
$manifest = json_decode(ob_get_clean(), true, flags: JSON_THROW_ON_ERROR);
if($manifest['name'] !== 'Math & "Forum"' || $manifest['display'] !== 'standalone' || $manifest['scope'] !== './' || $manifest['start_url'] !== './forum.php') {
	throw new RuntimeException('Invalid manifest identity or scope');
}
foreach($manifest['icons'] as $icon) {
	$size = getimagesize($icon['src']);
	if(!$size || $size['mime'] !== 'image/png' || $size[0].'x'.$size[1] !== $icon['sizes']) {
		throw new RuntimeException('Incorrect manifest icon dimensions');
	}
}
foreach(['template/default/common/header_common.htm', 'template/discuz_blog/common/header_common.php', 'template/default/touch/common/header.htm'] as $header) {
	if(!str_contains(file_get_contents($header), '{subtemplate common/header_pwa}')) {
		throw new RuntimeException('Missing manifest in '.$header);
	}
}
// The mobile template resolver prefixes subtemplate names with touch/.
if(!is_file('template/default/touch/common/header_pwa.htm')
	|| trim(file_get_contents('template/default/touch/common/header_pwa.htm')) !== trim(file_get_contents('template/default/common/header_pwa.htm'))) {
	throw new RuntimeException('Touch PWA subtemplate missing or inconsistent with desktop');
}
echo "PWA manifest and icons passed\n";
