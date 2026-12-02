<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Monbinroh extends MX_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Modelmonbinroh', 'md');
    }

    public function index()
    {
        $data['agama'] = $this->md->get_agama();
        if ($data['agama'] === FALSE) {
            $this->log_database_error('load_agama');
            $data['agama'] = array();
        }
        $data['endpoint'] = site_url('dashboard/monbinroh/datapasien');
        $data['export_endpoint'] = site_url('dashboard/monbinroh/exportexcel');
        $this->template->load('template/dashboard-light-aside', 'v_monbinroh', $data);
    }

    public function datapasien()
    {
        $parsed = $this->read_filters('post');
        if (isset($parsed['error'])) {
            return $this->json_response(array(
                'responCode' => '02',
                'responHead' => 'error',
                'responDesc' => $parsed['error'],
                'responResult' => array()
            ), 400);
        }

        $page = $this->input->post('page', TRUE);
        $pageSize = $this->input->post('page_size', TRUE);
        if ((!is_string($page) && !is_numeric($page)) || (!is_string($pageSize) && !is_numeric($pageSize))) {
            return $this->json_response(array(
                'responCode' => '02',
                'responHead' => 'error',
                'responDesc' => 'Parameter halaman tidak valid.',
                'responResult' => array()
            ), 400);
        }

        $page = max(1, min(100000, (int) $page));
        $allowedPageSizes = array(25, 50, 100);
        $pageSize = (int) $pageSize;
        if (!in_array($pageSize, $allowedPageSizes, TRUE)) {
            $pageSize = 25;
        }

        $offset = ($page - 1) * $pageSize;
        $rows = $this->md->get_dashboard($parsed['filters'], $offset, $pageSize);
        if ($rows === FALSE) {
            $this->log_database_error('datapasien');
            return $this->json_response(array(
                'responCode' => '02',
                'responHead' => 'error',
                'responDesc' => 'Data pasien belum dapat dimuat. Silakan coba kembali beberapa saat lagi.',
                'responResult' => array(),
                'komposisiAgama' => array(),
                'trenBulanan' => array(),
                'total' => 0,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalPages' => 1
            ), 500);
        }
        $pasien = array();
        $komposisi = array();
        $tren = array();
        $total = 0;

        foreach ($rows as $row) {
            switch ($row['TIPE']) {
                case 'DATA':
                    $pasien[] = array(
                        'PASIEN_ID' => $row['PASIEN_ID'],
                        'NO_RM' => $row['NO_RM'],
                        'NAMA_PASIEN' => $row['NAMA_PASIEN'],
                        'AGAMA' => $row['AGAMA'],
                        'TANGGAL_MASUK_TERAKHIR' => $row['TANGGAL_MASUK_TERAKHIR'],
                        'TANGGAL_KELUAR_TERAKHIR' => $row['TANGGAL_KELUAR_TERAKHIR']
                    );
                    break;
                case 'AGAMA':
                    $komposisi[] = array('AGAMA' => $row['AGAMA'], 'JUMLAH' => (int) $row['JUMLAH']);
                    break;
                case 'TREN':
                    $tren[] = array('PERIODE' => $row['PERIODE'], 'JUMLAH' => (int) $row['JUMLAH']);
                    break;
                case 'TOTAL':
                    $total = (int) $row['TOTAL'];
                    break;
            }
        }

        $totalPages = max(1, (int) ceil($total / $pageSize));
        return $this->json_response(array(
            'responCode' => '00',
            'responHead' => 'success',
            'responDesc' => $total === 0 ? 'Tidak ada pasien yang sesuai.' : 'Data ditemukan.',
            'responResult' => $pasien,
            'komposisiAgama' => $komposisi,
            'trenBulanan' => $tren,
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize,
            'totalPages' => $totalPages
        ));
    }

    public function exportexcel()
    {
        $parsed = $this->read_filters('get');
        if (isset($parsed['error'])) {
            show_error($parsed['error'], 400);
            return;
        }

        @set_time_limit(300);
        $rows = $this->md->get_pasien_export($parsed['filters']);
        if ($rows === FALSE) {
            $this->log_database_error('exportexcel');
            show_error('Data pasien belum dapat diekspor. Silakan coba kembali beberapa saat lagi.', 500);
            return;
        }
        if (empty($rows)) {
            show_error('Tidak ada pasien yang sesuai dengan filter untuk diekspor.', 404);
            return;
        }

        $dateFrom = $parsed['filters']['tanggal_mulai'];
        $dateTo = $parsed['filters']['tanggal_sampai'];
        $dateLabel = !$dateFrom && !$dateTo
            ? 'Semua tanggal'
            : ($dateFrom ?: 'Tanpa batas awal') . ' s.d. ' . ($dateTo ?: 'Tanpa batas akhir');
        $agamaLabel = $parsed['filters']['agama'] ?: 'Semua Agama';
        $searchLabel = $parsed['filters']['search'] ?: 'Tidak digunakan';

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' .
            '<?mso-application progid="Excel.Sheet"?>' .
            '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' .
            '<Styles>' .
                '<Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center"/></Style>' .
                '<Style ss:ID="Title"><Font ss:Bold="1" ss:Size="14" ss:Color="#123B58"/></Style>' .
                '<Style ss:ID="Meta"><Font ss:Color="#52616B"/></Style>' .
                '<Style ss:ID="Header"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#187B78" ss:Pattern="Solid"/><Alignment ss:Vertical="Center"/></Style>' .
            '</Styles>' .
            '<Worksheet ss:Name="Daftar Pasien"><Table>' .
                '<Column ss:Width="42"/><Column ss:Width="95"/><Column ss:Width="210"/><Column ss:Width="110"/><Column ss:Width="130"/><Column ss:Width="130"/>' .
                '<Row><Cell ss:StyleID="Title" ss:MergeAcross="5"><Data ss:Type="String">Monitoring Bimbingan Rohani</Data></Cell></Row>' .
                '<Row><Cell ss:StyleID="Meta" ss:MergeAcross="5"><Data ss:Type="String">Periode Tanggal Masuk: ' . $this->xml_escape($dateLabel) . '</Data></Cell></Row>' .
                '<Row><Cell ss:StyleID="Meta" ss:MergeAcross="5"><Data ss:Type="String">Agama: ' . $this->xml_escape($agamaLabel) . '</Data></Cell></Row>' .
                '<Row><Cell ss:StyleID="Meta" ss:MergeAcross="5"><Data ss:Type="String">Pencarian: ' . $this->xml_escape($searchLabel) . '</Data></Cell></Row>' .
                '<Row>';

        foreach (array('No.', 'No. RM', 'Nama pasien', 'Agama', 'Tanggal masuk terakhir', 'Tanggal keluar terakhir') as $column) {
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $this->xml_escape($column) . '</Data></Cell>';
        }
        $xml .= '</Row>';

        foreach ($rows as $index => $row) {
            $xml .= '<Row>';
            foreach (array(
                $index + 1,
                $row['NO_RM'],
                $row['NAMA_PASIEN'],
                $row['AGAMA'],
                $row['TANGGAL_MASUK_TERAKHIR'],
                $row['TANGGAL_KELUAR_TERAKHIR']
            ) as $value) {
                $xml .= '<Cell><Data ss:Type="String">' . $this->xml_escape($value) . '</Data></Cell>';
            }
            $xml .= '</Row>';
        }

        $xml .= '</Table><WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><FreezePanes/><FrozenNoSplit/><SplitHorizontal>5</SplitHorizontal><TopRowBottomPane>5</TopRowBottomPane><ActivePane>2</ActivePane></WorksheetOptions></Worksheet></Workbook>';

        $filename = 'Monitoring_Bimbingan_Rohani_' . date('Ymd_His') . '.xls';
        $this->output->set_content_type('application/vnd.ms-excel', 'utf-8');
        $this->output->set_header('Content-Disposition: attachment; filename="' . $filename . '"');
        $this->output->set_header('Cache-Control: max-age=0');
        $this->output->set_output("\xEF\xBB\xBF" . $xml);
    }

    private function read_filters($source)
    {
        $agama = $this->request_value('agama', $source);
        $tanggalMulai = $this->request_value('tanggal_mulai', $source);
        $tanggalSampai = $this->request_value('tanggal_sampai', $source);
        $search = $this->request_value('search', $source);

        foreach (array($agama, $tanggalMulai, $tanggalSampai, $search) as $value) {
            if ($value !== null && !is_string($value) && !is_numeric($value)) {
                return array('error' => 'Filter tidak valid.');
            }
        }

        $agama = trim((string) $agama);
        $tanggalMulai = trim((string) $tanggalMulai);
        $tanggalSampai = trim((string) $tanggalSampai);
        $search = trim((string) $search);
        $agama = $agama === '' ? null : $agama;
        $tanggalMulai = $tanggalMulai === '' ? null : $tanggalMulai;
        $tanggalSampai = $tanggalSampai === '' ? null : $tanggalSampai;
        $search = $search === '' ? null : $search;

        if (($tanggalMulai !== null && !$this->is_valid_date($tanggalMulai)) ||
            ($tanggalSampai !== null && !$this->is_valid_date($tanggalSampai))) {
            return array('error' => 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD.');
        }
        if ($tanggalMulai !== null && $tanggalSampai !== null && $tanggalMulai > $tanggalSampai) {
            return array('error' => 'Tanggal Dari tidak boleh melewati tanggal S.d.');
        }
        if ($search !== null && strlen($search) > 100) {
            return array('error' => 'Pencarian maksimal 100 karakter.');
        }

        if ($agama !== null) {
            $daftarAgama = $this->md->get_agama();
            if ($daftarAgama === FALSE) {
                return array('error' => 'Data filter agama belum dapat dimuat. Silakan coba kembali.');
            }
            $agamaTersedia = array_map(function ($row) {
                return (string) $row['AGAMA'];
            }, $daftarAgama);
            if (!in_array($agama, $agamaTersedia, TRUE)) {
                return array('error' => 'Filter agama tidak valid.');
            }
        }

        return array('filters' => array(
            'agama' => $agama,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_sampai' => $tanggalSampai,
            'search' => $search
        ));
    }

    private function request_value($key, $source)
    {
        return $source === 'get'
            ? $this->input->get($key, TRUE)
            : $this->input->post($key, TRUE);
    }

    private function is_valid_date($value)
    {
        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $value, $matches)) {
            return FALSE;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }

    private function xml_escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function json_response($payload, $status = 200)
    {
        // Production still runs PHP 5.5, where JSON_INVALID_UTF8_SUBSTITUTE
        // is undefined. Referencing it directly emits an HTML notice before
        // the JSON response and makes jQuery reject otherwise valid data.
        $flags = defined('JSON_UNESCAPED_UNICODE') ? JSON_UNESCAPED_UNICODE : 0;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $flags = $flags | JSON_INVALID_UTF8_SUBSTITUTE;
        }
        $json = json_encode($payload, $flags);

        // Older PHP versions cannot substitute malformed UTF-8 during
        // json_encode. Sanitize string values and retry without leaking data.
        if ($json === FALSE) {
            $json = json_encode($this->sanitize_json_value($payload), $flags);
        }
        if ($json === FALSE) {
            error_log('[Monbinroh] JSON response encoding failed.');
            $json = json_encode(array(
                'responCode' => '99',
                'responHead' => 'error',
                'responDesc' => 'Data tidak dapat disiapkan. Silakan coba kembali.',
                'responResult' => array(),
                'komposisiAgama' => array(),
                'trenBulanan' => array(),
                'total' => 0,
                'page' => 1,
                'pageSize' => 25,
                'totalPages' => 1
            ));
            $status = 500;
        }

        return $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output($json);
    }

    private function sanitize_json_value($value)
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->sanitize_json_value($item);
            }
            return $value;
        }

        if (is_string($value) && function_exists('iconv')) {
            $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
            return $clean === FALSE ? '' : $clean;
        }

        return $value;
    }

    private function log_database_error($operation)
    {
        $error = $this->md->get_last_db_error();
        $code = isset($error['code']) ? preg_replace('/[^A-Za-z0-9_-]/', '', (string) $error['code']) : '';
        $message = isset($error['message']) ? strip_tags((string) $error['message']) : '';
        $message = preg_replace('/[\r\n\t]+/', ' ', $message);
        $message = preg_replace('/\s{2,}/', ' ', $message);
        $message = substr($message, 0, 500);
        error_log('[Monbinroh][' . $operation . '] Oracle error ' . $code . ': ' . $message);
    }
}
