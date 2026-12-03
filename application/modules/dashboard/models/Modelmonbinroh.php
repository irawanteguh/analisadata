<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Modelmonbinroh extends CI_Model
{
    private $lastDbError = array('code' => '', 'message' => '');

    public function get_last_db_error()
    {
        return $this->lastDbError;
    }

    public function get_agama()
    {
        $query = "
            SELECT DISTINCT C.KETERANGAN AS AGAMA
            FROM SR01_GEN_GLOBAL_MS C
            WHERE C.JENIS_ID = 'SAGM'
              AND C.KETERANGAN IS NOT NULL
              AND UPPER(TRIM(C.KETERANGAN)) <> 'LAINNYA'
            ORDER BY C.KETERANGAN
        ";

        $result = $this->run_query($query, array());
        return $result === FALSE ? FALSE : $result->result_array();
    }

    /**
     * Satu query Oracle mengembalikan halaman pasien, total hasil, komposisi,
     * dan tren. CTE materialisasi menjaga sumber filter tidak dibaca berulang.
     */
    public function get_dashboard($filters, $offset, $pageSize)
    {
        $bindings = array();
        $source = $this->eligible_episode_source($filters, $bindings);
        $bindings[] = (int) $offset;
        $bindings[] = (int) $offset + (int) $pageSize;

        $query = "
            WITH EPISODE_TERPILIH AS (
                SELECT /*+ MATERIALIZE */
                    A.PASIEN_ID,
                    B.INT_PASIEN_ID AS NO_RM,
                    B.NAMA AS NAMA_PASIEN,
                    CASE
                        WHEN A.JENIS_EPISODE = 'I' THEN 'Rawat Inap'
                        WHEN A.JENIS_EPISODE = 'O' AND UPPER(NVL(A.POLI_ID, '-')) LIKE '%UGD%' THEN 'IGD'
                        WHEN A.JENIS_EPISODE = 'O' AND UPPER(NVL(A.POLI_ID, '-')) NOT LIKE '%UGD%' THEN 'Rawat Jalan'
                        ELSE A.JENIS_EPISODE
                    END AS JENIS_LAYANAN,
                    A.TGL_MASUK,
                    A.TGL_KELUAR,
                    C.KETERANGAN AS AGAMA
                {$source}
            ),
            PASIEN_UNIK AS (
                SELECT /*+ MATERIALIZE */
                    PASIEN_ID,
                    NO_RM,
                    NAMA_PASIEN,
                    AGAMA,
                    JENIS_LAYANAN,
                    MAX(TGL_MASUK) AS TANGGAL_MASUK_TERAKHIR,
                    MAX(TGL_KELUAR) AS TANGGAL_KELUAR_TERAKHIR
                FROM EPISODE_TERPILIH
                GROUP BY PASIEN_ID, NO_RM, NAMA_PASIEN, AGAMA, JENIS_LAYANAN
            ),
            PASIEN_BERNOMOR AS (
                SELECT
                    P.*,
                    ROW_NUMBER() OVER (ORDER BY NAMA_PASIEN ASC, NO_RM ASC, PASIEN_ID ASC, JENIS_LAYANAN ASC) AS NOMOR_BARIS
                FROM PASIEN_UNIK P
            ),
            TOTAL_PASIEN AS (
                SELECT COUNT(*) AS TOTAL_BARIS, COUNT(DISTINCT PASIEN_ID) AS TOTAL_PASIEN
                FROM PASIEN_UNIK
            ),
            PASIEN_PER_BULAN AS (
                SELECT TRUNC(TGL_MASUK, 'MM') AS BULAN, PASIEN_ID, AGAMA
                FROM EPISODE_TERPILIH
                WHERE TGL_MASUK IS NOT NULL
                GROUP BY TRUNC(TGL_MASUK, 'MM'), PASIEN_ID, AGAMA
            ),
            RINGKASAN_PER_BULAN AS (
                SELECT
                    TRUNC(TGL_MASUK, 'MM') AS BULAN,
                    AGAMA,
                    JENIS_LAYANAN,
                    COUNT(DISTINCT PASIEN_ID) AS JUMLAH
                FROM EPISODE_TERPILIH
                WHERE TGL_MASUK IS NOT NULL
                GROUP BY TRUNC(TGL_MASUK, 'MM'), AGAMA, JENIS_LAYANAN
            )
            SELECT
                TIPE,
                URUTAN_TIPE,
                URUTAN_DATA,
                PASIEN_ID,
                NO_RM,
                NAMA_PASIEN,
                AGAMA,
                JENIS_LAYANAN,
                TANGGAL_MASUK_TERAKHIR,
                TANGGAL_KELUAR_TERAKHIR,
                JUMLAH,
                PERIODE,
                TOTAL
            FROM (
                SELECT
                    'DATA' AS TIPE,
                    1 AS URUTAN_TIPE,
                    NOMOR_BARIS AS URUTAN_DATA,
                    CAST(PASIEN_ID AS VARCHAR2(100)) AS PASIEN_ID,
                    CAST(NO_RM AS VARCHAR2(100)) AS NO_RM,
                    NAMA_PASIEN,
                    AGAMA,
                    JENIS_LAYANAN,
                    TO_CHAR(TANGGAL_MASUK_TERAKHIR, 'DD-MM-YYYY') AS TANGGAL_MASUK_TERAKHIR,
                    TO_CHAR(TANGGAL_KELUAR_TERAKHIR, 'DD-MM-YYYY') AS TANGGAL_KELUAR_TERAKHIR,
                    CAST(NULL AS NUMBER) AS JUMLAH,
                    CAST(NULL AS VARCHAR2(7)) AS PERIODE,
                    CAST(NULL AS NUMBER) AS TOTAL
                FROM PASIEN_BERNOMOR
                WHERE NOMOR_BARIS > ? AND NOMOR_BARIS <= ?

                UNION ALL

                SELECT
                    'AGAMA', 2,
                    ROW_NUMBER() OVER (ORDER BY COUNT(DISTINCT PASIEN_ID) DESC, AGAMA ASC),
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(4000)),
                    AGAMA,
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(10)),
                    CAST(NULL AS VARCHAR2(10)),
                    COUNT(DISTINCT PASIEN_ID),
                    CAST(NULL AS VARCHAR2(7)),
                    CAST(NULL AS NUMBER)
                FROM PASIEN_UNIK
                GROUP BY AGAMA

                UNION ALL

                SELECT
                    'TREN', 3,
                    ROW_NUMBER() OVER (ORDER BY BULAN ASC),
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(4000)),
                    CAST(NULL AS VARCHAR2(4000)),
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(10)),
                    CAST(NULL AS VARCHAR2(10)),
                    COUNT(*),
                    TO_CHAR(BULAN, 'MM-YYYY'),
                    CAST(NULL AS NUMBER)
                FROM PASIEN_PER_BULAN
                GROUP BY BULAN

                UNION ALL

                SELECT
                    'RINGKASAN', 4,
                    ROW_NUMBER() OVER (ORDER BY BULAN ASC, AGAMA ASC, JENIS_LAYANAN ASC),
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(4000)),
                    AGAMA,
                    JENIS_LAYANAN,
                    CAST(NULL AS VARCHAR2(10)),
                    CAST(NULL AS VARCHAR2(10)),
                    JUMLAH,
                    TO_CHAR(BULAN, 'MM-YYYY'),
                    CAST(NULL AS NUMBER)
                FROM RINGKASAN_PER_BULAN

                UNION ALL

                SELECT
                    'TOTAL', 5, 1,
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(4000)),
                    CAST(NULL AS VARCHAR2(4000)),
                    CAST(NULL AS VARCHAR2(100)),
                    CAST(NULL AS VARCHAR2(10)),
                    CAST(NULL AS VARCHAR2(10)),
                    TOTAL_PASIEN,
                    CAST(NULL AS VARCHAR2(7)),
                    TOTAL_BARIS
                FROM TOTAL_PASIEN
            ) HASIL
            ORDER BY URUTAN_TIPE ASC, URUTAN_DATA ASC
        ";

        $result = $this->run_query($query, $bindings);
        return $result === FALSE ? FALSE : $result->result_array();
    }

    /** Ekspor penuh hanya dijalankan saat diminta; daftar dashboard tetap berpaginasi. */
    public function get_pasien_export($filters)
    {
        $bindings = array();
        $source = $this->eligible_episode_source($filters, $bindings);
        $query = "
            SELECT
                PASIEN_ID,
                NO_RM,
                NAMA_PASIEN,
                AGAMA,
                JENIS_LAYANAN,
                TO_CHAR(MAX(TGL_MASUK), 'DD-MM-YYYY') AS TANGGAL_MASUK_TERAKHIR,
                TO_CHAR(MAX(TGL_KELUAR), 'DD-MM-YYYY') AS TANGGAL_KELUAR_TERAKHIR
            FROM (
                SELECT
                    A.PASIEN_ID,
                    B.INT_PASIEN_ID AS NO_RM,
                    B.NAMA AS NAMA_PASIEN,
                    CASE
                        WHEN A.JENIS_EPISODE = 'I' THEN 'Rawat Inap'
                        WHEN A.JENIS_EPISODE = 'O' AND UPPER(NVL(A.POLI_ID, '-')) LIKE '%UGD%' THEN 'IGD'
                        WHEN A.JENIS_EPISODE = 'O' AND UPPER(NVL(A.POLI_ID, '-')) NOT LIKE '%UGD%' THEN 'Rawat Jalan'
                        ELSE A.JENIS_EPISODE
                    END AS JENIS_LAYANAN,
                    A.TGL_MASUK,
                    A.TGL_KELUAR,
                    C.KETERANGAN AS AGAMA
                {$source}
            ) EPISODE_TERPILIH
            GROUP BY PASIEN_ID, NO_RM, NAMA_PASIEN, AGAMA, JENIS_LAYANAN
            ORDER BY NAMA_PASIEN ASC, NO_RM ASC, PASIEN_ID ASC, JENIS_LAYANAN ASC
        ";

        $result = $this->run_query($query, $bindings);
        return $result === FALSE ? FALSE : $result->result_array();
    }

    /** Keep database errors from replacing AJAX JSON with an HTML debug page. */
    private function run_query($query, $bindings)
    {
        $previousDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        try {
            $result = $this->db->query($query, $bindings);
        } finally {
            $this->db->db_debug = $previousDebug;
        }

        if ($result === FALSE) {
            $this->lastDbError = $this->db->error();
        } else {
            $this->lastDbError = array('code' => '', 'message' => '');
        }

        return $result;
    }

    private function eligible_episode_source($filters, &$bindings)
    {
        $where = "
            WHERE A.AKTIF = '1'
              AND A.STATUS_EPISODE = '55'
              AND C.KETERANGAN IS NOT NULL
              AND UPPER(TRIM(C.KETERANGAN)) <> 'LAINNYA'
        ";

        if (!empty($filters['tanggal_mulai'])) {
            $where .= " AND A.TGL_MASUK >= TO_DATE(?, 'YYYY-MM-DD') ";
            $bindings[] = $filters['tanggal_mulai'];
        }
        if (!empty($filters['tanggal_sampai'])) {
            $where .= " AND A.TGL_MASUK < TO_DATE(?, 'YYYY-MM-DD') + 1 ";
            $bindings[] = $filters['tanggal_sampai'];
        }
        if (!empty($filters['agama'])) {
            $where .= ' AND C.KETERANGAN = ? ';
            $bindings[] = $filters['agama'];
        }
        if (!empty($filters['search'])) {
            $where .= " AND (UPPER(B.NAMA) LIKE ? OR TO_CHAR(B.INT_PASIEN_ID) LIKE ?) ";
            $term = '%' . strtoupper($filters['search']) . '%';
            $bindings[] = $term;
            $bindings[] = $term;
        }

        return "
            FROM SR01_KEU_EPISODE A
            LEFT JOIN SR01_GEN_PASIEN_MS B
                ON A.PASIEN_ID = B.PASIEN_ID
            LEFT JOIN SR01_GEN_GLOBAL_MS C
                ON B.AGAMA_ID = C.GLOBAL_ID
            {$where}
        ";
    }
}
