<?php
// Fungsi bersama lampiran memo (tabel memo_file, folder shp/upload) untuk memo invoice dan non invoice:
// memo.php, memo_non_inv.php, memo_upload_modal.php, load_file.php, upload_file.php.
//
// Upload baru hanya boleh PDF dan Excel (xls, xlsx): ekstensi file harus salah satunya DAN isinya harus
// sesuai (memo_upload_isi_cocok), jadi file lain yang diganti namanya tetap ditolak. Lampiran lama jenis
// lain (rar, jpg, ...) tetap tampil dan bisa dibuka seperti biasa.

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

/* Ekstensi file yang boleh diupload sebagai lampiran memo. */
if (!function_exists('memo_upload_ekstensi_boleh')) {
  function memo_upload_ekstensi_boleh()
  {
    return array('pdf', 'xls', 'xlsx');
  }
}

/* Ekstensi (huruf kecil) dari nama file, '' kalau tidak ada. */
if (!function_exists('memo_upload_ekstensi')) {
  function memo_upload_ekstensi($nama)
  {
    return preg_match('/\.([A-Za-z0-9]+)$/', trim($nama), $m) ? strtolower($m[1]) : '';
  }
}

/* true kalau salah satu teks $daftar ada di file $path (dibaca bertahap per 1 MB, tidak sekaligus). */
if (!function_exists('memo_upload_cari_teks')) {
  function memo_upload_cari_teks($path, $daftar)
  {
    $fh = @fopen($path, 'rb');
    if (!$fh) { return false; }
    $sambung = 0;
    foreach ($daftar as $t) { $sambung = max($sambung, strlen($t) - 1); }
    $sisa = '';
    $ketemu = false;
    while (!$ketemu && !feof($fh)) {
      $potong = fread($fh, 1048576);
      if ($potong === false || $potong === '') { break; }
      $blok = $sisa . $potong;
      foreach ($daftar as $t) {
        if (strpos($blok, $t) !== false) { $ketemu = true; break; }
      }
      $sisa = $sambung > 0 ? substr($blok, -$sambung) : '';
    }
    fclose($fh);
    return $ketemu;
  }
}

/* true kalau isi file $path sesuai dengan ekstensinya $ext:
   - pdf : ada tanda "%PDF-" di 1024 byte pertama (aturan format PDF)
   - xlsx: file ZIP berisi xl/workbook.xml (cek ZIP saja kalau ekstensi zip PHP tidak ada)
   - xls : Excel 97-2003 biner (wadah OLE berisi stream Workbook/Book), atau xls hasil export web seperti
           laporan Excel ERP ini (tabel HTML / XML Spreadsheet 2003). */
if (!function_exists('memo_upload_isi_cocok')) {
  function memo_upload_isi_cocok($path, $ext)
  {
    $fh = @fopen($path, 'rb');
    if (!$fh) { return false; }
    $kepala = fread($fh, 8192);
    fclose($fh);
    if (!is_string($kepala) || $kepala === '') { return false; }

    if ($ext == 'pdf') {
      return strpos(substr($kepala, 0, 1024), '%PDF-') !== false;
    }
    if ($ext == 'xlsx') {
      if (substr($kepala, 0, 4) !== "PK\x03\x04") { return false; }
      if (!class_exists('ZipArchive')) { return true; }
      $zip = new ZipArchive();
      if ($zip->open($path) !== true) { return false; }
      $ada = $zip->locateName('xl/workbook.xml') !== false;
      $zip->close();
      return $ada;
    }
    if ($ext == 'xls') {
      if (substr($kepala, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") {
        // wadah OLE juga dipakai .doc/.ppt: pastikan ada stream "Workbook" (Excel 97+) atau "Book" (Excel 5/95)
        return memo_upload_cari_teks($path, array("W\0o\0r\0k\0b\0o\0o\0k\0\0\0", "B\0o\0o\0k\0\0\0"));
      }
      $teks = strtolower(ltrim(preg_replace('/^\xEF\xBB\xBF/', '', $kepala)));
      if (substr($teks, 0, 1) !== '<') { return false; }
      foreach (array('<table', '<html', '<!doctype html', 'urn:schemas-microsoft-com:office:spreadsheet') as $tanda) {
        if (strpos($teks, $tanda) !== false) { return true; }
      }
      return false;
    }
    return false;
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
    $ext = memo_upload_ekstensi($nama);
    if (!in_array($ext, memo_upload_ekstensi_boleh())) { return 'jenis file tidak diizinkan, hanya PDF atau Excel (xls, xlsx)'; }
    if ($ukuran <= 0) { return 'file kosong'; }
    if (!is_uploaded_file($tmp)) { return 'file tidak terkirim'; }
    if (!memo_upload_isi_cocok($tmp, $ext)) {
      return $ext == 'pdf' ? 'isi file bukan PDF (file lain yang diganti namanya jadi .pdf)'
                           : 'isi file bukan Excel (file lain yang diganti namanya jadi .' . $ext . ')';
    }
    return '';
  }
}

/* Nama fisik file baru di folder $folder: "<awalan angka>_<nama asli ter-rawurlencode>.<ekstensi>".
   Nama asli di-rawurlencode() supaya nama di disk selalu ASCII aman (lihat memo_file_url_name).
   Nama asli dipendekkan kalau terlalu panjang supaya muat di kolom memo_file.file_name dan
   path Windows (maks 260 karakter); awalan dinaikkan kalau nama itu sudah dipakai file lain. */
if (!function_exists('memo_upload_nama_fisik')) {
  function memo_upload_nama_fisik($nama_asli, $folder)
  {
    $nama = trim(preg_replace('~^.*[/\\\\]~', '', $nama_asli));  // buang path (browser lama)
    $ext = memo_upload_ekstensi($nama);
    $dasar = trim($ext === '' ? $nama : substr($nama, 0, -(strlen($ext) + 1)));
    $akhiran = $ext === '' ? '' : '.' . $ext;
    if ($dasar === '') { $dasar = 'dokumen'; }
    $huruf = preg_split('//u', $dasar, -1, PREG_SPLIT_NO_EMPTY);
    if ($huruf === false) { $huruf = str_split($dasar); }          // bukan UTF-8
    $awalan = time();
    // panjang nama maks 150, dan path lengkap (folder + nama) maks 250 karakter
    $maks = max(40, min(150, 250 - strlen($folder) - 1));
    while (count($huruf) > 1 && strlen($awalan . '_' . rawurlencode(implode('', $huruf)) . $akhiran) > $maks) {
      array_pop($huruf);
    }
    $sisa = rawurlencode(rtrim(implode('', $huruf))) . $akhiran;
    while (file_exists($folder . '/' . $awalan . '_' . $sisa)) { $awalan++; }
    return $awalan . '_' . $sisa;
  }
}
