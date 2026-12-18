<?php
include '../../include/conn.php';
include 'fungsi.php';
include 'journal_interface.php';
include 'jurnal_bpb_fungsi.php';
session_start();
if (empty($_SESSION['username'])) {
	header("location:../../index.php");
}
$user = $_SESSION['username'];
$mod = $_GET['mod'];

$rscomp = mysql_fetch_array(mysql_query("select * from mastercompany"));
$gen_nomor_int = $rscomp["gen_nomor_int"];
$auto_jurnal = $rscomp["auto_jurnal"];

$cridt = $_POST['txttglcut'];

$arrnya = explode(":", $_POST['txtsjno']);
$txtbppbno = $arrnya[1];
$nm_tbl = $arrnya[0];
if ($nm_tbl == "bpb") {
	$nm_fld = "bpbno";
} else {
	$nm_fld = "bppbno";
}

$cekri = substr($txtbppbno, -1, 1);
if ($nm_tbl == "bpb" && $cekri == "R") {
	$cekdata = flookup("bpbno_int", "bpb", "bpbno='$txtbppbno' limit 1");
	$cekmat = substr($cekdata, 0, 2);
	if ($cekmat == "GK") {
		$qty_temp = ",qty=qty_temp";
	} else {
		$qty_temp = "";
	}
} else {
	$qty_temp = "";
}
$tgl_cfm = date('Y-m-d H-i-s');

// penerimaan (bpb) selain INHOUSE wajib sudah ada nomor daftar (diisi lewat update dokumen pabean). Dicek sebelum ada data yang diubah.
// pengeluaran (bppb) tidak dibatasi
if ($nm_tbl == "bpb" && belum_nomor_daftar($nm_tbl, $txtbppbno)) {
	$no_int_konf = flookup($nm_fld."_int", $nm_tbl, "$nm_fld='$txtbppbno'");
	$_SESSION['msg'] = "XNomor daftar ".(($no_int_konf != "") ? $no_int_konf : $txtbppbno)." masih kosong, update dokumen pabean terlebih dahulu";
	echo "<script>window.location.href='index.php?mod=$mod&tgldt=$cridt';</script>";
	exit;
}

// dokumen yang sudah tidak punya baris confirm='N' (tombol terklik 2x / halaman lama) tidak
// diproses lagi, supaya jurnalnya tidak dobel. Daftar konfirmasi hanya menampilkan dokumen
// confirm='N', termasuk yang dikonfirmasi ulang setelah Reverse BPB.
if (flookup("count(*)", $nm_tbl, "$nm_fld='$txtbppbno' and confirm='N'") == 0) {
	$_SESSION['msg'] = "XDokumen ".$txtbppbno." sudah dikonfirmasi";
	echo "<script>window.location.href='index.php?mod=$mod&tgldt=$cridt';</script>";
	exit;
}


// {	
// 	{	
// 		{	$sql = "update $nm_tbl set confirm_by='$user',confirm='Y',confirm_date='$tgl_cfm' 
// 				where $nm_fld='$txtbppbno'";
// 			insert_log($sql,$user);
// 		}
// 	}
// 	if($nm_tbl=="bpb" and $auto_jurnal=="Y")
// 	{	$bpbno_int=flookup("bpbno_int","bpb","bpbno='$txtbppbno'");	
// 		insert_bpb_gr($bpbno_int);
// 	}
// 	$_SESSION['msg'] = "Data Berhasil Dikonfirmasi";
// 	echo "<script>window.location.href='index.php?mod=$mod&mode=$mode';</script>";
// }




if (!isset($_POST['itemchk'])) {
	$_SESSION['msg'] = "XTidak Ada Data Yang Harus Dikonfirmasi";
	echo "<script>window.location.href='index.php?mod=$mod';</script>";
} else {
	$ItemArray = $_POST['itemchk'];
	// Buat log perubahan data (dashboard) - cuma buat konfirmasi/approve bppb FG/OUT.
	// Di-grup per (bppbno_int + so_number + product item), bukan digabung jadi 1 baris
	// per SJ - biar tiap kombinasi SO/item punya baris log sendiri.
	$fgout_grup_qty = array();
	$fgout_grup_total = array();
	$fgout_grup_price = array();
	$fgout_grup_curr = array();
	foreach ($ItemArray as $key => $value) {
		$chk = $value;
		$id_item = $key;
		if ($chk == "on") {
			if ($nm_tbl == "bppb") {
				$cekfg = mysql_query("
					SELECT c.bppbno_int, c.qty, c.price, a.so_no, a.curr, e.product_item, c.jenis_trans
					FROM bppb c
					INNER JOIN so_det b ON b.id = c.id_so_det
					INNER JOIN so a ON a.id = b.id_so
					INNER JOIN act_costing d ON d.id = a.id_cost
					INNER JOIN masterproduct e ON e.id = d.id_product
					WHERE c.bppbno = '$txtbppbno' AND c.id_item = '$id_item'
				");
				while ($datafg = mysql_fetch_array($cekfg)) {
					// Cuma FG/OUT dengan jenis_trans "Penjualan ..." (Ekspor/Lokal) yang
					// dianggap penjualan beneran dan ikut ke-log ke dashboard - shipment
					// lain (Pengiriman Sample, Pengiriman Hasil Perbaikan, Retur ke
					// Produksi, dll) bukan penjualan jadi tidak boleh kehitung sebagai
					// penambah nilai sales.
					if (substr($datafg['bppbno_int'], 0, 6) == 'FG/OUT' && strpos((string) $datafg['jenis_trans'], 'Penjualan') === 0) {
						$grup_key = $datafg['bppbno_int'].'|'.$datafg['so_no'].'|'.$datafg['product_item'];
						if (!isset($fgout_grup_total[$grup_key])) { $fgout_grup_qty[$grup_key] = 0; $fgout_grup_total[$grup_key] = 0; }
						$fgout_grup_qty[$grup_key] += $datafg['qty'];
						$fgout_grup_total[$grup_key] += $datafg['qty'] * $datafg['price'];
						$fgout_grup_price[$grup_key] = $datafg['price']; // ambil yang terakhir sebagai referensi
						$fgout_grup_curr[$grup_key] = $datafg['curr'];
					}
				}
			}

			$sql = "update $nm_tbl set confirm_by='$user',confirm='Y',confirm_date='$tgl_cfm' $qty_temp
			where $nm_fld='$txtbppbno' and id_item='$id_item'";
			insert_log($sql, $user);
		}
	}
	foreach ($fgout_grup_total as $grup_key => $total_grup) {
		$grup_parts = explode('|', $grup_key, 3);
		$docnum_log       = $grup_parts[0];
		$so_number_log    = nb($grup_parts[1]);
		$product_item_log = nb($grup_parts[2]);
		$qty_grup   = $fgout_grup_qty[$grup_key];
		$price_grup = $fgout_grup_price[$grup_key];
		$curr_grup  = $fgout_grup_curr[$grup_key];

		$log_created_at = date('Y-m-d H:i:s');
		$sql_log = "INSERT INTO tbl_data_change_log (doc_number,so_number,product_item,source_table,action,field_name,qty_old,qty_new,price_old,price_new,total_old,total_new,curr,profit_center,created_by,created_at)
			VALUES ('$docnum_log','$so_number_log','$product_item_log','bppb','Confirm SJ FG/OUT','total','0','$qty_grup','0','$price_grup','0','$total_grup','$curr_grup','NAG','$user','$log_created_at')";
		mysql_query($sql_log);
	}
	if ($nm_tbl == "bpb") {
		// Jurnal dibuat dari SQL yang sama dengan menu Repost Jurnal BPB -
		// lihat jurnal_bpb_fungsi.php. Cara lama menyusun jurnalnya di PHP dan
		// salah di tiga hal: nilai dibulatkan 2 desimal padahal kolomnya 4 desimal,
		// leg buyer 1.34.05 mengisi debit_idr tanpa dikali kurs, dan hanya grup
		// kategori pertama yang dijurnal kalau satu dokumen campuran kategori.
		$bpbno_int = flookup("bpbno_int", "bpb", "bpbno='$txtbppbno'");
		$jrn = jurnal_bpb_tulis($conn_li, $bpbno_int);
		if (!$jrn['ok']) {
			die("Jurnal BPB " . $bpbno_int . " GAGAL dibuat: " . $jrn['pesan']);
		}
		insert_log("Xjurnal otomatis BPB " . $bpbno_int . ": " . $jrn['baris'] . " baris", $user);
	} else {

		// Jurnal dibuat dari SQL yang sama dengan menu Repost Jurnal BPB -
		// lihat jurnal_bpb_fungsi.php. Cara lama menyusun jurnalnya di PHP dan
		// salah di dua hal: leg buyer (1.34.05 / 8.07.01) tidak pernah ditulis
		// sama sekali, dan nilainya tidak dibulatkan sehingga bisa lebih dari 4
		// desimal lalu dipotong oleh kolomnya dan jurnalnya jadi selisih.
		$bppbno_int = flookup("bppbno_int", "bppb", "bppbno='$txtbppbno'");
		$jrn = jurnal_bppb_tulis($conn_li, $bppbno_int);
		if (!$jrn['ok']) {
			die("Jurnal BPPB " . $bppbno_int . " GAGAL dibuat: " . $jrn['pesan']);
		}
		insert_log("Xjurnal otomatis BPPB " . $bppbno_int . ": " . $jrn['baris'] . " baris", $user);

	}

	$_SESSION['msg'] = "Data Berhasil Dikonfirmasi";
	echo "<script>window.location.href='index.php?mod=$mod&mode=$mode&tgldt=$cridt';</script>";
}
