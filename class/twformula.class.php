<?php
/* Copyright (C) 2026 Pierre Ardoin <developpeur@lesmetiersdubatiment.fr> */
require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
require_once __DIR__.'/twschedule.class.php';

class TwFormula extends CommonObject
{
	public $module = 'timesheetweek';
	public $element = 'twformula';
	public $table_element = 'timesheetweek_schedule';
	public $TRIGGER_PREFIX = 'TIMESHEETWEEK_SCHEDULE';
	public $picto = 'timespent';
	public $ismultientitymanaged = 1;
	public $fields = array(
		'rowid' => array('type'=>'integer', 'label'=>'ID', 'visible'=>0, 'notnull'=>1),
		'label' => array('type'=>'varchar(128)', 'label'=>'Label', 'visible'=>1, 'notnull'=>1),
	);
	public $label;
	public $day_package;
	public $durations;

	/** @var array<int, array{id:int, transparency:int}> Native ActionsAuto user resources. */
	public $sendtouserid = array();

	public function __construct($db)
	{
		$this->db = $db;
	}

	public function fetch($id = null, $ref = null)
	{
		global $conf;
		if ((int) $id <= 0) return 0;
		$sql = 'SELECT * FROM '.MAIN_DB_PREFIX.$this->table_element.' WHERE rowid='.(int) $id.' AND entity='.(int) $conf->entity;
		$res = $this->db->query($sql);
		if (!$res) return -1;
		$row = $this->db->fetch_object($res);
		$this->db->free($res);
		if (!$row) return 0;
		$this->id = (int) $row->rowid;
		$this->entity = (int) $row->entity;
		$this->ref = $this->label = $row->label;
		$this->day_package = (int) $row->day_package;
		$this->durations = $row->durations;
		return 1;
	}

	public function getNomUrl($withpicto = 0, $option = '', $notooltip = 0, $morecss = '')
	{
		global $user, $conf;
		if (!isModEnabled('timesheetweek') || !isModEnabled('hrm') || !empty($user->socid) || (int) $this->entity !== (int) $conf->entity
			|| !$user->hasRight('timesheetweek', 'schedule', 'read') || !$user->hasRight('user', 'user', 'read')) return '';
		return '<a href="'.dol_buildpath('/timesheetweek/schedule.php', 1).'?id='.(int) $this->id.'">'.($withpicto ? img_object('', $this->picto, 'class="pictofixedwidth"') : '').dol_escape_htmltag($this->label).'</a>';
	}

	/** Native Agenda consumes the context synchronously inside the caller's transaction. */
	public function recordChange(User $actor, string $reason, int $uid = 0, string $date = ''): void
	{
		global $langs;
		$langs->load('timesheetweek@timesheetweek');
		$verb = array('Create'=>'CREATE', 'Delete'=>'DELETE', 'Update'=>'UPDATE', 'Assign'=>'UPDATE', 'End'=>'UPDATE', 'Cancel'=>'UPDATE', 'Correct'=>'UPDATE', 'Erase'=>'UPDATE', 'Resume'=>'UPDATE');
		if ($uid) {
			$employee = new User($this->db);
			if ($employee->fetch($uid) <= 0) throw new RuntimeException('TwScheduleError');
			$message = $langs->transnoentities('TwEvent'.$reason, $employee->getFullName($langs), $this->label, dol_print_date($this->db->jdate($date), 'day'));
		} else {
			$message = $langs->transnoentities('TwEvent'.$reason, $this->label);
		}
		$this->context = array('trigger_reason'=>$reason, 'fk_user'=>$uid, 'effective_date'=>$date, 'actionmsg2'=>dol_trunc($message, 120), 'actionmsg'=>$message);
		// ActionsAuto replaces the default owner resource when sendtouserid is set.
		if ($uid > 0) {
			foreach (array((int) $actor->id, $uid) as $userId) {
				$this->sendtouserid[$userId] = array('id'=>$userId, 'transparency'=>0);
			}
		}
		try {
			if ($this->call_trigger($this->TRIGGER_PREFIX.'_'.$verb[$reason], $actor) < 0) {
				throw new RuntimeException('TwScheduleError');
			}
		} finally {
			$this->sendtouserid = array();
			unset($this->context['actionmsg'], $this->context['actionmsg2'], $this->actionmsg, $this->actionmsg2);
		}
	}
}
