<?php
include '../../include/conn.php';
include '../forms/fungsi.php';
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['username'])) {
    echo json_encode(array(
        'status'  => 'error',
        'message' => 'Session habis, silakan login ulang.'
    ));
    exit();
}

// === PASANG BULK TOKEN DI SINI (sebelum proses data & query DB) ===
$bulk_token = isset($_POST['bulk_token']) ? trim($_POST['bulk_token']) : '';

if (!isset($_SESSION['processed_bulk_tokens'])) {
    $_SESSION['processed_bulk_tokens'] = array();
}

if ($bulk_token !== '') {
    if (in_array($bulk_token, $_SESSION['processed_bulk_tokens'], true)) {
        echo json_encode(array(
            'status'  => 'success',
            'message' => 'Data sudah diproses.'
        ));
        exit();
    }
    $_SESSION['processed_bulk_tokens'][] = $bulk_token;
    if (count($_SESSION['processed_bulk_tokens']) > 50) {
        array_shift($_SESSION['processed_bulk_tokens']);
    }
}
// ================================================================

$user   = $_SESSION['username'];
$mod    = isset($_POST['mod']) ? $_POST['mod'] : '';
$action = 'open';

$raw_ids = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : array();
$ids     = array();

foreach ($raw_ids as $id) {
    $id_int = (int)$id;
    if ($id_int > 0) {
        $ids[] = $id_int;
    }
}
$ids = array_unique($ids);

if (empty($ids)) {
    echo json_encode(array(
        'status'  => 'error',
        'message' => 'Tidak ada SO valid yang dipilih.'
    ));
    exit();
}

$id_list = implode(',', $ids);

// Ambil ID yang memenuhi syarat (sudah close_order='Y') - FOR UPDATE lock row
$sql_select = "SELECT id, kpno FROM act_costing WHERE id IN ($id_list) AND close_order = 'Y' FOR UPDATE";
$res_select = $con_new->query($sql_select);

if (!$res_select) {
    error_log('[BULK_OPEN] Gagal query data: ' . $con_new->error);
    echo json_encode(array(
        'status'  => 'error',
        'message' => 'Gagal query data: ' . $con_new->error
    ));
    exit();
}

$update_ids = array();
$history_data = array();

while ($row = $res_select->fetch_assoc()) {
    $update_ids[] = (int)$row['id'];
    $history_data[] = "(" . (int)$row['id'] . ", '" . $con_new->real_escape_string($row['kpno']) . "', '" . $con_new->real_escape_string($user) . "', '$action')";
}

// Kalau tidak ada yang perlu di-update, return early
if (empty($update_ids)) {
    echo json_encode(array(
        'status'  => 'success',
        'message' => 'Tidak ada SO yang perlu di-open (belum close atau tidak valid).'
    ));
    exit();
}

$update_id_list = implode(',', $update_ids);

// Update hanya ID yang benar-benar qualify
$sql_update = "UPDATE act_costing
               SET close_order = 'N'
               WHERE id IN ($update_id_list)";

$res_update = $con_new->query($sql_update);

if (!$res_update) {
    error_log('[BULK_OPEN] Gagal mengupdate data: ' . $con_new->error);
    echo json_encode(array(
        'status'  => 'error',
        'message' => 'Gagal mengupdate data: ' . $con_new->error
    ));
    exit();
}

$affected = $con_new->affected_rows;
// Prefix "X" agar insert_log TIDAK mengeksekusi query lagi (hanya log ke act_hist)
insert_log("X" . $sql_update, $user);

// Insert history HANYA untuk ID yang benar-benar di-update
if ($affected > 0 && !empty($history_data)) {
    $sql_history = "INSERT INTO close_order_history (id_act_cost, ws, username, action) VALUES " . implode(',', $history_data);

    if (!$con_new->query($sql_history)) {
        error_log('[BULK_OPEN] Gagal insert history: ' . $con_new->error);
    } else {
        // JANGAN panggil insert_log() untuk INSERT history!
        $log_query = "INSERT INTO act_hist (Trans_Date, Trans_Desc, Trans_Host) VALUES (NOW(), 'Bulk Open History: " . $con_new->real_escape_string($sql_history) . "', '" . $con_new->real_escape_string($user . '/' . $_SERVER['REMOTE_ADDR']) . "')";
        $con_new->query($log_query);
    }
}

echo json_encode(array(
    'status'  => 'success',
    'message' => $affected . ' Data Berhasil Di Open Order'
));
?>