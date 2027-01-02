// Mirror TwSchedule::remaining before holiday credits are added to the grid.
window.twUpdateSummary = function (worked, formatHours) {
	var summary = document.getElementById('tw-summary');
	if (!summary) return;
	var days = JSON.parse(summary.dataset.days);
	var absence = 0, remaining = 0;
	Object.keys(days).forEach(function (key, index) {
		var day = days[key];
		var hours = (Array.isArray(worked) ? worked[index] : worked[key]) || 0;
		var minutes = day.holiday && hours > 0 ? 0 : day.minutes;
		if (day.holiday) {
			var label = summary.querySelector('[data-tw-holiday="' + key + '"]');
			if (label) label.hidden = hours > 0;
		}
		absence += minutes;
		remaining += Math.max(0, day.expected - minutes - Math.round(hours * 60));
	});
	document.getElementById('tw-absence').textContent = formatHours(absence / 60);
	document.getElementById('tw-remaining').textContent = formatHours(remaining / 60);
};
