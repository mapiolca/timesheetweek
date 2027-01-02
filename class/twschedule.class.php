<?php
require_once __DIR__.'/../lib/timesheetweek.lib.php';

/** Durations in minutes, Monday morning through Sunday afternoon. */
final class TwSchedule
{
	private DoliDB $db;
	private int $entity;

	public function __construct(DoliDB $db, int $entity)
	{
		if ($entity <= 0) {
			throw new RuntimeException('TwScheduleError');
		}
		$this->db = $db;
		$this->entity = $entity;
	}

	/** @return list<object> */
	public function rows(string $sql): array
	{
		$result = $this->db->query($sql);
		if (!$result) {
			throw new RuntimeException('TwScheduleError');
		}
		$rows = array();
		while (is_object($row = $this->db->fetch_object($result))) {
			$rows[] = $row;
		}
		$this->db->free($result);
		return $rows;
	}

	/** @return array<int,string> */
	public function choices(): array
	{
		return array_column($this->rows('SELECT rowid,label FROM '.MAIN_DB_PREFIX.'timesheetweek_schedule WHERE active=1 AND entity='.$this->entity.' ORDER BY label'), 'label', 'rowid');
	}

	/** @return list<object> */
	public function assignments(int $uid, string $from, string $to, bool $lock = false): array
	{
		return $this->rows('SELECT a.*,s.label,s.day_package,s.durations FROM '.MAIN_DB_PREFIX.'timesheetweek_assignment a JOIN '.MAIN_DB_PREFIX.'timesheetweek_schedule s ON s.entity=a.entity AND s.rowid=a.fk_schedule'
			.' WHERE a.entity='.$this->entity.' AND a.fk_user='.$uid." AND a.date_start<='".$this->db->escape($to)."' AND (a.date_end IS NULL OR a.date_end>='".$this->db->escape($from)."') ORDER BY a.date_start".($lock ? ' FOR UPDATE' : ''));
	}

	public static function effectiveDate(string $prefix = 'tweffect'): string
	{
		$d = GETPOSTINT($prefix.'day');
		$m = GETPOSTINT($prefix.'month');
		$y = GETPOSTINT($prefix.'year');
		if ($y < 1000 || $y > 9999 || !checkdate($m, $d, $y)) {
			throw new RuntimeException('TwInvalidDate');
		}
		return sprintf('%04d-%02d-%02d', $y, $m, $d);
	}

	private function checkAssignment(int $uid, int $id, string $start): void
	{
		$p = MAIN_DB_PREFIX;
		$employee = $this->rows("SELECT u.rowid,u.weeklyhours FROM ".$p."user u WHERE u.rowid=".$uid." AND u.employee=1 AND u.statut=1 AND COALESCE(u.fk_soc,0)=0 AND ".tw_sql_user_has_entity_access('u', (string) $this->entity).' FOR UPDATE')[0] ?? null;
		if (!$employee || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $start) || !checkdate((int) substr($start, 5, 2), (int) substr($start, 8, 2), (int) $start)) {
			throw new RuntimeException('TwScheduleError');
		}
		if ($id) {
			$s = $this->rows('SELECT * FROM '.$p.'timesheetweek_schedule WHERE entity='.$this->entity.' AND active=1 AND rowid='.$id.' FOR UPDATE')[0] ?? null;
			if (!$s || (bool) $s->day_package !== $this->dailyRate($uid)) {
				throw new RuntimeException('TwScheduleError');
			}
			if (!$s->day_package && (float) $employee->weeklyhours > 0 && abs(array_sum(explode(',', $s->durations)) - 60 * (float) $employee->weeklyhours) > 0.01) {
				throw new RuntimeException('TwMismatch');
			}
		}
	}

	/** Caller holds the transaction. Compare the displayed period after locking the employee. */
	public function revise(User $actor, int $id, int $key, string $original, string $operation): void
	{
		$table = MAIN_DB_PREFIX.'timesheetweek_assignment';
		$where = ' WHERE entity='.$this->entity.' AND fk_schedule='.$id.' AND rowid='.$key;
		$row = $this->rows('SELECT fk_user FROM '.$table.$where)[0] ?? null;
		if (!$row) throw new RuntimeException('TwConflict');
		$uid = (int) $row->fk_user;
		if (!$this->rows('SELECT u.rowid FROM '.MAIN_DB_PREFIX.'user u WHERE u.rowid='.$uid.' AND '.tw_sql_user_has_entity_access('u', (string) $this->entity).' FOR UPDATE')) {
			throw new RuntimeException('ErrorForbidden');
		}
		$old = $this->rows('SELECT * FROM '.$table.$where.' AND fk_user='.$uid.' FOR UPDATE')[0] ?? null;
		if (!$old || $original !== $old->date_start.'_'.$old->date_end) throw new RuntimeException('TwConflict');
		if ($operation === 'erase') {
			$this->write('DELETE FROM '.$table.$where);
			$this->assignmentEvent($actor, $id, 'Erase', $uid, $old->date_start);
			return;
		}
		$start = self::effectiveDate();
		if ($operation === 'resume') {
			if (!$old->date_end || $old->date_end >= $start) throw new RuntimeException('TwConflict');
			$this->assign($actor, $uid, $id, $start, 0, true);
			return;
		}
		if ($operation !== 'correct') throw new RuntimeException('TwConflict');
		$end = GETPOST('twuntil', 'alpha') !== '' || GETPOSTINT('twuntilday') ? self::effectiveDate('twuntil') : null;
		if ($end !== null && $end < $start) throw new RuntimeException('TwInvalidDate');
		if ($old->date_start === $start && $old->date_end === $end) return;
		$this->checkAssignment($uid, $id, $start);
		foreach ($this->assignments($uid, $start, $end ?? '9999-12-31', true) as $other) {
			if ((int) $other->rowid !== $key) throw new RuntimeException('TwConflict');
		}
		$this->write("UPDATE ".$table." SET date_start='".$start."', date_end=".($end === null ? 'NULL' : "'".$end."'").$where);
		$this->assignmentEvent($actor, $id, 'Correct', $uid, $start);
	}

	/** User::setstatus has written statut but has not refreshed the User object yet. */
	public function closeDisabled(User $actor, int $uid): void
	{
		if (!$this->rows('SELECT u.rowid FROM '.MAIN_DB_PREFIX.'user u WHERE u.rowid='.$uid.' AND u.statut=0 AND '.tw_sql_user_has_entity_access('u', (string) $this->entity).' FOR UPDATE')) return;
		$today = date('Y-m-d', dol_now());
		$table = MAIN_DB_PREFIX.'timesheetweek_assignment';
		foreach ($this->assignments($uid, $today, '9999-12-31', true) as $period) {
			$where = ' WHERE entity='.$this->entity.' AND fk_user='.$uid.' AND rowid='.(int) $period->rowid;
			if ($period->date_start >= $today) {
				$this->write('DELETE FROM '.$table.$where);
				$this->assignmentEvent($actor, (int) $period->fk_schedule, 'Cancel', $uid, $period->date_start);
			} else {
				$this->write("UPDATE ".$table." SET date_end=DATE_SUB('".$today."', INTERVAL 1 DAY)".$where);
				$this->assignmentEvent($actor, (int) $period->fk_schedule, 'End', $uid, $today);
			}
		}
	}

	/** Caller owns the transaction. Serialize competing assignments on the employee. */
	public function assign(User $actor, int $uid, int $id, string $start, int $replace = 0, bool $resume = false): void
	{
		$this->checkAssignment($uid, $id, $start);
		$table = MAIN_DB_PREFIX.'timesheetweek_assignment';
		$overlap = $this->assignments($uid, $start, '9999-12-31', true);
		if ($overlap) {
			$old = $overlap[0];
			if (($id && count($overlap) !== 1) || $old->date_start > $start || (int) $old->rowid !== $replace) {
				throw new RuntimeException('TwConflict');
			}
			if ((int) $old->fk_schedule === $id) {
				return;
			}
			if ($old->date_start === $start) {
				$reason = 'Cancel';
				if ($start < date('Y-m-d', dol_now())) {
					throw new RuntimeException('TwConflict');
				}
				$this->write('DELETE FROM '.$table.' WHERE entity='.$this->entity.' AND rowid='.(int) $old->rowid);
			} else {
				$reason = 'End';
				$this->write("UPDATE ".$table." SET date_end=DATE_SUB('".$start."', INTERVAL 1 DAY) WHERE entity=".$this->entity." AND rowid=".(int) $old->rowid);
			}
			$this->assignmentEvent($actor, (int) $old->fk_schedule, $reason, $uid, $start);
		} elseif ($replace || !$id) {
			throw new RuntimeException('TwConflict');
		}
		if (!$id) {
			return;
		}
		$this->write("INSERT INTO ".$table." (entity,fk_user,fk_schedule,date_start) VALUES (".$this->entity.",".$uid.",".$id.",'".$start."')");
		$this->assignmentEvent($actor, $id, $resume ? 'Resume' : 'Assign', $uid, $start);
	}

	private function assignmentEvent(User $actor, int $id, string $reason, int $uid, string $start): void
	{
		$formula = new TwFormula($this->db);
		if ($formula->fetch($id) <= 0 || (int) $formula->entity !== $this->entity) throw new RuntimeException('TwScheduleError');
		$formula->recordChange($actor, $reason, $uid, $start);
	}

	public function write(string $sql): void
	{
		if (!$this->db->query($sql)) {
			throw new RuntimeException('TwScheduleError');
		}
	}

	/** @return array<string,string> */
	public static function dates(int $year, int $week): array
	{
		$date = (new DateTimeImmutable())->setISODate($year, $week);
		$dates = array();
		for ($i = 0; $i < 7; $i++) {
			$dates[$date->format('l')] = $date->format('Y-m-d');
			$date = $date->modify('+1 day');
		}
		return $dates;
	}

	/**
	 * @param list<object> $leaves Approved intervals only
	 * @param list<int>|null $minutes Null means no hourly valuation
	 * @return array{am:string,pm:string,minutes:int,expected:?int,locked:bool,am_minutes:int,pm_minutes:int}
	 */
	public static function day(string $date, bool $public, array $leaves, ?array $minutes): array
	{
		$offset = ((int) (new DateTimeImmutable($date))->format('N') - 1) * 2;
		$day = array('am' => '', 'pm' => '', 'minutes' => 0, 'expected' => $minutes === null ? null : $minutes[$offset] + $minutes[$offset+1], 'locked' => false);
		foreach (array('am', 'pm') as $i => $part) {
			$duration = $minutes[$offset+$i] ?? 0;
			$day[$part.'_minutes'] = 0;
			if ($public) {
				$day[$part] = 'public_holiday';
			} elseif ($minutes === null || $duration > 0) {
				foreach ($leaves as $leave) {
					$first = substr($leave->date_debut, 0, 10);
					$last = substr($leave->date_fin, 0, 10);
					$half = (int) $leave->halfday;
					if ($date < $first || $date > $last
						|| (!$i && $date === $first && in_array($half, array(-1, 2), true))
						|| ($i && $date === $last && in_array($half, array(1, 2), true))) {
						continue;
					}
					$day[$part] = 'leave';
					if (stripos($leave->type_code.' '.$leave->type_label, 'RTT') !== false) {
						$day[$part] = 'rtt';
						break;
					}
				}
			}
			if ($day[$part] !== '') {
				$day[$part.'_minutes'] = $duration;
				$day['minutes'] += $duration;
			}
		}
		$day['locked'] = $public || ($day['am'] && $day['pm']) || ($day['minutes'] > 0 && $day['minutes'] === $day['expected']);
		return $day;
	}

	/** @param array<string,string> $dates
	 * @return array<string,array<string,int|string|bool|null>> Indexed by ISO date
	 */
	public function coverage(int $uid, array $dates, int $sheet = 0): array
	{
		$dates = array_filter($dates);
		if (!$dates || !$uid) {
			return array();
		}
		$p = MAIN_DB_PREFIX;
		if ($sheet) {
			$row = $this->rows('SELECT c.snapshot FROM '.$p.'timesheetweek_coverage c JOIN '.$p.'timesheet_week w ON w.rowid=c.fk_sheet AND w.entity=c.entity WHERE w.status IN (4,8) AND w.fk_user='.$uid.' AND c.entity='.$this->entity.' AND c.fk_sheet='.$sheet)[0] ?? null;
			if ($row) {
				$stored = json_decode($row->snapshot, true);
				if (!is_array($stored) || count($stored) !== 7 || array_diff($dates, array_keys($stored))) {
					throw new RuntimeException('TwScheduleError');
				}
				return $stored;
			}
		}
		$start = min($dates);
		$end = max($dates);
		$assignments = $this->assignments($uid, $start, $end);
		$leaves = array();
		if (isModEnabled('holiday')) {
			if (!class_exists('Holiday')) {
				require_once DOL_DOCUMENT_ROOT.'/holiday/class/holiday.class.php';
			}
			$leaves = $this->rows("SELECT h.date_debut,h.date_fin,h.halfday,t.code type_code,t.label type_label FROM ".$p."holiday h LEFT JOIN ".$p."c_holiday_types t ON t.rowid=h.fk_type"
				." WHERE h.entity=".$this->entity." AND h.fk_user=".$uid." AND h.statut=".(int) Holiday::STATUS_APPROVED
				." AND h.date_debut <= '".$this->db->escape($end)." 23:59:59' AND h.date_fin >= '".$this->db->escape($start)."'");
		}
		$public = tw_get_public_holiday_map_by_day($this->db, $dates, $this->entity);
		return self::calendar($dates, $public, $leaves, $assignments, $assignments && $this->dailyRate($uid));
	}

	/** @param array<string,string> $dates
	 * @param array<string,bool> $public
	 * @param list<object> $leaves
	 * @param list<object> $assignments
	 * @return array<string,array<string,int|string|bool|null>>
	 */
	private static function calendar(array $dates, array $public, array $leaves, array $assignments, bool $daily): array
	{
		$result = array();
		foreach ($dates as $key => $date) {
			$minutes = null;
			foreach ($assignments as $a) {
				if (!$daily && !$a->day_package && $a->date_start <= $date && (!$a->date_end || $a->date_end >= $date)) {
					if ($minutes !== null || !preg_match('/^[0-9]{1,3}(,[0-9]{1,3}){13}$/D', $a->durations)) {
						throw new RuntimeException('TwScheduleError');
					}
					$minutes = array_map('intval', explode(',', $a->durations));
				}
			}
			$result[$date] = self::day($date, $public[$key], $leaves, $minutes);
		}
		return $result;
	}

	/**
	 * Keep the original calendar for input locks. Only positive task time replaces a whole holiday.
	 * @param array<string,array<string,int|string|bool|null>> $days
	 * @param array<string,float> $worked Task hours by ISO date
	 * @return array<string,float> Credited hours by ISO date
	 */
	public static function holidayHours(array $days, array $worked): array
	{
		$credits = array();
		foreach (self::effectiveCoverage($days, $worked) as $date => $day) {
			if ($day['am'] === 'public_holiday') {
				$credits[$date] = $day['minutes'] / 60.0;
			}
		}
		return $credits;
	}

	/**
	 * Preserve the lock even when a worked holiday no longer contributes absence time.
	 * @param array<string,array<string,int|string|bool|null>> $days
	 * @param array<string,float> $worked
	 * @return array<string,array<string,int|string|bool|null>>
	 */
	public static function effectiveCoverage(array $days, array $worked): array
	{
		foreach ($worked as $date => $hours) {
			if ($hours > 0 && ($days[$date]['am'] ?? '') === 'public_holiday') {
				$days[$date]['am'] = $days[$date]['pm'] = '';
				$days[$date]['minutes'] = $days[$date]['am_minutes'] = $days[$date]['pm_minutes'] = 0;
			}
		}
		return $days;
	}

	/**
	 * Calculate display totals in batches for already authorized sheets. Stored totals remain task hours.
	 * @param list<object> $sheets
	 */
	public static function addHolidayTotals(DoliDB $db, array $sheets): void
	{
		$groups = array();
		foreach ($sheets as $sheet) {
			$groups[(int) $sheet->entity][(int) $sheet->rowid] = $sheet;
		}
		$p = MAIN_DB_PREFIX;
		foreach ($groups as $entity => $group) {
			$service = new self($db, $entity);
			$ids = $db->sanitize(implode(',', array_keys($group)));
			$users = $db->sanitize(implode(',', array_unique(array_map('intval', array_column($group, 'fk_user')))));
			$worked = $stored = $assignments = array();
			foreach ($service->rows("SELECT DISTINCT fk_timesheet_week,day_date FROM ".$p."timesheet_week_line WHERE entity=".$entity." AND fk_timesheet_week IN (".$ids.") AND fk_task>0 AND hours>0") as $line) {
				$worked[$line->fk_timesheet_week][$line->day_date] = 1.0;
			}
			foreach ($service->rows("SELECT fk_sheet,snapshot FROM ".$p."timesheetweek_coverage WHERE entity=".$entity." AND fk_sheet IN (".$ids.")") as $snapshot) {
				$stored[$snapshot->fk_sheet] = $snapshot->snapshot;
			}
			foreach ($service->rows("SELECT a.fk_user,a.date_start,a.date_end,s.day_package,s.durations FROM ".$p."timesheetweek_assignment a"
				." JOIN ".$p."timesheetweek_schedule s ON s.entity=a.entity AND s.rowid=a.fk_schedule"
				." LEFT JOIN ".$p."user_extrafields x ON x.fk_object=a.fk_user"
				." WHERE a.entity=".$entity." AND a.fk_user IN (".$users.") AND COALESCE(x.lmdb_daily_rate,0)=0") as $assignment) {
				$assignments[$assignment->fk_user][] = $assignment;
			}
			foreach ($group as $id => $sheet) {
				$dates = self::dates((int) $sheet->year, (int) $sheet->week);
				if (isset($stored[$id]) && in_array((int) $sheet->status, array(4,8), true)) {
					$days = json_decode($stored[$id], true);
					if (!is_array($days) || count($days) !== 7 || array_diff($dates, array_keys($days))) throw new RuntimeException('TwScheduleError');
				} else {
					$days = self::calendar($dates, tw_get_public_holiday_map_by_day($db, $dates, $entity), array(), $assignments[$sheet->fk_user] ?? array(), false);
				}
				$sheet->total_hours += array_sum(self::holidayHours($days, $worked[$id] ?? array()));
			}
		}
	}

	private function dailyRate(int $uid): bool
	{
		$u = new User($this->db);
		if ($u->fetch($uid) <= 0 || $u->fetch_optionals() < 0) {
			throw new RuntimeException('TwScheduleError');
		}
		return !empty($u->array_options['options_lmdb_daily_rate']);
	}

	/** @param array<string,array<string,int|string|bool|null>> $days */
	public static function covered(array $days): bool
	{
		$total = 0;
		foreach ($days as $day) {
			if ($day['expected'] === null || $day['expected'] !== $day['minutes']) {
				return false;
			}
			$total += $day['minutes'];
		}
		return count($days) === 7 && $total > 0;
	}

	/** Unworked minutes by day. Surplus on another day cannot erase a missing entry.
	 * @param array<string,array<string,int|string|bool|null>> $days
	 * @param array<string,float> $worked Hours by ISO date
	 */
	public static function remaining(array $days, array $worked): ?int
	{
		$remaining = 0;
		foreach (self::effectiveCoverage($days, $worked) as $date => $day) {
			if ($day['expected'] === null) {
				return null;
			}
			$remaining += max(0, $day['expected'] - $day['minutes'] - (int) round(60 * ($worked[$date] ?? 0)));
		}
		return count($days) === 7 ? $remaining : null;
	}

	/** @param array<string,int|string|bool|null> $day */
	public static function label(array $day, Translate $langs): string
	{
		$labels = array('leave' => 'Leave', 'rtt' => 'Rtt', 'public_holiday' => 'PublicHoliday');
		$parts = array();
		foreach (array('am','pm') as $part) {
			if ($day[$part]) {
				$text = $langs->trans('TimesheetWeekHolidayPlaceholder'.$labels[$day[$part]]);
				$parts[] = $day['am'] === $day['pm'] ? $text : $text.' ('.$langs->trans($part === 'am' ? 'TimesheetWeekDailyRateMorning' : 'TimesheetWeekDailyRateAfternoon').')';
			}
		}
		return implode(' / ', array_unique($parts)).($day['minutes'] ? ' '.formatHours($day['minutes']/60) : '');
	}
}
