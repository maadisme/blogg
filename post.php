<?php
require_once 'config/db.php';
session_start();

$db     = getDB();
$postId = (int)($_GET['id'] ?? 0);

if ($postId <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare(
    'SELECT p.*, u.username FROM posts p
     JOIN users u ON u.id = p.user_id
     WHERE p.id = ?'
);
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Пост не найден';
    include 'includes/header.php';
    echo '<main class="main-content"><div class="empty-state"><div class="empty-icon">🔍</div>
          <h3>Пост не найден</h3><p><a href="index.php">Вернуться на главную</a></p></div></main>';
    include 'includes/footer.php';
    exit;
}

$likeCount = 0;
$userLiked = false;
$likesStmt = $db->prepare('SELECT COUNT(*) FROM post_likes WHERE post_id = ?');
$likesStmt->execute([$postId]);
$likeCount = (int)$likesStmt->fetchColumn();

if (isset($_SESSION['user_id'])) {
    $myLike = $db->prepare('SELECT id FROM post_likes WHERE user_id = ? AND post_id = ? LIMIT 1');
    $myLike->execute([$_SESSION['user_id'], $postId]);
    $userLiked = (bool)$myLike->fetch();
}

$cStmt = $db->prepare(
    'SELECT c.*, u.username FROM comments c
     JOIN users u ON u.id = c.user_id
     WHERE c.post_id = ?
     ORDER BY c.created_at ASC'
);
$cStmt->execute([$postId]);
$comments = $cStmt->fetchAll();

$isLogged = isset($_SESSION['user_id']);
$pageTitle = $post['title'];
include 'includes/header.php';
?>

<main class="main-content">

    <nav class="breadcrumb" aria-label="Хлебные крошки">
        <a href="index.php">Главная</a>
        <span class="breadcrumb-sep">›</span>
        <span><?= e(mb_strimwidth($post['title'], 0, 50, '…')) ?></span>
    </nav>

    <article class="post-full">
        <header class="post-full-header">
            <div class="post-meta">
                <span class="author"><?= e($post['username']) ?></span>
                <span class="post-meta-sep">·</span>
                <time datetime="<?= e($post['created_at']) ?>">
                    <?= formatDate($post['created_at']) ?>
                </time>
                <?php if ($post['updated_at'] !== $post['created_at']): ?>
                    <span class="post-meta-sep">·</span>
                    <span>ред. <?= formatDate($post['updated_at']) ?></span>
                <?php endif; ?>
            </div>
            <h1><?= e($post['title']) ?></h1>
        </header>

        <?php if (!empty($post['image'])): ?>
            <div class="post-full-img">
                <img
                    src="uploads/<?= e($post['image']) ?>"
                    alt="<?= e($post['title']) ?>"
                >
            </div>
        <?php endif; ?>

        <div class="post-full-body">
            <?php
            echo nl2br(e($post['content']));
            ?>
        </div>

        <div class="post-like-bar">
            <button
                class="post-like-btn <?= $userLiked ? 'liked' : '' ?>"
                id="post-like-btn"
                onclick="likePost(this)"
                data-id="<?= $postId ?>"
                <?= !$isLogged ? 'title="Войдите, чтобы поставить лайк"' : 'title="Нравится"' ?>
            >
                <span class="heart-icon"><?= $userLiked ? '♥' : '♡' ?></span>
                <span class="post-like-count" id="post-like-count"><?= $likeCount ?></span>
                <span class="like-label"><?= $userLiked ? 'Нравится' : 'Нравится' ?></span>
            </button>
            <?php if (!$isLogged): ?>
                <span class="like-hint">
                    <a href="login.php">Войдите</a>, чтобы поставить лайк
                </span>
            <?php endif; ?>
        </div>
    </article>

    <section class="comments-section" id="comments">
        <h3>
            Комментарии
            <span class="comment-count-badge" id="comment-count">
                <?= count($comments) ?>
            </span>
        </h3>

        <div class="comment-list" id="comment-list">
            <?php foreach ($comments as $comment): ?>
                <div class="comment-item" id="comment-<?= (int)$comment['id'] ?>">
                    <div class="comment-header">
                        <span class="comment-author"><?= e($comment['username']) ?></span>
                        <time class="comment-date"
                              datetime="<?= e($comment['created_at']) ?>">
                            <?= formatDate($comment['created_at']) ?>
                        </time>
                    </div>
                    <p class="comment-text"><?= nl2br(e($comment['content'])) ?></p>
                    <button
                        class="like-btn"
                        data-id="<?= (int)$comment['id'] ?>"
                        onclick="likeComment(this)"
                        title="Нравится"
                    >
                        ♥ <span class="like-count"><?= (int)$comment['likes'] ?></span>
                    </button>
                </div>
            <?php endforeach; ?>

            <?php if (empty($comments)): ?>
                <p id="no-comments"
                   style="color:var(--clr-ink-muted);font-style:italic;text-align:center;padding:1.5rem 0;">
                    Комментариев пока нет. Будьте первым!
                </p>
            <?php endif; ?>
        </div>

        <?php if ($isLogged): ?>
            <div class="comment-form-wrap">
                <h4>Оставить комментарий</h4>
                <div id="comment-msg"></div>
                <div class="form-group">
                    <label for="comment-text">Ваш комментарий</label>
                    <textarea
                        id="comment-text"
                        placeholder="Напишите что-нибудь…"
                        rows="4"
                        maxlength="1000"
                    ></textarea>
                </div>
                <button
                    class="btn btn-primary"
                    onclick="submitComment()"
                    id="submit-btn"
                >
                    Отправить
                </button>
            </div>
        <?php else: ?>
            <div class="auth-notice">
                Чтобы оставить комментарий,
                <a href="login.php">войдите</a> или
                <a href="register.php">зарегистрируйтесь</a>.
            </div>
        <?php endif; ?>
    </section>

</main>

<script>
function submitComment() {
    const textarea  = document.getElementById('comment-text');
    const msgDiv    = document.getElementById('comment-msg');
    const submitBtn = document.getElementById('submit-btn');
    const content   = textarea.value.trim();

    if (!content) {
        showMsg('Введите текст комментария.', 'error');
        return;
    }
    if (content.length < 3) {
        showMsg('Комментарий слишком короткий (минимум 3 символа).', 'error');
        return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Отправка…';

    fetch('ajax/add_comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'post_id=<?= $postId ?>&content=' + encodeURIComponent(content)
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            var noComments = document.getElementById('no-comments');
            if (noComments) noComments.remove();

            var html = '<div class="comment-item" id="comment-' + data.comment.id + '" '
                     + 'style="animation:fadeIn .4s ease">'
                     + '<div class="comment-header">'
                     + '<span class="comment-author">' + escapeHtml(data.comment.username) + '</span>'
                     + '<time class="comment-date">' + data.comment.date + '</time>'
                     + '</div>'
                     + '<p class="comment-text">' + escapeHtml(data.comment.content).replace(/\n/g,'<br>') + '</p>'
                     + '<button class="like-btn" data-id="' + data.comment.id + '" '
                     + 'onclick="likeComment(this)">♥ <span class="like-count">0</span></button>'
                     + '</div>';

            document.getElementById('comment-list').insertAdjacentHTML('beforeend', html);

            var badge = document.getElementById('comment-count');
            badge.textContent = parseInt(badge.textContent) + 1;

            textarea.value = '';
            showMsg('Комментарий добавлен!', 'success');
        } else {
            showMsg(data.error || 'Ошибка при добавлении.', 'error');
        }
    })
    .catch(function() {
        showMsg('Сетевая ошибка. Попробуйте ещё раз.', 'error');
    })
    .finally(function() {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Отправить';
    });
}

function likeComment(btn) {
    var commentId = btn.getAttribute('data-id');
    var countEl   = btn.querySelector('.like-count');

    if (btn.classList.contains('liked')) return; 

    fetch('ajax/like_comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'comment_id=' + commentId
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            countEl.textContent = data.likes;
            btn.classList.add('liked');
        }
    })
    .catch(function() {
        countEl.textContent = parseInt(countEl.textContent) + 1;
        btn.classList.add('liked');
    });
}

function likePost(btn) {
    var postId  = btn.getAttribute('data-id');
    var countEl = document.getElementById('post-like-count');
    var heartEl = btn.querySelector('.heart-icon');
    var labelEl = btn.querySelector('.like-label');

    if (btn.disabled) return;

    <?php if (!$isLogged): ?>
    window.location.href = 'login.php';
    return;
    <?php endif; ?>

    btn.disabled = true;

    fetch('ajax/like_post.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'post_id=' + postId
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            countEl.textContent = data.count;
            if (data.liked) {
                btn.classList.add('liked');
                heartEl.textContent = '♥'
                btn.style.transform = 'scale(1.15)';
                setTimeout(function() { btn.style.transform = ''; }, 200);
            } else {
                btn.classList.remove('liked');
                heartEl.textContent = '♡';
            }
        } else if (data.auth === false) {
            window.location.href = 'login.php';
        }
    })
    .catch(function() {
    })
    .finally(function() {
        btn.disabled = false;
    });
}

function showMsg(text, type) {
    var div = document.getElementById('comment-msg');
    div.innerHTML = '<div class="alert alert-' + (type === 'error' ? 'error' : 'success') + '">'
                  + escapeHtml(text) + '</div>';
    setTimeout(function() { div.innerHTML = ''; }, 4000);
}

function escapeHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;')
              .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

var style = document.createElement('style');
style.textContent = '@keyframes fadeIn { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:none; } }';
document.head.appendChild(style);
</script>

<?php include 'includes/footer.php'; ?>
