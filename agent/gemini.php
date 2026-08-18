<?php

function gemini_request(array $contents, array $tools = []): array
{
    // Read API key from environment variable, fall back to the one in the file.
    // Set GEMINI_API_KEY in your XAMPP environment / php.ini to override.
    $apiKey = getenv("GEMINI_API_KEY");
    if (!$apiKey) {
        $apiKey = "#YOUR API KEY HERE";
    }

    // Model name is configurable so you can switch easily if a model is renamed/deprecated.
    // Default: gemini-flash-latest (stable alias). Override via the GEMINI_MODEL environment variable.
    // Other working options: gemini-2.5-flash-lite, gemini-3.5-flash, gemini-2.5-pro, gemma-4-31b-it.
    $model = getenv("GEMINI_MODEL") ?: "gemini-flash-latest";

    $url =
        "https://generativelanguage.googleapis.com/v1beta/models/" .
        rawurlencode($model) . ":generateContent?key=" . $apiKey;

    $payload = [
        "contents" => $contents
    ];

    if (!empty($tools)) {
        $payload["tools"] = [
            [
                "functionDeclarations" => $tools
            ]
        ];
    }

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    if ($response === false) {
        curl_close($ch);
        throw new RuntimeException("Gemini request failed: " . $curlError);
    }

    curl_close($ch);

    if ($httpCode !== 200) {
        $decoded = json_decode($response, true);
        $apiMessage = $decoded["error"]["message"] ?? $response;
        $apiCode = $decoded["error"]["code"] ?? $httpCode;

        throw new RuntimeException(
            "Gemini API error (HTTP {$apiCode}, model: {$model}): " . $apiMessage
        );
    }

    $decoded = json_decode($response, true);

    if (!is_array($decoded)) {
        throw new RuntimeException("Gemini returned invalid JSON.");
    }

    return $decoded;
}

function parse_gemini_response(array $response): array
{
    $part = $response["candidates"][0]["content"]["parts"][0] ?? [];

    if (isset($part["functionCall"])) {
        return [
            "type" => "function_call",
            "name" => $part["functionCall"]["name"],
            "args" => $part["functionCall"]["args"] ?? [],
            // Preserve the entire functionCall part so thoughtSignature is kept
            // when we echo it back to the API in the next request.
            "part" => $part,
        ];
    }

    return [
        "type" => "text",
        "text" => $part["text"] ?? ""
    ];
}
