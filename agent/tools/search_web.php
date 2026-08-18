<?php

function search_web_tool(array $args): string
{
    $query = trim($args["query"] ?? "");

    if ($query === "") {
        return json_encode([
            "success" => false,
            "message" => "Search query is empty"
        ]);
    }

    // The provider URL is configurable so you can plug in your own
    // search backend (SerpAPI, Google CSE, Brave, etc.).
    $endpoint = getenv("SEARCH_API_URL") ?: "";

    if ($endpoint === "") {
        return json_encode([
            "success" => false,
            "message" => "Web search is not configured. Set the SEARCH_API_URL environment variable to a working search backend."
        ]);
    }

    $url = $endpoint . (str_contains($endpoint, "?") ? "&" : "?") . "q=" . urlencode($query);

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return json_encode([
            "success" => false,
            "message" => "Search failed",
            "error" => $error
        ]);
    }

    if ($httpCode !== 200) {
        return json_encode([
            "success" => false,
            "message" => "Search backend returned HTTP " . $httpCode,
            "raw" => substr($response, 0, 500)
        ]);
    }

    // Pass the raw response back to the model so it can extract the answer.
    return $response;
}
