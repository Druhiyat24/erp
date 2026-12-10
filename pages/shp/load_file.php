<?php
include "../../include/conn.php";
include_once __DIR__ . "/memo_upload_fungsi.php";

session_start();

// Daftar lampiran memo yang sudah tersimpan, untuk bagian "Dokumen tersimpan" di modal Upload Dokumen.
// Tampilannya sama dengan dropdown lampiran di daftar memo (kelas .file-item-clean di memo.php).

$id = isset($_POST['id_h']) ? (int) $_POST['id_h'] : 0;

$q = mysqli_query($conn_li, "SELECT id, file_name, created_by, created_date FROM memo_file
	WHERE id_h = '$id' AND status != 'CANCEL' ORDER BY id");

if (!$q || mysqli_num_rows($q) == 0) {
    echo "<div class='mu-kosong'><i class='fa fa-folder-open-o'></i> Belum ada dokumen untuk memo ini</div>";
    exit;
}

while ($d = mysqli_fetch_assoc($q)) {
    list($ico_cls, $ico_fa) = file_ico_class($d['file_name']);
    $url_name = memo_file_url_name($d['file_name']);
    $display_name = memo_file_nama_tampil($d['file_name']);
    $sub = htmlspecialchars(trim($d['created_by']));
    if (!empty($d['created_date'])) {
        $sub = ($sub === '' ? '' : $sub . ' &middot; ') . date('d M Y H:i', strtotime($d['created_date']));
    }
    $nama_html = htmlspecialchars($display_name, ENT_QUOTES);
    echo "<div class='file-item-clean'>
            <span class='file-ico $ico_cls'><i class='fa $ico_fa'></i></span>
            <a class='file-meta' target='_blank' title='$nama_html' href='upload/$url_name'>
              <span class='file-name'>$nama_html</span>"
              . ($sub !== '' ? "<span class='file-sub'>$sub</span>" : "") . "
            </a>
            <a class='file-dl-btn' href='upload/$url_name' download='$nama_html' title='Download file'><i class='fa fa-download'></i></a>
            <button type='button' class='btn-cancel-file' data-id='" . (int) $d['id'] . "' title='Cancel file'>&times;</button>
          </div>";
}
?>
