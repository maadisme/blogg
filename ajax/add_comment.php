<?php
require_once '../config/db.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Метод не поддерживается.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Необходима авторизация.']);
    exit;
}

$postId  = (int)($_POST['post_id'] ?? 0);
$content = trim($_POST['content'] ?? '');
$userId  = (int)$_SESSION['user_id'];

if ($postId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Неверный ID поста.']);
    exit;
}
if (mb_strlen($content) < 3) {
    echo json_encode(['success' => false, 'error' => 'Комментарий слишком короткий.']);
    exit;
}
if (mb_strlen($content) > 1000) {
    echo json_encode(['success' => false, 'error' => 'Комментарий слишком длинный (максимум 1000 символов).']);
    exit;
}

$db = getDB();

$check = $db->prepare('SELECT id FROM posts WHERE id = ? LIMIT 1');
$check->execute([$postId]);
if (!$check->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Пост не найден.']);
    exit;
}

$stmt = $db->prepare(
    'INSERT INTO comments (content, user_id, post_id) VALUES (?, ?, ?)'
);
$stmt->execute([$content, $userId, $postId]);
$commentId = $db->lastInsertId();

echo json_encode([
    'success' => true,
    'comment' => [
        'id'       => $commentId,
        'content'  => $content,
        'username' => $_SESSION['username'],
        'date'     => formatDate(date('Y-m-d H:i:s')),
    ]
]);
