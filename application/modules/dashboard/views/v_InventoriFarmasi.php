<div class="row gy-5 g-xl-8 mb-xl-8">
    <div class="col-xl-12">
        <div class="card rounded bgi-no-repeat bgi-position-x-end bgi-size-cover" style="background-color: #ffffff; background-position: calc(100% + 0.5rem) 100%;background-size: 20% auto;background-image: url('<?= base_url('assets/images/svg/misc/taieri.svg') ?>');">
            <div class="card-body pt-9 pb-0">
                <div class="d-flex flex-wrap flex-sm-nowrap mb-5">
                    <div>
                        <h1>Dashboard Inventori Farmasi</h1>
                        <p class="mb-0">Monitoring gabungan stok obat dari seluruh depo secara Real-Time.</p>
                    </div>
                </div>   
                <div class="d-flex overflow-auto min-h-30px">
                    <ul class="nav nav-stretch nav-line-tabs border-transparent fs-6 fw-bold flex-nowrap">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#tab1">Posisi Stok</a>
                        </li>
                        <!-- Tambahkan baris di bawah ini -->
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab2">Detail Per Depo</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab3">Pergerakan Stok</a>
                        </li>
                         <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab4">Mon. Obat Tidak Diambil</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>   



<div class="tab-content mt-5">
    <div class="tab-pane fade show active" id="tab1" role="tabpanel">
        
        <?php $total_data = !empty($stok_farmasi) ? count($stok_farmasi) : 0; ?>
            
        <div class="card border border-primary border-dashed mb-10 shadow-sm hover-elevate-up" style="transition: all 0.3s ease;">
            <div class="card-body p-0">
                <div class="row g-0">
                    <div class="col-md-4 bg-light-info px-6 py-8 rounded-start d-flex flex-column justify-content-center align-items-center text-center border-end border-info border-dashed">
                        <span class="svg-icon svg-icon-4hx svg-icon-info mb-4 fa-fade">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <path opacity="0.3" d="M21 19H3C2.4 19 2 18.6 2 18V6C2 5.4 2.4 5 3 5H21C21.6 5 22 5.4 22 6V18C22 18.6 21.6 19 21 19Z" fill="black"></path>
                                <path d="M21 7H3C2.4 7 2 7.4 2 8V18C2 18.6 2.4 19 3 19H21C21.6 19 22 18.6 22 18V8C22 7.4 21.6 7 21 7ZM12 16C9.8 16 8 14.2 8 12C8 9.8 9.8 8 12 8C14.2 8 16 9.8 16 12C16 14.2 14.2 16 12 16Z" fill="black"></path>
                            </svg>  
                        </span>
                        <h3 class="fs-1 text-info fw-bolder mb-1"><?= number_format($total_data, 0, ',', '.') ?> Item Obat</h3>
                        <span class="fs-6 fw-bold text-gray-600">Total Macam Obat Aktif</span>
                    </div>

                    <div class="col-md-8 bg-light-primary px-6 py-8 rounded-end d-flex align-items-center">
                        <span class="svg-icon svg-icon-3hx svg-icon-primary me-5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <path d="M12 2C6.48 2 2 6.48 2 12C2 17.52 6.48 22 12 22C17.52 22 22 17.52 22 12C22 6.48 17.52 2 12 2ZM11 19.93C7.05 19.43 4 16.05 4 12C4 7.95 7.05 4.57 11 4.07V19.93ZM13 4.07C16.95 4.57 20 7.95 20 12C20 16.05 16.95 19.43 13 19.93V4.07Z" fill="black"/>
                                <circle cx="9" cy="10" r="1.5" fill="black"/>
                                <circle cx="15" cy="10" r="1.5" fill="black"/>
                                <path d="M12 16C13.66 16 15 14.66 15 13H9C9 14.66 10.34 16 12 16Z" fill="black"/>
                            </svg>
                        </span>
                        <div class="d-flex flex-column">
                            <h4 class="text-primary mb-3 d-flex align-items-center">
                                Analitik Inventori Pintar (AI)
                                <span class="badge badge-primary ms-3 fs-9 px-3 py-2 pulse pulse-white">
                                    <span class="pulse-ring"></span>
                                    <i class="ki-duotone ki-abstract-26 fs-7 text-white me-1"></i> Real-time
                                </span>
                            </h4>
                            <span class="text-dark fs-5 lh-lg fw-semibold" style="text-align: justify;">
                                <?= $smart_insight ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-5 mb-xl-8 shadow-sm">
            <div class="card-body py-6">
                <div class="d-flex flex-stack flex-wrap">
                    <div class="d-flex align-items-center w-100 justify-content-between">
                        <div class="d-flex align-items-center">
                            <span class="fs-7 fw-bolder text-gray-700 pe-4 text-nowrap">Status Data :</span>
                            <span class="badge badge-light-success fs-6 fw-bold">Live (Real-Time)</span>
                        </div>
                        <a href="<?= site_url('dashboard/Inventorifarmasi/export_excel') ?>" class="btn btn-sm btn-success text-nowrap">
                            <i class="ki-duotone ki-file-up fs-2"><span class="path1"></span><span class="path2"></span></i> Export Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row gy-5 g-xl-8">
            
            <div class="col-xl-8">
                <div class="card card-flush shadow-sm h-100">
                    <div class="card-header pt-5">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bolder fs-3 mb-1">Daftar Stok Obat</span>
                        </h3>
                    </div>
                    <div class="card-body py-5">
                        <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                            <table class="table table-row-bordered table-row-gray-300 align-middle gs-0 gy-3" id="kt_table_stok">
                                <thead style="position: sticky; top: 0; background: white; z-index: 1;">
                                    <tr class="fw-bold text-muted bg-light text-center">
                                        <th class="ps-4 min-w-100px rounded-start">Kode Obat</th>
                                        <th class="min-w-250px text-start">Nama Obat</th>
                                        <th class="min-w-120px">Satuan</th>
                                        <th class="min-w-150px rounded-end">Total Stok (All Depo)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(!empty($stok_farmasi)): ?>
                                        <?php foreach($stok_farmasi as $row): ?>
                                            <tr class="text-center">
                                                <td class="ps-4 fw-bold text-dark"><?= $row['OBAT_ID'] ?></td>
                                                <td class="text-start">
                                                    <span class="text-gray-800 fw-bold"><?= $row['NAMA_OBAT'] ?></span>
                                                </td>
                                                <td><span class="badge badge-light-info"><?= $row['SATUAN'] ?? '-' ?></span></td>
                                                <td>
                                                    <?php if($row['TOTAL_STOK_KESELURUHAN'] <= 0): ?>
                                                        <span class="badge badge-light-danger fw-bold fs-6"><?= $row['TOTAL_STOK_KESELURUHAN'] ?></span>
                                                    <?php else: ?>
                                                        <span class="text-dark fw-bolder fs-5"><?= $row['TOTAL_STOK_KESELURUHAN'] ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-10 text-gray-500 fw-bold">Data stok tidak ditemukan.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card card-flush shadow-sm h-100">
                    <div class="card-header pt-5">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bolder fs-3 mb-1">Top 10 Volume Stok</span>
                            <span class="text-muted mt-1 fw-bold fs-7">Item dengan Kuantitas Tertinggi</span>
                        </h3>
                    </div>
                    <div class="card-body py-5 d-flex flex-column justify-content-center">
                        
                        <div class="chart-container" style="position: relative; height:350px; width:100%;">
                            <canvas id="stokBarChart"></canvas>
                        </div>
                        
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- KONTEN TAB 2 (DETAIL PER DEPO INTERAKTIF) -->
    <div class="tab-pane fade" id="tab2" role="tabpanel">
        
        <?php 
            // 1. Grouping Data berdasarkan LOKASI_ID menggunakan PHP
            $grouped_depo = [];
            if(!empty($stok_per_depo)){
                foreach($stok_per_depo as $row) {
                    $grouped_depo[$row['LOKASI_ID']][] = $row;
                }
            }
        ?>

        <div class="row gy-5 g-xl-8 mt-2">
            
            <!-- KOLOM KIRI: DAFTAR DEPO (Bentuk Kotak Interaktif) -->
            <div class="col-xl-3">
                <div class="card shadow-sm">
                    <div class="card-header pt-4 pb-2 min-h-50px">
                        <h3 class="card-title fw-bolder fs-4 text-dark">Pilih Lokasi Depo</h3>
                    </div>
                    <div class="card-body p-4" style="max-height: 600px; overflow-y: auto;">
                        <ul class="nav nav-pills flex-column" role="tablist">
                            <?php 
                                // 1. Definisikan array warna tema Metronic (Warna-warna ini akan menjadi pastel jika ditambah prefix bg-light-)
                                $pastel_themes = ['primary', 'success', 'warning', 'info', 'danger'];
                                $theme_index = 0;
                                $is_first = true; 
                                
                                foreach($grouped_depo as $lokasi_id => $items): 
                                    $active_class = $is_first ? 'active' : '';
                                    
                                    // 2. Pilih warna secara bergantian berdasarkan urutan depo
                                    $theme = $pastel_themes[$theme_index % count($pastel_themes)];
                                    $theme_index++;
                            ?>
                                <li class="nav-item mb-4">
                                    <!-- 3. Tambahkan class bg-light-<?= $theme ?> dan border-<?= $theme ?> agar kotak berwarna pastel -->
                                    <a class="nav-link btn btn-outline btn-outline-dashed border-<?= $theme ?> btn-color-dark btn-active-light-<?= $theme ?> bg-light-<?= $theme ?> d-flex flex-stack text-start p-4 <?= $active_class ?> hover-elevate-up" 
                                    data-bs-toggle="pill" 
                                    href="#depo_<?= preg_replace('/[^A-Za-z0-9\-]/', '', $lokasi_id) ?>" 
                                    role="tab" 
                                    style="transition: all 0.3s ease; border-radius: 12px; border-width: 2px;">
                                    
                                        <div class="d-flex align-items-center">
                                            <!-- Ikon dengan warna solid senada agar kontras dengan background pastel -->
                                            <div class="symbol symbol-50px symbol-circle me-4 shadow-sm">
                                                <span class="symbol-label bg-<?= $theme ?>">
                                                    <i class="fas fa-pills fs-2 text-white"></i>
                                                </span>
                                            </div>
                                            
                                            <div class="d-flex flex-column justify-content-center">
                                                <div class="fs-5 fw-bolder text-dark mb-1"><?= $lokasi_id ?></div>
                                                
                                                <!-- Badge jumlah item menggunakan warna pastel juga -->
                                                <div class="fs-7 fw-bold text-gray-600 d-flex align-items-center mt-1">
                                                    <i class="ki-duotone ki-abstract-26 fs-7 me-1 text-<?= $theme ?>"><span class="path1"></span><span class="path2"></span></i>
                                                    <span class="badge badge-light-<?= $theme ?> border border-<?= $theme ?> px-2 py-1 text-dark shadow-sm">
                                                        <?= count($items) ?> Item Obat
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Indikator Panah -->
                                        <div class="d-none d-md-block ms-2">
                                            <div class="btn btn-icon btn-sm btn-active-color-<?= $theme ?>">
                                                <i class="ki-duotone ki-arrow-right fs-1 text-<?= $theme ?>"><span class="path1"></span><span class="path2"></span></i>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            <?php 
                                $is_first = false; 
                                endforeach; 
                            ?>
                            
                            <?php if(empty($grouped_depo)): ?>
                                <div class="text-center text-muted py-5">Belum ada depo.</div>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>

           <!-- KOLOM KANAN: TABEL RINCIAN PER DEPO (Bentuk Card) -->
            <div class="col-xl-9">
                <div class="tab-content" id="depoTabContent">
                    <?php 
                        $is_first_tab = true;
                        foreach($grouped_depo as $lokasi_id => $items): 
                            $active_tab = $is_first_tab ? 'show active' : '';
                            $safe_id = preg_replace('/[^A-Za-z0-9\-]/', '', $lokasi_id);
                    ?>
                        <div class="tab-pane fade <?= $active_tab ?>" id="depo_<?= $safe_id ?>" role="tabpanel">
                            <div class="card shadow-sm h-100">
                                <div class="card-header pt-5">
                                    <h3 class="card-title align-items-start flex-column">
                                        <span class="card-label fw-bolder fs-3 mb-1">Stok Gudang: <span class="text-primary"><?= $lokasi_id ?></span></span>
                                        <span class="text-muted mt-1 fw-bold fs-7">Rincian pergerakan stok aktif saat ini</span>
                                    </h3>
                                </div>
                                
                                <!-- BAGIAN INI YANG DITAMBAHKAN SCROLL -->
                                <div class="card-body py-5" style="max-height: 600px; overflow-y: auto;">
                                    
                                    <div class="table-responsive">
                                        <table class="table table-row-bordered table-row-gray-300 align-middle gs-0 gy-3 table-depo-detail" style="width:100%">
                                            <thead style="position: sticky; top: 0; background: white; z-index: 1;">
                                                <tr class="fw-bold text-muted bg-light text-center">
                                                    <th class="ps-4 min-w-100px rounded-start">Kode Obat</th>
                                                    <th class="min-w-250px text-start">Nama Obat</th>
                                                    <th class="min-w-100px">Satuan</th>
                                                    <th class="min-w-150px rounded-end">Stok Akhir</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($items as $row_depo): ?>
                                                    <tr class="text-center">
                                                        <td class="ps-4 fw-bold text-dark"><?= $row_depo['OBAT_ID'] ?></td>
                                                        <td class="text-start">
                                                            <span class="text-gray-800 fw-bold"><?= $row_depo['NAMA_OBAT'] ?></span>
                                                        </td>
                                                        <td><span class="badge badge-light-info"><?= $row_depo['SATUAN'] ?? '-' ?></span></td>
                                                        <td>
                                                            <?php if($row_depo['STOK_AKHIR'] <= 0): ?>
                                                                <span class="badge badge-light-danger fw-bold fs-6"><?= $row_depo['STOK_AKHIR'] ?></span>
                                                            <?php else: ?>
                                                                <span class="text-dark fw-bolder fs-5"><?= $row_depo['STOK_AKHIR'] ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php 
                        $is_first_tab = false;
                        endforeach; 
                    ?>
                </div>
            </div>

        </div>
    </div>
    <!-- AKHIR KONTEN TAB 2 -->

    <!-- KONTEN TAB 3 (PERGERAKAN STOK GUDANG) -->
    <div class="tab-pane fade" id="tab3" role="tabpanel">
        <div class="card shadow-sm mt-5">
            <div class="card-header pt-5">
                <h3 class="card-title align-items-start flex-column">
                    <span class="card-label fw-bolder fs-3 mb-1">Cek Pergerakan Stok</span>
                    <span class="text-muted mt-1 fw-bold fs-7">Tarik riwayat mutasi dari Database Oracle</span>
                </h3>
            </div>
            <div class="card-body py-5">
                
                <!-- Form Filter Interaktif -->
                <form id="formPergerakanStok" class="row g-3 mb-8 bg-light rounded p-5 border border-dashed border-gray-300">
                    
                    <div class="col-md-2">
                        <label class="form-label fw-bold text-dark">Bulan & Tahun</label>
                        <!-- Biarkan ini tetap input text atau ubah sesuai format plugin kalender Anda -->
                        <input type="month" class="form-control form-control-solid" id="bln_picker" value="<?= date('Y-m') ?>">
                        <input type="hidden" name="blnthn" id="blnthn">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark">Gudang / Depo</label>
                        <!-- data-control="select2" akan otomatis mengaktifkan fitur pencarian smart free-text Metronic -->
                        <select class="form-select form-select-solid" data-control="select2"
                                data-placeholder="Pilih Gudang / Depo" name="gudangid" id="gudangid" required>
                            <option value=""></option>
                            <?php foreach($list_gudang as $g): ?>
                                <option value="<?= html_escape($g['LOKASI_ID']) ?>"><?= html_escape($g['NAMA_GUDANG']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark">Nama Obat</label>
                        <!-- Combobox Obat lengkap dengan fitur pencarian teks cerdas -->
                        <select class="form-select form-select-solid" data-control="select2" data-placeholder="Ketik/Pilih Nama Obat..." data-allow-clear="true" name="obatid" id="obatid">
                            <option value=""></option>
                            <?php foreach($list_obat as $o): ?>
                                <!-- User akan melihat Nama Obat, tapi yang dikirim ke form adalah OBAT_ID -->
                                <option value="<?= $o['OBAT_ID'] ?>">
                                    <?= $o['NAMA_OBAT'] ?> (<?= $o['OBAT_ID'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 d-flex align-items-end gap-3">
                        <button type="button" class="btn btn-primary w-100" id="btnCariPergerakan">
                            <i class="ki-duotone ki-magnifier fs-2"><span class="path1"></span><span class="path2"></span></i> Cari Data
                        </button>
                        <button type="button" class="btn btn-success w-100" id="btnExportPergerakan">
                            <i class="ki-duotone ki-file-up fs-2"><span class="path1"></span><span class="path2"></span></i> Export Excel
                        </button>
                    </div>
                </form>

                <!-- Tempat Tabel Hasil AJAX akan dilukis di sini -->
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                    <div id="resultPergerakanStok">
                        <div class="text-center text-muted py-10 fw-bold">
                            <i class="ki-duotone ki-data fs-5x text-gray-300 d-block mb-3"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                            Silakan isi filter di atas lalu klik "Cari Data"
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <!-- AKHIR KONTEN TAB 3 -->

    <!-- KONTEN TAB 4 (MON. OBAT TIDAK DIAMBIL) -->
<div class="tab-pane fade" id="tab4" role="tabpanel">
    <div class="card shadow-sm mt-5">
        <!-- Toolbar & Filter Header -->
        <div class="card-header pt-4 pb-4 border-0">
            <div class="card-title d-flex flex-column align-items-start my-1">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h3 class="fw-bolder fs-3 text-gray-900 mb-0">Monitoring Obat Tidak Diambil</h3>
                    <span id="badgePeriodeTab4" class="badge badge-light-primary fw-bold fs-7 py-2 px-3">
                        <i class="bi bi-calendar3 me-1 text-primary"></i> Periode: Tahun <span class="lblTahunAktif"><?= date('Y') ?></span>
                    </span>
                </div>
                <span class="text-muted mt-1 fw-semibold fs-7">Analisa persebaran resep dan rincian obat yang tidak ditebus atau tidak diambil oleh pasien</span>
            </div>
            <div class="card-toolbar my-1">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="d-flex align-items-center">
                        <label for="filterTahunTab4" class="fs-7 fw-bold text-gray-700 me-2 text-nowrap">Tahun:</label>
                        <select id="filterTahunTab4" class="form-select form-select-solid form-select-sm w-110px">
                            <?php 
                                $thn_skrg = date('Y');
                                for($y = $thn_skrg; $y >= 2024; $y--) {
                                    echo "<option value='$y'>$y</option>";
                                }
                            ?>
                        </select>
                    </div>
                    <button type="button" id="btnCariTab4" class="btn btn-sm btn-primary">
                        <i class="ki-duotone ki-magnifier fs-2"></i> Tampilkan
                    </button>
                    <button type="button" id="btnExportExcelTab4" class="btn btn-sm btn-success" title="Download Excel (.xls)">
                        <i class="fa-solid fa-file-excel fs-6 me-1"></i> Export Excel
                    </button>
                </div>
            </div>
        </div>

        <div class="card-body pt-0 pb-6">
            
            <!-- KPI Cards Widget (Ringkas 1 Baris pada Desktop) -->
            <div class="row g-3 mb-6">
                <!-- KPI 1: Total Item Obat -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card card-flush bg-light-danger border border-danger border-dashed h-100 p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="fs-7 fw-bolder text-danger text-uppercase tracking-wide d-block mb-1">Item Obat Ditinggalkan</span>
                                <span class="fs-2hx fw-bolder text-gray-900" id="summaryTotalItem">0 Item</span>
                            </div>
                            <div class="symbol symbol-45px symbol-circle bg-white shadow-sm d-flex align-items-center justify-content-center text-danger">
                                <i class="bi bi-capsule-pill fs-2 text-danger"></i>
                            </div>
                        </div>
                        <span class="text-muted fs-8 mt-2 d-block"><i class="bi bi-info-circle me-1"></i>Akumulasi baris item obat</span>
                    </div>
                </div>

                <!-- KPI 2: Estimasi Nilai Obat -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card card-flush bg-light-warning border border-warning border-dashed h-100 p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="fs-7 fw-bolder text-warning text-uppercase tracking-wide d-block mb-1">Estimasi Nilai Obat</span>
                                <span class="fs-2hx fw-bolder text-gray-900" id="summaryTotalKerugian">Rp 0</span>
                            </div>
                            <div class="symbol symbol-45px symbol-circle bg-white shadow-sm d-flex align-items-center justify-content-center text-warning">
                                <i class="bi bi-cash-stack fs-2 text-warning"></i>
                            </div>
                        </div>
                        <span class="text-muted fs-8 mt-2 d-block"><i class="bi bi-info-circle me-1"></i>Estimasi total harga obat tidak diambil</span>
                    </div>
                </div>

                <!-- KPI 3: Total Resep Terkait -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card card-flush bg-light-primary border border-primary border-dashed h-100 p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="fs-7 fw-bolder text-primary text-uppercase tracking-wide d-block mb-1">Resep / Order Terkait</span>
                                <span class="fs-2hx fw-bolder text-gray-900" id="summaryTotalResep">0 Resep</span>
                            </div>
                            <div class="symbol symbol-45px symbol-circle bg-white shadow-sm d-flex align-items-center justify-content-center text-primary">
                                <i class="bi bi-receipt fs-2 text-primary"></i>
                            </div>
                        </div>
                        <span class="text-muted fs-8 mt-2 d-block"><i class="bi bi-info-circle me-1"></i>Nomor order resep unik (TRANS_CO)</span>
                    </div>
                </div>

                <!-- KPI 4: Poliklinik Tersebar -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card card-flush bg-light-info border border-info border-dashed h-100 p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="fs-7 fw-bolder text-info text-uppercase tracking-wide d-block mb-1">Poliklinik Tersebar</span>
                                <span class="fs-2hx fw-bolder text-gray-900" id="summaryTotalPoli">0 Poli</span>
                            </div>
                            <div class="symbol symbol-45px symbol-circle bg-white shadow-sm d-flex align-items-center justify-content-center text-info">
                                <i class="bi bi-hospital fs-2 text-info"></i>
                            </div>
                        </div>
                        <span class="text-muted fs-8 mt-2 d-block"><i class="bi bi-info-circle me-1"></i>Poliklinik dengan catatan obat ditinggalkan</span>
                    </div>
                </div>
            </div>

            <!-- Charting Section (Dua Grafik Berdampingan, Tinggi Proporsional) -->
            <div class="row g-4 mb-6">
                <div class="col-lg-6 col-12">
                    <div class="card card-bordered card-flush shadow-sm h-100">
                        <div class="card-header pt-4 pb-2 border-0">
                            <div class="card-title">
                                <span class="fw-bold fs-6 text-gray-800">
                                    <i class="bi bi-graph-up me-2 text-danger"></i>Tren Bulanan Obat Ditinggalkan
                                </span>
                            </div>
                            <div class="card-toolbar">
                                <span class="badge badge-light-danger fw-bold fs-8">Tahun <span class="lblTahunAktif"><?= date('Y') ?></span></span>
                            </div>
                        </div>
                        <div class="card-body p-4 position-relative" style="min-height: 250px;">
                            <canvas id="chartBulanObat" style="height: 230px; max-height: 230px;"></canvas>
                            <div id="chartBulanEmpty" class="d-none position-absolute top-50 start-50 translate-middle text-center text-muted">
                                <i class="bi bi-inbox fs-2x mb-2 d-block"></i>
                                <span>Tidak ada data tren pada tahun ini</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-12">
                    <div class="card card-bordered card-flush shadow-sm h-100">
                        <div class="card-header pt-4 pb-2 border-0">
                            <div class="card-title">
                                <span class="fw-bold fs-6 text-gray-800">
                                    <i class="bi bi-bar-chart-line me-2 text-warning"></i>Top 10 Poliklinik Terbanyak
                                </span>
                            </div>
                            <div class="card-toolbar">
                                <span class="badge badge-light-warning fw-bold fs-8">Tahun <span class="lblTahunAktif"><?= date('Y') ?></span></span>
                            </div>
                        </div>
                        <div class="card-body p-4 position-relative" style="min-height: 250px;">
                            <canvas id="chartPoliObat" style="height: 230px; max-height: 230px;"></canvas>
                            <div id="chartPoliEmpty" class="d-none position-absolute top-50 start-50 translate-middle text-center text-muted">
                                <i class="bi bi-inbox fs-2x mb-2 d-block"></i>
                                <span>Tidak ada data poliklinik pada tahun ini</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Data Interaktif -->
            <div class="card card-bordered card-flush shadow-sm">
                <div class="card-header pt-4 pb-2 border-0">
                    <div class="card-title">
                        <span class="fw-bold fs-6 text-gray-800">
                            <i class="bi bi-table me-2 text-primary"></i>Rincian Obat Tidak Diambil
                        </span>
                        <span id="badgeTotalTable" class="badge badge-light-primary fw-bold fs-8 ms-2">0 Item</span>
                    </div>
                </div>
                <div class="card-body pt-0 pb-4">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover table-row-bordered table-row-gray-200 align-middle gs-4 gy-2 fs-7" id="kt_table_tab4" style="width:100%;">
                            <thead class="bg-light">
                                <tr class="fw-bold text-gray-700 text-uppercase fs-8 border-bottom border-gray-300">
                                    <th class="text-center" style="width: 100px;">No. RM</th>
                                    <th class="text-start" style="min-width: 150px;">Nama Pasien</th>
                                    <th class="text-center" style="width: 130px;">Waktu Buat</th>
                                    <th class="text-start" style="min-width: 130px;">Poliklinik</th>
                                    <th class="text-center" style="width: 110px;">Kode Obat</th>
                                    <th class="text-start" style="min-width: 220px;">Nama Obat</th>
                                    <th class="text-end" style="width: 130px;">Harga Satuan</th>
                                    <th class="text-center" style="width: 120px;">Status</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-700 fw-semibold">
                                <!-- Diisi via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<!-- AKHIR KONTEN TAB 4 -->

</div>



<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Semua kode ada di dalam satu DOMContentLoaded supaya jQuery ($) dari template
// dijamin sudah termuat (script template biasanya dimuat setelah isi view).
document.addEventListener("DOMContentLoaded", function() {

    // Peringatan: pakai SweetAlert bila ada, kalau tidak pakai alert biasa
    function peringatan(judul, pesan) {
        if (window.Swal) {
            Swal.fire({ icon: 'warning', title: judul, text: pesan });
        } else {
            alert(judul + '\n' + pesan);
        }
    }

    // Popup loading (SweetAlert2) + penghitung detik.
    // Jika Swal tidak ada, spinner di dalam hasil tetap tampil.
    var timerLoading = null;

    function tampilLoading(pesan) {
        if (!window.Swal) { return; }
        var detik = 0;
        Swal.fire({
            title: 'Mohon tunggu',
            html: pesan + '<br><small class="text-muted">Berjalan: <b id="loadingDetik">0</b> detik</small>',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false
        });
        Swal.showLoading();
        timerLoading = setInterval(function () {
            detik++;
            var el = document.getElementById('loadingDetik');
            if (el) { el.textContent = detik; }
        }, 1000);
    }

    function tutupLoading() {
        if (timerLoading) {
            clearInterval(timerLoading);
            timerLoading = null;
        }
        if (window.Swal) { Swal.close(); }
    }

    // 1. DataTable Posisi Stok
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        if (!$.fn.DataTable.isDataTable('#kt_table_stok')) {
            $('#kt_table_stok').DataTable({
                "pageLength": 10,
                "lengthMenu": [10, 20, 50, 100],
                "order": [[3, "desc"]],
                "language": { "emptyTable": "Belum ada data obat" }
            });
        }
    }

    // 2. Chart Top 10 Stok
    const canvas = document.getElementById('stokBarChart');
    if (canvas) {
        const ctx = canvas.getContext('2d');

        // Data dari controller (tanpa JSON.parse, langsung literal JS)
        const labels   = <?= isset($chart_labels) ? $chart_labels : '[]' ?>;
        const stokData = <?= isset($chart_values) ? $chart_values : '[]' ?>;

        const truncatedLabels = labels.map(label => label.length > 15 ? label.substring(0, 15) + '...' : label);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: truncatedLabels,
                datasets: [{
                    label: 'Kuantitas Stok',
                    data: stokData,
                    backgroundColor: '#3699FF',
                    borderRadius: 4,
                    barPercentage: 0.6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#20D489',
                        titleFont: { size: 14, family: 'Poppins' },
                        bodyFont: { size: 13, family: 'Poppins' },
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            title: function(context) {
                                return labels[context[0].dataIndex];
                            }
                        }
                    }
                },
                scales: {
                    x: { beginAtZero: true, grid: { color: '#e4e6ef', borderDash: [5, 5] } },
                    y: { grid: { display: false }, ticks: { font: { family: 'Poppins', size: 11 } } }
                }
            }
        });
    }

    // 3. DataTable Detail Per Depo
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        $('.table-depo-detail').DataTable({
            "pageLength": 10,
            "lengthMenu": [10, 20, 50],
            "order": [[1, "asc"]],
            "language": { "emptyTable": "Data stok kosong untuk depo ini." }
        });

        $('a[data-bs-toggle="pill"]').on('shown.bs.tab', function () {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });

        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            if ($(e.target).attr("href") === '#tab2') {
                $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
            }
        });
    }

    // 4. Select2 (hanya jika belum diinisialisasi otomatis oleh Metronic)
    if (typeof $ !== 'undefined' && $.fn.select2) {
        $('[data-control="select2"]').each(function () {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2();
            }
        });
    }

    // 5. TOMBOL "CARI DATA" (TAB 3 - PERGERAKAN STOK)
    $('#btnCariPergerakan').on('click', function(e) {
        e.preventDefault();

        var $btn = $(this);

        // Ubah 2026-10 menjadi 102026 lalu isi ke input hidden
        var m = $('#bln_picker').val();
        $('#blnthn').val(m ? m.substr(5, 2) + m.substr(0, 4) : '');

        var blnthn   = $('#blnthn').val();
        var gudangid = $('#gudangid').val();
        var obatid   = $('#obatid').val();

        if (!blnthn || !gudangid || !obatid) {
            peringatan('Filter Belum Lengkap', 'Harap isi Bulan & Tahun, Gudang, dan Nama Obat terlebih dahulu.');
            return;
        }

        var formData = $('#formPergerakanStok').serialize();

        $btn.prop('disabled', true);
        tampilLoading('Sedang mengambil data pergerakan stok dari database...');
        $('#resultPergerakanStok').html('<div class="text-center py-10"><span class="spinner-border text-primary align-middle" role="status"></span><span class="ms-2 fw-bold text-gray-600">Menarik riwayat kartu stok dari Oracle...</span></div>');

        $.ajax({
            url: "<?= site_url('dashboard/Inventorifarmasi/stokgudang_post') ?>",
            type: "POST",
            data: formData,
            timeout: 120000, // 120 detik, setelah itu dianggap gagal dan popup ditutup
            success: function(response) {
                $('#resultPergerakanStok').html(response);

                // try/catch: error di DataTables tidak boleh menahan popup
                try {
                    if ($('#kt_table_pergerakan').length > 0) {
                        $('#kt_table_pergerakan').DataTable({
                            "pageLength": 20,
                            "lengthMenu": [20, 50, 100, 500],
                            "order": [],
                            "scrollX": true,
                            "language": { "emptyTable": "Tidak ada riwayat pergerakan stok" }
                        });
                    }
                } catch (err) {
                    console.error('DataTables gagal diinisialisasi:', err);
                }
            },
            error: function(xhr, textStatus) {
                console.error('stokgudang_post gagal:', textStatus, xhr.status, xhr.responseText);
                var pesan = (textStatus === 'timeout')
                    ? 'Waktu tunggu habis (lebih dari 120 detik). Query di database terlalu lama, coba persempit filter.'
                    : 'Gagal menghubungi server (HTTP ' + xhr.status + '). Cek application/logs atau tab Network di F12.';
                $('#resultPergerakanStok').html('<div class="alert alert-danger text-center">' + pesan + '</div>');
            },
            complete: function() {
                tutupLoading();
                $btn.prop('disabled', false);
            }
        });
    });


    // 6. TOMBOL "EXPORT EXCEL" (TAB 3 - PERGERAKAN STOK)
    $('#btnExportPergerakan').on('click', function(e) {
        e.preventDefault();

        var $btn = $(this);

        var m = $('#bln_picker').val();
        $('#blnthn').val(m ? m.substr(5, 2) + m.substr(0, 4) : '');

        var blnthn   = $('#blnthn').val();
        var gudangid = $('#gudangid').val();
        var obatid   = $('#obatid').val();

        if (!blnthn || !gudangid || !obatid) {
            peringatan('Filter Belum Lengkap', 'Harap isi Bulan & Tahun, Gudang, dan Nama Obat terlebih dahulu.');
            return;
        }

        var token = String(new Date().getTime());
        var url = "<?= site_url('dashboard/Inventorifarmasi/export_pergerakan') ?>"
                + '?blnthn='   + encodeURIComponent(blnthn)
                + '&gudangid=' + encodeURIComponent(gudangid)
                + '&obatid='   + encodeURIComponent(obatid)
                + '&token='    + token;

        var poll = null, batas = null, $frame = null;

        function selesai() {
            clearInterval(poll);
            clearTimeout(batas);
            document.cookie = 'dl_token=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
            tutupLoading();
            $btn.prop('disabled', false);
            if ($frame) {
                var f = $frame;
                $frame = null;
                setTimeout(function () { f.remove(); }, 60000);
            }
        }

        $btn.prop('disabled', true);
        tampilLoading('Sedang menyiapkan file Excel...');

        // Server memasang cookie dl_token begitu file mulai dikirim -> popup ditutup
        poll = setInterval(function () {
            if (document.cookie.indexOf('dl_token=' + token) !== -1) { selesai(); }
        }, 500);
        batas = setTimeout(selesai, 180000);

        // Unduh lewat iframe tersembunyi: halaman dashboard tidak berpindah.
        // Jika server mengembalikan halaman (bukan file), isinya adalah pesan error.
        $frame = $('<iframe>')
            .css('display', 'none')
            .on('load', function () {
                var teks = '';
                try { teks = $(this).contents().find('body').text().trim(); } catch (err) {}
                if (teks.length > 0) {
                    selesai();
                    peringatan('Export Gagal', teks.substr(0, 300));
                }
            })
            .attr('src', url)
            .appendTo('body');
    });


    // 7. KLIK DUA KALI KARTU "TOTAL MASUK" -> POPUP RINCIAN
    // Memakai delegasi event karena kartu dibuat ulang setiap kali Cari Data dijalankan.
    $('#resultPergerakanStok').on('dblclick', '#kartuTotalMasuk', function () {
        var isi = $('#detailMasukTemplate').html();
        if (!isi) { return; }

        if (window.Swal) {
            Swal.fire({
                title: 'Rincian Total Masuk',
                html: '<div class="text-start">' + isi + '</div>',
                width: '90%',
                showCloseButton: true,
                confirmButtonText: 'Tutup'
            });
        } else {
            peringatan('Rincian tidak dapat ditampilkan', 'SweetAlert2 tidak ditemukan di template.');
        }
    });


    // =================================================================
    // 8. TAB 4 : MONITORING OBAT TIDAK DIAMBIL
    // =================================================================
    var tableTab4 = null, chartBulan = null, chartPoli = null;
    var pageLengthTab4 = 20;
    var tab4SedangMuat = false, tab4SudahDimuat = false;
    var tahunAktifTab4 = $('#filterTahunTab4').val() || new Date().getFullYear();

    function escTab4(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function tampilkanTab4(res) {
        tahunAktifTab4 = res.tahun || $('#filterTahunTab4').val() || new Date().getFullYear();
        $('.lblTahunAktif').text(tahunAktifTab4);

        // 1. Ringkasan KPI
        $('#summaryTotalItem').text((res.summary.total_item || '0') + ' Item');
        $('#summaryTotalKerugian').text(res.summary.total_kerugian || 'Rp 0');
        $('#summaryTotalResep').text((res.summary.total_resep || '0') + ' Resep');
        $('#summaryTotalPoli').text((res.summary.total_poli || '0') + ' Poli');

        var totalBaris = (res.data_table && res.data_table.length) ? res.data_table.length : 0;
        $('#badgeTotalTable').text(totalBaris.toLocaleString('id-ID') + ' Item');

        // 2. DataTables - Hancurkan instance lama sebelum render data baru
        if (tableTab4 !== null) {
            pageLengthTab4 = tableTab4.page.len();
            tableTab4.clear().destroy();
            tableTab4 = null;
        }

        var h = '';
        if (res.data_table && res.data_table.length > 0) {
            $.each(res.data_table, function (i, v) {
                var hrg = parseFloat(v.HARGA_SATUAN);
                if (isNaN(hrg)) { hrg = 0; }

                h += '<tr>'
                   + '<td class="text-center"><span class="badge badge-light-dark fw-bold">' + escTab4(v.NO_RM || '-') + '</span></td>'
                   + '<td class="text-start fw-bolder text-gray-800">' + escTab4(v.NAMA_PASIEN || '-') + '</td>'
                   + '<td class="text-center" data-order="' + escTab4(v.WAKTU_ISO) + '">' + escTab4(v.WAKTU_BUAT) + '</td>'
                   + '<td class="text-start">' + escTab4(v.NAMA_POLI || '-') + '</td>'
                   + '<td class="text-center text-info fw-bold font-monospace">' + escTab4(v.OBAT_ID || '-') + '</td>'
                   + '<td class="text-start text-truncate" style="max-width:240px;" title="' + escTab4(v.NAMA_OBAT) + '">' + escTab4(v.NAMA_OBAT || '-') + '</td>'
                   + '<td class="text-end fw-semibold" data-order="' + hrg + '">Rp ' + hrg.toLocaleString('id-ID') + '</td>'
                   + '<td class="text-center"><span class="badge badge-light-danger fw-bold">' + escTab4(v.STATUS_OBAT) + '</span></td>'
                   + '</tr>';
            });
        }
        $('#kt_table_tab4 tbody').html(h);

        try {
            if ($.fn.DataTable) {
                tableTab4 = $('#kt_table_tab4').DataTable({
                    pageLength: pageLengthTab4,
                    lengthMenu: [[10, 20, 50, 100], [10, 20, 50, 100]],
                    lengthChange: true,
                    order: [[2, "desc"]],
                    responsive: false,
                    scrollX: true,
                    autoWidth: false,
                    language: {
                        search: "Cari Data:",
                        searchPlaceholder: "Ketik No. RM, Pasien, Obat...",
                        lengthMenu: "Tampilkan _MENU_ baris",
                        info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                        infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                        infoFiltered: "(disaring dari _MAX_ total data)",
                        emptyTable: "Tidak ada data obat tidak diambil pada tahun " + tahunAktifTab4 + ".",
                        zeroRecords: "Tidak ada data yang cocok dengan pencarian.",
                        paginate: {
                            first: '<i class="bi bi-chevron-double-left"></i>',
                            last: '<i class="bi bi-chevron-double-right"></i>',
                            next: '<i class="bi bi-chevron-right"></i>',
                            previous: '<i class="bi bi-chevron-left"></i>'
                        }
                    },
                    dom: "<'row mb-3 align-items-center'<'col-sm-6 d-flex align-items-center'l><'col-sm-6 d-flex align-items-center justify-content-sm-end'f>>" +
                         "<'row'<'col-12'tr>>" +
                         "<'row mt-3 align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7 d-flex justify-content-md-end'p>>"
                });
            }
        } catch (e) {
            console.error('DataTables Tab 4 error:', e);
        }

        // 3. Grafik Tren Bulanan
        try {
            if (chartBulan !== null) {
                chartBulan.destroy();
                chartBulan = null;
            }
            var elBulan = document.getElementById('chartBulanObat');
            if (elBulan && typeof Chart !== 'undefined') {
                var hasDataBulan = res.chart_bulan && res.chart_bulan.some(function(v) { return v > 0; });
                if (!hasDataBulan) {
                    $('#chartBulanEmpty').removeClass('d-none');
                } else {
                    $('#chartBulanEmpty').addClass('d-none');
                }

                chartBulan = new Chart(elBulan.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                        datasets: [{
                            label: 'Item Obat Ditinggalkan',
                            data: res.chart_bulan,
                            borderColor: '#F1416C',
                            backgroundColor: 'rgba(241, 65, 108, 0.12)',
                            borderWidth: 2.5,
                            pointBackgroundColor: '#F1416C',
                            pointBorderColor: '#fff',
                            pointHoverRadius: 6,
                            pointRadius: 4,
                            tension: 0.35,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) {
                                        return 'Jumlah: ' + (ctx.raw || 0).toLocaleString('id-ID') + ' Item';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                    callback: function (val) {
                                        return val.toLocaleString('id-ID');
                                    }
                                },
                                grid: { color: '#f0f0f0' }
                            },
                            x: {
                                grid: { display: false }
                            }
                        }
                    }
                });
            }
        } catch (e) {
            console.error('Chart Bulan Tab 4 error:', e);
        }

        // 4. Grafik Top 10 Poli
        try {
            if (chartPoli !== null) {
                chartPoli.destroy();
                chartPoli = null;
            }
            var elPoli = document.getElementById('chartPoliObat');
            if (elPoli && typeof Chart !== 'undefined') {
                var hasDataPoli = res.chart_poli && res.chart_poli.values && res.chart_poli.values.length > 0;
                if (!hasDataPoli) {
                    $('#chartPoliEmpty').removeClass('d-none');
                } else {
                    $('#chartPoliEmpty').addClass('d-none');
                }

                var shortLabels = (res.chart_poli.labels || []).map(function(label) {
                    return (label && label.length > 22) ? label.substring(0, 20) + '...' : label;
                });

                chartPoli = new Chart(elPoli.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: shortLabels,
                        datasets: [{
                            label: 'Jumlah Item',
                            data: res.chart_poli.values || [],
                            backgroundColor: '#FFC700',
                            hoverBackgroundColor: '#F4B400',
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: function (ctx) {
                                        var idx = ctx[0].dataIndex;
                                        return res.chart_poli.labels[idx] || '';
                                    },
                                    label: function (ctx) {
                                        return 'Jumlah: ' + (ctx.raw || 0).toLocaleString('id-ID') + ' Item';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                    callback: function (val) {
                                        return val.toLocaleString('id-ID');
                                    }
                                },
                                grid: { color: '#f0f0f0' }
                            },
                            y: {
                                grid: { display: false }
                            }
                        }
                    }
                });
            }
        } catch (e) {
            console.error('Chart Poli Tab 4 error:', e);
        }
    }

    function loadDataTab4() {
        if (tab4SedangMuat) { return; } // cegah request ganda
        tab4SedangMuat = true;

        var tahun = $('#filterTahunTab4').val() || new Date().getFullYear();
        var $btn  = $('#btnCariTab4');

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm align-middle me-1"></span> Loading...');
        tampilLoading('Mohon menunggu, data obat tidak diambil tahun ' + tahun + ' sedang ditarik...');

        $.ajax({
            url: "<?= site_url('dashboard/Inventorifarmasi/ajax_obat_tidak_diambil') ?>",
            type: "GET",
            cache: false,
            data: { tahun: tahun },
            dataType: "json",
            timeout: 120000,
            success: function (res) {
                if (!res || !res.status) {
                    peringatan('Gagal Menarik Data', (res && res.pesan) ? res.pesan : 'Respon server tidak dikenali.');
                    return;
                }
                try {
                    tampilkanTab4(res);
                    tab4SudahDimuat = true;
                } catch (e) {
                    console.error(e);
                    peringatan('Gagal Menampilkan Data', e.message);
                }
            },
            error: function (xhr, textStatus) {
                console.error('Tab 4 AJAX error:', textStatus, xhr.status);
                var pesan = (xhr.responseJSON && xhr.responseJSON.pesan) ? xhr.responseJSON.pesan
                    : (textStatus === 'timeout' ? 'Waktu tunggu habis (lebih dari 120 detik).'
                    : 'Server mengembalikan HTTP ' + xhr.status + ' (' + textStatus + '). Cek application/logs.');
                peringatan('Gagal Menarik Data', pesan);
            },
            complete: function () {
                tab4SedangMuat = false;
                tutupLoading();
                $btn.prop('disabled', false).html('<i class="ki-duotone ki-magnifier fs-2"></i> Tampilkan');
            }
        });
    }

    // Export Excel Handler
    $('#btnExportExcelTab4').on('click', function (e) {
        e.preventDefault();
        var tahun = $('#filterTahunTab4').val() || new Date().getFullYear();
        var $btn = $(this);

        if ($btn.prop('disabled')) {
            return;
        }

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengekspor...');

        var exportUrl = "<?= site_url('dashboard/Inventorifarmasi/export_obat_tidak_diambil') ?>?tahun=" + encodeURIComponent(tahun);

        fetch(exportUrl)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Server mengembalikan HTTP ' + response.status);
                }
                return response.blob();
            })
            .then(function (blob) {
                var url = window.URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = 'Monitoring_Obat_Tidak_Diambil_' + tahun + '.xls';
                document.body.appendChild(a);
                a.click();
                a.remove();
                window.URL.revokeObjectURL(url);
            })
            .catch(function (err) {
                console.error('Export Excel error:', err);
                peringatan('Export Excel Gagal', 'Terjadi kesalahan saat mengunduh file Excel: ' + err.message);
            })
            .finally(function () {
                $btn.prop('disabled', false).html('<i class="fa-solid fa-file-excel fs-6 me-1"></i> Export Excel');
            });
    });

    // Event handlers
    $('#btnCariTab4').on('click', function (e) {
        e.preventDefault();
        loadDataTab4();
    });

    $('#filterTahunTab4').on('change', function () {
        var thn = $(this).val();
        $('.lblTahunAktif').text(thn);
        tab4SudahDimuat = false;
    });

    $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        if ($(e.target).attr('href') === '#tab4' && !tab4SudahDimuat) {
            loadDataTab4();
        }
    });

    // Jika URL berakhir dengan #tab4, aktifkan tab otomatis
    var linkTab4 = document.querySelector('a[href="#tab4"]');
    if (linkTab4 && window.location.hash === '#tab4') {
        linkTab4.click();
    }
});
</script>