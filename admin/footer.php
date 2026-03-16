<?php
?>
    </main>
</div>

<div class="confirm-overlay" id="confirm-overlay">
    <div class="confirm-box">
        <h3>Подтвердите удаление</h3>
        <p id="confirm-message">Это действие необратимо.</p>
        <div class="actions">
            <button class="btn btn-outline" onclick="closeConfirm()">Отмена</button>
            <a class="btn btn-danger" id="confirm-link">Удалить</a>
        </div>
    </div>
</div>

<footer class="site-footer">
    <p>&copy; <?= date('Y') ?> TheInk — Административная панель</p>
</footer>

<script>
function confirmDelete(url, message) {
    document.getElementById('confirm-message').textContent = message || 'Это действие необратимо.';
    document.getElementById('confirm-link').href = url;
    document.getElementById('confirm-overlay').classList.add('show');
}

function closeConfirm() {
    document.getElementById('confirm-overlay').classList.remove('show');
}

document.getElementById('confirm-overlay').addEventListener('click', function(e) {
    if (e.target === this) closeConfirm();
});

document.querySelectorAll('.file-upload-input').forEach(function(input) {
    input.addEventListener('change', function() {
        var file = this.files[0];
        if (!file) return;
        var label = this.closest('.file-upload-label') || this.parentElement;
        var nameEl = document.getElementById('file-name');
        if (nameEl) nameEl.textContent = file.name;

        var preview = document.getElementById('img-preview');
        if (preview) {
            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    });
});
</script>
</body>
</html>
