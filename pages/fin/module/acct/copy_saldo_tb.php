<?php
include '../../conn/conn.php';
ini_set('date.timezone', 'Asia/Jakarta');

$no_coa = $_POST['no_coa'];
$beg_balance = $_POST['beg_balance'];
$debit = $_POST['debit'];
$credit = $_POST['credit'];
$end_balance = $_POST['end_balance'];
$copy_date = date("Y-m-d H:i:s");
$copy_user = $_POST['copy_user'];
$to_saldo = $_POST['to_saldo'];

$sqlx = mysqli_query($conn1,"SELECT to_saldo FROM tbl_bln_tb where from_saldo = '$to_saldo'");
$rowx = mysqli_fetch_array($sqlx);
$saldo_to = isset($rowx['to_saldo']) ? $rowx['to_saldo'] : 0;

$sqlupdate4 = "INSERT into sb_saldo_tb select * from sb_saldo_tb_temp";
				
$execute4 = mysqli_query($conn2, $sqlupdate4);


if(!$execute4){	
   die('Error: ' . mysqli_error());	
}else{
	$sqlupdate = "UPDATE sb_saldo_awal_tb
				INNER JOIN sb_saldo_tb_temp ON sb_saldo_tb_temp.no_coa = sb_saldo_awal_tb.no_coa
				SET sb_saldo_awal_tb.$saldo_to = sb_saldo_tb_temp.end_balance
				where sb_saldo_awal_tb.no_coa < '4' and sb_saldo_awal_tb.no_coa != '3.40.01'";
				
	$execute = mysqli_query($conn2, $sqlupdate);


	$sqly = mysqli_query($conn1,"SELECT sum(end_balance) sld_akhir from sb_saldo_tb_temp where no_coa >= '4' || no_coa = '3.40.01' ORDER BY no_coa asc");
	$rowy = mysqli_fetch_array($sqly);
	$sld_akhir = isset($rowy['sld_akhir']) ? $rowy['sld_akhir'] : 0;


	// TUTUP BUKU AKHIR TAHUN: kalau periode tujuan = Januari (awal tahun baru), Laba
	// Tahun Berjalan (3.40.01) di-NOL-kan dan akumulasinya ($sld_akhir) DIPINDAH ke
	// Laba Ditahan (3.30.01). Selain Januari: perilaku lama (3.40.01 = akumulasi laba
	// tahun berjalan; 3.30.01 tetap carry). Aturan yang sama sudah dipakai menu Copy
	// Saldo di aplikasi AP - lihat module/AP/copy_saldo_tb.php di sana.
	//
	// $sld_akhir memang SELURUH isi baris laba tahun berjalan: SUM(end_balance) untuk
	// no_coa >= '4' DITAMBAH 3.40.01 sendiri. Jadi yang pindah ke Laba Ditahan bukan
	// cuma laba tahun ini, tapi juga sisa tahun-tahun sebelumnya yang dulu tidak ikut
	// tertutup - dan memang itu yang benar, kalau tidak neracanya timpang sebesar sisa
	// itu.
	//
	// AMAN DIULANG: 3.30.01 dihitung dari end_balance di tabel temp + $sld_akhir, dua
	// -duanya dibaca ulang tiap kali dijalankan, jadi menjalankan Copy Saldo dua kali
	// untuk periode yang sama menghasilkan angka yang sama - bukan dobel. (Di log
	// sb_log_copsal_tb memang pernah ada periode yang ter-copy dua kali.)
	$isYearStart = (strncasecmp($saldo_to, 'Jan_', 4) === 0);
	if ($isYearStart) {
		// 3.30.01 = saldo akhir laba ditahan (dari temp) + laba tahun berjalan yg ditutup.
		$sqlupdate2 = "UPDATE sb_saldo_awal_tb sa
					INNER JOIN sb_saldo_tb_temp t ON t.no_coa = sa.no_coa
					SET sa.$saldo_to = t.end_balance + ($sld_akhir)
					where sa.no_coa = '3.30.01'";

		$execute2 = mysqli_query($conn2, $sqlupdate2);

		// 3.40.01 mulai lagi dari 0 di tahun baru.
		$sqlupdate3 = "UPDATE sb_saldo_awal_tb
					SET sb_saldo_awal_tb.$saldo_to = 0
					where sb_saldo_awal_tb.no_coa = '3.40.01'";

		$execute3 = mysqli_query($conn2, $sqlupdate3);
	} else {
		$sqlupdate2 = "UPDATE sb_saldo_awal_tb
					SET sb_saldo_awal_tb.$saldo_to = $sld_akhir
					where sb_saldo_awal_tb.no_coa = '3.40.01'";

		$execute2 = mysqli_query($conn2, $sqlupdate2);
	}


	$queryss3 = "INSERT INTO sb_log_copsal_tb (copy_user,copy_date,to_saldo)
	VALUES
	('$copy_user', '$copy_date', '$saldo_to')";

	$executess3 = mysqli_query($conn2, $queryss3);

	// BLOK MATI DIBUANG 3 Des 2026. Isinya dulu "DELETE from tbl_saldo_tb_temp"
	// - tabel milik aplikasi AP, BUKAN tabel menu ini. Tidak pernah jalan karena
	// dikomentari, tapi berbahaya dibiarkan: sekali ada yang membuka komentarnya,
	// menu ini akan mengosongkan tabel sementara aplikasi lain.
	//
	// SELURUH TULISAN BERKAS INI HARUS KE TABEL BERAWALAN sb_:
	//   sb_saldo_tb        arsip salinan saldo
	//   sb_saldo_awal_tb   saldo awal per bulan  <- yang paling penting
	//   sb_log_copsal_tb   catatan siapa & kapan
	// Yang dibaca dari luar cuma tbl_bln_tb (peta bulan, dipakai bersama semua
	// aplikasi, dan hanya dibaca). Jangan pernah menulis ke saldo_awal_tb atau
	// tbl_saldo_tb - itu milik aplikasi AP.
}

mysqli_close($conn2);

?>