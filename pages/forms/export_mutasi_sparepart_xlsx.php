<?php
// Export excel Laporan Mutasi Sparepart (mod=7778) dalam format .xlsx, pengganti lap_mut_sparepart_new_exc.php (.xls).
// File .xls lama berupa tabel HTML: angka seperti 10.4 dibaca Excel sesuai region PC, di region desimal koma
// titiknya dianggap ribuan. Di .xlsx angka tersimpan sebagai angka asli sehingga aman di region mana pun.
// Query sama dengan tabel di layar (mutasi_sparepart_sql.php). Dipanggil dari tombol Export excel di
// lap_mut_sparepart_new.php. Parameter GET: from, to (mis. 01 Nov 2026).
ob_start(); // tahan output nyasar supaya tidak ikut masuk ke file xlsx
session_start();
$login = !empty($_SESSION['username']);
session_write_close();
if (!$login) { header("location:../../index.php"); exit; }

ini_set('memory_limit', '512M');
set_time_limit(600);

include __DIR__ . "/xlsx_sederhana.php";

$from = isset($_GET['from']) ? strtotime($_GET['from']) : false;
$to = isset($_GET['to']) ? strtotime($_GET['to']) : false;
if (!$from || !$to) { XlsxSederhana::gagal('Tanggal Awal / Tanggal Akhir tidak valid.'); }
$fromcri = date('Y-m-d', $from);
$tocri = date('Y-m-d', $to);

include __DIR__ . "/../../include/conn.php";
include __DIR__ . "/mutasi_sparepart_sql.php";
mysql_set_charset('utf8');

$xl = new XlsxSederhana('Mutasi Sparepart',
	array(
		array('No', 'n', 6), array('Id Item', 'n', 9), array('Kode Barang', 's', 16), array('Nama Barang', 's', 60),
		array('Saldo Awal', 'n', 13), array('Penerimaan', 'n', 13), array('Pengeluaran', 'n', 13),
		array('Saldo Akhir', 'n', 13), array('Unit', 's', 9),
	),
	array('LAPORAN MUTASI SPAREPARTS', 'Periode : ' . date('d M Y', $from) . ' - ' . date('d M Y', $to)));

// unbuffered: baris diambil satu per satu dari server, tidak ditampung semua di memori PHP
$rs = mysql_unbuffered_query(sql_mutasi_sparepart($fromcri, $tocri));
if (!$rs) { XlsxSederhana::gagal('Gagal mengambil data mutasi sparepart: ' . mysql_error()); }
$no = 1;
while ($d = mysql_fetch_assoc($rs))
{
	$xl->baris(array($no++, $d['id_item'], $d['kode_brg'], $d['nama_brg'],
		$d['saldo_awal'], $d['qtyrcv'], $d['qtyout'], $d['qty_akhir'], $d['unit']));
}
$err = mysql_error();
mysql_free_result($rs);
if ($err != '') { XlsxSederhana::gagal('Gagal membaca data mutasi sparepart: ' . $err); }

$xl->kirim('Laporan_Mutasi_Sparepart_' . $fromcri . '_sd_' . $tocri . '.xlsx');
