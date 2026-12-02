<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Inventorifarmasi extends CI_Controller {

    public function __construct()
    {
        parent::__construct();

        // Autentikasi dan inisialisasi menu ditangani Routingsystem_hook.

        $this->load->model("ModelInventoriFarmasi", "md");
    }

    // ------------------------------------------------------------------
    // HALAMAN UTAMA
    // ------------------------------------------------------------------
    public function index()
    {
        // Query berat (function SR01_STOK_OBAT) cukup dijalankan SEKALI
        $data['stok_per_depo'] = $this->md->get_stok_per_depo();
        $data['stok_farmasi']  = $this->md->agregat_stok_obat($data['stok_per_depo']);

        // Filter tab 3
        $data['list_gudang'] = $this->md->get_list_gudang();
        $data['list_obat']   = $this->md->get_list_obat();

        $data['smart_insight'] = $this->generate_smart_insight($data['stok_farmasi'], $data['stok_per_depo']);

        // Top 10 untuk chart
        $top_10 = array_slice($data['stok_farmasi'], 0, 10);
        $data['chart_labels'] = json_encode(array_column($top_10, 'NAMA_OBAT'));
        $data['chart_values'] = json_encode(array_column($top_10, 'TOTAL_STOK_KESELURUHAN'));

        $this->template->load("template/dashboard-light-aside", "v_InventoriFarmasi", $data);
    }

    // ------------------------------------------------------------------
    // RINGKASAN OTOMATIS (berbasis aturan, bukan AI)
    // ------------------------------------------------------------------
    private function generate_smart_insight($data_stok, $per_depo)
    {
        if (empty($data_stok)) {
            return "Tidak ada data obat aktif yang terdeteksi di dalam sistem.";
        }

        $total_item = count($data_stok);
        $jml_depo   = count(array_unique(array_column($per_depo, 'LOKASI_ID')));

        $item_nol = 0;
        $item_minus = 0;
        foreach ($data_stok as $row) {
            $s = (float) $row['TOTAL_STOK_KESELURUHAN'];
            if ($s < 0) {
                $item_minus++;
            } elseif ($s == 0) {
                $item_nol++;
            }
        }

        $kombinasi_kosong = 0;
        foreach ($per_depo as $row) {
            if ((float) $row['STOK_AKHIR'] <= 0) {
                $kombinasi_kosong++;
            }
        }

        $narasi  = "Terdapat <b>" . $total_item . " jenis obat aktif</b> yang tersebar di <b>" . $jml_depo . " depo/gudang</b>. ";

        if ($item_nol > 0 || $item_minus > 0) {
            $narasi .= "Secara total seluruh depo, <b class='text-danger'>" . $item_nol . " item</b> bernilai nol";
            $narasi .= " dan <b class='text-danger'>" . $item_minus . " item</b> bernilai minus (indikasi selisih pencatatan). ";
        } else {
            $narasi .= "Tidak ada item yang kosong atau minus jika dihitung total seluruh depo. ";
        }

        $narasi .= "Pada level depo terdapat <b>" . $kombinasi_kosong . " kombinasi obat-depo</b> dengan stok nol atau minus. ";
        $narasi .= "Buka tab Detail Per Depo untuk menelusuri atau tab Pergerakan Stok untuk memeriksa riwayat transaksinya.";

        return $narasi;
    }

    // ------------------------------------------------------------------
    // TAB 3 : PERGERAKAN STOK (dipanggil via AJAX POST)
    // ------------------------------------------------------------------
    public function stokgudang_post()
    {
        $blnthn   = trim((string) $this->input->post('blnthn'));
        $gudangid = trim((string) $this->input->post('gudangid'));
        $obatid   = trim((string) $this->input->post('obatid'));

        // Format harus MMYYYY (sama dengan pengecekan TO_CHAR(SYSDATE,'MMYYYY') di package)
        if (!preg_match('/^(0[1-9]|1[0-2])[0-9]{4}$/', $blnthn)) {
            echo $this->alert('warning', 'Format Bulan &amp; Tahun harus MMYYYY, contoh <b>102026</b> untuk Oktober 2026.');
            return;
        }
        if ($gudangid === '' || $obatid === '') {
            echo $this->alert('warning', 'Gudang / Depo dan Nama Obat wajib dipilih. Package hanya menghitung satu obat pada satu gudang.');
            return;
        }

        try {
            $hasil = $this->md->stokgudang(array(
                'blnthn'   => $blnthn,
                'gudangid' => $gudangid,
                'obatid'   => $obatid,
            ));
        } catch (Exception $e) {
            log_message('error', 'stokgudang_post: ' . $e->getMessage());
            echo $this->alert('danger', 'Gagal menarik data dari Oracle. Detail error tercatat di application/logs.');
            return;
        }

        $rows = $hasil['rows'];
        $rg   = $hasil['ringkasan'];

        if (count($rows) <= 1 && $rg['saldo_awal'] == 0) {
            echo $this->alert('warning', 'Tidak ada pergerakan stok untuk filter tersebut.');
            return;
        }

        $boleh = $this->boleh_lihat_pasien();

        // Kartu ringkasan
        echo '<div class="row g-4 mb-6">';
        echo $this->kartu('Saldo Awal Periode', $rg['saldo_awal'], 'info');
        echo $this->kartu('Total Masuk (termasuk Saldo Awal)', $rg['total_masuk'], 'success', 'kartuTotalMasuk', 'Klik dua kali untuk melihat rincian');
        echo $this->kartu('Total Keluar', $rg['total_keluar'], 'danger');
        echo $this->kartu('Saldo Akhir (Total Masuk - Total Keluar)', $rg['saldo_akhir'], 'primary');
        echo '</div>';

        // Tabel
        echo '<table class="table table-row-bordered table-row-gray-300 align-middle gs-0 gy-3 text-nowrap" id="kt_table_pergerakan">';
        echo '<thead><tr class="fw-bold text-muted bg-light text-center">';
        echo '<th class="ps-4">Tanggal</th><th>No. Referensi</th><th>Kode Obat</th>';
        echo '<th class="text-start">Nama Obat</th><th>Gudang Obat</th><th class="text-end">Harga Satuan</th>';
        echo '<th class="text-success">Qty Masuk</th><th class="text-danger">Qty Keluar</th><th class="text-primary">Qty Sisa</th>';
        echo '<th class="text-start">Keterangan</th><th>No RM Pasien</th><th>Nama User</th>';
        echo '</tr></thead><tbody>';

        foreach ($rows as $r) {
            $ket = $boleh ? $r['keterangan'] : $this->samarkan_keterangan($r['keterangan']);
            $rm  = $boleh ? $r['no_rm'] : ($r['no_rm'] === '' ? '' : '***');

            $kelas_baris = ($r['jenis'] == '1') ? ' bg-light-info' : '';

            echo '<tr class="text-center' . $kelas_baris . '">';
            echo '<td class="ps-4 text-gray-800">' . html_escape($r['tanggal']) . '</td>';

            echo '<td><span class="badge badge-light-dark">' . html_escape($r['no_ref']) . '</span>';
            if ($r['flag'] == '1') {
                echo ' <span class="badge badge-light-warning">Batal Validasi</span>';
            }
            echo '</td>';

            echo '<td class="text-primary fw-bold">' . html_escape($r['kode_obat']) . '</td>';
            echo '<td class="text-start fw-bold text-dark">' . html_escape($r['nama_obat']) . '</td>';
            echo '<td>' . html_escape($r['gudang']) . '</td>';

            echo '<td class="text-end">' . ($r['harga'] === '' ? '-' : number_format((float) $r['harga'], 2, ',', '.')) . '</td>';

            if ($r['qty_masuk'] > 0) {
                echo '<td><span class="text-success fw-bolder">+' . $this->fmt_qty($r['qty_masuk']) . '</span></td>';
            } else {
                echo '<td class="text-muted">0</td>';
            }
            if ($r['qty_keluar'] > 0) {
                echo '<td><span class="text-danger fw-bolder">-' . $this->fmt_qty($r['qty_keluar']) . '</span></td>';
            } else {
                echo '<td class="text-muted">0</td>';
            }

            echo '<td><span class="text-primary fw-bolder fs-5">' . $this->fmt_qty($r['qty_sisa']) . '</span></td>';

            echo '<td class="text-start"><div class="text-truncate text-gray-600" style="max-width:250px;" title="' . html_escape($ket) . '">' . html_escape($ket) . '</div></td>';
            echo '<td>' . html_escape($rm) . '</td>';
            echo '<td><span class="badge badge-light-info">' . html_escape($r['user']) . '</span></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        // Isi popup rincian Total Masuk (disembunyikan, dibuka lewat klik dua kali pada kartu)
        echo $this->detail_masuk_html($rows, $rg['total_masuk'], $boleh, $obatid);
    }

    // ------------------------------------------------------------------
    // AJAX DATA TAB 4 : OBAT TIDAK DIAMBIL
    // ------------------------------------------------------------------
    public function ajax_obat_tidak_diambil()
    {
        @set_time_limit(300);

        $tahun = (int) $this->input->get_post('tahun');
        if ($tahun < 2024 || $tahun > (int) date('Y')) {
            $tahun = (int) date('Y');
        }

        try {
            $data = $this->md->get_obat_tidak_diambil($tahun);
        } catch (Exception $e) {
            log_message('error', 'ajax_obat_tidak_diambil: ' . $e->getMessage());
            return $this->json_tab4(array(
                'status' => false,
                'pesan'  => 'Gagal menarik data dari Oracle. Detail error tercatat di application/logs.',
            ), 500);
        }

        $boleh = $this->boleh_lihat_pasien();

        $grafik_bulan   = array_fill(1, 12, 0);
        $top_poli       = array();
        $total_item     = 0;
        $total_kerugian = 0;
        $resep_unik     = array();
        $poli_unik      = array();
        $baris          = array();

        foreach ($data as $row) {
            $bln = (int) $row['BULAN'];
            if ($bln >= 1 && $bln <= 12) {
                $grafik_bulan[$bln]++;
            }

            $poli = ($row['NAMA_POLI'] !== null && $row['NAMA_POLI'] !== '') ? trim($row['NAMA_POLI']) : 'Tidak Diketahui';
            if (!isset($top_poli[$poli])) {
                $top_poli[$poli] = 0;
            }
            $top_poli[$poli]++;
            $poli_unik[$poli] = true;

            if (!empty($row['TRANS_CO'])) {
                $resep_unik[$row['TRANS_CO']] = true;
            }

            $harga = (float) $row['HARGA_SATUAN'];
            $qty   = ($row['QTY'] === null || $row['QTY'] === '' || (float)$row['QTY'] <= 0) ? 1 : (float) $row['QTY'];

            $total_item++;
            $total_kerugian += $harga * $qty;

            $baris[] = array(
                'NO_RM'        => $boleh ? ($row['NO_RM'] ?: '-') : '***',
                'NAMA_PASIEN'  => $boleh ? ($row['NAMA_PASIEN'] ?: '-') : 'Disamarkan',
                'WAKTU_BUAT'   => $row['WAKTU_BUAT'] ?: '-',
                'WAKTU_ISO'    => $row['WAKTU_ISO'] ?: '',
                'NAMA_POLI'    => $poli,
                'OBAT_ID'      => $row['OBAT_ID'] ?: '-',
                'NAMA_OBAT'    => $row['NAMA_OBAT'] ?: '-',
                'HARGA_SATUAN' => $harga,
                'STATUS_OBAT'  => $row['STATUS_OBAT'] ?: 'TIDAK DIAMBIL',
                'TRANS_CO'     => $row['TRANS_CO'] ?: '-',
            );
        }

        arsort($top_poli);
        $top_poli_10 = array_slice($top_poli, 0, 10, true);

        return $this->json_tab4(array(
            'status'     => true,
            'tahun'      => $tahun,
            'data_table' => $baris,
            'summary'    => array(
                'total_item'     => number_format($total_item, 0, ',', '.'),
                'total_kerugian' => 'Rp ' . number_format($total_kerugian, 0, ',', '.'),
                'total_resep'    => number_format(count($resep_unik), 0, ',', '.'),
                'total_poli'     => number_format(count($poli_unik), 0, ',', '.'),
            ),
            'chart_bulan' => array_values($grafik_bulan),
            'chart_poli'  => array(
                'labels' => array_keys($top_poli_10),
                'values' => array_values($top_poli_10),
            ),
        ));
    }

    // ------------------------------------------------------------------
    // EXPORT EXCEL TAB 4 : OBAT TIDAK DIAMBIL (.XLS SPREADSHEETML)
    // ------------------------------------------------------------------
    public function export_obat_tidak_diambil()
    {
        @set_time_limit(300);
        ini_set('memory_limit', '512M');

        $tahun = (int) $this->input->get_post('tahun');
        if ($tahun < 2024 || $tahun > (int) date('Y')) {
            $tahun = (int) date('Y');
        }

        try {
            $data = $this->md->get_obat_tidak_diambil($tahun);
        } catch (Exception $e) {
            log_message('error', 'export_obat_tidak_diambil: ' . $e->getMessage());
            show_error('Gagal menarik data untuk export: ' . $e->getMessage(), 500);
            return;
        }

        $boleh = $this->boleh_lihat_pasien();

        $headers = array(
            'No. RM',
            'Nama Pasien',
            'Waktu Buat',
            'Poliklinik',
            'Kode Obat',
            'Nama Obat',
            'Harga (Rp)',
            'Status Obat',
            'No. Resep (CO)'
        );

        $rows = array();
        foreach ($data as $row) {
            $no_rm       = $boleh ? ($row['NO_RM'] ?: '-') : '***';
            $nama_pasien = $boleh ? ($row['NAMA_PASIEN'] ?: '-') : 'Disamarkan';
            $poli        = ($row['NAMA_POLI'] !== null && $row['NAMA_POLI'] !== '') ? trim($row['NAMA_POLI']) : 'Tidak Diketahui';
            $harga       = (float) $row['HARGA_SATUAN'];

            $rows[] = array(
                $no_rm,
                $nama_pasien,
                $row['WAKTU_BUAT'] ?: '-',
                $poli,
                $row['OBAT_ID'] ?: '-',
                $row['NAMA_OBAT'] ?: '-',
                $harga,
                $row['STATUS_OBAT'] ?: 'TIDAK DIAMBIL',
                $row['TRANS_CO'] ?: '-'
            );
        }

        // Buat file Excel SpreadsheetML dengan ekstensi .xls.
        $filename = "Monitoring_Obat_Tidak_Diambil_" . $tahun . ".xls";
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<?mso-application progid="Excel.Sheet"?>'
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '
            . 'xmlns:o="urn:schemas-microsoft-com:office:office" '
            . 'xmlns:x="urn:schemas-microsoft-com:office:excel" '
            . 'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
            . '<Styles>'
            . '<Style ss:ID="title"><Font ss:Bold="1" ss:Size="14"/></Style>'
            . '<Style ss:ID="meta"><Font ss:Italic="1" ss:Color="#666666"/></Style>'
            . '<Style ss:ID="header"><Font ss:Bold="1" ss:Color="#FFFFFF"/>'
            . '<Interior ss:Color="#198754" ss:Pattern="Solid"/>'
            . '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>'
            . '<Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>'
            . '<Style ss:ID="currency"><NumberFormat ss:Format="#,##0.00"/></Style>'
            . '</Styles><Worksheet ss:Name="Obat Tidak Diambil"><Table>'
            . '<Column ss:Width="85"/><Column ss:Width="150"/><Column ss:Width="130"/>'
            . '<Column ss:Width="150"/><Column ss:Width="90"/><Column ss:Width="220"/>'
            . '<Column ss:Width="100"/><Column ss:Width="130"/><Column ss:Width="120"/>'
            . '<Row>' . $this->xl('MONITORING OBAT TIDAK DIAMBIL', 'String', 'title') . '</Row>'
            . '<Row>' . $this->xl('Tahun: ' . $tahun, 'String', 'meta') . '</Row>'
            . '<Row>' . $this->xl('Total data: ' . count($rows), 'String', 'meta') . '</Row>'
            . '<Row>';
        foreach ($headers as $header) {
            $xml .= $this->xl($header, 'String', 'header');
        }
        $xml .= '</Row>';

        foreach ($rows as $row) {
            $xml .= '<Row>';
            foreach ($row as $index => $value) {
                $xml .= $this->xl($value, $index === 6 ? 'Number' : 'String', $index === 6 ? 'currency' : '');
            }
            $xml .= '</Row>';
        }
        $xml .= '</Table></Worksheet></Workbook>';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Content-Length: ' . strlen($xml));
        echo $xml;
        exit;
    }

    // ------------------------------------------------------------------
    // HELPER GENERATE NATIVE OPENXML XLSX (ZIP + XMLWRITER)
    // ------------------------------------------------------------------
    private function generate_xlsx_download($filename, $headers, $rows, $meta = array())
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx_exp_');
        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            show_error('Gagal membuat file arsip Excel temporer.', 500);
            return;
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
            '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
            '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheets><sheet name="Obat Tidak Diambil" sheetId="1" r:id="rId1"/></sheets>' .
            '</workbook>');

        // Styles:
        // xf 0: normal
        // xf 1: header table (green background, white bold text, center)
        // xf 2: title (bold 14pt)
        // xf 3: subtitle / meta (italic 10pt)
        // xf 4: data text bordered
        // xf 5: data number currency bordered right
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<fonts count="4">' .
            '<font><name val="Calibri"/><sz val="11"/></font>' .
            '<font><b/><name val="Calibri"/><sz val="11"/><color rgb="FFFFFFFF"/></font>' .
            '<font><b/><name val="Calibri"/><sz val="14"/><color rgb="FF1B5E20"/></font>' .
            '<font><i/><name val="Calibri"/><sz val="10"/><color rgb="FF555555"/></font>' .
            '</fonts>' .
            '<fills count="3">' .
            '<fill><patternFill patternType="none"/></fill>' .
            '<fill><patternFill patternType="gray125"/></fill>' .
            '<fill><patternFill patternType="solid"><fgColor rgb="FF2E7D32"/></patternFill></fill>' .
            '</fills>' .
            '<borders count="2">' .
            '<border><left/><right/><top/><bottom/></border>' .
            '<border>' .
            '<left style="thin"><color rgb="FFD0D0D0"/></left>' .
            '<right style="thin"><color rgb="FFD0D0D0"/></right>' .
            '<top style="thin"><color rgb="FFD0D0D0"/></top>' .
            '<bottom style="thin"><color rgb="FFD0D0D0"/></bottom>' .
            '</border>' .
            '</borders>' .
            '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>' .
            '<cellXfs count="6">' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>' .
            '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' .
            '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" applyFont="1"/>' .
            '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" applyFont="1"/>' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"/>' .
            '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right"/></xf>' .
            '</cellXfs>' .
            '</styleSheet>');

        $sheetFile = tempnam(sys_get_temp_dir(), 'xlsx_ws_');
        $xw = new XMLWriter();
        $xw->openURI($sheetFile);
        $xw->startDocument('1.0', 'UTF-8');
        $xw->startElement('worksheet');
        $xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        // Column widths
        $xw->startElement('cols');
        $widths = array(15, 30, 20, 25, 18, 35, 16, 18, 20);
        foreach ($widths as $idx => $w) {
            $colIdx = $idx + 1;
            $xw->startElement('col');
            $xw->writeAttribute('min', $colIdx);
            $xw->writeAttribute('max', $colIdx);
            $xw->writeAttribute('width', $w);
            $xw->writeAttribute('customWidth', '1');
            $xw->endElement();
        }
        $xw->endElement(); // cols

        $xw->startElement('sheetData');

        $colLetters = array('A','B','C','D','E','F','G','H','I','J','K','L');

        // Row 1: Judul Laporan
        $r = 1;
        $xw->startElement('row');
        $xw->writeAttribute('r', $r);
        $xw->writeAttribute('ht', '24');
        $xw->writeAttribute('customHeight', '1');
        $xw->startElement('c');
        $xw->writeAttribute('r', 'A1');
        $xw->writeAttribute('t', 'inlineStr');
        $xw->writeAttribute('s', '2'); // title style
        $xw->startElement('is');
        $xw->writeElement('t', 'LAPORAN MONITORING OBAT TIDAK DIAMBIL' . (!empty($meta['tahun']) ? ' - TAHUN ' . $meta['tahun'] : ''));
        $xw->endElement();
        $xw->endElement();
        $xw->endElement(); // row 1

        // Row 2: Informasi Periode & Metadata
        $r = 2;
        $xw->startElement('row');
        $xw->writeAttribute('r', $r);
        $xw->startElement('c');
        $xw->writeAttribute('r', 'A2');
        $xw->writeAttribute('t', 'inlineStr');
        $xw->writeAttribute('s', '3'); // subtitle style
        $xw->startElement('is');
        $metaText = 'Tanggal Tarik: ' . ($meta['waktu'] ?? date('d-m-Y H:i:s')) . ' | Total Data: ' . number_format($meta['total'] ?? count($rows), 0, ',', '.') . ' Item';
        $xw->writeElement('t', $metaText);
        $xw->endElement();
        $xw->endElement();
        $xw->endElement(); // row 2

        // Row 4: Header tabel
        $r = 4;
        $headerRow = $r++;
        $xw->startElement('row');
        $xw->writeAttribute('r', $headerRow);
        $xw->writeAttribute('ht', '22');
        $xw->writeAttribute('customHeight', '1');
        foreach ($headers as $idx => $h) {
            $col = $colLetters[$idx] ?? 'A';
            $xw->startElement('c');
            $xw->writeAttribute('r', $col . $headerRow);
            $xw->writeAttribute('t', 'inlineStr');
            $xw->writeAttribute('s', '1'); // header style
            $xw->startElement('is');
            $xw->writeElement('t', $h);
            $xw->endElement();
            $xw->endElement();
        }
        $xw->endElement(); // header row

        // Baris data
        if (empty($rows)) {
            $currentRow = $r++;
            $xw->startElement('row');
            $xw->writeAttribute('r', $currentRow);
            $xw->startElement('c');
            $xw->writeAttribute('r', 'A' . $currentRow);
            $xw->writeAttribute('t', 'inlineStr');
            $xw->writeAttribute('s', '4');
            $xw->startElement('is');
            $xw->writeElement('t', 'Tidak ada data obat tidak diambil pada tahun ini.');
            $xw->endElement();
            $xw->endElement();
            $xw->endElement();
        } else {
            foreach ($rows as $row) {
                $currentRow = $r++;
                $xw->startElement('row');
                $xw->writeAttribute('r', $currentRow);
                foreach ($row as $idx => $val) {
                    $col = $colLetters[$idx] ?? 'A';
                    $xw->startElement('c');
                    $xw->writeAttribute('r', $col . $currentRow);

                    if (is_numeric($val) && !is_string($val)) {
                        $xw->writeAttribute('s', '5'); // style 5: currency number right
                        $xw->writeElement('v', $val);
                    } else {
                        $str = (string) $val;
                        // Pencegahan Formula Injection
                        if (isset($str[0]) && in_array($str[0], array('=', '+', '-', '@', "\t", "\r"), true)) {
                            $str = "'" . $str;
                        }
                        $xw->startElement('c');
                        $xw->writeAttribute('t', 'inlineStr');
                        $xw->writeAttribute('s', '4'); // style 4: data text bordered
                        $xw->startElement('is');
                        $xw->writeElement('t', htmlspecialchars($str, ENT_XML1, 'UTF-8'));
                        $xw->endElement();
                    }
                    $xw->endElement(); // c
                }
                $xw->endElement(); // row
            }
        }

        $xw->endElement(); // sheetData
        $xw->endElement(); // worksheet
        $xw->endDocument();
        $xw->flush();

        $zip->addFile($sheetFile, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetFile);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        header('Content-Length: ' . filesize($tempFile));

        readfile($tempFile);
        @unlink($tempFile);
        exit;
    }


    // Kirim JSON dengan header yang benar
    private function json_tab4($arr, $kode = 200)
    {
        $json = json_encode($arr, JSON_PARTIAL_OUTPUT_ON_ERROR);
        if ($json === false) {
            $kode = 500;
            $json = json_encode(array('status' => false, 'pesan' => 'Gagal membentuk JSON.'));
        }
 
        $this->output
            ->set_status_header($kode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output($json);
    }
    
    // ------------------------------------------------------------------
    // RINCIAN TOTAL MASUK (isi popup)
    // ------------------------------------------------------------------
    private function detail_masuk_html($rows, $total_masuk, $boleh, $obatid)
    {
        $nama_obat = '';
        foreach ($rows as $r) {
            if ($r['nama_obat'] !== '') {
                $nama_obat = $r['nama_obat'];
                break;
            }
        }

        $jumlah = 0;
        $isi = '';
        foreach ($rows as $r) {
            if ($r['qty_masuk'] <= 0) {
                continue;
            }
            $jumlah++;

            $ket   = $boleh ? $r['keterangan'] : $this->samarkan_keterangan($r['keterangan']);
            $kode  = ($r['kode_obat'] !== '') ? $r['kode_obat'] : $obatid;
            $namao = ($r['nama_obat'] !== '') ? $r['nama_obat'] : $nama_obat;
            $harga = ($r['harga'] === '') ? '-' : number_format((float) $r['harga'], 2, ',', '.');

            $isi .= '<tr>'
                . '<td class="text-nowrap">' . html_escape($r['tanggal']) . '</td>'
                . '<td class="text-nowrap">' . html_escape($r['no_ref']) . '</td>'
                . '<td class="text-nowrap">' . html_escape($kode) . '</td>'
                . '<td>' . html_escape($namao) . '</td>'
                . '<td>' . html_escape($r['gudang']) . '</td>'
                . '<td class="text-end fw-bolder text-success text-nowrap">' . $this->fmt_qty($r['qty_masuk']) . '</td>'
                . '<td style="min-width:260px;">' . html_escape($ket) . '</td>'
                . '<td class="text-end text-nowrap">' . $harga . '</td>'
                . '</tr>';
        }

        $h  = '<div id="detailMasukTemplate" class="d-none">';
        $h .= '<div class="mb-3 fw-bold text-gray-700">' . $jumlah . ' baris dengan Qty Masuk</div>';
        $h .= '<div style="max-height:60vh; overflow:auto;">';
        $h .= '<table class="table table-row-bordered table-row-gray-300 align-middle gs-0 gy-2 fs-7 text-start">';
        $h .= '<thead style="position:sticky; top:0; background:#fff; z-index:1;"><tr class="fw-bold text-muted bg-light">'
            . '<th>Tanggal</th><th>No. Referensi</th><th>Kode Obat</th><th>Nama Obat</th><th>Gudang Obat</th>'
            . '<th class="text-end">Qty Masuk</th><th>Keterangan</th><th class="text-end">Harga Satuan</th>'
            . '</tr></thead><tbody>' . $isi . '</tbody>';
        $h .= '<tfoot><tr class="fw-bolder border-top">'
            . '<td colspan="5" class="text-end">Total Masuk</td>'
            . '<td class="text-end text-success">' . $this->fmt_qty($total_masuk) . '</td>'
            . '<td colspan="2"></td></tr></tfoot>';
        $h .= '</table></div></div>';

        return $h;
    }

    // ------------------------------------------------------------------
    // HAK AKSES DATA PASIEN
    // TODO: sambungkan dengan hak akses user di rootsystem / session
    // ------------------------------------------------------------------
    private function boleh_lihat_pasien()
    {
        return true;
    }

    private function samarkan_keterangan($teks)
    {
        return preg_replace('/ A\/N .*$/', ' (data pasien disamarkan)', (string) $teks);
    }

    // ------------------------------------------------------------------
    // HELPER TAMPILAN
    // ------------------------------------------------------------------
    private function fmt_qty($n)
    {
        $n = (float) $n;
        return (floor($n) == $n) ? number_format($n, 0, ',', '.') : number_format($n, 2, ',', '.');
    }

    private function alert($tipe, $pesan)
    {
        return '<div class="alert alert-' . $tipe . ' text-center mt-5">' . $pesan . '</div>';
    }

    private function kartu($label, $nilai, $tipe, $id = '', $hint = '')
    {
        $attr = '';
        if ($id !== '') {
            $attr = ' id="' . $id . '" title="' . html_escape($hint) . '" style="cursor:pointer; user-select:none;"';
        }
        $sub = ($hint !== '') ? '<div class="fs-8 text-muted mt-1">' . html_escape($hint) . '</div>' : '';

        return '<div class="col-md-3"><div' . $attr . ' class="border border-dashed border-' . $tipe . ' rounded p-4 text-center bg-light-' . $tipe . '">'
             . '<div class="fs-7 fw-bold text-gray-600">' . $label . '</div>'
             . '<div class="fs-2 fw-bolder text-' . $tipe . '">' . $this->fmt_qty($nilai) . '</div>'
             . $sub
             . '</div></div>';
    }

    // ------------------------------------------------------------------
    // EXPORT EXCEL TAB 3 : PERGERAKAN STOK (dipanggil via GET)
    // Format SpreadsheetML (.xls): angka tersimpan sebagai angka sungguhan,
    // tidak bergantung pada pengaturan desimal/regional Excel.
    // ------------------------------------------------------------------
    public function export_pergerakan()
    {
        $blnthn   = trim((string) $this->input->get('blnthn'));
        $gudangid = trim((string) $this->input->get('gudangid'));
        $obatid   = trim((string) $this->input->get('obatid'));
        $token    = preg_replace('/[^0-9A-Za-z]/', '', (string) $this->input->get('token'));

        if (!preg_match('/^(0[1-9]|1[0-2])[0-9]{4}$/', $blnthn) || $gudangid === '' || $obatid === '') {
            show_error('Parameter export tidak lengkap atau format bulan salah (harus MMYYYY).', 400);
        }

        @set_time_limit(300);

        try {
            $hasil = $this->md->stokgudang(array(
                'blnthn'   => $blnthn,
                'gudangid' => $gudangid,
                'obatid'   => $obatid,
            ));
        } catch (Exception $e) {
            log_message('error', 'export_pergerakan: ' . $e->getMessage());
            show_error('Gagal menarik data dari Oracle. Detail error tercatat di application/logs.', 500);
        }

        $rows  = $hasil['rows'];
        $rg    = $hasil['ringkasan'];
        $boleh = $this->boleh_lihat_pasien();

        // Jejak audit (butuh log_threshold >= 3 di config.php agar level info tercatat)
        log_message('info', 'EXPORT pergerakan stok | obat=' . $obatid . ' | gudang=' . $gudangid
            . ' | periode=' . $blnthn . ' | ip=' . $this->input->ip_address());

        // Nama obat & gudang diambil dari baris yang terisi
        $nama_obat = '';
        $nama_gudang = '';
        foreach ($rows as $r) {
            if ($nama_obat === ''   && $r['nama_obat'] !== '') { $nama_obat = $r['nama_obat']; }
            if ($nama_gudang === '' && $r['gudang'] !== '')    { $nama_gudang = $r['gudang']; }
        }

        $bulan = array('01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni',
                       '07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember');
        $periode = $bulan[substr($blnthn, 0, 2)] . ' ' . substr($blnthn, 2, 4);

        $nama_file = 'Pergerakan_Stok_'
            . trim(preg_replace('/[^A-Za-z0-9]+/', '_', $nama_obat !== '' ? $nama_obat : $obatid), '_')
            . '_' . $blnthn . '.xls';

        // ---------- susun isi file ----------
        $kolom = array(
            array('No', 35), array('Tanggal', 120), array('No. Referensi', 130), array('Status', 90),
            array('Kode Obat', 80), array('Nama Obat', 200), array('Gudang Obat', 150), array('Harga Satuan', 90),
            array('Qty Masuk', 70), array('Qty Keluar', 70), array('Qty Sisa', 70),
            array('Keterangan', 420), array('No RM Pasien', 90), array('Nama User', 130),
            array('Saldo Awal', 70), array('Beli / Terima / Masuk', 100), array('Jual / Beri / Keluar', 100),
            array('Retur Beli', 70), array('Retur Jual', 70), array('Produksi Masuk', 90),
            array('Produksi Keluar', 90), array('Adjust', 60),
        );

        $x  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $x .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $x .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
            . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
            . ' xmlns:x="urn:schemas-microsoft-com:office:excel"'
            . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n";

        $x .= '<Styles>'
            . '<Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center"/></Style>'
            . '<Style ss:ID="judul"><Font ss:Bold="1" ss:Size="14"/></Style>'
            . '<Style ss:ID="label"><Font ss:Bold="1"/></Style>'
            . '<Style ss:ID="head"><Font ss:Bold="1"/><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>'
            .   '<Interior ss:Color="#D9E1F2" ss:Pattern="Solid"/>'
            .   '<Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>'
            .   '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>'
            .   '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>'
            .   '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>'
            . '<Style ss:ID="harga"><NumberFormat ss:Format="#,##0.00"/></Style>'
            . '<Style ss:ID="saldo"><Interior ss:Color="#DDEBF7" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="saldoharga"><Interior ss:Color="#DDEBF7" ss:Pattern="Solid"/><NumberFormat ss:Format="#,##0.00"/></Style>'
            . '<Style ss:ID="batal"><Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="batalharga"><Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/><NumberFormat ss:Format="#,##0.00"/></Style>'
            . '</Styles>' . "\n";

        $x .= '<Worksheet ss:Name="Pergerakan Stok"><Table>';
        foreach ($kolom as $k) {
            $x .= '<Column ss:Width="' . $k[1] . '"/>';
        }

        // Judul & ringkasan (baris 1-7), header di baris 8
        $x .= '<Row>' . $this->xl('LAPORAN PERGERAKAN STOK OBAT', 'String', 'judul') . '</Row>';
        $x .= '<Row>' . $this->xl('Periode', 'String', 'label') . $this->xl($periode) . '</Row>';
        $x .= '<Row>' . $this->xl('Gudang', 'String', 'label') . $this->xl($nama_gudang !== '' ? $nama_gudang : $gudangid) . '</Row>';
        $x .= '<Row>' . $this->xl('Obat', 'String', 'label') . $this->xl(($nama_obat !== '' ? $nama_obat . ' ' : '') . '(' . $obatid . ')') . '</Row>';
        $x .= '<Row>'
            . $this->xl('Saldo Awal', 'String', 'label') . $this->xl($rg['saldo_awal'], 'Number')
            . $this->xl('Total Masuk (termasuk Saldo Awal)', 'String', 'label') . $this->xl($rg['total_masuk'], 'Number')
            . $this->xl('Total Keluar', 'String', 'label') . $this->xl($rg['total_keluar'], 'Number')
            . $this->xl('Saldo Akhir', 'String', 'label') . $this->xl($rg['saldo_akhir'], 'Number')
            . '</Row>';
        $x .= '<Row>' . $this->xl('Diekspor pada', 'String', 'label') . $this->xl(date('d.m.Y H:i:s')) . '</Row>';
        $x .= '<Row/>';

        $x .= '<Row ss:Height="32">';
        foreach ($kolom as $k) {
            $x .= $this->xl($k[0], 'String', 'head');
        }
        $x .= '</Row>';

        $no = 0;
        foreach ($rows as $r) {
            $no++;

            if ($r['jenis'] == '1') {
                $status = 'Saldo Awal';
                $sty = 'saldo';  $sty_h = 'saldoharga';
            } elseif ($r['flag'] == '1') {
                $status = 'Batal Validasi';
                $sty = 'batal';  $sty_h = 'batalharga';
            } else {
                $status = '';
                $sty = '';       $sty_h = 'harga';
            }

            $ket = $boleh ? $r['keterangan'] : $this->samarkan_keterangan($r['keterangan']);
            $rm  = $boleh ? $r['no_rm'] : ($r['no_rm'] === '' ? '' : '***');

            $kode  = ($r['kode_obat'] !== '') ? $r['kode_obat'] : $obatid;
            $namao = ($r['nama_obat'] !== '') ? $r['nama_obat'] : $nama_obat;

            $x .= '<Row>'
                . $this->xl($no, 'Number', $sty)
                . $this->xl($r['tanggal'], 'String', $sty)
                . $this->xl($r['no_ref'], 'String', $sty)
                . $this->xl($status, 'String', $sty)
                . $this->xl($kode, 'String', $sty)
                . $this->xl($namao, 'String', $sty)
                . $this->xl($r['gudang'], 'String', $sty)
                . $this->xl($r['harga'], 'Number', $sty_h)
                . $this->xl($r['qty_masuk'], 'Number', $sty)
                . $this->xl($r['qty_keluar'], 'Number', $sty)
                . $this->xl($r['qty_sisa'], 'Number', $sty)
                . $this->xl($ket, 'String', $sty)
                . $this->xl($rm, 'String', $sty)
                . $this->xl($r['user'], 'String', $sty)
                . $this->xl($r['salwal'], 'Number', $sty)
                . $this->xl($r['mutbl'], 'Number', $sty)
                . $this->xl($r['mutjl'], 'Number', $sty)
                . $this->xl($r['retbl'], 'Number', $sty)
                . $this->xl($r['retjl'], 'Number', $sty)
                . $this->xl($r['promsk'], 'Number', $sty)
                . $this->xl($r['proklr'], 'Number', $sty)
                . $this->xl($r['adjust'], 'Number', $sty)
                . '</Row>';
        }

        $x .= '</Table>';
        $x .= '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">'
            . '<FreezePanes/><FrozenNoSplit/><SplitHorizontal>8</SplitHorizontal>'
            . '<TopRowBottomPane>8</TopRowBottomPane><ActivePane>2</ActivePane></WorksheetOptions>';
        $x .= '</Worksheet></Workbook>';

        // ---------- kirim file ----------
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        // Cookie penanda "file sudah mulai diunduh" -> dipakai JS untuk menutup popup loading
        if ($token !== '') {
            setcookie('dl_token', $token, time() + 300, '/');
        }

        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nama_file . '"');
        header('Cache-Control: max-age=0');
        header('Content-Length: ' . strlen($x));

        echo $x;
        exit;
    }

    // Sel SpreadsheetML (angka valid -> Number, selain itu String yang sudah di-escape)
    private function xl($nilai, $tipe = 'String', $style = '')
    {
        if ($tipe === 'Number' && !is_numeric($nilai)) {
            $tipe = 'String';
            $nilai = '';
        }

        if ($tipe === 'String') {
            $nilai = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $nilai);
            $nilai = htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
        }

        $s = ($style !== '') ? ' ss:StyleID="' . $style . '"' : '';
        return '<Cell' . $s . '><Data ss:Type="' . $tipe . '">' . $nilai . '</Data></Cell>';
    }

    // ------------------------------------------------------------------
    // EXPORT EXCEL
    // ------------------------------------------------------------------
    public function export_excel()
    {
        // Setelah debugging selesai, kembalikan ke error_reporting(0)
        // agar notice PHP tidak ikut masuk ke file .xls
        error_reporting(E_ALL);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $data['stok_farmasi'] = $this->md->get_stok_obat();

        $filename = "Laporan_Inventori_Farmasi_" . date('dmY') . "_" . date('His') . ".xls";

        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Cache-Control: max-age=0");

        // Pastikan path view ini benar (lihat catatan di penjelasan)
        $this->load->view('v_excel_inventorifarmasi', $data);
    }
}
?>