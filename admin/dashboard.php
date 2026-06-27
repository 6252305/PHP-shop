<?php
require '../config.php';
requireAuth();

$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель — Мои товары</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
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
        .admin-title {
            font-weight: 300;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-size: 1.3rem;
            margin-bottom: 25px;
        }
        .btn-add {
            background: #0f3460;
            border: none;
            border-radius: 4px;
            padding: 10px 25px;
            font-weight: 300;
            letter-spacing: 1px;
            text-transform: uppercase;
            font-size: 0.8rem;
            color: white;
            transition: all 0.3s;
        }
        .btn-add:hover { background: #16213e; color: white; }
        .table-admin {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 10px rgba(0,0,0,0.05);
        }
        .table-admin th {
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.75rem;
            color: #888;
            border-bottom: 2px solid #f0f0f0;
            padding: 15px;
        }
        .table-admin td {
            font-weight: 300;
            padding: 15px;
            vertical-align: middle;
        }
        .btn-action {
            border: none;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 0.75rem;
            font-weight: 300;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .btn-edit { background: #f0f0f0; color: #333; }
        .btn-edit:hover { background: #e0e0e0; }
        .btn-delete { background: #fee; color: #c33; }
        .btn-delete:hover { background: #fdd; }
        .market-badge {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 4px;
        }
        .badge-ozon { background: #005bff; }
        .badge-wb { background: #9b59b6; }
        .stock-cell {
            font-weight: 300;
            font-size: 0.9rem;
        }
        .stock-cell.in { color: #2e7d32; }
        .stock-cell.low { color: #e65100; }
        .stock-cell.out { color: #c62828; }
        .price-cell .old-price {
            text-decoration: line-through;
            color: #aaa;
            font-size: 0.8rem;
            display: block;
        }
        .price-cell .current-price {
            color: #198754;
            font-weight: 300;
        }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg admin-nav">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-cog me-2"></i>Админ-панель</a>
        <div class="navbar-nav ms-auto">
            <span class="navbar-text text-light me-3" style="font-weight: 300; font-size:0.85rem;">
                <i class="fas fa-user me-1"></i><?= htmlspecialchars($_SESSION['username']) ?>
            </span>
            <a class="nav-link" href="../index.php"><i class="fas fa-external-link-alt me-1"></i>На сайт</a>
            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Выйти</a>
        </div>
    </div>
</nav>

<div class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="admin-title">Мои товары</h2>
        <a href="product_form.php" class="btn btn-add"><i class="fas fa-plus me-2"></i>Добавить товар</a>
    </div>

    <?php if (empty($products)): ?>
        <div class="alert alert-light border text-center py-5" style="font-weight: 300;">
            <i class="fas fa-box-open mb-3" style="font-size:3rem; color:#ccc;"></i>
            <p>Пока нет товаров. <a href="product_form.php" style="color:#0f3460;">Создайте первый!</a></p>
        </div>
    <?php else: ?>
        <div class="table-responsive table-admin">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Изображение</th>
                        <th>Название</th>
                        <th>Цена</th>
                        <th>Склад</th>
                        <th>Маркетплейсы</th>
                        <th>Дата</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td style="color:#888; font-size:0.85rem;">#<?= $p['id'] ?></td>
                        <td>
                            <?php if ($p['image']): ?>
                                <img src="../uploads/<?= htmlspecialchars($p['image']) ?>" width="50" height="50" class="rounded" style="object-fit:cover;">
                            <?php else: ?>
                                <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:50px; height:50px;">
                                    <i class="fas fa-image text-muted" style="font-size:1.2rem;"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight:600;"><?= htmlspecialchars($p['title']) ?></td>
                        <td class="price-cell">
                            <?php if ($p['old_price'] && $p['old_price'] > $p['price']): ?>
                                <span class="old-price"><?= number_format($p['old_price'], 2) ?> ₽</span>
                            <?php endif; ?>
                            <span class="current-price"><?= number_format($p['price'], 2) ?> ₽</span>
                        </td>
                        <td class="stock-cell <?= $p['stock'] > 5 ? 'in' : ($p['stock'] > 0 ? 'low' : 'out') ?>">
                            <?= $p['stock'] ?> шт.
                        </td>
                        <td>
                            <?php if ($p['ozon_link']): ?>
                                <span class="market-badge badge-ozon" title="OZON"></span>
                            <?php endif; ?>
                            <?php if ($p['wildberries_link']): ?>
                                <span class="market-badge badge-wb" title="Wildberries"></span>
                            <?php endif; ?>
                            <?php if (!$p['ozon_link'] && !$p['wildberries_link']): ?>
                                <span class="text-muted" style="font-size:0.8rem;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="color:#888; font-size:0.85rem;"><?= date('d.m.Y', strtotime($p['created_at'])) ?></td>
                        <td>
                            <a href="product_form.php?id=<?= $p['id'] ?>" class="btn-action btn-edit me-1">Изменить</a>
                            <a href="delete_product.php?id=<?= $p['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Удалить товар?')">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
