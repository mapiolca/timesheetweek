-- Immutable calculation at approval for historical PDF rendering.
CREATE TABLE IF NOT EXISTS llx_timesheetweek_coverage (
 entity integer NOT NULL DEFAULT 1,
 fk_sheet integer NOT NULL,
 snapshot text NOT NULL,
 PRIMARY KEY (entity,fk_sheet)
) ENGINE=InnoDB;
