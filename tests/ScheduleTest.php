<?php
// CLI only. SQLite exercises the relational logic, not InnoDB row locks.
if (PHP_SAPI !== 'cli') exit(1);
define('MAIN_DB_PREFIX', 'test_');
require_once __DIR__.'/../class/twschedule.class.php';

function checkSchedule(bool $ok, string $case): void
{
	if (!$ok) throw new LogicException($case);
}
class Holiday { const STATUS_APPROVED = 3; }
function isModEnabled($name) { return in_array($name, array('timesheetweek', 'hrm'), true) || ($name === 'holiday' && !empty($GLOBALS['holidayEnabled'])); }
class User {
	public $array_options = array();
	public $id = 1;
	public $context = array();
	public $allow = true;
	public function hasRight(...$args) { return $this->allow; }
	public function fetch($uid) { $this->array_options['options_lmdb_daily_rate'] = $uid === 3; return 1; }
	public function fetch_optionals() { return 1; }
}
class DoliDB {
	public PDO $pdo;
	public function __construct() { $this->pdo = new PDO('sqlite::memory:'); }
	public function query($sql) {
		$sql = str_replace(' FOR UPDATE', '', $sql);
		$sql = preg_replace("/DATE_SUB\\(('[-0-9]+'), INTERVAL 1 DAY\\)/", "date($1,'-1 day')", $sql);
		return $this->pdo->query($sql);
	}
	public function sanitize($s) { return preg_replace("/[^0-9,]/", "", $s); }
	public function escape($s) { return str_replace("'", "''", $s); }
	public function free($r) { $r->closeCursor(); }
	public function fetch_object($r) { return $r->fetchObject(); }
}

$week = TwSchedule::dates(2026, 15);
$minutes = array(240,240,240,240,240,240,240,240,240,180,0,0,0,0);
$leave = (object) array('date_debut'=>'2026-04-06','date_fin'=>'2026-04-12','halfday'=>0,'type_code'=>'CP','type_label'=>'');
$days = array();
foreach ($week as $name => $date) {
	$days[$name] = TwSchedule::day($date, $name === 'Monday', array($leave,$leave), $minutes);
}
checkSchedule(TwSchedule::covered($days) && array_sum(array_column($days,'minutes')) === 2340, '39 h covered without duplicate');
checkSchedule($days['Monday']['am'] === 'public_holiday' && $days['Monday']['minutes'] === 480, 'holiday priority');
checkSchedule($days['Saturday']['minutes'] === 0 && !$days['Saturday']['am'], 'rest day');
$leave->date_debut = $leave->date_fin = $week['Friday'];
$leave->type_code = 'RTT';
foreach (array(1=>240,-1=>180) as $code=>$expected) {
	$leave->halfday = $code;
	$day = TwSchedule::day($week['Friday'], false, array($leave), $minutes);
	checkSchedule(!$day['locked'] && $day['minutes'] === $expected && in_array('rtt',$day,true), 'Friday half');
}
$leave->date_debut = $week['Thursday'];
$leave->halfday = 2;
checkSchedule(TwSchedule::day($week['Thursday'], false, array($leave), $minutes)['am'] === '', 'starts afternoon');
checkSchedule(TwSchedule::day($week['Friday'], false, array($leave), $minutes)['pm'] === '', 'ends morning');
checkSchedule(TwSchedule::day($week['Friday'], true, array(), null)['minutes'] === 0, 'no guessed hours');

$db = new DoliDB();
$db->query("CREATE TABLE test_user(rowid INTEGER,entity INTEGER,employee INTEGER,statut INTEGER,fk_soc INTEGER,weeklyhours INTEGER)");
$db->query("INSERT INTO test_user VALUES (1,1,1,1,NULL,39),(2,2,1,1,NULL,39),(3,1,1,1,NULL,39),(4,1,1,1,NULL,35)");
$db->query("CREATE TABLE test_timesheetweek_schedule(rowid INTEGER,entity INTEGER,label TEXT,day_package INTEGER,active INTEGER,durations TEXT)");
$db->query("CREATE TABLE test_timesheetweek_assignment(rowid INTEGER PRIMARY KEY,entity INTEGER,fk_user INTEGER,fk_schedule INTEGER,date_start TEXT,date_end TEXT)");
$db->query("CREATE TABLE test_const(entity INTEGER,name TEXT,value TEXT)");
$db->query("INSERT INTO test_const VALUES (1,'MAIN_INFO_SOCIETE_COUNTRY','1:FR')");
$db->query("CREATE TABLE test_c_hrm_public_holiday(id INTEGER,entity INTEGER,active INTEGER,fk_country INTEGER,code TEXT,dayrule TEXT,year INTEGER,month INTEGER,day INTEGER)");
$db->query("INSERT INTO test_c_hrm_public_holiday VALUES (1,1,1,1,'FR','eastermonday',0,0,0),(2,2,1,1,'X','',0,4,7)");
foreach (array(1,2) as $id) $db->query("INSERT INTO test_timesheetweek_schedule VALUES (".$id.",1,'A',0,1,'".implode(',', $minutes)."')");
$service = new TwSchedule($db,1);
class TwFormula {
	public static array $events = array();
	public int $entity = 1;
	public int $id;
	public function fetch($id) { $this->id = $id; return 1; }
	public function recordChange(User $actor, string $reason, int $uid, string $date): void {
		self::$events[] = array($this->id, $reason, $uid, $date);
	}
}
$actor = new User();
$service->assign($actor, 1,1,'2026-01-01');
foreach (array(1=>'TwConflict',2=>'TwScheduleError',3=>'TwScheduleError',4=>'TwMismatch') as $uid=>$error) {
	try {
		$service->assign($actor, $uid,2,'2026-02-01');
		throw new LogicException('Unexpected assignment');
	} catch (RuntimeException $e) {
		checkSchedule($e->getMessage() === $error, $error);
	}
}
$service->assign($actor, 1,2,'2026-07-01',1);
checkSchedule($service->assignments(1,'2026-06-30','2026-06-30')[0]->date_end === '2026-06-30','transfer ends previous day');
checkSchedule($service->assignments(1,'2026-07-01','2026-07-01')[0]->fk_schedule === 2,'transfer');
$live = $service->coverage(1,$week);
checkSchedule($live[$week['Monday']]['minutes'] === 480 && $live[$week['Tuesday']]['minutes'] === 0, 'standalone holiday by entity with leave disabled');
$db->query('CREATE TABLE test_timesheet_week(rowid INTEGER,entity INTEGER,fk_user INTEGER,status INTEGER)');
$db->query('INSERT INTO test_timesheet_week VALUES (1,1,1,4)');
$db->query('CREATE TABLE test_timesheetweek_coverage(entity INTEGER,fk_sheet INTEGER,snapshot TEXT)');
$db->query("INSERT INTO test_timesheetweek_coverage VALUES (1,1,'".json_encode(array_combine(array_values($week),array_values($days)))."')");
checkSchedule(TwSchedule::covered($service->coverage(1,$week,1)), 'approval snapshot');
$db->query('UPDATE test_timesheet_week SET status=0');
checkSchedule(!TwSchedule::covered($service->coverage(1,$week,1)), 'draft recomputes');
$holidayEnabled = true;
$db->query('CREATE TABLE test_holiday(fk_user INTEGER,entity INTEGER,statut INTEGER,date_debut TEXT,date_fin TEXT,halfday INTEGER,fk_type INTEGER)');
$db->query('CREATE TABLE test_c_holiday_types(rowid INTEGER,code TEXT,label TEXT)');
$db->query("INSERT INTO test_c_holiday_types VALUES (1,'CP','CP'),(2,'RTT','RTT')");
$db->query("INSERT INTO test_holiday VALUES (1,1,3,'2026-04-06','2026-04-09',0,1),(1,1,3,'2026-04-10','2026-04-10',-1,2),(1,1,1,'2026-04-10','2026-04-10',1,1),(1,2,3,'2026-04-10','2026-04-10',1,1)");
$live = $service->coverage(1,$week);
checkSchedule($live[$week['Monday']]['pm'] === 'public_holiday', 'approved leave overlaps Easter');
checkSchedule($live[$week['Friday']]['am'] === '' && $live[$week['Friday']]['pm_minutes'] === 180, 'ignore pending and foreign leave');
checkSchedule(TwSchedule::remaining($live,array()) === 240, 'four hours outstanding');
checkSchedule(TwSchedule::remaining($live,array($week['Friday']=>4)) === 0, 'Friday completed');
checkSchedule(TwSchedule::remaining($live,array($week['Tuesday']=>4)) === 240, 'no cross-day offset');
$monday = $week['Monday'];
$friday = $week['Friday'];
$two = $live;
$two[$friday] = TwSchedule::day($friday, true, array(), $minutes);
checkSchedule(array_sum(TwSchedule::holidayHours($two, array($monday=>0))) === 15.0, '8h and 7h credited even with zero entry');
checkSchedule(TwSchedule::holidayHours($two, array($monday=>0.25)) === array($friday=>7.0), 'partial work cancels only Monday');
checkSchedule(TwSchedule::remaining($two, array($monday=>0.25)) === 465, 'partial holiday work leaves 7h45');
checkSchedule(TwSchedule::effectiveCoverage($two, array($monday=>2))[$monday]['locked'], 'override does not change permission');
$db->query('CREATE TABLE test_user_extrafields(fk_object INTEGER,lmdb_daily_rate INTEGER)');
$db->query('CREATE TABLE test_timesheet_week_line(entity INTEGER,fk_timesheet_week INTEGER,fk_task INTEGER,day_date TEXT,hours REAL)');
$db->query("INSERT INTO test_timesheet_week_line VALUES (1,1,1,'$monday',0),(1,1,NULL,'$monday',1),(2,1,1,'$monday',1),(1,1,2,'$friday',4)");
$sheet = (object) array('rowid'=>1,'entity'=>1,'fk_user'=>1,'status'=>0,'year'=>2026,'week'=>15,'total_hours'=>31.0);
$readTotal = static function () use ($sheet, $db) {
	$row = clone $sheet;
	TwSchedule::addHolidayTotals($db, array($row));
	return $row->total_hours;
};
checkSchedule($readTotal() === 39.0, 'list includes Monday despite unrelated lines');
$db->query("INSERT INTO test_timesheet_week_line VALUES (1,1,5,'$monday',1),(1,1,6,'$monday',2)");
$sheet->total_hours = 34.0;
checkSchedule($readTotal() === 34.0, 'multiple tasks replace credit once');
$db->query('DELETE FROM test_timesheet_week_line WHERE fk_task IN (5,6)');
$sheet->total_hours = 31.0;
checkSchedule($readTotal() === 39.0, 'credit returns after last task removed');
$db->query('INSERT INTO test_user_extrafields VALUES (1,1)');
checkSchedule($readTotal() === 31.0, 'daily rate excluded');
$sheet->status = 4;
checkSchedule($readTotal() === 39.0, 'frozen coverage survives schedule change');
$db->query('DELETE FROM test_user_extrafields');
$pdfSource = file_get_contents(__DIR__.'/../core/modules/timesheetweek/doc/pdf_standard_timesheetweek.modules.php');
checkSchedule(strpos($pdfSource, 'new TwSchedule($this->db, $objectEntity)') !== false && strpos($pdfSource, '$objectEntity = (int) $object->entity;') !== false, 'PDF uses sheet entity');
// Simulate hook dispatch and the native transaction, preserving production trigger code.
require_once __DIR__.'/../class/actions_timesheetweek.class.php';
class DolibarrTriggers {
	public $db, $name, $family, $description, $version, $picto;
}
function GETPOSTISSET($key) { return isset($_POST[$key]); }
function GETPOST($key,$type) { return $_POST[$key] ?? ''; }
function GETPOSTINT($key) { return (int) ($_POST[$key] ?? 0); }
$source = file_get_contents(__DIR__.'/../core/triggers/interface_99_modTimesheetWeek_TimesheetWeekTriggers.class.php');
eval(substr($source, strpos($source,'class InterfaceTimesheetWeekTriggers extends')));
$trigger = new InterfaceTimesheetWeekTriggers($db);
$hooks = new ActionsTimesheetweek($db);
$sql = 'SELECT a.id, a.label as label, o.label';
$hooks->showActionsDoneListSelect(array('filterobj'=>new TwFormula(), 'sql'=>&$sql));
checkSchedule($sql === 'SELECT a.id, a.label as label, o.label AS schedule_label', 'preserve agenda title');
$sql = 'SELECT a.id, a.label as label, o.label';
$hooks->showActionsDoneListSelect(array('filterobj'=>new User(), 'sql'=>&$sql));
checkSchedule($sql === 'SELECT a.id, a.label as label, o.label', 'leave unrelated agenda queries intact');
$conf = (object) array('entity'=>1);
$actor = new User();
$target = new User();
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = array('twformula'=>'1','twprevious'=>'2','tweffectyear'=>'2027','tweffectmonth'=>'1','tweffectday'=>'1');
$action = 'update';
checkSchedule($trigger->runTrigger('USER_MODIFY',$target,$actor,null,$conf) === 0,'ignore unrelated form');
$hooks->doActions(array('context'=>'usercard:globalcard'),$target,$action,null);
$actor->allow = false;
checkSchedule($trigger->runTrigger('USER_MODIFY',$target,$actor,null,$conf) < 0,'denied form');
$actor->allow = true;
$hooks->doActions(array('context'=>'usercard'),$target,$action,null);
$db->pdo->beginTransaction();
checkSchedule($trigger->runTrigger('USER_MODIFY',$target,$actor,null,$conf) === 1,'user transfer');
$db->pdo->commit();
checkSchedule($service->assignments(1,'2027-01-01','2027-01-01')[0]->fk_schedule === 1,'transfer visible to both views');
$db->query("INSERT INTO test_user VALUES (5,1,1,1,NULL,39)");
$target->id = 5;
$action = 'add';
$_POST['twprevious'] = '0';
$hooks->doActions(array('context'=>'usercard'),$target,$action,null);
checkSchedule($trigger->runTrigger('USER_CREATE',$target,$actor,null,$conf) === 1,'assign on creation');
checkSchedule(count($service->assignments(5,'2027-01-01','2027-01-01')) === 1,'new user');
$db->query("INSERT INTO test_timesheetweek_schedule VALUES (3,1,'Forfait',1,1,'0,0,0,0,0,0,0,0,0,0,0,0,0,0')");
$service->assign($actor, 3,3,'2026-01-01');
$daily = $service->coverage(3,$week);
checkSchedule($daily[$week['Monday']]['minutes'] === 0 && TwSchedule::remaining($daily,array()) === null,'daily-rate excluded');
$active = $service->assignments(5, '2027-01-15', '2027-01-15')[0];
$service->assign($actor, 5,0,'2027-01-15',(int) $active->rowid);
checkSchedule(!$service->assignments(5,'2027-01-15','2027-01-15'), 'end assignment');
checkSchedule(array_column(TwFormula::$events, 1) === array('Assign','End','Assign','End','Assign','Assign','Assign','End'), 'one event per changed formula');
checkSchedule(TwFormula::$events[3] === array(2,'End',1,'2027-01-01') && TwFormula::$events[4] === array(1,'Assign',1,'2027-01-01'), 'both sides of user transfer');
function dol_now() { return strtotime('2027-01-20 12:00'); }
$key = (int) $active->rowid;
$_POST['tweffectday'] = 2;
$_POST['twuntilday'] = 12;
$_POST['twuntilmonth'] = 1;
$_POST['twuntilyear'] = 2027;
$service->revise($actor,1,$key,'2027-01-01_2027-01-14','correct');
$_POST['tweffectday'] = 15;
$service->revise($actor,1,$key,'2027-01-02_2027-01-12','resume');
checkSchedule(!$service->assignments(5,'2027-01-13','2027-01-14'), 'resume preserves gap');
$_POST['tweffectday'] = 2;
$_POST['twuntilday'] = 15;
try {
	$service->revise($actor,1,$key,'2027-01-02_2027-01-12','correct');
	throw new LogicException('Overlap accepted');
} catch (RuntimeException $e) {
	checkSchedule($e->getMessage() === 'TwConflict','inclusive overlap');
}
$service->revise($actor,1,$key,'2027-01-02_2027-01-12','erase');
checkSchedule(!$service->assignments(5,'2027-01-02','2027-01-12'),'erase');
$current = $service->assignments(5,'2027-01-15','2027-01-15')[0];
$service->assign($actor,5,2,'2027-02-01',(int) $current->rowid);
$db->query('UPDATE test_user SET statut=0 WHERE rowid=5');
checkSchedule($trigger->runTrigger('USER_ENABLEDISABLE',$target,$actor,null,$conf) === 1,'disable');
checkSchedule(count($service->assignments(5,'2027-01-19','2027-01-19')) === 1 && !$service->assignments(5,'2027-01-20','9999-12-31'),'disable preserves past only');
checkSchedule(array_slice(array_column(TwFormula::$events,1),-7) === array('Correct','Resume','Erase','End','Assign','End','Cancel'), 'event sequence');
$db->query('UPDATE test_user SET statut=1 WHERE rowid=5');
$trigger->runTrigger('USER_ENABLEDISABLE',$target,$actor,null,$conf);
checkSchedule(!$service->assignments(5,'2027-01-20','9999-12-31'),'enable does not restore assignment');
echo "Schedule tests passed (SQLite simulation).\n";
