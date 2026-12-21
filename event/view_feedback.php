<?php
session_start();
require_once "../config/db.php";

/* CR-03: only the event organiser or an admin can read the feedback */
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$event_id = (int)($_GET['event_id'] ?? 0);

$owner = $conn->prepare("SELECT user_id FROM events WHERE id = ?");
$owner->bind_param("i", $event_id);
$owner->execute();
$event = $owner->get_result()->fetch_assoc();
$owner->close();

if (!$event || ($event['user_id'] != $_SESSION['user_id'] && ($_SESSION['role'] ?? '') !== 'admin')) {
    http_response_code(403);
    die("Access denied");
}

$list = $conn->prepare("
    SELECT u.name, f.rating, f.feedback, f.created_at
    FROM event_feedback f
    JOIN users u ON u.id = f.user_id
    WHERE f.event_id = ?
    ORDER BY f.created_at DESC
");
$list->bind_param("i", $event_id);
$list->execute();
$feedbacks = $list->get_result();
?>

<div class="container mt-4">
    <h4>Event Feedback</h4>

    <?php while ($f = $feedbacks->fetch_assoc()): ?>
        <div class="card mb-3 shadow-sm">
            <div class="card-body">
                <strong><?= htmlspecialchars($f['name']) ?></strong>
                <span class="rating-stars ms-2">
                    <?= str_repeat("★", $f['rating']) . str_repeat("☆", 5 - $f['rating']) ?>
                </span>
                <p class="mt-2"><?= nl2br(htmlspecialchars($f['feedback'])) ?></p>
                <small class="text-muted">
                    <?= date('d M Y', strtotime($f['created_at'])) ?>
                </small>
            </div>
        </div>
    <?php endwhile; ?>
</div>
