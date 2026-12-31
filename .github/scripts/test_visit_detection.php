<?php
define('IN_DISCUZ', true);
define('TIMESTAMP', 2000000000);
class discuz_table {
	protected $_allowmem = false;
	protected $_table, $_pk, $_pre_cache_key, $_cache_ttl;
	function __construct() {}
}
class DB {
	static $db;
	static function query($sql, $args) {
		$table = array_shift($args);
		$sql = str_replace('%t', $table, $sql);
		if(is_array($args[0] ?? null)) {
			$items = array_shift($args);
			$sql = str_replace('%n', implode(',', array_fill(0, count($items), '?')), $sql);
			$args = array_merge($items, $args);
		}
		$sql = str_replace(['%s', '%d', 'ON DUPLICATE KEY UPDATE', 'VALUES(lastbot)', 'VALUES(lastseen)', 'VALUES(reason)'],
			['?', '?', 'ON CONFLICT(ip) DO UPDATE SET', 'excluded.lastbot', 'excluded.lastseen', 'excluded.reason'], $sql);
		$stmt = self::$db->prepare($sql);
		$stmt->execute($args);
		return $stmt;
	}
	static function fetch_all($sql, $args, $key = '') {
		$rows = self::query($sql, $args)->fetchAll(PDO::FETCH_ASSOC);
		return $key ? array_column($rows, null, $key) : $rows;
	}
	static function fetch_first($sql, $args) { return self::query($sql, $args)->fetch(PDO::FETCH_ASSOC); }
	static function result_first($sql, $args) { return self::query($sql, $args)->fetchColumn(); }
}
require 'source/class/table/table_common_visit.php';
DB::$db = new PDO('sqlite::memory:');
DB::$db->sqliteCreateFunction('GREATEST', 'max', 2);
DB::$db->sqliteCreateFunction('IF', fn($cond, $yes, $no) => $cond ? $yes : $no, 3);
DB::$db->exec('CREATE TABLE common_visit_detection(ip TEXT PRIMARY KEY,lastseen INTEGER,lastbot INTEGER,reason TEXT);
	CREATE TABLE common_visit(ip TEXT PRIMARY KEY,view INTEGER);
	INSERT INTO common_visit VALUES ("192.0.2.1", 19);
	INSERT INTO common_visit_detection VALUES ("192.0.2.1",1999999999,1999999999,"Crawler"), ("192.0.2.2",1999999999,1900000000,"Expired"), ("192.0.2.3",1900000000,1900000000,"Old")');
$visits = table_common_visit::t();
$visits->observe('192.0.2.1', '');
$visits->observe('2001:db8::1', 'MalformedPhpPath');
$visits->observe('invalid', 'Bot');
[$count, $rows] = $visits->visitor_page(0, 30, 'bots');
if($count != 2 || $rows[0]['view'] != 0 || $rows[1]['view'] != 19 || $rows[1]['lastseen'] != TIMESTAMP || $rows[1]['reason'] !== 'Crawler') {
	throw new RuntimeException('Detection changed enforcement counts or lost a shared IP detection');
}
$visits->prune_detections();
if(DB::$db->query('SELECT COUNT(*) FROM common_visit_detection')->fetchColumn() != 3 || DB::$db->query('SELECT reason FROM common_visit_detection WHERE ip="192.0.2.2"')->fetchColumn() !== '') {
	throw new RuntimeException('Expired visits or reasons were retained');
}
DB::$db->exec('WITH RECURSIVE seq(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM seq WHERE n<10001)
	INSERT INTO common_visit_detection SELECT "2001:db8:1:" || n,2000000000,0,"" FROM seq');
$visits->prune_detections();
if(DB::$db->query('SELECT COUNT(*) FROM common_visit_detection')->fetchColumn() != 10000 || DB::$db->query('SELECT view FROM common_visit')->fetchColumn() != 19) {
	throw new RuntimeException('Retention limit or independent visit counter failed');
}
echo "Visitor detection and retention passed\n";
