import {test} from 'node:test';
import assert from 'node:assert/strict';
import {makeCsv, compareReportValues} from '../../resources/js/report-data.js';

test('CSV neutralizes formulas, quotes fields and retains newlines and Unicode', () => {
    const csv = makeCsv([['Name', 'Note'], ['=HYPERLINK("bad")', 'Kigali, Rwanda\nSecond line'], [' +SUM(1)', 'é']]);
    assert.ok(csv.startsWith('\uFEFF'));
    assert.ok(csv.includes('"\'=HYPERLINK(""bad"")"'));
    assert.ok(csv.includes('"Kigali, Rwanda\nSecond line"'));
    assert.ok(csv.includes('"\' +SUM(1)"'));
    assert.ok(csv.includes('é'));
});

test('report sorting compares grouped RWF amounts and natural identifiers', () => {
    assert.ok(compareReportValues('RWF 1,000', 'RWF 200') > 0);
    assert.ok(compareReportValues('200 RWF', '1,000 RWF') < 0);
    assert.ok(compareReportValues('Order 2', 'Order 10') < 0);
    assert.equal(compareReportValues('Active', 'active'), 0);
});
