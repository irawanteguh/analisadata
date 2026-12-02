let today                     = new Date().toLocaleDateString('en-CA');  // format YYYY-MM-DD
let startDate                 = today;
let endDate                   = today;
let globaldatajumlahpasien    = [];
let globaldataaktifitasdokter = [];

// Helper badge agar warna & gaya seragam di kedua tabel
function getJenisBadge(jenis) {
    if (!jenis) return "";
    let badgeColor = "success";
    if (jenis === "TINDAKAN RAWAT INAP / JALAN") {
        badgeColor = "primary";
    } else if (jenis === "TINDAKAN ANASTESI") {
        badgeColor = "warning";
    }
    return `<span class='badge badge-light-${badgeColor}'>${jenis}</span>`;
}

$("#btndownloaddataaktifitasdokter_table").on("click", function () {

    exportToExcel(
        null,
        null,
        "Rekap_Tindakan_Dokter.xlsx",
        {
            multiSheet: [

                // ==================================================
                // SHEET 1 : JUMLAH PASIEN
                // ==================================================
                {
                    name: "Jumlah Pasien",
                    data: globaldatajumlahpasien || [],

                    formatter: (item, index) => {
                        return {
                            "No": index + 1,

                            "Jenis Pelayanan":
                                item.JENIS ?? "",

                            "Periode":
                                item.TGLMASUK ?? "",

                            "Total":
                                Number(item.JML ?? 0)
                        };
                    }
                },

                // ==================================================
                // SHEET 2 : AKTIVITAS DOKTER
                // ==================================================
                {
                    name: "Aktivitas Dokter",
                    data: globaldataaktifitasdokter || [],

                    formatter: (item, index) => {
                        return {
                            "No": index + 1,

                            "Jenis":
                                item.JENIS ?? "",

                            "Nama Pelayanan":
                                item.NAMAPELAYANAN ?? "",

                            "Total Qty":
                                Number(item.TOTAL_QTY ?? 0)
                        };
                    }
                }

            ]
        }
    );

});

$("#btndownloaddataaktifitasdokterpdf_table").on("click", function () {
    exportLaporanKinerjaDokterPDF();
});

flatpickr('[name="dateperiode"]', {
    mode      : "range",
    enableTime: false,
    dateFormat: "d.m.Y",
    maxDate   : "today",
    onChange  : function (selectedDates, dateStr, instance) {
        startDate     = selectedDates[0] ? selectedDates[0].toLocaleDateString('en-CA') : null;
        endDate       = selectedDates[1]  ? selectedDates[1].toLocaleDateString('en-CA') : null;
        globalperiode = selectedDates.length === 2 ? flatpickr.formatDate(selectedDates[0], "d.m.Y") + " - " + flatpickr.formatDate(selectedDates[1], "d.m.Y") : selectedDates.length === 1 ? flatpickr.formatDate(selectedDates[0], "d.m.Y") : "";
    }
});

$(document).on("click", ".btn-apply", function (e) {
    e.preventDefault();

    if (!startDate || !endDate) {
        toastr["warning"]("Please select a valid date range", "Warning");
        return;
    }

    datajumlahpasien(startDate, endDate);
    dataaktifitasdokter(startDate, endDate);
});

function datajumlahpasien(startDate, endDate){
    $.ajax({
        url       : url + "index.php/hrd/rekaptindakan/datajumlahpasien",
        data      : {startDate: startDate, endDate: endDate},
        type      : "POST",
        dataType  : "JSON",
        beforeSend: function () {
            Swal.fire({
                title            : 'Processing',
                html             : 'Please wait while the system retrieves the requested data.',
                allowOutsideClick: false,
                allowEscapeKey   : false,
                showConfirmButton: false,
                didOpen          : () => Swal.showLoading()
            });

            $("#resultdatajumlahpasien").empty();
        },
        success: function(response){

            if (response.responCode !== "00") {
                globaldatajumlahpasien = [];
                Swal.fire({
                    icon             : 'warning',
                    title            : 'No Records Found',
                    text             : 'No records are available for the selected period.',
                    showConfirmButton: false,
                    timer            : 2000
                });
                return;
            }

            Swal.close();

            const result = Array.isArray(response.responResult) ? response.responResult : [];
            globaldatajumlahpasien = result;

            let tableresult = "";
            for (var i in result) {
                tableresult += "<tr>";
                tableresult += "<td class='ps-4'>" + (parseInt(i) + 1) + "</td>";
                tableresult += "<td>" + getJenisBadge(result[i].JENIS) + "</td>";
                tableresult += "<td>" + (result[i].TGLMASUK || "") + "</td>";
                tableresult += "<td class='text-end pe-4'>" + (result[i].JML || 0) + "</td>";
                tableresult += "</tr>";
            }

            $("#resultdatajumlahpasien").html(tableresult);
        },
        error: function () {
            globaldatajumlahpasien = [];
            Swal.fire({
                icon: "error",
                title: "Request Failed",
                text: "We were unable to process your request due to a server error. Please try again later. If the problem persists, contact your system administrator.",
                confirmButtonText: "OK"
            });
        }
    });
}

function dataaktifitasdokter(startDate, endDate){
    $.ajax({
        url       : url + "index.php/hrd/rekaptindakan/dataaktifitasdokter",
        data      : {startDate: startDate, endDate: endDate},
        type      : "POST",
        dataType  : "JSON",
        beforeSend: function () {
            Swal.fire({
                title            : 'Processing',
                html             : 'Please wait while the system retrieves the requested data.',
                allowOutsideClick: false,
                allowEscapeKey   : false,
                showConfirmButton: false,
                didOpen          : () => Swal.showLoading()
            });

            $("#resultdataaktifitasdokter").empty();
        },
        success: function(response){

            if (response.responCode !== "00") {
                globaldataaktifitasdokter = [];
                Swal.fire({
                    icon             : 'warning',
                    title            : 'No Records Found',
                    text             : 'No records are available for the selected period.',
                    showConfirmButton: false,
                    timer            : 2000
                });
                return;
            }

            Swal.close();

            const result = Array.isArray(response.responResult) ? response.responResult : [];
            globaldataaktifitasdokter = result;

            let tableresult = "";
            for (var i in result) {
                tableresult += "<tr>";
                tableresult += "<td class='ps-4'>" + (parseInt(i) + 1) + "</td>";
                tableresult += "<td>" + getJenisBadge(result[i].JENIS) + "</td>";
                tableresult += "<td>" + (result[i].NAMAPELAYANAN || "") + "</td>";
                tableresult += "<td class='text-end pe-4'>" + (result[i].TOTAL_QTY || 0) + "</td>";
                tableresult += "</tr>";
            }

            $("#resultdataaktifitasdokter").html(tableresult);

            const table = initDataTable("#dataaktifitasdokter_table", "#searchtable");
        },
        error: function () {
            globaldataaktifitasdokter = [];
            Swal.fire({
                icon: "error",
                title: "Request Failed",
                text: "We were unable to process your request due to a server error. Please try again later. If the problem persists, contact your system administrator.",
                confirmButtonText: "OK"
            });
        }
    });
}