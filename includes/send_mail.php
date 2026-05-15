<?php
/**
 * Simplified email sending for InfinityFree
 * Uses PHP's built-in mail() function which works on InfinityFree
 */

function sendEmail($to, $subject, $message) {
    // Headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . MAIL_NAME . " <" . MAIL_FROM . ">" . "\r\n";
    $headers .= "Reply-To: " . MAIL_FROM . "\r\n";
    
    // Send email using PHP mail function
    return mail($to, $subject, $message, $headers);
}
?>
