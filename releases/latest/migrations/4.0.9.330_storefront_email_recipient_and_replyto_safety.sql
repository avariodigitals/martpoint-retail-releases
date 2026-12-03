-- Remove the legacy seeded mailbox from fleet SMTP settings. Only the exact
-- installer default is cleared; merchant-configured mailboxes are untouched.
UPDATE db_store_notification_settings
SET smtp_status = 0,
    smtp_host = NULL,
    smtp_port = NULL,
    smtp_user = NULL,
    smtp_pass = NULL
WHERE LOWER(TRIM(COALESCE(smtp_user, ''))) = 'salmanpathanindia@gmail.com'
  AND LOWER(TRIM(COALESCE(smtp_host, ''))) = 'ssl://smtp.gmail.com'
  AND CAST(smtp_port AS CHAR) = '465';

-- Also clear matching sender/reply-to overrides if an administrator copied
-- the old installer address into the modular email settings table.
UPDATE db_email_settings
SET email_from_email = CASE
      WHEN LOWER(TRIM(COALESCE(email_from_email, ''))) = 'salmanpathanindia@gmail.com' THEN NULL
      ELSE email_from_email
    END,
    email_reply_to = CASE
      WHEN LOWER(TRIM(COALESCE(email_reply_to, ''))) = 'salmanpathanindia@gmail.com' THEN NULL
      ELSE email_reply_to
    END
WHERE LOWER(TRIM(COALESCE(email_from_email, ''))) = 'salmanpathanindia@gmail.com'
   OR LOWER(TRIM(COALESCE(email_reply_to, ''))) = 'salmanpathanindia@gmail.com';
