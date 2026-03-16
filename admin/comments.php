<?php

$pageTitle = 'Управление комментариями';
require_once 'header.php';

$db      = getDB();
$action  = $_GET['action'] ?? 'list';
$delId   = (int)($_GET['id'] ?? 0);
$message = '';


if ($action === 'delete' && $delId > 0) {
    $stmt = $db->prepare('DELETE FROM comments WHERE id = ?');
    $stmt->execute([$delId]);

    if ($stmt->rowCount() > 0) {
        $message = 'success:Комментарий удалён.';
    } else {
        $message = 'error:Комментарий не найден.';
    }
}

$comments = $db->query(
    'SELECT c.id, c.content, c.likes, c.created_at,
            u.username,
            p.id AS post_id, p.title AS post_title
     FROM comments c
     JOIN users u ON u.id = c.user_id
     JOIN posts  p ON p.id = c.post_id
     ORDER BY c.created_at DESC'
)->fetchAll();
?>

<div class="admin-page-title">
    <h1>Комментарии</h1>
    <span style="font-family:var(--ff-mono);font-size:.85rem;color:var(--clr-ink-muted);">
        Всего: <?= count($comments) ?>
    </span>
</div>

<?php if ($message): ?>
    <?php [$type, $text] = explode(':', $message, 2); ?>
    <div class="alert alert-<?= e($type) ?>"><?= e($text) ?></div>
<?php endif; ?>

<?php if (empty($comments)): ?>
    <div class="empty-state">
        <div class="empty-icon">💬</div>
        <h3>Комментариев нет</h3>
        <p>Здесь появятся комментарии, когда пользователи начнут их оставлять.</p>
    </div>
<?php else: ?>

<div style="overflow-x:auto;">
<table class="data-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Автор</th>
            <th>Комментарий</th>
            <th>Пост</th>
            <th>♥ Лайки</th>
            <th>Дата</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($comments as $c): ?>
        <tr>
            <td style="font-family:var(--ff-mono);color:var(--clr-ink-muted);">
                <?= (int)$c['id'] ?>
            </td>
            <td style="font-weight:500;white-space:nowrap;">
                <?= e($c['username']) ?>
            </td>
            <td style="max-width:300px;">
                <span title="<?= e($c['content']) ?>">
                    <?= e(mb_strimwidth($c['content'], 0, 100, '…')) ?>
                </span>
            </td>
            <td>
                <a href="../post.php?id=<?= (int)$c['post_id'] ?>#comment-<?= (int)$c['id'] ?>"
                   target="_blank"
                   style="font-size:.88rem;">
                    <?= e(mb_strimwidth($c['post_title'], 0, 40, '…')) ?>
                </a>
            </td>
            <td style="font-family:var(--ff-mono);text-align:center;">
                <?= (int)$c['likes'] ?>
            </td>
            <td style="font-family:var(--ff-mono);font-size:.8rem;white-space:nowrap;">
                <?= formatDate($c['created_at']) ?>
            </td>
            <td>
                <button
                    class="btn btn-danger btn-sm"
                    onclick="confirmDelete(
                        'comments.php?action=delete&id=<?= (int)$c['id'] ?>',
                        'Удалить комментарий от <?= e(addslashes($c['username'])) ?>?'
                    )"
                >Удалить</button>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php endif; ?>

<?php require_once 'footer.php'; ?>
