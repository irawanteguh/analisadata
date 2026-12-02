<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$pasien_json = isset($pasien_json) ? $pasien_json : '[]';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    window.dataMonitoringStunting = <?= $pasien_json ?>;
</script>
<style>
    .stunting-hero{background:linear-gradient(120deg,#123b59,#197b78);border-radius:18px;color:#fff;overflow:hidden;position:relative}
    .stunting-hero:after{content:"";position:absolute;width:240px;height:240px;border:1px solid rgba(255,255,255,.13);border-radius:50%;right:-55px;top:-110px;box-shadow:0 0 0 28px rgba(255,255,255,.04),0 0 0 58px rgba(255,255,255,.035)}
    .stunting-stat{border:0;border-radius:16px;box-shadow:0 8px 28px rgba(34,55,80,.07);height:100%}
    .stunting-icon{height:44px;width:44px;display:grid;place-items:center;border-radius:13px;font-size:19px}
    .stunting-chart{height:300px;position:relative}
    .stunting-chart-gender{height:230px;position:relative}
    .stunting-table thead th{white-space:nowrap;color:#718096;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
    .stunting-table tbody td{vertical-align:middle}
    @media(max-width:767px){.stunting-chart{height:250px}.stunting-hero{border-radius:12px}}
</style>

<div class="container-fluid px-0 pb-8" id="dashboardStunting">
    <section class="stunting-hero p-7 p-lg-9 mb-7">
        <div class="position-relative" style="z-index:1;max-width:760px">
            <div class="text-white-50 fw-bold text-uppercase fs-8 mb-2">Pemantauan layanan rawat jalan</div>
            <h2 class="text-white fw-bolder mb-3">Monitoring Pasien Stunting</h2>
            <div class="text-white opacity-75">Pantau kunjungan poli, kelompok umur, dan riwayat episode pasien secara ringkas.</div>
        </div>
    </section>

    <!-- <div class="alert alert-warning d-flex align-items-start gap-3 py-4 mb-7" role="note">
        <i class="fas fa-circle-info fs-4 mt-1"></i>
        <div><strong>Catatan interpretasi:</strong> data sumber hanya memuat kunjungan dan umur. Penetapan status stunting memerlukan data antropometri (tinggi/panjang badan menurut umur) dan standar z-score; dashboard ini tidak mengklasifikasikan diagnosis stunting.</div>
    </div> -->

    <div class="row g-5 mb-7">
        <div class="col-6 col-xl-3"><div class="card stunting-stat"><div class="card-body p-5"><div class="d-flex justify-content-between align-items-start"><div><div class="text-muted fw-bold fs-7 mb-2">Total kunjungan</div><div class="fs-2x fw-bolder text-gray-900" id="statTotal">0</div><div class="text-muted fs-8">Sesuai filter aktif</div></div><span class="stunting-icon bg-light-primary text-primary"><i class="fas fa-hospital-user"></i></span></div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card stunting-stat"><div class="card-body p-5"><div class="d-flex justify-content-between align-items-start"><div><div class="text-muted fw-bold fs-7 mb-2">Pasien unik</div><div class="fs-2x fw-bolder text-gray-900" id="statUnique">0</div><div class="text-muted fs-8">Berdasarkan nomor RM</div></div><span class="stunting-icon bg-light-success text-success"><i class="fas fa-users"></i></span></div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card stunting-stat"><div class="card-body p-5"><div class="d-flex justify-content-between align-items-start"><div><div class="text-muted fw-bold fs-7 mb-2">Usia 0–5 tahun</div><div class="fs-2x fw-bolder text-gray-900" id="statBalita">0</div><div class="text-muted fs-8">Kunjungan kelompok umur</div></div><span class="stunting-icon bg-light-warning text-warning"><i class="fas fa-child"></i></span></div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card stunting-stat"><div class="card-body p-5"><div class="d-flex justify-content-between align-items-start"><div><div class="text-muted fw-bold fs-7 mb-2">Rata-rata umur</div><div class="fs-2x fw-bolder text-gray-900"><span id="statAvgAge">0</span><small class="fs-6 text-muted ms-1">tahun</small></div><div class="text-muted fs-8">Saat tanggal masuk</div></div><span class="stunting-icon bg-light-info text-info"><i class="fas fa-chart-line"></i></span></div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-7" style="border-radius:16px">
        <div class="card-body p-4 p-lg-5">
            <div class="row g-4 align-items-end">
                <div class="col-md-4"><label class="form-label fw-bold text-gray-700">Cari nama / nomor RM</label><div class="position-relative"><i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-4 text-muted"></i><input type="search" class="form-control form-control-solid ps-10" id="filterSearch" placeholder="Ketik nama atau nomor RM"></div></div>
                <div class="col-6 col-md-2"><label class="form-label fw-bold text-gray-700">Umur</label><select id="filterAge" class="form-select form-select-solid"><option value="all">Semua umur</option><option value="0-5">0–5 tahun</option><option value="6-12">6–12 tahun</option><option value="13-17">13–17 tahun</option><option value="18+">18 tahun ke atas</option><option value="unknown">Tidak diketahui</option></select></div>
                <div class="col-6 col-md-2"><label class="form-label fw-bold text-gray-700" for="filterStart">Tanggal mulai</label><select id="filterStart" class="form-select form-select-solid" aria-describedby="periodHint"><option value="">Semua bulan</option></select></div>
                <div class="col-6 col-md-2"><label class="form-label fw-bold text-gray-700" for="filterEnd">Tanggal akhir</label><select id="filterEnd" class="form-select form-select-solid" aria-describedby="periodHint"><option value="">Semua bulan</option></select></div>
                <div class="col-6 col-md-2"><button type="button" id="resetFilters" class="btn btn-light-primary w-100"><i class="fas fa-rotate-left me-2"></i>Reset filter</button></div>
                <div class="col-12"><div id="periodHint" class="text-muted fs-8">Pilih bulan dengan format MM-YYYY. Bulan mulai dan akhir ikut dihitung.</div><div id="periodError" class="text-danger fs-8 mt-1 d-none" role="alert"></div></div>
            </div>
        </div>
    </div>

    <div class="row g-5 mb-7">
        <div class="col-xl-8"><div class="card border-0 shadow-sm h-100" style="border-radius:16px"><div class="card-header border-0 pt-6"><div><h3 class="fw-bolder mb-1">Tren kunjungan</h3><div class="text-muted fs-7">Jumlah episode berdasarkan bulan tanggal masuk</div></div></div><div class="card-body pt-2"><div class="stunting-chart"><canvas id="chartTrend"></canvas></div></div></div></div>
        <div class="col-xl-4"><div class="card border-0 shadow-sm h-100" style="border-radius:16px"><div class="card-header border-0 pt-6"><div><h3 class="fw-bolder mb-1">Komposisi umur</h3><div class="text-muted fs-7">Distribusi umur saat kunjungan</div></div></div><div class="card-body pt-2"><div class="stunting-chart"><canvas id="chartAge"></canvas></div><div id="ageInsight" class="text-center text-muted fs-7 mt-3"></div></div></div></div>
    </div>

    <div class="row g-5 mb-7">
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius:16px">
                <div class="card-header border-0 pt-6"><div><h3 class="fw-bolder mb-1">Komposisi jenis kelamin</h3><div class="text-muted fs-7">Jumlah dan persentase kunjungan sesuai filter aktif</div></div></div>
                <div class="card-body pt-2">
                    <div class="row align-items-center">
                        <div class="col-md-6"><div class="stunting-chart-gender"><canvas id="chartGender"></canvas></div></div>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center border-bottom py-3"><span class="fw-bold text-gray-700"><i class="fas fa-circle text-primary me-2"></i>Laki-Laki</span><span class="fw-bolder"><span id="genderMaleCount">0</span><small class="text-muted ms-1">(<span id="genderMalePercent">0%</span>)</small></span></div>
                            <div class="d-flex justify-content-between align-items-center border-bottom py-3"><span class="fw-bold text-gray-700"><i class="fas fa-circle text-danger me-2"></i>Perempuan</span><span class="fw-bolder"><span id="genderFemaleCount">0</span><small class="text-muted ms-1">(<span id="genderFemalePercent">0%</span>)</small></span></div>
                            <div class="d-flex justify-content-between align-items-center py-3"><span class="fw-bold text-gray-700"><i class="fas fa-circle text-muted me-2"></i>Tidak diketahui</span><span class="fw-bolder"><span id="genderUnknownCount">0</span><small class="text-muted ms-1">(<span id="genderUnknownPercent">0%</span>)</small></span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius:16px">
        <div class="card-header border-0 pt-6 flex-wrap"><div><h3 class="fw-bolder mb-1">Daftar kunjungan pasien</h3><div class="text-muted fs-7" id="tableSummary">Menampilkan 0 data</div></div><button type="button" class="btn btn-light-success" id="exportExcel"><i class="fas fa-file-excel me-2"></i>Generate Excel (.xls)</button></div>
        <div class="card-body pt-0"><div class="table-responsive"><table class="table table-row-dashed table-hover align-middle stunting-table" id="patientTable"><thead><tr><th>No.</th><th>No. RM</th><th>Nama pasien</th><th>Jenis kelamin</th><th>Tanggal masuk</th><th>Tanggal keluar</th><th>Umur</th></tr></thead><tbody id="patientRows"></tbody></table></div><div class="text-center text-muted py-8 d-none" id="emptyState">Tidak ada kunjungan yang sesuai dengan filter.</div></div>
    </div>
</div>
