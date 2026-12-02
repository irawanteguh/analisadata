<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Ubah nama class menjadi Jadwaldokter
class Jadwaldokter extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Modeljadwaldokter', 'md');
    }

    public function index() {
        $data = array();
        $this->template->load("template/dashboard-light-aside", "v_jadwal_poster", $data);
    }

   public function get_data_jadwal() {
        error_reporting(0); 

        $startdate     = $this->input->post('startdate');
        $endate        = $this->input->post('endate');
        $jenis_layanan = $this->input->post('jenis_layanan'); 

        if (empty($startdate) || empty($endate)) {
            echo json_encode(['responCode' => '01', 'responDesc' => 'Tanggal awal dan akhir harus diisi!']);
            return;
        }

        $start_db = date('Y-m-d', strtotime($startdate));
        $end_db   = date('Y-m-d', strtotime($endate));

        $raw_data = $this->md->Jadwaldokter($start_db, $end_db, $jenis_layanan);

        if (empty($raw_data)) {
            echo json_encode(['responCode' => '02', 'responDesc' => 'Data jadwal tidak ditemukan.']);
            return;
        }

        // ==========================================
        // 1. LOGIKA PENGELOMPOKAN JAM UNTUK TABEL
        // ==========================================
        $grouped_table = array();

        foreach ($raw_data as $row) {
            $tgl       = date('Y-m-d', strtotime($row->TANGGAL));
            $poli      = $row->NAMA_POLI;
            $NIK       = $row->NIK;
            $dokter    = $row->NAMA;
            $status    = $row->STATUS_LAYANAN;
            $jam_mulai = substr($row->JAM_MULAI, 0, 5);
            $jam_sel   = substr($row->JAM_SELESAI, 0, 5);

            // Membuat Kunci Unik berdasarkan 4 kriteria yang Anda minta
            $key = $tgl . '_' . $poli . '_' . $dokter . '_' . $status;

            if (!isset($grouped_table[$key])) {
                // Jika data belum ada di dalam grup, masukkan sebagai data awal
                $row->JAM_MULAI_STR = $jam_mulai;
                $row->JAM_SELESAI_STR = $jam_sel;
                $grouped_table[$key] = $row;
            } else {
                // Jika sudah ada, cari jam paling kecil (awal) dan jam paling besar (akhir)
                if ($jam_mulai < $grouped_table[$key]->JAM_MULAI_STR) {
                    $grouped_table[$key]->JAM_MULAI_STR = $jam_mulai;
                }
                if ($jam_sel > $grouped_table[$key]->JAM_SELESAI_STR) {
                    $grouped_table[$key]->JAM_SELESAI_STR = $jam_sel;
                }
            }
        }

        // Ubah kembali data yang sudah di-grup menjadi array berurutan
        $final_table_data = array_values($grouped_table);

        


        // ==========================================
        // 2. STRUKTUR ULANG UNTUK POSTER (KHUSUS EKSEKUTIF)
        // ==========================================
        $poster_data = array();
        foreach ($final_table_data as $row) {
            // Filter: HANYA proses data jika status layanannya EKSEKUTIF
            if (strtoupper($row->STATUS_LAYANAN) === 'EKSEKUTIF') {
                $tgl = date('Y-m-d', strtotime($row->TANGGAL)); 
                $bulan_indo = array('01'=>'JANUARI', '02'=>'FEBRUARI', '03'=>'MARET', '04'=>'APRIL','05'=>'MEI', '06'=>'JUNI', '07'=>'JULI', '08'=>'AGUSTUS','09'=>'SEPTEMBER', '10'=>'OKTOBER', '11'=>'NOVEMBER', '12'=>'DESEMBER');
                $tgl_format = date('d', strtotime($tgl)) . ' ' . $bulan_indo[date('m', strtotime($tgl))] . ' ' . date('Y', strtotime($tgl));

                if (!isset($poster_data[$tgl])) {
                    $poster_data[$tgl] = array(
                        'hari' => $row->HARI, 'tanggal_teks' => $tgl_format, 'poli' => array()
                    );
                }
                if (!isset($poster_data[$tgl]['poli'][$row->NAMA_POLI])) {
                    $poster_data[$tgl]['poli'][$row->NAMA_POLI] = array();
                }

                $poster_data[$tgl]['poli'][$row->NAMA_POLI][] = array(
                    'nama_dokter' => $row->NAMA,
                    'jam_mulai'   => $row->JAM_MULAI_STR,
                    'jam_selesai' => $row->JAM_SELESAI_STR
                );
            }
        }

        // Tambahkan pemanggilan model Cuti di sini (di atas echo json_encode)
        $data_cuti = $this->md->JadwalCuti($start_db, $end_db);

        // Kirim hasil akhir ke format JSON beserta token CSRF baru
        echo json_encode([
            'responCode'   => '00', 
            'responResult' => $final_table_data, 
            'posterData'   => $poster_data,
            'cutiResult'   => $data_cuti, // <--- TAMBAHAN UNTUK TABEL CUTI
            'csrf_hash'    => $this->security->get_csrf_hash() // <-- TAMBAHAN
        ]);
    }



    public function export_excel() {
        error_reporting(E_ALL);
        ini_set('display_errors', 1);

        // PASTIKAN MENGGUNAKAN post() SEPERTI INI
       $startdate     = $this->input->post('startdate');
        $endate        = $this->input->post('endate');
        $jenis_layanan = $this->input->post('jenis_layanan');

        if (empty($startdate) || empty($endate)) {
            echo "Tanggal awal dan akhir harus diisi!";
            return;
        }

        $start_db = date('Y-m-d', strtotime($startdate));
        $end_db   = date('Y-m-d', strtotime($endate));

        $raw_data = $this->md->Jadwaldokter($start_db, $end_db, $jenis_layanan);

        $grouped_table = array();
        foreach ($raw_data as $row) {
            $tgl       = date('Y-m-d', strtotime($row->TANGGAL));
            $poli      = $row->NAMA_POLI;
            $NIK       = $row->NIK;
            $dokter    = $row->NAMA;
            $status    = $row->STATUS_LAYANAN;
            $jam_mulai = substr($row->JAM_MULAI, 0, 5);
            $jam_sel   = substr($row->JAM_SELESAI, 0, 5);
            $key = $tgl . '_' . $poli . '_' . $dokter . '_' . $status;

            if (!isset($grouped_table[$key])) {
                $row->JAM_MULAI_STR = $jam_mulai;
                $row->JAM_SELESAI_STR = $jam_sel;
                $grouped_table[$key] = $row;
            } else {
                if ($jam_mulai < $grouped_table[$key]->JAM_MULAI_STR) {
                    $grouped_table[$key]->JAM_MULAI_STR = $jam_mulai;
                }
                if ($jam_sel > $grouped_table[$key]->JAM_SELESAI_STR) {
                    $grouped_table[$key]->JAM_SELESAI_STR = $jam_sel;
                }
            }
        }

        $data['jadwal']    = array_values($grouped_table);
        $data['startdate'] = $startdate;
        $data['endate']    = $endate;
        // <--- TAMBAHAN: Tarik data cuti untuk disisipkan ke Excel
        $data['cuti']      = $this->md->JadwalCuti($start_db, $end_db);
        $jenis_teks = "SEMUA_LAYANAN";
        if($jenis_layanan == 'T') $jenis_teks = "REGULER";
        if($jenis_layanan == 'Y') $jenis_teks = "EKSEKUTIF";
        
        $filename = "Jadwal_Dokter_".$jenis_teks."_".$startdate."_sd_".$endate.".xls";

        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Cache-Control: max-age=0");

        // Load view persis seperti file referensi Anda
        $this->load->view('cetakpdf/v_excel_jadwal', $data); 
    }

}
    

?>