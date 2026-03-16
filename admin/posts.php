<?php

$pageTitle = 'Управление постами';
require_once 'header.php'; 

$db      = getDB();
$action  = $_GET['action'] ?? 'list';
$editId  = (int)($_GET['id'] ?? 0);
$message = '';
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title']   ?? '');
    $content = trim($_POST['content'] ?? '');
    $postId  = (int)($_POST['post_id'] ?? 0);

    if (mb_strlen($title) < 3 || mb_strlen($title) > 255) {
        $errors[] = 'Заголовок: от 3 до 255 символов.';
    }
    if (mb_strlen($content) < 10) {
        $errors[] = 'Текст поста слишком короткий (минимум 10 символов).';
    }

    $imageName = null;
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $phpErrors = [
                UPLOAD_ERR_INI_SIZE   => 'Файл превышает upload_max_filesize в php.ini.',
                UPLOAD_ERR_FORM_SIZE  => 'Файл превышает MAX_FILE_SIZE формы.',
                UPLOAD_ERR_PARTIAL    => 'Файл загружен не полностью.',
                UPLOAD_ERR_NO_TMP_DIR => 'Нет временной папки для загрузки.',
                UPLOAD_ERR_CANT_WRITE => 'Не удалось записать файл на диск.',
            ];
            $errors[] = $phpErrors[$file['error']] ?? 'Ошибка загрузки файла (код ' . $file['error'] . ').';

        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Изображение: максимальный размер 5 МБ.';

        } else {
            $finfo    = new finfo(FILEINFO_MIME_TYPE);
            $realMime = $finfo->file($file['tmp_name']);

            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp',
            ];

            if (!isset($allowedMimes[$realMime])) {
                $errors[] = 'Изображение: разрешены только JPEG, PNG, GIF, WebP. Определён тип: ' . $realMime;
            } else {
                $uploadDir = realpath(__DIR__ . '/../uploads');
                if (!$uploadDir || !is_dir($uploadDir)) {
                    $errors[] = 'Папка uploads/ не найдена. Создайте её вручную.';
                } elseif (!is_writable($uploadDir)) {
                    $errors[] = 'Папка uploads/ недоступна для записи. Установите права chmod 755.';
                } else {
                    $ext       = $allowedMimes[$realMime];
                    $imageName = uniqid('img_', true) . '.' . $ext;
                    $destPath  = $uploadDir . DIRECTORY_SEPARATOR . $imageName;

                    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                        $errors[] = 'move_uploaded_file не смог сохранить файл. Путь: ' . $destPath;
                        $imageName = null;
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        if ($postId > 0) {

            $old = $db->prepare('SELECT image FROM posts WHERE id = ?');
            $old->execute([$postId]);
            $currentImg = $old->fetchColumn();

            $deleteImage = isset($_POST['delete_image']) && $currentImg;
            $uploadDir   = realpath(__DIR__ . '/../uploads');

            if ($imageName) {
                if ($currentImg && $uploadDir && file_exists($uploadDir . DIRECTORY_SEPARATOR . $currentImg)) {
                    @unlink($uploadDir . DIRECTORY_SEPARATOR . $currentImg);
                }
                $stmt = $db->prepare(
                    'UPDATE posts SET title=?, content=?, image=?, updated_at=NOW() WHERE id=?'
                );
                $stmt->execute([$title, $content, $imageName, $postId]);

            } elseif ($deleteImage) {
                if ($uploadDir && file_exists($uploadDir . DIRECTORY_SEPARATOR . $currentImg)) {
                    @unlink($uploadDir . DIRECTORY_SEPARATOR . $currentImg);
                }
                $stmt = $db->prepare(
                    'UPDATE posts SET title=?, content=?, image=NULL, updated_at=NOW() WHERE id=?'
                );
                $stmt->execute([$title, $content, $postId]);

            } else {
                $stmt = $db->prepare(
                    'UPDATE posts SET title=?, content=?, updated_at=NOW() WHERE id=?'
                );
                $stmt->execute([$title, $content, $postId]);
            }
            $message = 'success:Пост успешно обновлён.';
        } else {
            $stmt = $db->prepare(
                'INSERT INTO posts (title, content, image, user_id) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$title, $content, $imageName, $_SESSION['user_id']]);
            $message = 'success:Пост успешно добавлен.';
        }
        $action = 'list'; 
    } else {
        $action = $postId > 0 ? 'edit' : 'add';
        $editId = $postId;
    }
}

if ($action === 'delete' && $editId > 0) {
    $imgStmt = $db->prepare('SELECT image FROM posts WHERE id = ?');
    $imgStmt->execute([$editId]);
    $img = $imgStmt->fetchColumn();

    $db->prepare('DELETE FROM comments WHERE post_id = ?')->execute([$editId]);
    $db->prepare('DELETE FROM posts WHERE id = ?')->execute([$editId]);

    if ($img) {
        $uploadDir = realpath(__DIR__ . '/../uploads');
        if ($uploadDir && file_exists($uploadDir . DIRECTORY_SEPARATOR . $img)) {
            @unlink($uploadDir . DIRECTORY_SEPARATOR . $img);
        }
    }

    $message = 'success:Пост и все его комментарии удалены.';
    $action  = 'list';
}

$editPost = null;
if (($action === 'edit') && $editId > 0) {
    $epStmt = $db->prepare('SELECT * FROM posts WHERE id = ?');
    $epStmt->execute([$editId]);
    $editPost = $epStmt->fetch();
    if (!$editPost) { $action = 'list'; }
}

$posts = [];
if ($action === 'list') {
    $posts = $db->query(
        'SELECT p.id, p.title, p.image, p.created_at, p.updated_at, u.username
         FROM posts p JOIN users u ON u.id = p.user_id
         ORDER BY p.created_at DESC'
    )->fetchAll();
}
?>

<div class="admin-page-title">
    <h1><?= ($action === 'add') ? 'Новый пост' : (($action === 'edit') ? 'Редактировать пост' : 'Посты') ?></h1>
    <?php if ($action === 'list'): ?>
        <a href="?action=add" class="btn btn-accent">＋ Добавить пост</a>
    <?php else: ?>
        <a href="posts.php" class="btn btn-outline">← К списку</a>
    <?php endif; ?>
</div>


<?php if ($message): ?>
    <?php [$type, $text] = explode(':', $message, 2); ?>
    <div class="alert alert-<?= e($type) ?>"><?= e($text) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="padding-left:1rem;margin:0;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<form method="POST" action="posts.php" enctype="multipart/form-data">
    <?php if ($action === 'edit'): ?>
        <input type="hidden" name="post_id" value="<?= (int)$editPost['id'] ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="title">Заголовок</label>
        <input
            type="text"
            id="title"
            name="title"
            value="<?= e($_POST['title'] ?? $editPost['title'] ?? '') ?>"
            placeholder="Введите заголовок поста"
            required
        >
    </div>

    <div class="form-group">
        <label for="content">Текст поста</label>
        <textarea
            id="content"
            name="content"
            rows="12"
            placeholder="Напишите текст вашего поста…"
            required
        ><?= e($_POST['content'] ?? $editPost['content'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
        <label>Изображение <?= ($action === 'edit') ? '(оставьте пустым, чтобы не менять)' : '' ?></label>

        <?php if ($action === 'edit' && !empty($editPost['image'])): ?>
            <div class="current-image-block" id="current-image-block">
                <img
                    src="../uploads/<?= e($editPost['image']) ?>"
                    id="img-preview"
                    alt="Текущее изображение"
                >
                <div class="current-image-actions">
                    <span class="current-image-name">📷 <?= e($editPost['image']) ?></span>
                    <label class="delete-image-label" id="delete-image-label">
                        <input
                            type="checkbox"
                            name="delete_image"
                            id="delete_image"
                            value="1"
                            onchange="toggleDeleteImage(this)"
                        >
                        <span class="delete-image-text">🗑 Удалить изображение</span>
                    </label>
                </div>
            </div>
            <label class="file-upload-label" id="upload-label" style="margin-top:.6rem;">
                <input
                    type="file"
                    name="image"
                    id="image-input"
                    class="file-upload-input"
                    accept="image/jpeg,image/png,image/gif,image/webp"
                >
                📎 <span id="file-name">Заменить на другой файл…</span>
            </label>

        <?php else: ?>
            <label class="file-upload-label">
                <input
                    type="file"
                    name="image"
                    class="file-upload-input"
                    accept="image/jpeg,image/png,image/gif,image/webp"
                >
                📎 <span id="file-name">Выберите файл (JPEG, PNG, GIF, WebP, до 5 МБ)</span>
            </label>
            <img id="img-preview" src="" alt="" style="display:none;max-height:120px;margin-top:.6rem;border-radius:4px;">
        <?php endif; ?>
    </div>

    <div style="display:flex;gap:.75rem;">
        <button type="submit" class="btn btn-accent">
            <?= ($action === 'edit') ? '💾 Сохранить изменения' : '＋ Опубликовать' ?>
        </button>
        <a href="posts.php" class="btn btn-outline">Отмена</a>
    </div>
</form>

<?php else: ?>

<?php if (empty($posts)): ?>
    <div class="empty-state">
        <div class="empty-icon">📝</div>
        <h3>Постов нет</h3>
        <p><a href="?action=add">Создать первый пост</a></p>
    </div>
<?php else: ?>
<div style="overflow-x:auto;">
<table class="data-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Заголовок</th>
            <th>Автор</th>
            <th>Дата</th>
            <th>Изображение</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($posts as $p): ?>
        <tr>
            <td style="font-family:var(--ff-mono);color:var(--clr-ink-muted);">
                <?= (int)$p['id'] ?>
            </td>
            <td>
                <a href="../post.php?id=<?= (int)$p['id'] ?>" target="_blank"
                   style="color:var(--clr-ink);font-weight:500;">
                    <?= e(mb_strimwidth($p['title'], 0, 60, '…')) ?>
                </a>
            </td>
            <td><?= e($p['username']) ?></td>
            <td style="font-family:var(--ff-mono);font-size:.82rem;white-space:nowrap;">
                <?= formatDate($p['created_at']) ?>
            </td>
            <td>
                <?php if ($p['image']): ?>
                    <img src="../uploads/<?= e($p['image']) ?>"
                         alt="" style="height:36px;width:52px;object-fit:cover;border-radius:3px;">
                <?php else: ?>
                    <span style="color:var(--clr-ink-muted);font-size:.85rem;">—</span>
                <?php endif; ?>
            </td>
            <td>
                <div class="actions-cell">
                    <a href="?action=edit&id=<?= (int)$p['id'] ?>"
                       class="btn btn-outline btn-sm">Изменить</a>
                    <button
                        class="btn btn-danger btn-sm"
                        onclick="confirmDelete('posts.php?action=delete&id=<?= (int)$p['id'] ?>',
                                 'Удалить пост «<?= e(addslashes($p['title'])) ?>» и все его комментарии?')"
                    >Удалить</button>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
<script>
function toggleDeleteImage(checkbox) {
    var uploadLabel  = document.getElementById('upload-label');
    var previewBlock = document.getElementById('current-image-block');
    var deleteLabel  = document.getElementById('delete-image-label');

    if (checkbox.checked) {
        if (previewBlock) previewBlock.classList.add('marked-delete');
        if (uploadLabel)  uploadLabel.style.display = 'none';
        var fileInput = document.getElementById('image-input');
        if (fileInput) { fileInput.value = ''; document.getElementById('file-name').textContent = 'Заменить на другой файл…'; }
    } else {
        if (previewBlock) previewBlock.classList.remove('marked-delete');
        if (uploadLabel)  uploadLabel.style.display = '';
    }
}
</script>
