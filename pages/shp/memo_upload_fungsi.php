<?php
// Fungsi bersama lampiran memo (tabel memo_file, folder shp/upload) untuk memo invoice dan non invoice:
// memo.php, memo_non_inv.php, memo_upload_modal.php, load_file.php, upload_file.php.
//
// Upload baru hanya boleh PDF: nama file harus berakhiran .pdf DAN isinya benar-benar PDF (diawali tanda
// "%PDF-"), jadi file lain yang diganti namanya jadi .pdf tetap ditolak. Lampiran lama yang bukan PDF
// (rar, xlsx, jpg, ...) tetap tampil dan bisa dibuka seperti biasa.

/* ikon + warna sesuai jenis file, untuk daftar lampiran */
if (!function_exists('file_ico_class')) {
  function file_ico_class($filename)
  {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if ($ext == 'pdf')                                                { return array('is-pdf',   'fa-file-pdf-o'); }
    if (in_array($ext, array('jpg','jpeg','png','gif','bmp','webp'))) { return array('is-img',   'fa-file-image-o'); }
    if (in_array($ext, array('xls','xlsx','csv')))                    { return array('is-excel', 'fa-file-excel-o'); }
    if (in_array($ext, array('doc','docx')))                          { return array('is-word',  'fa-file-word-o'); }
    if (in_array($ext, array('zip','rar','7z')))                      { return array('is-zip',   'fa-file-archive-o'); }
    return array('', 'fa-file-o');
  }
}

/* Nama fisik file yang dipakai di URL (upload/<...>). Selalu di-rawurlencode():
   upload baru tersimpan di disk dengan '%' literal (mis. "a%20b.pdf"), jadi '%'
   harus jadi '%25' di URL; kalau tidak, Apache men-decode %20 jadi spasi dan 404. */
if (!function_exists('memo_file_url_name')) {
  function memo_file_url_name($file_name)
  {
    return rawurlencode($file_name);
  }
}

/* Nama yang ditampilkan ke user. Upload baru tersimpan ter-encode sehingga perlu
   di-decode dulu; upload lama sudah berupa teks asli, dan rawurldecode() pada teks
   tanpa karakter '%' tidak mengubah apa pun, jadi aman dipakai untuk keduanya. */
if (!function_exists('memo_file_display_name')) {
  function memo_file_display_name($clean_name)
  {
    return rawurldecode($clean_name);
  }
}

/* Nama tampilan langsung dari nama fisik: awalan "<angka>_" dibuang, sama dengan
   REGEXP_REPLACE(file_name, '^[0-9]+_', '') di daftar memo. */
if (!function_exists('memo_file_nama_tampil')) {
  function memo_file_nama_tampil($file_name)
  {
    return memo_file_display_name(preg_replace('/^[0-9]+_/', '', $file_name));
  }
}

/* Nilai ukuran php.ini (mis. "2000M", "8M", "512K") dalam byte. */
if (!function_exists('memo_upload_ke_byte')) {
  function memo_upload_ke_byte($nilai)
  {
    $nilai = trim($nilai);
    if ($nilai === '') { return 0; }
    $angka = (float) $nilai;
    $satuan = strtolower(substr($nilai, -1));
    if ($satuan == 'g') { $angka *= 1024 * 1024 * 1024; }
    if ($satuan == 'm') { $angka *= 1024 * 1024; }
    if ($satuan == 'k') { $angka *= 1024; }
    return $angka;
  }
}

/* Batas ukuran satu file upload (byte) menurut konfigurasi PHP server ini: yang terkecil dari
   upload_max_filesize dan post_max_size (dikurangi sedikit untuk isi form lain). 0 = tidak dibatasi.
   File dikirim satu per satu, jadi batas ini berlaku per file. */
if (!function_exists('memo_upload_batas_byte')) {
  function memo_upload_batas_byte()
  {
    $batas = array();
    $file = memo_upload_ke_byte(ini_get('upload_max_filesize'));
    $post = memo_upload_ke_byte(ini_get('post_max_size'));
    if ($file > 0) { $batas[] = $file; }
    if ($post > 0) { $batas[] = $post - min(64 * 1024, $post / 10); }
    return count($batas) == 0 ? 0 : min($batas);
  }
}

/* Ukuran byte jadi teks singkat, mis. "1,5 MB". */
if (!function_exists('memo_upload_format_ukuran')) {
  function memo_upload_format_ukuran($byte)
  {
    if ($byte >= 1024 * 1024 * 1024) { return str_replace('.', ',', round($byte / (1024 * 1024 * 1024), 1)) . ' GB'; }
    if ($byte >= 1024 * 1024)        { return str_replace('.', ',', round($byte / (1024 * 1024), 1)) . ' MB'; }
    if ($byte >= 1024)               { return round($byte / 1024) . ' KB'; }
    return ((int) $byte) . ' B';
  }
}

/* true kalau isi file $path benar-benar PDF: format PDF mensyaratkan tanda "%PDF-"
   di 1024 byte pertama file. */
if (!function_exists('memo_upload_isi_pdf')) {
  function memo_upload_isi_pdf($path)
  {
    $fh = @fopen($path, 'rb');
    if (!$fh) { return false; }
    $kepala = fread($fh, 1024);
    fclose($fh);
    return is_string($kepala) && strpos($kepala, '%PDF-') !== false;
  }
}

/* Cek satu file dari $_FILES. Hasil: pesan penolakan, atau '' kalau file boleh disimpan. */
if (!function_exists('memo_upload_cek_file')) {
  function memo_upload_cek_file($nama, $tmp, $error, $ukuran)
  {
    if ($error == UPLOAD_ERR_INI_SIZE || $error == UPLOAD_ERR_FORM_SIZE) {
      $batas = memo_upload_batas_byte();
      return 'ukuran file melebihi batas server' . ($batas > 0 ? ' (maks ' . memo_upload_format_ukuran($batas) . ' per file)' : '');
    }
    if ($error == UPLOAD_ERR_PARTIAL) { return 'file terkirim tidak lengkap, silakan upload ulang'; }
    if ($error == UPLOAD_ERR_NO_FILE) { return 'file tidak terkirim'; }
    if ($error != UPLOAD_ERR_OK)      { return 'server gagal menerima file (kode ' . (int) $error . ')'; }
    if (!preg_match('/\.pdf$/i', trim($nama))) { return 'bukan file PDF, hanya PDF yang boleh diupload'; }
    if ($ukuran <= 0) { return 'file kosong'; }
    if (!is_uploaded_file($tmp)) { return 'file tidak terkirim'; }
    if (!memo_upload_isi_pdf($tmp)) { return 'isi file bukan PDF (file lain yang diganti namanya jadi .pdf)'; }
    return '';
  }
}

/* Nama fisik file baru di folder $folder: "<awalan angka>_<nama asli ter-rawurlencode>.pdf".
   Nama asli di-rawurlencode() supaya nama di disk selalu ASCII aman (lihat memo_file_url_name).
   Nama asli dipendekkan kalau terlalu panjang supaya muat di kolom memo_file.file_name dan
   path Windows (maks 260 karakter); awalan dinaikkan kalau nama itu sudah dipakai file lain. */
if (!function_exists('memo_upload_nama_fisik')) {
  function memo_upload_nama_fisik($nama_asli, $folder)
  {
    $nama = preg_replace('~^.*[/\\\\]~', '', $nama_asli);          // buang path (browser lama)
    $dasar = trim(preg_replace('/\.pdf$/i', '', trim($nama)));
    if ($dasar === '') { $dasar = 'dokumen'; }
    $huruf = preg_split('//u', $dasar, -1, PREG_SPLIT_NO_EMPTY);
    if ($huruf === false) { $huruf = str_split($dasar); }          // bukan UTF-8
    $awalan = time();
    // panjang nama maks 150, dan path lengkap (folder + nama) maks 250 karakter
    $maks = max(40, min(150, 250 - strlen($folder) - 1));
    while (count($huruf) > 1 && strlen($awalan . '_' . rawurlencode(implode('', $huruf)) . '.pdf') > $maks) {
      array_pop($huruf);
    }
    $sisa = rawurlencode(rtrim(implode('', $huruf))) . '.pdf';
    while (file_exists($folder . '/' . $awalan . '_' . $sisa)) { $awalan++; }
    return $awalan . '_' . $sisa;
  }
}
