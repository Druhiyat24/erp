<?php
include '../../include/conn.php';
include 'fungsi.php';
include 'jurnal_bpb_fungsi.php';
session_start();
if (empty($_SESSION['username'])) {
	header("location:../../index.php");
}

$user = $_SESSION['username'];
$sesi = $_SESSION['sesi'];
$mod = $_GET['mod'];

if ($mod == 'simpan') {
	$tipe_konf	= nb($_POST['tipe_konf']);

	if ($tipe_konf == 'PENERIMAAN') {

		$cbotipe	= nb($_POST['cbotipe']);
		$dateinput	= date('Y-m-d H:i:s');

		if (!isset($_POST['itemchk'])) {
			$_SESSION['msg'] = "XTidak Ada Data Yang Harus Dikonfirmasi";
			echo "<script>window.location.href='index.php?mod=konfirmasi_new';</script>";
		} else {
			$ItemArray = $_POST['itemchk'];
			$BpbnoArray = $_POST['bpbno'];
			$ditolak = array();

			foreach ($ItemArray as $key => $value) {
				if ($value != "") {
					$txtbpbno 	= $BpbnoArray[$key];
					// sudah dikonfirmasi (tombol terklik 2x / halaman lama): lewati, supaya jurnalnya tidak dobel
					if (flookup("count(*)", "bpb", "bpbno='$txtbpbno' and confirm='N'") == 0) {
						continue;
					}
					// selain INHOUSE wajib sudah ada nomor daftar, yang masih kosong tidak dikonfirmasi
					if (belum_nomor_daftar("bpb", $txtbpbno)) {
						$ditolak[] = flookup("bpbno_int", "bpb", "bpbno='$txtbpbno'");
						continue;
					}
					$sql = "update bpb set confirm_by='$user',confirm='Y',confirm_date='$dateinput' 
					where bpbno='$txtbpbno'";
					insert_log($sql, $user);

					// Jurnal dibuat dari SQL yang sama dengan menu Repost Jurnal BPB -
					// lihat jurnal_bpb_fungsi.php. Cara lama menyusun jurnalnya di PHP dan
					// salah di tiga hal: nilai dibulatkan 2 desimal padahal kolomnya 4 desimal,
					// leg buyer 1.34.05 mengisi debit_idr tanpa dikali kurs, dan hanya grup
					// kategori pertama yang dijurnal kalau satu dokumen berisi campuran kategori.
					$no_bpb = flookup("bpbno_int", "bpb", "bpbno='$txtbpbno'");
					$jrn = jurnal_bpb_tulis($conn_li, $no_bpb);
					if (!$jrn['ok']) {
						die("Jurnal BPB " . $no_bpb . " GAGAL dibuat: " . $jrn['pesan']);
					}
					insert_log("Xjurnal otomatis BPB " . $no_bpb . ": " . $jrn['baris'] . " baris", $user);
				}
			}
			// pesan & kembali ke daftar setelah semua dokumen diproses (juga kalau semua dilewati karena nomor daftar kosong)
			if (count($ditolak) > 0) {
				$_SESSION['msg'] = "X" . count($ditolak) . " dokumen tidak dikonfirmasi, nomor daftar masih kosong: " . implode(", ", $ditolak);
			} else {
				$_SESSION['msg'] = "Data Berhasil Dikonfirmasi";
			}
			echo "<script>window.location.href='index.php?mod=konfirmasi_new';</script>";
		}
	} else if ($tipe_konf == 'PENGELUARAN') {
		$cbotipe	= nb($_POST['cbotipe']);
		$dateinput	= date('Y-m-d H:i:s');
		if (!isset($_POST['itemchk'])) {
			$_SESSION['msg'] = "XTidak Ada Data Yang Harus Dikonfirmasi";
			echo "<script>window.location.href='index.php?mod=konfirmasi_new';</script>";
		} else {
			$ItemArray = $_POST['itemchk'];
			$BppbnoArray = $_POST['bppbno'];

			foreach ($ItemArray as $key => $value) {
				if ($value != "") {
					$txtbppbno 	= $BppbnoArray[$key];
					// sudah dikonfirmasi (tombol terklik 2x / halaman lama): lewati, supaya jurnalnya tidak dobel
					if (flookup("count(*)", "bppb", "bppbno='$txtbppbno' and confirm='N'") == 0) {
						continue;
					}
					$sql = "update bppb set confirm_by='$user',confirm='Y',confirm_date='$dateinput' 
					where bppbno='$txtbppbno'";
					insert_log($sql, $user);

					// Jurnal dibuat dari SQL yang sama dengan menu Repost Jurnal BPB -
					// lihat jurnal_bpb_fungsi.php. Cara lama menyusun jurnalnya di PHP dan
					// salah di dua hal: leg buyer (1.34.05 / 8.07.01) tidak pernah ditulis
					// sama sekali, dan nilainya tidak dibulatkan sehingga bisa lebih dari 4
					// desimal lalu dipotong oleh kolomnya dan jurnalnya jadi selisih.
					$no_bppb = flookup("bppbno_int", "bppb", "bppbno='$txtbppbno'");
					$jrn = jurnal_bppb_tulis($conn_li, $no_bppb);
					if (!$jrn['ok']) {
						die("Jurnal BPPB " . $no_bppb . " GAGAL dibuat: " . $jrn['pesan']);
					}
					insert_log("Xjurnal otomatis BPPB " . $no_bppb . ": " . $jrn['baris'] . " baris", $user);
				}
				$_SESSION['msg'] = "Data Berhasil Dikonfirmasi";
				echo "<script>window.location.href='index.php?mod=konfirmasi_new';</script>";
			}
		}
	}
}
