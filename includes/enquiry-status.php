<?php
declare(strict_types=1);

function enquiry_details(array $fields): string
{
    $lines = [];
    foreach ($fields as $label => $value) {
        if (trim($value) !== '') $lines[] = $label.': '.$value;
    }
    return implode("\n", $lines);
}

// A saved enquiry remains available in the dashboard even if transport fails.
function notify_sales(string $kind, int $record, string $subject, string $body): void
{
    $status = 'Mail unavailable';
    try {
        if (!filter_var(trim(setting('email', '')), FILTER_VALIDATE_EMAIL)) {
            $status = 'Check recipient address';
        } elseif (function_exists('mail')) {
            $status = send_admin_mail(str_replace(["\r","\n"],' ',$subject), $body)
                ? 'Submitted to mail server' : 'Submission failed';
        }
    } catch (Throwable $error) {
        $status = 'Submission failed';
    }
    try {
        db()->exec('CREATE TABLE IF NOT EXISTS sales_mail_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(16) NOT NULL,
            record_id BIGINT UNSIGNED NOT NULL, result VARCHAR(48) NOT NULL,
            logged DATETIME NOT NULL, INDEX(logged)) ENGINE=InnoDB');
        db_exec('INSERT INTO sales_mail_events(kind,record_id,result,logged) VALUES (?,?,?,UTC_TIMESTAMP())',[$kind,$record,$status]);
        db_exec('DELETE FROM sales_mail_events WHERE logged < UTC_TIMESTAMP() - INTERVAL 90 DAY LIMIT 100');
    } catch (Throwable $error) {
        error_log("Sales notification $kind #$record - $status");
    }
}
