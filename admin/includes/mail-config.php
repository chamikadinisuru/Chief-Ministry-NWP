<?php
// Gmail SMTP Configuration for Admin Password Reset
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'YOUR_GMAIL_HERE@gmail.com'); // Replace with your Gmail address
define('SMTP_PASS', 'YOUR_APP_PASSWORD_HERE');    // Replace with your 16-char Gmail App Password
define('SMTP_FROM_NAME', 'NWP Chief Ministry Admin');

/**
 * Send an HTML email via Gmail SMTP (STARTTLS on port 587) without external libraries.
 */
function send_smtp_mail(string $toEmail, string $subject, string $htmlBody, ?string &$errorOut = null): bool {
    if (SMTP_USER === 'YOUR_GMAIL_HERE@gmail.com' || SMTP_PASS === 'YOUR_APP_PASSWORD_HERE' || SMTP_USER === '' || SMTP_PASS === '') {
        $errorOut = 'SMTP email and App Password are not configured yet in admin/includes/mail-config.php.';
        return false;
    }

    $ctx = stream_context_create([
        'ssl' => [
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true,
        ],
    ]);

    $sock = @stream_socket_client('tcp://' . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$sock) {
        $errorOut = "Could not connect to SMTP server: $errstr ($errno)";
        return false;
    }

    $read = function () use ($sock): string {
        $data = '';
        while ($line = fgets($sock, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    $cmd = function (string $command, array $expect) use ($sock, $read, &$errorOut): bool {
        fwrite($sock, $command . "\r\n");
        $resp = $read();
        $code = (int)substr($resp, 0, 3);
        if (!in_array($code, $expect, true)) {
            $errorOut = 'SMTP error: ' . trim($resp);
            return false;
        }
        return true;
    };

    $banner = $read();
    if ((int)substr($banner, 0, 3) !== 220) {
        $errorOut = 'SMTP banner error: ' . trim($banner);
        fclose($sock);
        return false;
    }

    $ok = $cmd('EHLO localhost', [250])
        && $cmd('STARTTLS', [220])
        && @stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);

    if (!$ok) {
        if (!$errorOut) $errorOut = 'Could not enable TLS encryption.';
        fclose($sock);
        return false;
    }

    $ok = $cmd('EHLO localhost', [250])
        && $cmd('AUTH LOGIN', [334])
        && $cmd(base64_encode(SMTP_USER), [334])
        && $cmd(base64_encode(str_replace(' ', '', SMTP_PASS)), [235])
        && $cmd('MAIL FROM:<' . SMTP_USER . '>', [250])
        && $cmd('RCPT TO:<' . $toEmail . '>', [250, 251])
        && $cmd('DATA', [354]);

    if (!$ok) {
        fclose($sock);
        return false;
    }

    $headers = [
        'From: =?UTF-8?B?' . base64_encode(SMTP_FROM_NAME) . '?= <' . SMTP_USER . '>',
        'To: <' . $toEmail . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";

    $ok = $cmd($payload, [250]);
    fwrite($sock, "QUIT\r\n");
    fclose($sock);
    return $ok;
}
