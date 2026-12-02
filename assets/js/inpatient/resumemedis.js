let globaldatapendingresume = [];
let rawResumeRequest = null;
let rawResumeRequestSequence = 0;
let summaryResumeRequest = null;
let summaryResumeRequestSequence = 0;

flatpickr('[name="dateperiode"]', {
    mode      : "range",
    enableTime: false,
    dateFormat: "d.m.Y",
    maxDate   : "today",
    onChange  : function (selectedDates, dateStr, instance) {
        startDate     = selectedDates[0] ? selectedDates[0].toLocaleDateString('en-CA') : null;
        endDate       = selectedDates[1]  ? selectedDates[1].toLocaleDateString('en-CA') : null;
    }
});

$(document).on("click", ".btn-apply", function (e) {
    e.preventDefault();

    if (!startDate || !endDate) {
        toastr["warning"]("Please select a valid date range", "Warning");
        return;
    }

    rawresumemedis(startDate, endDate);
});

resumemedis();

$('#selectperiode').on('change', function () {
    resumemedis();
});

$("#btndownloaddatapendingresume_table").on("click", function (e) {
    e.preventDefault();

    exportToExcel(
        globaldatapendingresume,
        "Resume Medis",
        "Monitoring_Penyelesaian_Resume_Medis.xlsx",
        {
            formatter: (item, index) => {
                let durasi    = parseInt(item.DURASI) || 0;
                let adaResume = item.PENDINGRESUMELEBIH48;

                let status = "";

                if (adaResume === "N") {

                    if (durasi > 2) {
                        status = "Resume Sudah Dibuat > 48 Jam";
                    } else {
                        status = "Resume Sudah Dibuat <= 48 Jam";
                    }

                } else {

                    if (adaResume === ">48") {
                        status = "Resume Belum Dibuat > 48 Jam";
                    } else {
                        status = "Resume Belum Dibuat <= 48 Jam";
                    }

                }

                return {
                    "No"            : index + 1,
                    "No. RM"        : item.MRPAS || "",
                    "Nama Pasien"   : item.NAMAPASIEN || "",
                    "Sex"           : item.SEXID || "",
                    "Ruangan"       : item.RUANGRWT_ID || "",
                    "Kelas"         : item.KELAS_ID || "",
                    "Nama Dokter"   : item.DPJP || "",
                    "Tgl Masuk"     : item.TGLMASUK || "",
                    "Tgl Keluar"    : item.TGLKELUAR || "",
                    "Provider"      : item.PROVIDER || "",
                    "Cara Pulang"   : item.CARAPULANG || "",
                    "Status"        : status,
                    "Tanggal Resume": item.CREATEDDATERESUME || ""
                };
            }
        }
    );
});

$("#btndownloaddatapendingresumedokter_table").on("click", function (e) {
    e.preventDefault();

    const jumlahPerDokter = new Map();

    globaldatapendingresume
        .filter(item => item.PENDINGRESUMELEBIH48 !== "N")
        .forEach(item => {
            const dokter = item.DPJP || "TIDAK DIKETAHUI";
            jumlahPerDokter.set(dokter, (jumlahPerDokter.get(dokter) || 0) + 1);
        });

    const dataRekap = Array.from(jumlahPerDokter, ([DPJP, JUMLAH]) => ({ DPJP, JUMLAH }))
        .sort((a, b) => b.JUMLAH - a.JUMLAH);

    exportToExcel(
        dataRekap,
        "Pending Resume DPJP",
        "Rekap_Pending_Resume_Dokter_DPJP.xlsx",
        {
            formatter: (item, index) => ({
                "No": index + 1,
                "Nama Dokter": item.DPJP,
                "Jumlah Pasien": item.JUMLAH
            })
        }
    );
});

$("#btn_export_detail_monitoring, #btn_export_detail_ketepatan").on("click", function (e) {
    e.preventDefault();

    if (!Array.isArray(globaldatapendingresume) || globaldatapendingresume.length === 0) {
        Swal.fire("Info", "Data belum tersedia", "warning");
        return;
    }

    exportToExcel(
        globaldatapendingresume,
        "Detail Pasien Resume Medis",
        "Detail_Pasien_Resume_Medis.xlsx",
        {
            formatter: item => {
                const durasi = parseInt(item.DURASI, 10) || 0;
                const adaResume = item.PENDINGRESUMELEBIH48;
                let status = "";

                if (adaResume === "N") {
                    status = durasi > 2
                        ? "Resume Sudah Dibuat > 48 Jam"
                        : "Resume Sudah Dibuat <= 48 Jam";
                } else {
                    status = adaResume === ">48"
                        ? "Resume Belum Dibuat > 48 Jam"
                        : "Resume Belum Dibuat <= 48 Jam";
                }

                return {
                    "No. RM": item.MRPAS || "",
                    "Nama Pasien": item.NAMAPASIEN || "",
                    "Sex": item.SEXID || "",
                    "Ruangan": item.RUANGRWT_ID || "",
                    "Kelas": item.KELAS_ID || "",
                    "Nama Dokter": item.DPJP || "",
                    "Tgl Masuk": item.TGLMASUK || "",
                    "Tgl Keluar": item.TGLKELUAR || "",
                    "PROVIDER": item.PROVIDER || "",
                    "CARAPULANG": item.CARAPULANG || "",
                    "Status": status,
                    "Tanggal Resume": item.CREATEDDATERESUME || ""
                };
            }
        }
    );
});

function rawresumemedis(startDate, endDate){
	const requestSequence = ++rawResumeRequestSequence;
	if (rawResumeRequest) rawResumeRequest.abort();
	globaldatapendingresume = [];
	let keepAlertOpen = false;

	rawResumeRequest = $.ajax({
        url       : url +"index.php/inpatient/resumemedis/rawresumemedis",
        data      : {startDate:startDate,endDate:endDate},
        type      : "POST",
        dataType  : "JSON",
        beforeSend: function () {
            Swal.fire({
                title            : 'Processing',
                html             : 'Please wait while the system displays the requested data.',
                allowOutsideClick: false,
                allowEscapeKey   : false,
                showConfirmButton: false,
                didOpen          : () => Swal.showLoading()
            });

            $("#resultdatapendingresume").empty();
        },
        success:function(response){
			if (requestSequence !== rawResumeRequestSequence) return;

            try {
            if (response.responCode !== "00") {
                keepAlertOpen = true;
                globaldatapendingresume = [];
                Swal.fire({
                    icon             : 'warning',
                    title            : 'No Records Found',
                    text             : 'No records are available for the selected period.',
                    showConfirmButton: false,
                    timer            : 2000
                });
                return;
            }

            const result            = Array.isArray(response.responResult) ? response.responResult : [];
            globaldatapendingresume = result;
            let   totalResume       = 0;
            let   resumekurang48jam = 0;
            let   resumelebih48jam  = 0;
            let   noDokter          = 1;
            let   groupDokter       = {};

            var tableresult = "";            
            for (var i in result) {
                let durasi        = parseInt(result[i].DURASI) || 0;
                let adaResume     = result[i].PENDINGRESUMELEBIH48;

                if(adaResume === "N"){
                    totalResume++;
                }else{
                    if(adaResume === ">48"){
                        resumelebih48jam++;
                    }else{
                        resumekurang48jam++;
                    }
                }
                
                let btnaction = "<a class='dropdown-item btn btn-sm' href='#' onclick=\"openSejarah('" + result[i].PASIEN_ID + "')\"><i class='bi bi-clock-history text-primary pe-4'></i>Sejarah</a>";

                tableresult += "<tr>";
                tableresult += "<td class='ps-4'>" + (parseInt(i)+1) + "</td>";
                tableresult += "<td>"+(result[i].MRPAS || "")+"</td>";
                tableresult += "<td>"+(result[i].NAMAPASIEN || "")+"</td>";
                tableresult += "<td>"+(result[i].SEXID || "")+"</td>";
                tableresult += "<td>"+(result[i].RUANGRWT_ID || "")+"</td>";
                tableresult += "<td>"+(result[i].KELAS_ID || "")+"</td>";
                tableresult += "<td>"+(result[i].DPJP || "")+"</td>";
                tableresult += "<td>"+(result[i].TGLMASUK || "")+"</td>";
                tableresult += "<td>"+(result[i].TGLKELUAR || "")+"</td>";
                tableresult += "<td>"+(result[i].PROVIDER || "")+"</td>";
                tableresult += "<td>"+(result[i].CARAPULANG || "")+"</td>";

                if(adaResume === "N"){
                    if(durasi > 2){
                        tableresult += "<td><span class='badge badge-light-info'>Resume Sudah Dibuat > 48 Jam</span></td>";
                    }else{
                        tableresult += "<td><span class='badge badge-light-success'>Resume Sudah Dibuat <= 48 Jam</span></td>";
                    }
                }else{
                    if(adaResume === ">48"){
                        tableresult += "<td><span class='badge badge-light-danger'>Resume Belum Dibuat > 48 Jam</span></td>";
                    }else{
                        tableresult += "<td><span class='badge badge-light-warning'>Resume Belum Dibuat <= 48 Jam</span></td>";         
                    }
                }

                tableresult += "<td>"+(result[i].CREATEDDATERESUME || "")+"</td>";

                tableresult += "<td class='text-end'>";
                tableresult += "<div class='btn-group'>";
                tableresult += "<button type='button' class='btn btn-light-primary dropdown-toggle btn-sm' data-bs-toggle='dropdown'>Actions</button>";
                tableresult += "<div class='dropdown-menu'>";
                tableresult += btnaction;
                tableresult += "</div></div></td>";
                tableresult += "</tr>";
            }

            $("#resultdatapendingresume").html(tableresult);
            const table = initDataTable("#datapendingresume_table","#searchtable",100);
            } catch (error) {
                keepAlertOpen = true;
                console.error("Gagal merender data Resume Medis:", error);
                Swal.fire({
                    icon: "error",
                    title: "Gagal Menampilkan Data",
                    text: "Terjadi kesalahan saat menampilkan data Resume Medis."
                });
            }
        },
        complete: function () {
			if (requestSequence !== rawResumeRequestSequence) return;
			rawResumeRequest = null;
			if (!keepAlertOpen) Swal.close();
        },
        error: function () {
			if (requestSequence !== rawResumeRequestSequence) return;
			keepAlertOpen = true;
            Swal.fire({
                icon : 'error',
                title: 'Error',
                text : 'Unable to retrieve visit data.'
            });
        }
    });
};

function resumemedis(){
    let selectperiode = $("select[name='selectperiode']").val();
	const requestSequence = ++summaryResumeRequestSequence;
	if (summaryResumeRequest) summaryResumeRequest.abort();
	globaldatapendingresume = [];
	let keepAlertOpen = false;

	summaryResumeRequest = $.ajax({
        url       : url +"index.php/inpatient/resumemedis/resumemedis",
        data      : {selectperiode:selectperiode},
        type      : "POST",
        dataType  : "JSON",
        beforeSend: function () {
            Swal.fire({
                title            : 'Processing',
                html             : 'Please wait while the system displays the requested data.',
                allowOutsideClick: false,
                allowEscapeKey   : false,
                showConfirmButton: false,
                didOpen          : () => Swal.showLoading()
            });
        },
        success:function(response){
			if (requestSequence !== summaryResumeRequestSequence) return;

            try {
            if (response.responCode !== "00") {
                keepAlertOpen = true;
                globaldatapendingresume = [];
                Swal.fire({
                    icon             : 'warning',
                    title            : 'No Records Found',
                    text             : 'No records are available for the selected period.',
                    showConfirmButton: false,
                    timer            : 2000
                });
                return;
            }

            const result            = Array.isArray(response.responResult) ? response.responResult : [];
            globaldatapendingresume = result;
            let totalResume = 0;
            let resumekurang48jam = 0;
            let resumelebih48jam = 0;
            let noDokter = 1;
            const groupDokter = new Map();

            var htmlDokter  = "";

            const namaBulan = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
            const chartMap = {};
            const chartMapHarian = {};
            const dataGlobalResume = [
                { label: "Resume <= 48 Jam", value: 0 },
                { label: "Resume > 48 Jam", value: 0 },
                { label: "Belum Buat Resume", value: 0 }
            ];

            for (let i = 1; i <= 12; i++) {
                const bulan = String(i).padStart(2, "0");
                chartMap[bulan] = {
                    periode: namaBulan[i - 1],
                    value_1: 0,
                    value_2: 0,
                    value_3: 0
                };
                chartMapHarian[bulan] = {
                    periode: namaBulan[i - 1],
                    value_1: 0,
                    value_2: 0
                };
            }

            result.forEach(item => {
                const adaResume = item.PENDINGRESUMELEBIH48;
                if (adaResume === "N") {
                    totalResume++;
                } else {
                    if (adaResume === ">48") {
                        resumelebih48jam++;
                    } else {
                        resumekurang48jam++;
                    }

                    const dokter = item.DPJP || "TIDAK DIKETAHUI";
                    groupDokter.set(dokter, (groupDokter.get(dokter) || 0) + 1);
                }

                dataGlobalResume[0].value += Number(item.STATUSKURANG || 0);
                dataGlobalResume[1].value += Number(item.STATUSLEBIH || 0);
                dataGlobalResume[2].value += Number(item.STATUSBELUMBUAT || 0);

                const tanggal = item.TGLKELUAR;
                if (!tanggal) return;

                const [, bulan] = String(tanggal).split(".");
                if (chartMap[bulan]) {
                    chartMap[bulan].value_1 += Number(item.STATUSKURANG || 0);
                    chartMap[bulan].value_2 += Number(item.STATUSLEBIH || 0);
                    chartMap[bulan].value_3 += Number(item.STATUSBELUMBUAT || 0);
                }

                if (!chartMapHarian[tanggal]) {
                    chartMapHarian[tanggal] = {
                        periode: tanggal,
                        value_1: 0,
                        value_2: 0
                    };
                }
                chartMapHarian[tanggal].value_1 += Number(item.STATUSKURANG || 0);
                chartMapHarian[tanggal].value_2 += Number(item.STATUSLEBIH || 0);
            });

            const dokterSorted = Array.from(groupDokter.keys()).sort((a, b) => {
                return groupDokter.get(b) - groupDokter.get(a);
            });

            dokterSorted.forEach(namaDokter => {
                const jumlah = groupDokter.get(namaDokter);

                htmlDokter += "<tr>";
                htmlDokter += "<td class='ps-4'>"+noDokter+"</td>";
                htmlDokter += "<td>"+namaDokter+"</td>";
                htmlDokter += "<td class='text-end pe-4'>"+todesimal(jumlah)+"</td>";
                htmlDokter += "</tr>";

                noDokter++;
            });

            $("#resultdatapendingresumedokter").html(htmlDokter);
            const table = initDataTable("#datapendingresumedokter_table","#searchtable",10);

            $("#totalpasienpulang").html(todesimal(result.length) + " Px");
            $("#totalresume").html(todesimal(totalResume) + " Px");
            $("#pendingresumekurang").html(todesimal(resumekurang48jam) + " Px");
            $("#pendingresumelebih").html(todesimal(resumelebih48jam) + " Px");

            const chartDataBulanan = Object.keys(chartMap).sort((a, b) => Number(a) - Number(b)).map(bulan => chartMap[bulan]);
            const chartRenderTasks = [];

            chartRenderTasks.push(renderChartStackedBar(
                "grafikresumemedis",
                chartDataBulanan.map(item => item.periode),
                [
                    {
                        name: "Resume <= 48 Jam",
                        data: chartDataBulanan.map(item => item.value_1)
                    },
                    {
                        name: "Resume > 48 Jam",
                        data: chartDataBulanan.map(item => item.value_2)
                    },
                    {
                        name: "Belum Buat Resume",
                        data: chartDataBulanan.map(item => item.value_3)
                    }
                ],
                "Periode Bulan Pulang Rawat Inap",
                "Jumlah Pasien"
            ));

            const chartDataHarian = Object.values(chartMapHarian)
                .sort((a, b) => {
                    const dateA = a.periode.split(".").reverse().join("-");
                    const dateB = b.periode.split(".").reverse().join("-");
                    return new Date(dateA) - new Date(dateB);
                })
                .slice(-60);

            chartRenderTasks.push(renderChartStackedBar(
                "grafikresumemedisharian",
                chartDataHarian.map(item => item.periode),
                [
                    {
                        name: "Resume <= 48 Jam",
                        data: chartDataHarian.map(item => item.value_1)
                    },
                    {
                        name: "Resume > 48 Jam",
                        data: chartDataHarian.map(item => item.value_2)
                    }
                ],
                "60 Hari Terakhir",
                "Jumlah Pasien"
            ));

            chartRenderTasks.push(renderchartpie("grafikresumemedisglobal", dataGlobalResume));
            Promise.all(chartRenderTasks).catch(error => {
                console.error("Gagal merender grafik Resume Medis:", error);
                if (typeof toastr !== "undefined") {
                    toastr.error("Sebagian grafik Resume Medis gagal ditampilkan.");
                }
            });
            } catch (error) {
                keepAlertOpen = true;
                console.error("Gagal merender ringkasan Resume Medis:", error);
                Swal.fire({
                    icon: "error",
                    title: "Gagal Menampilkan Grafik",
                    text: "Terjadi kesalahan saat menampilkan grafik Resume Medis."
                });
            }
        },
        complete: function () {
			if (requestSequence !== summaryResumeRequestSequence) return;
			summaryResumeRequest = null;
			if (!keepAlertOpen) Swal.close();
        },
        error: function () {
			if (requestSequence !== summaryResumeRequestSequence) return;
			keepAlertOpen = true;
            Swal.fire({
                icon : 'error',
                title: 'Error',
                text : 'Unable to retrieve visit data.'
            });
        }
    });
};
