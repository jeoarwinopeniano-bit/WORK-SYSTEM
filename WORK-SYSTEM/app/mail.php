<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

require_once dirname(__DIR__) . '/vendor/phpmailer/phpmailer/src/Exception.php';
require_once dirname(__DIR__) . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once dirname(__DIR__) . '/vendor/phpmailer/phpmailer/src/SMTP.php';

function create_workspace_mailer(): PHPMailer
{
    $settings = require dirname(__DIR__) . '/config/mail.php';

    // Use standard configuration keys instead of raw values
    $host = trim((string) ($settings['host'] ?? 'smtp.gmail.com'));
    $username = trim((string) ($settings['username'] ?? 'andreyygozman@gmail.com'));
    $password = (string) ($settings['password'] ?? '');
    $from_email = trim((string) ($settings['from_email'] ?? '')) ?: $username;

    if ($host === '' || $username === '' || $password === '' || !filter_var($from_email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Complete the SMTP settings in config/mail.php before sending email.');
    }

    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = $host;
    $mailer->SMTPAuth = true;
    $mailer->Username = $username;
    $mailer->Password = $password;
    $mailer->Port = (int) ($settings['port'] ?? 587);

    $encryption = strtolower((string) ($settings['encryption'] ?? 'tls'));
    $mailer->SMTPSecure = $encryption === 'ssl'
        ? PHPMailer::ENCRYPTION_SMTPS
        : ($encryption === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');

    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->setFrom($from_email, (string) ($settings['from_name'] ?? 'Workspace'));

    return $mailer;
}


function workspace_mail_failure_help(Throwable $exception): string
{
    $details = '';
    do {
        $details .= ' ' . strtolower($exception->getMessage());
        $exception = $exception->getPrevious();
    } while ($exception !== null);

    if (str_contains($details, 'authenticat') || str_contains($details, '535')) {
        return 'Gmail rejected the SMTP sign-in. Add a current Gmail App Password in config/mail.php, then request a new code.';
    }

    if (str_contains($details, 'complete the smtp settings')) {
        return 'Complete the SMTP settings in config/mail.php, then request a new code.';
    }

    if (str_contains($details, 'connect') || str_contains($details, 'timed out')) {
        return 'The app could not connect to Gmail. Check the internet connection and SMTP settings, then try again.';
    }

    return 'Check the Gmail SMTP settings in config/mail.php, then try again.';
}

function send_verification_code(string $email, string $name, string $code): void
{
    $mailer = create_workspace_mailer();
    try {
        $mailer->addAddress($email, $name);
        $mailer->isHTML(true);
        $mailer->Subject = 'Your Workspace verification code';

        $safe_name = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safe_code = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');

        $mailer->Body = '<p>Hello ' . $safe_name . ',</p>'
            . '<p>Your 6-digit Workspace verification code is:</p>'
            . '<p style="font-size:32px;font-weight:bold;letter-spacing:8px">' . $safe_code . '</p>'
            . '<p>Enter this code on the verification page. It expires in 10 minutes.</p>'
            . '<p>If you did not request this code, you can ignore this email.</p>';

        $mailer->AltBody = "Hello {$name},\n\nYour Workspace verification code is {$code}. It expires in 10 minutes.\n\nIf you did not request this code, you can ignore this email.";

        $mailer->send();
    } catch (MailException $exception) {
        error_log('Workspace verification email failed: ' . $mailer->ErrorInfo);
        $details = strtolower($mailer->ErrorInfo . ' ' . $exception->getMessage());
        if (str_contains($details, 'authenticat') || str_contains($details, '535')) {
            throw new RuntimeException('Gmail rejected the SMTP sign-in. Add a current Gmail App Password in config/mail.php, then request a new code.', 0, $exception);
        }
        throw new RuntimeException('The verification code could not be sent. Check SMTP settings and connectivity.', 0, $exception);
    }
}

/**
 * Sends a task assignment email to one or multiple recipients.
 *
 * @param string|array<int|string, string> $recipients Either a single email string,
 *                                                     an indexed array ['a@gmail.com', 'b@gmail.com'],
 *                                                     or an associative array ['a@gmail.com' => 'Alice']
 */
function send_task_assignment_email(string|array $recipients, string $name, string $title, string $details, ?string $due_date): void
{
    $mailer = create_workspace_mailer();
    try {
        if (is_string($recipients)) {
            $mailer->addAddress($recipients, $name);
            $greeting_name = $name;
        } else {
            // Use BCC so multiple Gmail users do not see each other's email addresses
            foreach ($recipients as $key => $value) {
                if (is_string($key) && filter_var($key, FILTER_VALIDATE_EMAIL)) {
                    $mailer->addBCC($key, $value);
                } elseif (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $mailer->addBCC($value);
                }
            }
            $greeting_name = $name !== '' ? $name : 'Team';
        }

        $mailer->isHTML(true);
        $mailer->Subject = 'A new task was assigned to you';

        $safe_name = htmlspecialchars($greeting_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safe_title = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safe_details = nl2br(htmlspecialchars($details, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        $due_label = $due_date
            ? (new DateTimeImmutable($due_date))->format('l, F j, Y')
            : 'No completion date was set';
        $safe_due = htmlspecialchars($due_label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $mailer->Body = '<div style="font-family:Arial,sans-serif;color:#18332a;max-width:560px;margin:auto;padding:28px">'
            . '<p style="color:#167653;font-weight:bold;letter-spacing:1px">WORKSPACE · NEW TASK</p>'
            . '<h1 style="font-size:26px">Hello ' . $safe_name . ',</h1>'
            . '<p>An administrator assigned a task to you.</p>'
            . '<div style="background:#f0f6f1;border-radius:14px;padding:20px;margin:22px 0">'
            . '<h2 style="margin:0 0 10px">' . $safe_title . '</h2>'
            . ($safe_details !== '' ? '<p>' . $safe_details . '</p>' : '')
            . '<p style="margin-bottom:0"><strong>Complete by:</strong> ' . $safe_due . '</p></div>'
            . '<p>Sign in to Workspace to view and update your task.</p></div>';

        $mailer->AltBody = "Hello {$greeting_name},\n\nAn administrator assigned a task to you: {$title}\n"
            . ($details !== '' ? "\n{$details}\n" : '')
            . "\nComplete by: {$due_label}\n\nSign in to Workspace to view and update your task.";

        $mailer->send();
    } catch (MailException $exception) {
        error_log('Workspace task assignment email failed: ' . $mailer->ErrorInfo);
        throw new RuntimeException('The task assignment email could not be sent. Check SMTP settings and connectivity.', 0, $exception);
    }
}
