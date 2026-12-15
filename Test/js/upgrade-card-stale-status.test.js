/* Run: node Test/js/upgrade-card-stale-status.test.js  (web/992 N983-4). An old "done" never hides the upgrade button of a newer release. */
'use strict';
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const src = fs.readFileSync(path.join(__dirname, '../../view/adminhtml/web/js/upgrade-card-v120.js'), 'utf8');
assert(/s\.state === 'done' && data\.newer && s\.to && data\.latest && s\.to !== data\.latest/.test(src), 'old done status is ignored for a newer release');
assert(/s\.state !== 'done'/.test(src), 'the button still hides right after a finished upgrade');
console.log('ok');
