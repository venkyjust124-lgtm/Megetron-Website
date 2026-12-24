<?php
declare(strict_types=1);

/**
 * Megetron website lead handler.
 * Every valid lead is emailed to both inboxes below.
 * No lead data is stored in the repository or on disk.
 */

$recipients = [
    'megetronadmartech@gmail.com',
    'venkyjust124@gmail.com',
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

$headers = [
    'From: Megetron Website <' . $fromAddress . '>',
    'Reply-To: ' . $safeName . ' <' . $safeEmail . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'X-Mailer: Megetron Website Lead Handler',
];

$allSent = true;
foreach ($recipients as $recipient) {
    $sent = mail(
        $recipient,
        $subject,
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
