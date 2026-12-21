<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/db.php";
require_once "../includes/NotificationService.php";
require_once "../includes/registration_helper.php";

$user_id  = $_SESSION['user_id'];
$event_id = (int)($_GET['id'] ?? 0);

/* =========================
   FETCH EVENT
========================= */
$stmt = $conn->prepare("
    SELECT id, event_name, user_id, status, visibility,
           reg_close_date, max_participant
    FROM events 
    WHERE id = ?
");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    die("Event not found.");
}

$event_name = $event['event_name'];
$creator_id = $event['user_id'];

/* =========================
   BLOCK EVENT CREATOR
========================= */
$isCreator = ($creator_id == $user_id);

/* =========================
   CHECK REGISTRATION
========================= */
$check = $conn->prepare("
    SELECT 1 
    FROM registrations
    WHERE user_id = ? AND event_id = ?
    LIMIT 1
");
$check->bind_param("ii", $user_id, $event_id);
$check->execute();
$alreadyRegistered = $check->get_result()->num_rows > 0;
$check->close();

$error = "";

/* =========================
   REGISTRATION RULES (CR-02)
========================= */
$role        = $_SESSION['role'] ?? 'public';
$blockReason = "";

if ($event['status'] !== 'approved') {
    $blockReason = "This event is not open for registration.";
} elseif ($event['visibility'] === 'university'
          && !in_array($role, ['student', 'staff', 'admin'])) {
    $blockReason = "This event is only open to UMS students and staff.";
} elseif (!empty($event['reg_close_date'])
          && date('Y-m-d') > $event['reg_close_date']) {
    $blockReason = "Registration closed on "
                 . date('d M Y', strtotime($event['reg_close_date'])) . ".";
}

$eventFull = isEventFull($conn, $event_id, $event['max_participant']);

/* =========================
   HANDLE REGISTRATION
========================= */
if (isset($_POST['confirm_register']) && !$alreadyRegistered && !$isCreator
    && $blockReason === "") {

    /* Full event: join the waiting list instead */
    $newStatus = isEventFull($conn, $event_id, $event['max_participant'])
               ? 'waitlisted' : 'pending';

    $insert = $conn->prepare("
        INSERT INTO registrations (user_id, event_id, status)
        VALUES (?, ?, ?)
    ");
    $insert->bind_param("iis", $user_id, $event_id, $newStatus);

    if ($insert->execute()) {

        /* =========================
           NOTIFY EVENT CREATOR
        ========================= */
        $title   = "New Participant Registered";
        $message = $newStatus === 'waitlisted'
                 ? "A new participant joined the waiting list for your event '{$event_name}'."
                 : "A new participant has registered for your event '{$event_name}'.";

        $notifier = new NotificationService($conn);
        $notifier->send($creator_id, $title, $message, 'registration');

        $_SESSION['register_success'] = $newStatus === 'waitlisted'
            ? "The event is full. You have been added to the <strong>waiting list</strong> for <strong>"
              . htmlspecialchars($event_name) . "</strong>."
            : "You have successfully registered for <strong>"
              . htmlspecialchars($event_name) . "</strong>.";

        header("Location: ../dashboard/index.php");
        exit;

    } else {
        $error = "Registration failed. Please try again.";
    }

    $insert->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register Event | EventRia</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="bg-light">

<?php include "../partials/navbar.php"; ?>

<div class="container mt-5">
<div class="row justify-content-center">
<div class="col-md-6">

<div class="card shadow-sm">
<div class="card-body text-center">

<h4 class="system-title mb-3">Event Registration</h4>

<p class="fs-5 fw-semibold">
    <?= htmlspecialchars($event_name) ?>
</p>

<?php if ($isCreator): ?>
    <div class="alert alert-danger">
        You cannot register for an event you created.
    </div>

<?php elseif ($alreadyRegistered): ?>
    <div class="alert alert-warning">
        You are already registered for this event.
    </div>

<?php elseif ($blockReason): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($blockReason) ?>
    </div>

<?php else: ?>
    <?php if ($eventFull): ?>
        <div class="alert alert-info">
            This event is full. If you continue, you will join the waiting list.
        </div>
    <?php endif; ?>

    <p class="text-muted mb-4">
        Are you sure you want to register for this event?
    </p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <button type="submit"
                name="confirm_register"
                class="btn btn-primary me-2">
            Yes, Register Me
        </button>

        <a href="../dashboard/index.php"
           class="btn btn-outline-secondary">
            Cancel
        </a>
    </form>
<?php endif; ?>

</div>
</div>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
