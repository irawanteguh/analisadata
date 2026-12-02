(function () {
    'use strict';

    const rows = Array.isArray(window.dataMonitoringStunting) ? window.dataMonitoringStunting : [];
    const el = (id) => document.getElementById(id);
    const parseDate = (value) => {
        if (!value) return null;
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? null : date;
    };
    const dateKey = (value) => {
        const date = parseDate(value);
        if (!date) return '';
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    };
    const parseMonth = (value) => {
        const match = String(value || '').trim().match(/^(0[1-9]|1[0-2])-(\d{4})$/);
        return match ? `${match[2]}-${match[1]}` : null;
    };
    const genderCode = (row) => String(row.JENIS_KELAMIN || '').trim().toUpperCase();
    const genderLabel = (row) => {
        const code = genderCode(row);
        if (code === 'L') return 'Laki-Laki';
        if (code === 'P') return 'Perempuan';
        return 'Tidak diketahui';
    };
    const ageOf = (row) => row.UMUR_TAHUN === null || row.UMUR_TAHUN === '' || row.UMUR_TAHUN === undefined ? null : Number(row.UMUR_TAHUN);
    const ageGroup = (age) => age === null || !Number.isFinite(age) ? 'Tidak diketahui' : age <= 5 ? '0–5 tahun' : age <= 12 ? '6–12 tahun' : age <= 17 ? '13–17 tahun' : '18+ tahun';
    const formatDate = (value) => {
        const date = parseDate(value);
        return date ? new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date) : '—';
    };
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
    const ageValue = (row) => ageOf(row) === null ? '—' : `${ageOf(row)} tahun`;
    let trendChart;
    let ageChart;
    let genderChart;
    let filteredRows = rows.slice();

    function populateMonthFilters() {
        const monthValues = Array.from(new Set(rows.map((row) => {
            const key = dateKey(row.TANGGAL_MASUK_PASIEN);
            return key ? `${key.slice(5, 7)}-${key.slice(0, 4)}` : '';
        }).filter(Boolean))).sort((a, b) => {
            const [monthA, yearA] = a.split('-');
            const [monthB, yearB] = b.split('-');
            return `${yearB}-${monthB}`.localeCompare(`${yearA}-${monthA}`);
        });

        ['filterStart', 'filterEnd'].forEach((id) => {
            const select = el(id);
            monthValues.forEach((month) => {
                const option = document.createElement('option');
                option.value = month;
                option.textContent = month;
                select.appendChild(option);
            });
        });
    }

    function currentRows() {
        const query = (el('filterSearch').value || '').trim().toLocaleLowerCase('id-ID');
        const group = el('filterAge').value;
        const startInput = el('filterStart').value.trim();
        const endInput = el('filterEnd').value.trim();
        const start = parseMonth(startInput);
        const end = parseMonth(endInput);
        const periodValid = (!startInput || start) && (!endInput || end) && (!start || !end || start <= end);
        el('filterStart').classList.toggle('is-invalid', Boolean(startInput && !start));
        el('filterEnd').classList.toggle('is-invalid', Boolean(endInput && !end));
        el('periodError').classList.toggle('d-none', periodValid);
        el('periodError').textContent = !periodValid
            ? (startInput && !start) || (endInput && !end)
                ? 'Gunakan format MM-YYYY yang valid, misalnya 01-2026.'
                : 'Periode mulai harus sama dengan atau lebih awal dari periode akhir.'
            : '';
        if (!periodValid) return [];
        return rows.filter((row) => {
            const name = String(row.NAMA_PASIEN || '').toLocaleLowerCase('id-ID');
            const rm = String(row.NO_RM || '').toLocaleLowerCase('id-ID');
            const age = ageOf(row);
            const visitDate = dateKey(row.TANGGAL_MASUK_PASIEN);
            const matchQuery = !query || name.includes(query) || rm.includes(query);
            const matchAge = group === 'all' ||
                (group === 'unknown' && age === null) ||
                (group === '0-5' && age !== null && age >= 0 && age <= 5) ||
                (group === '6-12' && age !== null && age >= 6 && age <= 12) ||
                (group === '13-17' && age !== null && age >= 13 && age <= 17) ||
                (group === '18+' && age !== null && age >= 18);
            const visitMonth = visitDate ? visitDate.slice(0, 7) : '';
            return matchQuery && matchAge && (!start || (visitMonth && visitMonth >= start)) && (!end || (visitMonth && visitMonth <= end));
        });
    }

    function updateCards(data) {
        const unique = new Set(data.map((row) => row.NO_RM).filter(Boolean));
        const young = data.filter((row) => { const age = ageOf(row); return age !== null && age >= 0 && age <= 5; }).length;
        const ages = data.map(ageOf).filter((age) => age !== null && Number.isFinite(age) && age >= 0);
        el('statTotal').textContent = data.length.toLocaleString('id-ID');
        el('statUnique').textContent = unique.size.toLocaleString('id-ID');
        el('statBalita').textContent = young.toLocaleString('id-ID');
        el('statAvgAge').textContent = ages.length ? (ages.reduce((sum, age) => sum + age, 0) / ages.length).toLocaleString('id-ID', { maximumFractionDigits: 1 }) : '0';
    }

    function updateCharts(data) {
        const monthly = new Map();
        const ageLabels = ['0–5 tahun', '6–12 tahun', '13–17 tahun', '18+ tahun', 'Tidak diketahui'];
        const ageCounts = Object.fromEntries(ageLabels.map((label) => [label, 0]));
        const genderLabels = ['Laki-Laki', 'Perempuan', 'Tidak diketahui'];
        const genderCounts = { 'Laki-Laki': 0, 'Perempuan': 0, 'Tidak diketahui': 0 };
        data.forEach((row) => {
            const date = parseDate(row.TANGGAL_MASUK_PASIEN);
            if (date) {
                const key = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
                monthly.set(key, (monthly.get(key) || 0) + 1);
            }
            ageCounts[ageGroup(ageOf(row))] += 1;
            genderCounts[genderLabel(row)] += 1;
        });
        const months = Array.from(monthly.keys()).sort();
        const trendLabels = months.map((key) => {
            const [year, month] = key.split('-');
            return new Intl.DateTimeFormat('id-ID', { month: 'short', year: 'numeric' }).format(new Date(Number(year), Number(month) - 1, 1));
        });
        if (trendChart) trendChart.destroy();
        if (ageChart) ageChart.destroy();
        if (genderChart) genderChart.destroy();
        if (window.Chart) {
            trendChart = new Chart(el('chartTrend'), {
                type: 'line',
                data: { labels: trendLabels, datasets: [{ label: 'Kunjungan', data: months.map((key) => monthly.get(key)), borderColor: '#168b83', backgroundColor: 'rgba(22,139,131,.12)', fill: true, tension: .35, pointRadius: 3, pointBackgroundColor: '#168b83' }] },
                options: { responsive: true, maintainAspectRatio: false, interaction: { intersect: false, mode: 'index' }, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
            });
            ageChart = new Chart(el('chartAge'), {
                type: 'doughnut',
                data: { labels: ageLabels, datasets: [{ data: ageLabels.map((label) => ageCounts[label]), backgroundColor: ['#ef9c48', '#4184c5', '#8168c5', '#168b83', '#cbd5e1'], borderWidth: 0, hoverOffset: 5 }] },
                options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 16 } } } }
            });
            genderChart = new Chart(el('chartGender'), {
                type: 'doughnut',
                data: { labels: genderLabels, datasets: [{ data: genderLabels.map((label) => genderCounts[label]), backgroundColor: ['#4184c5', '#e66b78', '#cbd5e1'], borderWidth: 0, hoverOffset: 5 }] },
                options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: (context) => `${context.label}: ${context.raw.toLocaleString('id-ID')} (${data.length ? (context.raw / data.length * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) : 0}%)` } } } }
            });
        }
        genderLabels.forEach((label) => {
            const key = label === 'Laki-Laki' ? 'Male' : label === 'Perempuan' ? 'Female' : 'Unknown';
            const count = genderCounts[label];
            const percent = data.length ? (count / data.length * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) : '0';
            el(`gender${key}Count`).textContent = count.toLocaleString('id-ID');
            el(`gender${key}Percent`).textContent = `${percent}%`;
        });
        const young = ageCounts['0–5 tahun'];
        el('ageInsight').textContent = data.length ? `${young.toLocaleString('id-ID')} kunjungan (${(young / data.length * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 })}%) berasal dari kelompok umur 0–5 tahun.` : 'Belum ada data untuk periode ini.';
    }

    function updateTable(data) {
        const body = el('patientRows');
        body.innerHTML = data.slice(0, 500).map((row, index) => {
            return `<tr><td class="text-muted">${index + 1}</td><td class="fw-bold">${escapeHtml(row.NO_RM || '—')}</td><td><div class="fw-bold text-gray-800">${escapeHtml(row.NAMA_PASIEN || 'Tanpa nama')}</div><div class="text-muted fs-8">Episode ${escapeHtml(row.NOMOR_TRANSAKSI || '—')}</div></td><td>${escapeHtml(genderLabel(row))}</td><td>${formatDate(row.TANGGAL_MASUK_PASIEN)}</td><td>${formatDate(row.TANGGAL_KELUAR_PASIEN)}</td><td><span class="badge badge-light-info">${ageValue(row)}</span></td></tr>`;
        }).join('');
        el('tableSummary').textContent = `Menampilkan ${Math.min(data.length, 500).toLocaleString('id-ID')} dari ${data.length.toLocaleString('id-ID')} kunjungan${data.length > 500 ? ' (maksimal 500 baris ditampilkan)' : ''}`;
        el('emptyState').classList.toggle('d-none', data.length !== 0);
    }

    function render() {
        filteredRows = currentRows();
        updateCards(filteredRows);
        updateCharts(filteredRows);
        updateTable(filteredRows);
    }

    el('filterSearch').addEventListener('input', render);
    ['filterAge', 'filterStart', 'filterEnd'].forEach((id) => el(id).addEventListener('change', render));
    el('resetFilters').addEventListener('click', () => {
        el('filterSearch').value = '';
        el('filterAge').value = 'all';
        el('filterStart').value = '';
        el('filterEnd').value = '';
        render();
    });
    el('exportExcel').addEventListener('click', () => {
        if (el('periodError').classList.contains('d-none') === false) return;
        const headers = ['Nomor Transaksi', 'Nomor RM', 'Nama Pasien', 'Jenis Kelamin', 'Tanggal Masuk', 'Tanggal Keluar', 'Umur (Tahun)'];
        const cell = (value, text = false) => `<td${text ? ' class="text-cell"' : ''}>${escapeHtml(value ?? '')}</td>`;
        const excelRows = filteredRows.map((row) => `<tr>${[
            cell(row.NOMOR_TRANSAKSI, true),
            cell(row.NO_RM, true),
            cell(row.NAMA_PASIEN, true),
            cell(genderLabel(row), true),
            cell(formatExcelDate(row.TANGGAL_MASUK_PASIEN), true),
            cell(formatExcelDate(row.TANGGAL_KELUAR_PASIEN), true),
            // cell(formatExcelDate(row.TGL_LAHIR), true),
            cell(row.UMUR_TAHUN)
        ].join('')}</tr>`).join('');
        const heading = startEndLabel();
        const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            table{border-collapse:collapse;font-family:Arial,sans-serif}th,td{border:1px solid #9aa8b5;padding:6px 8px}th{background:#dcefeb;font-weight:bold}.title{font-size:16px;font-weight:bold;border:0}.subtitle{border:0;color:#52616b}.text-cell{mso-number-format:"\\@";}
        </style></head><body><table><tr><th class="title" colspan="7">Monitoring Pasien Stunting</th></tr><tr><td class="subtitle" colspan="7">Periode: ${escapeHtml(heading)}</td></tr><tr>${headers.map((header) => `<th>${escapeHtml(header)}</th>`).join('')}</tr>${excelRows}</table></body></html>`;
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' }));
        link.download = `monitoring-pasien-stunting${downloadPeriodSuffix()}.xls`;
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    });

    function formatExcelDate(value) {
        const date = parseDate(value);
        return date ? new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(date) : '';
    }

    function startEndLabel() {
        const start = el('filterStart').value.trim() || 'Semua';
        const end = el('filterEnd').value.trim() || 'Semua';
        return `${start} sampai ${end}`;
    }

    function downloadPeriodSuffix() {
        const start = parseMonth(el('filterStart').value) || 'semua';
        const end = parseMonth(el('filterEnd').value) || 'semua';
        return `-${start}-sd-${end}`;
    }
    populateMonthFilters();
    render();
}());
