<?php
ini_set('memory_limit', '512M');

if (isset($_GET['parfromv']))
{	$toexcel="Y";
	$rpt="mut";
	header("Content-type: application/octet-stream"); 
	header("Content-Disposition: attachment; filename=$rpt.xls");//ganti nama sesuai keperluan 
	header("Pragma: no-cache"); 
	header("Expires: 0");
}
else
{	$toexcel = "N"; }

$rscomp=mysql_fetch_array(mysql_query("select * from mastercompany"));
	$nm_company = $rscomp["company"];
	$st_company = $rscomp["status_company"];
	$logo_company = $rscomp["logo_company"];
// session_start();
if (empty($_SESSION['username'])) { header("location:../../index.php"); }

$user = $_SESSION['username']; #mendapatkan data id  dari method get
$sesi = $_SESSION['sesi'];;
if (isset($_GET['rptid'])) { $rpt = $_GET['rptid']; } else { $rpt = ""; }

if ($nm_company=="PT. Seyang Indonesia")
{$mattypenya = "";}
else
{$mattypenya = "";}


if  ($st_company!="KITE" AND $rpt=='brgjadistok') {$header_cap="LAPORAN PERTANGGUNGJAWABAN MUTASI BARANG JADI STOK";}


if (isset($_GET['parfromv']))
{	$tglf = $_GET['parfrom'];
	$perf = date('d F Y', strtotime($tglf));
	$tglt = $_GET['parto'];
	$pert = date('d F Y', strtotime($tglt));
}
else
{	$tglf = fd($_POST['txtfrom']);
	$perf = date('d F Y', strtotime($tglf));
	$tglt = fd($_POST['txtto']);
	$pert = date('d F Y', strtotime($tglt));

}
// Tanggal dipakai langsung di query, jadi dipastikan formatnya Y-m-d
$tglf = date('Y-m-d', strtotime($tglf));
$tglt = date('Y-m-d', strtotime($tglt));

   // if (isset($_POST['txtparitem'])) { $f_class=" and matclass='".$_POST['txtparitem']."'"; } else { $f_class=""; }


//----------------------------------------------------------------------------------------------------------------

//if (isset($_POST['txtparitem'])) { $f_class=" and matclass='".$_POST['txtparitem']."'"; } else { $f_class=""; }
$sql="X".$header_cap."-".$rpt." Dari ".$perf." s/d ".$pert;

insert_log($sql,$user);
?>

<html>
<head>
<title><?PHP echo $header_cap;?></title>
</head>
<body>
	<?PHP
	   

		if ($rpt=="hasil" OR $rpt=="hasilsl" OR $rpt=="hasilwip" OR $rpt=="hasilmes" OR $rpt=="hasilfg")
		{	echo "<form method='post' name='form' action='save_hasil_opname.php?tgl=$tglt&mode=$rpt'>"; }
		if ($rpt=='gb_bahanbaku')
		{ echo "GUDANG BERIKAT "; echo strtoupper($nm_company); }
		elseif ($st_company=="KITE")
		{ echo $header_cap; echo "<br>"; echo strtoupper($nm_company); }
		elseif ($st_company!="KITE" AND $rpt!="hasil" AND $rpt!="hasilsl" AND $rpt!="hasilwip" AND $rpt!="hasilmes" AND $rpt!="hasilfg")
		{ echo "KAWASAN BERIKAT "; echo strtoupper($nm_company); }
		if ($st_company!="KITE" AND $rpt!="hasil" AND $rpt!="hasilsl" AND $rpt!="hasilwip" AND $rpt!="hasilmes" AND $rpt!="hasilfg") { echo "<br>"; echo $header_cap; }
		if ($rpt!="hasil" AND $rpt!="hasilsl" AND $rpt!="hasilwip" AND $rpt!="hasilmes" AND $rpt!="hasilfg") 
		{ echo "<br>";
			echo "PERIODE "; echo strtoupper($perf); echo " S/D "; echo strtoupper($pert); 
			echo "<br>";
		}
		else
		{ if ($rpt=="hasil")
			{	echo "INPUT HASIL STOCK OPNAME BAHAN BAKU DAN PENOLONG PERIODE "; }
			else if ($rpt=="hasilsl")
			{	echo "INPUT HASIL STOCK OPNAME SCRAP / LIMBAH PERIODE "; }
			else if ($rpt=="hasilwip")
			{	echo "INPUT HASIL STOCK OPNAME BARANG DALAM PROSES PERIODE "; }
			else if ($rpt=="hasilmes")
			{	echo "INPUT HASIL STOCK OPNAME MESIN PERIODE "; }
			else if ($rpt=="hasilfg")
			{	echo "INPUT HASIL STOCK OPNAME BARANG JADI PERIODE "; }
			echo strtoupper($perf); echo " S/D "; echo strtoupper($pert); 
		}
	?>
<?PHP 
	if ($toexcel!="Y" AND $rpt!="hasil" AND $rpt!="hasilsl" AND $rpt!="hasilwip" AND $rpt!="hasilmes" AND $rpt!="hasilfg")

	{	
			// .xlsx lewat export_mutasi_brgjadistok_xlsx.php; .xls lama terpotong di 65.536 baris
			echo "<a class='btn btn-info btn-sm' href='export_mutasi_brgjadistok_xlsx.php?from=$tglf&to=$tglt'>Save To Excel</a>";
			echo "<br>";
	}
	
	if ($toexcel!="Y")
	{	// Layar: DataTable server-side, data diambil per halaman lewat ajax_mutasi_brgjadistok.php
		echo $tglf." - ".$tglt;
		echo "<table id='tbl_mut_brgjadistok' width='100%' border='1' style='font-size:12px;' class='table table-bordered table-striped'>";
	}
	elseif ($rpt=="hasil" OR $rpt=="hasilsl" OR $rpt=="hasilwip" OR $rpt=="hasilmes" OR $rpt=="hasilfg")
	{	echo "<table id='examplefix3' class='table table-bordered table-striped' style='font-size:11px;'>"; }
	else
	{	echo "<table id='examplefix3' width='100%' border='1' style='font-size:12px;' class='table table-bordered table-striped'>"; }

	include_once __DIR__."/mutasi_brgjadistok_sql.php";
	?>
	<thead>
	<tr>
		<th>NO.</th>
		<?php
			echo "<th>NO WS</th>";
			echo "<th>STYLE</th>";
			echo "<th>ID SO DET</th>";
			echo "<th>PRODUCT GROUP</th>";
			echo "<th>PRODUCT ITEM</th>";
			echo "<th>COLOR</th>";
			echo "<th>SIZE</th>";
			echo "<th>GRADE</th>";
			echo "<th>LOKASI</th>";
			echo "<th>NO CARTON</th>";
			echo "<th>SALDO AWAL</th>";
			echo "<th>PENERIMAAN (IN)</th>";
			echo "<th>KELUAR (OUT)</th>";
			echo "<th>SALDO AKHIR</th>";
		?>
	</tr>
	</thead>
<?php if ($toexcel!="Y") { ?>
</table>
<script>
// jQuery & DataTables baru dimuat di akhir index.php, jadi tabel dibuat setelah halaman selesai dimuat
document.addEventListener('DOMContentLoaded', function () {
	$('#tbl_mut_brgjadistok').DataTable({
		processing: true,
		serverSide: true,
		ordering: false,
		pageLength: 10,
		lengthMenu: [10, 25, 50, 100],
		searchDelay: 800,
		ajax: {
			url: 'ajax_mutasi_brgjadistok.php',
			type: 'POST',
			data: { tglfrom: '<?php echo $tglf; ?>', tglto: '<?php echo $tglt; ?>' }
		},
		columns: [
			{ data: 'no' },
			{ data: 'ws' },
			{ data: 'styleno' },
			{ data: 'id_so_det' },
			{ data: 'product_group' },
			{ data: 'product_item' },
			{ data: 'color' },
			{ data: 'size' },
			{ data: 'grade' },
			{ data: 'lokasi' },
			{ data: 'no_carton' },
			{ data: 'qty_awal' },
			{ data: 'qty_in' },
			{ data: 'qty_out' },
			{ data: 'saldo_akhir' }
		],
		columnDefs: [{ targets: '_all', defaultContent: '' }]
	});
});
</script>
<?php } else { ?>
  <tbody>
    <?php
	// Save To Excel: semua baris sekaligus, query & urutan sama dengan tabel di layar
	$rs_mut = mysql_query("select * from (".sql_mutasi_brgjadistok($tglf, $tglt).") a ".order_mutasi_brgjadistok());
	if (!$rs_mut) { echo "<tr><td colspan='15'>Gagal mengambil data mutasi: ".mysql_error()."</td></tr>"; }
    $no = 1;

    echo $tglf." - ".$tglt;
while ($rs_mut AND $x = mysql_fetch_assoc($rs_mut))
{ ?>
    <tr>
      <td><?php echo $no;?></td>
      <td><?php  echo($x['ws']);?></td>
      <td><?php  echo($x['styleno']);?></td>
      <td><?php  echo($x['id_so_det']);?></td>
      <td><?php  echo($x['product_group']);?></td>
      <td><?php  echo($x['product_item']);?></td>
      <td><?php  echo($x['color']);?></td>
      <td><?php  echo($x['size']);?></td>
      <td><?php  echo($x['grade']);?></td>
      <td><?php  echo($x['lokasi']);?></td>
      <td><?php  echo($x['no_carton']);?></td>
      <td><?php  echo round($x['qty_awal'], 2);?></td>
      <td><?php  echo round($x['qty_in'], 2);?></td>
      <td><?php  echo round($x['qty_out'], 2);?></td>
      <td><?php  echo round($x['saldo_akhir'], 2);?></td>
    </tr>
    <?php
 $no++;
 } ?>
  </tbody>
</table>
<?php } ?>
</body>
</html>