<?php
/* Copyright (C) 2026 Pierre Ardoin <developpeur@lesmetiersdubatiment.fr> */
$res = 0;
if (file_exists('../main.inc.php')) $res = include '../main.inc.php';
if (!$res && file_exists('../../main.inc.php')) $res = include '../../main.inc.php';
if (!$res) die('Include of main fails');

require_once __DIR__.'/class/twschedule.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
$langs->loadLangs(array('timesheetweek@timesheetweek', 'users', 'other', 'main', 'hrm'));
if (!isModEnabled('hrm') || !isModEnabled('timesheetweek') || !empty($user->socid) || !$user->hasRight('timesheetweek', 'schedule', 'read') || !$user->hasRight('user', 'user', 'read')) {
	accessforbidden();
}
$canWrite = $user->hasRight('timesheetweek', 'schedule', 'write');
$canDelete = $user->hasRight('timesheetweek', 'schedule', 'delete');
$entity = (int) $conf->entity;
$service = new TwSchedule($db, $entity);
$form = new Form($db);
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$url = dol_buildpath('/timesheetweek/schedule.php', 1);
$table = MAIN_DB_PREFIX.'timesheetweek_schedule';
$links = MAIN_DB_PREFIX.'timesheetweek_assignment';
$where = ' WHERE entity='.$entity.' AND rowid='.$id;
$today = date('Y-m-d', dol_now());
$hookmanager->initHooks(array('timesheetweekschedule'));
if (in_array($action, array('save','assign','end','delete'), true)) {
	if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !GETPOST('token', 'alpha') || ($action === 'delete' ? !$canDelete : !$canWrite)) {
		accessforbidden();
	}
	try {
		if (!$db->begin()) throw new RuntimeException('TwScheduleError');
		if ($action === 'end') {
			$assignment = GETPOSTINT('assignment');
			$existing = $service->rows('SELECT fk_user,date_start FROM '.$links.' WHERE entity='.$entity.' AND fk_schedule='.$id.' AND rowid='.$assignment)[0] ?? null;
			if (!$existing) throw new RuntimeException('TwConflict');
			$service->assign((int) $existing->fk_user, 0, max($today, $existing->date_start), $assignment);
		} elseif ($action === 'assign') {
			$start = TwSchedule::effectiveDate();
			$users = GETPOST('employees', 'array:int');
			if (!$users || !$id) throw new RuntimeException('TwScheduleError');
			sort($users, SORT_NUMERIC);
			foreach (array_unique($users) as $uid) {
				$service->assign((int) $uid, $id, $start);
			}
		} else {
			if ($id && !$service->rows('SELECT rowid FROM '.$table.$where.' FOR UPDATE')) {
				throw new RuntimeException('TwScheduleError');
			}
			$used = $id && $service->rows('SELECT rowid FROM '.$links.' WHERE entity='.$entity.' AND fk_schedule='.$id.' LIMIT 1 FOR UPDATE');
			if ($action === 'delete') {
				if (!$id || $used || GETPOST('confirm', 'alpha') !== 'yes') throw new RuntimeException('TwInUse');
				$service->write('DELETE FROM '.$table.$where);
				$id = 0;
			} else {
				$label = trim(GETPOST('label', 'alphanohtml'));
				$package = GETPOSTINT('package');
				if ($label === '' || dol_strlen($label) > 128 || !in_array($package, array(0,1), true)) throw new RuntimeException('TwScheduleError');
				$set = "label='".$db->escape($label)."'";
				if (!$used) {
					$minutes = array();
					for ($i = 0; $i < 14; $i++) {
						$h = GETPOST('part'.$i.'hour', 'alpha');
						$m = GETPOST('part'.$i.'min', 'alpha');
						if (!preg_match('/^[0-9]{0,2}$/D', $h) || !preg_match('/^[0-9]{0,2}$/D', $m) || (int) $m > 59 || 60*(int) $h+(int) $m > 720) {
							throw new RuntimeException('TwScheduleError');
						}
						$minutes[] = $package ? 0 : 60*(int) $h+(int) $m;
					}
					if (!$package && !array_sum($minutes)) throw new RuntimeException('TwScheduleError');
					$set .= ",day_package=".$package.",durations='".implode(',', $minutes)."'";
				}
				$service->write($id ? 'UPDATE '.$table.' SET '.$set.$where : 'INSERT INTO '.$table.' SET entity='.$entity.','.$set);
				if (!$id) $id = (int) $db->last_insert_id($table);
			}
		}
		if ($db->commit() <= 0) throw new RuntimeException('TwScheduleError');
		setEventMessages($langs->trans('RecordSaved'), null, 'mesgs');
		header('Location: '.$url.($id ? '?id='.$id : ''));
		exit;
	} catch (RuntimeException $e) {
		$db->rollback();
		setEventMessages($langs->trans($e->getMessage()), null, 'errors');
		$action = $action === 'save' ? 'edit' : '';
	}
}

$days = array('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday');
$editing = $action === 'edit';
if ($editing && !$canWrite) accessforbidden();
$hidden = '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="id" value="'.$id.'">';
try {
	$row = $id ? ($service->rows('SELECT * FROM '.$table.$where)[0] ?? null) : null;
	if ($id && !$row) accessforbidden();
	llxHeader('', $langs->trans('TwSchedules'));
	if (!$id && !$editing) {
		$limit = GETPOSTINT('limit') > 0 ? GETPOSTINT('limit') : (int) $conf->liste_limit;
		$search = GETPOST('search_label', 'alphanohtml');
		$page = max(0, GETPOSTINT('page'));
		if (GETPOSTISSET('button_removefilter')) {
			$search = '';
			$page = 0;
		}
		$order = GETPOST('sortorder', 'aZ09') === 'DESC' ? 'DESC' : 'ASC';
		$param = '&search_label='.urlencode($search);
		$sql = ' FROM '.$table.' s WHERE s.entity='.$entity.($search !== '' ? natural_search('s.label', $search) : '');
		$count = (int) $service->rows('SELECT COUNT(*) AS nb'.$sql)[0]->nb;
		$rows = $service->rows("SELECT s.*, (SELECT COUNT(*) FROM ".$links." a JOIN ".MAIN_DB_PREFIX."user u ON u.rowid=a.fk_user WHERE a.entity=s.entity AND a.fk_schedule=s.rowid AND ".tw_sql_user_has_entity_access('u', (string) $entity)." AND a.date_start<='".$today."' AND (a.date_end IS NULL OR a.date_end>='".$today."')) AS nb".$sql.$db->order('s.label', $order).$db->plimit($limit, $page*$limit));
		print '<form method="get" action="'.$url.'">';
		print_barre_liste($langs->trans('TwSchedules'), $page, $url, $param, 's.label', $order, '', count($rows), $count, 'user', 0, dolGetButtonTitle($langs->trans('New'), '', 'fa fa-plus-circle', $url.'?action=edit', '', $canWrite), '', $limit);
		print '<div class="div-table-responsive"><table class="liste centpercent"><tr class="liste_titre"><td><input class="flat" name="search_label" value="'.dol_escape_htmltag($search).'"></td><td colspan="9">'.$form->showFilterButtons().'</td></tr><tr class="liste_titre">';
		print_liste_field_titre('Label', $url, 's.label', '', $param, '', 's.label', $order);
		foreach ($days as $key) print '<td>'.$langs->trans('TimesheetWeekDay'.$key).'</td>';
		print '<td>'.$langs->trans('Total').'</td><td>'.$langs->trans('Employees').'</td>';
		print '</tr>';
		foreach ($rows as $item) {
			print '<tr class="oddeven"><td><a href="'.$url.'?id='.(int) $item->rowid.'">'.dol_escape_htmltag($item->label).'</a></td>';
			$values = explode(',', $item->durations);
			foreach (array_chunk($values, 2) as $pair) print '<td>'.(array_sum($pair) ? formatHours(array_sum($pair)/60) : '–').'</td>';
			print '<td>'.($item->day_package ? $langs->trans('TimesheetWeekDailyRateLabel') : formatHours(array_sum($values)/60)).'</td><td>'.(int) $item->nb.'</td></tr>';
		}
		if (!$rows) print '<tr class="oddeven"><td colspan="10" class="opacitymedium">'.$langs->trans('NoRecordFound').'</td></tr>';
		print '</table></div></form>';
	} else {
		$used = $id && $service->rows('SELECT rowid FROM '.$links.' WHERE entity='.$entity.' AND fk_schedule='.$id.' LIMIT 1');
		$values = explode(',', $row->durations ?? '0,0,0,0,0,0,0,0,0,0,0,0,0,0');
		print load_fiche_titre($langs->trans('TwFormula'), '<a href="'.$url.'">'.$langs->trans('BackToList').'</a>', 'user');
		if ($editing) {
			print '<form method="post" action="'.$url.'">'.$hidden.'<input type="hidden" name="action" value="save">';
			print '<label class="fieldrequired">'.$langs->trans('Label').' <input required maxlength="128" name="label" value="'.dol_escape_htmltag(GETPOSTISSET('label') ? GETPOST('label','alphanohtml') : ($row->label ?? '')).'"></label> ';
			if (!$used) print $form->selectarray('package', array(0 => $langs->trans('TwHourly'),1 => $langs->trans('TimesheetWeekDailyRateLabel')), GETPOSTISSET('package') ? GETPOSTINT('package') : ($row->day_package ?? 0));
			else print $langs->trans('TwInUse');
		} else {
			print '<h3>'.dol_escape_htmltag($row->label).'</h3>';
		}
		print '<div class="div-table-responsive-no-min"><table class="noborder centpercent"><tr class="liste_titre"><td>'.$langs->trans('Day').'</td><td>'.$langs->trans('TimesheetWeekDailyRateMorning').'</td><td>'.$langs->trans('TimesheetWeekDailyRateAfternoon').'</td><td>'.$langs->trans('Total').'</td></tr>';
		foreach ($days as $n => $key) {
			print '<tr class="oddeven"><td>'.$langs->trans('TimesheetWeekDay'.$key).'</td>';
			foreach (array(2*$n,2*$n+1) as $i) {
				print '<td>';
				if ($editing && !$used) {
					$seconds = GETPOSTISSET('part'.$i.'hour') ? 3600*GETPOSTINT('part'.$i.'hour')+60*GETPOSTINT('part'.$i.'min') : 60*(int) $values[$i];
					$form->select_duration('part'.$i, $seconds, 0, 'text');
				} else print formatHours($values[$i]/60);
				print '</td>';
			}
			print '<td>'.($editing && !$used ? '–' : formatHours(($values[$i-1]+$values[$i])/60)).'</td></tr>';
		}
		print '</table></div>';
		if ($editing) {
			print '<input class="button" type="submit" value="'.$langs->trans('Save').'"></form>';
		} else {
			print '<b>'.($row->day_package ? $langs->trans('TimesheetWeekDailyRateLabel') : formatHours(array_sum($values)/60)).'</b>';
			if ($canWrite) print '<a class="butAction" href="'.$url.'?id='.$id.'&action=edit">'.$langs->trans('Modify').'</a>';
			if ($canDelete && !$used) print '<form method="post" action="'.$url.'">'.$hidden.'<input type="hidden" name="action" value="delete"><button class="butActionDelete" name="confirm" value="yes">'.$langs->trans('Delete').'</button></form>';
			print load_fiche_titre($langs->trans('Employees'));
			$scope = tw_sql_user_has_entity_access('u', (string) $entity);
			$staff = $service->rows('SELECT a.*,u.lastname,u.firstname FROM '.$links.' a JOIN '.MAIN_DB_PREFIX.'user u ON u.rowid=a.fk_user WHERE a.entity='.$entity.' AND a.fk_schedule='.$id.' AND '.$scope.' ORDER BY a.date_start DESC,u.lastname');
			print '<table class="noborder centpercent"><tr class="liste_titre"><td>'.$langs->trans('User').'</td><td>'.$langs->trans('DateStart').'</td><td>'.$langs->trans('DateEnd').'</td><td></td></tr>';
			foreach ($staff as $member) {
				print '<tr class="oddeven"><td><a href="'.DOL_URL_ROOT.'/user/card.php?id='.(int) $member->fk_user.'">'.dol_escape_htmltag($member->firstname.' '.$member->lastname).'</a></td><td>'.dol_print_date($db->jdate($member->date_start),'day').'</td><td>'.($member->date_end ? dol_print_date($db->jdate($member->date_end),'day') : '').'</td><td>';
				if ($canWrite && !$member->date_end) {
					$endLabel = $member->date_start >= $today ? 'TwCancelAssignment' : 'TwEndToday';
					print '<form method="post" action="'.$url.'">'.$hidden.'<input type="hidden" name="action" value="end"><button class="button small" name="assignment" value="'.(int) $member->rowid.'">'.$langs->trans($endLabel).'</button></form>';
				}
				print '</td></tr>';
			}
			if (!$staff) print '<tr class="oddeven"><td colspan="4" class="opacitymedium">'.$langs->trans('NoRecordFound').'</td></tr>';
			print '</table>';
			if ($canWrite) {
				$eligible = $service->rows("SELECT u.rowid,u.lastname,u.firstname,u.login FROM ".MAIN_DB_PREFIX."user u LEFT JOIN ".MAIN_DB_PREFIX."user_extrafields x ON x.fk_object=u.rowid WHERE u.employee=1 AND u.statut=1 AND COALESCE(u.fk_soc,0)=0 AND ".$scope." AND COALESCE(x.lmdb_daily_rate,0)=".(int) $row->day_package." AND NOT EXISTS (SELECT 1 FROM ".$links." a WHERE a.entity=".$entity." AND a.fk_user=u.rowid AND (a.date_end IS NULL OR a.date_end>='".$today."')) ORDER BY u.lastname,u.firstname");
				$options = array();
				foreach ($eligible as $u) $options[$u->rowid] = $u->firstname.' '.$u->lastname.' ('.$u->login.')';
				print '<form method="post" action="'.$url.'">'.$hidden.'<input type="hidden" name="action" value="assign">';
				print $form->multiselectarray('employees', $options, array(), 0, 0, 'minwidth300');
				print ' '.$langs->trans('TwEffective').' '.$form->selectDate(dol_now(), 'tweffect');
				print '<button class="button">'.$langs->trans('Add').'</button></form>';
			}
		}
	}
} catch (RuntimeException $e) {
	print '<div class="error">'.$langs->trans('TwScheduleError').'</div>';
}
llxFooter();
$db->close();
