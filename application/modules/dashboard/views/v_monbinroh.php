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
    .binroh-card{height:100%;border:1px solid #edf1f5;border-radius:16px;box-shadow:0 5px 20px rgba(35,55,80,.045)}
    .binroh-kpi-icon{display:grid;place-items:center;width:46px;height:46px;border-radius:14px;font-size:18px}
    .binroh-filter{border:1px solid #e9eef4;border-radius:16px;background:#fff;box-shadow:0 5px 20px rgba(35,55,80,.035)}
    .binroh-chart-wrap{position:relative;height:290px}
    .binroh-table thead th{white-space:nowrap;color:#718096;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.065em}
    .binroh-table tbody td{vertical-align:middle}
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

    <section class="card binroh-card">
        <div class="card-header border-0 pt-6 flex-wrap gap-3">
            <div><h3 class="fw-bolder mb-1">Daftar pasien</h3><div class="text-muted fs-7" id="tableSummary" aria-live="polite">Memuat data pasien…</div></div>
            <button type="button" id="exportExcel" class="btn btn-light-success"><i class="fas fa-file-excel me-2"></i>Generate Excel (.xls)</button>
        </div>
        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table table-row-dashed table-hover align-middle binroh-table" id="patientTable">
                    <thead><tr><th>No.</th><th>No. RM</th><th>Nama pasien</th><th>Agama</th><th>Tanggal masuk terakhir</th><th>Tanggal keluar terakhir</th></tr></thead>
                    <tbody id="patientRows"></tbody>
                </table>
            </div>
            <div class="text-center text-muted py-8 d-none" id="emptyState" role="status">Tidak ada pasien yang sesuai dengan filter.</div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3" id="paginationControls">
                <div class="d-flex align-items-center gap-2 text-muted fs-8">
                    <label for="pageSize">Baris per halaman</label>
                    <select id="pageSize" class="form-select form-select-sm form-select-solid w-75px" aria-label="Jumlah baris per halaman">
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="text-muted fs-8" id="pageStatus">Halaman 1 dari 1</span>
                    <button type="button" class="btn btn-sm btn-light" id="previousPage" aria-label="Halaman sebelumnya"><i class="fas fa-chevron-left"></i></button>
                    <button type="button" class="btn btn-sm btn-light" id="nextPage" aria-label="Halaman berikutnya"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </section>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script defer src="<?= base_url('assets/js/binroh/binroh.js?v=' . (file_exists(FCPATH . 'assets/js/binroh/binroh.js') ? filemtime(FCPATH . 'assets/js/binroh/binroh.js') : time())) ?>"></script>
