<?php

/**
 * [Discuz!] (C)2001-2099 Discuz! Team
 * This is NOT a freeware, use is subject to license terms
 * https://license.discuz.vip
 */

if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class discuz_application extends discuz_base {


	public $mem = null;

	public $session = null;

	public $config = [];

	public $var = [];

	public $cachelist = [];

	public $init_db = true;
	public $init_setting = true;
	public $init_user = true;
	public $init_session = true;
	public $init_cron = true;
	public $init_misc = true;
	public $init_mobile = true;

	protected $initated = false;

	protected $superglobal = [
		'GLOBALS' => 1,
		'_GET' => 1,
		'_POST' => 1,
		'_REQUEST' => 1,
		'_COOKIE' => 1,
		'_SERVER' => 1,
		'_ENV' => 1,
		'_FILES' => 1,
	];

	static function &instance() {
		static $object;
		if(empty($object)) {
			$object = new self();
		}
		return $object;
	}

	public function __construct() {
		$this->_init_cnf();
		$this->_init_env();
		$this->_init_config();
		$this->_init_input();
		$this->_init_output();
	}

	public function init() {
		if(!$this->initated) {
			$this->_init_db();
			$this->_init_setting();
			$this->_init_user();
			$this->_init_session();
			$this->_init_mobile();
			$this->_init_cron();
			$this->_init_misc();
			$this->_init_platform();
		}
		$this->initated = true;
	}

	private function _detect_i18n() {
		$languages = [];
		foreach(explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') as $position => $entry) {
			if(!preg_match('/^\s*([a-zA-Z*][a-zA-Z0-9_-]*)(?:\s*;\s*q=([01](?:\.\d+)?))?\s*$/', $entry, $matches)) {
				continue;
			}
			$languages[] = [
				'tag' => strtolower(str_replace('_', '-', $matches[1])),
				'quality' => isset($matches[2]) ? (float)$matches[2] : 1.0,
				'position' => $position,
			];
		}
		usort($languages, function($left, $right) {
			return $right['quality'] <=> $left['quality'] ?: $left['position'] <=> $right['position'];
		});
		foreach($languages as $language) {
			if($language['quality'] <= 0) {
				continue;
			}
			if(str_starts_with($language['tag'], 'zh')) {
				return preg_match('/(?:^|-)(?:tw|hk|mo|hant)(?:-|$)/', $language['tag']) ? 'TC' : 'SC';
			}
			return 'EN';
		}
		return 'EN';
	}

	private function _init_platform() {
		if(!defined('IN_ADMINCP')) {
			return '';
		}
		if(!empty($_GET['platform'])) {
			$_p = strpos($_GET['platform'], '?');
			if($_p !== false) {
				parse_str(substr($_GET['platform'], $_p + 1), $_get);
				$_platform_ = substr($_GET['platform'], 0, $_p);
				$_GET += $_get;
				$_p = strpos($_SERVER['QUERY_STRING'], '?');
				$_SERVER['QUERY_STRING'] = substr($_SERVER['QUERY_STRING'], $_p + 1);
			} else {
				$_platform_ = $_GET['platform'];
				parse_str($_SERVER['QUERY_STRING'], $_query);
				unset($_query['platform']);
				$_SERVER['QUERY_STRING'] = http_build_query($_query);
			}
			unset($_GET['platform']);
		} else {
			$_platform_ = getglobal('cache/admin/default_platform') ?: 'system';
		}
		define('PLATFORM', $_platform_);
	}

	private function _init_env() {
		error_reporting(E_ERROR);

		define('ICONV_ENABLE', function_exists('iconv'));
		define('MB_ENABLE', function_exists('mb_convert_encoding'));
		define('EXT_OBGZIP', function_exists('ob_gzhandler'));

		define('TIMESTAMP', time());
		$this->_timezone_set();

		if(!defined('DISCUZ_CORE_FUNCTION') && !@include(DISCUZ_ROOT.'./source/function/function_core.php')) {
			exit('function_core.php is missing');
		}

		if(!defined('DISCUZ_LOG_FUNCTION') && !@include(DISCUZ_ROOT.'./source/function/function_log.php')) {
			exit('function_log.php is missing');
		}

		if(function_exists('ini_get')) {
			$memorylimit = @ini_get('memory_limit');
			if($memorylimit && return_bytes($memorylimit) < 33554432 && function_exists('ini_set')) {
				ini_set('memory_limit', '128m');
			}
		}

		foreach($GLOBALS as $key => $value) {
			if(!isset($this->superglobal[$key])) {
				$GLOBALS[$key] = null;
				unset($GLOBALS[$key]);
			}
		}

		if(!defined('APPTYPEID')) {
			define('APPTYPEID', 0);
		}

		if(!defined('MITFRAME_APP')) {
			define('MITFRAME_APP', '');
		}

		if(!defined('CURSCRIPT')) {
			define('CURSCRIPT', MITFRAME_APP);
		}

		global $_G;
		$_G = [
			'uid' => 0,
			'username' => '',
			'adminid' => 0,
			'groupid' => 1,
			'sid' => '',
			'formhash' => '',
			'connectguest' => 0,
			'i18n' => $this->_detect_i18n(),
			'timestamp' => TIMESTAMP,
			'starttime' => microtime(true),
			'clientip' => $this->_get_client_ip(),
			'remoteport' => $_SERVER['REMOTE_PORT'],
			'referer' => '',
			'charset' => '',
			'gzipcompress' => '',
			'authkey' => '',
			'timenow' => [],
			'widthauto' => 0,
			'disabledwidthauto' => 0,

			'PHP_SELF' => '',
			'siteurl' => '',
			'siteroot' => '',
			'siteport' => '',

			'pluginrunlist' => !defined('PLUGINRUNLIST') ? [] : explode(',', PLUGINRUNLIST),

			'config' => & $this->config,
			'setting' => [],
			'member' => [],
			'group' => [],
			'cookie' => [],
			'style' => [],
			'cache' => [],
			'session' => [],
			'lang' => [],

			'fid' => 0,
			'tid' => 0,
			'forum' => [],
			'thread' => [],
			'rssauth' => '',

			'home' => [],
			'space' => [],

			'block' => [],
			'article' => [],

			'action' => [
				'action' => APPTYPEID,
				'fid' => 0,
				'tid' => 0,
			],

			'mobile' => '',
			'notice_structure' => [
				'mypost' => ['post', 'pcomment', 'activity', 'reward', 'goods', 'at'],
				'interactive' => ['poke', 'friend', 'wall', 'comment', 'click', 'sharenotice'],
				'system' => ['system', 'credit', 'group', 'verify', 'magic', 'task', 'show', 'group', 'pusearticle', 'mod_member', 'blog', 'article'],
				'manage' => ['mod_member', 'report', 'pmreport'],
				'app' => [],
			],
			'mobiletpl' => ['1' => 'touch', '2' => 'touch', 'yes' => 'touch'],
		];
		$_G['PHP_SELF'] = dhtmlspecialchars($this->_get_script_url());
		$_G['basescript'] = CURSCRIPT;
		$_G['basefilename'] = basename($_G['PHP_SELF']);
		$sitepath = substr($_G['PHP_SELF'], 0, strrpos($_G['PHP_SELF'], '/'));
		if(defined('IN_API')) {
			$sitepath = preg_replace('/\/api\/?.*?$/i', '', $sitepath);
		}
		if(defined('IN_NEWMOBILE')) {
			$sitepath = preg_replace('/\/m/i', '', $sitepath);
		}
		$_G['isHTTPS'] = !empty($_G['config']['output']['forcehttps']) || $this->_is_https();
		$_G['scheme'] = 'http'.($_G['isHTTPS'] ? 's' : '');
		$_G['siteurl'] = dhtmlspecialchars($_G['scheme'].'://'.$_SERVER['HTTP_HOST'].$sitepath.'/');

		$url = parse_url($_G['siteurl']);
		$_G['siteroot'] = $url['path'] ?? '';
		$_G['siteport'] = empty($_SERVER['SERVER_PORT']) || $_SERVER['SERVER_PORT'] == '80' || $_SERVER['SERVER_PORT'] == '443' ? '' : ':'.$_SERVER['SERVER_PORT'];

		if(defined('SUB_DIR')) {
			$_G['siteurl'] = str_replace(SUB_DIR, '/', $_G['siteurl']);
			$_G['siteroot'] = str_replace(SUB_DIR, '/', $_G['siteroot']);
		}

		$this->var = &$_G;
	}

	private function _get_script_url() {
		if(!isset($this->var['PHP_SELF'])) {
			$scriptName = basename($_SERVER['SCRIPT_FILENAME']);
			if(basename($_SERVER['SCRIPT_NAME']) === $scriptName) {
				$this->var['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
			} else if(basename($_SERVER['PHP_SELF']) === $scriptName) {
				$this->var['PHP_SELF'] = $_SERVER['PHP_SELF'];
			} else if(isset($_SERVER['ORIG_SCRIPT_NAME']) && basename($_SERVER['ORIG_SCRIPT_NAME']) === $scriptName) {
				$this->var['PHP_SELF'] = $_SERVER['ORIG_SCRIPT_NAME'];
			} else if(($pos = strpos($_SERVER['PHP_SELF'], '/'.$scriptName)) !== false) {
				$this->var['PHP_SELF'] = substr($_SERVER['SCRIPT_NAME'], 0, $pos).'/'.$scriptName;
			} else if(isset($_SERVER['DOCUMENT_ROOT']) && str_starts_with($_SERVER['SCRIPT_FILENAME'], $_SERVER['DOCUMENT_ROOT'])) {
				$this->var['PHP_SELF'] = str_replace('\\', '/', str_replace($_SERVER['DOCUMENT_ROOT'], '', $_SERVER['SCRIPT_FILENAME']));
				$this->var['PHP_SELF'][0] != '/' && $this->var['PHP_SELF'] = '/'.$this->var['PHP_SELF'];
			} else {
				system_error('request_tainting');
			}
		}
		return $this->var['PHP_SELF'];
	}

	private function _init_input() {
		if(isset($_GET['GLOBALS']) || isset($_POST['GLOBALS']) || isset($_COOKIE['GLOBALS']) || isset($_FILES['GLOBALS'])) {
			system_error('request_tainting');
		}

		if(!empty($_COOKIE['token'])) {
			$m = new memory_driver_redis();
			if(!empty($this->var['config']['memory']['redis'])) {
				$m->init($this->var['config']['memory']['redis']);
				if($m->enable) {
					$data = dunserialize($m->get('rToken_'.$_COOKIE['token']));
					if(is_array($data) && !empty($data['_session'])) {
						$cookies = dunserialize(base64_decode($data['_session']));
						if(is_array($cookies)
							&& !empty($cookies[$this->config['cookie']['cookiepre'].'auth'])
							&& !empty($cookies[$this->config['cookie']['cookiepre'].'saltkey'])) {
							$_COOKIE[$this->config['cookie']['cookiepre'].'auth'] = $cookies[$this->config['cookie']['cookiepre'].'auth'];
							$_COOKIE[$this->config['cookie']['cookiepre'].'saltkey'] = $cookies[$this->config['cookie']['cookiepre'].'saltkey'];
							unset($cookies);
						}
					}
				}
			}
		}

		$prelength = strlen($this->config['cookie']['cookiepre']);
		foreach($_COOKIE as $key => $val) {
			if(substr($key, 0, $prelength) == $this->config['cookie']['cookiepre']) {
				$this->var['cookie'][substr($key, $prelength)] = $val;
			}
		}


		if($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST)) {
			foreach($_POST as $k => $v) {
				$_GET[$k] = $v;
			}
		}

		if(isset($_GET['page'])) {
			$_GET['page'] = rawurlencode($_GET['page']);
		}

		if(!(!empty($_GET['handlekey']) && preg_match('/^\w+$/', $_GET['handlekey']))) {
			unset($_GET['handlekey']);
		}

		if(isset($_GET['modthreadkey']) && !preg_match('/^\w+$/', $_GET['modthreadkey'])) {
			unset($_GET['modthreadkey']);
		}

		$this->var['mod'] = empty($_GET['mod']) ? '' : dhtmlspecialchars($_GET['mod']);
		$this->var['inajax'] = empty($_GET['inajax']) ? 0 : (empty($this->var['config']['output']['ajaxvalidate']) ? 1 : ($_SERVER['REQUEST_METHOD'] == 'GET' && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest' || $_SERVER['REQUEST_METHOD'] == 'POST' ? 1 : 0));
		$this->var['page'] = empty($_GET['page']) ? 1 : max(1, intval($_GET['page']));
		$this->var['sid'] = $this->var['cookie']['sid'] = isset($this->var['cookie']['sid']) ? dhtmlspecialchars($this->var['cookie']['sid']) : '';

		if(empty($this->var['cookie']['saltkey'])) {
			$this->var['cookie']['saltkey'] = random(8);
			dsetcookie('saltkey', $this->var['cookie']['saltkey'], 86400 * 30, 1, 1);
		}
		$this->var['authkey'] = md5($this->var['config']['security']['authkey'].$this->var['cookie']['saltkey']);

	}

	private function _init_cnf() {// 新增本方法用于预先加载配置文件，便于在初始化环境时通过$this->config使用配置文件内选项控制初始化流程

		$_config = [];
		@include DISCUZ_ROOT.'./config/config_global.php';
		if(empty($_config)) {
			if(!file_exists(DISCUZ_DATA.'./install.lock')) {
				header('location: install/');
				exit;
			} else {
				exit('config_global.php is missing');
			}
		}

		$this->config = &$_config;

	}

	private function _init_config() {// 原有的基于配置文件设置站点的方法保留原方法名，改为使用$this->var['config']对config进行读写

		if(empty($this->var['config']['security']['authkey'])) {
			$this->var['config']['security']['authkey'] = md5($this->var['config']['cookie']['cookiepre'].$this->var['config']['db'][1]['dbname']);
		}

		if(empty($this->var['config']['debug']) || !file_exists(libfile('function/debug'))) {
			define('DISCUZ_DEBUG', false);
			error_reporting(0);
		} elseif($this->var['config']['debug'] === 1 || $this->var['config']['debug'] === 2 || !empty($_REQUEST['debug']) && $_REQUEST['debug'] === $this->var['config']['debug']) {
			define('DISCUZ_DEBUG', true);
			error_reporting(E_ERROR);
			if($this->var['config']['debug'] === 2) {
				error_reporting(E_ALL);
			}
		} else {
			define('DISCUZ_DEBUG', false);
			error_reporting(0);
		}

		$staticurl = !empty($this->var['config']['output']['staticurl']) ? $this->var['config']['output']['staticurl'] : 'static/';
		if(defined('IN_RESTFUL') && !preg_match('/^(https?:)?\/\//i', $staticurl)) {
			$staticurl = $this->var['siteurl'].$staticurl;
		}
		define('STATICURL', $staticurl);
		$this->var['staticurl'] = STATICURL;

		if(!str_starts_with($this->var['config']['cookie']['cookiepath'], '/')) {
			$this->var['config']['cookie']['cookiepath'] = '/'.$this->var['config']['cookie']['cookiepath'];
		}
		$this->var['config']['cookie']['cookiepre'] = $this->var['config']['cookie']['cookiepre'].substr(md5($this->var['config']['cookie']['cookiepath'].'|'.$this->var['config']['cookie']['cookiedomain']), 0, 4).'_';

	}

	private function _init_output() {

		setglobal('charset', $this->config['output']['charset']);
		define('CHARSET', $this->config['output']['charset']);

		if(defined('IN_RESTFUL')) {
			return;
		}

		if($this->config['security']['attackevasive'] && (!defined('CURSCRIPT') || !in_array($this->var['mod'], ['seccode', 'secqaa', 'upload']) && !defined('DISABLEDEFENSE'))) {
			require_once childfile('security', 'global/core');
		}

		if(!empty($_SERVER['HTTP_ACCEPT_ENCODING']) && !str_contains($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip')) {
			$this->config['output']['gzip'] = false;
		}

		$allowgzip = $this->config['output']['gzip'] && empty($this->var['inajax']) && $this->var['mod'] != 'attachment' && EXT_OBGZIP;
		setglobal('gzipcompress', $allowgzip);

		if(!ob_start($allowgzip ? 'ob_gzhandler' : null)) {
			ob_start();
		}

		if($this->config['output']['forceheader']) {
			@header('Content-Type: text/html; charset='.CHARSET);
		}

		if($this->var['isHTTPS'] && isset($this->config['output']['upgradeinsecure']) && $this->config['output']['upgradeinsecure']) {
			@header('Content-Security-Policy: upgrade-insecure-requests');
		}

	}

	public function reject_robot() {
		if(defined('IS_ROBOT')&&IS_ROBOT){
			exit(header("HTTP/1.1 403 Forbidden"));
		}
	}

	private function _xss_check() {
		static $check = ['CONTENT-TRANSFER-ENCODING'];
		$formhashchecked = false;

	if(isset($_GET['formhash']) && $_GET['formhash'] !== formhash()) {
			header('HTTP/1.1 302 Found');// 修复多次点击退出时偶发"您当前的访问请求当中含有非法字符，已经被系统拒绝"的Bug
			header('Location: index.php');
			exit();
		}
		if((isset($_GET['formhash']) && $_GET['formhash'] === formhash()) || (isset($_POST['formhash']) && $_POST['formhash'] === formhash())) {
			$formhashchecked = true;
		}

		if($_SERVER['REQUEST_METHOD'] == 'GET') {
			$temp = $_SERVER['REQUEST_URI'];
		} elseif(!$formhashchecked) {
			$temp = $_SERVER['REQUEST_URI'].http_build_query($_POST);
		} else {
			$temp = '';
		}

		if(!empty($temp)) {
			$temp = strtoupper(urldecode(urldecode($temp)));
			foreach($check as $str) {
				if(str_contains($temp, $str)) {
					system_error('request_tainting');
				}
			}
		}

		return true;
	}

	private function _is_https() {
		// PHP 标准服务器变量
		if(isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) != 'off') {
			return true;
		}
		// X-Forwarded-Proto 事实标准头部, 用于反代透传 HTTPS 状态
		if(isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) == 'https') {
			return true;
		}
		// 阿里云全站加速私有 HTTPS 状态头部
		// Git 意见反馈 https://gitee.com/Discuz/DiscuzX/issues/I3W5GP
		if(isset($_SERVER['HTTP_X_CLIENT_SCHEME']) && strtolower($_SERVER['HTTP_X_CLIENT_SCHEME']) == 'https') {
			return true;
		}
		// 西部数码建站助手私有 HTTPS 状态头部
		// 官网意见反馈 https://discuz.dismall.com/thread-3849819-1-1.html
		if(isset($_SERVER['HTTP_FROM_HTTPS']) && strtolower($_SERVER['HTTP_FROM_HTTPS']) != 'off') {
			return true;
		}
		// 服务器端口号兜底判断
		if(isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) {
			return true;
		}
		return false;
	}

	private function _get_client_ip() {
		$ip = $_SERVER['REMOTE_ADDR'];
		if(!array_key_exists('security', $this->config) || !$this->config['security']['onlyremoteaddr']) {
			if(array_key_exists('ipgetter', $this->config) && !empty($this->config['ipgetter']['setting'])) {
				$s = empty($this->config['ipgetter'][$this->config['ipgetter']['setting']]) ? [] : $this->config['ipgetter'][$this->config['ipgetter']['setting']];
				$c = 'ip_getter_'.$this->config['ipgetter']['setting'];
				$r = $c::get($s);
				$ip = ip::validate_ip($r) ? $r : $ip;
			} elseif(isset($_SERVER['HTTP_CLIENT_IP']) && ip::validate_ip($_SERVER['HTTP_CLIENT_IP'])) {
				$ip = $_SERVER['HTTP_CLIENT_IP'];
			} elseif(isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
				if(strpos($_SERVER['HTTP_X_FORWARDED_FOR'], ',') > 0) {
					$exp = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
					$ip = ip::validate_ip(trim($exp[0])) ? $exp[0] : $ip;
				} else {
					$ip = ip::validate_ip($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : $ip;
				}
			}
		}
		return $ip;
	}

	private function _init_db() {
		if($this->init_db || $this->init_setting) {
			if($this->config['db']['driver'] == 'pdo' && class_exists('PDO')) {
				$driver = 'db_driver_pdo';
				if(getglobal('config/db/slave')) {
					$driver = 'db_driver_pdo_slave';
				}
				$this->var['db_driver'] = 'pdo';
			} else {
				$driver = 'db_driver_mysqli';
				if(getglobal('config/db/slave')) {
					$driver = 'db_driver_mysqli_slave';
				}
				$this->var['db_driver'] = 'mysqli';
			}

			$this->var['mysql_driver'] = $driver;
			DB::init($driver, $this->config['db']);
		}
	}

	private function _is_malformed_php_path($url) {
		if(empty($url)) {
			return false;
		}
		$path = parse_url(html_entity_decode($url, ENT_QUOTES), PHP_URL_PATH);
		if(!is_string($path)) {
			return false;
		}
		return (bool)preg_match('#/(?:forum|home|member|misc)\.php/#i', rawurldecode($path));
	}

	private function _init_session() {
		if (empty($_SERVER['HTTP_USER_AGENT']) || strlen($_SERVER['HTTP_USER_AGENT']) < 2) {
			define('IS_ROBOT', 'UnusualUserAgentHeader');
		} elseif(!$this->var['uid'] && $this->_is_malformed_php_path($_SERVER['REQUEST_URI'] ?? '')) {
			define('IS_ROBOT', 'MalformedPhpPath');
		} else {
			// https://networksdb.io/ip-addresses-of/alibaba-cloud-singapore-private-ltd
			static $cidrs_array = array("Alibaba Cloud Singapore" => ['43.0.0.0/9','8.128.0.0/10','8.208.0.0/12','161.117.0.0/16','170.33.0.0/16','149.129.0.0/16','103.206.40.0/22','14.1.112.0/22','185.218.176.0/22'],
			// https://www.ip2location.com/as45102
			"Alibaba CN Net" => ['5.181.224.0/23','8.208.0.0/17','8.208.128.0/21','8.208.140.0/22','8.208.144.0/20','8.208.160.0/19','8.208.192.0/18','8.209.0.0/19','8.209.36.0/22','8.209.40.0/21','8.209.48.0/20','8.209.64.0/19','8.209.96.0/20','8.209.112.0/21','8.209.120.0/23','8.209.123.0/24','8.209.124.0/22','8.209.128.0/17','8.210.0.0/16','8.211.0.0/17','8.211.128.0/18','8.211.192.0/19','8.211.224.0/22','8.211.232.0/21','8.211.240.0/20','8.212.0.0/18','8.212.64.0/20','8.212.80.0/21','8.212.88.0/22','8.212.92.0/24','8.212.94.0/23','8.212.96.0/22','8.212.104.0/21','8.212.112.0/20','8.212.128.0/19','8.212.160.0/20','8.212.176.0/21','8.212.188.0/22','8.212.192.0/18','8.213.0.0/17','8.213.128.0/19','8.213.160.0/21','8.213.176.0/20','8.213.192.0/18','8.214.0.0/17','8.214.128.0/19','8.214.164.0/22','8.214.168.0/21','8.214.176.0/20','8.214.192.0/18','8.215.0.0/17','8.215.128.0/19','8.215.160.0/22','8.215.168.0/21','8.215.176.0/20','8.215.192.0/18','8.216.0.0/18','8.216.64.0/21','8.216.72.0/22','8.216.80.0/20','8.216.96.0/19','8.216.128.0/17','8.217.0.0/16','8.218.0.0/15','8.220.64.0/19','8.220.96.0/20','8.220.112.0/21','8.220.120.0/22','8.220.128.0/19','8.220.160.0/21','8.220.171.0/24','8.220.172.0/22','8.220.176.0/20','8.220.192.0/19','8.220.224.0/21','8.220.232.0/22','8.220.240.0/21','8.221.0.0/17','8.221.128.0/20','8.221.144.0/21','8.221.156.0/22','8.221.160.0/19','8.221.192.0/18','8.222.0.0/15','14.1.112.0/22','43.91.0.0/16','43.96.3.0/24','43.96.4.0/23','43.96.7.0/24','43.96.8.0/24','43.96.10.0/23','43.96.20.0/22','43.96.24.0/23','43.96.32.0/22','43.96.40.0/24','43.96.66.0/23','43.96.68.0/22','43.96.72.0/22','43.96.80.0/23','43.96.85.0/24','43.96.88.0/24','43.96.96.0/24','43.96.100.0/23','43.96.102.0/24','43.98.0.0/15','43.100.0.0/15','43.104.0.0/15','43.108.0.0/17','45.196.28.0/24','45.199.179.0/24','47.52.0.0/16','47.56.0.0/16','47.57.0.0/17','47.57.128.0/18','47.57.192.0/22','47.57.196.0/24','47.57.198.0/23','47.57.200.0/22','47.57.204.0/23','47.57.206.0/24','47.57.208.0/20','47.57.224.0/19','47.74.0.0/15','47.76.0.0/16','47.77.0.0/20','47.77.16.0/21','47.77.24.0/22','47.77.32.0/19','47.77.64.0/19','47.77.96.0/20','47.77.128.0/17','47.78.0.0/16','47.79.0.0/17','47.79.128.0/19','47.79.192.0/18','47.80.0.0/15','47.82.0.0/17','47.83.0.0/16','47.84.0.0/15','47.86.0.0/16','47.87.0.0/20','47.87.16.0/21','47.87.25.0/24','47.87.26.0/23','47.87.29.0/24','47.87.30.0/23','47.87.32.0/19','47.87.64.0/21','47.87.80.0/20','47.87.96.0/19','47.87.128.0/20','47.87.144.0/21','47.87.156.0/22','47.87.160.0/19','47.87.192.0/19','47.87.224.0/21','47.87.232.0/22','47.88.0.0/16','47.89.0.0/18','47.89.72.0/21','47.89.80.0/22','47.89.84.0/24','47.89.88.0/23','47.89.90.0/24','47.89.92.0/22','47.89.96.0/20','47.89.122.0/23','47.89.124.0/23','47.89.128.0/17','47.90.0.0/17','47.90.128.0/19','47.90.160.0/21','47.90.168.0/22','47.90.176.0/20','47.90.192.0/18','47.91.0.0/16','47.235.0.0/21','47.235.8.0/22','47.235.12.0/23','47.235.16.0/24','47.235.18.0/23','47.235.20.0/22','47.235.24.0/23','47.235.27.0/24','47.235.28.0/22','47.236.0.0/17','47.236.128.0/18','47.236.192.0/20','47.236.208.0/21','47.236.220.0/22','47.236.224.0/19','47.237.0.0/17','47.237.128.0/18','47.237.192.0/19','47.237.224.0/20','47.237.240.0/21','47.237.249.0/24','47.237.250.0/23','47.237.252.0/22','47.238.0.0/20','47.238.16.0/21','47.238.28.0/22','47.238.32.0/19','47.238.64.0/18','47.238.128.0/17','47.239.0.0/16','47.240.0.0/14','47.244.0.0/16','47.245.0.0/17','47.245.128.0/20','47.245.144.0/21','47.245.152.0/22','47.245.160.0/19','47.245.192.0/20','47.245.208.0/21','47.245.216.0/22','47.245.224.0/19','47.246.32.0/22','47.246.66.0/23','47.246.68.0/23','47.246.72.0/21','47.246.80.0/24','47.246.82.0/23','47.246.84.0/22','47.246.88.0/23','47.246.91.0/24','47.246.92.0/23','47.246.96.0/22','47.246.101.0/24','47.246.102.0/23','47.246.104.0/21','47.246.120.0/24','47.246.122.0/23','47.246.124.0/23','47.246.128.0/23','47.246.131.0/24','47.246.132.0/23','47.246.135.0/24','47.246.136.0/21','47.246.144.0/22','47.246.150.0/23','47.246.152.0/22','47.246.157.0/24','47.246.158.0/23','47.246.160.0/23','47.246.162.0/24','47.246.164.0/22','47.246.168.0/21','47.246.176.0/20','47.246.192.0/21','47.250.0.0/18','47.250.68.0/22','47.250.72.0/21','47.250.80.0/20','47.250.96.0/21','47.250.108.0/22','47.250.112.0/20','47.250.128.0/17','47.251.0.0/17','47.251.132.0/22','47.251.136.0/21','47.251.144.0/20','47.251.160.0/19','47.251.196.0/22','47.251.200.0/21','47.251.208.0/20','47.251.224.0/19','47.252.0.0/16','47.253.0.0/18','47.253.64.0/19','47.253.96.0/20','47.253.112.0/21','47.253.120.0/22','47.253.128.0/17','47.254.0.0/16','59.82.136.0/23','103.81.187.0/24','110.76.21.0/24','110.76.23.0/24','116.251.64.0/18','139.95.0.0/20','139.95.16.0/22','139.95.64.0/24','140.205.1.0/24','140.205.122.0/24','147.139.0.0/17','147.139.128.0/18','147.139.192.0/19','147.139.224.0/20','147.139.240.0/21','147.139.248.0/22','149.129.0.0/20','149.129.16.0/23','149.129.32.0/19','149.129.64.0/18','149.129.192.0/18','156.227.20.0/24','156.236.12.0/24','156.236.17.0/24','156.240.77.0/24','156.245.1.0/24','161.117.0.0/16','170.33.32.0/22','170.33.64.0/23','170.33.66.0/24','170.33.68.0/23','170.33.80.0/22','170.33.84.0/23','170.33.86.0/24','170.33.104.0/22','170.33.136.0/23','170.33.138.0/24','198.11.128.0/20','198.11.145.0/24','198.11.146.0/23','198.11.148.0/22','198.11.152.0/21','198.11.160.0/19','202.144.199.0/24','203.107.64.0/22','203.107.68.0/24','205.204.96.0/19','223.5.5.0/24','223.6.6.0/24'],
			// https://www.ip2location.com/as7941
			"Internet Archive" => ['207.241.224.0/20','207.241.224.0/24','207.241.234.0/24','207.241.237.0/24','208.70.24.0/21', '2620:0:9c0::/48']);
			foreach($cidrs_array as $user_agent_keyword => $cidrs) {
				if (ip::check_ip($this->var['clientip'], $cidrs)) {
					DB::query('UPDATE %t SET last_seen_at = UNIX_TIMESTAMP(), seen_count = seen_count + 1, category = %s WHERE user_agent_keyword = %s', ['common_robot_user_agents', $_SERVER['HTTP_X_KNOWN_BOT'] ?? '', $user_agent_keyword]);
					define('IS_ROBOT', value: $user_agent_keyword . "\t");
					break;
				}
			}
			if(!defined('IS_ROBOT')) {
				$robot_entry = DB::fetch_first("SELECT id,first_seen_at,user_agent_keyword FROM %t WHERE %s LIKE CONCAT(%s, user_agent_keyword, %s) ORDER BY LENGTH(user_agent_keyword) DESC, seen_count DESC LIMIT 1",array('common_robot_user_agents', $_SERVER['HTTP_USER_AGENT'], '%', '%'));
				// Check HTTP_X_KNOWN_BOT header (e.g., from Cloudflare)
				if (isset($_SERVER['HTTP_X_KNOWN_BOT'])) {
					if ($robot_entry) {
						DB::query('UPDATE %t SET last_seen_at = UNIX_TIMESTAMP(), seen_count = seen_count + 1, category = %s '.
						($robot_entry['first_seen_at'] ? '' : ', first_seen_at = UNIX_TIMESTAMP()').
						' WHERE id = %d', ['common_robot_user_agents', $_SERVER['HTTP_X_KNOWN_BOT'], $robot_entry['id']]);
						define('IS_ROBOT', $robot_entry['user_agent_keyword'] . "\t");
					} else {
						define('IS_ROBOT', $_SERVER['HTTP_X_KNOWN_BOT'] . "\t");
					}
				} elseif ($robot_entry) {
					DB::query('UPDATE %t SET last_seen_at=UNIX_TIMESTAMP(), seen_count = seen_count + 1'.
					($robot_entry['first_seen_at'] ? '' : ', first_seen_at = UNIX_TIMESTAMP()').
					' WHERE id = %d', ['common_robot_user_agents', $robot_entry['id']]);
					define('IS_ROBOT', $robot_entry['user_agent_keyword'] . "\t");
				} elseif (strpos($_SERVER['HTTP_USER_AGENT'], 'http://') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'https://') !== false) {
					// If it reaches here, it means it has a URL and wasn't caught by specific rules.
					DB::insert('common_robot_user_agents', array(
						'user_agent_keyword' => $_SERVER['HTTP_USER_AGENT'],
						'category' => 'URL in User Agent',
						'first_seen_at' => TIMESTAMP,
						'last_seen_at' => TIMESTAMP,
						'seen_count' => 1
					), false, true); // silent insert
					define('IS_ROBOT', $_SERVER['HTTP_USER_AGENT'] . "\t");
				}elseif(empty($_SERVER['HTTP_SEC_FETCH_MODE'])) {
					define('IS_ROBOT', 'UnusualSecFetchModeHeader');
				}elseif(strpos($_SERVER['HTTP_ACCEPT'], '*/*') === false || $_SERVER['HTTP_SEC_FETCH_MODE'] != 'cors' && $_SERVER['HTTP_SEC_FETCH_MODE'] != 'no-cors' && stripos($_SERVER['HTTP_ACCEPT'], 'text/html') === false) {
					define('IS_ROBOT', 'UnusualAcceptHeader');
				}elseif(strlen($_SERVER['HTTP_ACCEPT_LANGUAGE']) < 2){
					define('IS_ROBOT', 'UnusualAcceptLanguageHeader');
				}elseif(strlen($_SERVER['HTTP_ACCEPT_ENCODING']) < 2){
					define('IS_ROBOT', 'UnusualAcceptEncodingHeader');
				}else{
					define('IS_ROBOT', false);
				}
			}
		}
		$sessionclose = !empty($this->var['setting']['sessionclose']);
		$this->session = $sessionclose ? new discuz_session_close() : new discuz_session();

		if($this->init_session) {
			if($this->var['uid'] == 0) {
				$getFlagEmoji = static function($countryCode) {
					$countryCode = strtoupper((string)$countryCode);
					if ($countryCode === 'XX') {
						return '🌐';
					} elseif ($countryCode === 'T1') {
						return '🧅';
					} elseif (!preg_match('/^[A-Z]{2}$/', $countryCode)) {
						return '';
					}
					$baseCodePoint = 0x1F1E6;
					$firstLetterCodePoint = $baseCodePoint + (ord($countryCode[0]) - ord('A'));
					$secondLetterCodePoint = $baseCodePoint + (ord($countryCode[1]) - ord('A'));
					return mb_chr($firstLetterCodePoint, 'UTF-8') . mb_chr($secondLetterCodePoint, 'UTF-8');
				};
				$countryCode = strtoupper((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''));
				$city = trim((string)($_SERVER['HTTP_CF_IPCITY'] ?? ''));
				$network = ip::lookup($this->var['clientip']);
				if($countryCode === '') {
					$countryCode = $network['country_code'] ?? '';
				}
				$flag = $getFlagEmoji($countryCode);
				$asn = !empty($network['asn']) ? 'AS'.$network['asn'] : '';
				$organization = $network['organization'] ?? '';
				$locationName = trim(implode(' ', array_filter([$flag, $countryCode, $asn, $organization], 'strlen')));
				$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
				$robotName = defined('IS_ROBOT') && IS_ROBOT ? IS_ROBOT : false;
				if(!$robotName && ($this->_is_malformed_php_path($_SERVER['REQUEST_URI'] ?? '') || $this->_is_malformed_php_path($referrer))) {
					$robotName = 'MalformedPhpPath';
				}
				if($robotName){
					$botReason = trim($robotName);
					$this->var['member']['groupid'] = 8;
					$this->var['member']['username'] = $robotName;
					$this->session->init($this->var['cookie']['sid'], $this->var['clientip'], 0, $robotName, $locationName, $city, $botReason);
					$this->session->set('username', $robotName);
					$this->session->set('bot_reason', $botReason);
					$this->session->set('groupid', 8);
				} else {
					$this->session->init($this->var['cookie']['sid'], $this->var['clientip'], 0);
					$this->session->set('username', '');
				}
				$this->session->set('location', $locationName);
				$this->session->set('city', $city);
				$this->session->set('referrer', $referrer);
			} else {
				$this->session->init($this->var['cookie']['sid'], $this->var['clientip'], $this->var['uid']);
				$this->session->set('location', '');
				$this->session->set('city', '');
				$this->session->set('referrer', '');
			}
			$this->var['sid'] = $this->session->sid;
			$this->var['session'] = $this->session->var;

			if(isset($this->var['sid']) && $this->var['sid'] !== $this->var['cookie']['sid']) {
				dsetcookie('sid', $this->var['sid'], 86400);
			}

			if(dstrpos($_SERVER['HTTP_USER_AGENT'],array('MQQBrowser',' qq','MicroMessenger'))) {
				include template('common/micromessenger');
				exit;
			}
			if(ip::checkbanned($this->var['clientip'])) {
				$this->session->set('groupid', 6);
			}

			if($this->session->get('groupid') == 6) {
				$this->var['member']['groupid'] = 6;
				if(!defined('IN_MOBILE_API')) {
					sysmessage('user_banned');
				} else {
					$this->_restful_output('user_banned');
				}
			}
			if($this->var['uid'] && !$sessionclose && ($this->session->isnew || ($this->session->get('lastactivity') + 600) < TIMESTAMP)) {
				$this->session->set('lastactivity', TIMESTAMP);
				if($this->session->isnew) {
					if($this->var['member']['lastip'] && $this->var['member']['lastvisit']) {
						dsetcookie('lip', $this->var['member']['lastip'].','.$this->var['member']['lastvisit']);
					}
					table_common_member_status::t()->update($this->var['uid'], ['lastip' => $this->var['clientip'], 'port' => $this->var['remoteport'], 'lastvisit' => TIMESTAMP]);
				}
			}

		}
	}

	private function _init_user() {
		if($this->init_user) {
			$_authkey = getglobal('config/admincp/mustlogin') || !defined('IN_ADMINCP') ? 'auth' : 'adminauth';
			if($auth = getglobal($_authkey, 'cookie')) {
				$auth = daddslashes(explode("\t", authcode($auth, 'DECODE')));
			}
			list($discuz_pw, $discuz_uid) = empty($auth) || count($auth) < 2 ? ['', ''] : $auth;

			if($discuz_uid) {
				$user = getuserbyuid($discuz_uid, 1);
			}

			if(!empty($user) && $user['password'] == $discuz_pw && $user['freeze'] != -2) {
				if(isset($user['_inarchive'])) {
					table_common_member_archive::t()->move_to_master($discuz_uid);
				}
				$this->var['member'] = $user;
			} else {
				$user = [];
				$this->_init_guest();
			}

			if(empty($user) && (!empty($this->var['setting']['account']['loginAuto']) || !empty($this->var['setting']['account']['loginAutoDefault'])) &&
				!defined('IN_API') && (!defined('CURSCRIPT') || !in_array(CURSCRIPT, ['admin', 'member', 'misc']))) {
				account::method_loginAuto();
			}

			if($user && $user['groupexpiry'] > 0 && $user['groupexpiry'] < TIMESTAMP) {
				$memberfieldforum = table_common_member_field_forum::t()->fetch($discuz_uid);
				$groupterms = dunserialize($memberfieldforum['groupterms']);
				if(!empty($groupterms['main'])) {
					if($groupterms['main']['groupid']) {
						$user['groupid'] = $groupterms['main']['groupid'];
					} else {
						$groupnew = table_common_usergroup::t()->fetch_by_credits($user['credits']);
						$user['groupid'] = $groupnew['groupid'];
					}
					$user['adminid'] = $groupterms['main']['adminid'];
					table_common_member::t()->update($user['uid'], ['groupexpiry' => 0, 'groupid' => $user['groupid'], 'adminid' => $user['adminid']]);
					unset($groupterms['main'], $groupterms['ext'][$this->var['member']['groupid']]);
					$this->var['member'] = $user;
					table_common_member_field_forum::t()->update($discuz_uid, ['groupterms' => serialize($groupterms)]);
				} elseif((getgpc('mod') != 'spacecp' || CURSCRIPT != 'home') && CURSCRIPT != 'member') {
					dheader('location: home.php?mod=spacecp&ac=usergroup&do=expiry');
				}
			}

			if($user && $user['freeze'] && (getgpc('mod') != 'spacecp' && getgpc('mod') != 'misc' || CURSCRIPT != 'home') && CURSCRIPT != 'member' && CURSCRIPT != 'misc') {
				dheader('location: home.php?mod=spacecp&ac=account');
			}

			$this->cachelist[] = 'usergroup_'.$this->var['member']['groupid'];
			if($user && $user['adminid'] > 0 && $user['groupid'] != $user['adminid']) {
				$this->cachelist[] = 'admingroup_'.$this->var['member']['adminid'];
			}

		} else {
			$this->_init_guest();
		}
		setglobal('groupid', getglobal('groupid', 'member'));
		!empty($this->cachelist) && loadcache($this->cachelist);

		if($this->var['member'] && $this->var['group']['radminid'] == 0 && $this->var['member']['adminid'] > 0 && $this->var['member']['groupid'] != $this->var['member']['adminid'] && !empty($this->var['cache']['admingroup_'.$this->var['member']['adminid']])) {
			$this->var['group'] = array_merge($this->var['group'], $this->var['cache']['admingroup_'.$this->var['member']['adminid']]);
		}

		if(!empty($this->var['group']['allowmakehtml']) && isset($_GET['_makehtml'])) {
			$this->var['makehtml'] = 1;
			$this->_init_guest();
			loadcache(['usergroup_7']);
			$this->var['group'] = $this->var['cache']['usergroup_7'];
			unset($this->var['inajax']);
		}

		if(empty($this->var['cookie']['lastvisit'])) {
			$this->var['member']['lastvisit'] = TIMESTAMP - 3600;
			dsetcookie('lastvisit', TIMESTAMP - 3600, 86400 * 30);
		} else {
			$this->var['member']['lastvisit'] = $this->var['cookie']['lastvisit'];
		}

		setglobal('uid', getglobal('uid', 'member'));
		setglobal('username', getglobal('username', 'member'));
		setglobal('adminid', getglobal('adminid', 'member'));
		setglobal('groupid', getglobal('groupid', 'member'));
		if(!empty($this->var['member']['newprompt'])) {
			$this->var['member']['newprompt_num'] = table_common_member_newprompt::t()->fetch($this->var['member']['uid']);
			$this->var['member']['newprompt_num'] = dunserialize($this->var['member']['newprompt_num']['data']);
			$this->var['member']['category_num'] = helper_notification::get_categorynum($this->var['member']['newprompt_num']);
		}

	}

	private function _init_guest() {
		setglobal('member', ['uid' => 0, 'username' => '', 'adminid' => 0, 'groupid' => 7, 'credits' => 0]);
	}

	private function _init_cron() {
		$ext = empty($this->config['remote']['on']) || empty($this->config['remote']['cron']) || APPTYPEID == 200;
		if($this->init_cron && $this->init_setting && $ext && (!defined('DISABLEDEFENSE') || (defined('CURSCRIPT') && CURSCRIPT === 'phpcli_cron'))) {
			if($this->var['cache']['cronnextrun'] <= TIMESTAMP) {
				discuz_cron::run();
			}
		}
	}

	private function _init_i18n() {
		$requested = !empty($this->var['cookie']['i18n']) && preg_match('/^\w+$/', $this->var['cookie']['i18n']) ? $this->var['cookie']['i18n'] : $this->_detect_i18n();
		$requested = strtoupper($requested);
		if(!empty($this->var['setting']['i18n'])) {
			$resolve = function($candidate) {
				foreach($this->var['setting']['i18n'] as $locale => $path) {
					if(strcasecmp($locale, $candidate) === 0) {
						return $locale;
					}
				}
				return '';
			};
			$requested = $resolve($requested)
				?: $resolve($this->_detect_i18n())
				?: $resolve($this->var['setting']['i18n_default'] ?? 'SC')
				?: array_key_first($this->var['setting']['i18n']);
		}
		$this->var['i18n'] = $requested;
		if(!empty($this->var['setting']['extcredits'])) {
			foreach($this->var['setting']['extcredits'] as &$extcredit) {
				$extcredit['title_i18n'] = $extcredit['title'];
				$extcredit['title'] = extcredit_title($extcredit['title']);
			}
			unset($extcredit);
		}
		if(!empty($this->var['setting']['creditsformula'])) {
			$creditsformulaexp = $this->var['setting']['creditsformula'];
			foreach(['digestposts', 'posts', 'threads', 'oltime', 'friends', 'doings', 'blogs', 'albums', 'polls', 'sharings', 'extcredits1', 'extcredits2', 'extcredits3', 'extcredits4', 'extcredits5', 'extcredits6', 'extcredits7', 'extcredits8'] as $var) {
				$creditsid = preg_replace('/^extcredits(\d{1})$/', "\\1", $var);
				$replacement = isset($this->var['setting']['extcredits'][$creditsid])
					? $this->var['setting']['extcredits'][$creditsid]['title']
					: (str_starts_with($var, 'extcredits')
						? lang('spacecp', 'credits_formula_extcredits').$creditsid
						: lang('spacecp', 'credits_formula_'.$var));
				$creditsformulaexp = str_replace('$member[\''.$var.'\']', '<u>'.$replacement.'</u>', $creditsformulaexp);
			}
			$this->var['setting']['creditsformulaexp'] = addslashes('<u>{credits_CREDITS}</u>='.$creditsformulaexp);
		}
		$creditnames = [];
		foreach((array)$this->var['setting']['extcredits'] as $id => $credit) {
			$creditnames[] = str_replace("'", "\'", dhtmlspecialchars($id.'|'.$credit['title'].'|'.$credit['unit']));
		}
		$this->var['setting']['creditnames'] = !empty($this->var['setting']['creditnotice']) ? implode(',', $creditnames) : '';
		foreach(['bbname', 'sitename'] as $settingName) {
			if(isset($this->var['setting'][$settingName])) {
				$this->var['setting'][$settingName.'_i18n'] = i18n::decodeValue($this->var['setting'][$settingName]);
				$this->var['setting'][$settingName] = i18n::localizeValue($this->var['setting'][$settingName.'_i18n'], $requested);
			}
		}
		if(!empty($this->var['setting']['navigation_i18n'][$requested])) {
			foreach($this->var['setting']['navigation_i18n'][$requested] as $key => $value) {
				$this->var['setting'][$key] = $value;
			}
		}
		if(!empty($this->var['cache']['onlinelist']['legend_i18n'])) {
			$this->var['cache']['onlinelist']['legend'] = i18n::localizeValue($this->var['cache']['onlinelist']['legend_i18n'], $requested);
			$this->var['cache']['onlinelist']['guest'] = i18n::localizeValue($this->var['cache']['onlinelist']['guest_i18n'] ?? [], $requested);
		}
		if(!empty($this->var['cache']['forums'])) {
			foreach($this->var['cache']['forums'] as &$forum) {
				$forum['name'] = table_forum_forum::localize_name($forum['name_i18n'] ?? $forum['name'], $requested);
			}
			unset($forum);
		}
		if(!empty($this->var['cache']['usergroups'])) {
			foreach($this->var['cache']['usergroups'] as &$usergroup) {
				if(!empty($usergroup['grouptitle_i18n'])) {
					$usergroup['grouptitle'] = i18n::localizeValue($usergroup['grouptitle_i18n'], $requested);
				}
			}
			unset($usergroup);
		}
		if(!empty($this->var['group']['grouptitle_i18n'])) {
			$this->var['group']['grouptitle'] = i18n::localizeValue($this->var['group']['grouptitle_i18n'], $requested);
		}
		if(!empty($this->var['cookie']['d_i18n'])) {
			dsetcookie('d_i18n', '', -1);
		}
	}

	private function _init_misc() {
		if(!$this->init_misc) {
			return false;
		}

		$this->_init_i18n();

		lang('core');

		$timeoffset = $this->init_setting ? $this->var['setting']['timeoffset'] : 0;
		$this->var['timenow'] = [
			'time' => dgmdate(TIMESTAMP),
			'offset' => $timeoffset >= 0 ? ($timeoffset == 0 ? '' : '+'.$timeoffset) : $timeoffset
		];
		$this->_timezone_set($timeoffset);

		$this->var['formhash'] = formhash();
		define('FORMHASH', $this->var['formhash']);

		if($this->init_user) {
			$allowvisitflag = CURSCRIPT == 'member' || defined('ALLOWGUEST') && ALLOWGUEST;
			if($this->var['group'] && isset($this->var['group']['allowvisit']) && !$this->var['group']['allowvisit']) {
				if($this->var['uid'] && !$allowvisitflag) {
					if(!defined('IN_MOBILE_API')) {
						($this->var['member']['groupexpiry'] > 0) ? showmessage('user_banned_has_expiry', '', ['expiry' => dgmdate($this->var['member']['groupexpiry'], 'Y-m-d H:i:s')]) : showmessage('user_banned');
					} else {
						($this->var['member']['groupexpiry'] > 0) ? $this->_restful_output('user_banned_has_expiry') : $this->_restful_output('user_banned');
					}
				} elseif((!defined('ALLOWGUEST') || !ALLOWGUEST) && !in_array(CURSCRIPT, ['admin', 'member', 'api'])) {
					if(!defined('IN_MOBILE_API')) {
						dheader('location: member.php?mod=logging&action=login&referer='.rawurlencode($this->var['siteurl'].$this->var['basefilename'].($_SERVER['QUERY_STRING'] ? '?'.$_SERVER['QUERY_STRING'] : '')));
					} else {
						$this->_restful_output('to_login');
					}
				}
			}
			if(isset($this->var['member']['status']) && $this->var['member']['status'] == -1 && !$allowvisitflag) {
				if(!defined('IN_MOBILE_API')) {
					showmessage('user_banned');
				} else {
					$this->_restful_output('user_banned');
				}
			}
		}

		// Apply request-tainting checks after restricted guest requests have been
		// redirected, while retaining them for authenticated and guest-enabled flows.
		if($this->config['security']['urlxssdefend'] && !defined('DISABLEXSSCHECK')) {
			$this->_xss_check();
		}

		if(!defined('DISABLEDEFENSE') && $this->var['setting']['ipaccess'] && !ipaccess($this->var['clientip'], $this->var['setting']['ipaccess'])) {
			if(!defined('IN_MOBILE_API')) {
				showmessage('user_banned');
			} else {
				$this->_restful_output('user_banned');
			}
		}

		if($this->var['setting']['bbclosed']) {
			if($this->var['uid'] && ($this->var['group']['allowvisit'] == 2 || $this->var['groupid'] == 1)) {
			} elseif(in_array(CURSCRIPT, ['admin', 'member', 'api']) || defined('ALLOWGUEST') && ALLOWGUEST) {
			} else {
				$closedreason = table_common_setting::t()->fetch_setting('closedreason');
				$closedreason = str_replace(':', '&#58;', $closedreason);
				if(!defined('IN_MOBILE_API')) {
					showmessage($closedreason ? $closedreason : 'board_closed', NULL, ['adminemail' => $this->var['setting']['adminemail']], ['login' => 1]);
				} else {
					$this->_restful_output($closedreason ? $closedreason : 'board_closed');
				}
			}
		}

		if(!defined('DISABLEDEFENSE') && CURSCRIPT != 'admin' && !(in_array($this->var['mod'], ['logging', 'seccode']))) {
			periodscheck('visitbanperiods');
		}

		if(defined('IN_MOBILE')) {
			$this->var['tpp'] = $this->var['setting']['mobile']['forum']['topicperpage'] ? intval($this->var['setting']['mobile']['forum']['topicperpage']) : ($this->var['setting']['topicperpage'] ? intval($this->var['setting']['topicperpage']) : 20);
			$this->var['ppp'] = $this->var['setting']['mobile']['forum']['postperpage'] ? intval($this->var['setting']['mobile']['forum']['postperpage']) : ($this->var['setting']['postperpage'] ? intval($this->var['setting']['postperpage']) : 10);
		} else {
			$this->var['tpp'] = $this->var['setting']['topicperpage'] ? intval($this->var['setting']['topicperpage']) : 20;
			$this->var['ppp'] = $this->var['setting']['postperpage'] ? intval($this->var['setting']['postperpage']) : 10;
		}

		if($this->var['setting']['nocacheheaders']) {
			@header('Expires: -1');
			@header('Cache-Control: no-store, private, post-check=0, pre-check=0, max-age=0', FALSE);
			@header('Pragma: no-cache');
		}

		$statloginday = dgmdate(TIMESTAMP, 'Ymd');
		if($this->var['uid'] && getglobal('cookie/statloginday') != $statloginday) {
			include_once libfile('function/stat');
			updatestat('login', 1);
			if(defined('IN_MOBILE')) {
				updatestat('mobilelogin', 1);
			}
			dsetcookie('statloginday', $statloginday, 86400);
		}

		$lastact = TIMESTAMP."\t".dhtmlspecialchars(basename($this->var['PHP_SELF']))."\t".dhtmlspecialchars($this->var['mod']);
		dsetcookie('lastact', $lastact, 86400);
		setglobal('currenturl_encode', base64_encode($this->var['scheme'].'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']));

		$this->var['seokeywords'] = !empty($this->var['setting']['seokeywords'][CURSCRIPT]) ? $this->var['setting']['seokeywords'][CURSCRIPT] : '';
		$this->var['seodescription'] = !empty($this->var['setting']['seodescription'][CURSCRIPT]) ? $this->var['setting']['seodescription'][CURSCRIPT] : '';
	}

	private function _restful_output($msg) {
		if(!defined('IN_RESTFUL') || empty($_ENV['restful']) || !defined('IN_RESTFUL_API')) {
			return;
		}
		$_ENV['restful']->output([
			'ret' => -1,
			'msg' => $msg
		]);
	}

	private function _init_setting() {
		if($this->init_setting) {
			if(empty($this->var['setting'])) {
				$this->cachelist[] = 'setting';
			}

			if(empty($this->var['style'])) {
				$this->cachelist[] = 'style_default';
			}

			if(!isset($this->var['cache']['cronnextrun'])) {
				$this->cachelist[] = 'cronnextrun';
			}
		}

		!empty($this->cachelist) && loadcache($this->cachelist);
	}

	public function _init_style() {
		$directories = $this->var['setting']['style_directories'] ?? [];
		$retiredStyles = $this->var['setting']['retired_x5_styles'] ?? [(int)($directories['./template/discuzx5'] ?? 0)];
		$defaultStyle = (int)($directories['./template/default'] ?? 1);
		if(!defined('IN_ADMINCP') && !empty($this->var['cookie']['styleid']) && in_array((int)$this->var['cookie']['styleid'], $retiredStyles, true)) {
			$this->var['cookie']['styleid'] = $defaultStyle;
			dsetcookie('styleid', $defaultStyle, 31536000);
		}
		if(defined('IN_MOBILE')) {
			$mobile = max(1, intval(IN_MOBILE));
			if($mobile && $this->var['setting']['styleid2']) {
				$styleid = $this->var['setting']['styleid2'];
			}
		} else {
			$styleid = !empty($this->var['cookie']['styleid']) ? $this->var['cookie']['styleid'] : 0;

			if(intval(!empty($this->var['forum']['styleid']))) {
				$this->var['cache']['style_default']['styleid'] = $styleid = $this->var['forum']['styleid'];
			} elseif(intval(!empty($this->var['category']['styleid']))) {
				$this->var['cache']['style_default']['styleid'] = $styleid = $this->var['category']['styleid'];
			}
		}

		if(defined('IN_NEWMOBILE') && $this->var['setting']['mobile']['allowmnew'] && $this->var['setting']['styleid2']) {
			$styleid = $this->var['setting']['styleid2'];
		}

		if(defined('IN_ADMINCP') && $this->var['setting']['styleid3']) {
			$styleid = $this->var['setting']['styleid3'];
		}

		$styleid = intval($styleid);
		if(!defined('IN_ADMINCP') && in_array($styleid ?: (int)$this->var['setting']['styleid'], $retiredStyles, true)) {
			$styleid = $defaultStyle;
		}

		if($styleid && $styleid != $this->var['setting']['styleid']) {
			loadcache('style_'.$styleid);
			if($this->var['cache']['style_'.$styleid]) {
				$this->var['style'] = $this->var['cache']['style_'.$styleid];
			}
		}

		define('IMGDIR', $this->var['style']['imgdir']);
		define('STYLEID', $this->var['style']['styleid']);
		define('VERHASH', $this->var['style']['verhash']);
		define('TPLDIR', $this->var['style']['tpldir']);
		define('TEMPLATEID', $this->var['style']['templateid']);
	}

	private function _init_mobile() {
		$nomobile = false;
		if(!empty(getgpc('mobilediy'))) {
			define('IN_MOBILE', '2');
			return true;
		}
		if(!$this->init_mobile) {
			if(!defined('HOOKTYPE')) {
				define('HOOKTYPE', 'hookscript');
			}
			return false;
		}

		if(!$this->var['setting'] || !$this->var['setting']['mobile']['allowmobile'] || !is_array($this->var['setting']['mobile'])) {
			$nomobile = true;
			$unallowmobile = true;
		}

		if(getgpc('forcemobile')) {
			dsetcookie('dismobilemessage', '1', 3600);
		}

		$mobile = $this->var['cookie']['mobile'] ?? '';
		$requestedmobile = $_GET['mobile'] ?? null;
		if(is_string($requestedmobile) && in_array($requestedmobile, ['no', 'yes', '1', '2'], true)) {
			$mobile = $requestedmobile;
		}
		if($mobile === 'yes') {
			$mobile = '2';
			dsetcookie('mobile', $mobile, 31536000);
		}
		$mobileflag = isset($this->var['mobiletpl'][$mobile]);
		$mobile_ = checkmobile();
		if($mobile === 'no' || (IS_ROBOT && !$mobile_)) {
			dsetcookie('mobile', 'no', 31536000);
			$nomobile = true;
		} elseif(!$mobile_ && !$mobileflag) {
			$nomobile = true;
		}
		if(!$mobile) {
			$mobile = $mobile_ ? '2' : '';
		}

		if($nomobile || (!$this->var['setting']['mobile']['mobileforward'] && !$mobileflag)) {
			if(!defined('HOOKTYPE')) {
				define('HOOKTYPE', 'hookscript');
			}
			if(!empty($this->var['setting']['domain']['app']['mobile']) && $_SERVER['HTTP_HOST'] == $this->var['setting']['domain']['app']['mobile'] && !empty($this->var['setting']['domain']['app']['default'])) {
				dheader('Location:'.$this->var['scheme'].'://'.$this->var['setting']['domain']['app']['default'].$_SERVER['REQUEST_URI']);
				return false;
			} else {
				return false;
			}
		}

		if($mobile !== '2' && empty($this->var['setting']['mobile']['legacy'])) {
			$mobile = '2';
		}
		define('IN_MOBILE', isset($this->var['mobiletpl'][$mobile]) ? $mobile : '2');
		if(!defined('HOOKTYPE')) {
			define('HOOKTYPE', 'hookscriptmobile');
		}
		setglobal('gzipcompress', 0);

		if('utf-8' != CHARSET) {
			if(strtolower($_SERVER['REQUEST_METHOD']) === 'post') {
				foreach($_POST as $pk => $pv) {
					if(!is_numeric($pv)) {
						$_GET[$pk] = $_POST[$pk] = $this->_mobile_iconv_recurrence($pv);
					}
				}
			}
		}


		if(!$this->var['setting']['mobile']['mobilesimpletype']) {
			$this->var['setting']['imagemaxwidth'] = 224;
		}

		$this->var['setting']['regstatus'] = $this->var['setting']['mobile']['mobileregister'] ? $this->var['setting']['regstatus'] : 0;
		ob_start();
	}

	private function _timezone_set($timeoffset = 0) {
		if(function_exists('date_default_timezone_set')) {
			@date_default_timezone_set('Etc/GMT'.($timeoffset > 0 ? '-' : '+').(abs($timeoffset)));
		}
	}

	private function _mobile_iconv_recurrence($value) {
		if(is_array($value)) {
			foreach($value as $key => $val) {
				$value[$key] = $this->_mobile_iconv_recurrence($val);
			}
		} else {
			$value = diconv($value, 'utf-8', CHARSET);
		}
		return $value;
	}
}
