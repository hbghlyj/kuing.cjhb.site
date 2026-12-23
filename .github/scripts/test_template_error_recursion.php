<?php

// Exercise the real template resolver and message recursion guard in a child process,
// without rendering a full forum page or connecting to the database.
if($argc === 1) {
	$command = escapeshellarg(PHP_BINARY).' '.escapeshellarg(__FILE__).' child';
	exec($command, $output, $status);
	if($status !== 0 || implode("\n", $output) !== 'Unable to render the requested page. Please try again later.') {
		throw new RuntimeException('Recursive error rendering did not terminate with the minimal response');
	}
	echo "Recursive mobile template error regression passed\n";
	exit;
}

define('IN_DISCUZ', true);
define('IN_MOBILE', '2');
define('TPLDIR', './template/default');
define('TEMPLATEID', 1);
define('DISCUZ_DATA', sys_get_temp_dir().'/');
define('DISCUZ_ROOT', dirname(__DIR__, 2).'/');

// The legacy resolver has optional uninitialized locals. This test is about
// re-entry, not those existing notices.
error_reporting(E_ERROR | E_PARSE);

class C {
	static function app() {
		return new class {
			function _init_style() {}
		};
	}
}
function DISCUZ_TEMPLATE($path) { return DISCUZ_ROOT.$path; }
function currentlang() { return 'EN'; }
function fileext($path) { return pathinfo($path, PATHINFO_EXTENSION); }
function lang($file, $key = '') { return $key; }
function hookscript(...$args) {}
function dsetcookie(...$args) { $GLOBALS['cookieCount']++; }
function showmessage($message, $url = '', $values = [], $extraparam = []) {
	// The custom-message branch still renders common/showmessage, but does not
	// require unrelated settings and session fixtures from the normal branch.
	dshowmessage($message, $url, $values, $extraparam, 1);
}
function checktplrefresh(...$args) {
	// common/showmessage includes the shared header with a missing subtemplate.
	template('common/missing_header_fixture', 0, '', 1);
	throw new RuntimeException('Recursive missing-template lookup returned');
}

require DISCUZ_ROOT.'source/class/class_tplfile.php';
require DISCUZ_ROOT.'source/function/function_message.php';
$source = file_get_contents(DISCUZ_ROOT.'source/function/function_core.php');
$start = strpos($source, 'function template(');
$end = strpos($source, "\nfunction dsign(", $start);
eval(substr($source, $start, $end - $start));

$_G = [
	'mobiletpl' => ['2' => 'touch'],
	'i18n' => 'EN',
	'basescript' => 'forum',
	'forcemobilemessage' => false,
];
$_SERVER['REQUEST_URI'] = '/forum.php';
$_GET = [];
$cookieCount = 0;

register_shutdown_function(function() {
	if(http_response_code() !== 500 || $GLOBALS['cookieCount'] !== 2) {
		fwrite(STDERR, "Expected HTTP 500 and only two mobile-cookie writes\n");
		exit(1);
	}
});

// A break-only notification must not leave the recursion guard armed.
dshowmessage('test_hook_only', '', [], ['break' => 1]);
ob_start();
echo 'Partial page output must be discarded';
template('common/missing_header_fixture', 0, '', 1);
throw new RuntimeException('Missing-template recursion was not stopped');
