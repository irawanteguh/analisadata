<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Modelmonpasienstunting extends CI_Model
{
    public function get_pasien()
    {
        $query = "
            SELECT
                A.EPISODE_ID AS NOMOR_TRANSAKSI,
                B.INT_PASIEN_ID AS NO_RM,
                B.NAMA AS NAMA_PASIEN,
                B.SEX_ID AS JENIS_KELAMIN,
                TO_CHAR(A.TGL_MASUK, 'YYYY-MM-DD') AS TANGGAL_MASUK_PASIEN,
                TO_CHAR(A.TGL_KELUAR, 'YYYY-MM-DD') AS TANGGAL_KELUAR_PASIEN,
                TO_CHAR(B.TGL_LAHIR, 'YYYY-MM-DD') AS TGL_LAHIR,
                TRUNC(MONTHS_BETWEEN(A.TGL_MASUK, B.TGL_LAHIR) / 12) AS UMUR_TAHUN
            FROM SR01_KEU_EPISODE A
            LEFT JOIN SR01_GEN_PASIEN_MS B
                ON A.PASIEN_ID = B.PASIEN_ID
            WHERE A.AKTIF = '1'
              AND A.JENIS_EPISODE = 'O'
              AND A.POLI_ID = 'POLI0000000051'
              AND A.STATUS_EPISODE = '55'
            ORDER BY A.TGL_MASUK DESC, B.NAMA ASC
        ";

        return $this->db->query($query)->result_array();
    }
}
