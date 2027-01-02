CREATE TABLE IF NOT EXISTS llx_timesheetweek_assignment (
 rowid integer AUTO_INCREMENT PRIMARY KEY,
 entity integer NOT NULL DEFAULT 1,
 fk_user integer NOT NULL,
 fk_schedule integer NOT NULL,
 date_start date NOT NULL,
 date_end date DEFAULT NULL,
 UNIQUE KEY uk_tw_start (entity,fk_user,date_start),
 KEY idx_tw_formula (entity,fk_schedule)
) ENGINE=InnoDB;
