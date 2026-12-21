-- CR-03: Allow the 'rejected' event status (v1 -> v2)
-- Run AFTER the CR-01 and CR-02 migrations. Back up the database first.

-- 1. admin/manage_events.php already saves 'rejected', so allow it
ALTER TABLE `events`
  MODIFY `status` ENUM('pending','approved','archived','rejected') DEFAULT 'pending';

-- 2. Repair events that were rejected before this change (saved as blank)
UPDATE `events` SET `status` = 'rejected' WHERE `status` = '';
