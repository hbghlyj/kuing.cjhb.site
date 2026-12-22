<?php

/**
 * [Discuz!] (C)2001-2099 Discuz! Team
 * This is NOT a freeware, use is subject to license terms
 * https://license.discuz.vip
 */

if(!defined('MITFRAME_APP')) {
	exit('Access Denied');
}

const APPTYPEID = 100;

require './source/class/class_core.php';

$discuz = C::app();

$modarray = ['seccode', 'secqaa', 'initsys', 'invite', 'faq', 'report',
	'upload', 'stat', 'ranklist', 'buyinvitecode',
	'tag', 'diyhelp', 'mobile', 'patch', 'getatuser', 'imgcropper',
	'userstatus', 'secmobseccode', 'secemailseccode', 'share', 'wechat', 'i18n', 'darkroom', 'image', 'pwa'];

$modcachelist = [
	'ranklist' => ['forums', 'diytemplatename'],
];

$mod = getgpc('mod');
$mod = (empty($mod) || !in_array($mod, $modarray)) ? 'error' : $mod;

if(in_array($mod, ['seccode', 'secqaa', 'initsys', 'faq', 'upload', 'mobile', 'secmobseccode', 'secemailseccode', 'pwa'])) {
	define('ALLOWGUEST', 1);
}

$cachelist = [];
if(isset($modcachelist[$mod])) {
	$cachelist = $modcachelist[$mod];
}

$discuz->cachelist = $cachelist;

switch($mod) {
	case 'pwa':
		$discuz->init_user = false;
		$discuz->init_misc = false;
		// The manifest is public site metadata, not a visitor session.
		// Fall through to skip session and cron initialization.
	case 'secqaa':
	case 'userstatus':
	case 'seccode':
		$discuz->init_cron = false;
		$discuz->init_session = false;
		break;
	default:
		break;
}

$discuz->init();

if($discuz->init_session && isset($_GET['mod']) && !in_array($_GET['mod'], ['tag', 'patch', 'upload'])) {
	$discuz->reject_robot();
}

define('CURMODULE', $mod);
if($mod !== 'pwa') {
	runhooks();
}

require_once appfile('module/'.$mod);
