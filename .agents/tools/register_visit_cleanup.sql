-- Apply after the cron script is deployed. Adjust pre_ for custom prefixes.
INSERT INTO pre_common_cron (available,type,name,filename,lastrun,nextrun,weekday,day,hour,minute)
SELECT 1,'system','Visitor history cleanup','cron_visit_cleanup_hourly.php',0,UNIX_TIMESTAMP(),-1,-1,-1,'15'
WHERE NOT EXISTS (SELECT 1 FROM pre_common_cron WHERE filename='cron_visit_cleanup_hourly.php');
