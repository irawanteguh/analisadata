<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Modelberkas extends CI_Model {

    public function datakunjungan($startdate, $endate) {
        $query = "
            SELECT 
                X.*,
                SR01_HITUNG_UMURDLMHARI(
                    TO_DATE(X.TGLKELUAR, 'DD.MM.YYYY'), 
                    TO_DATE(X.TGLKEMBALI, 'DD.MM.YYYY')
                ) AS SELISIHHARI
            FROM (
                SELECT 
                    A.PASIEN_ID, 
                    A.EPISODE_ID, 
                    A.JENIS_EPISODE,
                    A.RUANGRWT_ID, 
                    TO_CHAR(A.TGL_MASUK, 'DD.MM.YYYY') AS TGLMASUK, 
                    TO_CHAR(COALESCE(A.TGL_KELUAR, KMR.TGL_KELUAR_KMR), 'DD.MM.YYYY') AS TGLKELUAR, 
                    (SELECT INT_PASIEN_ID FROM SR01_GEN_PASIEN_MS WHERE LOKASI_ID='001' AND AKTIF='1' AND PASIEN_ID=A.PASIEN_ID) AS MRPASIEN,
                    SR01_GET_SUFFIX(A.PASIEN_ID) AS NAMAPASIEN,
                    (SELECT NAMA FROM SR01_KEU_REKANAN_MS WHERE LOKASI_ID='001' AND AKTIF='1' AND REKANAN_ID=A.REKANAN_ID) AS PROVIDER,
                    (SELECT NAMA FROM SR01_MED_DOKTER_MS WHERE LOKASI_ID='001' AND AKTIF='1' AND DOKTER_ID=A.DOKTER_ID) AS NAMADOKTER,
                    (SELECT KETERANGAN FROM SR01_MED_MSKKLR_MS WHERE LOKASI_ID='001' AND AKTIF='1' AND KATEGORI_ID='MP' AND MSKKLR_ID=A.PULANG_ID) AS CARAPULANG,
                    (SELECT TO_CHAR(TGL_DISTRIBUSI, 'DD.MM.YYYY') 
                     FROM SR01_RM_TRACER_BERKAS 
                     WHERE LOKASI_ID='001' AND AKTIF='1' AND STATUS='I' 
                       AND PASIEN_ID=A.PASIEN_ID AND EPISODE_ID=A.EPISODE_ID 
                     ORDER BY CREATED_DATE DESC FETCH FIRST 1 ROW ONLY) AS TGLKEMBALI,
                    A.TGL_KELUAR AS TGL_KELUAR_EPISODE,
                    KMR.TGL_KELUAR_KMR AS TGL_KELUAR_KAMAR,
                    A.STATUS_EPISODE
                FROM SR01_KEU_EPISODE A
                LEFT JOIN (
                    SELECT 
                        LOKASI_ID, 
                        EPISODE_ID, 
                        PASIEN_ID, 
                        MAX(TGL_KELUAR) AS TGL_KELUAR_KMR
                    FROM SR01_KEU_TRANSKMR_IT
                    WHERE LOKASI_ID = '001'
                      AND AKTIF = '1'
                      AND JPULANG = '2'
                      AND TGL_KELUAR IS NOT NULL
                    GROUP BY LOKASI_ID, EPISODE_ID, PASIEN_ID
                ) KMR 
                  ON KMR.LOKASI_ID = A.LOKASI_ID 
                 AND KMR.EPISODE_ID = A.EPISODE_ID 
                 AND KMR.PASIEN_ID = A.PASIEN_ID
                WHERE A.LOKASI_ID = '001'
                  AND A.AKTIF = '1'
                  AND A.JENIS_EPISODE = 'I'
                  AND A.STATUS_EPISODE <> '99'
                  AND TRUNC(COALESCE(A.TGL_KELUAR, KMR.TGL_KELUAR_KMR, A.TGL_MASUK)) 
                      BETWEEN TRUNC(TO_DATE(?, 'YYYY-MM-DD')) 
                          AND TRUNC(TO_DATE(?, 'YYYY-MM-DD'))
                ORDER BY COALESCE(A.TGL_KELUAR, KMR.TGL_KELUAR_KMR, A.TGL_MASUK) DESC, A.RUANGRWT_ID ASC
            ) X
            WHERE X.CARAPULANG IS NOT NULL
        ";

        $recordset = $this->db->query($query, array($startdate, $endate));
        return $recordset->result();
    }

    

}
