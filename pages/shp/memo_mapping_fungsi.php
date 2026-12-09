<?php
// Aturan memilih baris memo_mapping_v2 (mapping COA memo EXIM) untuk satu baris memo_det.
// Dipakai approve_memo.php (jurnal MEMO-EXIM), konfirmasi_memo.php, ajax_modal_memo.php dan
// create-paymentvoucher-exim.php di modul finance, supaya semuanya memakai aturan yang sama:
//
// 1. Mapping berlaku per tahun (kolom tahun) berdasarkan TANGGAL MEMO: dipakai tahun mapping terbesar
//    yang <= tahun tgl_memo. Memo yang lebih tua dari mapping pertama memakai mapping tahun pertama.
//    Contoh: memo 2026 -> mapping 2026, memo 2027 -> mapping 2027, memo 2028 -> tetap 2027 sampai
//    mapping 2028 dibuat. Baris dengan tahun kosong tidak pernah dipakai.
//    Mapping satu tahun harus lengkap: baris yang tidak ada di tahun itu TIDAK diambil dari tahun sebelumnya.
//    Selama belum ada tahun sama sekali (kolom tahun belum dibuat / belum diisi, yaitu sebelum skrip SQL
//    mapping 2027 dijalankan) semua baris dipakai tanpa melihat tahun, sama seperti sebelum ada kolom tahun.
// 2. Harus sama: jenis transaksi, ditagihkan, kategori, sub kategori.
// 3. Item: dipilih baris dengan item yang persis, lalu baris dengan item kosong (= berlaku semua item),
//    lalu baris item lain di kombinasi yang sama. Pilihan terakhir ini meneruskan perilaku lama untuk
//    mapping 2026 yang tidak lengkap per item (mis. "Stamp" hanya diisi untuk 1 item tapi dipakai semua item).
//    Mapping 2027 lengkap untuk semua item sehingga memo 2027 selalu kena item yang persis.
//    Memo tanpa item (id_item 0) hanya boleh memakai baris dengan item kosong.
// 4. Profit center memo didahulukan. Mapping 2027 lengkap NAG & NAK; mapping lama hampir semua NAG
//    sehingga memo NAK tahun lama tetap dapat mapping NAG seperti sebelumnya.
// 5. Kalau masih lebih dari satu baris: status Y didahulukan, lalu id terkecil.
//
// Baris memo_det tanpa mapping tidak boleh di-approve (jurnalnya tidak lengkap). Mapping berstatus selain Y
// berarti baris itu memang tidak dijurnal (contoh PPN Bahan Baku di mapping 2026).

// Daftar tahun mapping yang ada, urut naik. $conn: koneksi mysqli, link mysql_*, atau null (link mysql_* default).
// Kosong kalau kolom tahun belum ada (query gagal) atau belum diisi.
function daftar_tahun_mapping_memo($conn = null)
{
	static $cache = null;
	if ($cache !== null) { return $cache; }
	$sql = "select distinct tahun from memo_mapping_v2 where tahun is not null order by tahun";
	$cache = array();
	if ($conn instanceof mysqli) {
		$rs = mysqli_query($conn, $sql);
		while ($rs && $r = mysqli_fetch_row($rs)) { $cache[] = (int) $r[0]; }
	} else {
		$rs = is_resource($conn) ? mysql_query($sql, $conn) : mysql_query($sql);
		while ($rs && $r = mysql_fetch_row($rs)) { $cache[] = (int) $r[0]; }
	}
	return $cache;
}

// Ekspresi SQL tahun mapping untuk tanggal memo $tgl (nama kolom, mis. a.tgl_memo).
// Ditulis sebagai CASE dari daftar tahun (bukan subquery) supaya index memo_mapping_v2 tetap terpakai.
function sql_tahun_mapping_memo($tgl, $daftar_tahun)
{
	if (count($daftar_tahun) == 0) { return "null"; }
	sort($daftar_tahun);
	$pertama = (int) array_shift($daftar_tahun);
	if (count($daftar_tahun) == 0) { return "$pertama"; }
	$sql = "case";
	foreach (array_reverse($daftar_tahun) as $t) { $sql .= " when year($tgl) >= " . (int) $t . " then " . (int) $t; }
	return "$sql else $pertama end";
}

// Ekspresi SQL id memo_mapping_v2 yang berlaku untuk baris memo_det $det milik memo_h $h (alias tabel).
// Hasil NULL berarti baris memo itu belum punya mapping. $daftar_tahun dari daftar_tahun_mapping_memo().
// id_sub_ctg di memo_mapping_v2 varchar sedangkan di memo_det angka: dibandingkan sebagai teks lewat concat()
// supaya index idx_tahun_kunci terpakai penuh (concat, bukan cast, supaya tidak kena "Illegal mix of collations").
function sql_id_mapping_memo($h, $det, $daftar_tahun)
{
	$w_tahun = count($daftar_tahun) == 0 ? "" : "mm.tahun = " . sql_tahun_mapping_memo("$h.tgl_memo", $daftar_tahun) . " and";
	return "(select mm.id from memo_mapping_v2 mm
		where $w_tahun mm.jns_trans = $h.jns_trans and mm.ditagihkan = $h.ditagihkan
		and mm.id_sub_ctg = concat($det.id_sub_ctg) and mm.id_ctg = $det.id_ctg
		and (ifnull(mm.id_item, '') = '' or ifnull($h.id_item, 0) <> 0)
		order by ifnull(mm.id_item = $h.id_item, 0) desc, ifnull(mm.id_item, '') = '' desc,
			ifnull(mm.profit_center = $h.profit_center, 0) desc, mm.status = 'Y' desc, mm.id
		limit 1)";
}

// Ekspresi SQL jumlah baris memo_det (tidak cancel) milik memo_h $h yang belum punya mapping
function sql_jml_det_tanpa_mapping_memo($h, $daftar_tahun)
{
	return "(select count(*) from memo_det dm where dm.id_h = $h.id_h and dm.cancel = 'N'
		and " . sql_id_mapping_memo($h, 'dm', $daftar_tahun) . " is null)";
}
