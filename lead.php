<?php
declare(strict_types=1);

/**
 * Megetron website lead handler.
 * Every valid lead is emailed once to intelligence@megetron.com.
 * That Hostinger mailbox has forwarders to
 * megetronadmartech@gmail.com and venkyjust124@gmail.com (with
 * copies saved in the mailbox), so forwarding delivers the lead
 * to both Gmail inboxes. Do not add the Gmail addresses here,
 * or each lead would be delivered twice.
 * No lead data is stored in the repository or on disk.
 *
 * Sending: authenticated SMTP (so SPF/DKIM/DMARC align for
 * intelligence@megetron.com) when a config file exists OUTSIDE the
 * web root at ../lead-config.php or ../../lead-config.php relative
 * to this file, returning:
 *   ['smtp_host' => 'smtp.hostinger.com', 'smtp_port' => 465,
 *    'smtp_user' => 'intelligence@megetron.com', 'smtp_pass' => '...']
 * The password must never be committed to the repository.
 * If the config is missing/incomplete, falls back to PHP mail()
 * to intelligence@megetron.com only; the mailbox forwarders
 * still deliver to both Gmail inboxes.
 */

$recipients = [
    'megetronadmartech@gmail.com',
    'venkyjust124@gmail.com',
    'intelligence@megetron.com',
];
$fromAddress = 'intelligence@megetron.com';

function clean_field(string $key, int $maxLength = 500): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim(str_replace("\0", '', $value));
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }
    return substr($value, 0, $maxLength);
}

function redirect_back(string $status): void
{
    $page = 'contact.html';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $path = is_string($referer) ? (string) parse_url($referer, PHP_URL_PATH) : '';
    $base = basename($path);
    if ($base === 'index.html' || $base === '' || $path === '/') {
        $page = 'index.html';
    } elseif ($base === 'contact.html') {
        $page = 'contact.html';
    }
    header('Location: ' . $page . '?lead=' . $status . '#contact-form', true, 303);
    exit;
}

/**
 * Load SMTP config from outside the web root.
 * Returns null when missing/incomplete (caller falls back to mail()).
 */
function load_smtp_config(): ?array
{
    $candidates = [
        __DIR__ . '/../lead-config.php',
        __DIR__ . '/../../lead-config.php',
    ];
    foreach ($candidates as $path) {
        if (!is_file($path)) {
            continue;
        }
        $config = include $path;
        if (!is_array($config)) {
            error_log('Megetron lead: lead-config.php did not return an array.');
            return null;
        }
        $host = isset($config['smtp_host']) && is_string($config['smtp_host'])
            ? trim($config['smtp_host']) : '';
        $port = isset($config['smtp_port']) ? (int) $config['smtp_port'] : 0;
        $user = isset($config['smtp_user']) && is_string($config['smtp_user'])
            ? trim($config['smtp_user']) : '';
        $pass = isset($config['smtp_pass']) && is_string($config['smtp_pass'])
            ? $config['smtp_pass'] : '';
        if ($host === '') {
            $host = 'smtp.hostinger.com';
        }
        if ($port <= 0) {
            $port = 465;
        }
        if ($user === '' || $pass === '') {
            error_log('Megetron lead: lead-config.php missing smtp_user/smtp_pass.');
            return null;
        }
        return [
            'smtp_host' => $host,
            'smtp_port' => $port,
            'smtp_user' => $user,
            'smtp_pass' => $pass,
        ];
    }
    return null;
}

/** Encode a header value as RFC 2047 encoded-words when non-ASCII. */
function encode_header(string $value): string
{
    if (!preg_match('/[^\x20-\x7E]/', $value)) {
        return $value;
    }
    // Split into <=30-byte UTF-8-safe chunks so each encoded-word
    // stays within the 75-character limit.
    $chars = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
    if ($chars === false) {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
    $words = [];
    $chunk = '';
    foreach ($chars as $char) {
        if (strlen($chunk) + strlen($char) > 30 && $chunk !== '') {
            $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
            $chunk = '';
        }
        $chunk .= $char;
    }
    if ($chunk !== '') {
        $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
    }
    return implode("\r\n ", $words);
}

/** Read one (possibly multi-line) SMTP reply. Returns [code, text]. */
function smtp_read_reply($fp): array
{
    $code = 0;
    $text = '';
    while (($line = fgets($fp, 1024)) !== false) {
        $text .= $line;
        if (preg_match('/^(\d{3})([ -])/', $line, $m)) {
            $code = (int) $m[1];
            if ($m[2] === ' ') {
                break;
            }
        } else {
            break;
        }
    }
    $meta = stream_get_meta_data($fp);
    if (!empty($meta['timed_out'])) {
        error_log('Megetron lead SMTP: timed out waiting for server reply.');
        return [0, 'timeout'];
    }
    return [$code, trim($text)];
}

/**
 * Send one message via authenticated SMTP to the recipient(s)
 * given (intelligence@megetron.com; its forwarders deliver to
 * both Gmail inboxes).
 * Returns 'sent', 'failed' (safe to fall back to mail()), or
 * 'unknown' (message may have been accepted; do not resend).
 * Never logs the password.
 */
function send_via_smtp(
    array $config,
    string $fromAddress,
    array $recipients,
    string $replyName,
    string $replyEmail,
    string $subject,
    string $body
): string {
    $host = $config['smtp_host'];
    $port = $config['smtp_port'];
    $useImplicitTls = ($port === 465);
    $remote = ($useImplicitTls ? 'ssl://' : 'tcp://') . $host . ':' . $port;

    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ],
    ]);

    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if ($fp === false) {
        error_log('Megetron lead SMTP: connect failed to ' . $host . ':' . $port
            . ' (' . $errno . ' ' . $errstr . ')');
        return 'failed';
    }
    stream_set_timeout($fp, 15);

    $stage = 'greeting';
    $dataTerminatorSent = false;

    // Sends a command and checks the reply code. $logCommand is what
    // may be logged; credentials are never passed as $logCommand.
    $command = function (string $cmd, array $expect, string $logLabel) use ($fp): bool {
        if (fwrite($fp, $cmd . "\r\n") === false) {
            error_log('Megetron lead SMTP: write failed at ' . $logLabel);
            return false;
        }
        [$code, $text] = smtp_read_reply($fp);
        if (!in_array($code, $expect, true)) {
            error_log('Megetron lead SMTP: ' . $logLabel . ' rejected, code '
                . $code . ': ' . substr($text, 0, 200));
            return false;
        }
        return true;
    };

    try {
        [$code] = smtp_read_reply($fp);
        if ($code !== 220) {
            error_log('Megetron lead SMTP: bad greeting code ' . $code);
            return 'failed';
        }

        $stage = 'EHLO';
        if (!$command('EHLO megetron.com', [250], 'EHLO')) {
            return 'failed';
        }

        if (!$useImplicitTls) {
            $stage = 'STARTTLS';
            if (!$command('STARTTLS', [220], 'STARTTLS')) {
                return 'failed';
            }
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                error_log('Megetron lead SMTP: STARTTLS handshake failed.');
                return 'failed';
            }
            $stage = 'EHLO after STARTTLS';
            if (!$command('EHLO megetron.com', [250], 'EHLO after STARTTLS')) {
                return 'failed';
            }
        }

        $stage = 'AUTH LOGIN';
        if (!$command('AUTH LOGIN', [334], 'AUTH LOGIN')) {
            return 'failed';
        }
        if (!$command(base64_encode($config['smtp_user']), [334], 'AUTH username')) {
            return 'failed';
        }
        if (!$command(base64_encode($config['smtp_pass']), [235], 'AUTH password')) {
            return 'failed';
        }

        $stage = 'MAIL FROM';
        if (!$command('MAIL FROM:<' . $fromAddress . '>', [250], 'MAIL FROM')) {
            return 'failed';
        }
        foreach ($recipients as $recipient) {
            $stage = 'RCPT TO';
            if (!$command('RCPT TO:<' . $recipient . '>', [250, 251], 'RCPT TO ' . $recipient)) {
                return 'failed';
            }
        }

        $stage = 'DATA';
        if (!$command('DATA', [354], 'DATA')) {
            return 'failed';
        }

        $messageId = '<' . bin2hex(random_bytes(12)) . '@megetron.com>';
        $headers = [
            'From: Megetron Website <' . $fromAddress . '>',
            'To: ' . implode(', ', $recipients),
            'Reply-To: ' . encode_header($replyName) . ' <' . $replyEmail . '>',
            'Subject: ' . encode_header($subject),
            'Date: ' . date('r'),
            'Message-ID: ' . $messageId,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: Megetron Website Lead Handler',
        ];

        // Normalize to CRLF and dot-stuff lines starting with '.'
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $bodyLines = explode("\n", $normalizedBody);
        foreach ($bodyLines as $i => $line) {
            if ($line !== '' && $line[0] === '.') {
                $bodyLines[$i] = '.' . $line;
            }
        }
        $data = implode("\r\n", $headers) . "\r\n\r\n"
            . implode("\r\n", $bodyLines) . "\r\n.\r\n";

        $stage = 'message data';
        if (fwrite($fp, $data) === false) {
            error_log('Megetron lead SMTP: write failed sending message data.');
            return 'unknown';
        }
        $dataTerminatorSent = true;

        [$code, $text] = smtp_read_reply($fp);
        if ($code !== 250) {
            error_log('Megetron lead SMTP: message not accepted, code '
                . $code . ': ' . substr($text, 0, 200));
            // A clear 4xx/5xx means not accepted, so mail() fallback
            // will not duplicate. Timeout/no reply is unknown.
            return $code === 0 ? 'unknown' : 'failed';
        }

        fwrite($fp, "QUIT\r\n");
        return 'sent';
    } catch (Throwable $e) {
        error_log('Megetron lead SMTP: exception at ' . $stage . ': '
            . substr($e->getMessage(), 0, 200));
        return $dataTerminatorSent ? 'unknown' : 'failed';
    } finally {
        fclose($fp);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Method not allowed.';
    exit;
}

// Honeypot: real visitors never fill this hidden field.
if (clean_field('company_website_hp', 200) !== '') {
    redirect_back('sent');
}

$name = clean_field('name', 120);
$phone = clean_field('phone', 40);
$email = clean_field('email', 160);
$company = clean_field('company', 200);
$service = clean_field('service', 120);
$budget = clean_field('budget', 80);
$message = clean_field('message', 4000);

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_back('error');
}

// Prevent mail-header injection through the visitor's name/email.
$safeName = str_replace(["\r", "\n"], ' ', $name);
$safeEmail = str_replace(["\r", "\n"], '', $email);

date_default_timezone_set('Asia/Kolkata');
$submittedAt = date('d M Y, h:i A') . ' IST';
$sourcePage = clean_field('source_page', 200);
if ($sourcePage === '') {
    $sourcePage = (string) ($_SERVER['HTTP_REFERER'] ?? 'megetron.com');
}

$subject = 'New Megetron website lead — ' . $safeName;
$bodyLines = [
    'New lead from megetron.com',
    '--------------------------',
    'Name: ' . $name,
    'Phone / WhatsApp: ' . ($phone !== '' ? $phone : '-'),
    'Work email: ' . $email,
    'Business / website: ' . ($company !== '' ? $company : '-'),
    'I need help with: ' . ($service !== '' ? $service : '-'),
    'Monthly marketing budget: ' . ($budget !== '' ? $budget : '-'),
    '',
    'Goals:',
    $message,
    '',
    '--------------------------',
    'Submitted: ' . $submittedAt,
    'Source: ' . $sourcePage,
    'Reply directly to this email to reach the lead.',
];
$body = implode("\n", $bodyLines);

$config = load_smtp_config();
if ($config !== null) {
    $result = send_via_smtp(
        $config,
        $fromAddress,
        $recipients,
        $safeName,
        $safeEmail,
        $subject,
        $body
    );
    if ($result === 'sent') {
        redirect_back('sent');
    }
    if ($result === 'unknown') {
        // Server may have accepted it; do not risk a duplicate via
        // mail(), but do not claim success either.
        error_log('Megetron lead SMTP: delivery outcome unknown.');
        redirect_back('error');
    }
    error_log('Megetron lead SMTP failed; falling back to mail().');
}

// Fallback: PHP mail(), one message to intelligence@megetron.com
// only. The mailbox forwarders deliver it to both Gmail inboxes
// (megetronadmartech@gmail.com and venkyjust124@gmail.com).
$headers = [
    'From: Megetron Website <' . $fromAddress . '>',
    'Reply-To: ' . encode_header($safeName) . ' <' . $safeEmail . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'X-Mailer: Megetron Website Lead Handler',
];

$allSent = true;
foreach ($recipients as $recipient) {
    $sent = mail(
        $recipient,
        encode_header($subject),
        $body,
        implode("\r\n", $headers),
        '-f' . $fromAddress
    );
    if (!$sent) {
        $allSent = false;
        error_log('Megetron lead mail failed for recipient: ' . $recipient);
    }
}

redirect_back($allSent ? 'sent' : 'error');
