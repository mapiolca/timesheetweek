<?php
require_once __DIR__.'/../lib/summaryweeks.lib.php';

class Translate
{
	public function trans(string $key): string
	{
		foreach (file(__DIR__.'/../langs/fr_FR/timesheetweek.lang') as $line) {
			if (str_starts_with($line, $key.' = ')) {
				return trim(explode('=', $line, 2)[1]);
			}
		}
		throw new RuntimeException($key);
	}
}

foreach ([
	[[2026 => [17 => true]], 'Semaine n°17 2026'],
	[[2026 => [53 => true, 17 => true, 19 => true]], 'Semaines 17, 19, 53 (2026)'],
	[[2027 => [1 => true], 2026 => [52 => true, 53 => true]], 'Semaines 52-53 (2026) / Semaine n°01 2027'],
] as [$weeks, $expected]) {
	if (tw_summary_week_caption($weeks, new Translate()) !== $expected) {
		throw new RuntimeException($expected);
	}
}
