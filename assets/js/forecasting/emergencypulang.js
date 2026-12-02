let forecastingEmergencyPulangRequest = null;

$('#selectperiode').on('change', function () {
    forecastingoutpatient();
});

forecastingoutpatient();

function forecastingoutpatient() {
    let selectperiode = $("select[name='selectperiode']").val();

    if (forecastingEmergencyPulangRequest) {
        forecastingEmergencyPulangRequest.abort();
    }

    $('#forecast_loading').removeClass('d-none');

    forecastingEmergencyPulangRequest = $.ajax({
        url      : url + "index.php/forecasting/emergencypulang/forecastingoutpatient",
        type     : "POST",
        dataType : "JSON",
        data     : { selectperiode: selectperiode },

        success: function (response) {

            if (response.responCode !== "00") {
                $('#forecast_mae, #forecast_rmse, #forecast_mape').text('0');
                renderChartArea({
                    chart: { elementId: 'grafikforecastingoutatient', animations: false },
                    data: { categories: [], series: [] },
                    xAxis: { title: 'Periode Pelayanan' },
                    yAxes: [{ title: 'Jumlah Kunjungan', min: 0 }]
                });
                Swal.fire({
                    icon             : 'warning',
                    title            : 'No Records Found',
                    text             : 'No records are available for the selected period.',
                    showConfirmButton: false,
                    timer            : 2000
                });
                return;
            }

            const result = response.responResult || [];

            if (result.length === 0) return;

            const data      = result[0];
            const namaBulan = ["Jan","Feb","Mar","Apr","Mei","Jun","Jul","Agu","Sep","Okt","Nov","Des"];
            const chartData = [];

            for (let i = 1; i <= 12; i++) {

                const idx = String(i).padStart(2, "0");

                chartData.push({
                    periode  : namaBulan[i-1],
                    real     : parseInt(data["REAL_" + idx]) || 0,
                    prediksi : parseInt(data["FORECAST_" + idx]) || 0
                });

            }

            renderChartArea({
                chart: {
                    elementId: 'grafikforecastingoutatient',
                    height: 350,
                    animations: false
                },
                data: {
                    categories: chartData.map(item => item.periode),
                    series: [
                        { name: 'Real', type: 'area', data: chartData.map(item => item.real) },
                        { name: 'Forecast', type: 'area', data: chartData.map(item => item.prediksi) }
                    ]
                },
                xAxis: { title: 'Periode Pelayanan' },
                yAxes: [{ title: 'Jumlah Kunjungan', min: 0, decimals: 0 }],
                series: { showMarkers: false, showDataLabels: false },
                legend: { show: true, position: 'bottom' }
            });


            $("#forecast_mae").html(
                Math.round(parseFloat(data.MAE)).toLocaleString()
            );

            $("#forecast_rmse").html(
                Math.round(parseFloat(data.RMSE)).toLocaleString()
            );

            $("#forecast_mape").html(
                parseFloat(data.MAPE).toFixed(2) + "%"
            );

        },

        complete: function () {
            forecastingEmergencyPulangRequest = null;
            $('#forecast_loading').addClass('d-none');
        },

        error: function (xhr, status) {

            if (status === 'abort') return;

            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Unable to retrieve forecasting data.'
            });

        }

    });

}
