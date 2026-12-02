<?php
if (ob_get_level()) { ob_end_clean(); }
echo '<?xml version="1.0"?>' . "\n";
echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 
 <!-- BAGIAN PENGATURAN GAYA / WARNA EXCEL -->
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Bottom"/>
   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000"/>
  </Style>
  <Style ss:ID="sHeader">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
   <Interior ss:Color="#D3D3D3" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="sCell">
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
  </Style>
  <Style ss:ID="sCellCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
  </Style>
  <Style ss:ID="sTitle">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="14" ss:Color="#000000" ss:Bold="1"/>
  </Style>
 </Styles>

 <!-- ======================================================== -->
 <!-- SHEET 1: JADWAL AKTIF                                    -->
 <!-- ======================================================== -->
 <Worksheet ss:Name="Jadwal Aktif">
  <Table>
   <!-- Mengatur Lebar Kolom -->
   <Column ss:Width="30"/>
   <Column ss:Width="80"/>
   <Column ss:Width="70"/>
   <Column ss:Width="150"/>
   <Column ss:Width="100"/>
   <Column ss:Width="180"/>
   <Column ss:Width="120"/>
   <Column ss:Width="100"/>

   <Row ss:Height="20">
    <Cell ss:MergeAcross="7" ss:StyleID="sTitle"><Data ss:Type="String">JADWAL PRAKTEK DOKTER RSUD PASAR MINGGU</Data></Cell>
   </Row>
   <Row>
    <Cell ss:MergeAcross="7" ss:StyleID="sCellCenter"><Data ss:Type="String">Periode: <?= $startdate ?> s.d <?= $endate ?></Data></Cell>
   </Row>
   <Row></Row>

   <!-- Header Tabel -->
   <Row>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">NO</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">TANGGAL</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">HARI</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">POLIKLINIK</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">NIK</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">NAMA DOKTER</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">JAM PRAKTEK</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">STATUS LAYANAN</Data></Cell>
   </Row>
   
   <!-- Data Tabel Jadwal -->
   <?php 
   $no = 1; 
   if(!empty($jadwal)):
       foreach ($jadwal as $item): 
   ?>
   <Row>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="Number"><?= $no++ ?></Data></Cell>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="String"><?= date('d-m-Y', strtotime($item->TANGGAL)) ?></Data></Cell>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="String"><?= htmlspecialchars($item->HARI) ?></Data></Cell>
    <Cell ss:StyleID="sCell"><Data ss:Type="String"><?= htmlspecialchars($item->NAMA_POLI) ?></Data></Cell>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="String"><?= htmlspecialchars($item->NIK) ?></Data></Cell>
    <Cell ss:StyleID="sCell"><Data ss:Type="String"><?= htmlspecialchars($item->NAMA) ?></Data></Cell>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="String"><?= $item->JAM_MULAI_STR ?> - <?= $item->JAM_SELESAI_STR ?> WIB</Data></Cell>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="String"><?= htmlspecialchars($item->STATUS_LAYANAN) ?></Data></Cell>
   </Row>
   <?php 
       endforeach; 
   else: 
   ?>
   <Row>
    <Cell ss:MergeAcross="7" ss:StyleID="sCellCenter"><Data ss:Type="String">Tidak ada data jadwal ditemukan.</Data></Cell>
   </Row>
   <?php endif; ?>
  </Table>
 </Worksheet>

 <!-- ======================================================== -->
 <!-- SHEET 2: JADWAL CUTI                                     -->
 <!-- ======================================================== -->
 <Worksheet ss:Name="Jadwal Cuti">
  <Table>
   <!-- Mengatur Lebar Kolom -->
   <Column ss:Width="30"/>
   <Column ss:Width="100"/>
   <Column ss:Width="200"/>
   <Column ss:Width="120"/>
   <Column ss:Width="120"/>
   <Column ss:Width="100"/>

   <Row ss:Height="20">
    <Cell ss:MergeAcross="5" ss:StyleID="sTitle"><Data ss:Type="String">JADWAL DOKTER CUTI RSUD PASAR MINGGU</Data></Cell>
   </Row>
   <Row>
    <Cell ss:MergeAcross="5" ss:StyleID="sCellCenter"><Data ss:Type="String">Periode: <?= $startdate ?> s.d <?= $endate ?></Data></Cell>
   </Row>
   <Row></Row>

   <!-- Header Tabel Cuti -->
   <Row>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">NO</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">NIK</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">NAMA DOKTER</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">TGL MULAI CUTI</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">TGL SELESAI CUTI</Data></Cell>
    <Cell ss:StyleID="sHeader"><Data ss:Type="String">JUMLAH HARI</Data></Cell>
   </Row>

   <!-- Data Tabel Cuti -->
   <?php 
   $noCuti = 1; 
   if(!empty($cuti)):
       foreach ($cuti as $c): 
   ?>
   <Row>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="Number"><?= $noCuti++ ?></Data></Cell>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="String"><?= htmlspecialchars($c->NIK) ?></Data></Cell>
    <Cell ss:StyleID="sCell"><Data ss:Type="String"><?= htmlspecialchars($c->NAMA) ?></Data></Cell>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="String"><?= date('d-m-Y', strtotime($c->TANGGAL_MULAI_CUTI)) ?></Data></Cell>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="String"><?= date('d-m-Y', strtotime($c->TANGGAL_SELESAI_CUTI)) ?></Data></Cell>
    <Cell ss:StyleID="sCellCenter"><Data ss:Type="String"><?= htmlspecialchars($c->JUMLAH_HARI) ?> Hari</Data></Cell>
   </Row>
   <?php 
       endforeach; 
   else: 
   ?>
   <Row>
    <Cell ss:MergeAcross="5" ss:StyleID="sCellCenter"><Data ss:Type="String">Tidak ada jadwal cuti dokter ditemukan.</Data></Cell>
   </Row>
   <?php endif; ?>
  </Table>
 </Worksheet>
</Workbook>