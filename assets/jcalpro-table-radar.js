/* JCALPRO Table Radar — local filtering of the existing metadata display. */
(() => {
    'use strict';

    const controls = document.getElementById('jcalpro-radar-controls');
    const input = document.getElementById('jcalpro-radar-filter');
    const largeOnly = document.getElementById('jcalpro-radar-large-only');
    const body = document.getElementById('jcalpro-radar-rows');
    const status = document.getElementById('jcalpro-radar-filter-status');

    if (!controls || !input || !largeOnly || !body || !status) return;

    const rows = Array.from(body.querySelectorAll('tr[data-jcalpro-radar-name]'));
    const format = status.getAttribute('data-jcalpro-radar-format') || '%1$d of %2$d tables shown';

    const applyFilter = () => {
        const term = input.value.trim().toLowerCase();
        let visible = 0;
        rows.forEach(row => {
            const name = (row.getAttribute('data-jcalpro-radar-name') || '').toLowerCase();
            const large = row.getAttribute('data-jcalpro-radar-large') === '1';
            const show = name.includes(term) && (!largeOnly.checked || large);
            row.hidden = !show;
            if (show) visible++;
        });
        status.textContent = format.replace(/%1\$d/g, String(visible)).replace(/%2\$d/g, String(rows.length));
    };

    input.addEventListener('input', applyFilter);
    largeOnly.addEventListener('change', applyFilter);
    controls.hidden = false;
    applyFilter();
})();
