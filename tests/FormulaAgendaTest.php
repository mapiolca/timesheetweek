<?php
// CLI only. Use the actual CommonObject base and capture the native trigger inputs.
if (PHP_SAPI !== 'cli') exit(1);
$root = getenv('DOL_DOCUMENT_ROOT') ?: __DIR__.'/../../dolibarr/htdocs';
if (!is_file($root.'/core/class/commonobject.class.php')) {
	echo "Skipped formula Agenda test (set DOL_DOCUMENT_ROOT to Dolibarr htdocs).\n";
	exit(0);
}
define('DOL_DOCUMENT_ROOT', $root);
require_once __DIR__.'/../class/twformula.class.php';

class User {
	public int $id = 5;
	public function fetch($id) { $this->id = $id; return 1; }
	public function getFullName($langs) { return 'Employee '.$this->id; }
}
function dol_print_date($date, $format) { return $date; }
function dol_trunc($text, $length) { return substr($text, 0, $length); }
$langs = new class {
	public function load($catalog) {}
	public function transnoentities(...$args) { return implode(' ', $args); }
};
$db = new class {
	public function jdate($date) { return $date; }
};
$formula = new class($db) extends TwFormula {
	public array $calls = array();
	public int $result = 1;
	public function call_trigger($triggerName, $user) {
		$this->calls[] = array($triggerName, $user->id, $this->sendtouserid, $this->context['actionmsg']);
		return $this->result;
	}
};
$formula->label = '39 h';
$actor = new User();
foreach (array('Assign', 'End', 'Cancel') as $reason) {
	$formula->recordChange($actor, $reason, 3, '2026-12-30');
	$expected = array(5=>array('id'=>5, 'transparency'=>0), 3=>array('id'=>3, 'transparency'=>0));
	if ($formula->calls !== array(array('TIMESHEETWEEK_SCHEDULE_UPDATE', 5, $expected, 'TwEvent'.$reason.' Employee 3 39 h 2026-12-30'))) {
		throw new LogicException($reason);
	}
	$formula->calls = array();
}
$formula->result = -1;
try {
	$formula->recordChange($actor, 'Assign', 5, '2026-12-30');
	throw new LogicException('Trigger error lost');
} catch (RuntimeException $e) {
	if ($e->getMessage() !== 'TwScheduleError') throw $e;
}
if (count($formula->calls[0][2]) !== 1 || $formula->sendtouserid || isset($formula->context['actionmsg'])) {
	throw new LogicException('Duplicate resource or stale context');
}
$formula->result = 1;
$formula->recordChange($actor, 'Update');
if ($formula->calls[1][2] !== array()) throw new LogicException('Employee leaked to unrelated update');
echo "Formula Agenda trigger simulation passed.\n";
