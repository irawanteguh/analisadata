<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$agama = isset($agama) && is_array($agama) ? $agama : array();
$endpoint = isset($endpoint) ? $endpoint : site_url('dashboard/monbinroh/datapasien');
$export_endpoint = isset($export_endpoint) ? $export_endpoint : site_url('dashboard/monbinroh/exportexcel');
?>
<style>
    #dashboardBinroh{--binroh-ink:#172b4d;--binroh-muted:#718096;--binroh-teal:#137c78;--binroh-line:#e8edf3;color:var(--binroh-ink)}
    .binroh-hero{position:relative;overflow:hidden;border-radius:20px;background:linear-gradient(116deg,#123b58 0%,#176d70 70%,#318a7c 100%);color:#fff;box-shadow:0 14px 32px rgba(19,61,83,.16)}
    .binroh-hero:after,.binroh-hero:before{content:"";position:absolute;border:1px solid rgba(255,255,255,.13);border-radius:50%;pointer-events:none}
    .binroh-hero:before{width:310px;height:310px;right:-64px;top:-170px;box-shadow:0 0 0 34px rgba(255,255,255,.035),0 0 0 68px rgba(255,255,255,.025)}
    .binroh-hero:after{width:190px;height:190px;right:180px;bottom:-150px}
    .binroh-eyebrow{letter-spacing:.12em;font-size:11px}
    .binroh-card{border:1px solid #edf1f5;border-radius:16px;box-shadow:0 5px 20px rgba(35,55,80,.045)}
    .binroh-kpi-icon{display:grid;place-items:center;width:46px;height:46px;border-radius:14px;font-size:18px}
    .binroh-filter{border:1px solid #e9eef4;border-radius:16px;background:#fff;box-shadow:0 5px 20px rgba(35,55,80,.035)}
    .binroh-chart-wrap{position:relative;height:290px}
    .binroh-table{min-width:1000px}
    .binroh-table thead th{white-space:nowrap;color:#667085;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.065em;background:#f8fafc;border-bottom:1px solid #e4e9f0}
    .binroh-table tbody td{vertical-align:middle}
    .binroh-analysis-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:16px}
    .binroh-analysis-kicker{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#137c78}
    .binroh-card-toolbar{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
    .binroh-card-heading{display:flex;align-items:flex-start;gap:12px;min-width:0}
    .binroh-card-heading-icon{display:grid;place-items:center;flex:0 0 38px;width:38px;height:38px;border-radius:12px;background:#edf7f6;color:#137c78}
    .binroh-result-count{display:inline-flex;align-items:center;min-height:28px;padding:4px 10px;border:1px solid #e5eaf0;border-radius:999px;background:#f8fafc;color:#475467;font-size:11px;font-weight:600}
    .binroh-table-scroll{overflow:auto;border:1px solid #edf1f5;border-radius:10px}
    .binroh-table td,.binroh-table th{padding:12px 14px}
    .binroh-table td:nth-child(2),.binroh-table td:nth-child(6),.binroh-table td:nth-child(7){white-space:nowrap;font-variant-numeric:tabular-nums}
    .binroh-summary-scroll{max-height:430px;overflow:auto;border:1px solid #e5eaf0;border-radius:10px;overscroll-behavior:contain}
    .binroh-summary-table{width:max-content;min-width:100%;border-collapse:separate;border-spacing:0;margin:0}
    .binroh-summary-table thead th{position:sticky;top:0;z-index:3;white-space:nowrap;text-align:center;background:#203c59;color:#fff;font-size:11px;font-weight:700;letter-spacing:.02em;padding:11px 16px;border-color:rgba(255,255,255,.12)}
    .binroh-summary-table thead tr:nth-child(2) th{top:37px;z-index:3;background:#eef4f7;color:#344054;border-color:#e1e8ee}
    .binroh-summary-table thead tr:first-child th:first-child{left:0;z-index:5;min-width:112px}
    .binroh-summary-table tbody td{text-align:center;font-variant-numeric:tabular-nums;min-width:98px;padding:10px 14px;border-color:#edf1f5}
    .binroh-summary-table tbody tr:nth-child(even) td{background:#f8fafc}
    .binroh-summary-table tbody td:first-child{position:sticky;left:0;z-index:2;background:#fff;font-weight:700;color:#344054;min-width:112px}
    .binroh-summary-table tbody tr:nth-child(even) td:first-child{background:#f8fafc}
    .binroh-summary-table .binroh-zero{color:#98a2b3;background-image:linear-gradient(135deg,transparent 48%,rgba(152,162,179,.10) 49%,rgba(152,162,179,.10) 51%,transparent 52%)}
    .binroh-summary-table .binroh-nonzero{color:#175d5a;font-weight:700}
    .binroh-table-status{padding:34px 16px;color:#667085;text-align:center}
    .binroh-pagination{padding-top:16px;border-top:1px solid #edf1f5}
    @media(max-width:767px){.binroh-hero{border-radius:14px}.binroh-chart-wrap{height:250px}.binroh-analysis-heading{align-items:flex-start;flex-direction:column}.binroh-card-toolbar{align-items:flex-start}.binroh-summary-scroll{max-height:360px}.binroh-summary-table thead tr:nth-child(2) th{top:35px}}
    .binroh-period-pill{display:inline-flex;align-items:center;gap:7px;padding:7px 11px;border-radius:999px;background:rgba(255,255,255,.13);font-weight:700;font-size:12px}
    @media(max-width:767px){.binroh-hero{border-radius:14px}.binroh-chart-wrap{height:250px}}
</style>

<div class="container-fluid px-0 pb-8" id="dashboardBinroh"
     data-endpoint="<?= html_escape($endpoint) ?>"
     data-export-endpoint="<?= html_escape($export_endpoint) ?>">
    <section class="binroh-hero p-6 p-lg-9 mb-6">
        <div class="position-relative d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-5" style="z-index:1">
            <div style="max-width:700px">
                <div class="binroh-eyebrow text-white-50 fw-bold text-uppercase mb-3">Dashboard Analitik Pelayanan</div>
                <h1 class="text-white fw-bolder mb-3">Monitoring Bimbingan Rohani</h1>
                <p class="text-white opacity-75 mb-0">Pantau pasien berdasarkan periode dan agama untuk membantu perencanaan pelayanan rohani.</p>
            </div>
            <div class="binroh-period-pill"><i class="fas fa-calendar-alt"></i><span id="activeDateRange">Semua tanggal</span></div>
        </div>
    </section>

    <section class="binroh-filter p-4 p-lg-5 mb-6" aria-label="Filter dashboard">
        <div class="row g-4 align-items-end">
            <div class="col-12 col-md-3 col-xl-2">
                <label class="form-label fw-bold text-gray-700" for="filterTanggalMulai">Dari tanggal</label>
                <input type="date" id="filterTanggalMulai" class="form-control form-control-solid">
            </div>
            <div class="col-12 col-md-3 col-xl-2">
                <label class="form-label fw-bold text-gray-700" for="filterTanggalSampai">S.d. tanggal</label>
                <input type="date" id="filterTanggalSampai" class="form-control form-control-solid">
            </div>
            <div class="col-12 col-md-3 col-xl-3">
                <label class="form-label fw-bold text-gray-700" for="filterAgama">Agama</label>
                <select id="filterAgama" class="form-select form-select-solid">
                    <option value="">Semua Agama</option>
                    <?php foreach ($agama as $row): ?>
                        <option value="<?= html_escape($row['AGAMA']) ?>"><?= html_escape($row['AGAMA']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3 col-xl-3">
                <label class="form-label fw-bold text-gray-700" for="filterSearch">Cari pasien</label>
                <div class="position-relative"><i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-4 text-muted"></i><input type="search" class="form-control form-control-solid ps-10" id="filterSearch" placeholder="Nama pasien atau No. RM" maxlength="100" autocomplete="off"></div>
            </div>
            <div class="col-12 col-xl-2"><button type="button" id="resetFilters" class="btn btn-light-primary w-100"><i class="fas fa-rotate-left me-2"></i>Reset filter</button></div>
        </div>
        <div class="text-muted fs-8 mt-3">Tampilan awal menggunakan data bulan berjalan. Kosongkan kedua tanggal untuk melihat semua data.</div>
        <div id="dateRangeError" class="text-danger fs-8 mt-3 d-none" role="alert"></div>
    </section>

    <div id="loadError" class="alert alert-danger d-none mb-6" role="alert"></div>

    <section class="row g-5 mb-6" aria-label="Ringkasan pasien">
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card binroh-card"><div class="card-body p-5 p-lg-6 d-flex justify-content-between align-items-start">
                <div><div class="text-muted fw-bold fs-7 mb-2">Pasien unik</div><div class="fs-2x fw-bolder text-gray-900" id="binrohTotal" aria-live="polite">—</div><div class="text-muted fs-8 mt-2" id="totalNote">Sesuai filter aktif</div></div>
                <span class="binroh-kpi-icon bg-light-primary text-primary"><i class="fas fa-user-group"></i></span>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card binroh-card"><div class="card-body p-5 p-lg-6 d-flex justify-content-between align-items-start">
                <div><div class="text-muted fw-bold fs-7 mb-2">Agama terwakili</div><div class="fs-2x fw-bolder text-gray-900" id="binrohReligionCount">—</div><div class="text-muted fs-8 mt-2">Pada kelompok pasien terpilih</div></div>
                <span class="binroh-kpi-icon bg-light-success text-success"><i class="fas fa-hands-praying"></i></span>
            </div></div>
        </div>
        <div class="col-12 col-sm-12 col-xl-4">
            <div class="card binroh-card"><div class="card-body p-5 p-lg-6 d-flex justify-content-between align-items-start">
                <div><div class="text-muted fw-bold fs-7 mb-2">Agama dengan pasien terbanyak</div><div class="fs-3 fw-bolder text-gray-900" id="binrohTopReligion">—</div><div class="text-muted fs-8 mt-2" id="binrohTopReligionNote">Berdasarkan pasien unik</div></div>
                <span class="binroh-kpi-icon bg-light-warning text-warning"><i class="fas fa-chart-pie"></i></span>
            </div></div>
        </div>
    </section>

    <section class="row g-5 mb-6">
        <div class="col-12 col-xl-8">
            <div class="card binroh-card"><div class="card-header border-0 pt-6"><div><h3 class="fw-bolder mb-1">Tren pasien per bulan</h3><div class="text-muted fs-7" id="trendSubtitle">Pasien unik berdasarkan bulan tanggal masuk</div></div></div>
                <div class="card-body pt-2"><div class="binroh-chart-wrap"><canvas id="trendChart" aria-label="Grafik tren pasien per bulan"></canvas><div id="trendEmpty" class="text-center text-muted d-none">Belum ada tren untuk filter ini.</div></div></div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card binroh-card"><div class="card-header border-0 pt-6"><div><h3 class="fw-bolder mb-1">Komposisi agama</h3><div class="text-muted fs-7">Proporsi pasien unik sesuai filter</div></div></div>
                <div class="card-body pt-2"><div class="binroh-chart-wrap"><canvas id="religionChart" aria-label="Grafik komposisi agama"></canvas><div id="religionEmpty" class="text-center text-muted d-none">Belum ada data komposisi.</div></div></div>
            </div>
        </div>
    </section>

    <section aria-labelledby="binrohAnalysisTitle">
        <div class="binroh-analysis-heading">
            <div>
                <div class="binroh-analysis-kicker mb-2">Analisis dan rincian</div>
                <h2 class="fw-bolder text-gray-900 mb-1" id="binrohAnalysisTitle">Data pasien bimbingan rohani</h2>
                <div class="text-muted fs-7">Mulai dari ringkasan bulanan, lalu telusuri daftar pasien sesuai filter aktif.</div>
            </div>
        </div>

        <section class="card binroh-card mb-6" aria-labelledby="summaryCardTitle">
            <div class="card-header border-0 pt-6 pb-4">
                <div class="binroh-card-toolbar w-100">
                    <div class="binroh-card-heading">
                        <span class="binroh-card-heading-icon" aria-hidden="true"><i class="fas fa-table-cells-large"></i></span>
                        <div>
                            <h3 class="fw-bolder mb-1" id="summaryCardTitle">Ringkasan jumlah pasien</h3>
                            <div class="text-muted fs-7" id="summaryTableNote" aria-live="polite">Jumlah pasien unik per bulan, agama, dan jenis layanan</div>
                        </div>
                    </div>
                    <button type="button" id="exportSummaryExcel" class="btn btn-light-success" disabled><i class="fas fa-file-excel me-2" aria-hidden="true"></i>Ekspor ringkasan (.xls)</button>
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 text-muted fs-8">
                    <span><i class="fas fa-info-circle me-1" aria-hidden="true"></i>Kolom dikelompokkan berdasarkan agama dan jenis layanan.</span>
                    <span>Geser tabel ke samping untuk melihat kelompok agama lainnya.</span>
                </div>
                <div class="binroh-summary-scroll" role="region" aria-label="Tabel ringkasan bulanan pasien; dapat digulir horizontal" tabindex="0">
                    <table class="table table-bordered table-sm align-middle binroh-summary-table" id="summaryTable">
                        <caption class="visually-hidden">Jumlah pasien unik per bulan, dikelompokkan berdasarkan agama dan jenis layanan.</caption>
                        <thead id="summaryHeaders"></thead>
                        <tbody id="summaryRows"></tbody>
                    </table>
                </div>
                <div class="binroh-table-status d-none" id="summaryEmpty" role="status">Belum ada ringkasan untuk filter ini.</div>
            </div>
        </section>

        <section class="card binroh-card" aria-labelledby="patientCardTitle">
            <div class="card-header border-0 pt-6 pb-4">
                <div class="binroh-card-toolbar w-100">
                    <div class="binroh-card-heading">
                        <span class="binroh-card-heading-icon" aria-hidden="true"><i class="fas fa-users" aria-hidden="true"></i></span>
                        <div>
                            <h3 class="fw-bolder mb-1" id="patientCardTitle">Daftar pasien</h3>
                            <div class="binroh-result-count" id="tableSummary" aria-live="polite">Memuat data pasien…</div>
                        </div>
                    </div>
                    <button type="button" id="exportExcel" class="btn btn-light-success"><i class="fas fa-file-excel me-2" aria-hidden="true"></i>Generate Excel (.xls)</button>
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive binroh-table-scroll" role="region" aria-label="Daftar pasien; dapat digulir horizontal" tabindex="0">
                    <table class="table table-row-dashed table-hover align-middle binroh-table mb-0" id="patientTable">
                        <caption class="visually-hidden">Daftar pasien sesuai filter tanggal, agama, dan pencarian.</caption>
                        <thead><tr><th scope="col">No.</th><th scope="col">No. RM</th><th scope="col">Nama pasien</th><th scope="col">Agama</th><th scope="col">Jenis layanan</th><th scope="col">Tanggal masuk terakhir</th><th scope="col">Tanggal keluar terakhir</th></tr></thead>
                        <tbody id="patientRows"></tbody>
                    </table>
                </div>
                <div class="binroh-table-status d-none" id="emptyState" role="status">Tidak ada pasien yang sesuai dengan filter.</div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 binroh-pagination" id="paginationControls">
                    <div class="d-flex align-items-center gap-2 text-muted fs-8">
                        <label for="pageSize">Baris per halaman</label>
                        <select id="pageSize" class="form-select form-select-sm form-select-solid w-75px" aria-label="Jumlah baris per halaman">
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted fs-8" id="pageStatus" aria-live="polite">Halaman 1 dari 1</span>
                        <button type="button" class="btn btn-sm btn-light" id="previousPage" aria-label="Halaman sebelumnya"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
                        <button type="button" class="btn btn-sm btn-light" id="nextPage" aria-label="Halaman berikutnya"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
                    </div>
                </div>
            </div>
        </section>
    </section>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script defer src="<?= base_url('assets/js/binroh/binroh.js?v=' . (file_exists(FCPATH . 'assets/js/binroh/binroh.js') ? filemtime(FCPATH . 'assets/js/binroh/binroh.js') : time())) ?>"></script>
