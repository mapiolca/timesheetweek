<?php
/* Copyright (C) 2026 Pierre Ardoin <developpeur@lesmetiersdubatiment.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';
dol_include_once('/timesheetweek/class/timesheetweek.class.php');

require_once __DIR__.'/../../class/twformula.class.php';

/**
 * Trigger class for TimesheetWeek native integrations.
 */
class InterfaceTimesheetWeekTriggers extends DolibarrTriggers
{
	/** @var string */
	public $error = '';

	/** @var array<int,string> */
	public $errors = array();

	/**
	 * Constructor.
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
		$this->name = 'timesheetweektriggers';
		$this->family = 'timesheetweek';
		$this->description = 'TimesheetWeek native events';
		$this->version = 'dolibarr';
		$this->picto = 'fa-calendar-check';
	}

	/**
	 * Execute trigger.
	 *
	 * @param string       $action Trigger code
	 * @param CommonObject $object Current object
	 * @param User         $user Current user
	 * @param Translate    $langs Translation handler
	 * @param Conf         $conf Dolibarr configuration
	 * @return int
	 */
	public function runTrigger($action, $object, $user, $langs, $conf)
	{
		if (!isModEnabled('timesheetweek')) {
			return 0;
		}

		if ($object instanceof User && $action === 'USER_ENABLEDISABLE') {
			try {
				// Lifecycle invariant in the native user transaction, scoped to this entity.
				$service = new TwSchedule($this->db, (int) $conf->entity);
				$service->closeDisabled($user, (int) $object->id);
				return 1;
			} catch (RuntimeException $e) {
				$this->error = $e->getMessage();
				return -1;
			}
		}

		if ($object instanceof User && in_array($action, array('USER_CREATE', 'USER_MODIFY'), true)
			&& ($object->context['tw_assignment'] ?? '') === $action) {
			unset($object->context['tw_assignment']);
			try {
				$value = GETPOST('twformula', 'alpha');
				if (!empty($user->socid) || !$user->hasRight('timesheetweek', 'schedule', 'write')
					|| !$user->hasRight('timesheetweek', 'schedule', 'read') || !$user->hasRight('user', 'user', 'write')
					|| !$user->hasRight('user', 'user', 'read') || !is_string($value) || !ctype_digit($value)) {
					throw new RuntimeException('ErrorForbidden');
				}
				$service = new TwSchedule($this->db, (int) $conf->entity);
				$service->assign($user, (int) $object->id, (int) $value, TwSchedule::effectiveDate(), GETPOSTINT('twprevious'));
				return 1;
			} catch (RuntimeException $e) {
				$this->error = $e->getMessage();
				return -1;
			}
		}

		if (!($object instanceof TimesheetWeek)) {
			return 0;
		}

		$supportedTriggers = array(
			TimesheetWeek::TRIGGER_CREATE,
			TimesheetWeek::TRIGGER_UPDATE,
			TimesheetWeek::TRIGGER_DELETE,
			TimesheetWeek::TRIGGER_SUBMIT,
			TimesheetWeek::TRIGGER_APPROVE,
			TimesheetWeek::TRIGGER_REFUSE,
			TimesheetWeek::TRIGGER_SETDRAFT,
			TimesheetWeek::TRIGGER_SEAL,
			TimesheetWeek::TRIGGER_UNSEAL,
		);
		if (!in_array($action, $supportedTriggers, true)) {
			$legacyTriggers = array(
				'TIMESHEETWEEK_SUBMITTED',
				'TIMESHEETWEEK_APPROVED',
				'TIMESHEETWEEK_REFUSED',
				'TSWK_CREATE',
				'TSWK_SUBMIT',
				'TSWK_REOPEN',
				'TSWK_APPROVE',
				'TSWK_SEAL',
				'TSWK_UNSEAL',
				'TSWK_REFUSE',
				'TSWK_DELETE',
			);
			if (in_array($action, $legacyTriggers, true)) {
				dol_syslog(__METHOD__.': deprecated TimesheetWeek trigger ignored: '.$action, LOG_WARNING);
			}
			return 0;
		}

		if (!is_array($object->context)) {
			$object->context = array();
		}

		$object->module = 'timesheetweek';
		$object->element = 'timesheetweek';
		$object->context['elementtype'] = 'timesheetweek@timesheetweek';

		if (empty($object->actiontypecode)) {
			$object->actiontypecode = 'AC_OTH_AUTO';
		}
		if (empty($object->actionmsg2) && !empty($object->context['actionmsg2'])) {
			$object->actionmsg2 = $object->context['actionmsg2'];
		}
		if (empty($object->actionmsg) && !empty($object->context['actionmsg'])) {
			$object->actionmsg = $object->context['actionmsg'];
		}

		// Agenda auto-creation is handled by Dolibarr from c_action_trigger and
		// MAIN_AGENDA_ACTIONAUTO_<TRIGGER_CODE>. Creating ActionComm here would
		// duplicate the native event.
		return 0;
	}
}
