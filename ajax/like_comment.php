<?php
require_once '../config/db.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Метод не поддерживается.']);
    exit;
}

$commentId = (int)($_POST['comment_id'] ?? 0);

if ($commentId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Неверный ID комментария.']);
    exit;
}

$db = getDB();

$stmt = $db->prepare('UPDATE comments SET likes = likes + 1 WHERE id = ?');
$stmt->execute([$commentId]);

if ($stmt->rowCount() === 0) {
    echo json_encode(['success' => false, 'error' => 'Комментарий не найден.']);
    exit;
}

$q     = $db->prepare('SELECT likes FROM comments WHERE id = ?');
$q->execute([$commentId]);
$likes = (int)$q->fetchColumn();

echo json_encode(['success' => true, 'likes' => $likes]);
