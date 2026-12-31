-- Run before updating an existing forum. Adjust pre_ for custom prefixes.
CREATE TABLE IF NOT EXISTS pre_common_visit_detection
(
	ip varchar(45) NOT NULL,
	lastseen int unsigned NOT NULL,
	lastbot int unsigned NOT NULL DEFAULT 0,
	reason varchar(255) NOT NULL DEFAULT '',
	PRIMARY KEY (ip),
	KEY recent (lastseen, ip),
	KEY bots (lastbot, ip)
) ENGINE = InnoDB;
