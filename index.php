<?php
require_once 'config/db.php';
session_start();

$db = getDB();

$perPage     = 5;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($currentPage - 1) * $perPage;

$totalStmt = $db->query('SELECT COUNT(*) FROM posts');
$total     = (int)$totalStmt->fetchColumn();
$totalPages = (int)ceil($total / $perPage);

$stmt = $db->prepare(
    'SELECT p.id, p.title, p.content, p.image, p.created_at,
            u.username,
            (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id) AS like_count
     FROM posts p
     JOIN users u ON u.id = p.user_id
     ORDER BY p.created_at DESC
     LIMIT :limit OFFSET :offset'
);
$stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

$pageTitle = 'Главная';
include 'includes/header.php';
?>

<main class="main-content">

    <?php if (empty($posts)): ?>
        <div class="empty-state">
            <div class="empty-icon">📝</div>
            <h3>Постов пока нет</h3>
            <p>Заходите позже — здесь скоро появятся материалы.</p>
        </div>
    <?php else: ?>

        <div style="margin-bottom:1.75rem;border-bottom:2px solid var(--clr-ink);padding-bottom:0.85rem;">
            <h1 style="font-size:1.6rem;">Все публикации</h1>
            <p style="color:var(--clr-ink-muted);font-size:0.88rem;margin:0;">
                Страница <?= $currentPage ?> из <?= max(1, $totalPages) ?> &mdash;
                <?= $total ?> <?= $total === 1 ? 'пост' : ($total < 5 ? 'поста' : 'постов') ?>
            </p>
        </div>

        <div class="posts-grid">
            <?php foreach ($posts as $post): ?>
                <?php
                $excerpt = mb_strlen($post['content']) > 200
                    ? mb_substr($post['content'], 0, 200) . '…'
                    : $post['content'];
                $hasImage = !empty($post['image']);
                ?>
                <article class="post-card <?= $hasImage ? 'has-image' : '' ?>">

                    <?php if ($hasImage): ?>
                        <div class="post-card-img">
                            <img
                                src="uploads/<?= e($post['image']) ?>"
                                alt="<?= e($post['title']) ?>"
                                loading="lazy"
                            >
                        </div>
                    <?php endif; ?>

                    <div class="post-card-body">
                        <div class="post-meta">
                            <span class="author"><?= e($post['username']) ?></span>
                            <span class="post-meta-sep">·</span>
                            <time datetime="<?= e($post['created_at']) ?>">
                                <?= formatDate($post['created_at']) ?>
                            </time>
                        </div>

                        <h2>
                            <a href="post.php?id=<?= (int)$post['id'] ?>">
                                <?= e($post['title']) ?>
                            </a>
                        </h2>

                        <p class="post-excerpt"><?= e($excerpt) ?></p>

                        <a href="post.php?id=<?= (int)$post['id'] ?>" class="read-more">
                            Читать далее
                        </a>
                        <?php if ($post['like_count'] > 0): ?>
                            <span class="card-likes">
                                ♥ <?= (int)$post['like_count'] ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Навигация по страницам">

            <?php if ($currentPage > 1): ?>
                <a href="?page=<?= $currentPage - 1 ?>" class="prev" aria-label="Предыдущая">
                    ← Предыдущая
                </a>
            <?php else: ?>
                <span class="prev disabled" style="opacity:.4;">← Предыдущая</span>
            <?php endif; ?>

            <?php
            $startPage = max(1, $currentPage - 3);
            $endPage   = min($totalPages, $currentPage + 3);
            for ($p = $startPage; $p <= $endPage; $p++):
            ?>
                <?php if ($p === $currentPage): ?>
                    <span class="current" aria-current="page"><?= $p ?></span>
                <?php else: ?>
                    <a href="?page=<?= $p ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
                <a href="?page=<?= $currentPage + 1 ?>" class="next" aria-label="Следующая">
                    Следующая →
                </a>
            <?php else: ?>
                <span class="next disabled" style="opacity:.4;">Следующая →</span>
            <?php endif; ?>

        </nav>
        <?php endif; ?>

    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
