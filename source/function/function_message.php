<?php

/**
 * [Discuz!] (C)2001-2099 Discuz! Team
 * This is NOT a freeware, use is subject to license terms
 * https://license.discuz.vip
 */

if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

function dshowmessage($message, $url_forward = '', $values = [], $extraparam = [], $custom = 0) {
	global $_G, $show_message;

	static $rendering = false;
	if($rendering) {
		// Error rendering must not depend on templates, hooks or the database.
		$key = preg_match('/^[a-zA-Z0-9_:-]+$/D', $message) ? $message : 'custom message';
		$file = isset($values['file']) && is_string($values['file']) ? preg_replace('/[\x00-\x1f\x7f]/', '?', substr($values['file'], 0, 256)) : '';
		error_log('Discuz: recursive message rendering ('.$key.')'.($file !== '' ? ', template: '.$file : ''));
		while(ob_get_level() && (ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE)) {
			ob_end_clean();
		}
		if(!headers_sent()) {
			http_response_code(500);
			header_remove('Location');
			header('Content-Type: text/plain; charset=UTF-8');
			header('Cache-Control: no-store');
		}
		exit('Unable to render the requested page. Please try again later.');
	}
	$rendering = true;

	$vars = explode(':', $message);
	if(count($vars) == 2) {
		$show_message = lang('plugin/'.$vars[0], $vars[1], $values);
	} else {
		$show_message = lang('message', $message, $values);
	}

	$_G['messageparam'] = func_get_args();
	if(defined('IN_RESTFUL')) {
		$_G['dshowmessageParam'] = [
			'message' => $message,
			'show_message' => $show_message,
			'url_forward' => $url_forward,
			'values' => $values,
			'extraparam' => $extraparam,
			'custom' => $custom,
		];
	}
	if(empty($_G['inhookscript']) && defined('CURMODULE')) {
		hookscript(CURMODULE, $_G['basescript'], 'messagefuncs', ['param' => $_G['messageparam']]);
	}
	if(!empty($extraparam['break'])) {
		$rendering = false;
		return;
	}
	$_G['inshowmessage'] = true;

	$param = [
		'header' => false,
		'timeout' => null,
		'refreshtime' => null,
		'closetime' => null,
		'locationtime' => null,
		'alert' => null,
		'return' => false,
		'redirectmsg' => 0,
		'msgtype' => 1,
		'showmsg' => true,
		'showdialog' => false,
		'login' => false,
		'handle' => false,
		'extrajs' => '',
		'striptags' => true,
		'httpstatus' => null,
	];

	if($message == 'submit_seccode_invalid' && !empty($_GET['seccodehash'])) {
		$param['extrajs'] .= '<script reload="1">if(typeof updateseccode != \'undefined\') { updateseccode(\''.$_GET['seccodehash'].'\'); } else if(typeof updateseccode_'.$_GET['seccodehash'].' != \'undefined\') { updateseccode_'.$_GET['seccodehash'].'(\''.$_GET['seccodehash'].'\'); }</script>';
	}

	$navtitle = lang('core', 'title_board_message');
	if($custom) {
		$alerttype = 'alert_info';
		$show_message = $message;
		include template('common/showmessage');
		dexit();
	}

	define('CACHE_FORBIDDEN', TRUE);
	$_G['setting']['msgforward'] = @dunserialize($_G['setting']['msgforward']);
	$handlekey = $leftmsg = '';

	if(defined('IN_MOBILE')) {
		unset($extraparam['showdialog']);
		unset($extraparam['closetime']);
		unset($extraparam['extrajs']);
		if(!$url_forward && dreferer() && defined('IN_MOBILE') && constant('IN_MOBILE') == 1) {
			$url_forward = $referer = dreferer();
		}
	}


	if(empty($_G['inajax']) && (!empty($_GET['quickforward']) || $_G['setting']['msgforward']['quick'] && empty($extraparam['clean_msgforward']) && $_G['setting']['msgforward']['messages'] && is_array($_G['setting']['msgforward']['messages']) && in_array($message, $_G['setting']['msgforward']['messages']))) {
		$param['header'] = true;
	}
	$requestHandleKey = getgpc('handlekey');
	$_GET['handlekey'] = !empty($requestHandleKey) && preg_match('/^\w+$/', $requestHandleKey) ? $requestHandleKey : '';
	if(!empty($_G['inajax'])) {
		$handlekey = $_GET['handlekey'] = !empty($_GET['handlekey']) ? dhtmlspecialchars($_GET['handlekey']) : '';
		$param['handle'] = true;
		$param['msgtype'] = empty($_GET['ajaxmenu']) && (empty($_POST) || !empty($_GET['nopost'])) ? 2 : 3;
	}
	if($url_forward) {
		$param['timeout'] = true;
		if($param['handle'] && !empty($_G['inajax'])) {
			$param['showmsg'] = false;
		}
	}

	foreach($extraparam as $k => $v) {
		$param[$k] = $v;
	}
	if(array_key_exists('set', $extraparam)) {
		$setdata = ['1' => ['msgtype' => 3]];
		if($setdata[$extraparam['set']]) {
			foreach($setdata[$extraparam['set']] as $k => $v) {
				$param[$k] = $v;
			}
		}
	}

	$timedefault = intval($param['refreshtime'] === null ? $_G['setting']['msgforward']['refreshtime'] : $param['refreshtime']);
	if($param['timeout'] !== null) {
		$refreshsecond = !empty($timedefault) ? $timedefault : 3;
		$refreshtime = $refreshsecond * 1000;
	} else {
		$refreshtime = $refreshsecond = 0;
	}

	if($param['login'] && $_G['uid'] || $url_forward) {
		$param['login'] = false;
	}

	$param['header'] = $url_forward && $param['header'];

	if(getgpc('ajaxdata') === 'json') {
		$param['header'] = '';
	}

	if($param['header']) {
		header('HTTP/1.1 301 Moved Permanently');
		dheader('location: '.str_replace('&amp;', '&', $url_forward));
	}
	if($param['httpstatus'] >= 400 && $param['httpstatus'] < 600) {
		$httpstatusphrase = [400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden', 404 => 'Not Found', 405 => 'Method Not Allowed', 410 => 'Gone', 451 => 'Unavailable For Legal Reasons', 500 => 'Internal Server Error', 502 => 'Bad Gateway', 503 => 'Service Unavailable'];
		dheader('Status: '.$param['httpstatus'].' '.($httpstatusphrase[$param['httpstatus']] ?? 'Error'), true, $param['httpstatus']);
	}
	$url_forward_js = addslashes(str_replace('\\', '%27', $url_forward));
	if(!empty($param['location']) && !empty($_G['inajax'])) {
		include template('common/header_ajax');
		echo '<script reload="1">window.location.href=\''.$url_forward_js.'\';</script>';
		include template('common/footer_ajax');
		dexit();
	}

	$_G['hookscriptmessage'] = $message;
	$_G['hookscriptvalues'] = $values;

	if(isset($_GET['ajaxdata'])) {
		if($_GET['ajaxdata'] === 'json') {
			helper_output::json(['message' => $show_message, 'data' => $values]);
		} else if($_GET['ajaxdata'] === 'html') {
			helper_output::html($show_message);
		}
	}

	if($param['msgtype'] == 2 && $param['login']) {
		dheader('location: member.php?mod=logging&action=login&handlekey='.$handlekey.'&infloat=yes&inajax=yes&guestmessage=yes');
	}

	if(strpos($message, 'nopermission') > 0) {
		if($_G['member']['groupid'] == 8 && $_G['setting']['regverify'] == 1) { // 需要邮件验证
			$show_message .= lang('message', 'nopermission_email');
		} else if($_G['member']['groupid'] == 8 && $_G['setting']['regverify'] == 2) { // 需要人工审核
			$show_message .= lang('message', 'nopermission_verify');
		}
	}

	$show_jsmessage = str_replace("'", "\\'", $param['striptags'] ? strip_tags($show_message) : $show_message);

	if((!$param['showmsg'] || !empty($param['showid'])) && !defined('IN_MOBILE')) {
		$show_message = '';
	}

	$allowreturn = !$param['timeout'] && !$url_forward && !$param['login'] || $param['return'];
	if($param['alert'] === null) {
		$alerttype = $url_forward ? (preg_match('/\_(succeed|success)$/', $message) ? 'alert_right' : 'alert_info') : ($allowreturn ? 'alert_error' : 'alert_info');
	} else {
		$alerttype = 'alert_'.$param['alert'];
	}

	$extra = '';
	if(!empty($param['showid'])) {
		$extra .= 'if($(\''.$param['showid'].'\')) {$(\''.$param['showid'].'\').innerHTML = \''.$show_jsmessage.'\';}';
	}
	if($param['handle']) {
		$valuesjs = $comma = $subjs = '';
		foreach($values as $k => $v) {
			$v = daddslashes($v);
			if(is_array($v)) {
				$subcomma = '';
				foreach($v as $subk => $subv) {
					$subjs .= $subcomma.'\''.$subk.'\':\''.$subv.'\'';
					$subcomma = ',';
				}
				$valuesjs .= $comma.'\''.$k.'\':{'.$subjs.'}';
			} else {
				$valuesjs .= $comma.'\''.$k.'\':\''.$v.'\'';
			}
			$comma = ',';
		}
		$valuesjs = '{'.$valuesjs.'}';
		if($url_forward) {
			$extra .= 'if(typeof succeedhandle_'.$handlekey.'==\'function\') {succeedhandle_'.$handlekey.'(\''.$url_forward_js.'\', \''.$show_jsmessage.'\', '.$valuesjs.');}';
		} else {
			$extra .= 'if(typeof errorhandle_'.$handlekey.'==\'function\') {errorhandle_'.$handlekey.'(\''.$show_jsmessage.'\', '.$valuesjs.');}';
		}
	}
	if($param['closetime'] !== null) {
		$param['closetime'] = $param['closetime'] === true ? $timedefault : $param['closetime'];
	}
	if($param['locationtime'] !== null) {
		$param['locationtime'] = $param['locationtime'] === true ? $timedefault : $param['locationtime'];
	}
	if($handlekey) {
		$st = '';
		if($url_forward && $param['locationtime'] !== null) {
			$extra .= 'if(typeof succeedhandle_'.$handlekey.'!=\'function\') {setTimeout(function () { window.location.href =\''.$url_forward_js.'\'; }, '.($param['locationtime'] * 1000).');}';
		}
		if($param['showdialog']) {
			$modes = ['alert_error' => 'alert', 'alert_right' => 'right', 'alert_info' => 'notice'];
			$extra .= 'hideWindow(\''.$handlekey.'\');showDialog(\''.$show_jsmessage.'\', \''.$modes[$alerttype].'\', null, '.($param['locationtime'] !== null ? 'function () { window.location.href =\''.$url_forward_js.'\'; }' : 'null').', 0, null, null, null, null, '.($param['closetime'] ? $param['closetime'] : 'null').', '.($param['locationtime'] ? $param['locationtime'] : 'null').');';
			$param['closetime'] = null;
			if($param['showmsg']) {
				$show_message = '';
			}
		}
		if($param['closetime'] !== null) {
			$extra .= 'setTimeout("hideWindow(\''.$handlekey.'\')", '.($param['closetime'] * 1000).');';
		}
	} else {
		$st = $param['locationtime'] !== null ? 'setTimeout("window.location.href =\''.$url_forward_js.'\';", '.($param['locationtime'] * 1000).');' : '';
	}
	if(!$extra && $param['timeout'] && !defined('IN_MOBILE')) {
		$extra .= 'setTimeout("window.location.href =\''.$url_forward_js.'\';", '.$refreshtime.');';
	}
	$show_message .= $extra ? '<script reload="1">'.$extra.$st.'</script>' : '';
	$show_message .= $param['extrajs'] ? $param['extrajs'] : '';
	include template('common/showmessage');

	dexit();
}

