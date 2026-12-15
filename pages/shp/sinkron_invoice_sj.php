<?php
// Tanggal SJ yang disesuaikan ke Tgl. Daftar (update dokumen pabean) ikut disamakan ke invoice yang sudah dibuat dari SJ itu.
// Dipanggil dari s_upd_dok_pab.php (pakai koneksi mysql_* dan insert_log dari forms/fungsi.php).
// Yang diubah:
//  - tanggal SJ per baris invoice: tbl_book_invoice_exim_det (invoice exim), tbl_invoice_detail (invoice AR) dan
//    tbl_invoice_detail_knitting (invoice AR knitting). Baris dicari dari nomor SJ (SJ-...) atau nomor internal,
//    karena invoice dokumen knitting memakai nomor OFC/OUT/..., GG/OUT/...
//  - tanggal invoice di header tbl_book_invoice.sj_date (yang tampil sebagai INV DATE di AR) beserta salinannya di
//    tbl_book_invoice_exim_pot.tgl_invoice dan tbl_book_invoice_exim_export_h.tgl_invoice, salinan hanya diubah kalau
//    isinya masih sama dengan tanggal lama (yang sudah diisi lain oleh user tidak disentuh)
//  - jurnal invoice: tbl_list_journal type_journal 'Invoice' dengan no_journal = nomor invoice (tanggalnya = sj_date invoice)
// Aturan:
//  - tanggal hanya dimajukan, tidak pernah dimundurkan (data yang tanggalnya sudah sama / lebih baru tidak disentuh)
//  - invoice CANCEL tidak disentuh (jurnal baliknya sudah ada)
//  - invoice yang tanggal lama atau tanggal barunya ada di periode yang sudah Closed (tbl_closing_periode) tidak diubah
//    sama sekali, dikembalikan sebagai peringatan supaya diurus finance
//  - perubahan satu invoice dalam 1 transaksi (berhasil semua atau batal semua)
// tbl_data_sales tidak diubah: dibangun ulang otomatis oleh event get_data_sales / get_data_knitting.
// Hasil: array('ubah' => nomor invoice yang diubah,
//              'tutup' => array(nomor invoice => periode closing), 'gagal' => array(nomor invoice => pesan error))
function sinkron_tgl_invoice_sj($trx_no, $no_int, $tgl, $user)
{	$hasil = array('ubah'=>array(), 'tutup'=>array(), 'gagal'=>array());
	if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $tgl) || trim($trx_no)=="") { return $hasil; }
	$no = "'".mysql_real_escape_string(trim($trx_no))."'";
	if (trim($no_int)!="") { $no .= ",'".mysql_real_escape_string(trim($no_int))."'"; }
	$det = array('tbl_book_invoice_exim_det', 'tbl_invoice_detail', 'tbl_invoice_detail_knitting');
	$sub = array();
	foreach ($det as $t) { $sub[] = "select id_book_invoice from $t where bppb_number in ($no)"; }
	$q = mysql_query("select id, no_invoice, sj_date from tbl_book_invoice
		where status<>'CANCEL' and id in (".implode(" union ", $sub).") order by id");
	if (!$q) { $hasil['gagal'][$trx_no] = 'cek invoice gagal: '.mysql_error(); return $hasil; }
	$daftar = array();
	while ($r = mysql_fetch_assoc($q)) { $daftar[] = $r; }
	foreach ($daftar as $r)
	{	$id = (int) $r['id'];
		$inv = $r['no_invoice'];
		// header bisa masih kosong (invoice exim yang masih DRAFT), yang kosong dibiarkan
		$lama = (string) $r['sj_date'];
		$maju_h = ($lama!="" && $lama!="0000-00-00" && $lama < $tgl);
		$perlu = $maju_h;
		foreach ($det as $t)
		{	if (!$perlu) { $perlu = (flookup("count(*)", $t, "id_book_invoice=$id and bppb_number in ($no) and sj_date<'$tgl'") > 0); }
		}
		if (!$perlu) { continue; }
		$cek = "'$tgl' between tgl_awal and tgl_akhir".($maju_h ? " or '$lama' between tgl_awal and tgl_akhir" : "");
		$tutup = flookup("group_concat(concat(bulan,'/',tahun) order by kode_closing separator ', ')", "tbl_closing_periode",
			"status_closing='Closed' and ($cek)");
		if ($tutup!="") { $hasil['tutup'][$inv] = $tutup; continue; }
		$sql = array();
		foreach ($det as $t)
		{	$sql[] = "update $t set sj_date='$tgl' where id_book_invoice=$id and bppb_number in ($no) and sj_date<'$tgl'";
		}
		if ($maju_h)
		{	$sql[] = "update tbl_book_invoice set sj_date='$tgl' where id=$id and sj_date='$lama'";
			$sql[] = "update tbl_book_invoice_exim_pot set tgl_invoice='$tgl' where id_book_invoice=$id and tgl_invoice='$lama'";
			$sql[] = "update tbl_book_invoice_exim_export_h set tgl_invoice='$tgl' where id_book_invoice=$id and tgl_invoice='$lama'";
			$sql[] = "update tbl_list_journal set tgl_journal='$tgl' where no_journal='".mysql_real_escape_string($inv)."'"
				." and type_journal='Invoice' and tgl_journal='$lama'";
		}
		mysql_query("start transaction");
		$gagal = "";
		$log = array();
		foreach ($sql as $s)
		{	if (!mysql_query($s)) { $gagal = mysql_error(); break; }
			// yang dicatat di act_hist hanya perintah yang benar-benar mengubah data
			if (mysql_affected_rows()>0) { $log[] = $s; }
		}
		if ($gagal!="")
		{	mysql_query("rollback");
			$hasil['gagal'][$inv] = substr($gagal, 0, 150);
			continue;
		}
		foreach ($log as $s) { insert_log("X".$s, $user); }
		mysql_query("commit");
		$hasil['ubah'][] = $inv;
	}
	return $hasil;
}
?>
