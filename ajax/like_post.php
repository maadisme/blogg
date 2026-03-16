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
    echo json_encode(['success' => false, 'error' => 'Необходима авторизация.', 'auth' => false]);
    exit;
}

$postId = (int)($_POST['post_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

if ($postId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Неверный ID поста.']);
    exit;
}

$db = getDB();

$check = $db->prepare('SELECT id FROM posts WHERE id = ? LIMIT 1');
$check->execute([$postId]);
if (!$check->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Пост не найден.']);
    exit;
}

$exists = $db->prepare('SELECT id FROM post_likes WHERE user_id = ? AND post_id = ? LIMIT 1');
$exists->execute([$userId, $postId]);
$alreadyLiked = (bool)$exists->fetch();

if ($alreadyLiked) {
    $db->prepare('DELETE FROM post_likes WHERE user_id = ? AND post_id = ?')
       ->execute([$userId, $postId]);
    $liked = false;
} else {
    $db->prepare('INSERT INTO post_likes (user_id, post_id) VALUES (?, ?)')
       ->execute([$userId, $postId]);
    $liked = true;
}

$countStmt = $db->prepare('SELECT COUNT(*) FROM post_likes WHERE post_id = ?');
$countStmt->execute([$postId]);
$count = (int)$countStmt->fetchColumn();

echo json_encode([
    'success' => true,
    'liked'   => $liked,
    'count'   => $count,
]);
