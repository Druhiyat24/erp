<?php
// Save To Excel Laporan Mutasi Barang Jadi Stok (mod=view_mut_brgjadistok, rptid=brgjadistok) dalam format .xlsx.
// Dulu halaman HTML disimpan sebagai .xls lewat index.php: isinya ikut seluruh layout halaman dan format .xls
// berhenti di 65.536 baris, padahal laporan ini bisa lebih dari 100 ribu baris, jadi isinya terpotong.
// Di sini sheet XML ditulis baris per baris ke file sementara lalu di-zip (ZipArchive), memori tetap kecil
// berapa pun jumlah barisnya. Query dan urutan sama dengan tabel di layar (mutasi_brgjadistok_sql.php).
// Dipanggil dari tombol Save To Excel di lap_in_brgjadistok.php (form) dan tampil_mutasi_brgjadistok.php (hasil).
// Parameter GET: from, to (format apa saja yang dikenali strtotime, mis. 01 Nov 2026 atau 2026-11-01).
ob_start(); // tahan output nyasar (spasi, notice) supaya tidak ikut masuk ke file xlsx
session_start();
$login = !empty($_SESSION['username']);
$user = $login ? $_SESSION['username'] : '';
session_write_close(); // lepas kunci sesi, export bisa makan waktu beberapa detik

if (!$login) { header("location:../../index.php"); exit; }

ini_set('memory_limit', '512M');
set_time_limit(600);

function xlsx_mutfg_gagal($pesan)
{
	while (ob_get_level()) { ob_end_clean(); }
	header('Content-Type: text/html; charset=utf-8');
	echo "<p>Export Excel gagal: " . htmlspecialchars($pesan) . "</p><p><a href='javascript:history.back()'>Kembali</a></p>";
	exit;
}

function xlsx_mutfg_tgl($v)
{
	$t = strtotime(trim($v));
	return $t ? date('Y-m-d', $t) : '';
}

// Teks untuk sel: wajib UTF-8 yang valid dan tanpa karakter kontrol, kalau tidak Excel menganggap file rusak
function xlsx_mutfg_teks($v)
{
	$v = (string) $v;
	if (!mb_check_encoding($v, 'UTF-8')) { $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252'); }
	$v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v);
	return htmlspecialchars($v, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

// Angka ditulis dengan titik desimal apa pun locale-nya, dibulatkan 2 desimal seperti tampilan di layar
function xlsx_mutfg_angka($v)
{
	$s = sprintf('%.2F', round((float) $v, 2));
	$s = rtrim(rtrim($s, '0'), '.');
	return ($s === '-0' || $s === '') ? '0' : $s;
}

// Satu baris sheet. $sel = array of array(nilai, jenis 's' teks / 'n' angka, style id)
function xlsx_mutfg_baris($r, $sel)
{
	static $kol = null;
	if ($kol === null) { $kol = range('A', 'Z'); }
	$xml = '<row r="' . $r . '">';
	foreach ($sel as $i => $c)
	{
		list($nilai, $jenis, $style) = $c;
		if ($nilai === null || $nilai === '') { continue; }
		$ref = $kol[$i] . $r;
		$s = $style ? ' s="' . $style . '"' : '';
		if ($jenis == 'n')
		{	$xml .= '<c r="' . $ref . '"' . $s . '><v>' . xlsx_mutfg_angka($nilai) . '</v></c>'; }
		else
		{	$xml .= '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">' . xlsx_mutfg_teks($nilai) . '</t></is></c>'; }
	}
	return $xml . "</row>\n";
}

$tglf = isset($_GET['from']) ? xlsx_mutfg_tgl($_GET['from']) : '';
$tglt = isset($_GET['to']) ? xlsx_mutfg_tgl($_GET['to']) : '';
if ($tglf == '' || $tglt == '') { xlsx_mutfg_gagal('Dari Tanggal / Sampai Tanggal tidak valid.'); }
if (!class_exists('ZipArchive')) { xlsx_mutfg_gagal('Ekstensi PHP zip belum aktif di server.'); }

include __DIR__ . "/../../include/conn.php";
include __DIR__ . "/fungsi.php";
include __DIR__ . "/mutasi_brgjadistok_sql.php";

$rscomp = mysql_fetch_array(mysql_query("select company, status_company from mastercompany"));
$header_cap = "LAPORAN PERTANGGUNGJAWABAN MUTASI BARANG JADI STOK";
$perf = strtoupper(date('d F Y', strtotime($tglf)));
$pert = strtoupper(date('d F Y', strtotime($tglt)));
insert_log("X" . $header_cap . "-brgjadistok Excel Dari " . $perf . " s/d " . $pert, $user);

mysql_set_charset('utf8');
// unbuffered: baris diambil satu per satu dari server, tidak ditampung semua di memori PHP
$rs = mysql_unbuffered_query("select * from (" . sql_mutasi_brgjadistok($tglf, $tglt) . ") a " . order_mutasi_brgjadistok());
if (!$rs) { xlsx_mutfg_gagal('Gagal mengambil data mutasi: ' . mysql_error()); }

$f_sheet = tempnam(sys_get_temp_dir(), 'mutfg');
$f_zip = tempnam(sys_get_temp_dir(), 'mutfg');
$fh = fopen($f_sheet, 'wb');
if (!$fh) { xlsx_mutfg_gagal('Tidak bisa membuat file sementara.'); }

// Kolom sama dengan tabel di layar. Jenis 'n' = angka (bisa dijumlah di Excel), selain itu teks
// supaya nilai seperti size atau no carton tidak diubah Excel (mis. 08 jadi 8).
$kolom = array(
	array('NO.', 'n', 7), array('NO WS', 's', 18), array('STYLE', 's', 30), array('ID SO DET', 'n', 11),
	array('PRODUCT GROUP', 's', 16), array('PRODUCT ITEM', 's', 22), array('COLOR', 's', 22), array('SIZE', 's', 8),
	array('GRADE', 's', 8), array('LOKASI', 's', 12), array('NO CARTON', 's', 11), array('SALDO AWAL', 'n', 12),
	array('PENERIMAAN (IN)', 'n', 14), array('KELUAR (OUT)', 'n', 13), array('SALDO AKHIR', 'n', 13),
);
$n_kol = count($kolom);
$kol_akhir = chr(ord('A') + $n_kol - 1);
$baris_header = 5;

$cols = '<cols>';
foreach ($kolom as $i => $k) { $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $k[2] . '" customWidth="1"/>'; }
$cols .= '</cols>';

fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
	. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
	. '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $baris_header . '" topLeftCell="A' . ($baris_header + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
	. $cols . '<sheetData>' . "\n");

$judul1 = ($rscomp['status_company'] == "KITE" ? "" : "KAWASAN BERIKAT ") . strtoupper($rscomp['company']);
fwrite($fh, xlsx_mutfg_baris(1, array(array($judul1, 's', 1))));
fwrite($fh, xlsx_mutfg_baris(2, array(array($header_cap, 's', 1))));
fwrite($fh, xlsx_mutfg_baris(3, array(array("PERIODE " . $perf . " S/D " . $pert, 's', 1))));

$sel = array();
foreach ($kolom as $k) { $sel[] = array($k[0], 's', 2); }
fwrite($fh, xlsx_mutfg_baris($baris_header, $sel));

$r = $baris_header;
$no = 1;
while ($x = mysql_fetch_assoc($rs))
{
	$r++;
	// id_so_det angka murni ditulis sebagai angka, selain itu tetap teks apa adanya
	$id_so_det = (ctype_digit((string) $x['id_so_det']) && strlen($x['id_so_det']) < 16) ? array($x['id_so_det'], 'n', 0) : array($x['id_so_det'], 's', 0);
	fwrite($fh, xlsx_mutfg_baris($r, array(
		array($no++, 'n', 0),
		array($x['ws'], 's', 0),
		array($x['styleno'], 's', 0),
		$id_so_det,
		array($x['product_group'], 's', 0),
		array($x['product_item'], 's', 0),
		array($x['color'], 's', 0),
		array($x['size'], 's', 0),
		array($x['grade'], 's', 0),
		array($x['lokasi'], 's', 0),
		array($x['no_carton'], 's', 0),
		array($x['qty_awal'], 'n', 0),
		array($x['qty_in'], 'n', 0),
		array($x['qty_out'], 'n', 0),
		array($x['saldo_akhir'], 'n', 0),
	)));
}
$err = mysql_error();
mysql_free_result($rs);
if ($err != '') { fclose($fh); @unlink($f_sheet); @unlink($f_zip); xlsx_mutfg_gagal('Gagal membaca data mutasi: ' . $err); }

fwrite($fh, '</sheetData><autoFilter ref="A' . $baris_header . ':' . $kol_akhir . max($r, $baris_header) . '"/>'
	. '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/></worksheet>');
fclose($fh);

$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
	. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
	. '<fonts count="2"><font><sz val="11"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="11"/><name val="Calibri"/><family val="2"/></font></fonts>'
	. '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
	. '<fill><patternFill patternType="solid"><fgColor rgb="FFD9D9D9"/><bgColor indexed="64"/></patternFill></fill></fills>'
	. '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
	. '<border><left style="thin"><color auto="1"/></left><right style="thin"><color auto="1"/></right><top style="thin"><color auto="1"/></top><bottom style="thin"><color auto="1"/></bottom><diagonal/></border></borders>'
	. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
	. '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
	. '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
	. '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf></cellXfs>'
	. '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

$zip = new ZipArchive();
if ($zip->open($f_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { @unlink($f_sheet); @unlink($f_zip); xlsx_mutfg_gagal('Tidak bisa membuat file xlsx.'); }
$zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
	. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
	. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
	. '<Default Extension="xml" ContentType="application/xml"/>'
	. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
	. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
	. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
	. '</Types>');
$zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
	. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
	. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
	. '</Relationships>');
$zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
	. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
	. '<sheets><sheet name="Mutasi Barang Jadi" sheetId="1" r:id="rId1"/></sheets>'
	. '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'Mutasi Barang Jadi\'!$A$' . $baris_header . ':$' . $kol_akhir . '$' . max($r, $baris_header) . '</definedName></definedNames>'
	. '</workbook>');
$zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
	. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
	. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
	. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
	. '</Relationships>');
$zip->addFromString('xl/styles.xml', $styles);
$zip->addFile($f_sheet, 'xl/worksheets/sheet1.xml');
if (!$zip->close()) { @unlink($f_sheet); @unlink($f_zip); xlsx_mutfg_gagal('Gagal menyusun file xlsx.'); }
@unlink($f_sheet);

$nama_file = "Mutasi_Barang_Jadi_Stok_" . $tglf . "_sd_" . $tglt . ".xlsx";
while (ob_get_level()) { ob_end_clean(); }
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nama_file . '"');
header('Content-Length: ' . filesize($f_zip));
header('Cache-Control: max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
readfile($f_zip);
@unlink($f_zip);
exit;
