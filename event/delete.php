<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/db.php";
require_once "../config/csrf.php";

/* CR-03: only accept a POST form with a valid CSRF token */
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    http_response_code(403);
    die("Invalid request.");
}

$event_id = (int)($_POST['id'] ?? 0);
$user_id  = $_SESSION['user_id'];

/* Fetch event to verify ownership */
$stmt = $conn->prepare(
    "SELECT user_id FROM events WHERE id = ?"
);
$stmt->bind_param("i", $event_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

/* Access control */
if (!$event || $event['user_id'] != $user_id) {
    die("Access denied");
}

/* BEGIN TRANSACTION */
$conn->begin_transaction();

try {

    /* 1. DELETE REGISTRATIONS FIRST */
    $stmt = $conn->prepare(
        "DELETE FROM registrations WHERE event_id = ?"
    );
    $stmt->bind_param("i", $event_id);
    $stmt->execute();

    /* 2. DELETE EVENT */
    $stmt = $conn->prepare(
        "DELETE FROM events WHERE id = ?"
    );
    $stmt->bind_param("i", $event_id);
    $stmt->execute();

    /* COMMIT */
    $conn->commit();

    header("Location: my_events.php");
    exit;

} catch (Exception $e) {

    /* ROLLBACK IF ERROR */
    $conn->rollback();
    die("Failed to delete event.");

}
