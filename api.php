<?php
ob_start();
header('Content-Type: application/json');

ini_set('display_errors', 0);
error_reporting(E_ALL);

function respond($d) {
    if (!headers_sent()) header('Content-Type: application/json');
    if (ob_get_length()) ob_clean();
    echo json_encode($d);
    exit;
}

set_exception_handler(function ($e) {
    respond(['error' => 'Exception', 'message' => $e->getMessage()]);
});

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err) {
        respond(['error' => 'PHP Fatal', 'message' => $err['message']]);
    }
});

// ---------------- DB ----------------
$host = 'localhost';
$db   = 'foxai';
$user = 'root';
$pass = 'root';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    respond(['error' => $e->getMessage()]);
}

// ---------------- INPUT ----------------
$action = $_GET['action'] ?? '';
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) $data = [];

// ---------------- ROUTES ----------------

// REGISTER
if ($action === 'register') {
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $stmt->execute([
            $data['username'],
            password_hash($data['password'], PASSWORD_DEFAULT)
        ]);
        respond(['success' => true]);
    } catch (Exception $e) {
        respond(['error' => 'User exists']);
    }
}

// LOGIN
elseif ($action === 'login') {
    $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username=?");
    $stmt->execute([$data['username']]);
    $u = $stmt->fetch();

    if ($u && password_verify($data['password'], $u['password'])) {
        respond(['id' => $u['id'], 'username' => $u['username']]);
    }

    respond(['error' => 'Invalid']);
}

// GET CHATS
elseif ($action === 'get_chats') {
    $uid = $_SERVER['HTTP_X_USER_ID'] ?? 0;

    $stmt = $pdo->prepare("SELECT id,title FROM chats WHERE user_id=? ORDER BY id DESC");
    $stmt->execute([$uid]);

    respond($stmt->fetchAll());
}

// NEW CHAT
elseif ($action === 'new_chat') {
    $stmt = $pdo->prepare("INSERT INTO chats (user_id,title) VALUES (?,?)");
    $stmt->execute([
        $data['uid'],
        $data['title'] ?? 'New Chat'
    ]);

    respond(['id' => $pdo->lastInsertId()]);
}

// GET MESSAGES
elseif ($action === 'get_msgs') {
    $cid = $_GET['cid'] ?? 0;

    $stmt = $pdo->prepare("SELECT sender,content FROM msgs WHERE chat_id=? ORDER BY id ASC");
    $stmt->execute([$cid]);

    respond($stmt->fetchAll());
}

// SEND MESSAGE (CALL PYTHON SERVER)
elseif ($action === 'send_msg') {

    $chat_id = $data['chat_id'] ?? null;
    $content = $data['content'] ?? null;
    $sender  = $data['sender'] ?? 'user';

    if (!$chat_id || !$content) {
        respond(['error' => 'Missing chat_id or content']);
    }

    // save user message
    $pdo->prepare("INSERT INTO msgs (chat_id,sender,content) VALUES (?,?,?)")
        ->execute([$chat_id, $sender, $content]);

    // CALL PYTHON SERVER (NO CURL)
    $payload = json_encode([
        "chat_id" => $chat_id,
        "message" => $content
    ]);

    $context = stream_context_create([
        "http" => [
            "method"  => "POST",
            "header"  => "Content-Type: application/json\r\n",
            "content" => $payload,
            "timeout" => 30
        ]
    ]);

    $res = file_get_contents("http://127.0.0.1:5005/chat", false, $context);

    if ($res === false) {
        respond([
            "error" => "Python server unreachable"
        ]);
    }

    $json = json_decode($res, true);

    if (!is_array($json)) {
        respond([
            "error" => "Bad response from Python",
            "raw" => $res
        ]);
    }

    $reply = $json["reply"] ?? "No response";

    // save AI message
    $pdo->prepare("INSERT INTO msgs (chat_id,sender,content) VALUES (?,?,?)")
        ->execute([$chat_id, 'FoxAI', $reply]);

    respond(['reply' => $reply]);
}

respond(['error' => 'Invalid action']);