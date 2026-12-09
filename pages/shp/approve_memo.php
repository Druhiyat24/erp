<?php
// Approve memo pembayaran (dipanggil dari tombol Approve di Konfirmasi Memo, shp/index.php).
// Status memo jadi APPROVED dan jurnal MEMO-EXIM dibuat dari mapping COA (memo_mapping_v2).
// Mapping dipilih sesuai aturan di memo_mapping_fungsi.php (per tahun tgl_memo, item, profit center).
// Memo yang masih punya baris tanpa mapping ditolak supaya jurnalnya tidak kurang baris.
// Balasan "OK" = berhasil; "GAGAL: ..." = pesan untuk ditampilkan ke user.
include "../../include/conn.php";
include "fungsi.php";
include_once __DIR__ . "/memo_mapping_fungsi.php";
ini_set('date.timezone', 'Asia/Jakarta');
session_start();

$no_memo = isset($_REQUEST['no_memo']) ? trim($_REQUEST['no_memo']) : '';
$user = isset($_SESSION['username']) ? $_SESSION['username'] : '';
session_write_close();
if ($user == '') { echo "GAGAL: sesi login habis, silakan login ulang."; exit; }
if ($no_memo == '') { echo "GAGAL: nomor memo kosong."; exit; }
$no_memo_sql = mysqli_real_escape_string($conn_li, $no_memo);
$user_sql = mysqli_real_escape_string($conn_li, $user);
$app_date = date("Y-m-d H:i:s");

$rs_memo = mysqli_query($conn_li, "select id_h, status from memo_h where nm_memo = '$no_memo_sql'");
$memo = $rs_memo ? mysqli_fetch_assoc($rs_memo) : null;
if (!$memo) { echo "GAGAL: memo $no_memo tidak ditemukan."; exit; }
if (strtoupper($memo['status']) != 'DRAFT') { echo "GAGAL: memo $no_memo berstatus $memo[status], yang bisa di-approve hanya memo DRAFT."; exit; }

// baris memo yang belum punya mapping COA
$id_mapping = sql_id_mapping_memo('a', 'mdet', daftar_tahun_mapping_memo($conn_li));
$rs_kurang = mysqli_query($conn_li, "select distinct mdet.nm_ctg, mdet.nm_sub_ctg from memo_h a
	inner join memo_det mdet on mdet.id_h = a.id_h and mdet.cancel = 'N'
	where a.id_h = '$memo[id_h]' and $id_mapping is null");
if (!$rs_kurang) { echo "GAGAL: cek mapping memo $no_memo error: " . mysqli_error($conn_li); exit; }
$kurang = array();
while ($k = mysqli_fetch_assoc($rs_kurang)) { $kurang[] = $k['nm_ctg'] . ' - ' . $k['nm_sub_ctg']; }
if (count($kurang) > 0) {
	echo "GAGAL: memo $no_memo belum punya mapping COA (Master Mapping Memo) untuk: " . implode(', ', $kurang);
	exit;
}

mysqli_begin_transaction($conn_li);
$sql = "update memo_h set status='APPROVED',approved_by='$user_sql',approved_date = '$app_date' where nm_memo = '$no_memo_sql' and status = 'DRAFT'";
$query = mysqli_query($conn_li,$sql);
if (!$query || mysqli_affected_rows($conn_li) != 1) {
	mysqli_rollback($conn_li);
	echo "GAGAL: status memo $no_memo tidak bisa diubah (mungkin sudah di-approve user lain).";
	exit;
}
$sql_jurnal = "insert into tbl_list_journal
(no_journal,tgl_journal,type_journal,no_coa,nama_coa,no_costcenter,nama_costcenter,reff_doc,reff_date,faktur_pajak,buyer,no_ws,curr,rate,debit,credit,debit_idr,credit_idr,status,keterangan,create_by,create_date,approve_by,approve_date,cancel_by,cancel_date,profit_center,supplier)
(select nm_memo,tgl_memo,'MEMO-EXIM' type_journal,no_coa,nama_coa,id_cc,cc_name,inv_vendor no_reff,'' reff_date,faktur_pajak,buyer,'-' no_ws, curr,IF(curr = 'IDR',1,COALESCE(rate,1)) rate,'0' debit, total credit, '0' debit_idr, (total * IF(curr = 'IDR',1,COALESCE(rate,1))) credit_idr, 'APPROVED' status, keterangan, user,date_input,'$user_sql' app_by, '$app_date' app_date, '' cancel_by, '' cancel_date,profit_center,supplier from (select *,sum(biaya) total from (select a.id_h,a.nm_memo,a.tgl_memo,map.no_coa_cre no_coa,map.nama_coa_cre nama_coa,map.id_cc,map.cc_name,mb.supplier buyer,a.curr,mdet.biaya biaya,UPPER(CONCAT('HANDLING ',a.jns_trans,' (',ms.supplier, '), BUYER ',mb.supplier,', ',inv_vendor)) keterangan,a.user,a.date_input ,map.status,mdet.inv_vendor,mdet.faktur_pajak,a.profit_center,ms.supplier supplier from memo_h a inner join mastersupplier ms on a.id_supplier = ms.id_supplier inner join mastersupplier mb on a.id_buyer = mb.id_supplier inner join memo_det mdet on mdet.id_h = a.id_h left join master_memo_item it on it.id = a.id_item left join memo_mapping_v2 map on map.id = $id_mapping left join master_pc mp on mp.kode_pc = a.profit_center where mdet.cancel = 'N' and map.status = 'Y' and mdet.nm_sub_ctg != 'VAT' and a.nm_memo = '$no_memo_sql' GROUP BY mdet.id order by mdet.id) a left join (select tanggal,rate from masterrate where v_codecurr = 'PAJAK' AND curr = 'USD') b on b.tanggal = a.tgl_memo GROUP BY a.inv_vendor) a)
UNION
(select nm_memo,tgl_memo,'MEMO-EXIM' type_journal,no_coa,nama_coa,id_cc,cc_name,inv_vendor no_reff,'' reff_date,faktur_pajak,buyer,'-' no_ws, curr,IF(curr = 'IDR',1,COALESCE(rate,1)) rate,'0' debit, total credit, '0' debit_idr, (total * IF(curr = 'IDR',1,COALESCE(rate,1))) credit_idr, 'APPROVED' status, keterangan, user,date_input,'$user_sql' app_by, '$app_date' app_date, '' cancel_by, '' cancel_date,profit_center,supplier from (select *,sum(biaya) total from (select a.id_h,a.nm_memo,a.tgl_memo,map.no_coa_cre no_coa,map.nama_coa_cre nama_coa,map.id_cc,map.cc_name,mb.supplier buyer,a.curr,mdet.biaya biaya,UPPER(CONCAT('HANDLING ',a.jns_trans,' (',ms.supplier, '), BUYER ',mb.supplier,', ',inv_vendor)) keterangan,a.user,a.date_input ,map.status,mdet.inv_vendor,mdet.faktur_pajak,a.profit_center,ms.supplier supplier from memo_h a inner join mastersupplier ms on a.id_supplier = ms.id_supplier inner join mastersupplier mb on a.id_buyer = mb.id_supplier inner join memo_det mdet on mdet.id_h = a.id_h left join master_memo_item it on it.id = a.id_item left join memo_mapping_v2 map on map.id = $id_mapping left join master_pc mp on mp.kode_pc = a.profit_center where mdet.cancel = 'N' and map.status = 'Y' and mdet.nm_sub_ctg = 'VAT' and a.nm_memo = '$no_memo_sql' GROUP BY mdet.id order by mdet.id) a left join (select tanggal,rate from masterrate where v_codecurr = 'PAJAK' AND curr = 'USD') b on b.tanggal = a.tgl_memo GROUP BY a.inv_vendor) a)
UNION
(select nm_memo,tgl_memo,'MEMO-EXIM' type_journal,no_coa,nama_coa,id_cc,cc_name,inv_vendor no_reff,'' reff_date,faktur_pajak,buyer,'-' no_ws, curr,IF(curr = 'IDR',1,COALESCE(rate,1)) rate,biaya debit, '0' credit, (biaya * IF(curr = 'IDR',1,COALESCE(rate,1))) debit_idr, '0' credit_idr, 'APPROVED' status, keterangan, user,date_input,'$user_sql' app_by, '$app_date' app_date, '' cancel_by, '' cancel_date,profit_center,supplier from (select * from (select a.id_h,a.nm_memo,a.tgl_memo,map.no_coa,map.nama_coa,map.id_cc,map.cc_name,mb.supplier buyer,a.curr,mdet.biaya,UPPER(CONCAT(mdet.nm_sub_ctg,' (',ms.supplier, '), BUYER ',mb.supplier, ', ',a.jns_trans, ', ',inv_vendor)) keterangan,a.user,a.date_input ,map.status,mdet.inv_vendor,mdet.faktur_pajak,a.profit_center,ms.supplier supplier from memo_h a inner join mastersupplier ms on a.id_supplier = ms.id_supplier inner join mastersupplier mb on a.id_buyer = mb.id_supplier inner join memo_det mdet on mdet.id_h = a.id_h left join master_memo_item it on it.id = a.id_item left join memo_mapping_v2 map on map.id = $id_mapping left join master_pc mp on mp.kode_pc = a.profit_center where mdet.cancel = 'N' and map.status = 'Y' and a.nm_memo = '$no_memo_sql' GROUP BY mdet.id order by mdet.id_h) a left join (select tanggal,rate from masterrate where v_codecurr = 'PAJAK' AND curr = 'USD') b on b.tanggal = a.tgl_memo) a)";
$query_jurnal = mysqli_query($conn_li,$sql_jurnal);
if (!$query_jurnal) {
	$err = mysqli_error($conn_li);
	mysqli_rollback($conn_li);
	echo "GAGAL: jurnal memo $no_memo gagal dibuat: $err";
	exit;
}
mysqli_commit($conn_li);
echo "OK";
?>
