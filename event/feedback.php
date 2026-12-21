<?php
session_start();
require_once "../config/db.php";
require_once "../config/csrf.php";
require_once "../includes/feedback_helper.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id  = $_SESSION['user_id'];
$event_id = (int)($_GET['event_id'] ?? 0);

/* CR-03: only attendees who have not rated yet see the form */
$reason = feedbackNotAllowedReason($conn, $user_id, $event_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Event Feedback</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow-sm">
        <div class="card-body">

            <h4 class="mb-3">Rate This Event</h4>

            <?php if ($reason !== ""): ?>
                <div class="alert alert-warning"><?= htmlspecialchars($reason) ?></div>
            <?php else: ?>
            <form method="POST" action="submit_feedback.php">
                <?= csrf_field() ?>

                <input type="hidden" name="event_id" value="<?= $event_id ?>">

                <div class="mb-3">
                    <label class="form-label">Rating</label>
                    <select name="rating" class="form-select" required>
                        <option value="">Select</option>
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Good</option>
                        <option value="3">3 - Average</option>
                        <option value="2">2 - Poor</option>
                        <option value="1">1 - Very Poor</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Feedback (Optional)</label>
                    <textarea name="feedback" class="form-control" rows="4"></textarea>
                </div>

                <button class="btn btn-success">Submit Feedback</button>
            </form>
            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>
