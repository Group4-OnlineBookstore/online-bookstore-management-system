
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

// Private email configuration
$configFile = __DIR__ . '/../../config/mail.local.php';

function sendReceiptEmail(
    $recipientEmail,
    $customerName,
    $receiptNumber,
    $total
): bool {

    global $configFile;

    if (!is_file($configFile)) {
        error_log('Email configuration file not found.');
        return false;
    }

    $mailConfig = require $configFile;

    if (
        empty($mailConfig['username']) ||
        empty($mailConfig['password'])
    ) {
        error_log('Email credentials are missing.');
        return false;
    }

    $mail = new PHPMailer(true);

    try {

        // Gmail SMTP settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->Username = $mailConfig['username'];
        $mail->Password = $mailConfig['password'];

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Sender and recipient
        $mail->setFrom(
            $mailConfig['username'],
            'Online Bookstore'
        );

        $mail->addAddress(
            $recipientEmail,
            $customerName
        );

        // Email content
        $mail->isHTML(true);
        $mail->Subject = 'Your Bookstore Purchase Receipt';

        $safeName = htmlspecialchars(
            $customerName,
            ENT_QUOTES,
            'UTF-8'
        );

        $safeReceipt = htmlspecialchars(
            $receiptNumber,
            ENT_QUOTES,
            'UTF-8'
        );

        $mail->Body = "
            <h2>Thank you for your purchase, {$safeName}!</h2>
            <p>Your payment was successful.</p>
            <p><strong>Receipt Number:</strong> {$safeReceipt}</p>
            <p><strong>Total Paid:</strong> RM "
            . number_format((float) $total, 2) .
            "</p>
            <p>Thank you for shopping with Online Bookstore.</p>
        ";

        $mail->AltBody =
            "Thank you for your purchase!\n" .
            "Receipt Number: {$receiptNumber}\n" .
            "Total Paid: RM " . number_format((float) $total, 2);

        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log('Mailer Error: ' . $mail->ErrorInfo);

        return false;
    }
}
