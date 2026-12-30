CREATE TABLE IF NOT EXISTS llx_timesheetweek_schedule (
 rowid integer AUTO_INCREMENT PRIMARY KEY,
 entity integer NOT NULL DEFAULT 1,
 label varchar(128) NOT NULL,
 day_package tinyint NOT NULL DEFAULT 0,
 active tinyint NOT NULL DEFAULT 1,
 durations varchar(80) NOT NULL,
 UNIQUE KEY uk_tw_schedule (entity,label)
) ENGINE=InnoDB;
