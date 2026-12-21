
ALTER TABLE `registrations`
  MODIFY `status` ENUM('pending','approved','rejected','waitlisted') DEFAULT 'pending';

-- 2. Speed up seat counting (event_id + status)
ALTER TABLE `registrations`
  ADD INDEX `idx_event_status` (`event_id`, `status`);
