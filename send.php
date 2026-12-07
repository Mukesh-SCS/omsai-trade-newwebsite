<?php
/**
 * Om Sai Trade Concern - Contact & Enquiry Form Handler
 * Supports both AJAX (JSON) and standard HTML POST submissions.
 */

ob_start();

$recipientEmail = 'info@omsai-trade.com';
$senderEmail    = 'info@omsai-trade.com';
$appName        = 'Om Sai Trade Concern';

$allowedPages = array('enquiry.html', 'contact-us.html');
$requestedPage = isset($_POST['source_page']) ? basename(trim($_POST['source_page'])) : 'enquiry.html';
$formPage = in_array($requestedPage, $allowedPages, true) ? $requestedPage : 'enquiry.html';

$isAjax = (
    (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
    (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
    (isset($_POST['ajax']) && $_POST['ajax'] === '1')
);

if ($isAjax) {
    @ini_set('display_errors', '0');
}

/**
 * Send JSON response and exit when called via AJAX.
 */
function respondJson($ok, $message, $statusCode = 200) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(array(
        'ok'      => $ok,
        'message' => $message,
    ));
    exit;
}

/**
 * Strip line breaks to prevent SMTP header injection.
 */
function sanitizeHeaderValue($value) {
    $cleaned = preg_replace('/[\r\n\t]+/', ' ', trim((string)$value));
    return trim(str_replace(array('"', '<', '>'), '', $cleaned));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        respondJson(false, 'Invalid request method.', 405);
    }
    header('Location: ' . $formPage);
    exit;
}

// Honeypot check for automated spam bots
if (!empty($_POST['website'])) {
    $spamMessage = 'Thank you! Your message has been submitted successfully. We will get in touch with you soon.';
    if ($isAjax) {
        respondJson(true, $spamMessage, 200);
    }
    renderHtmlResponse($formPage, true, $spamMessage);
    exit;
}

// Check for common header injection patterns in all fields
$blockedPatterns = array('content-type:', 'mime-version:', 'multipart/mixed', 'bcc:', 'cc:');
foreach ($_POST as $key => $val) {
    if (is_array($val)) {
        continue;
    }
    $lowerVal = strtolower($val);
    foreach ($blockedPatterns as $pattern) {
        if (strpos($lowerVal, $pattern) !== false) {
            $errMsg = 'Illegal characters detected in input. Please review your message and try again.';
            if ($isAjax) {
                respondJson(false, $errMsg, 400);
            }
            renderHtmlResponse($formPage, false, $errMsg);
            exit;
        }
    }
}

$name    = isset($_POST['Name']) ? trim((string)$_POST['Name']) : '';
$email   = isset($_POST['Email']) ? trim((string)$_POST['Email']) : '';
$phone   = isset($_POST['Phone']) ? trim((string)$_POST['Phone']) : '';
$company = isset($_POST['Company']) ? trim((string)$_POST['Company']) : '';
$subject = isset($_POST['Subject']) ? trim((string)$_POST['Subject']) : '';
$message = isset($_POST['Message']) ? trim((string)$_POST['Message']) : '';

// Validate required fields
if ($name === '' || $email === '' || $message === '') {
    $errMsg = 'Please fill in all required fields (Name, Email, and Message).';
    if ($isAjax) {
        respondJson(false, $errMsg, 400);
    }
    renderHtmlResponse($formPage, false, $errMsg);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errMsg = 'Please enter a valid email address (for example, name@example.com).';
    if ($isAjax) {
        respondJson(false, $errMsg, 400);
    }
    renderHtmlResponse($formPage, false, $errMsg);
    exit;
}

$safeName    = sanitizeHeaderValue($name);
$safeEmail   = preg_replace('/[\r\n\s]+/', '', $email);
$safeSubject = sanitizeHeaderValue($subject);

$mailSubject = $safeSubject !== ''
    ? "[{$appName}] {$safeSubject} - {$safeName}"
    : "[{$appName}] New Website Inquiry from {$safeName}";

// Use domain sender for SPF/DKIM/DMARC deliverability; Reply-To goes to visitor
$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
$headers .= "From: \"{$appName}\" <{$senderEmail}>\r\n";
$headers .= "Reply-To: \"{$safeName}\" <{$safeEmail}>\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

// Build clean HTML email body
$rows = '';
$displayFields = array(
    'Name'        => $name,
    'Email'       => $email,
    'Phone'       => $phone,
    'Company'     => $company,
    'Subject'     => $subject,
    'Source Page' => $formPage,
    'Message'     => $message,
);

foreach ($displayFields as $label => $value) {
    if ($value === '') {
        continue;
    }
    $escapedLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    $escapedValue = nl2br(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
    $rows .= "<tr><td style=\"padding:8px 12px;border:1px solid #e2e8f0;background:#f8fafc;font-weight:600;width:140px;vertical-align:top;\">{$escapedLabel}</td>"
           . "<td style=\"padding:8px 12px;border:1px solid #e2e8f0;color:#1e293b;\">{$escapedValue}</td></tr>";
}

$htmlBody = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;color:#1e293b;line-height:1.6;">'
          . '<div style="max-width:640px;margin:0 auto;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">'
          . '<div style="background:#016BB9;color:#ffffff;padding:16px 20px;">'
          . '<h2 style="margin:0;font-size:18px;">New Inquiry - ' . htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') . '</h2>'
          . '</div>'
          . '<div style="padding:20px;">'
          . '<p style="margin-top:0;">A visitor submitted the following details on your website:</p>'
          . '<table style="width:100%;border-collapse:collapse;">' . $rows . '</table>'
          . '</div>'
          . '</div></body></html>';

$sent = false;
if (function_exists('mail')) {
    $sent = @mail($recipientEmail, $mailSubject, $htmlBody, $headers, "-f{$senderEmail}");
    if (!$sent) {
        $sent = @mail($recipientEmail, $mailSubject, $htmlBody, $headers);
    }
}

if ($sent) {
    $okMsg = 'Thank you, ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '! Your message has been sent successfully. Our team will contact you within 24–48 business hours.';
    if ($isAjax) {
        respondJson(true, 'Thank you! Your message has been sent successfully. Our team will contact you within 24–48 business hours.', 200);
    }
    renderHtmlResponse($formPage, true, $okMsg);
} else {
    $failMsg = 'We could not send your message automatically right now. Please email us directly at info@omsai-trade.com or call +977-71-587633.';
    if ($isAjax) {
        respondJson(false, $failMsg, 500);
    }
    renderHtmlResponse($formPage, false, $failMsg);
}

/**
 * Render the source HTML page with an inline status banner above the form.
 */
function renderHtmlResponse($formPage, $success, $feedbackText) {
    if (!file_exists($formPage)) {
        echo '<p>' . $feedbackText . '</p>';
        return;
    }

    $page = file_get_contents($formPage);
    if ($page === false) {
        echo '<p>' . $feedbackText . '</p>';
        return;
    }

    $className = $success ? 'form-message form-message-success' : 'form-message form-message-error';
    $banner = '<div class="' . $className . '" role="alert" style="display:block;margin-bottom:20px;">'
            . $feedbackText
            . '</div>';

    if ($success) {
        // Replace the submitted form with the success message and a button to send another message
        $replacement = $banner . '<div style="text-align:center;margin-top:16px;"><a href="' . htmlspecialchars($formPage, ENT_QUOTES, 'UTF-8') . '" class="btn btn-secondary">Send Another Message</a></div>';
        $updated = preg_replace('/<form\b[^>]*>.*?<\/form>/is', $replacement, $page, 1);
    } else {
        // Keep the form on error and insert the banner right before the form
        $updated = preg_replace('/(<form\b[^>]*>)/is', $banner . '$1', $page, 1);
    }

    echo $updated !== null ? $updated : $banner . $page;
}
?>
