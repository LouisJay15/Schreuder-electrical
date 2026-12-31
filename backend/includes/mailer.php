<?php
declare(strict_types=1);

function send_mail(string $to, string $subject, string $body): bool
{
    $from = env('MAIL_FROM');
    if (!valid_email($from) || !valid_email($to)) {
        error_log('Mail not sent: MAIL_FROM is not set up, or the recipient is invalid');
        return false;
    }
    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'From: ' . mb_encode_mimeheader(env('MAIL_FROM_NAME', 'Aloe Credit')) . " <$from>",
        'Auto-Submitted: auto-generated',
    ]);
    $sent = @mail($to, mb_encode_mimeheader($subject), $body . "\n\nAloe Credit", $headers, '-f' . $from);
    if (!$sent) {
        error_log('Mail not accepted by the server');
    }
    return $sent;
}
