<!-- KONTEN UTAMA -->
<style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Nunito:wght@600;700;800&display=swap');
    
    #capture-area { 
        width: 800px; 
        background: linear-gradient(135deg, #f4f9f9 0%, #ffffff 100%); 
        padding: 50px 40px; 
        border-radius: 0px; 
        margin: 0 auto; 
        position: relative; 
        font-family: 'Nunito', sans-serif;
    }
    
    .poster-header { text-align: center; margin-bottom: 45px; border-bottom: 3px dashed #c4e1e0; padding-bottom: 25px; }
    .judul-utama { color: #004d80; font-family: 'Montserrat', sans-serif; font-size: 34px; font-weight: 800; margin: 0 0 5px 0; letter-spacing: 1px; }
    .judul-rs { color: #20b2aa; font-family: 'Montserrat', sans-serif; font-size: 24px; font-weight: 700; margin: 0 0 20px 0; }
    .badge-tanggal { background-color: #ff9800; color: white; font-family: 'Montserrat', sans-serif; font-size: 20px; font-weight: 800; padding: 10px 40px; border-radius: 50px; display: inline-block; box-shadow: 0 4px 10px rgba(255, 152, 0, 0.3); text-transform: uppercase; letter-spacing: 0.5px;}

    .poli-container { column-count: 2; column-gap: 30px; margin-bottom: 20px; }
    .poli-card { break-inside: avoid; background-color: #ffffff; border-radius: 12px; margin-bottom: 35px; position: relative; padding: 25px 20px 15px 20px; box-shadow: 0 6px 15px rgba(0,0,0,0.06); border: 1px solid #eef2f5; }
    
    .poli-title { position: absolute; top: -18px; left: 15px; background-color: #004d80; color: white; padding: 6px 20px; border-radius: 30px; font-size: 14px; font-weight: 800; border: 4px solid #ffffff; box-shadow: 0 4px 6px rgba(0,0,0,0.1); font-family: 'Montserrat', sans-serif; }

    .dokter-row { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #e1e8ed; padding: 12px 0; }
    .dokter-row:last-child { border-bottom: none; padding-bottom: 0; }
    .dokter-name { flex: 1; color: #2c3e50; font-size: 14px; font-weight: 800; padding-right: 15px; line-height: 1.4; }
    .dokter-time { background-color: #e8f4fd; color: #004d80; font-size: 13px; font-weight: 800; padding: 6px 12px; border-radius: 6px; white-space: nowrap; border: 1px solid #bce0fd; }

    .poster-footer { background: linear-gradient(90deg, #004d80 0%, #006b99 100%); border-radius: 12px; padding: 20px 25px; display: flex; justify-content: space-between; align-items: center; color: white; box-shadow: 0 8px 15px rgba(0, 77, 128, 0.2); }
    .footer-jam { font-size: 13px; line-height: 1.6; }
    .footer-jam span { color: #ffeb3b; font-weight: 800; font-size: 16px; display: block; margin-bottom: 4px; font-family: 'Montserrat', sans-serif;}
    .footer-kontak { background-color: rgba(255,255,255,0.1); padding: 12px 25px; border-radius: 8px; text-align: center; border: 1px solid rgba(255,255,255,0.2); }
    .footer-kontak .peo { font-size: 13px; font-weight: 700; opacity: 0.9; margin-bottom: 3px; }
    .footer-kontak .nomor { font-size: 20px; font-weight: 800; color: #4fc3f7; font-family: 'Montserrat', sans-serif;}
</style>

<div class="row gy-5 g-xl-8 mb-xl-8">
    <div class="col-xl-12 border">
        <div class="card rounded bgi-no-repeat bgi-position-x-end bgi-size-cover" style="background-color: #ffffff; background-position: calc(100% + 0.5rem) 100%; background-size: 20% auto; background-image: url('<?= base_url('assets/images/svg/misc/taieri.svg') ?>');">
            <div class="card-body pt-9 pb-0">
                <div class="d-flex flex-wrap flex-sm-nowrap mb-5">
                    <div>
                        <h1>Jadwal Praktek Dokter</h1>
                        <p class="mb-0">Klinik Eksekutif Magnolia - RSUD Pasar Minggu</p>
                    </div>
                </div>

                <div class="row mb-8 mt-3">
                    <div class="col-md-2">
                        <label class="form-label fw-bold">Tanggal Awal</label>
                        <div class="position-relative d-flex align-items-center">
                            <span class="position-absolute ms-3 opacity-50"><i class="fas fa-calendar-alt"></i></span>
                            <input class="form-control form-control-sm ps-10" id="startdate" placeholder="Pilih Tanggal" style="cursor: pointer;" readonly />
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold">Tanggal Akhir</label>
                        <div class="position-relative d-flex align-items-center">
                            <span class="position-absolute ms-3 opacity-50"><i class="fas fa-calendar-alt"></i></span>
                            <input class="form-control form-control-sm ps-10" id="endate" placeholder="Pilih Tanggal" style="cursor: pointer;" readonly />
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Jenis Layanan</label>
                        <select class="form-select form-select-sm" id="jenis_layanan">
                            <option value="ALL">Semua Jenis Layanan</option>
                            <option value="T">Reguler/BPJS</option>
                            <option value="Y">Eksekutif</option>
                        </select>
                    </div>

                    <div class="col-md-4 d-flex align-items-end gap-2">
                        <div class="d-flex w-100 gap-2 mb-0">
                            <button type="button" class="btn btn-sm btn-primary font-weight-bold flex-fill py-1" onclick="loadDataJadwal()">
                                <i class="fas fa-search"></i> Tampilkan
                            </button>
                            <button type="button" class="btn btn-sm btn-danger font-weight-bold flex-fill py-1" onclick="downloadPoster()">
                                <i class="fas fa-image"></i> Unduh Poster
                            </button>
                            <button type="button" class="btn btn-sm btn-success font-weight-bold flex-fill py-1" onclick="exportKeExcel()">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </div>

                <!-- NAVIGASI TAB -->
                <div class="d-flex overflow-auto min-h-30px">
                    <ul class="nav nav-stretch nav-line-tabs nav-line-tabs-2x border-transparent fs-5 fw-bolder flex-nowrap">
                        <li class="nav-item">
							<a class="nav-link text-active-primary active" data-bs-toggle="tab" href="#tab_tabel_jadwal">Tabel Data Jadwal</a>
						</li>
                        <!-- <li class="nav-item">
                            <a class="nav-link text-active-primary" data-bs-toggle="tab" href="#tab_preview_poster">Preview Poster</a>
                        </li> -->
                        <li class="nav-item">
							<a class="nav-link text-active-primary" data-bs-toggle="tab" href="#tab_tabel_cuti">Jadwal Dokter Cuti</a>
						</li>
                    </ul>	
                </div>
            </div>
        </div>
    </div>
</div>

<div class="tab-content mt-5">
    
    <!-- ISI TAB 1: JADWAL AKTIF -->
    <div class="tab-pane fade show active" id="tab_tabel_jadwal" role="tabpanel">
		<div class="row gy-5 g-xl-8 mb-xl-8">
			<div class="col-xl-12">
				<div class="card card-flush">
					<div class="card-body p-8">
						<div class="table-responsive">
							<table class="table align-middle table-row-dashed fs-8 gy-2">
                                <thead>
                                    <tr class="fw-bolder text-muted bg-light align-middle text-uppercase">
                                        <th class="ps-4 rounded-start w-50px">#</th>
                                        <th>TANGGAL</th>
                                        <th>POLIKLINIK</th>
                                        <th>NIK</th>
                                        <th>NAMA DOKTER</th>
                                        <th>JAM PRAKTEK</th>
                                        <th class="text-center">STATUS LAYANAN</th> 
                                    </tr>
                                </thead>
                                <tbody class="text-gray-600 fw-bold" id="result_tabel_jadwal">
                                    <tr><td colspan="7" class="text-center text-muted">Silakan tentukan filter tanggal terlebih dahulu.</td></tr>
                                </tbody>
                            </table>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

    <!-- ISI TAB 2: POSTER EKSEKUTIF -->
    <div class="tab-pane fade" id="tab_preview_poster" role="tabpanel">
		<div class="row gy-5 g-xl-8 mb-xl-8">
			<div class="col-xl-12">
				<div class="card card-flush p-5" style="overflow-x: auto;">
                    <div id="poster_render_area">
                        <div class="text-center text-muted">Silakan tentukan filter tanggal terlebih dahulu.</div>
                    </div>
				</div>
			</div>
		</div>
	</div>

    <!-- ISI TAB 3: JADWAL CUTI -->
    <div class="tab-pane fade" id="tab_tabel_cuti" role="tabpanel">
		<div class="row gy-5 g-xl-8 mb-xl-8">
			<div class="col-xl-12">
				<div class="card card-flush">
					<div class="card-body p-8">
						<div class="table-responsive">
							<table class="table align-middle table-row-dashed fs-8 gy-2">
                                <thead>
                                    <tr class="fw-bolder text-muted bg-light align-middle text-uppercase">
                                        <th class="ps-4 rounded-start w-50px">#</th>
                                        <th>NIK</th>
                                        <th>NAMA DOKTER</th>
                                        <th>TGL MULAI CUTI</th>
                                        <th>TGL SELESAI CUTI</th>
                                        <th class="text-center rounded-end w-100px">JUMLAH HARI</th>
                                    </tr>
                                </thead>
                                <tbody class="text-gray-600 fw-bold" id="result_tabel_cuti">
                                    <tr><td colspan="6" class="text-center text-muted">Silakan tentukan filter tanggal terlebih dahulu.</td></tr>
                                </tbody>
                            </table>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

</div>

<!-- LIBRARY JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> 
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<!-- Opsional: Aktifkan jika Flatpickr tidak muncul -->
<!-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css"> -->
<!-- <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script> -->

<script>
    $(document).ready(function() {$("#startdate").flatpickr({ dateFormat: "d-m-Y", allowInput: false });
        $("#endate").flatpickr({ dateFormat: "d-m-Y", allowInput: false });
    });

   function loadDataJadwal() {
        var startdate     = $('#startdate').val();
        var endate        = $('#endate').val();
        var jenis_layanan = $('#jenis_layanan').val(); 

        if(startdate == "" || endate == "") {
            alert("Silakan lengkapi rentang tanggal awal dan akhir!");
            return;
        }

        $('#result_tabel_jadwal').html('<tr><td colspan="7" class="text-center">Sedang memuat data...</td></tr>');
        $('#poster_render_area').html('<div class="text-center">Sedang memuat poster...</div>');
        $('#result_tabel_cuti').html('<tr><td colspan="6" class="text-center">Sedang memuat data cuti...</td></tr>');
        
        $.ajax({
            url: "<?= site_url('hrd/Jadwaldokter/get_data_jadwal') ?>", 
            type: "POST",
            dataType: "JSON",
            data: {
                startdate: startdate, 
                endate: endate,
                jenis_layanan: jenis_layanan, 
                '<?= $this->security->get_csrf_token_name(); ?>': '<?=$this->security->get_csrf_hash(); ?>'
            },
            success: function(res) {
                if(res.responCode == "00") {
                    window.latest_csrf_hash = res.csrf_hash;
                    
                    // ==========================================
                    // 1. RENDER TABEL JADWAL AKTIF
                    // ==========================================
                    var htmlTable = "";
                    var no = 1;
                    $.each(res.responResult, function(i, item) {
                        var badgeClass = (item.STATUS_LAYANAN === 'EKSEKUTIF') ? 'badge-light-success' : 'badge-light-primary';

                        htmlTable += "<tr>";
                        htmlTable += "<td class='ps-4'>" + no++ + "</td>";
                        htmlTable += "<td>" + item.HARI + ", " + item.TANGGAL.substring(0, 10) + "</td>";
                        htmlTable += "<td>" + item.NAMA_POLI + "</td>"; 
                        htmlTable += "<td>" + item.NIK + "</td>";
                        htmlTable += "<td>" + item.NAMA + "</td>"; 
                        htmlTable += "<td>" + item.JAM_MULAI_STR + " - " + item.JAM_SELESAI_STR + " WIB</td>"; 
                        htmlTable += "<td class='text-center'><span class='badge " + badgeClass + " fw-bold'>" + item.STATUS_LAYANAN + "</span></td>";
                        htmlTable += "</tr>";
                    });
                    
                    if (htmlTable === "") {
                        htmlTable = "<tr><td colspan='7' class='text-center text-muted'>Tidak ada jadwal ditemukan.</td></tr>";
                    }
                    $('#result_tabel_jadwal').html(htmlTable);

                    // ==========================================
                    // 2. RENDER POSTER (KHUSUS EKSEKUTIF)
                    // ==========================================
                    var htmlPoster = "";
                    if (Object.keys(res.posterData).length === 0) {
                        htmlPoster = "<div class='text-center text-muted py-10'><b>Tidak ada Jadwal Eksekutif</b><br>Tidak ada data dokter eksekutif pada rentang tanggal/filter yang dipilih untuk ditampilkan di poster.</div>";
                    } else {
                        $.each(res.posterData, function(tanggal, dataHarian) {
                            htmlPoster += `<div class="poster-wrapper mb-5" id="capture-area">
                                <div class="poster-header">
                                    <h1 class="judul-utama">JADWAL PRAKTEK DOKTER</h1>
                                    <h2 class="judul-rs">KLINIK EKSEKUTIF MAGNOLIA<br>RSUD PASAR MINGGU</h2>
                                    <div class="badge-tanggal">${dataHarian.hari}, ${dataHarian.tanggal_teks}</div>
                                </div>
                                <div class="poli-container">`;

                            $.each(dataHarian.poli, function(namaPoli, dokters) {
                                htmlPoster += `<div class="poli-card">
                                    <div class="poli-title">${namaPoli}</div>`;
                                
                                $.each(dokters, function(idx, dok) {
                                    htmlPoster += `<div class="dokter-row">
                                        <div class="dokter-name">${dok.nama_dokter}</div>
                                        <div class="dokter-time">
                                            <i class="fas fa-clock me-1"></i> ${dok.jam_mulai} - ${dok.jam_selesai}
                                        </div>
                                    </div>`;
                                });
                                htmlPoster += `</div>`; 
                            });

                            htmlPoster += `</div>
                                <div class="poster-footer">
                                    <div class="footer-jam">
                                        <span><i class="fas fa-info-circle me-1"></i> Jam Pendaftaran</span>
                                        Senin - Jumat : 07.30 - 16.30 WIB<br>
                                        Sabtu &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: 07.30 - 12.30 WIB<br>
                                        <i style="opacity:0.8; font-size: 12px; margin-top:5px; display:inline-block;">*Pendaftaran ditutup 30 menit sebelum jam praktek selesai.</i>
                                    </div>
                                    <div class="footer-kontak">
                                        <div class="peo">PEO Klinik Magnolia</div>
                                        <div class="nomor"><i class="fab fa-whatsapp"></i> 0813 2172 794</div>
                                    </div>
                                </div>
                            </div>`;
                            
                            return false; // Render 1 hari saja
                        });
                    }
                    $('#poster_render_area').html(htmlPoster);

                    // ==========================================
                    // 3. RENDER TABEL JADWAL CUTI
                    // ==========================================
                    var htmlCuti = "";
                    if(res.cutiResult && res.cutiResult.length > 0) {
                        var noCuti = 1;
                        $.each(res.cutiResult, function(i, item) {
                            htmlCuti += "<tr>";
                            htmlCuti += "<td class='ps-4'>" + noCuti++ + "</td>";
                            htmlCuti += "<td>" + (item.NIK ? item.NIK : '-') + "</td>";
                            htmlCuti += "<td>" + item.NAMA + "</td>";
                            htmlCuti += "<td>" + item.TANGGAL_MULAI_CUTI.substring(0, 10) + "</td>";
                            htmlCuti += "<td>" + item.TANGGAL_SELESAI_CUTI.substring(0, 10) + "</td>";
                            htmlCuti += "<td class='text-center'>" + item.JUMLAH_HARI + " Hari</td>";
                            htmlCuti += "</tr>";
                        });
                    } else {
                        htmlCuti = "<tr><td colspan='6' class='text-center text-muted'>Tidak ada jadwal dokter cuti pada rentang tanggal ini.</td></tr>";
                    }
                    $('#result_tabel_cuti').html(htmlCuti);

               } else {
                    $('#result_tabel_jadwal').html("<tr><td colspan='7' class='text-center text-danger'>" + res.responDesc + "</td></tr>");
                    $('#poster_render_area').html("<div class='text-center text-danger'>" + res.responDesc + "</div>");
                    $('#result_tabel_cuti').html("<tr><td colspan='6' class='text-center text-danger'>" + res.responDesc + "</td></tr>");
                    
                    if(res.csrf_hash) window.latest_csrf_hash = res.csrf_hash;
                }
            },
            error: function() { 
                alert("Gagal memuat data dari server."); 
                $('#result_tabel_jadwal').html("<tr><td colspan='7' class='text-center text-danger'>Gagal memuat data</td></tr>");
                $('#poster_render_area').html("<div class='text-center text-danger'>Gagal memuat poster</div>");
                $('#result_tabel_cuti').html("<tr><td colspan='6' class='text-center text-danger'>Gagal memuat data cuti</td></tr>");
            }
        });
    }

    function downloadPoster() {
        const element = document.getElementById('capture-area');
        if(!element) {
            alert("Tidak ada poster yang bisa diunduh.");
            return;
        }
        html2canvas(element, { scale: 2, useCORS: true, backgroundColor: "#ffffff" }).then(canvas => {
            let imgData = canvas.toDataURL('image/jpeg', 0.9);
            let link = document.createElement('a');
            link.download = 'Jadwal_Eksekutif_Magnolia.jpg'; 
            link.href = imgData;
            link.click();
        });
    }

   function exportKeExcel() {
        var startdate     = $('#startdate').val();
        var endate        = $('#endate').val();
        var jenis_layanan = $('#jenis_layanan').val();

        if(startdate == "" || endate == "") {
            alert("Silakan lengkapi rentang tanggal terlebih dahulu!");
            return;
        }

        var form = $('<form>', {
            'action': "<?= site_url('hrd/Jadwaldokter/export_excel') ?>",
            'method': 'POST',
            'target': '_blank' 
        }).append($('<input>', { 'name': 'startdate', 'value': startdate, 'type': 'hidden'         })).append($('<input>', { 'name': 'endate', 'value': endate, 'type': 'hidden'
        })).append($('<input>', { 'name': 'jenis_layanan', 'value': jenis_layanan, 'type': 'hidden'         })).append($('<input>', { 'name': '<?= $this->security->get_csrf_token_name(); ?>', 'value': '<?=$this->security->get_csrf_hash(); ?>', 'type': 'hidden'
        }));

        $(document.body).append(form);
        form.submit();
        form.remove(); 
    }
</script>