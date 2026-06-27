<?php
require 'config.php';

$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог товаров</title>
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
            font-weight: 400;
            font-size: 1rem;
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
            color: #000 !important;
        }
        .top-menu .navbar-brand {
            font-weight: 600;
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

        .hero-banner {
            height: 100vh;
            min-height: 600px;
            background: url('uploads/bg.png') center/cover no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .hero-banner::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.45);
        }
        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
            padding: 0 20px;
        }
        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.5);
        }
        .hero-subtitle {
            font-size: 1.25rem;
            opacity: 0.9;
            margin-bottom: 2rem;
            font-weight: 600;
            text-shadow: 1px 1px 4px rgba(0,0,0,0.4);
        }
        .hero-btn {
            padding: 14px 40px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s ease;
            background: rgba(255,255,255,0.95);
            color: #1a1a2e;
            border: none;
        }
        .hero-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            background: white;
            color: #0f3460;
        }
        .scroll-down {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            color: white;
            opacity: 0.7;
            animation: bounce 2s infinite;
            cursor: pointer;
            z-index: 1;
        }
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateX(-50%) translateY(0); }
            40% { transform: translateX(-50%) translateY(-15px); }
            60% { transform: translateX(-50%) translateY(-7px); }
        }

        .section-about {
            padding: 80px 0;
            background: #f8f9fa;
        }
        .section-where {
            padding: 80px 0;
            background: #ffffff;
        }
        .section-contacts {
            padding: 80px 0;
            background: #1a1a2e;
            color: white;
        }
        .section-title {
            font-weight: 600;
            font-size: 3rem;
            letter-spacing: 4px;
            text-transform: uppercase;
            margin-bottom: 40px;
            text-align: center;
        }
        .section-about p, .section-where p {
            font-weight: 300;
            font-size: 1.5rem;
            line-height: 1.8;
            color: #555;
            max-width: 992px;
            margin: 0 auto;
            text-align: center;
        }
        .section-contacts a {
            color: #fff;
            text-decoration: none;
            font-weight: 600;
        }
        .section-contacts a:hover {
            opacity: 0.8;
        }

        .product-card { transition: transform 0.2s, box-shadow 0.2s; height: 100%; cursor: pointer; text-decoration: none; color: inherit; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); color: inherit; }
        .card-img-top { height: 220px; object-fit: cover; }

        .price-block {
            display: flex;
            align-items: baseline;
            gap: 8px;
            flex-wrap: wrap;
        }
        .price-tag {
            font-size: 1.25rem;
            font-weight: 700;
            color: #198754;
        }
        .old-price-tag {
            font-size: 0.95rem;
            color: #aaa;
            text-decoration: line-through;
            font-weight: 600;
        }
        .discount-badge {
            background: #dc3545;
            color: white;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 10px;
        }

        .stock-label {
            font-size: 0.75rem;
            font-weight: 300;
            padding: 3px 10px;
            border-radius: 12px;
            display: inline-block;
            margin-top: 8px;
        }
        .stock-label.one {
            background: #fff3e0;
            color: #e65100;
            border: 1px solid #ffe0b2;
        }
        .stock-label.few {
            background: #fff8e1;
            color: #f57f17;
            border: 1px solid #ffecb3;
        }
        .stock-label.many {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        .stock-label.out {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        .site-footer {
            background: #0f0f1a;
            color: rgba(255,255,255,0.5);
            text-align: center;
            padding: 20px 0;
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 1px;
        }

        @media (max-width: 768px) {
            .hero-title { font-size: 2.2rem; }
            .hero-subtitle { font-size: 1rem; }
            .top-menu .nav-link { padding: 12px 15px; font-size: 0.75rem; letter-spacing: 1px; }
            .top-menu .nav-link::after { bottom: 8px; left: 15px; }
            .top-menu .nav-link:hover::after { width: calc(100% - 30px); }
        }
    
        .flip-brand {
            position: relative;
            display: inline-block;
            perspective: 600px;
            height: 24px;
            overflow: visible;
        }
        .flip-brand .brand-text,
        .flip-brand .brand-phone {
            display: block;
            transition: all 0.7s ease;
            backface-visibility: hidden;
            white-space: nowrap;
        }
        .flip-brand .brand-text {
            transform: rotateX(0deg);
            opacity: 1;
        }
        .flip-brand .brand-phone {
            position: absolute;
            top: 0;
            left: 0;
            transform: rotateX(-90deg);
            opacity: 0;
            font-size: 1rem;
            letter-spacing: 1px;
            color: #000;
            font-weight: 400;
        }
        .flip-brand:hover .brand-text {
            transform: rotateX(90deg);
            opacity: 0;
        }
        .flip-brand:hover .brand-phone {
            transform: rotateX(0deg);
            opacity: 1;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg top-menu">
    <div class="container">
        <a class="navbar-brand flip-brand" href="index.php">
            <span class="brand-text">EDC Мастер</span>
            <span class="brand-phone"><i class="fas fa-phone-alt me-2"></i>+7 (966) 068-36-63</span>
        </a>
        <button class="navbar-toggler top-menu-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topMenu">
            <i class="fas fa-bars"></i>
        </button>
        <div class="collapse navbar-collapse" id="topMenu">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="#home">Главная</a></li>
                <li class="nav-item"><a class="nav-link" href="#about">О компании</a></li>
                <li class="nav-item"><a class="nav-link" href="#where-to-buy">Где купить</a></li>
                <li class="nav-item"><a class="nav-link" href="#contacts">Контакты</a></li>
            </ul>
        </div>
    </div>
</nav>

<section id="home" class="hero-banner">
    <div class="hero-content">
        <h1 class="hero-title">Добро пожаловать</h1>
        <p class="hero-subtitle">Лучшие товары по лучшим ценам. Найдите именно то, что искали.</p>
        <a href="#catalog" class="btn hero-btn">
            <i class="fas fa-shopping-bag me-2"></i>Смотреть товары
        </a>
    </div>
    <a href="#catalog" class="scroll-down fs-3">
        <i class="fas fa-chevron-down"></i>
    </a>
</section>

<div id="catalog" class="container mt-5 mb-5">
    <div class="text-center mb-5">
        <h2 class="section-title">Каталог</h2>
    </div>

    <?php if (empty($products)): ?>
        <div class="alert alert-info text-center">Товары пока не добавлены.</div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            <?php foreach ($products as $p):
                $stock = intval($p['stock'] ?? 0);
                $hasDiscount = $p['old_price'] && $p['old_price'] > $p['price'];
                $discountPercent = $hasDiscount ? round((1 - $p['price'] / $p['old_price']) * 100) : 0;
            ?>
                <div class="col">
                    <a href="product_detail.php?id=<?= $p['id'] ?>" class="card product-card">
                        <?php if ($p['image']): ?>
                            <img src="uploads/<?= htmlspecialchars($p['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['title']) ?>">
                        <?php else: ?>
                            <div class="card-img-top bg-secondary d-flex align-items-center justify-content-center text-white">
                                <span>Нет изображения</span>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-truncate mb-3" title="<?= htmlspecialchars($p['title']) ?>">
                                <?= htmlspecialchars($p['title']) ?>
                            </h5>
                            <div class="mt-auto">
                                <div class="price-block">
                                    <span class="price-tag"><?= number_format($p['price'], 2) ?> ₽</span>
                                    <?php if ($hasDiscount): ?>
                                        <span class="old-price-tag"><?= number_format($p['old_price'], 2) ?> ₽</span>
                                        <span class="discount-badge">-<?= $discountPercent ?>%</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($stock === 1): ?>
                                    <div class="stock-label one"><i class="fas fa-exclamation-circle me-1"></i>Осталась 1 штука</div>
                                <?php elseif ($stock > 1 && $stock <= 5): ?>
                                    <div class="stock-label few">Осталось <?= $stock ?> шт.</div>
                                <?php elseif ($stock > 5): ?>
                                    <div class="stock-label many">В наличии</div>
                                <?php else: ?>
                                    <div class="stock-label out">Нет в наличии</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<section id="about" class="section-about">
    <div class="container">
        <h2 class="section-title">О компании</h2>
        <p style="text-align: justify;">Любите ножи и цените продуманные детали? Хотите сделать свой нож по‑настоящему уникальным? Обратите внимание на бусины для темляков — это не просто декоративный элемент, а важная часть эстетики и функциональности вашего снаряжения.</p>
        <p style="text-align: justify;">Бусина для темляка — отличный способ подчеркнуть индивидуальность и добавить характер вашему ножу. Она гармонично дополняет темляк из паракорда, делает аксессуар завершённым и выделяет его среди стандартных решений. Благодаря разнообразию форм, размеров и материалов каждый найдёт вариант по душе: от лаконичных геометрических решений до детализированных фигурок с выразительным дизайном.</p>
        <p style="text-align: justify;">Особого внимания заслуживают бусины для темляка из бронзы. Тёплый благородный оттенок бронзы придаёт изделию винтажный шарм, а сам материал отличается прочностью и долговечностью. Со временем бронзовая бусина приобретает естественную патину — это только усиливает её уникальность и подчёркивает историю вашего снаряжения. Бусина на темляк для ножа из бронзы станет стильным акцентом, который будет уместно смотреться как на классическом, так и на современном EDC‑ноже.</p>
        <p style="text-align: justify;">Ищете, где бусина для темляка купить? В нашем каталоге представлен широкий ассортимент металлических бусин для темляков: из бронзы, латуни и других сплавов. Мы предлагаем изделия разной степени детализации — от минималистичных моделей до авторских экземпляров ручной работы. Бусины для паракорда и темляков легко интегрируются в уже готовые аксессуары или станут основой для собственного DIY‑проекта. Вы можете создать темляк с нуля, подобрав цвет паракорда и бусину, которая идеально отражает ваш стиль. Для мастеров, магазинов и коллекционеров у нас есть выгодные предложения: бусины металлические для темляка оптом — отличный вариант для расширения ассортимента или создания собственных коллекций аксессуаров. Оптовые партии позволяют существенно сэкономить и предложить клиентам широкий выбор стильных решений.</p>
        <p style="text-align: justify;">Хотите дополнить свой нож выразительным акцентом? Выбирайте и заказывайте бусины на темляк для ножа купить у нас — мы гарантируем высокое качество материалов, точность исполнения и разнообразие дизайнов. Сделайте свой аксессуар по‑настоящему вашим: добавьте характерную деталь, которая расскажет о вашем вкусе и отношении к мелочам.</p>
        <p style="text-align: justify;">Ознакомьтесь с нашим каталогом прямо сейчас — найдите ту самую бусину, которая станет идеальным завершением вашего темляка!</p>
    </div>
</section>

<section id="where-to-buy" class="section-where">
    <div class="container">
        <h2 class="section-title">Где купить</h2>
        <p style="text-align: justify;">Все товары доступны для заказа прямо на нашем сайте. Просто выберите понравившийся товар из каталога, нажмите на карточку для просмотра деталей и оформите покупку. Мы работаем по всей России с доставкой в любой регион.</p>
        <p style="text-align: justify;">Также наши товары представлены на крупнейших маркетплейсах — <strong>Wildberries</strong> и <strong>OZON</strong>. Вы можете найти наш ассортимент по названию магазина или через поиск по категориям. Покупка на маркетплейсах удобна тем, кто предпочитает привычный формат онлайн-шопинга с быстрой доставкой до ближайшего пункта выдачи.</p>
    </div>
</section>

<section id="contacts" class="section-contacts">
    <div class="container text-center">
        <h2 class="section-title" style="color:white;">Контакты</h2>
        <div class="row justify-content-center mt-4">
            <div class="col-md-4 mb-3">
                <i class="fas fa-envelope mb-2" style="font-size:1.5rem; opacity:0.7;"></i><br>
                <a href="mailto:hello@edcmaster.ru">hello@edcmaster.ru</a>
            </div>
            <div class="col-md-4 mb-3">
                <i class="fas fa-phone mb-2" style="font-size:1.5rem; opacity:0.7;"></i><br>
                <a href="tel:+78001234567">+7 (966) 068-36-63</a>
            </div>
            <div class="col-md-4 mb-3">
                <i class="fas fa-map-marker-alt mb-2" style="font-size:1.5rem; opacity:0.7;"></i><br>
                <span style="font-weight:600;">г. Кострома, ул. Магистральная, д. 59</span>
            </div>
        </div>
    </div>
</section>

<footer class="site-footer">
    <div class="container">
        <small>EDC Мастер &copy; <?= date('Y') ?> — Все права защищены</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
