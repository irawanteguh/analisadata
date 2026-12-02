let today               = new Date().toLocaleDateString('en-CA');  // format YYYY-MM-DD
let startDate           = today;
let endDate             = today;
let globaldatakunjungan = [];
let datakunjunganRequestId = 0;
let activeDatakunjunganRequest = null;

function getStatusPengembalianBerkas(item) {
    if (!item.TGLKEMBALI || item.SELISIHHARI === null || item.SELISIHHARI === undefined || item.SELISIHHARI === "") {
        return "Belum Dikembalikan";
    }

    return Number(item.SELISIHHARI) > 2 ? "Tidak Tepat Waktu" : "Tepat Waktu";
}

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

    datakunjungan(startDate, endDate);
});

$("#btndownloaddataberkas_table").on("click", function (e) {
    e.preventDefault();

    if (!Array.isArray(globaldatakunjungan) || globaldatakunjungan.length === 0) {
        toastr["warning"]("Tidak ada data untuk diekspor", "Warning");
        return;
    }

    exportToExcel(
        globaldatakunjungan,
        "Berkas Pasien",
        "Berkas_Pasien.xlsx",
        {
            formatter: (item, index) => ({
                "No": index + 1,
                "MR Pasien": item.MRPASIEN || "",
                "Nama Pasien": item.NAMAPASIEN || "",
                "Tanggal Masuk": item.TGLMASUK || "",
                "Tanggal Keluar": item.TGLKELUAR || "",
                "Ruang": item.RUANGRWT_ID || "",
                "Provider": item.PROVIDER || "",
                "Nama Dokter": item.NAMADOKTER || "",
                "Cara Pulang": item.CARAPULANG || "",
                "Tanggal Kembali": item.TGLKEMBALI || "",
                "Selisih Hari": item.SELISIHHARI ?? "",
                "Status": getStatusPengembalianBerkas(item)
            })
        }
    );

});

function datakunjungan(startDate,endDate){
    const requestId = ++datakunjunganRequestId;
    let processingDialogOpen = false;

    if (activeDatakunjunganRequest && activeDatakunjunganRequest.readyState !== 4) {
        activeDatakunjunganRequest.abort();
    }

    activeDatakunjunganRequest = $.ajax({
        url       : url+"index.php/rekammedis/berkas/datakunjungan",
        data      : {startdate:startDate,endate:endDate},
        method    : "POST",
        dataType  : "JSON",
        beforeSend: function () {
            processingDialogOpen = true;
            Swal.fire({
                title            : 'Processing',
                html             : 'Please wait while the system retrieves the requested data.',
                allowOutsideClick: false,
                allowEscapeKey   : false,
                showConfirmButton: false,
                didOpen          : () => Swal.showLoading()
            });

        },
        success:function(response){
            if (requestId !== datakunjunganRequestId) return;

            try {
            if (!response || response.responCode !== "00") {
                globaldatakunjungan = [];
                $("#jmlpasien, #jmltidaktepatwaktu, #jmltepatwaktu").text("0");
                if ($.fn.DataTable.isDataTable("#databerkas_table")) {
                    $("#databerkas_table").DataTable().clear().destroy();
                }
                $("#resultdataberkas").empty();
                initDataTable("#databerkas_table", "#searchtable");
                if (processingDialogOpen) {
                    Swal.close();
                    processingDialogOpen = false;
                }
                Swal.fire({
                    icon             : 'warning',
                    title            : 'No Records Found',
                    text             : 'No records are available for the selected period.',
                    showConfirmButton: false,
                    timer            : 2000
                });
                return;
            }

            const result = Array.isArray(response.responResult) ? response.responResult : [];
            globaldatakunjungan = result;

            if (result.length === 0) {
                $("#jmlpasien, #jmltidaktepatwaktu, #jmltepatwaktu").text("0");
                if ($.fn.DataTable.isDataTable("#databerkas_table")) {
                    $("#databerkas_table").DataTable().clear().destroy();
                }
                $("#resultdataberkas").empty();
                initDataTable("#databerkas_table", "#searchtable");
                if (processingDialogOpen) {
                    Swal.close();
                    processingDialogOpen = false;
                }
                Swal.fire({
                    icon             : 'warning',
                    title            : 'No Records Found',
                    text             : 'No records are available for the selected period.',
                    showConfirmButton: false,
                    timer            : 2000
                });
                return;
            }

            let jmlpasien          = result.length;
            let jmltidaktepatwaktu = result.filter(x => parseFloat(x.SELISIHHARI) > 2).length;
            let jmltepatwaktu      = result.filter(x => parseFloat(x.SELISIHHARI) <= 2).length;
            let persentidak        = jmlpasien > 0 ? ((jmltidaktepatwaktu / jmlpasien) * 100).toFixed(2) : 0;
            let persentepat        = jmlpasien > 0 ? ((jmltepatwaktu / jmlpasien) * 100).toFixed(2) : 0;

            $("#jmlpasien").text(jmlpasien);
            $("#jmltidaktepatwaktu").text(jmltidaktepatwaktu + " (" + persentidak + "%)");
            $("#jmltepatwaktu").text(jmltepatwaktu + " (" + persentepat + "%)");

            let tableresult = "";
            for (var i in result) {
                const statusPengembalian = getStatusPengembalianBerkas(result[i]);
                const statusClass = statusPengembalian === "Tidak Tepat Waktu"
                    ? "bg-danger"
                    : (statusPengembalian === "Tepat Waktu" ? "bg-success" : "bg-warning text-dark");

                tableresult += "<tr>";
                tableresult += "<td class='ps-4'>" + (parseInt(i)+1) + "</td>";
                tableresult +="<td class='ps-4'>"+result[i].MRPASIEN+"</td>";
                tableresult +="<td>"+result[i].NAMAPASIEN+"</td>";
                tableresult +="<td class='text-center'>"+result[i].TGLMASUK+"</td>";
                tableresult +="<td class='text-center'>"+result[i].TGLKELUAR+"</td>";
                tableresult +="<td>"+result[i].RUANGRWT_ID+"</td>";
                tableresult +="<td>"+result[i].PROVIDER+"</td>";
                tableresult +="<td>"+result[i].NAMADOKTER+"</td>";
                tableresult +="<td>"+result[i].CARAPULANG+"</td>";
                tableresult +="<td><div>"+(result[i].TGLKEMBALI || "")+"</div><div>"+(result[i].SELISIHHARI ? result[i].SELISIHHARI + " Hari" : "")+"</div></td>";
                tableresult += "<td class='pe-4 text-end'><span class='badge " + statusClass + "'>" + statusPengembalian + "</span></td>";
                tableresult += "</tr>";
            }

            $("#resultdataberkas").html(tableresult);

            initDataTable("#databerkas_table","#searchtable");
            if (processingDialogOpen) {
                Swal.close();
                processingDialogOpen = false;
            }
            } catch (renderError) {
                if (processingDialogOpen) {
                    Swal.close();
                    processingDialogOpen = false;
                }
                console.error("Gagal merender data Pengembalian Berkas:", renderError);
                Swal.fire({
                    icon: "error",
                    title: "Display Failed",
                    text: "Data diterima, tetapi gagal ditampilkan. Silakan coba lagi.",
                    confirmButtonText: "OK"
                });
            }
        },
        complete: function () {
            if (requestId === datakunjunganRequestId && processingDialogOpen) {
                Swal.close();
            }
        },
        error: function (xhr, status, error) {
            if (requestId !== datakunjunganRequestId || status === "abort") return;
            if (processingDialogOpen) {
                Swal.close();
                processingDialogOpen = false;
            }
            console.error("Gagal memuat data Pengembalian Berkas:", status, error, xhr.responseText);
            Swal.fire({
                icon: "error",
                title: "Request Failed",
                text: "We were unable to process your request due to a server error. Please try again later. If the problem persists, contact your system administrator.",
                confirmButtonText: "OK"
            });
        }
    });
    return false;
};
