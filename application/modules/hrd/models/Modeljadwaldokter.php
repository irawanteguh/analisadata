<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Modeljadwaldokter extends CI_Model {
    
    public function Jadwaldokter($start_date, $end_date, $jenis_layanan) {
        // Inisialisasi string filter tambahan dan array parameter
        $sql_filter = "";
        $params = array();

        // Cek jika filter spesifik dipilih ('T' = Reguler, 'Y' = Eksekutif)
        if ($jenis_layanan == 'T' || $jenis_layanan == 'Y') {
            // $sql_filter = " AND A.IS_EXE = ? ";
            $sql_filter = " AND B.IS_EXE = ? ";
            $params[] = $jenis_layanan; // Masukkan parameter IS_EXE ke urutan pertama
        }

        // Masukkan parameter tanggal ke urutan berikutnya
        $params[] = $start_date;
        $params[] = $end_date;

        $query = "SELECT 
                A.POLI_ID,
                D.KETERANGAN AS NAMA_POLI,
                A.DOKTER_ID,
                NVL(E.NIK, '-') AS NIK,  /* <-- PERUBAHAN DI SINI */
                C.NAMA,
                A.TANGGAL, 
                A.JENIS AS JENISPRAKTEK, 
                CASE 
                    WHEN B.IS_EXE = 'T' THEN 'REGULER/BPJS'
                    WHEN B.IS_EXE = 'Y' THEN 'EKSEKUTIF'
                    ELSE B.IS_EXE 
                END AS STATUS_LAYANAN,
                CASE 
                    WHEN B.HARI_ID = '2' THEN 'SENIN'
                    WHEN B.HARI_ID = '3' THEN 'SELASA'
                    WHEN B.HARI_ID = '4' THEN 'RABU'
                    WHEN B.HARI_ID = '5' THEN 'KAMIS'
                    WHEN B.HARI_ID = '6' THEN 'JUMAT'
                    WHEN B.HARI_ID = '7' THEN 'SABTU'
                    ELSE B.HARI_ID 
                END AS HARI,
                B.JAM_MULAI,
                B.JAM_SELESAI
                
            FROM SR01_MED_DOKTER_OFF A 
            -- TAMBAHKAN KONDISI PENCOCOKAN HARI DI BAWAH INI:
            LEFT JOIN SR01_JADWAL_ANTRIAN B 
                   ON B.POLI_ID = A.POLI_ID 
                  AND B.DOKTER_ID = A.DOKTER_ID
                  AND B.HARI_ID = TO_CHAR(A.TANGGAL, 'D')
                  
            LEFT JOIN WEB_CO_DOKTER_MS C ON C.DOKTER_ID = B.DOKTER_ID
            LEFT JOIN SR01_MED_POLI_MS D ON D.POLI_ID = B.POLI_ID
            LEFT JOIN SR01_GEN_USER_DATA E ON E.DOKTER_ID = C.DOKTER_ID
            WHERE A.JENIS = '1' AND A.AKTIF = '1'
            AND B.AKTIF = '1' AND C.AKTIF = '1' AND D.AKTIF = '1' AND E.AKTIF = '1'"
             
            . $sql_filter . "
            AND A.TANGGAL >= TO_DATE(?, 'YYYY-MM-DD') 
            AND A.TANGGAL < TO_DATE(?, 'YYYY-MM-DD')
            ORDER BY A.TANGGAL ASC";
        
        $recordset = $this->db->query($query, $params);
        // TAMBAHKAN BLOK PENGECEKAN INI
        if (!$recordset) {
            // Jika query gagal/error, kembalikan array kosong agar halaman tidak crash
            return array(); 
        }

        return $recordset->result();
   
    } 

    public function JadwalCuti($start_date, $end_date) {
        // Query dibungkus subquery agar bisa di-filter berdasarkan tanggal start & end
        $query = "SELECT * FROM (
            SELECT 
                C.NIK,
                E.NAMA,
                C.TANGGAL_MULAI_CUTI,
                MAX(C.TANGGAL_SELESAI_CUTI) AS TANGGAL_SELESAI_CUTI,
                (MAX(C.TANGGAL_SELESAI_CUTI) - C.TANGGAL_MULAI_CUTI) + 1 AS JUMLAH_HARI
            FROM (
                SELECT 
                    A.NIK,
                    TRUNC(A.TGL_MULAI) AS TANGGAL_MULAI_CUTI, 
                    TRUNC(A.TGL_AKHIR) AS TANGGAL_SELESAI_CUTI
                FROM HRD_CUTI_TRANSAKSI_HD A
                WHERE A.STATUS = '5' AND A.AKTIF = '1'
                
                UNION 
                
                SELECT 
                    Z.NIK,                  
                    TRUNC(Z.TANGGAL),              
                    TRUNC(Z.TANGGAL)               
                FROM HRD_CUTI_TRANSAKSI_DT Z
                WHERE Z.AKTIF = '1'
            ) C
            LEFT JOIN SR01_GEN_USER_DATA D ON C.NIK = D.NIK
            LEFT JOIN WEB_CO_DOKTER_MS E ON E.DOKTER_ID = D.DOKTER_ID
            WHERE E.NAMA IS NOT NULL
            GROUP BY 
                C.NIK,
                E.NAMA,
                C.TANGGAL_MULAI_CUTI
        ) RESULT_CUTI
        WHERE TANGGAL_SELESAI_CUTI >= TO_DATE(?, 'YYYY-MM-DD') 
          AND TANGGAL_MULAI_CUTI <= TO_DATE(?, 'YYYY-MM-DD')
        ORDER BY TANGGAL_MULAI_CUTI ASC";

        $recordset = $this->db->query($query, array($start_date, $end_date));
        
        if (!$recordset) { return array(); }
        return $recordset->result();
    }
}
?>