<?php
error_reporting(E_ALL);
ini_set('display_errors', 0); 
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// ✅ Fallback logger
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    $msg = "[" . date("Y-m-d H:i:s") . "] ERROR $errno: $errstr in $errfile:$errline\n";
    file_put_contents(__DIR__ . "/debug.txt", $msg, FILE_APPEND);
});
set_exception_handler(function ($ex) {
    $msg = "[" . date("Y-m-d H:i:s") . "] EXCEPTION: " . $ex->getMessage() .
        " in " . $ex->getFile() . " on line " . $ex->getLine() . "\n";
    file_put_contents(__DIR__ . "/debug.txt", $msg, FILE_APPEND);
});

// ===== CONFIG =====
$API_KEY = "YOUR_TELEGRAM_BOT_API_KEY"; // <-- Replace with your bot token
$API_URL = "https://api.telegram.org/bot$API_KEY/";

// Storage
$usersFile = __DIR__ . "/users.json";
if (!file_exists($usersFile)) file_put_contents($usersFile, "{}");
$users = json_decode(file_get_contents($usersFile), true) ?: [];

// ===== FUNCTIONS =====
function apiRequest($method, $data = []) {
    global $API_URL;
    $ch = curl_init($API_URL . $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    $res = curl_exec($ch);
    if (!$res) file_put_contents(__DIR__."/debug.txt", "API ERROR: ".curl_error($ch)."\n", FILE_APPEND);
    curl_close($ch);
    return json_decode($res, true);
}

function sendMessage($chat_id, $text, $buttons = null) {
    $data = [
        "chat_id" => $chat_id,
        "text" => $text,
        "parse_mode" => "HTML"
    ];
    if ($buttons) {
        $data["reply_markup"] = json_encode([
            "inline_keyboard" => $buttons
        ]);
    }
    return apiRequest("sendMessage", $data);
}

// ===== HANDLE UPDATES =====
$update = json_decode(file_get_contents("php://input"), true);

if (isset($update["message"])) {
    $chat_id = $update["message"]["chat"]["id"];
    $text = trim($update["message"]["text"]);

    if (!isset($users[$chat_id])) {
        // New user: ask to join group + channel
        sendMessage($chat_id, "👋 Welcome!\n\nBefore using this bot, please join:\n\n👉 <a href='https://t.me/+cpifgpExeEs5NjZk'>Our Group</a>\n👉 <a href='https://t.me/LGCommunity1'>Our Channel</a>", [
            [["text" => "✅ Joined, Continue", "callback_data" => "continue"]]
        ]);
        $users[$chat_id] = ["step" => "wait_join"];
    } elseif ($text == "/start") {
        sendMessage($chat_id, "✨ Hello again! Ready to create a schedule?", [
            [["text" => "🕐 Create 1 Hour Gap", "callback_data" => "schedule_1h"]],
            [["text" => "⏱ Create 15 Min Gap", "callback_data" => "schedule_15m"]],
            [["text" => "⚡ Create 5 Min Gap", "callback_data" => "schedule_5m"]]
        ]);
        $users[$chat_id]["step"] = "main";
    }
    file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT));
}

if (isset($update["callback_query"])) {
    $chat_id = $update["callback_query"]["message"]["chat"]["id"];
    $data = $update["callback_query"]["data"];

    if ($data == "continue") {
        sendMessage($chat_id, "✅ Thanks for joining! Now select your schedule:", [
            [["text" => "🕐 1 Hour", "callback_data" => "schedule_1h"]],
            [["text" => "⏱ 15 Min", "callback_data" => "schedule_15m"]],
            [["text" => "⚡ 5 Min", "callback_data" => "schedule_5m"]]
        ]);
        $users[$chat_id]["step"] = "main";
    } elseif (strpos($data, "schedule_") === 0) {
        $gap = str_replace("schedule_", "", $data);
        $msg = "📅 Schedule created with gap: ";
        if ($gap == "1h") $msg .= "🕐 1 Hour";
        if ($gap == "15m") $msg .= "⏱ 15 Minutes";
        if ($gap == "5m") $msg .= "⚡ 5 Minutes";
        sendMessage($chat_id, $msg);
        $users[$chat_id]["last_schedule"] = $gap;
    }

    file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT));
}
