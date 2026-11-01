<?php
// Sends email through SMTP (PHPMailer). Falls back to storage/mail.log in dev mode.

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

// SMTP settings from mail_config.php (not committed; copy mail_config.example.php).
// Without the file the app runs in dev mode.
function mail_config()
{
    $path = __DIR__ . '/../mail_config.php';
    return file_exists($path) ? require $path : ['username' => '', 'password' => ''];
}

function mail_is_configured()
{
    $cfg = mail_config();
    return $cfg['username'] !== '' && $cfg['password'] !== '';
}

// Returns ['ok' => bool, 'dev' => bool, 'error' => string|null]
function send_mail($to, $toName, $subject, $html, $text)
{
    $cfg = mail_config();

    if (!mail_is_configured()) {
        $log = sprintf("[%s] To: %s | %s\n%s\n\n", date('Y-m-d H:i:s'), $to, $subject, $text);
        file_put_contents(__DIR__ . '/../storage/mail.log', $log, FILE_APPEND);
        return ['ok' => true, 'dev' => true, 'error' => null];
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $cfg['host'];
        $mail->Port = $cfg['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $cfg['username'];
        $mail->Password = $cfg['password'];
        $mail->SMTPSecure = $cfg['port'] == 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom($cfg['from_email'] ?: $cfg['username'], $cfg['from_name']);
        $mail->addAddress($to, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $text;

        $mail->send();
        return ['ok' => true, 'dev' => false, 'error' => null];
    } catch (Exception $e) {
        error_log('Mail error: ' . $mail->ErrorInfo);
        return ['ok' => false, 'dev' => false, 'error' => 'We could not send the email. Please try again later.'];
    }
}

function otp_email_html($name, $code, $intro, $minutes)
{
    $name = htmlspecialchars($name);
    $intro = htmlspecialchars($intro);
    $digits = implode('', array_map(
        fn($d) => '<span style="display:inline-block;width:44px;height:54px;line-height:54px;margin:0 3px;border-radius:12px;background:#eef2ff;color:#3730a3;font-size:26px;font-weight:800;">' . $d . '</span>',
        str_split($code)
    ));

    return <<<HTML
<!DOCTYPE html>
<html><body style="margin:0;padding:0;background:#f8fafc;font-family:'Segoe UI',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 12px;"><tr><td align="center">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #e2e8f0;">
      <tr><td style="background:linear-gradient(135deg,#4f46e5,#312e81);padding:28px 32px;">
        <span style="color:#ffffff;font-size:20px;font-weight:800;">📚 E-Belajar</span>
      </td></tr>
      <tr><td style="padding:32px;">
        <p style="margin:0 0 8px;color:#0f172a;font-size:18px;font-weight:700;">Hi {$name},</p>
        <p style="margin:0 0 24px;color:#475569;font-size:15px;line-height:1.6;">{$intro}</p>
        <div style="text-align:center;margin:0 0 24px;">{$digits}</div>
        <p style="margin:0 0 8px;color:#475569;font-size:14px;">This code expires in <b>{$minutes} minutes</b>.</p>
        <p style="margin:0;color:#94a3b8;font-size:13px;">If you didn't request this, you can safely ignore this email. Never share this code with anyone.</p>
      </td></tr>
      <tr><td style="padding:16px 32px;background:#f8fafc;color:#94a3b8;font-size:12px;">© E-Belajar · Learn together, grow faster.</td></tr>
    </table>
  </td></tr></table>
</body></html>
HTML;
}
