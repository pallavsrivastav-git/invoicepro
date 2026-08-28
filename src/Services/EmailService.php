<?php
namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

class EmailService {

    public static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        array  $attachments = [],
        array  $ccEmails   = []
    ): bool {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $_ENV['MAIL_HOST'] ?? 'localhost';
            $mail->SMTPAuth   = true;
            $mail->Username   = $_ENV['MAIL_USERNAME'] ?? '';
            $mail->Password   = $_ENV['MAIL_PASSWORD'] ?? '';
            $mail->SMTPSecure = $_ENV['MAIL_ENCRYPTION'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int)($_ENV['MAIL_PORT'] ?? 587);

            // Always send from helpdesk@neeswarth.ae
            $mail->setFrom(
                $_ENV['MAIL_FROM_ADDRESS'] ?? 'helpdesk@neeswarth.ae',
                $_ENV['MAIL_FROM_NAME']    ?? 'Nee-Swarth FZE'
            );
            $mail->addAddress($toEmail, $toName);

            foreach ($ccEmails as $cc) {
                $cc = trim($cc);
                if (filter_var($cc, FILTER_VALIDATE_EMAIL)) {
                    $mail->addCC($cc);
                }
            }

            foreach ($attachments as $att) {
                if (isset($att['path']) && file_exists($att['path'])) {
                    $mail->addAttachment($att['path'], $att['name'] ?? basename($att['path']));
                } elseif (isset($att['string'])) {
                    $mail->addStringAttachment($att['string'], $att['name'] ?? 'attachment.pdf', PHPMailer::ENCODING_BASE64, 'application/pdf');
                }
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = self::wrapHtml($htmlBody);
            $mail->AltBody = strip_tags($htmlBody);

            $mail->send();
            return true;
        } catch (\Exception $e) {
            error_log('EmailService error: ' . $mail->ErrorInfo);
            return false;
        }
    }

    public static function renderTemplate(string $templateKey, array $vars): string {
        $body = \setting($templateKey, '');
        foreach ($vars as $k => $v) {
            $body = str_replace('{{' . $k . '}}', $v, $body);
        }
        return $body;
    }

    private static function wrapHtml(string $body): string {
        $company = \setting('company_name', 'Nee-Swarth FZE');
        $color   = \setting('invoice_primary_color', '#1a56db');
        return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8">
<style>
body{font-family:Inter,Arial,sans-serif;color:#374151;background:#f9fafb;margin:0;padding:0}
.wrap{max-width:600px;margin:32px auto;background:#fff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb}
.header{background:{$color};color:#fff;padding:24px 32px;font-size:20px;font-weight:700}
.body{padding:32px;font-size:15px;line-height:1.7}
.footer{background:#f3f4f6;padding:16px 32px;font-size:12px;color:#6b7280;text-align:center}
a{color:{$color}}
</style>
</head>
<body>
<div class="wrap">
  <div class="header">{$company}</div>
  <div class="body">{$body}</div>
  <div class="footer">This email was sent from {$company}. Please do not reply to this automated message.</div>
</div>
</body></html>
HTML;
    }
}
