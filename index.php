<?php

/**
 * [Discuz!] (C)2001-2099 Discuz! Team
 * This is NOT a freeware, use is subject to license terms
 * https://license.discuz.vip
 */

// Crawler trap: extra path after an entry script (forum.php/x/y) makes relative links resolve to endless new URLs.
// Only attachment links (forum.php/<filename>?mod=attachment&aid=...) use this form on purpose.
$_path = rawurldecode(strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?: '');
if(preg_match('#/(?:forum|home|member|misc)\.php/#i', $_path)
    && !(preg_match('#/forum\.php/[^/]+$#i', $_path) && ($_GET['mod'] ?? '') === 'attachment' && !empty($_GET['aid']))) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('404 Not Found');
}
if(!empty($_GET['app']) && is_string($_GET['app'])) {
	define('MITFRAME_APP', $_app = $_GET['app']);
} else {
	$_app = 'index';
}

if(!preg_match('/^\w+$/', $_app)) {
	exit('Access Denied');
}

$f = './source/app/'.$_app.'/'.$_app.'.php';
if(!is_file($f)) {
	$_GET['module'] = !empty($_GET['module']) ? $_GET['module'] : $_app;
	$_GET['app'] = 'plugin';
	$_GET['id'] = $_app.':'.$_GET['module'];
	$f = './source/app/plugin/plugin.php';
}

require $f;
