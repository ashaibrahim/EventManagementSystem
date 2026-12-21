<?php
/**
 * Registration helper (CR-02)
 * One shared seat-counting rule for register.php, unregister.php,
 * participants.php and edit.php.
 *
 * A seat is used by a registration that is 'pending' or 'approved'.
 * 'waitlisted' and 'rejected' registrations do not use a seat.
 */

/** Number of seats already taken for an event. */
function seatsUsed(mysqli $conn, $eventId)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS used
        FROM registrations
        WHERE event_id = ? AND status IN ('pending', 'approved')
    ");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $used = (int)$stmt->get_result()->fetch_assoc()['used'];
    $stmt->close();
    return $used;
}

/** True when the event has a limit and every seat is taken. */
function isEventFull(mysqli $conn, $eventId, $maxParticipant)
{
    $max = (int)$maxParticipant;
    if ($max <= 0) {
        return false; // no limit set
    }
    return seatsUsed($conn, $eventId) >= $max;
}

/**
 * Move the first person on the waiting list into a free seat.
 * Returns true if someone was promoted.
 */
function promoteFromWaitlist(mysqli $conn, $eventId, NotificationService $notifier)
{
    $ev = $conn->prepare("SELECT event_name, max_participant FROM events WHERE id = ?");
    $ev->bind_param("i", $eventId);
    $ev->execute();
    $event = $ev->get_result()->fetch_assoc();
    $ev->close();

    if (!$event || isEventFull($conn, $eventId, $event['max_participant'])) {
        return false;
    }

    $next = $conn->prepare("
        SELECT id, user_id
        FROM registrations
        WHERE event_id = ? AND status = 'waitlisted'
        ORDER BY registered_at ASC, id ASC
        LIMIT 1
    ");
    $next->bind_param("i", $eventId);
    $next->execute();
    $first = $next->get_result()->fetch_assoc();
    $next->close();

    if (!$first) {
        return false;
    }

    $up = $conn->prepare("UPDATE registrations SET status = 'pending' WHERE id = ?");
    $up->bind_param("i", $first['id']);
    $up->execute();
    $up->close();

    $notifier->send(
        $first['user_id'],
        "Moved Off the Waiting List",
        "A seat is now free for '{$event['event_name']}'. Your registration is now pending approval.",
        'registration'
    );
    return true;
}
