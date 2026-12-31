<?php

/**
 * [Discuz!] (C)2001-2099 Discuz! Team
 * This is NOT a freeware, use is subject to license terms
 * https://license.discuz.vip
 */

if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class table_common_visit extends discuz_table {
	/*
	 * memory情况下，所有的数据保存于一个SortedSet下，member = ip, score = view
	 */
	public static function t() {
		static $_instance;
		if(!isset($_instance)) {
			$_instance = new self();
		}
		return $_instance;
	}

	public function __construct() {

		$this->_table = 'common_visit';
		$this->_pk = 'ip';

		$this->_pre_cache_key = 'common_visit_';
		$this->_cache_ttl = -1;

		parent::__construct();
		// 依赖SortedSet数据类型
		$this->_allowmem = $this->_allowmem && C::memory()->gotsortedset;
	}

	// Never increment the enforcement counter from session detection.
	public function observe($ip, $reason) {
		if(!filter_var($ip, FILTER_VALIDATE_IP)) {
			return;
		}
		$reason = mb_substr(mb_scrub($reason, 'UTF-8'), 0, 255, 'UTF-8');
		DB::query('INSERT INTO %t (ip,lastseen,lastbot,reason) VALUES (%s,%d,%d,%s)
			ON DUPLICATE KEY UPDATE lastseen=GREATEST(lastseen,VALUES(lastseen)),
			reason=CASE WHEN VALUES(lastbot)>=lastbot THEN VALUES(reason) ELSE reason END, lastbot=GREATEST(lastbot,VALUES(lastbot))',
			['common_visit_detection', $ip, TIMESTAMP, $reason !== '' ? TIMESTAMP : 0, $reason]);
	}

	public function prune_detections() {
		$cutoff = TIMESTAMP - 7 * 86400;
		DB::query('DELETE FROM %t WHERE lastseen < %d', ['common_visit_detection', $cutoff]);
		DB::query('UPDATE %t SET lastbot=0, reason=%s WHERE lastbot>0 AND lastbot<%d', ['common_visit_detection', '', $cutoff]);
		$boundary = DB::fetch_first('SELECT lastseen,ip FROM %t ORDER BY lastseen DESC,ip DESC LIMIT 10000,1', ['common_visit_detection']);
		if($boundary) {
			DB::query('DELETE FROM %t WHERE lastseen<%d OR (lastseen=%d AND ip<=%s)', ['common_visit_detection', $boundary['lastseen'], $boundary['lastseen'], $boundary['ip']]);
		}
	}

	public function visitor_page($start, $limit, $filter) {
		$cutoff = TIMESTAMP - 7 * 86400;
		if($filter === 'counters') {
			$count = $this->count();
			$rows = $this->range($start, $limit);
			$details = $rows ? DB::fetch_all('SELECT * FROM %t WHERE ip IN (%n) AND lastseen >= %d', ['common_visit_detection', array_column($rows, 'ip'), $cutoff], 'ip') : [];
		} else {
			$field = $filter === 'bots' ? 'lastbot' : 'lastseen';
			$args = ['common_visit_detection', $cutoff];
			$count = DB::result_first('SELECT COUNT(*) FROM %t WHERE '.$field.' >= %d', $args);
			$rows = DB::fetch_all('SELECT * FROM %t WHERE '.$field.' >= %d ORDER BY '.$field.' DESC,ip DESC LIMIT %d,%d', [...$args, $start, $limit]);
			$counters = $rows && !$this->_allowmem ? DB::fetch_all('SELECT ip,view FROM %t WHERE ip IN (%n)', [$this->_table, array_column($rows, 'ip')], 'ip') : [];
		}
		foreach($rows as &$row) {
			if($filter === 'counters') {
				$row += $details[$row['ip']] ?? [];
			} else {
				$counter = $this->_allowmem ? $this->fetch($row['ip']) : ($counters[$row['ip']] ?? []);
				$row['view'] = $counter['view'] ?? 0;
			}
			if(($row['lastbot'] ?? 0) < $cutoff) {
				$row['reason'] = '';
				$row['lastbot'] = 0;
			}
		}
		return [$count, $rows];
	}

	public function inc($ip, $viewadd = 1) {
		if(!$this->_allowmem) {
			return DB::query('UPDATE %t SET view=view+(%d) WHERE `ip`=%s', [$this->_table, $viewadd, $ip]);
		}
		return memory('zincrby', 'idx_ip_view', $ip, $viewadd, $this->_pre_cache_key);
	}

	public function range($start = 0, $limit = 0, $sort = '') {

			return $this->range_visit($start, $limit);

	}

	public function range_visit($start = 0, $limit = 0) {
		if(!$this->_allowmem) {
			return DB::fetch_all('SELECT * FROM '.DB::table($this->_table).' ORDER BY view DESC'.DB::limit($start, $limit), $this->_pk);
		}
		list($ss, $ee) = $this->get_start_and_end($start, $limit);
		$rs = memory('zrevrangewithscore', 'idx_ip_view', $ss, $ee, $this->_pre_cache_key);
		$result = [];
		foreach($rs as $ip => $view) {
			$result[] = [
				'ip' => $ip,
				'view' => $view
			];
		}
		return $result;
	}

	public function delete($val, $unbuffered = false) {
		if(!$this->_allowmem) {
			return parent::delete($val, $unbuffered);
		}
		if(!is_array($val)) $val = [$val];
		foreach($val as $ip) {
			memory('zrem', 'idx_ip_view', $ip, 0, $this->_pre_cache_key);
		}
		return TRUE;
	}

	public function insert($data, $return_insert_id = false, $replace = false, $silent = false) {
		if(!$this->_allowmem) {
			return parent::insert($data, $return_insert_id, $replace, $silent);
		}
		return memory('zadd', 'idx_ip_view', $data['ip'], $data['view'], $this->_pre_cache_key);
	}

	public function fetch($id, $force_from_db = false) {
		if(!$this->_allowmem) {
			return parent::fetch($id, $force_from_db);
		}
		$rs = memory('zscore', 'idx_ip_view', $id, 0, $this->_pre_cache_key);
		if($rs) {
			return [
				'ip' => $id,
				'view' => $rs
			];
		}
		return FALSE;
	}

	public function count() {
		if(!$this->_allowmem) {
			return parent::count();
		}
		return memory('zcard', 'idx_ip_view', $this->_pre_cache_key);
	}

	/*
	 * 从$start和$limit计算start和end
	 * 当$limit为0时，$start参数表示limit
	 */
	private function get_start_and_end($start, $limit) {
		$limit = intval($limit > 0 ? $limit : 0);
		$start = intval($start > 0 ? $start : 0);
		if($start > 0 && $limit > 0) {
			return [$start, $start + $limit - 1];
		} elseif($limit > 0) {
			return [0, $limit - 1];
		} elseif($start > 0) {
			return [0, $start - 1];
		} else {
			return [0, -1];
		}
	}
}

