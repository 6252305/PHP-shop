<?php
require 'config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(404);
    die('Товар не найден.');
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$_GET['id']]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    die('Товар не найден.');
}

// Get gallery images
$stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id");
$stmt->execute([$product['id']]);
$gallery = $stmt->fetchAll();

// Build all photos array: main + gallery
$allPhotos = [];
if ($product['image']) {
    $allPhotos[] = $product['image'];
}
foreach ($gallery as $g) {
    $allPhotos[] = $g['image'];
}
$photoCount = count($allPhotos);

$stock = intval($product['stock'] ?? 0);
$hasDiscount = $product['old_price'] && $product['old_price'] > $product['price'];
$discountPercent = $hasDiscount ? round((1 - $product['price'] / $product['old_price']) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['title']) ?> — EDC Мастер</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }

        .top-menu {
            background: #ffffff;
            border-bottom: 1px solid #eaeaea;
            padding: 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .top-menu .nav-link {
            color: #333 !important;
            font-weight: 300;
            font-size: 0.85rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 20px 18px;
            transition: color 0.3s ease;
            text-decoration: none;
            position: relative;
        }
        .top-menu .nav-link::after {
            content: '';
            position: absolute;
            bottom: 12px;
            left: 18px;
            width: 0;
            height: 1px;
            background: #0f3460;
            transition: width 0.4s ease;
        }
        .top-menu .nav-link:hover::after {
            width: calc(100% - 36px);
        }
        .top-menu .nav-link:hover {
            color: #0f3460 !important;
        }
        .top-menu .navbar-brand {
            font-weight: 300;
            font-size: 1.1rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #333 !important;
        }
        .top-menu-toggler {
            border: none;
            color: #333;
        }
        .top-menu-toggler:focus { box-shadow: none; }

        .photo-carousel {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            background: #f8f9fa;
            cursor: grab;
            user-select: none;
            touch-action: pan-y;
        }
        .photo-carousel:active {
            cursor: grabbing;
        }
        .photo-carousel .carousel-main {
            width: 100%;
            height: 500px;
            object-fit: contain;
            display: block;
            transition: transform 0.3s ease, opacity 0.3s ease;
            pointer-events: none;
        }
        .photo-carousel.swiping .carousel-main {
            transition: none;
        }
        .carousel-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(255,255,255,0.9);
            border: none;
            color: #333;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
        }
        .carousel-arrow:hover {
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .carousel-arrow.prev { left: 15px; }
        .carousel-arrow.next { right: 15px; }
        .carousel-counter {
            position: absolute;
            bottom: 15px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0,0,0,0.6);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 300;
            z-index: 10;
        }
        .carousel-thumbs {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            overflow-x: auto;
            padding: 5px 0;
        }
        .carousel-thumb {
            width: 70px;
            height: 70px;
            border-radius: 8px;
            object-fit: cover;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .carousel-thumb:hover,
        .carousel-thumb.active {
            border-color: #1a1a2e;
        }

        .price-block-detail {
            display: flex;
            align-items: baseline;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }
        .price-big {
            font-size: 2rem;
            font-weight: 700;
            color: #198754;
        }
        .old-price-big {
            font-size: 1.3rem;
            color: #aaa;
            text-decoration: line-through;
            font-weight: 300;
        }
        .discount-badge-big {
            background: #dc3545;
            color: white;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 12px;
        }

        .stock-detail {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 300;
            margin-bottom: 20px;
        }
        .stock-detail.one {
            background: #fff3e0;
            color: #e65100;
            border: 1px solid #ffe0b2;
        }
        .stock-detail.few {
            background: #fff8e1;
            color: #f57f17;
            border: 1px solid #ffecb3;
        }
        .stock-detail.many {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        .stock-detail.out {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        .product-description {
            font-weight: 300;
            line-height: 1.8;
            color: #555;
        }
        .product-description p {
            margin-bottom: 1rem;
        }
        .product-description h1,
        .product-description h2,
        .product-description h3,
        .product-description h4 {
            font-weight: 300;
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
            color: #333;
        }
        .product-description ul,
        .product-description ol {
            padding-left: 1.5rem;
            margin-bottom: 1rem;
        }
        .product-description li {
            margin-bottom: 0.25rem;
        }
        .product-description table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }
        .product-description th,
        .product-description td {
            border: 1px solid #ddd;
            padding: 8px 12px;
        }
        .product-description th {
            background: #f8f9fa;
            font-weight: 300;
        }
        .product-description img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
        }
        .product-description blockquote {
            border-left: 3px solid #1a1a2e;
            padding-left: 1rem;
            margin-left: 0;
            color: #666;
            font-style: italic;
        }
        .product-description a {
            color: #0f3460;
            text-decoration: underline;
        }

        .marketplace-links {
            margin-top: 25px;
        }
        .marketplace-links h5 {
            font-weight: 300;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-size: 0.85rem;
            color: #888;
            margin-bottom: 15px;
        }
        .btn-store {
            background: #198754;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
        }
        .btn-store:hover {
            background: #157347;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(25,135,84,0.3);
        }
        .btn-ozon {
            background: #005bff;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .btn-ozon:hover {
            background: #0047cc;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,91,255,0.3);
        }
        .btn-wb {
            background: #9b59b6;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .btn-wb:hover {
            background: #8e44ad;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(155,89,182,0.3);
        }

        .site-footer {
            background: #0f0f1a;
            color: rgba(255,255,255,0.5);
            text-align: center;
            padding: 20px 0;
            font-weight: 300;
            font-size: 0.85rem;
            letter-spacing: 1px;
        }

        @media (max-width: 768px) {
            .photo-carousel .carousel-main { height: 300px; }
            .carousel-arrow { width: 36px; height: 36px; font-size: 1rem; }
            .top-menu .nav-link { padding: 12px 15px; font-size: 0.75rem; letter-spacing: 1px; }
            .top-menu .nav-link::after { bottom: 8px; left: 15px; }
            .top-menu .nav-link:hover::after { width: calc(100% - 30px); }
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg top-menu">
    <div class="container">
        <a class="navbar-brand" href="index.php">EDC Мастер</a>
        <button class="navbar-toggler top-menu-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topMenu">
            <i class="fas fa-bars"></i>
        </button>
        <div class="collapse navbar-collapse" id="topMenu">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php#home">Главная</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#about">О компании</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#where-to-buy">Где купить</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#contacts">Контакты</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-5 mb-5">
    <a href="index.php" class="btn btn-outline-secondary mb-4" style="font-weight: 300;"><i class="fas fa-arrow-left me-2"></i>Назад в каталог</a>

    <div class="row g-5">
        <div class="col-lg-6">
            <?php if ($photoCount > 0): ?>
                <div class="photo-carousel" id="photo-carousel">
                    <img id="main-photo" src="uploads/<?= htmlspecialchars($allPhotos[0]) ?>" class="carousel-main" alt="<?= htmlspecialchars($product['title']) ?>">
                    <?php if ($photoCount > 1): ?>
                        <button class="carousel-arrow prev" onclick="changePhoto(-1)"><i class="fas fa-chevron-left"></i></button>
                        <button class="carousel-arrow next" onclick="changePhoto(1)"><i class="fas fa-chevron-right"></i></button>
                        <div class="carousel-counter"><span id="photo-current">1</span> / <?= $photoCount ?></div>
                    <?php endif; ?>
                </div>
                <?php if ($photoCount > 1): ?>
                    <div class="carousel-thumbs">
                        <?php foreach ($allPhotos as $i => $photo): ?>
                            <img src="uploads/<?= htmlspecialchars($photo) ?>" class="carousel-thumb <?= $i === 0 ? 'active' : '' ?>" onclick="setPhoto(<?= $i ?>)" alt="">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="photo-carousel" style="height:400px; display:flex; align-items:center; justify-content:center;">
                    <span class="text-muted">Нет изображения</span>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-lg-6">
            <h1 class="mb-3" style="font-weight: 300;"><?= htmlspecialchars($product['title']) ?></h1>

            <div class="price-block-detail">
                <span class="price-big"><?= number_format($product['price'], 2) ?> ₽</span>
                <?php if ($hasDiscount): ?>
                    <span class="old-price-big"><?= number_format($product['old_price'], 2) ?> ₽</span>
                    <span class="discount-badge-big"><i class="fas fa-tag me-1"></i>-<?= $discountPercent ?>%</span>
                <?php endif; ?>
            </div>

            <?php if ($stock === 1): ?>
                <div class="stock-detail one">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>Осталась 1 штука</span>
                </div>
            <?php elseif ($stock > 1 && $stock <= 5): ?>
                <div class="stock-detail few">
                    <i class="fas fa-box-open"></i>
                    <span>Осталось <?= $stock ?> шт.</span>
                </div>
            <?php elseif ($stock > 5): ?>
                <div class="stock-detail many">
                    <i class="fas fa-check-circle"></i>
                    <span>В наличии</span>
                </div>
            <?php else: ?>
                <div class="stock-detail out">
                    <i class="fas fa-times-circle"></i>
                    <span>Нет в наличии</span>
                </div>
            <?php endif; ?>

            <div class="mb-4">
                <h5 style="font-weight: 300; letter-spacing:2px; text-transform:uppercase; font-size:0.9rem; color:#888;">Описание</h5>
                <div class="product-description">
                    <?= $product['description'] ? $product['description'] : '<p style="color:#999;">Описание отсутствует.</p>' ?>
                </div>
            </div>

            <div class="marketplace-links">
                <h5><i class="fas fa-shopping-cart me-2"></i>Купить</h5>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn-store" onclick="buyInStore(<?= $product['id'] ?>)" <?= $stock <= 0 ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : '' ?>>
                        <i class="fas fa-store me-2"></i>Купить в магазине
                    </button>
                    <?php if ($product['ozon_link']): ?>
                        <a href="<?= htmlspecialchars($product['ozon_link']) ?>" target="_blank" class="btn-ozon">
                            <i class="fas fa-external-link-alt me-2"></i>OZON
                        </a>
                    <?php endif; ?>
                    <?php if ($product['wildberries_link']): ?>
                        <a href="<?= htmlspecialchars($product['wildberries_link']) ?>" target="_blank" class="btn-wb">
                            <i class="fas fa-external-link-alt me-2"></i>Wildberries
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="site-footer">
    <div class="container">
        <small>EDC Мастер &copy; <?= date('Y') ?> — Все права защищены</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const photos = <?= json_encode($allPhotos) ?>;
let currentPhoto = 0;

function setPhoto(index) {
    if (index < 0 || index >= photos.length) return;
    currentPhoto = index;
    document.getElementById('main-photo').src = 'uploads/' + photos[index];
    document.getElementById('photo-current').textContent = index + 1;

    document.querySelectorAll('.carousel-thumb').forEach((thumb, i) => {
        thumb.classList.toggle('active', i === index);
    });
}

function changePhoto(direction) {
    const newIndex = currentPhoto + direction;
    if (newIndex >= 0 && newIndex < photos.length) {
        setPhoto(newIndex);
    }
}

function buyInStore(productId) {
    // TODO: integrate external API here
    alert('Функция покупки через API будет реализована позже. ID товара: ' + productId);
}

// === Swipe with mouse and touch ===
(function() {
    const carousel = document.getElementById('photo-carousel');
    if (!carousel || photos.length <= 1) return;

    const mainPhoto = document.getElementById('main-photo');
    let startX = 0;
    let currentX = 0;
    let isDragging = false;
    let startTime = 0;

    // Mouse events
    carousel.addEventListener('mousedown', function(e) {
        if (e.button !== 0) return;
        isDragging = true;
        startX = e.clientX;
        currentX = e.clientX;
        startTime = Date.now();
        carousel.classList.add('swiping');
        e.preventDefault();
    });

    document.addEventListener('mousemove', function(e) {
        if (!isDragging) return;
        currentX = e.clientX;
        const diff = currentX - startX;
        // Visual feedback during drag
        mainPhoto.style.transform = 'translateX(' + (diff * 0.3) + 'px)';
    });

    document.addEventListener('mouseup', function(e) {
        if (!isDragging) return;
        isDragging = false;
        carousel.classList.remove('swiping');
        mainPhoto.style.transform = '';

        const diff = currentX - startX;
        const elapsed = Date.now() - startTime;
        const threshold = 50; // minimum pixels to trigger swipe
        const fastSwipe = Math.abs(diff) > 30 && elapsed < 300; // fast short swipe

        if (diff > threshold || fastSwipe && diff > 0) {
            changePhoto(-1); // swipe right → previous
        } else if (diff < -threshold || fastSwipe && diff < 0) {
            changePhoto(1); // swipe left → next
        }
    });

    // Touch events
    carousel.addEventListener('touchstart', function(e) {
        isDragging = true;
        startX = e.touches[0].clientX;
        currentX = e.touches[0].clientX;
        startTime = Date.now();
        carousel.classList.add('swiping');
    }, { passive: true });

    carousel.addEventListener('touchmove', function(e) {
        if (!isDragging) return;
        currentX = e.touches[0].clientX;
        const diff = currentX - startX;
        mainPhoto.style.transform = 'translateX(' + (diff * 0.3) + 'px)';
    }, { passive: true });

    carousel.addEventListener('touchend', function(e) {
        if (!isDragging) return;
        isDragging = false;
        carousel.classList.remove('swiping');
        mainPhoto.style.transform = '';

        const diff = currentX - startX;
        const elapsed = Date.now() - startTime;
        const threshold = 50;
        const fastSwipe = Math.abs(diff) > 30 && elapsed < 300;

        if (diff > threshold || fastSwipe && diff > 0) {
            changePhoto(-1);
        } else if (diff < -threshold || fastSwipe && diff < 0) {
            changePhoto(1);
        }
    });

    // Prevent context menu on long press
    carousel.addEventListener('contextmenu', function(e) {
        e.preventDefault();
    });
})();
</script>
</body>
</html>
