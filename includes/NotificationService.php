<?php
/**
 * NotificationService (CR-01)
 * One place to create notifications, instead of copying the same
 * INSERT INTO notifications code into every page.
 */
class NotificationService
{
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Send one notification to one user. */
    public function send($userId, $title, $message, $type, $sentDate = null)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO notifications (user_id, title, message, type, sent_date)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issss", $userId, $title, $message, $type, $sentDate);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /** Send the same notification to every admin. */
    public function notifyAdmins($title, $message, $type = 'approval')
    {
        $admins = $this->conn->query("SELECT id FROM users WHERE role = 'admin'");
        while ($a = $admins->fetch_assoc()) {
            $this->send($a['id'], $title, $message, $type);
        }
    }
}
