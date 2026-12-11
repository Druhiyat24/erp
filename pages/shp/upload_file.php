<?php
include "../../include/conn.php";
include_once __DIR__ . "/memo_upload_fungsi.php";

session_start();

// Upload lampiran memo dari modal Upload Dokumen (memo invoice & non invoice).
// Hanya PDF dan Excel xls/xlsx (aturan di memo_upload_fungsi.php). Modal mengirim file satu per satu, tapi
// beberapa file dalam satu kiriman (file[]) juga diterima.
// Jawaban: "OK" kalau semua file tersimpan. Selain itu pesan penolakan per baris
// ("<nama file>: <alasan>") dan tidak ada satu file pun yang disimpan.

function memo_upload_selesai($pesan)
{
    echo $pesan;
    exit;
}

if (empty($_SESSION['username'])) {
    memo_upload_selesai("Sesi login sudah habis, silakan login ulang.");
}
$user = $_SESSION['username'];
$now  = date("Y-m-d H:i:s");
$status = 'POST';

// kiriman lebih besar dari post_max_size: PHP mengosongkan $_POST dan $_FILES
if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 0) {
    $batas = memo_upload_batas_byte();
    memo_upload_selesai("Ukuran file melebihi batas server" . ($batas > 0 ? " (maks " . memo_upload_format_ukuran($batas) . " per file)." : "."));
}

$id_h = isset($_POST['id_h']) ? (int) $_POST['id_h'] : 0;
$cek = $id_h > 0 ? mysqli_query($conn_li, "SELECT id_h FROM memo_h WHERE id_h = '$id_h'") : false;
if (!$cek || mysqli_num_rows($cek) == 0) {
    memo_upload_selesai("Memo tidak ditemukan, muat ulang halaman lalu coba lagi.");
}

if (!isset($_FILES['file']) || !is_array($_FILES['file']['name']) || count($_FILES['file']['name']) == 0) {
    memo_upload_selesai("Belum ada file yang dipilih.");
}

// 1. cek semua file dulu; satu saja ditolak, tidak ada yang disimpan
$siap = array();
$tolak = array();
foreach ($_FILES['file']['name'] as $key => $nama) {
    $tmp = $_FILES['file']['tmp_name'][$key];
    $alasan = memo_upload_cek_file($nama, $tmp, $_FILES['file']['error'][$key], $_FILES['file']['size'][$key]);
    if ($alasan != '') {
        $tolak[] = $nama . ": " . $alasan;
    } else {
        $siap[] = array($nama, $tmp);
    }
}
if (count($tolak) > 0) {
    memo_upload_selesai(implode("\n", $tolak));
}

// 2. pindahkan file ke folder upload; kalau ada yang gagal, yang sudah dipindah dihapus lagi
$folder = __DIR__ . "/upload";
$tersimpan = array();
foreach ($siap as $f) {
    $name = memo_upload_nama_fisik($f[0], $folder);
    if (!@move_uploaded_file($f[1], $folder . "/" . $name)) {
        foreach ($tersimpan as $t) { @unlink($folder . "/" . $t); }
        memo_upload_selesai($f[0] . ": gagal menyimpan file di server.");
    }
    $tersimpan[] = $name;
}

// 3. catat di memo_file dalam satu transaksi
$e_user = mysqli_real_escape_string($conn_li, $user);
mysqli_autocommit($conn_li, false);
foreach ($tersimpan as $name) {
    $e_name = mysqli_real_escape_string($conn_li, $name);
    $ok = mysqli_query($conn_li, "INSERT INTO memo_file (id_h, file_name, status, created_by, created_date)
                 VALUES ('$id_h','$e_name','$status','$e_user','$now')");
    if (!$ok) {
        mysqli_rollback($conn_li);
        mysqli_autocommit($conn_li, true);
        foreach ($tersimpan as $t) { @unlink($folder . "/" . $t); }
        memo_upload_selesai("Gagal mencatat file di database, silakan coba lagi.");
    }
}
mysqli_commit($conn_li);
mysqli_autocommit($conn_li, true);

echo "OK";
?>
