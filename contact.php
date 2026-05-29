<?php
/**
 * contact.php — Jr Sánchez Auto Service
 * Handles quote request form submissions.
 * Expects a POST request from the contact form (AJAX / fetch).
 * Returns JSON: { "success": true } or { "success": false, "message": "..." }
 *
 * SETUP: Update $recipientEmail below to the address where quotes should land.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// ── Configuration ──────────────────────────────────────────────────────────
$recipientEmail = 'info@jrsanchezautoservice.com'; // ← change to real inbox
$fromEmail      = 'noreply@jrsanchezautoservice.com';
$siteName       = 'Jr Sánchez Auto Service';
// ───────────────────────────────────────────────────────────────────────────

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// ── Sanitize & Validate ─────────────────────────────────────────────────────
function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

$name    = clean($_POST['name']    ?? '');
$email   = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$phone   = clean($_POST['phone']   ?? '');
$vehicle = clean($_POST['vehicle'] ?? '');

$errors = [];

if (empty($name)) {
    $errors[] = 'Name is required.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'A valid email address is required.';
}

if (empty($vehicle)) {
    $errors[] = 'Vehicle and issue description is required.';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// ── Build Email ─────────────────────────────────────────────────────────────
$subject = "New Quote Request from {$name} — {$siteName}";

$body  = "You have a new quote request from your website.\n\n";
$body .= "────────────────────────────\n";
$body .= "Name:    {$name}\n";
$body .= "Email:   {$email}\n";
if (!empty($phone)) {
    $body .= "Phone:   {$phone}\n";
}
$body .= "────────────────────────────\n";
$body .= "Vehicle / Issue:\n{$vehicle}\n";
$body .= "────────────────────────────\n\n";
$body .= "Reply directly to this email or call {$name} at {$phone}.\n";
$body .= "Submitted: " . date('F j, Y \a\t g:i A') . " (server time)\n";

$headers  = "From: {$siteName} <{$fromEmail}>\r\n";
$headers .= "Reply-To: {$name} <{$email}>\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

// ── Send ─────────────────────────────────────────────────────────────────────
$sent = mail($recipientEmail, $subject, $body, $headers);

if ($sent) {
    // Optional: send confirmation email to the customer
    $confirmSubject = "We received your request — {$siteName}";
    $confirmBody    = "Hi {$name},\n\n";
    $confirmBody   .= "Thanks for reaching out to Jr Sánchez Auto Service!\n\n";
    $confirmBody   .= "We received your quote request and will get back to you shortly.\n";
    $confirmBody   .= "If you need immediate assistance, give us a call at (919) 441-4735.\n\n";
    $confirmBody   .= "Your request summary:\n";
    $confirmBody   .= "────────────────────────────\n";
    $confirmBody   .= "{$vehicle}\n";
    $confirmBody   .= "────────────────────────────\n\n";
    $confirmBody   .= "Address: 3850 New Bern Avenue, Suite 100, Raleigh, NC 27610\n";
    $confirmBody   .= "Hours:   Mon–Fri 9AM–6PM | Sat 9AM–3PM\n\n";
    $confirmBody   .= "— The Jr Sánchez Auto Service Team\n";

    $confirmHeaders  = "From: {$siteName} <{$fromEmail}>\r\n";
    $confirmHeaders .= "Reply-To: {$siteName} <{$recipientEmail}>\r\n";
    $confirmHeaders .= "MIME-Version: 1.0\r\n";
    $confirmHeaders .= "Content-Type: text/plain; charset=UTF-8\r\n";

    mail($email, $confirmSubject, $confirmBody, $confirmHeaders);

    echo json_encode(['success' => true]);
} else {
    // mail() failed — log it server-side, return friendly error
    error_log("[{$siteName}] mail() failed for quote request from {$email}");
    echo json_encode([
        'success' => false,
        'message' => 'Our mail server had an issue. Please call us at (919) 441-4735.'
    ]);
}
