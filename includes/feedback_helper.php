<?php
/**
 * Feedback rules (CR-03)
 * Only participants who were approved AND marked present may rate an
 * event, and each person may rate an event only once.
 * Returns "" if allowed, otherwise the reason it is not allowed.
 */
function feedbackNotAllowedReason(mysqli $conn, $userId, $eventId)
{
    $attended = $conn->prepare("
        SELECT 1 FROM registrations
        WHERE user_id = ? AND event_id = ?
          AND status = 'approved' AND attendance = 'present'
        LIMIT 1
    ");
    $attended->bind_param("ii", $userId, $eventId);
    $attended->execute();
    $ok = $attended->get_result()->num_rows > 0;
    $attended->close();

    if (!$ok) {
        return "Only participants marked present can give feedback for this event.";
    }

    $done = $conn->prepare("
        SELECT 1 FROM event_feedback WHERE user_id = ? AND event_id = ? LIMIT 1
    ");
    $done->bind_param("ii", $userId, $eventId);
    $done->execute();
    $already = $done->get_result()->num_rows > 0;
    $done->close();

    return $already ? "You have already given feedback for this event." : "";
}
