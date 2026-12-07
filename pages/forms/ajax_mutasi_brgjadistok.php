<?php
// Data tabel Laporan Mutasi Barang Jadi Stok (tampil_mutasi_brgjadistok.php) untuk DataTables server-side:
// tiap permintaan hanya mengambil satu halaman, total baris dari FOUND_ROWS() pada query yang sama.
session_start();
$login = !empty($_SESSION['username']);
session_write_close(); // lepas kunci sesi, query bisa makan waktu beberapa detik

header('Content-Type: application/json');
$draw = isset($_POST['draw']) ? intval($_POST['draw']) : 0;

function kirim_mutasi_brgjadistok($draw, $total, $data, $error = '')
{
	$json = array('draw' => $draw, 'recordsTotal' => $total, 'recordsFiltered' => $total, 'data' => $data);
	if ($error != '') { $json['error'] = $error; }
	echo json_encode($json, JSON_PARTIAL_OUTPUT_ON_ERROR);
	exit;
}

if (!$login) { kirim_mutasi_brgjadistok($draw, 0, array(), 'Sesi login habis, silakan login ulang.'); }

include __DIR__ . "/../../include/conn.php";
include __DIR__ . "/mutasi_brgjadistok_sql.php";
mysql_set_charset('utf8');

$tglf = date('Y-m-d', strtotime($_POST['tglfrom']));
$tglt = date('Y-m-d', strtotime($_POST['tglto']));
$start = max(0, intval($_POST['start']));
$length = intval($_POST['length']);
if ($length < 1 || $length > 500) { $length = 10; }

$where = "";
$cari = isset($_POST['search']['value']) ? trim($_POST['search']['value']) : "";
if ($cari != "")
{
	$cari = mysql_real_escape_string($cari);
	$kondisi = array();
	foreach (array('ws', 'styleno', 'id_so_det', 'product_group', 'product_item', 'color', 'size', 'grade', 'lokasi', 'no_carton') as $kolom)
	{	$kondisi[] = "a.$kolom like '%$cari%'"; }
	$where = "where (" . implode(" or ", $kondisi) . ")";
}

$rs = mysql_query("select sql_calc_found_rows * from (" . sql_mutasi_brgjadistok($tglf, $tglt) . ") a $where "
	. order_mutasi_brgjadistok() . " limit $start, $length");
if (!$rs) { kirim_mutasi_brgjadistok($draw, 0, array(), 'Gagal mengambil data mutasi: ' . mysql_error()); }

$total = mysql_fetch_assoc(mysql_query("select found_rows() n"));

$data = array();
$no = $start + 1;
while ($x = mysql_fetch_assoc($rs))
{
	$data[] = array(
		'no' => $no++,
		'ws' => $x['ws'],
		'styleno' => $x['styleno'],
		'id_so_det' => $x['id_so_det'],
		'product_group' => $x['product_group'],
		'product_item' => $x['product_item'],
		'color' => $x['color'],
		'size' => $x['size'],
		'grade' => $x['grade'],
		'lokasi' => $x['lokasi'],
		'no_carton' => $x['no_carton'],
		'qty_awal' => round($x['qty_awal'], 2),
		'qty_in' => round($x['qty_in'], 2),
		'qty_out' => round($x['qty_out'], 2),
		'saldo_akhir' => round($x['saldo_akhir'], 2),
	);
}

kirim_mutasi_brgjadistok($draw, intval($total['n']), $data);
