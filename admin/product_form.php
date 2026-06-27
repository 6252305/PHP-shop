<?php
require '../config.php';
requireAuth();

$product = null;
$isEdit = false;
$productImages = [];

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $product = $stmt->fetch();
    if ($product) {
        $isEdit = true;
        $stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id");
        $stmt->execute([$product['id']]);
        $productImages = $stmt->fetchAll();
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = $_POST['description'] ?? '';
    $price = floatval($_POST['price'] ?? 0);
    $oldPrice = !empty($_POST['old_price']) ? floatval($_POST['old_price']) : null;
    $stock = intval($_POST['stock'] ?? 0);
    $ozonLink = trim($_POST['ozon_link'] ?? '');
    $wildberriesLink = trim($_POST['wildberries_link'] ?? '');
    $imageName = $product['image'] ?? null;

    if (empty($title) || $price <= 0) {
        $error = 'Укажите название и корректную цену.';
    } else {
        // Main image upload
        if (!empty($_FILES['image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($ext, $allowed)) {
                $imageName = uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . $imageName);
                if ($isEdit && $product['image'] && file_exists(UPLOAD_DIR . $product['image'])) {
                    unlink(UPLOAD_DIR . $product['image']);
                }
            } else {
                $error = 'Допустимы только JPG, JPEG, PNG, GIF, WEBP.';
            }
        }

        // Multiple gallery images upload
        if (!$error && !empty($_FILES['gallery']['name'][0])) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $galleryCount = count($_FILES['gallery']['name']);
            for ($i = 0; $i < $galleryCount; $i++) {
                if ($_FILES['gallery']['error'][$i] === 0 && !empty($_FILES['gallery']['name'][$i])) {
                    $ext = strtolower(pathinfo($_FILES['gallery']['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($ext, $allowed)) {
                        $galleryName = uniqid('gal_') . '.' . $ext;
                        if (move_uploaded_file($_FILES['gallery']['tmp_name'][$i], UPLOAD_DIR . $galleryName)) {
                            if ($isEdit) {
                                $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image, sort_order) VALUES (?, ?, ?)");
                                $stmt->execute([$product['id'], $galleryName, $i]);
                            } else {
                                $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image, sort_order) VALUES (0, ?, ?)");
                                $stmt->execute([$galleryName, $i]);
                            }
                        }
                    } else {
                        $error = 'Некоторые файлы галереи имеют недопустимый формат. Допустимы: JPG, JPEG, PNG, GIF, WEBP.';
                    }
                }
            }
        }

        // Delete selected gallery images
        if (!$error && $isEdit && !empty($_POST['delete_gallery'])) {
            foreach ($_POST['delete_gallery'] as $imgId) {
                $stmt = $pdo->prepare("SELECT image FROM product_images WHERE id = ? AND product_id = ?");
                $stmt->execute([$imgId, $product['id']]);
                $img = $stmt->fetch();
                if ($img && file_exists(UPLOAD_DIR . $img['image'])) {
                    unlink(UPLOAD_DIR . $img['image']);
                }
                $stmt = $pdo->prepare("DELETE FROM product_images WHERE id = ? AND product_id = ?");
                $stmt->execute([$imgId, $product['id']]);
            }
        }

        if (!$error) {
            if ($isEdit) {
                $stmt = $pdo->prepare("UPDATE products SET title=?, description=?, price=?, old_price=?, stock=?, image=?, ozon_link=?, wildberries_link=? WHERE id=?");
                $stmt->execute([$title, $description, $price, $oldPrice, $stock, $imageName, $ozonLink, $wildberriesLink, $product['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO products (title, description, price, old_price, stock, image, ozon_link, wildberries_link) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $description, $price, $oldPrice, $stock, $imageName, $ozonLink, $wildberriesLink]);
                $newProductId = $pdo->lastInsertId();

                $stmt = $pdo->prepare("UPDATE product_images SET product_id = ? WHERE product_id = 0");
                $stmt->execute([$newProductId]);
            }
            redirect('dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $isEdit ? 'Редактировать' : 'Добавить' ?> товар</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <script src="tinymce/js/tinymce/tinymce.min.js"></script>
    <style>
        * { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        .admin-nav {
            background: #1a1a2e;
            padding: 15px 0;
        }
        .admin-nav .navbar-brand {
            color: white;
            font-weight: 300;
            letter-spacing: 3px;
            text-transform: uppercase;
            font-size: 0.9rem;
        }
        .admin-nav .nav-link {
            color: rgba(255,255,255,0.7) !important;
            font-weight: 300;
            font-size: 0.8rem;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: color 0.3s;
        }
        .admin-nav .nav-link:hover { color: white !important; }

        .form-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 10px rgba(0,0,0,0.05);
            padding: 40px;
            max-width: 900px;
            margin: 0 auto;
        }
        .form-title {
            font-weight: 300;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-size: 1.2rem;
            margin-bottom: 30px;
            text-align: center;
        }
        .form-label {
            font-weight: 300;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #888;
        }
        .form-control {
            border-radius: 4px;
            border: 1px solid #e0e0e0;
            padding: 12px 15px;
            font-weight: 300;
        }
        .form-control:focus {
            border-color: #1a1a2e;
            box-shadow: 0 0 0 0.15rem rgba(26,26,46,0.15);
        }
        .gallery-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 25px;
            margin-top: 25px;
        }
        .gallery-section h5 {
            font-weight: 300;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-size: 0.9rem;
            color: #555;
            margin-bottom: 20px;
        }
        .gallery-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        .gallery-thumb {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 1;
        }
        .gallery-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .gallery-thumb .delete-check {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 20px;
            height: 20px;
            cursor: pointer;
            z-index: 2;
        }
        .gallery-thumb .delete-label {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(220,53,69,0.8);
            color: white;
            font-size: 0.7rem;
            text-align: center;
            padding: 2px;
            opacity: 0;
            transition: opacity 0.2s;
            pointer-events: none;
        }
        .gallery-thumb:hover .delete-label {
            opacity: 1;
        }
        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .upload-area:hover,
        .upload-area.dragover {
            border-color: #1a1a2e;
            background: #f0f0f0;
        }
        .upload-area i {
            font-size: 2rem;
            color: #aaa;
            margin-bottom: 10px;
        }
        .marketplace-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 25px;
            margin-top: 25px;
        }
        .marketplace-section h5 {
            font-weight: 300;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-size: 0.9rem;
            color: #555;
            margin-bottom: 20px;
        }
        .marketplace-icon {
            width: 24px;
            text-align: center;
            display: inline-block;
        }
        .btn-admin {
            background: #1a1a2e;
            border: none;
            border-radius: 4px;
            padding: 12px 30px;
            font-weight: 300;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-size: 0.8rem;
            color: white;
            transition: all 0.3s;
        }
        .btn-admin:hover {
            background: #0f3460;
            color: white;
        }
        .btn-back {
            background: #f0f0f0;
            border: none;
            border-radius: 4px;
            padding: 12px 30px;
            font-weight: 300;
            letter-spacing: 1px;
            text-transform: uppercase;
            font-size: 0.8rem;
            color: #666;
            transition: all 0.3s;
        }
        .btn-back:hover {
            background: #e0e0e0;
            color: #333;
        }
        .preview-img {
            max-width: 200px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .format-hint {
            font-size: 0.75rem;
            color: #aaa;
            font-weight: 300;
            margin-top: 5px;
        }
        .stock-badge {
            display: inline-block;
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
            border-radius: 4px;
            padding: 2px 10px;
            font-size: 0.75rem;
            font-weight: 300;
        }
        .stock-badge.low {
            background: #fff3e0;
            color: #e65100;
            border-color: #ffe0b2;
        }
        .stock-badge.out {
            background: #ffebee;
            color: #c62828;
            border-color: #ffcdd2;
        }
        .editor-wrapper {
            margin-bottom: 20px;
        }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg admin-nav">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-cog me-2"></i>Админ-панель</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="../index.php"><i class="fas fa-external-link-alt me-1"></i>На сайт</a>
            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Выйти</a>
        </div>
    </div>
</nav>

<div class="container mt-5 mb-5">
    <div class="form-card">
        <h3 class="form-title"><?= $isEdit ? 'Редактировать' : 'Добавить' ?> товар</h3>
        <?php if ($error): ?><div class="alert alert-danger" style="font-weight: 300;"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Название</label>
                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($product['title'] ?? '') ?>" required>
            </div>
            <div class="editor-wrapper mb-3">
                <label class="form-label">Описание товара</label>
                <textarea id="tinymce-editor" name="description" rows="10"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                <p class="format-hint">Используйте редактор для форматирования текста: жирный, курсив, списки, таблицы, вставка ссылок и изображений.</p>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Цена (₽)</label>
                    <input type="number" name="price" step="0.01" class="form-control" value="<?= $product['price'] ?? '' ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">
                        <i class="fas fa-tag me-1" style="color:#888;"></i>Старая цена (₽)
                    </label>
                    <input type="number" name="old_price" step="0.01" class="form-control" value="<?= $product['old_price'] ?? '' ?>" placeholder="Необязательно">
                    <p class="format-hint">Будет зачёркнута на сайте. Оставьте пустым, если нет скидки.</p>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">
                        <i class="fas fa-boxes me-1"></i>Количество на складе
                    </label>
                    <input type="number" name="stock" min="0" class="form-control" value="<?= $product['stock'] ?? 0 ?>" required>
                    <p class="format-hint">Если 1 — на сайте будет "Осталась 1 штука"</p>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Главное изображение</label>
                <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp">
                <p class="format-hint">Допустимые форматы: JPG, JPEG, PNG, GIF, WEBP</p>
                <?php if ($isEdit && $product['image']): ?>
                    <div class="mt-3">
                        <p class="form-label">Текущее изображение:</p>
                        <img src="../uploads/<?= htmlspecialchars($product['image']) ?>" class="preview-img">
                    </div>
                <?php endif; ?>
            </div>

            <div class="gallery-section">
                <h5><i class="fas fa-images me-2"></i>Галерея фото</h5>

                <?php if ($isEdit && !empty($productImages)): ?>
                    <p class="form-label mb-2">Существующие фото (отметьте для удаления):</p>
                    <div class="gallery-preview mb-3">
                        <?php foreach ($productImages as $img): ?>
                            <div class="gallery-thumb">
                                <img src="../uploads/<?= htmlspecialchars($img['image']) ?>" alt="">
                                <input type="checkbox" name="delete_gallery[]" value="<?= $img['id'] ?>" class="delete-check" title="Удалить">
                                <div class="delete-label">Удалить</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="upload-area" id="drop-zone">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p style="font-weight: 300; color:#888; margin:0;">Нажмите или перетащите фото сюда</p>
                    <p style="font-weight: 300; color:#aaa; font-size:0.8rem; margin:5px 0 0;">Можно выбрать несколько файлов</p>
                    <p style="font-weight: 300; color:#aaa; font-size:0.75rem; margin:2px 0 0;">JPG, JPEG, PNG, GIF, WEBP</p>
                    <input type="file" id="gallery-input" name="gallery[]" multiple accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp" style="display:none;">
                </div>
                <div id="gallery-preview-new" class="gallery-preview mt-3"></div>
            </div>

            <div class="marketplace-section">
                <h5><i class="fas fa-external-link-alt me-2"></i>Ссылки на маркетплейсы</h5>
                <div class="mb-3">
                    <label class="form-label">
                        <span class="marketplace-icon"><i class="fas fa-shopping-bag" style="color:#005bff;"></i></span> OZON
                    </label>
                    <input type="url" name="ozon_link" class="form-control" placeholder="https://ozon.ru/product/..." value="<?= htmlspecialchars($product['ozon_link'] ?? '') ?>">
                </div>
                <div class="mb-0">
                    <label class="form-label">
                        <span class="marketplace-icon"><i class="fas fa-shopping-bag" style="color:#9b59b6;"></i></span> Wildberries
                    </label>
                    <input type="url" name="wildberries_link" class="form-control" placeholder="https://wildberries.ru/catalog/..." value="<?= htmlspecialchars($product['wildberries_link'] ?? '') ?>">
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="dashboard.php" class="btn btn-back">Назад</a>
                <button type="submit" class="btn btn-admin"><?= $isEdit ? 'Сохранить' : 'Создать' ?></button>
            </div>
        </form>
    </div>
</div>

<script>
// Initialize TinyMCE (self-hosted, no API key needed)
tinymce.init({
    selector: '#tinymce-editor',
    license_key: 'gpl',
    height: 400,
    plugins: [
        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
        'insertdatetime', 'media', 'table', 'help', 'wordcount'
    ],
    toolbar: 'undo redo | formatselect | ' +
        'bold italic underline strikethrough | forecolor backcolor | ' +
        'alignleft aligncenter alignright alignjustify | ' +
        'bullist numlist outdent indent | link image media table | ' +
        'removeformat | code fullscreen | help',
    menubar: 'file edit view insert format tools table help',
    content_style: 'body { font-family: Segoe UI, system-ui, sans-serif; font-size: 14px; line-height: 1.6; }',
    branding: false,
    promotion: false,
    relative_urls: false,
    remove_script_host: false,
    convert_urls: true,
    setup: function(editor) {
        editor.on('change', function() {
            editor.save();
        });
    }
});

// Gallery drag & drop
const dropZone = document.getElementById('drop-zone');
const fileInput = document.getElementById('gallery-input');

dropZone.addEventListener('click', function(e) {
    if (e.target !== fileInput) {
        fileInput.click();
    }
});

dropZone.addEventListener('dragover', function(e) {
    e.preventDefault();
    e.stopPropagation();
    this.classList.add('dragover');
});

dropZone.addEventListener('dragleave', function(e) {
    e.preventDefault();
    e.stopPropagation();
    this.classList.remove('dragover');
});

dropZone.addEventListener('drop', function(e) {
    e.preventDefault();
    e.stopPropagation();
    this.classList.remove('dragover');

    const files = e.dataTransfer.files;
    if (files.length > 0) {
        fileInput.files = files;
        showGalleryPreview(fileInput);
    }
});

fileInput.addEventListener('change', function() {
    showGalleryPreview(this);
});

function showGalleryPreview(input) {
    const preview = document.getElementById('gallery-preview-new');
    preview.innerHTML = '';
    const allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (input.files) {
        for (let file of input.files) {
            const ext = file.name.split('.').pop().toLowerCase();
            if (!allowedExts.includes(ext)) {
                console.warn('Пропущен файл недопустимого формата:', file.name);
                continue;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'gallery-thumb';
                div.innerHTML = '<img src="' + e.target.result + '">';
                preview.appendChild(div);
            };
            reader.readAsDataURL(file);
        }
    }
}
</script>
</body>
</html>
