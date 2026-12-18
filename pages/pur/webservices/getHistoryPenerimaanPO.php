<?php
// History penerimaan barang (BPB) untuk satu PO, dikirim sebagai JSON. Hanya membaca data.
// id    = po_header.id (is_po=Y) atau po_header_draft.id (is_po=N)
if (session_id() == '') { session_start(); }
header('Content-Type: application/json');

function hp_out($arr) {
	echo json_encode($arr, defined('JSON_PARTIAL_OUTPUT_ON_ERROR') ? JSON_PARTIAL_OUTPUT_ON_ERROR : 0);
	exit();
}

if (empty($_SESSION['username'])) { hp_out(array('status' => 'error', 'message' => 'Session habis, silakan login ulang.')); }
include __DIR__ .'/../../../include/conn.php';

$id    = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_po = (isset($_GET['is_po']) && $_GET['is_po'] == 'N') ? 'N' : 'Y';

// PO asal: draft dicari lewat po_header.id_draft
$where_po = ($is_po == 'N') ? "a.id_draft = '$id'" : "a.id = '$id'";
$po_list = array();
$q = mysqli_query($conn_li, "SELECT a.id, a.pono, a.podate, s.supplier
	FROM po_header a LEFT JOIN mastersupplier s ON s.id_supplier = a.id_supplier
	WHERE $where_po AND $id > 0");
while ($q && $r = mysqli_fetch_assoc($q)) { $po_list[$r['id']] = $r; }

if (count($po_list) == 0) {
	hp_out(array('status' => 'empty', 'message' => 'PO belum terbit (masih draft), jadi belum ada penerimaan barang.'));
}
$ids = implode(',', array_map('intval', array_keys($po_list)));

// Qty PO per satuan (item yang tidak cancel)
$summary = array();
$q = mysqli_query($conn_li, "SELECT unit, SUM(qty) qty FROM po_item WHERE id_po IN ($ids) AND cancel = 'N' GROUP BY unit");
while ($q && $r = mysqli_fetch_assoc($q)) {
	$summary[$r['unit']] = array('unit' => $r['unit'], 'qty_po' => (float)$r['qty'], 'qty_bpb' => 0, 'qty_good' => 0, 'qty_reject' => 0);
}

$sql = "SELECT b.id, IFNULL(NULLIF(b.bpbno_int,''), b.bpbno) bpbno, b.bpbdate, b.pono,
			IFNULL(NULLIF(b.kpno,''), (SELECT ac.kpno FROM jo_det jod
				INNER JOIN so ON jod.id_so = so.id
				INNER JOIN act_costing ac ON so.id_cost = ac.id
				WHERE jod.id_jo = pi.id_jo LIMIT 1)) kpno,
			mi.goods_code,
			CONCAT_WS(' ', mi.itemdesc, NULLIF(NULLIF(TRIM(mi.color),''),'-'), NULLIF(NULLIF(TRIM(mi.size),''),'-')) itemdesc,
			IFNULL(b.qty,0) qty, IFNULL(b.qty_reject,0) qty_reject, b.unit, b.invno, b.lotno,
			TRIM(CONCAT(IFNULL(b.jenis_dok,''),' ',IFNULL(b.bcno,''))) dok_bc, b.username
		FROM bpb b
		INNER JOIN po_item pi ON pi.id = b.id_po_item
		LEFT JOIN masteritem mi ON mi.id_item = b.id_item
		WHERE pi.id_po IN ($ids)
			AND IFNULL(b.cancel,'N') != 'Y' AND IFNULL(b.is_cancel,'N') != 'Y'
		ORDER BY b.bpbdate, b.bpbno, b.id";
$q = mysqli_query($conn_li, $sql);

$rows = array();
while ($q && $r = mysqli_fetch_assoc($q)) {
	$qty    = (float)$r['qty'];
	$reject = (float)$r['qty_reject'];
	$rows[] = array(
		'bpbno'      => $r['bpbno'],
		'bpbdate'    => $r['bpbdate'],
		'pono'       => $r['pono'],
		'kpno'       => (string)$r['kpno'],
		'goods_code' => (string)$r['goods_code'],
		'itemdesc'   => (string)$r['itemdesc'],
		'qty'        => $qty,
		'qty_good'   => $qty - $reject,
		'qty_reject' => $reject,
		'unit'       => (string)$r['unit'],
		'invno'      => (string)$r['invno'],
		'lotno'      => (string)$r['lotno'],
		'dok_bc'     => $r['dok_bc'],
		'username'   => (string)$r['username'],
	);
	$u = $r['unit'];
	if (!isset($summary[$u])) {
		$summary[$u] = array('unit' => $u, 'qty_po' => 0, 'qty_bpb' => 0, 'qty_good' => 0, 'qty_reject' => 0);
	}
	$summary[$u]['qty_bpb']    += $qty;
	$summary[$u]['qty_good']   += $qty - $reject;
	$summary[$u]['qty_reject'] += $reject;
}

// Rekap per baris PO (item + WS): qty PO vs qty terima / good / reject.
// Item PO mengikuti pdfPO: PO jenis M -> masteritem.id_gen, jenis lain -> masteritem.id_item
$items = array();
$sql = "SELECT pi.id_gen, pi.unit,
			(SELECT ac.kpno FROM jo_det jod
				INNER JOIN so ON jod.id_so = so.id
				INNER JOIN act_costing ac ON so.id_cost = ac.id
				WHERE jod.id_jo = pi.id_jo LIMIT 1) kpno,
			IF(ph.jenis = 'M',
				(SELECT CONCAT_WS(' ', m.itemdesc, NULLIF(TRIM(m.add_info),'')) FROM masteritem m WHERE m.id_gen = pi.id_gen ORDER BY m.id_item LIMIT 1),
				(SELECT CONCAT_WS(' ', m.itemdesc, NULLIF(NULLIF(TRIM(m.color),''),'-'), NULLIF(NULLIF(TRIM(m.size),''),'-')) FROM masteritem m WHERE m.id_item = pi.id_gen)
			) itemdesc,
			IF(ph.jenis = 'M', '',
				(SELECT m.goods_code FROM masteritem m WHERE m.id_item = pi.id_gen)) goods_code,
			SUM(IF(pi.cancel = 'N', pi.qty, 0)) qty_po,
			SUM(IFNULL(rcv.qty,0)) qty_bpb,
			SUM(IFNULL(rcv.qty_reject,0)) qty_reject
		FROM po_item pi
		INNER JOIN po_header ph ON ph.id = pi.id_po
		LEFT JOIN (
			SELECT b.id_po_item, SUM(IFNULL(b.qty,0)) qty, SUM(IFNULL(b.qty_reject,0)) qty_reject
			FROM bpb b
			INNER JOIN po_item p2 ON p2.id = b.id_po_item
			WHERE p2.id_po IN ($ids)
				AND IFNULL(b.cancel,'N') != 'Y' AND IFNULL(b.is_cancel,'N') != 'Y'
			GROUP BY b.id_po_item
		) rcv ON rcv.id_po_item = pi.id
		WHERE pi.id_po IN ($ids)
		GROUP BY ph.jenis, pi.id_gen, pi.unit, pi.id_jo
		HAVING qty_po > 0 OR qty_bpb > 0";
$q = mysqli_query($conn_li, $sql);
while ($q && $r = mysqli_fetch_assoc($q)) {
	$items[] = array(
		'kpno'       => (string)$r['kpno'],
		'key'        => $r['id_gen'].'|'.$r['unit'],
		'goods_code' => (string)$r['goods_code'],
		'itemdesc'   => (string)$r['itemdesc'],
		'unit'       => (string)$r['unit'],
		'qty_po'     => (float)$r['qty_po'],
		'qty_bpb'    => (float)$r['qty_bpb'],
		'qty_good'   => (float)$r['qty_bpb'] - (float)$r['qty_reject'],
		'qty_reject' => (float)$r['qty_reject'],
	);
}

hp_out(array(
	'status'  => 'ok',
	'items'   => $items,
	'po'      => array_values($po_list),
	'summary' => array_values($summary),
	'rows'    => $rows,
));
?>
