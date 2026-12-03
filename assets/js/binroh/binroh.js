(function ($) {
    'use strict';

    $(function () {
        var $dashboard = $('#dashboardBinroh');
        if (!$dashboard.length) return;

        var endpoint = $dashboard.data('endpoint');
        var exportEndpoint = $dashboard.data('export-endpoint');
        var rows = [];
        var religionData = [];
        var trendData = [];
        var summaryData = [];
        var totalRecords = 0;
        var totalPatients = 0;
        var currentPage = 1;
        var pageSize = Number($('#pageSize').val()) || 25;
        var totalPages = 1;
        var request = null;
        var debounceTimer = null;
        var trendChart = null;
        var religionChart = null;
        var palette = ['#187b78', '#3c91a5', '#7197c8', '#e3a443', '#bd6f83', '#7b74b8', '#83a65b'];

        function escapeHtml(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[character];
            });
        }

        function number(value) {
            var parsed = Number(value);
            return Number.isFinite(parsed) ? parsed : 0;
        }

        function renderTable() {
            var startRecord = totalRecords ? ((currentPage - 1) * pageSize) + 1 : 0;
            var endRecord = Math.min((currentPage - 1) * pageSize + rows.length, totalRecords);
            $('#binrohTotal').text(totalPatients.toLocaleString('id-ID'));
            $('#totalNote').text($.trim($('#filterSearch').val()) ? 'Hasil pencarian pada filter aktif' : 'Sesuai filter tanggal dan agama');
            $('#tableSummary').text('Menampilkan baris layanan ' + startRecord.toLocaleString('id-ID') + '–' + endRecord.toLocaleString('id-ID') + ' dari ' + totalRecords.toLocaleString('id-ID') + ' baris');
            $('#pageStatus').text('Halaman ' + currentPage + ' dari ' + totalPages);
            $('#previousPage').prop('disabled', currentPage <= 1 || totalRecords === 0);
            $('#nextPage').prop('disabled', currentPage >= totalPages || totalRecords === 0);

            var html = rows.map(function (row, index) {
                return '<tr>' +
                    '<td class="text-muted">' + (startRecord + index) + '</td>' +
                    '<td class="fw-bold text-gray-800">' + escapeHtml(row.NO_RM || '—') + '</td>' +
                    '<td>' + escapeHtml(row.NAMA_PASIEN || '—') + '</td>' +
                    '<td><span class="badge badge-light-primary">' + escapeHtml(row.AGAMA || '—') + '</span></td>' +
                    '<td><span class="badge badge-light-info">' + escapeHtml(row.JENIS_LAYANAN || '—') + '</span></td>' +
                    '<td>' + escapeHtml(row.TANGGAL_MASUK_TERAKHIR || '—') + '</td>' +
                    '<td>' + escapeHtml(row.TANGGAL_KELUAR_TERAKHIR || '—') + '</td>' +
                    '</tr>';
            }).join('');

            $('#patientRows').html(html);
            $('#emptyState').toggleClass('d-none', totalRecords > 0);
            $('#exportExcel').prop('disabled', totalRecords === 0);
        }

        function renderSummaryTable() {
            var selectedReligion = $('#filterAgama').val() || '';
            var religions = selectedReligion ? [selectedReligion] : $('#filterAgama option').map(function () {
                return $(this).val();
            }).get().filter(function (value) { return value !== ''; });
            var services = ['IGD', 'Rawat Jalan', 'Rawat Inap'];
            var header = '<tr><th scope="col" rowspan="2">MM-YYYY</th>' + religions.map(function (religion) {
                return '<th scope="colgroup" colspan="3">' + escapeHtml(religion) + '</th>';
            }).join('') + '</tr><tr>' + religions.map(function () {
                return services.map(function (service) { return '<th scope="col">' + service + '</th>'; }).join('');
            }).join('') + '</tr>';
            $('#summaryHeaders').html(header);

            var index = {};
            var periodKeys = {};
            summaryData.forEach(function (item) {
                var period = String(item.PERIODE || '');
                var religion = String(item.AGAMA || '');
                var service = String(item.JENIS_LAYANAN || '');
                periodKeys[period] = true;
                if (!index[period]) index[period] = {};
                if (!index[period][religion]) index[period][religion] = {};
                index[period][religion][service] = number(item.JUMLAH);
            });

            var periods = getSummaryPeriods(Object.keys(periodKeys));
            var body = periods.map(function (period) {
                var cells = religions.map(function (religion) {
                    return services.map(function (service) {
                        var count = index[period] && index[period][religion] && index[period][religion][service] != null
                            ? index[period][religion][service] : 0;
                        return '<td class="' + (count === 0 ? 'binroh-zero' : 'binroh-nonzero') + '">' + count.toLocaleString('id-ID') + '</td>';
                    }).join('');
                }).join('');
                return '<tr><td>' + escapeHtml(period) + '</td>' + cells + '</tr>';
            }).join('');

            $('#summaryRows').html(body);
            $('#summaryEmpty').toggleClass('d-none', summaryData.length > 0);
            $('#summaryEmpty').text($('#loadError').hasClass('d-none')
                ? 'Belum ada ringkasan untuk filter ini.'
                : 'Ringkasan belum dapat dimuat. Periksa pesan error di atas lalu coba kembali.');
            $('#summaryTable').toggleClass('d-none', summaryData.length === 0);
            $('#summaryTable').attr('aria-busy', 'false');
            $('#summaryTableNote').text(summaryData.length
                ? periods.length.toLocaleString('id-ID') + ' periode · jumlah pasien unik per layanan'
                : 'Jumlah pasien per bulan, agama, dan jenis layanan');
            $('#exportSummaryExcel').prop('disabled', summaryData.length === 0);
        }

        function getSummaryPeriods(existingPeriods) {
            var parsePeriod = function (label) {
                var parts = String(label).split('-');
                return parts.length === 2 ? Number(parts[1]) * 100 + Number(parts[0]) : 0;
            };
            existingPeriods.sort(function (a, b) { return parsePeriod(a) - parsePeriod(b); });

            var start = $('#filterTanggalMulai').val();
            var end = $('#filterTanggalSampai').val();
            var minDate = start || (existingPeriods.length ? periodToDate(existingPeriods[0]) : '');
            var maxDate = end || (existingPeriods.length ? periodToDate(existingPeriods[existingPeriods.length - 1]) : '');
            if (!minDate || !maxDate) return existingPeriods;

            var fromParts = minDate.split('-').map(Number);
            var toParts = maxDate.split('-').map(Number);
            var year = fromParts[0];
            var month = fromParts[1];
            var periods = [];
            while (year < toParts[0] || (year === toParts[0] && month <= toParts[1])) {
                periods.push(String(month).padStart(2, '0') + '-' + year);
                month++;
                if (month > 12) { month = 1; year++; }
                if (periods.length > 600) break;
            }
            return periods;
        }

        function periodToDate(value) {
            var parts = value.split('-');
            return parts.length === 2 ? parts[1] + '-' + parts[0] + '-01' : '';
        }

        function renderSummary() {
            var totalByReligion = religionData.reduce(function (sum, item) {
                return sum + number(item.JUMLAH);
            }, 0);
            var top = religionData.length ? religionData[0] : null;
            var topCount = top ? number(top.JUMLAH) : 0;
            var share = totalByReligion ? Math.round((topCount / totalByReligion) * 100) : 0;

            $('#binrohReligionCount').text(religionData.length.toLocaleString('id-ID'));
            $('#binrohTopReligion').text(top ? (top.AGAMA || 'Tidak diketahui') : '—');
            $('#binrohTopReligionNote').text(top ? topCount.toLocaleString('id-ID') + ' pasien · ' + share + '% dari hasil filter' : 'Belum ada data untuk filter ini');
        }

        function renderCharts() {
            var hasChart = typeof window.Chart === 'function';
            var trendValues = trendData.map(function (item) { return number(item.JUMLAH); });
            var trendLabels = trendData.map(function (item) { return item.PERIODE; });
            var religionLabels = religionData.map(function (item) { return item.AGAMA || 'Tidak diketahui'; });
            var religionValues = religionData.map(function (item) { return number(item.JUMLAH); });

            $('#trendEmpty').toggleClass('d-none', trendValues.length > 0 && hasChart);
            $('#trendChart').toggleClass('d-none', !trendValues.length || !hasChart);
            $('#religionEmpty').toggleClass('d-none', religionValues.length > 0 && hasChart);
            $('#religionChart').toggleClass('d-none', !religionValues.length || !hasChart);

            if (!hasChart) {
                $('#trendEmpty').text('Visualisasi tidak tersedia saat ini.');
                $('#religionEmpty').text('Visualisasi tidak tersedia saat ini.');
                return;
            }
            $('#trendEmpty').text('Belum ada tren untuk filter ini.');
            $('#religionEmpty').text('Belum ada data komposisi.');

            if (trendValues.length) {
                if (trendChart) {
                    trendChart.data.labels = trendLabels;
                    trendChart.data.datasets[0].data = trendValues;
                    trendChart.update();
                } else {
                    trendChart = new Chart(document.getElementById('trendChart').getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: trendLabels,
                            datasets: [{
                                label: 'Pasien unik',
                                data: trendValues,
                                borderColor: '#187b78',
                                backgroundColor: 'rgba(24,123,120,.12)',
                                borderWidth: 3,
                                pointRadius: 3,
                                pointHoverRadius: 5,
                                pointBackgroundColor: '#187b78',
                                fill: true,
                                tension: .32
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {intersect: false, mode: 'index'},
                            plugins: {legend: {display: false}},
                            scales: {
                                y: {beginAtZero: true, ticks: {precision: 0}, grid: {color: '#edf1f5'}},
                                x: {grid: {display: false}}
                            }
                        }
                    });
                }
            } else if (trendChart) {
                trendChart.destroy();
                trendChart = null;
            }

            if (religionValues.length) {
                if (religionChart) {
                    religionChart.data.labels = religionLabels;
                    religionChart.data.datasets[0].data = religionValues;
                    religionChart.data.datasets[0].backgroundColor = religionLabels.map(function (_, index) { return palette[index % palette.length]; });
                    religionChart.update();
                } else {
                    religionChart = new Chart(document.getElementById('religionChart').getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: religionLabels,
                            datasets: [{
                                data: religionValues,
                                backgroundColor: religionLabels.map(function (_, index) { return palette[index % palette.length]; }),
                                borderColor: '#fff',
                                borderWidth: 3,
                                hoverOffset: 5
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '64%',
                            plugins: {
                                legend: {position: 'bottom', labels: {usePointStyle: true, boxWidth: 8, padding: 16}},
                                tooltip: {callbacks: {label: function (context) {
                                    return context.label + ': ' + number(context.raw).toLocaleString('id-ID') + ' pasien';
                                }}}
                            }
                        }
                    });
                }
            } else if (religionChart) {
                religionChart.destroy();
                religionChart = null;
            }
        }

        function dateLabel(value) {
            if (!value) return '';
            var parts = value.split('-');
            return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : value;
        }

        function updateDateRangeLabel() {
            var start = $('#filterTanggalMulai').val();
            var end = $('#filterTanggalSampai').val();
            var label = !start && !end ? 'Semua tanggal' : (start ? dateLabel(start) : 'Tanpa batas awal') + ' s.d. ' + (end ? dateLabel(end) : 'Tanpa batas akhir');
            $('#activeDateRange').text(label);
            $('#trendSubtitle').text('Pasien unik berdasarkan tanggal masuk · ' + label);
        }

        function validDate(value) {
            if (!value) return true;
            if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
            var parts = value.split('-').map(Number);
            var date = new Date(0);
            date.setUTCFullYear(parts[0], parts[1] - 1, parts[2]);
            return date.getUTCFullYear() === parts[0] && date.getUTCMonth() === parts[1] - 1 && date.getUTCDate() === parts[2];
        }

        function clearForInvalidRange(message) {
            rows = [];
            religionData = [];
            trendData = [];
            totalRecords = 0;
            totalPatients = 0;
            summaryData = [];
            totalPages = 1;
            $('#loadError').addClass('d-none').text('');
            $('#dateRangeError').text(message).removeClass('d-none');
            $('#patientRows').empty();
            $('#binrohTotal').text('0');
            $('#tableSummary').text('Rentang tanggal tidak valid');
            $('#emptyState').addClass('d-none');
            $('#pageStatus').text('Halaman 1 dari 1');
            $('#previousPage, #nextPage').prop('disabled', true);
            $('#exportExcel').prop('disabled', true);
            renderSummaryTable();
            renderSummary();
            renderCharts();
        }

        function loadDashboard() {
            var start = $('#filterTanggalMulai').val();
            var end = $('#filterTanggalSampai').val();
            updateDateRangeLabel();
            if (request && request.readyState !== 4) request.abort();

            if (!validDate(start) || !validDate(end)) {
                clearForInvalidRange('Format tanggal tidak valid.');
                return;
            }
            if (start && end && start > end) {
                clearForInvalidRange('Tanggal Dari tidak boleh melewati tanggal S.d.');
                return;
            }

            $('#dateRangeError').addClass('d-none').text('');
            $('#loadError').addClass('d-none').text('');
            $('#tableSummary').text('Memuat data pasien…');
            $('#summaryTableNote').text('Memuat ringkasan sesuai filter…');
            $('#summaryTable').attr('aria-busy', 'true');
            $('#exportExcel').prop('disabled', true);
            $('#exportSummaryExcel').prop('disabled', true);

            request = $.ajax({
                url: endpoint,
                method: 'POST',
                dataType: 'json',
                data: {
                    tanggal_mulai: start || '',
                    tanggal_sampai: end || '',
                    agama: $('#filterAgama').val() || '',
                    search: $.trim($('#filterSearch').val() || ''),
                    page: currentPage,
                    page_size: pageSize
                }
            }).done(function (response) {
                if (!response || response.responCode !== '00' || !Array.isArray(response.responResult)) {
                    showError((response && response.responDesc) || 'Respons server tidak dapat dibaca.');
                    return;
                }
                rows = response.responResult;
                totalRecords = number(response.total);
                totalPatients = number(response.totalPasien != null ? response.totalPasien : response.total);
                currentPage = number(response.page) || 1;
                pageSize = number(response.pageSize) || pageSize;
                totalPages = number(response.totalPages) || 1;
                if (totalRecords > 0 && currentPage > totalPages) {
                    currentPage = totalPages;
                    loadDashboard();
                    return;
                }
                religionData = Array.isArray(response.komposisiAgama) ? response.komposisiAgama : [];
                trendData = Array.isArray(response.trenBulanan) ? response.trenBulanan : [];
                renderTable();
                renderSummary();
                renderCharts();
                summaryData = Array.isArray(response.ringkasanBulanan) ? response.ringkasanBulanan : [];
                renderSummaryTable();
            }).fail(function (xhr, status) {
                if (status === 'abort') return;
                var message = xhr.responseJSON && xhr.responseJSON.responDesc;
                if (!message && status === 'parsererror') {
                    message = 'Server mengirim respons yang tidak terbaca. Muat ulang halaman lalu coba kembali.';
                } else if (!message && xhr.status === 0) {
                    message = 'Koneksi ke server terputus. Periksa jaringan lalu coba kembali.';
                } else if (!message && xhr.status >= 500) {
                    message = 'Server mengalami kendala saat mengambil data. Silakan coba kembali beberapa saat lagi.';
                } else if (!message && xhr.status >= 400) {
                    message = 'Permintaan data ditolak oleh server (HTTP ' + xhr.status + '). Periksa filter lalu coba kembali.';
                } else if (!message) {
                    message = 'Data gagal dimuat. Silakan coba kembali.';
                }
                showError(message);
            });
        }

        function showError(message) {
            rows = [];
            religionData = [];
            trendData = [];
            totalRecords = 0;
            totalPatients = 0;
            summaryData = [];
            totalPages = 1;
            $('#patientRows').empty();
            $('#binrohTotal').text('0');
            $('#tableSummary').text('Data pasien gagal dimuat');
            $('#emptyState').addClass('d-none');
            $('#pageStatus').text('Halaman 1 dari 1');
            $('#previousPage, #nextPage').prop('disabled', true);
            $('#loadError').text(message).removeClass('d-none');
            $('#exportExcel').prop('disabled', true);
            renderSummaryTable();
            renderSummary();
            renderCharts();
        }

        function exportExcel() {
            if (totalRecords === 0) return;
            var params = {
                tanggal_mulai: $('#filterTanggalMulai').val() || '',
                tanggal_sampai: $('#filterTanggalSampai').val() || '',
                agama: $('#filterAgama').val() || '',
                search: $.trim($('#filterSearch').val() || '')
            };
            window.location.href = exportEndpoint + '?' + $.param(params);
        }

        function exportSummaryExcel() {
            if (summaryData.length === 0) return;
            var params = {
                tanggal_mulai: $('#filterTanggalMulai').val() || '',
                tanggal_sampai: $('#filterTanggalSampai').val() || '',
                agama: $('#filterAgama').val() || '',
                search: $.trim($('#filterSearch').val() || ''),
                jenis: 'ringkasan'
            };
            window.location.href = exportEndpoint + '?' + $.param(params);
        }

        $('#filterTanggalMulai, #filterTanggalSampai, #filterAgama').on('change', function () {
            currentPage = 1;
            loadDashboard();
        });
        $('#filterSearch').on('input', function () {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(function () {
                currentPage = 1;
                loadDashboard();
            }, 350);
        });
        $('#pageSize').on('change', function () {
            pageSize = Number($(this).val()) || 25;
            currentPage = 1;
            loadDashboard();
        });
        $('#previousPage').on('click', function () {
            if (currentPage > 1) {
                currentPage--;
                loadDashboard();
            }
        });
        $('#nextPage').on('click', function () {
            if (currentPage < totalPages) {
                currentPage++;
                loadDashboard();
            }
        });
        $('#resetFilters').on('click', function () {
            var today = new Date();
            var year = today.getFullYear();
            var month = String(today.getMonth() + 1).padStart(2, '0');
            var day = String(today.getDate()).padStart(2, '0');
            $('#filterTanggalMulai').val(year + '-' + month + '-01');
            $('#filterTanggalSampai').val(year + '-' + month + '-' + day);
            $('#filterAgama, #filterSearch').val('');
            currentPage = 1;
            loadDashboard();
        });
        $('#exportExcel').on('click', exportExcel);
        $('#exportSummaryExcel').on('click', exportSummaryExcel);

        var today = new Date();
        var year = today.getFullYear();
        var month = String(today.getMonth() + 1).padStart(2, '0');
        var day = String(today.getDate()).padStart(2, '0');
        $('#filterTanggalMulai').val(year + '-' + month + '-01');
        $('#filterTanggalSampai').val(year + '-' + month + '-' + day);
        loadDashboard();
    });
})(jQuery);
