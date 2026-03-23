<?php
session_start();
include __DIR__ . '/../../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'MSWDO') {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

header('Content-Type: application/json');

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit();
}

try {
    $conn->begin_transaction();

    /* Verify it's actually archived */
    $check = $conn->prepare("SELECT beneficiary_id FROM beneficiaries WHERE beneficiary_id=? AND status='archived'");
    $check->bind_param("i", $id);
    $check->execute();
    if (!$check->get_result()->fetch_assoc()) {
        echo json_encode(['success' => false, 'message' => 'Record not found or not archived']);
        exit();
    }
    $check->close();

    /* Delete related records (FK order) */
    foreach ([
        'beneficiary_sectors',
        'beneficiary_subcategories',
        'family_composition',
        'dswd_assistance',
        'general_intake',
    ] as $table) {
        $stmt = $conn->prepare("DELETE FROM $table WHERE beneficiary_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }

    /* Get client_id before deleting beneficiary */
    $res = $conn->prepare("SELECT client_id FROM beneficiaries WHERE beneficiary_id=?");
    $res->bind_param("i", $id);
    $res->execute();
    $row = $res->get_result()->fetch_assoc();
    $res->close();
    $client_id = $row['client_id'] ?? null;

    /* Delete beneficiary */
    $stmt = $conn->prepare("DELETE FROM beneficiaries WHERE beneficiary_id=? AND status='archived'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    /* Delete client if exists and not linked to other beneficiaries */
    if ($client_id) {
        $chk = $conn->prepare("SELECT COUNT(*) AS c FROM beneficiaries WHERE client_id=?");
        $chk->bind_param("i", $client_id);
        $chk->execute();
        $cnt = $chk->get_result()->fetch_assoc()['c'];
        $chk->close();
        if ($cnt == 0) {
            $del = $conn->prepare("DELETE FROM clients WHERE client_id=?");
            $del->bind_param("i", $client_id);
            $del->execute();
            $del->close();
        }
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Record permanently purged.']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
