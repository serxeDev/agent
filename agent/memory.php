<?php

require_once __DIR__ . "/db.php";

function load_memory(string $sessionId): array
{
    $stmt = db()->prepare(
        "SELECT role, content
         FROM agent_memory
         WHERE session_id = :session_id
         ORDER BY id ASC"
    );

    $stmt->execute([
        ":session_id" => $sessionId
    ]);

    $history = [];

    foreach ($stmt->fetchAll() as $row) {
        // The new Gemini API does not accept "function" role - convert it to "user".
        $role = ($row["role"] === "function") ? "user" : $row["role"];
        $content = $row["content"];

        // Try to decode as JSON (function calls / function responses are stored as JSON).
        $decoded = json_decode($content, true);

        if (is_array($decoded) && isset($decoded["parts"]) && is_array($decoded["parts"])) {
            // Already a full Gemini content entry.
            $history[] = [
                "role" => $decoded["role"] ?? $role,
                "parts" => $decoded["parts"]
            ];
        } elseif (is_array($decoded) && isset($decoded["part_type"])) {
            // Structured function call / function response entry.
            $history[] = [
                "role" => $decoded["role"] ?? $role,
                "parts" => [$decoded["part"]]
            ];
        } else {
            // Plain text turn.
            $history[] = [
                "role" => $role,
                "parts" => [
                    [
                        "text" => $content
                    ]
                ]
            ];
        }
    }

    return $history;
}

function save_memory(string $sessionId, array $history): void
{
    $pdo = db();

    $delete = $pdo->prepare(
        "DELETE FROM agent_memory
         WHERE session_id = :session_id"
    );

    $delete->execute([
        ":session_id" => $sessionId
    ]);

    $insert = $pdo->prepare(
        "INSERT INTO agent_memory
         (session_id, role, content)
         VALUES (:session_id, :role, :content)"
    );

    foreach ($history as $turn) {
        $role = $turn["role"] ?? "user";
        $parts = $turn["parts"] ?? [];
        $firstPart = $parts[0] ?? [];

        if (isset($firstPart["text"])) {
            // Plain text turn.
            $content = $firstPart["text"];
        } elseif (isset($firstPart["functionCall"])) {
            // Function call turn - store the full structured part as JSON so we
            // can reconstruct it on load.
            $content = json_encode([
                "role" => $role,
                "part_type" => "function_call",
                "part" => $firstPart
            ], JSON_UNESCAPED_UNICODE);
        } elseif (isset($firstPart["functionResponse"])) {
            // Function response turn.
            $content = json_encode([
                "role" => $role,
                "part_type" => "function_response",
                "part" => $firstPart
            ], JSON_UNESCAPED_UNICODE);
        } else {
            // Fallback - store the entire turn as JSON.
            $content = json_encode([
                "role" => $role,
                "parts" => $parts
            ], JSON_UNESCAPED_UNICODE);
        }

        $insert->execute([
            ":session_id" => $sessionId,
            ":role" => $role,
            ":content" => $content
        ]);
    }
}
