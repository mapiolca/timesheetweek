const assert = require('node:assert/strict');
const days = {};
for (const [i, key] of ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'].entries()) {
	days[key] = {expected: [480,480,480,480,420,0,0][i], minutes: i === 4 ? 420 : 0, holiday: i === 4};
}
const label = {}, absence = {}, remaining = {};
const summary = {dataset: {}, querySelector: () => label};
global.document = {getElementById: id => ({'tw-summary': summary, 'tw-absence': absence, 'tw-remaining': remaining})[id]};
global.window = {};
require('../js/schedule_summary.js');
function check(hours, expected) {
	summary.dataset.days = JSON.stringify(days);
	window.twUpdateSummary(hours, value => value);
	assert.deepEqual([absence.textContent, remaining.textContent, label.hidden], expected);
}
check([], [7,32,false]);
check([0,0,0,0,3], [0,36,true]);
check({Friday: 3.5}, [0,35.5,true]);
check({Friday: 0}, [7,32,false]);
days.Monday.minutes = 240;
check({Tuesday: 10}, [11,20,false]);
