<?php
    class Modelresumemedis extends CI_Model{

        function periode(){
            $query =
                    "
                        SELECT (2014 + LEVEL) AS PERIODE
                        FROM DUAL
                        CONNECT BY LEVEL <= EXTRACT(YEAR FROM SYSDATE) - 2014
                        ORDER BY PERIODE DESC

                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->result();
            return $recordset;
        }

        function resumemedis($dateRange){
            if (
                !is_array($dateRange) ||
                empty($dateRange['startDate']) ||
                empty($dateRange['endDateExclusive'])
            ) {
                return array();
            }

            $startDate = DateTime::createFromFormat('!Y-m-d', $dateRange['startDate']);
            $endDateExclusive = DateTime::createFromFormat('!Y-m-d', $dateRange['endDateExclusive']);

            if (
                $startDate === FALSE || $endDateExclusive === FALSE ||
                $startDate->format('Y-m-d') !== $dateRange['startDate'] ||
                $endDateExclusive->format('Y-m-d') !== $dateRange['endDateExclusive'] ||
                $startDate >= $endDateExclusive
            ) {
                return array();
            }

            $query = "
                WITH EPISODE_FILTERED AS (
                    -- 1. Filter tabel utama terlebih dahulu agar data lebih kecil
                    SELECT A.PASIEN_ID, A.EPISODE_ID, A.TGL_KELUAR, A.KELAS_ID, A.TGL_MASUK,
                        A.RUANGRWT_ID, A.DOKTER_ID, A.REKANAN_ID, A.PULANG_ID
                    FROM SR01_KEU_EPISODE A
                    WHERE A.LOKASI_ID = '001'
                    AND A.AKTIF = '1'
                    AND A.JENIS_EPISODE = 'I'
                    AND A.STATUS_EPISODE = '55'
                    AND A.TGL_KELUAR >= TO_DATE(?, 'YYYY-MM-DD')
                    AND A.TGL_KELUAR < TO_DATE(?, 'YYYY-MM-DD')
                ),
                RESUME_CTE AS (
                    -- 2. Ambil resume medis HANYA untuk episode yang masuk filter
                    -- Pilih resume paling awal per episode melalui agregasi Oracle.
                    SELECT RM.EPISODE_ID,
                        MIN(RM.TRANS_ID) KEEP (DENSE_RANK FIRST ORDER BY RM.CREATED_DATE ASC) AS TRANSCO,
                        MIN(RM.CREATED_DATE) AS CREATED_DATE
                    FROM SR01_RESUME_MEDIS RM
                    WHERE RM.AKTIF <> '0'
                    AND RM.EPISODE_ID IN (SELECT EPISODE_ID FROM EPISODE_FILTERED)
                    GROUP BY RM.EPISODE_ID
                ),
                BASE_DATA AS (
                    -- 3. Gabungkan semua tabel dan eksekusi fungsi Custom 1 KALI saja di sini
                    SELECT
                        E.PASIEN_ID, E.EPISODE_ID, E.TGL_KELUAR, E.KELAS_ID,
                        TO_CHAR(E.TGL_MASUK,'DD.MM.YYYY')  AS TGLMASUK,
                        TO_CHAR(E.TGL_KELUAR,'DD.MM.YYYY') AS TGLKELUAR,
                        REPLACE(REPLACE(E.RUANGRWT_ID,'_',' '),'KBY','KBY ') AS RUANGRWT_ID,

                        GETPIDINT(E.PASIEN_ID) MRPAS,
                        SR01_GET_SUFFIX(E.PASIEN_ID) NAMAPASIEN,
                        PS.SEX_ID AS SEXID,

                        UPPER(DOK.NAMA) AS DPJP, -- Dipindah dari Subquery ke LEFT JOIN

                        RS.TRANSCO AS TRANSCORESUME,
                        RS.CREATED_DATE,
                        TO_CHAR(RS.CREATED_DATE,'DD.MM.YYYY HH24:MI:SS') AS CREATEDDATERESUME,

                        -- Jalankan fungsi durasi hanya untuk jenis data yang memakai hasilnya.
                        CASE
                            WHEN RS.CREATED_DATE IS NOT NULL THEN
                                SR01_HITUNG_UMURDLMHARI(TRUNC(E.TGL_KELUAR), TRUNC(RS.CREATED_DATE))
                        END AS DURASI_HARI,
                        CASE
                            WHEN RS.CREATED_DATE IS NULL THEN
                                SR01_HITUNG_UMURDLMHARI(TRUNC(E.TGL_KELUAR), TRUNC(SYSDATE))
                        END AS DURASI_SYSDATE,

                        RKN.NAMA AS PROVIDER,
                        MSK.KETERANGAN AS CARAPULANG

                    FROM EPISODE_FILTERED E

                    LEFT JOIN SR01_GEN_PASIEN_MS PS
                        ON PS.PASIEN_ID = E.PASIEN_ID AND PS.LOKASI_ID = '001' AND PS.AKTIF = '1'
                    LEFT JOIN SR01_KEU_REKANAN_MS RKN
                        ON RKN.REKANAN_ID = E.REKANAN_ID AND RKN.LOKASI_ID = '001' AND RKN.AKTIF = '1'
                    LEFT JOIN SR01_MED_MSKKLR_MS MSK
                        ON MSK.MSKKLR_ID = E.PULANG_ID AND MSK.LOKASI_ID = '001' AND MSK.AKTIF = '1' AND MSK.KATEGORI_ID = 'MP'
                    LEFT JOIN SR01_MED_DOKTER_MS DOK
                        ON DOK.DOKTER_ID = E.DOKTER_ID AND DOK.LOKASI_ID = '001' AND DOK.AKTIF = '1'
                    LEFT JOIN RESUME_CTE RS
                        ON RS.EPISODE_ID = E.EPISODE_ID
                )

                -- 4. Panggil hasilnya dan gunakan durasi yang sudah dihitung untuk logika CASE
                SELECT
                    PASIEN_ID, EPISODE_ID, TGL_KELUAR, KELAS_ID, TGLMASUK, TGLKELUAR, RUANGRWT_ID,
                    MRPAS, NAMAPASIEN, SEXID, DPJP, TRANSCORESUME, CREATEDDATERESUME,
                    DURASI_HARI AS DURASI,

                    CASE
                        WHEN CREATED_DATE IS NULL THEN
                            CASE WHEN DURASI_SYSDATE > 2 THEN '>48' ELSE '<48' END
                        ELSE 'N'
                    END PENDINGRESUMELEBIH48,

                    CASE
                        WHEN CREATED_DATE IS NOT NULL THEN
                            CASE WHEN DURASI_HARI > 2 THEN 0 ELSE 1 END
                        ELSE 0
                    END STATUSKURANG,

                    CASE
                        WHEN CREATED_DATE IS NOT NULL THEN
                            CASE WHEN DURASI_HARI > 2 THEN 1 ELSE 0 END
                        ELSE 0
                    END STATUSLEBIH,

                    CASE
                        WHEN CREATED_DATE IS NULL THEN 1
                        ELSE 0
                    END STATUSBELUMBUAT,

                    PROVIDER,
                    CARAPULANG

                FROM BASE_DATA
                ORDER BY TGL_KELUAR DESC
            ";

            $recordset = $this->db->query($query, array(
                $dateRange['startDate'],
                $dateRange['endDateExclusive']
            ));
            $recordset = $recordset->result();
            return $recordset;
        }

    }
?>
