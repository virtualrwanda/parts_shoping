export function makeCsv(rows) {
    return '\uFEFF' + rows.map((row) => row.map((raw) => {
        const value = String(raw ?? '');
        const safe = /^[\s]*[=+@\-\t\r]/u.test(value) ? `'${value}` : value;
        return `"${safe.replaceAll('"', '""')}"`;
    }).join(',')).join('\r\n');
}

export function compareReportValues(left, right) {
    const numeric = (value) => {
        const trimmed = value.trim();
        return /^(?:RWF\s*)?-?\d[\d,]*(?:\.\d+)?(?:\s*RWF)?$/i.test(trimmed)
            ? Number(trimmed.replace(/RWF|,|\s/gi, '')) : null;
    };
    const a = numeric(left), b = numeric(right);
    return a !== null && b !== null ? a - b : left.localeCompare(right, undefined, {numeric: true, sensitivity: 'base'});
}
