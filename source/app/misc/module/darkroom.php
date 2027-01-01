<?php

/**
 * [Discuz!] (C)2001-2099 Discuz! Team
 * This is NOT a freeware, use is subject to license terms
 * https://license.discuz.vip
 */

if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

include_once libfile('class/member');
if($_G['setting']['darkroom']) {
	if(getgpc('username')) {
		$username = trim(dhtmlspecialchars(getgpc('username')));
		$user = table_common_member::t()->fetch_by_username($username);
		$crimelist = [];
		$search_no_result = 0;

		if($user && ($user['groupid'] == 4 || $user['groupid'] == 5)) {
			$uid = $user['uid'];
			foreach(table_common_member_crime::t()->fetch_all_by_uid_action($uid, [4, 5]) as $crime) {
				$crime['action'] = lang('forum/template', crime_action_ctl::$actions[$crime['action']]);
				$crime['dateline'] = dgmdate($crime['dateline'], 'u');
				$crime['username'] = dhtmlspecialchars($user['username']);
				$crime['reason'] = dhtmlspecialchars(htmlspecialchars_decode((string)$crime['reason'], ENT_QUOTES));
				$crime['groupexpiry'] = $user['groupexpiry'] ? dgmdate($user['groupexpiry'], 'u') : lang('forum/misc', 'never_expired');
				$crimelist[] = $crime;
			}
		}

		if(empty($crimelist)) {
			$search_no_result = 1;
		}

		// 加载模板并显示结果
		include_once template('misc/darkroom');
		exit;
	}
	$limit = $_G['tpp'];
	$cid = getgpc('cid') ? dintval($_GET['cid']) : 0;
	$crimelist = [];
	$rows = table_common_member_crime::t()->fetch_darkroom_page($cid, $limit + 1);
	$dataexist = (int)(count($rows) > $limit);
	if($dataexist) {
		array_pop($rows);
	}
	foreach($rows as $crime) {
		$cid = $crime['cid'];
		$crime['reason'] = htmlspecialchars_decode((string)$crime['reason'], ENT_QUOTES);
		$crime['action'] = lang('forum/template', crime_action_ctl::$actions[$crime['action']]);
		$crime['dateline'] = dgmdate($crime['dateline'], 'u');
		$crimelist[$crime['uid']] = $crime;
	}
	foreach(table_common_member::t()->fetch_all(array_keys($crimelist)) as $uid => $user) {
		if($user['groupid'] == 4 || $user['groupid'] == 5) {
			$crimelist[$uid]['username'] = $user['username'];
			$crimelist[$uid]['groupexpiry'] = $user['groupexpiry'] ? dgmdate($user['groupexpiry'], 'u') : lang('forum/misc', 'never_expired');
		} else {
			unset($crimelist[$uid]);
		}
	}
	if(getgpc('ajaxdata') === 'json') {
		showmessage($dataexist.'|'.$cid, '', array_values($crimelist));
	} else {
		foreach($crimelist as $uid => $entry) {
			$crimelist[$uid]['username'] = dhtmlspecialchars($entry['username']);
			$crimelist[$uid]['reason'] = dhtmlspecialchars($entry['reason']);
		}
		include_once template('misc/darkroom');
	}
	exit;
}
showmessage('undefined_action');
