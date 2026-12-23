<?php

/**
 * [Discuz!] (C)2001-2099 Discuz! Team
 * This is NOT a freeware, use is subject to license terms
 * https://license.discuz.vip
 */

if(!defined('IN_DISCUZ') || !defined('IN_ADMINCP')) {
	exit('Access Denied');
}

if(!isfounder()) {
	cpmsg('noaccess_isfounder', '', 'error');
}

$uid = intval($_GET['uid'] ?? 0);
$username = trim($_GET['username'] ?? '');
if($username !== '') {
	$member = table_common_member::t()->fetch_by_username($username);
	$uid = $member ? intval($member['uid']) : -1;
}

$listquery = 'action=members&operation=pm'.($username !== '' ? '&username='.rawurlencode($username) : ($uid > 0 ? '&uid='.$uid : ''));
$listurl = ADMINSCRIPT.'?'.$listquery;

if(isset($_GET['plid'])) {
	$plid = intval($_GET['plid']);
	$listpage = max(1, intval($_GET['listpage'] ?? 1));
	$thread = $plid > 0 ? DB::fetch_first('SELECT plid, subject FROM %t WHERE plid=%d', ['common_pm_thread', $plid]) : [];
	if(!$thread) {
		cpmsg('members_pm_not_found', $listquery.'&page='.$listpage, 'error');
	}

	$ppp = 50;
	$count = DB::result_first('SELECT COUNT(*) FROM %t WHERE plid=%d', ['common_pm_message', $plid]);
	$page = min($page, max(1, (int)ceil($count / $ppp)));
	$messages = DB::fetch_all('SELECT pmid, authorid, message, dateline FROM %t WHERE plid=%d ORDER BY dateline, pmid LIMIT %d,%d', [
		'common_pm_message', $plid, ($page - 1) * $ppp, $ppp,
	]);
	$authors = table_common_member::t()->fetch_all_username_by_uid(array_unique(array_column($messages, 'authorid')));
	$multipage = multi($count, $ppp, $page, $listurl.'&plid='.$plid.'&listpage='.$listpage);

	dheader('Cache-Control: private, no-store');
	shownav('user', 'menu_members_pm');
	showsubmenu('members_pm_view', [], '<a id="pm-detail-back" href="'.dhtmlspecialchars($listurl.'&page='.$listpage).'">'.cplang('return').'</a>');
	showtableheader('members_pm_subject', 'fixpadding', 'id="pm-detail"');
	showtablerow('', 'colspan="3"', '<strong>'.dhtmlspecialchars($thread['subject']).'</strong> (#'.$plid.')');
	showtablerow('class="header"', ['class="td25"', '', 'class="td25"'], [cplang('author'), cplang('message'), cplang('time')]);
	foreach($messages as $message) {
		$authorid = intval($message['authorid']);
		$author = isset($authors[$authorid]) ? '<a href="home.php?mod=space&uid='.$authorid.'" target="_blank">'.dhtmlspecialchars($authors[$authorid]).'</a> (#'.$authorid.')' : '#'.$authorid;
		showtablerow('data-pmid="'.intval($message['pmid']).'"', ['', 'style="white-space: pre-wrap; overflow-wrap: anywhere;"', ''], [
			$author,
			dhtmlspecialchars($message['message']),
			dgmdate($message['dateline'], 'Y-m-d H:i:s'),
		]);
	}
	if(!$messages) {
		showtablerow('', 'colspan="3"', cplang('members_pm_no_messages'));
	}
	if($multipage) {
		showtablerow('', 'colspan="3"', '<div class="cuspages right">'.$multipage.'</div>');
	}
	showtablefooter();
	return;
}

if(submitcheck('pmsubmit')) {
	$deleted = native_pm::deleteThreadsByAdmin($_GET['deleteplid']);
	cpmsg('members_pm_delete_succeed', 'action=members&operation=pm'.($username !== '' ? '&username='.rawurlencode($username) : ($uid > 0 ? '&uid='.$uid : '')).'&page='.$page, 'succeed', ['number' => $deleted]);
}

$where = $uid ? 'WHERE EXISTS (SELECT 1 FROM '.DB::table('common_pm_member').' pm_member WHERE pm_member.plid=t.plid AND pm_member.uid='.intval($uid).')' : '';
$ppp = 50;
$start = ($page - 1) * $ppp;
$count = DB::result_first('SELECT COUNT(*) FROM %t t %i', ['common_pm_thread', $where]);
$threads = DB::fetch_all('SELECT t.*, (SELECT COUNT(*) FROM %t p WHERE p.plid=t.plid) AS messagecount, (SELECT GROUP_CONCAT(m.uid ORDER BY m.uid SEPARATOR \',\') FROM %t m WHERE m.plid=t.plid) AS memberids FROM %t t %i ORDER BY t.lastdateline DESC %i', [
	'common_pm_message', 'common_pm_member', 'common_pm_thread', $where, DB::limit($start, $ppp),
]);

$memberids = [];
foreach($threads as $thread) {
	$memberids = array_merge($memberids, dintval(explode(',', $thread['memberids']), true));
}
$members = $memberids ? table_common_member::t()->fetch_all_username_by_uid(array_unique($memberids)) : [];
$multipage = multi($count, $ppp, $page, $listurl);

shownav('user', 'menu_members_pm');
showsubmenu('menu_members_pm');
showformheader('', '', 'pmsearchform', 'get');
showhiddenfields(['action' => 'members', 'operation' => 'pm']);
showtableheader('members_pm_search');
showsetting('members_pm_search_uid', 'uid', $uid > 0 ? $uid : '', 'text');
showsetting('members_pm_search_username', 'username', $username, 'text');
showsubmit('searchsubmit', 'search');
showtablefooter();
showformfooter();

showformheader('members&operation=pm', '', 'pmform');
showhiddenfields(['uid' => $uid > 0 ? $uid : '', 'username' => $username, 'page' => $page]);
showtableheader('members_pm', 'fixpadding');
showsubmit('pmsubmit', 'delete', '', '', $multipage, false, "onclick=\"return confirm('".cplang('members_pm_delete_confirm')."');\"");
showtablerow('class="header"', ['', 'class="td24"', 'class="td25"', '', '', 'class="td23"'], [
	'<input type="checkbox" class="checkbox" name="chkall" onclick="checkAll(\'prefix\', this.form, \'deleteplid\')">',
	cplang('members_pm_type'), cplang('members_pm_members'), cplang('members_pm_subject'), cplang('members_pm_summary'), cplang('members_pm_messages'),
]);
foreach($threads as $thread) {
	$names = [];
	foreach(dintval(explode(',', $thread['memberids']), true) as $memberid) {
		$names[] = isset($members[$memberid]) ? '<a href="home.php?mod=space&uid='.$memberid.'" target="_blank">'.dhtmlspecialchars($members[$memberid]).'</a>' : '#'.$memberid;
	}
	showtablerow('', ['', '', '', '', '', ''], [
		'<input type="checkbox" class="checkbox" name="deleteplid[]" value="'.$thread['plid'].'">',
		$thread['pmtype'] == 2 ? cplang('members_pm_type_chat') : cplang('members_pm_type_private'),
		implode(', ', $names),
		dhtmlspecialchars($thread['subject']),
		dhtmlspecialchars(cutstr(strip_tags($thread['lastsummary']), 120, '...')).'<br><span class="lightfont">'.dgmdate($thread['lastdateline'], 'u').'</span>',
		intval($thread['messagecount']).' <a href="'.dhtmlspecialchars($listurl.'&plid='.intval($thread['plid']).'&listpage='.$page).'">'.cplang('members_pm_view').'</a>',
	]);
}
if(!$threads) {
	showtablerow('', '', '<div class="infobox">'.cplang('members_pm_empty').'</div>');
}
showtablefooter();
showformfooter();
