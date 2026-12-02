<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class ModelInventoriFarmasi extends CI_Model
{
    // ------------------------------------------------------------------
    // OBAT TIDAK DIAMBIL (TAB 4)
    // ------------------------------------------------------------------
    public function get_obat_tidak_diambil($tahun)
    {
        $tahun = (int) $tahun;
        $awal  = "TO_DATE('" . $tahun . "-01-01', 'YYYY-MM-DD')";
 
        $sql = "
            SELECT
                TO_CHAR(hd.CREATED_DATE, 'YYYY-MM') AS PERIODE_BULAN,
                TO_CHAR(hd.CREATED_DATE, 'MM') AS BULAN,
                hd.TRANS_VALID_ID,
                hd.EPISODE_ID,
                hd.PASIEN_ID,
                pm.INT_PASIEN_ID AS NO_RM,
                pm.NAMA AS NAMA_PASIEN,
                'TIDAK DIAMBIL' AS STATUS_OBAT,
                hd.TRANS_CO,
                TO_CHAR(hd.CREATED_DATE, 'DD-MM-YYYY HH24:MI') AS WAKTU_BUAT,
                TO_CHAR(hd.CREATED_DATE, 'YYYY-MM-DD HH24:MI:SS') AS WAKTU_ISO,
                pl.KETERANGAN1 AS NAMA_POLI,
                it.OBAT_ID,
                it.NAMA_OBAT,
                NVL(it.HARGA, 0) AS HARGA_SATUAN,
                it.QTY AS QTY,
                'V' AS SUMBER_DATA
            FROM SIMRS_MANAGER.SR01_FRM_VALIDASI_HD hd
            LEFT JOIN SIMRS_MANAGER.SR01_GEN_PASIEN_MS pm ON hd.PASIEN_ID = pm.PASIEN_ID
            LEFT JOIN SIMRS_MANAGER.SR01_FRM_VALIDASI_IT it ON hd.TRANS_VALID_ID = it.TRANS_VALID_ID AND hd.EPISODE_ID = it.EPISODE_ID AND hd.PASIEN_ID = it.PASIEN_ID AND hd.TRANS_CO = it.TRANS_CO
            LEFT JOIN SIMRS_MANAGER.SR01_KEU_EPISODE ep ON hd.EPISODE_ID = ep.EPISODE_ID AND hd.PASIEN_ID = ep.PASIEN_ID
            LEFT JOIN SIMRS_MANAGER.SR01_MED_POLI_MS pl ON ep.POLI_ID = pl.POLI_ID
            WHERE hd.AKTIF = '2'
              AND hd.CREATED_DATE >= $awal
              AND hd.CREATED_DATE <  ADD_MONTHS($awal, 12)
 
            UNION ALL
 
            SELECT
                TO_CHAR(wl.CREATED_DATE, 'YYYY-MM') AS PERIODE_BULAN,
                TO_CHAR(wl.CREATED_DATE, 'MM') AS BULAN,
                wl.TRANS_VALID_ID,
                wl.EPISODE_ID,
                wl.PASIEN_ID,
                pm.INT_PASIEN_ID AS NO_RM,
                pm.NAMA AS NAMA_PASIEN,
                wl.TRANS_VALID_ID AS STATUS_OBAT,
                wl.TRANS_CO,
                TO_CHAR(wl.CREATED_DATE, 'DD-MM-YYYY HH24:MI') AS WAKTU_BUAT,
                TO_CHAR(wl.CREATED_DATE, 'YYYY-MM-DD HH24:MI:SS') AS WAKTU_ISO,
                pl.KETERANGAN1 AS NAMA_POLI,
                dt.OBAT_ID,
                dt.NAMA_OBAT,
                NVL(SIMRS_MANAGER.SR01_GETHARGA_OBAT(ep.REKANAN_ID, dt.OBAT_ID, NULL), 0) AS HARGA_SATUAN,
                CAST(NULL AS NUMBER) AS QTY,
                'W' AS SUMBER_DATA
            FROM SIMRS_MANAGER.SR01_WORKLIST_FRM wl
            LEFT JOIN SIMRS_MANAGER.SR01_GEN_PASIEN_MS pm ON wl.PASIEN_ID = pm.PASIEN_ID
            LEFT JOIN CLO_MANAGER.WEB_CO_RESEP_DT dt ON wl.TRANS_CO = dt.TRANS_CO AND wl.EPISODE_ID = dt.EPISODE_ID AND wl.PASIEN_ID = dt.PASIEN_ID
            LEFT JOIN SIMRS_MANAGER.SR01_KEU_EPISODE ep ON wl.EPISODE_ID = ep.EPISODE_ID AND wl.PASIEN_ID = ep.PASIEN_ID
            LEFT JOIN SIMRS_MANAGER.SR01_MED_POLI_MS pl ON ep.POLI_ID = pl.POLI_ID
            WHERE wl.AKTIF = '1'
              AND wl.TRANS_VALID_ID = 'TIDAK DIAMBIL'
              AND wl.CREATED_DATE >= $awal
              AND wl.CREATED_DATE <  ADD_MONTHS($awal, 12)
 
            ORDER BY WAKTU_ISO DESC
        ";
 
        // Matikan tampilan error CI sementara agar error Oracle bisa dikembalikan sebagai JSON
        $debug_lama = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $query = $this->db->query($sql);
        $this->db->db_debug = $debug_lama;
 
        if ($query === FALSE) {
            $e = $this->db->error();
            throw new Exception('Query gagal: ' . (isset($e['message']) ? $e['message'] : 'unknown'));
        }
 
        return $query->result_array();
    }

        

    // ------------------------------------------------------------------
    // DAFTAR GUDANG (kode + nama dari master gudang)
    // ------------------------------------------------------------------
    public function get_list_gudang()
    {
        $query = "
            SELECT G.LOKASI_ID,
                   NVL((SELECT MAX(M.KETERANGAN)
                          FROM SIMRS_MANAGER.SR01_FRM_GUDANG_MS M
                         WHERE M.AKTIF = '1'
                           AND M.LOKASI_ID = G.LOKASI_ID), G.LOKASI_ID) AS NAMA_GUDANG
              FROM (SELECT DISTINCT LOKASI_ID
                      FROM SIMRS_MANAGER.SR01_FRM_GUDANG_STOK
                     WHERE AKTIF = '1') G
             ORDER BY NAMA_GUDANG ASC
        ";
        return $this->db->query($query)->result_array();
    }

     public function get_data($tahun)
    {
        $tahun = (int) $tahun;
        $awal  = "TO_DATE('" . $tahun . "-01-01', 'YYYY-MM-DD')";
 
        // CATATAN QTY:
        //  - Sumber V memakai it.QTY (kolom QTY pada SR01_FRM_VALIDASI_IT).
        //  - Sumber W: nama kolom qty pada CLO_MANAGER.WEB_CO_RESEP_DT belum diketahui,
        //    jadi sementara NULL. Jika kolomnya ada (misalnya dt.QTY), ganti
        //    "CAST(NULL AS NUMBER) AS QTY" pada query kedua dengan "dt.QTY AS QTY".
        //    Selama NULL, nilai estimasi dihitung dengan qty = 1.
        $sql = "
            SELECT TO_CHAR(hd.CREATED_DATE, 'YYYY-MM-DD HH24:MI:SS') AS TANGGAL,
                   hd.TRANS_VALID_ID,
                   hd.EPISODE_ID,
                   hd.PASIEN_ID,
                   pm.INT_PASIEN_ID AS NO_RM,
                   pm.NAMA AS NAMA_PASIEN,
                   hd.TRANS_CO,
                   pl.KETERANGAN1 AS NAMA_POLI,
                   it.OBAT_ID,
                   it.NAMA_OBAT,
                   it.HARGA AS HARGA_SATUAN,
                   it.QTY AS QTY,
                   'V' AS SUMBER
              FROM SIMRS_MANAGER.SR01_FRM_VALIDASI_HD hd
              LEFT JOIN SIMRS_MANAGER.SR01_GEN_PASIEN_MS pm
                     ON hd.PASIEN_ID = pm.PASIEN_ID
              LEFT JOIN SIMRS_MANAGER.SR01_FRM_VALIDASI_IT it
                     ON hd.TRANS_VALID_ID = it.TRANS_VALID_ID
                    AND hd.EPISODE_ID = it.EPISODE_ID
                    AND hd.PASIEN_ID = it.PASIEN_ID
                    AND hd.TRANS_CO = it.TRANS_CO
              LEFT JOIN SIMRS_MANAGER.SR01_KEU_EPISODE ep
                     ON hd.EPISODE_ID = ep.EPISODE_ID
                    AND hd.PASIEN_ID = ep.PASIEN_ID
              LEFT JOIN SIMRS_MANAGER.SR01_MED_POLI_MS pl
                     ON ep.POLI_ID = pl.POLI_ID
             WHERE hd.AKTIF = '2'
               AND hd.CREATED_DATE >= TO_DATE('2025-01-01 00:00:00', 'YYYY-MM-DD HH24:MI:SS')
               AND hd.CREATED_DATE >= $awal
               AND hd.CREATED_DATE <  ADD_MONTHS($awal, 12)
               AND hd.CREATED_DATE <= SYSDATE
 
            UNION ALL
 
            SELECT TO_CHAR(wl.CREATED_DATE, 'YYYY-MM-DD HH24:MI:SS') AS TANGGAL,
                   wl.TRANS_VALID_ID,
                   wl.EPISODE_ID,
                   wl.PASIEN_ID,
                   pm.INT_PASIEN_ID AS NO_RM,
                   pm.NAMA AS NAMA_PASIEN,
                   wl.TRANS_CO,
                   pl.KETERANGAN1 AS NAMA_POLI,
                   dt.OBAT_ID,
                   dt.NAMA_OBAT,
                   SIMRS_MANAGER.SR01_GETHARGA_OBAT(ep.REKANAN_ID, dt.OBAT_ID, NULL) AS HARGA_SATUAN,
                   CAST(NULL AS NUMBER) AS QTY,
                   'W' AS SUMBER
              FROM SIMRS_MANAGER.SR01_WORKLIST_FRM wl
              LEFT JOIN SIMRS_MANAGER.SR01_GEN_PASIEN_MS pm
                     ON wl.PASIEN_ID = pm.PASIEN_ID
              LEFT JOIN CLO_MANAGER.WEB_CO_RESEP_DT dt
                     ON wl.TRANS_CO = dt.TRANS_CO
                    AND wl.EPISODE_ID = dt.EPISODE_ID
                    AND wl.PASIEN_ID = dt.PASIEN_ID
              LEFT JOIN SIMRS_MANAGER.SR01_KEU_EPISODE ep
                     ON wl.EPISODE_ID = ep.EPISODE_ID
                    AND wl.PASIEN_ID = ep.PASIEN_ID
              LEFT JOIN SIMRS_MANAGER.SR01_MED_POLI_MS pl
                     ON ep.POLI_ID = pl.POLI_ID
             WHERE wl.AKTIF = '1'
               AND wl.TRANS_VALID_ID = 'TIDAK DIAMBIL'
               AND wl.CREATED_DATE >= TO_DATE('2026-05-01 00:00:00', 'YYYY-MM-DD HH24:MI:SS')
               AND wl.CREATED_DATE >= $awal
               AND wl.CREATED_DATE <  ADD_MONTHS($awal, 12)
               AND wl.CREATED_DATE <= SYSDATE
 
             ORDER BY TANGGAL DESC, TRANS_VALID_ID ASC
        ";
 
        // Matikan tampilan error CI sementara agar error Oracle bisa dikembalikan sebagai JSON
        $debug_lama = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $query = $this->db->query($sql);
        $this->db->db_debug = $debug_lama;
 
        if ($query === FALSE) {
            $e = $this->db->error();
            throw new Exception('Query gagal: ' . (isset($e['message']) ? $e['message'] : 'unknown'));
        }
 
        return $query->result_array();
    }

    // ------------------------------------------------------------------
    // DAFTAR OBAT
    // ------------------------------------------------------------------
    public function get_list_obat()
    {
        $query = "
            SELECT OBAT_ID,
                   MAX(NAMA_OBAT) AS NAMA_OBAT
              FROM SIMRS_MANAGER.SR01_FRM_GUDANG_STOK
             WHERE AKTIF = '1'
             GROUP BY OBAT_ID
             ORDER BY NAMA_OBAT ASC
        ";
        return $this->db->query($query)->result_array();
    }

    // ------------------------------------------------------------------
    // STOK PER DEPO  (SR01_STOK_OBAT dipanggil SEKALI per obat-depo)
    // ------------------------------------------------------------------
    public function get_stok_per_depo()
    {
        $query = "
            SELECT S.LOKASI_ID,
                   NVL((SELECT MAX(M.KETERANGAN)
                          FROM SIMRS_MANAGER.SR01_FRM_GUDANG_MS M
                         WHERE M.AKTIF = '1'
                           AND M.LOKASI_ID = S.LOKASI_ID), S.LOKASI_ID) AS NAMA_GUDANG,
                   S.OBAT_ID,
                   S.NAMA_OBAT,
                   S.SATUAN,
                   SIMRS_MANAGER.SR01_STOK_OBAT(S.OBAT_ID, S.LOKASI_ID) AS STOK_AKHIR
              FROM (SELECT LOKASI_ID,
                           OBAT_ID,
                           MAX(NAMA_OBAT) AS NAMA_OBAT,
                           MAX(SATUAN_JL) AS SATUAN
                      FROM SIMRS_MANAGER.SR01_FRM_GUDANG_STOK
                     WHERE AKTIF = '1'
                     GROUP BY LOKASI_ID, OBAT_ID) S
             ORDER BY NAMA_GUDANG ASC, S.NAMA_OBAT ASC
        ";
        return $this->db->query($query)->result_array();
    }

    // ------------------------------------------------------------------
    // TOTAL STOK PER OBAT = hasil per depo dijumlahkan di PHP
    // (tidak perlu query kedua yang memanggil function lagi)
    // ------------------------------------------------------------------
    public function agregat_stok_obat(array $per_depo)
    {
        $agg = array();
        foreach ($per_depo as $r) {
            $id = $r['OBAT_ID'];
            if (!isset($agg[$id])) {
                $agg[$id] = array(
                    'OBAT_ID'                => $id,
                    'NAMA_OBAT'              => $r['NAMA_OBAT'],
                    'SATUAN'                 => $r['SATUAN'],
                    'TOTAL_STOK_KESELURUHAN' => 0,
                );
            }
            $agg[$id]['TOTAL_STOK_KESELURUHAN'] += (float) $r['STOK_AKHIR'];
        }

        $agg = array_values($agg);
        usort($agg, function ($a, $b) {
            if ($a['TOTAL_STOK_KESELURUHAN'] == $b['TOTAL_STOK_KESELURUHAN']) {
                return 0;
            }
            return ($a['TOTAL_STOK_KESELURUHAN'] < $b['TOTAL_STOK_KESELURUHAN']) ? 1 : -1;
        });
        return $agg;
    }

    // Kompatibilitas dengan kode lama
    public function get_stok_obat()
    {
        return $this->agregat_stok_obat($this->get_stok_per_depo());
    }

    // ------------------------------------------------------------------
    // KONEKSI ORACLE (OCI8) untuk memanggil package berkursor
    // ------------------------------------------------------------------
    public function newOracleConnection()
    {
        $conn = @oci_connect(
            $this->db->username,
            $this->db->password,
            $this->db->hostname,
            'AL32UTF8'
        );

        if (!$conn) {
            $e = oci_error();
            throw new Exception('Koneksi Oracle gagal: ' . (isset($e['message']) ? $e['message'] : 'unknown'));
        }
        return $conn;
    }

    // ------------------------------------------------------------------
    // PERGERAKAN STOK (kartu stok) -> LAP_PERGERAKAN_STOK_DATA
    // $data: blnthn (MMYYYY), gudangid, obatid
    // return: ['rows' => [...], 'ringkasan' => [...]]
    // ------------------------------------------------------------------
    public function stokgudang($data)
    {
        $blnthn   = $data['blnthn'];
        $gudangid = $data['gudangid'];
        $obatid   = $data['obatid'];

        $conn = $this->newOracleConnection();

        // Format tanggal & angka konsisten (jam ikut tampil, desimal pakai titik)
        $s = oci_parse($conn, "ALTER SESSION SET NLS_DATE_FORMAT = 'DD.MM.YYYY HH24:MI:SS' NLS_NUMERIC_CHARACTERS = '.,'");
        oci_execute($s);
        oci_free_statement($s);

        $stmt = oci_parse($conn, "
            BEGIN
                SIMRS_MANAGER.SR01_FARMASI.LAP_PERGERAKAN_STOK_DATA(:MYCURSOR, :BLNTHN, :GUDANGID, :OBATID);
            END;
        ");
        $cursor = oci_new_cursor($conn);
        oci_bind_by_name($stmt, ':MYCURSOR', $cursor, -1, OCI_B_CURSOR);
        oci_bind_by_name($stmt, ':BLNTHN', $blnthn);
        oci_bind_by_name($stmt, ':GUDANGID', $gudangid);
        oci_bind_by_name($stmt, ':OBATID', $obatid);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            throw new Exception('Eksekusi package gagal: ' . $e['message']);
        }
        if (!oci_execute($cursor, OCI_DEFAULT)) {
            $e = oci_error($cursor);
            throw new Exception('Eksekusi cursor gagal: ' . $e['message']);
        }

        $raw = array();
        oci_fetch_all($cursor, $raw, 0, -1, OCI_FETCHSTATEMENT_BY_ROW + OCI_ASSOC);

        oci_free_statement($cursor);
        oci_free_statement($stmt);
        oci_close($conn);

        // Kolom SQL -> kolom tampilan
        // SISA di SQL selalu 0, jadi Qty Sisa dihitung sebagai running balance di sini
        $g = function ($r, $k) {
            return isset($r[$k]) ? $r[$k] : '';
        };

        $rows = array();
        $sisa = 0;
        $saldo_awal = 0;
        $tot_masuk = 0;
        $tot_keluar = 0;

        foreach ($raw as $r) {
            $masuk  = (float) $g($r, 'QTYMASUK');
            $keluar = (float) $g($r, 'QTYKELUAR');
            $sisa  += $masuk - $keluar;

            if ($g($r, 'JENIS') == '1') {
                $saldo_awal += $masuk;      // baris "STOK AWAL PERIODE" (info saja)
            }
            // Total Masuk = jumlah kolom Qty Masuk SEMUA baris, termasuk Saldo Awal
            $tot_masuk  += $masuk;
            $tot_keluar += $keluar;

            $rows[] = array(
                'jenis'      => $g($r, 'JENIS'),
                'flag'       => $g($r, 'FLAG'),
                'tanggal'    => $g($r, 'CREATEDDATE'),
                'no_ref'     => $g($r, 'TRANSID'),
                'kode_obat'  => $g($r, 'OBAT_ID'),
                'nama_obat'  => $g($r, 'NAMAOBAT'),
                'gudang'     => $g($r, 'GUDANG'),
                'harga'      => $g($r, 'HARGA_SATUAN'),
                'qty_masuk'  => $masuk,
                'qty_keluar' => $keluar,
                'qty_sisa'   => $sisa,
                'keterangan' => $g($r, 'KETERANGAN'),
                'no_rm'      => $g($r, 'MRPASIEN'),
                'user'       => $g($r, 'NAMAUSER'),
                'pc'         => trim($g($r, 'MAC') . ' ' . $g($r, 'IP')),
                // Kolom kategori (sama dengan kolom di Excel contoh)
                'salwal'     => (float) $g($r, 'SALWAL'),
                'mutbl'      => (float) $g($r, 'MUTBL'),
                'mutjl'      => (float) $g($r, 'MUTJL'),
                'retbl'      => (float) $g($r, 'RETBL'),
                'retjl'      => (float) $g($r, 'RETJL'),
                'promsk'     => (float) $g($r, 'PROMSK'),
                'proklr'     => (float) $g($r, 'PROKLR'),
                'adjust'     => (float) $g($r, 'ADJUST'),
            );
        }

        return array(
            'rows'      => $rows,
            'ringkasan' => array(
                'saldo_awal'  => $saldo_awal,
                'total_masuk' => $tot_masuk,
                'total_keluar'=> $tot_keluar,
                'saldo_akhir' => $sisa,
            ),
        );
    }
}
?>