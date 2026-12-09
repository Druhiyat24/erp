<?php
include '../../conn/conn.php';
ini_set('date.timezone', 'Asia/Jakarta');
// Tambah 1 baris mapping COA memo dari menu Mapping Memo > Edit.
// Mapping berlaku per tahun tanggal memo (aturan pemilihan: pages/shp/memo_mapping_fungsi.php).
// Balasan kosong = berhasil, selain itu pesan untuk ditampilkan ke user.

function isi_post($nama)
{
	return isset($_POST[$nama]) ? trim($_POST[$nama]) : '';
}
function esc_map($nilai)
{
	global $conn1;
	return mysqli_real_escape_string($conn1, $nilai);
}

// id disimpan sebagai angka bersih ("5", bukan "05"): approve memo mencocokkan id_sub_ctg sebagai teks
$id_ctg = isi_post('id_ctg') == '' ? '' : (string) (int) isi_post('id_ctg');
$nm_ctg = esc_map(isi_post('nm_ctg'));
$id_sub_ctg = isi_post('id_sub_ctg') == '' ? '' : (string) (int) isi_post('id_sub_ctg');
$nm_sub_ctg = esc_map(isi_post('nm_sub_ctg'));
$jns_trans = esc_map(isi_post('jns_trans'));
$ditagihkan = esc_map(isi_post('ditagihkan'));
$id_item = isi_post('id_item') == '' ? '' : (string) (int) isi_post('id_item');
$no_coa = esc_map(isi_post('no_coa'));
$no_cc = esc_map(isi_post('no_cc'));
$tahun = (int) isi_post('tahun');
$profit_center = esc_map(isi_post('profit_center'));
$no_coa_cre = esc_map(isi_post('no_coa_cre'));
if ($no_coa_cre == '') { $no_coa_cre = '2.18.02'; }
$keterangan = '=SUB KATEGORI" "(VENDOR)", "(BUYER)", "JENIS TRANSAKSI", "INVOICE VENDOR"';

if ($tahun < 2000 || $tahun > 2100) { echo "Tahun mapping tidak valid."; exit; }
if ($id_sub_ctg == '' || $jns_trans == '' || $ditagihkan == '' || $no_coa == '') {
	echo "Sub kategori, jenis transaksi, ditagihkan dan COA wajib diisi.";
	exit;
}

// kombinasi yang sama di tahun yang sama tidak boleh dobel (approve memo hanya memakai satu baris)
$cek = mysqli_fetch_array(mysqli_query($conn1,"select count(*) n from memo_mapping_v2 where tahun = '$tahun'
	and jns_trans = '$jns_trans' and ditagihkan = '$ditagihkan' and id_ctg = '$id_ctg' and id_sub_ctg = '$id_sub_ctg'
	and ifnull(id_item, '') = '$id_item' and ifnull(profit_center, '') = '$profit_center'"));
if ($cek['n'] > 0) {
	echo "Mapping tahun $tahun dengan jenis transaksi, ditagihkan, item dan profit center yang sama sudah ada.";
	exit;
}

$sqlx = mysqli_query($conn1,"select no_coa,nama_coa from mastercoa_v2 where no_coa = '$no_coa'");
$rowx = mysqli_fetch_array($sqlx);
$nama_coa = esc_map($rowx['nama_coa']);

$sqlk = mysqli_query($conn1,"select no_coa,nama_coa from mastercoa_v2 where no_coa = '$no_coa_cre'");
$rowk = mysqli_fetch_array($sqlk);
$nama_coa_cre = esc_map($rowk['nama_coa']);

$sqly = mysqli_query($conn1,"select no_cc,cc_name from b_master_cc where status = 'Active' and no_cc = '$no_cc'");
$rowy = mysqli_fetch_array($sqly);
$cc_name = esc_map($rowy['cc_name']);

$sqlz = mysqli_query($conn1,"select id,item_name from master_memo_item where aktif = 'Y' and id = '$id_item'");
$rowz = mysqli_fetch_array($sqlz);
$item_name = esc_map($rowz['item_name']);

$query = "INSERT INTO memo_mapping_v2 (tahun,jns_trans,ditagihkan,id_ctg,nm_ctg,id_sub_ctg,nm_sub_ctg,id_item,item_name,no_coa,nama_coa,no_coa_cre,nama_coa_cre,id_cc,cc_name,keterangan,status,profit_center)
VALUES
	('$tahun', '$jns_trans', '$ditagihkan', '$id_ctg', '$nm_ctg', '$id_sub_ctg', '$nm_sub_ctg','$id_item','$item_name','$no_coa','$nama_coa','$no_coa_cre','$nama_coa_cre'," . ($no_cc == '' ? "NULL,NULL" : "'$no_cc','$cc_name'") . ",'$keterangan','Y'," . ($profit_center == '' ? "NULL" : "'$profit_center'") . ")";

$execute = mysqli_query($conn2,$query);

if(!$execute){
   die('Error: ' . mysqli_error($conn2));
}else{
	// echo 'Data Saved Successfully With No Cash In '; echo $kode;
}

mysqli_close($conn2);
?>
