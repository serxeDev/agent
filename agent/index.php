<?php

require_once __DIR__ . "/agent.php";

// Serve the chat UI on GET requests.
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    render_chat_ui();
    exit;
}

// JSON API for POST requests.
header("Content-Type: application/json");

$raw = file_get_contents("php://input");
$input = json_decode($raw, true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid JSON body"]);
    exit;
}

$message = trim((string)($input["message"] ?? ""));
$sessionId = trim((string)($input["session_id"] ?? ""));

if ($message === "" || $sessionId === "") {
    http_response_code(400);
    echo json_encode([
        "error" => "message and session_id are required"
    ]);
    exit;
}

try {
    $reply = run_agent($message, $sessionId);

    echo json_encode([
        "reply" => $reply,
        "session_id" => $sessionId
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "error" => $e->getMessage()
    ]);
}

function render_chat_ui(): void
{
    header("Content-Type: text/html; charset=UTF-8");
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AI Agent Chat</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    brand: {
                        50:  "#eef2ff",
                        100: "#e0e7ff",
                        500: "#6366f1",
                        600: "#4f46e5",
                        700: "#4338ca",
                    }
                },
                animation: {
                    "fade-in": "fadeIn 0.2s ease",
                    "bounce-dot": "bounceDot 1.2s infinite",
                },
                keyframes: {
                    fadeIn: {
                        "0%": { opacity: "0", transform: "translateY(4px)" },
                        "100%": { opacity: "1", transform: "translateY(0)" },
                    },
                    bounceDot: {
                        "0%, 60%, 100%": { transform: "translateY(0)", opacity: "0.4" },
                        "30%":           { transform: "translateY(-6px)", opacity: "1" },
                    },
                },
            },
        },
    };
</script>
<style>
    /* Tiny enhancements Tailwind can't do via config alone. */
    html, body { height: 100%; }
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }

    #chat::-webkit-scrollbar { width: 6px; }
    #chat::-webkit-scrollbar-thumb { background: #334155; border-radius: 3px; }
    #chat::-webkit-scrollbar-track { background: transparent; }

    .typing-dot { animation: bounceDot 1.2s infinite; }
    .typing-dot:nth-child(2) { animation-delay: 0.15s; }
    .typing-dot:nth-child(3) { animation-delay: 0.30s; }
</style>
</head>
<body class="h-full bg-slate-900 text-slate-100 antialiased">

<div class="flex flex-col h-full max-w-3xl mx-auto">

    <!-- Header -->
    <header class="flex items-center justify-between px-5 py-4 bg-slate-800 border-b border-slate-700 shadow-sm">
        <h1 class="flex items-center gap-3 text-base font-semibold">
            <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_8px] shadow-emerald-400/70"></span>
            <span>AI Agent</span>
            <span class="hidden sm:inline text-xs font-normal text-slate-400">powered by Gemini</span>
        </h1>
        <div class="flex items-center gap-2">
            <span id="sessionTag" class="hidden sm:inline text-xs text-slate-500 font-mono"></span>
            <button id="clearBtn"
                class="px-3 py-1.5 text-sm rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-200 transition">
                Clear
            </button>
        </div>
    </header>

    <!-- Chat area -->
    <main id="chat"
        class="flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-3 bg-gradient-to-b from-slate-900 to-slate-950">

        <!-- Empty state -->
        <div id="empty" class="flex flex-col items-center justify-center h-full text-center gap-3 px-4 py-10">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 flex items-center justify-center text-3xl shadow-lg">
                ✨
            </div>
            <h2 class="text-xl font-semibold text-slate-100">How can I help you today?</h2>
            <p class="text-sm text-slate-400 max-w-md">
                I can answer questions, save notes, search the web, and send emails. Try one of these to get started:
            </p>
            <div class="flex flex-wrap gap-2 justify-center mt-2">
                <button data-prompt="Hello! What can you do?"
                    class="px-4 py-2 text-sm rounded-full bg-slate-800 hover:bg-brand-600 border border-slate-700 hover:border-brand-500 text-slate-200 transition">
                    What can you do?
                </button>
                <button data-prompt="Save a note: remember to buy groceries tomorrow."
                    class="px-4 py-2 text-sm rounded-full bg-slate-800 hover:bg-brand-600 border border-slate-700 hover:border-brand-500 text-slate-200 transition">
                    Save a note
                </button>
                <button data-prompt="Search the web for the latest news about AI agents."
                    class="px-4 py-2 text-sm rounded-full bg-slate-800 hover:bg-brand-600 border border-slate-700 hover:border-brand-500 text-slate-200 transition">
                    Search the web
                </button>
            </div>
        </div>
    </main>

    <!-- Input area -->
    <footer class="px-4 sm:px-6 py-4 bg-slate-800 border-t border-slate-700">
        <div class="flex items-end gap-3">
            <textarea id="message" rows="1"
                placeholder="Type your message... (Enter to send, Shift+Enter for new line)"
                class="flex-1 resize-none bg-slate-900 text-slate-100 placeholder-slate-500
                       border border-slate-700 focus:border-brand-500 rounded-xl px-4 py-3
                       text-sm outline-none transition max-h-40 overflow-y-auto"></textarea>
            <button id="send"
                class="shrink-0 bg-brand-600 hover:bg-brand-700 disabled:bg-slate-700 disabled:text-slate-500
                       text-white font-semibold rounded-xl px-5 py-3 text-sm transition shadow-sm">
                Send
            </button>
        </div>
        <p class="text-[11px] text-slate-500 mt-2 text-center">
            Responses are generated by AI. Verify important information.
        </p>
    </footer>
</div>

<script>
    const chat        = document.getElementById("chat");
    const empty       = document.getElementById("empty");
    const messageInput = document.getElementById("message");
    const sendBtn     = document.getElementById("send");
    const clearBtn    = document.getElementById("clearBtn");
    const sessionTag  = document.getElementById("sessionTag");

    // Persistent session ID.
    let sessionId = localStorage.getItem("agent_session_id");
    if (!sessionId) {
        sessionId = "sess_" + Date.now() + "_" + Math.random().toString(36).slice(2, 10);
        localStorage.setItem("agent_session_id", sessionId);
    }
    sessionTag.textContent = sessionId.slice(0, 14) + "…";

    let busy = false;

    function autoResize() {
        messageInput.style.height = "auto";
        messageInput.style.height = Math.min(messageInput.scrollHeight, 160) + "px";
    }

function addMessage(role, text, isError = false) {
        if (empty) empty.remove();

        const wrapper = document.createElement("div");
        wrapper.className = `flex flex-col animate-fade-in ${role === "user" ? "items-end" : "items-start"}`;

        const roleLabel = document.createElement("div");
        roleLabel.className = "text-[11px] text-slate-500 mb-1 px-1";
        roleLabel.textContent = role === "user" ? "You" : "Agent";

        const bubble = document.createElement("div");
        if (isError) {
            bubble.className = "max-w-[85%] sm:max-w-[75%] px-4 py-3 rounded-2xl text-sm whitespace-pre-wrap break-words " +
                               "bg-red-500/10 border border-red-500/40 text-red-300 rounded-bl-sm";
        } else if (role === "user") {
            bubble.className = "max-w-[85%] sm:max-w-[75%] px-4 py-3 rounded-2xl text-sm whitespace-pre-wrap break-words " +
                               "bg-brand-600 text-white rounded-br-sm shadow";
        } else {
            bubble.className = "max-w-[85%] sm:max-w-[75%] px-4 py-3 rounded-2xl text-sm whitespace-pre-wrap break-words " +
                               "bg-slate-800 border border-slate-700 text-slate-100 rounded-bl-sm";
        }
        bubble.textContent = text;

        wrapper.appendChild(roleLabel);
        wrapper.appendChild(bubble);
        chat.appendChild(wrapper);
        chat.scrollTop = chat.scrollHeight;
    }

    function addTypingIndicator() {
        if (empty) empty.remove();

        const wrapper = document.createElement("div");
        wrapper.id = "typing";
        wrapper.className = "flex flex-col items-start animate-fade-in";

        const roleLabel = document.createElement("div");
        roleLabel.className = "text-[11px] text-slate-500 mb-1 px-1";
        roleLabel.textContent = "Agent";

        const bubble = document.createElement("div");
        bubble.className = "px-4 py-3 rounded-2xl rounded-bl-sm bg-slate-800 border border-slate-700";
        bubble.innerHTML =
            '<div class="flex gap-1.5">' +
                '<span class="typing-dot w-2 h-2 rounded-full bg-slate-400"></span>' +
                '<span class="typing-dot w-2 h-2 rounded-full bg-slate-400"></span>' +
                '<span class="typing-dot w-2 h-2 rounded-full bg-slate-400"></span>' +
            '</div>';

        wrapper.appendChild(roleLabel);
        wrapper.appendChild(bubble);
        chat.appendChild(wrapper);
        chat.scrollTop = chat.scrollHeight;
    }

    function removeTypingIndicator() {
        const t = document.getElementById("typing");
        if (t) t.remove();
    }

    async function sendMessage() {
        const text = messageInput.value.trim();
        if (!text || busy) return;

        busy = true;
        sendBtn.disabled = true;
        messageInput.disabled = true;

        addMessage("user", text);
        messageInput.value = "";
        autoResize();
        addTypingIndicator();

        try {
            const res = await fetch(window.location.href, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    message: text,
                    session_id: sessionId
                })
            });

            const data = await res.json();

            removeTypingIndicator();

            if (!res.ok) {
                addMessage("agent", data.error || "Something went wrong.", true);
            } else {
                addMessage("agent", data.reply || "(no response)");
            }
        } catch (err) {
            removeTypingIndicator();
            addMessage("agent", "Network error: " + err.message, true);
        } finally {
            busy = false;
            sendBtn.disabled = false;
            messageInput.disabled = false;
            messageInput.focus();
        }
    }

    sendBtn.addEventListener("click", sendMessage);

    messageInput.addEventListener("keydown", (e) => {
        if (e.key === "Enter" && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    messageInput.addEventListener("input", autoResize);

    clearBtn.addEventListener("click", () => {
        if (!confirm("Clear this conversation? Your session ID stays the same.")) return;
        while (chat.firstChild) chat.removeChild(chat.firstChild);
        const refreshed = document.createElement("div");
        refreshed.className = "flex flex-col items-center justify-center h-full text-center gap-3 px-4 py-10";
        refreshed.innerHTML =
            '<div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 flex items-center justify-center text-3xl shadow-lg">🧹</div>' +
            '<h2 class="text-xl font-semibold text-slate-100">Conversation cleared</h2>' +
            '<p class="text-sm text-slate-400">Start a new message below.</p>';
        chat.appendChild(refreshed);
    });

    // Suggestion buttons.
    document.querySelectorAll("button[data-prompt]").forEach(btn => {
        btn.addEventListener("click", () => {
            messageInput.value = btn.dataset.prompt;
            messageInput.focus();
            autoResize();
        });
    });

    messageInput.focus();
</script>
</body>
</html><?php
}
