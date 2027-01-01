<?php

if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

table_common_visit::t()->prune_detections();
