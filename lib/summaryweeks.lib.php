<?php
/** @param array<int, array<int, bool>> $weeks ISO year => week => true */
function tw_summary_week_caption(array $weeks, Translate $langs): string
{
	ksort($weeks, SORT_NUMERIC);
	$labels = array();
	foreach ($weeks as $year => $selected) {
		$numbers = array_keys($selected);
		sort($numbers, SORT_NUMERIC);
		$ranges = array();
		foreach ($numbers as $week) {
			$last = array_key_last($ranges);
			if ($last !== null && $ranges[$last][1] + 1 === $week) {
				$ranges[$last][1] = $week;
			} else {
				$ranges[] = array($week, $week);
			}
		}
		$parts = array();
		foreach ($ranges as [$start, $end]) {
			$parts[] = $start === $end ? sprintf('%02d', $start) : sprintf('%02d-%02d', $start, $end);
		}
		$key = count($numbers) === 1 ? 'TimesheetWeekSummaryHeaderWeekRange' : 'TimesheetWeekSummarySelectedWeeks';
		$labels[] = sprintf($langs->trans($key), implode(', ', $parts), $year);
	}
	return implode(' / ', $labels);
}
