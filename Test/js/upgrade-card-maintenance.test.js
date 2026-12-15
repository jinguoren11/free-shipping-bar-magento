/* Run: node Test/js/upgrade-card-maintenance.test.js  (web/872). A 503 answer is shown as "shop in maintenance", never as "download failed". */
'use strict';
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const src = fs.readFileSync(path.join(__dirname, '../../view/adminhtml/web/js/upgrade-card-v120.js'), 'utf8');
assert(/xhr && xhr\.status === 503/.test(src), 'a 503 is recognised');
assert(/error: 'SHOP_IN_MAINTENANCE'/.test(src));
assert(/error: 'UNEXPECTED_RESPONSE'/.test(src));
assert(!/else \{\s*render\(\$\.extend\(\{\}, state, \{error: 'DOWNLOAD_FAILED'\}\)\)/.test(src), 'no 503 or unexpected answer is called a failed download');
console.log('ok');
