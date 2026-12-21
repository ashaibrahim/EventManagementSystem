-- CR-01: Notification table migration (v1 -> v2)
-- Back up the database before running this.

-- 1. Allow the notification types the code actually uses
ALTER TABLE `notifications`
  MODIFY `type` ENUM('event','approval','announcement','reminder',
                     'registration','update','feedback') NOT NULL;

-- 2. Add the sent_date column the reminder script needs
ALTER TABLE `notifications`
  ADD COLUMN `sent_date` DATE NULL DEFAULT NULL AFTER `is_read`;

-- 3. Repair old rows that were saved with a blank type
UPDATE `notifications` SET `type` = 'registration'
  WHERE `type` = '' AND `title` IN ('New Participant Registered',
        'Registration Approved', 'Registration Rejected');
UPDATE `notifications` SET `type` = 'update'
  WHERE `type` = '' AND `title` = 'Event Updated';
UPDATE `notifications` SET `type` = 'feedback'
  WHERE `type` = '' AND `title` LIKE '%Feedback%';
