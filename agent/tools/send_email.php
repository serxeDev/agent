<?php

function send_email_tool(array $args): string
{
    $to = filter_var(
        $args["to"] ?? "",
        FILTER_VALIDATE_EMAIL
    );

    $subject = trim($args["subject"] ?? "");
    $body = trim($args["body"] ?? "");

    if (!$to) {
        return json_encode([
            "success" => false,
            "message" => "Invalid email address"
        ]);
    }

    if ($subject === "" || $body === "") {
        return json_encode([
            "success" => false,
            "message" => "Email subject and body are required"
        ]);
    }

    $fromAddress = getenv("AGENT_EMAIL_FROM") ?: "agent@yourdomain.com";
    $fromName = getenv("AGENT_EMAIL_FROM_NAME") ?: "AI Agent";

    $headers = "From: " . $fromName . " <" . $fromAddress . ">\r\n";
    $headers .= "Reply-To: " . $fromAddress . "\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Prevent header injection.
    $subject = str_replace(["\r", "\n"], "", $subject);

    $sent = @mail($to, $subject, $body, $headers);

    if (!$sent) {
        $error = error_get_last()["message"] ?? "Unknown mail() error";
        return json_encode([
            "success" => false,
            "message" => "Email failed to send. Check your XAMPP / SMTP configuration.",
            "error" => $error
        ]);
    }

    return json_encode([
        "success" => true,
        "message" => "Email sent to " . $to
    ]);
}
