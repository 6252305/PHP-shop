<?php
require '../config.php';
requireAuth();

if (isset($_GET['id'])) {
    // Delete gallery images
    $stmt = $pdo->prepare("SELECT image FROM product_images WHERE product_id = ?");
    $stmt->execute([$_GET['id']]);
    $images = $stmt->fetchAll();
    foreach ($images as $img) {
        if ($img['image'] && file_exists(UPLOAD_DIR . $img['image'])) {
            unlink(UPLOAD_DIR . $img['image']);
        }
    }
    $stmt = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
    $stmt->execute([$_GET['id']]);

    // Delete main image
    $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $product = $stmt->fetch();

    if ($product) {
        if ($product['image'] && file_exists(UPLOAD_DIR . $product['image'])) {
            unlink(UPLOAD_DIR . $product['image']);
        }
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$_GET['id']]);
    }
}
redirect('dashboard.php');
