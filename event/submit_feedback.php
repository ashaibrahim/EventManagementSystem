<?php
session_start();
require_once "../config/db.php";
require_once "../includes/NotificationService.php";
require_once "../includes/feedback_helper.php";
require_once "../config/csrf.php";

/* CR-03: login, valid form and attendance are required */
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    http_response_code(403);
    die("Invalid request.");
}

$user_id  = $_SESSION['user_id'];
$event_id = (int)($_POST['event_id'] ?? 0);
$rating   = (int)($_POST['rating'] ?? 0);
$feedback = trim($_POST['feedback'] ?? '');

if ($rating < 1 || $rating > 5) {
    die("Please choose a rating from 1 to 5.");
}

$reason = feedbackNotAllowedReason($conn, $user_id, $event_id);
if ($reason !== "") {
    die(htmlspecialchars($reason));
}

// Save feedback
$stmt = $conn->prepare("
    INSERT INTO event_feedback (event_id, user_id, rating, feedback)
    VALUES (?, ?, ?, ?)
");
$stmt->bind_param("iiis", $event_id, $user_id, $rating, $feedback);
$stmt->execute();
$stmt->close();

// Get organizer
$eventStmt = $conn->prepare("SELECT user_id, event_name FROM events WHERE id = ?");
$eventStmt->bind_param("i", $event_id);
$eventStmt->execute();
$event = $eventStmt->get_result()->fetch_assoc();
$eventStmt->close();

// Send notification
$title   = "New Event Feedback";
$message = "Your event '{$event['event_name']}' received a $rating-star rating.";

$notifier = new NotificationService($conn);
$notifier->send($event['user_id'], $title, $message, 'feedback');

header("Location: ../dashboard/index.php");
exit;
