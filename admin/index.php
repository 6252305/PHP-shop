<?php
require '../config.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Only admin allowed, password: 899N956Bb@
    if ($username === 'admin' && $password === '899N956Bb@') {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        redirect('dashboard.php');
    } else {
        $error = 'Неверный логин или пароль.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Административная панель — Вход</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        body { background: #f5f5f5; }
        .admin-login-card {
            max-width: 420px;
            margin: 80px auto;
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
        }
        .admin-login-card .card-header {
            background: #1a1a2e;
            color: white;
            text-align: center;
            padding: 30px 20px;
            border-radius: 8px 8px 0 0;
            border: none;
        }
        .admin-login-card .card-header h4 {
            font-weight: 300;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin: 0;
            font-size: 1rem;
        }
        .admin-login-card .card-header i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            opacity: 0.8;
        }
        .admin-login-card .card-body {
            padding: 35px 30px;
        }
        .form-control {
            border-radius: 4px;
            border: 1px solid #ddd;
            padding: 12px 15px;
            font-weight: 300;
        }
        .form-control:focus {
            border-color: #1a1a2e;
            box-shadow: 0 0 0 0.15rem rgba(26,26,46,0.15);
        }
        .btn-admin {
            background: #1a1a2e;
            border: none;
            border-radius: 4px;
            padding: 12px;
            font-weight: 300;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-size: 0.85rem;
            width: 100%;
            color: white;
            transition: all 0.3s ease;
        }
        .btn-admin:hover {
            background: #0f3460;
            color: white;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #888;
            text-decoration: none;
            font-weight: 300;
            font-size: 0.85rem;
            transition: color 0.3s;
        }
        .back-link a:hover {
            color: #1a1a2e;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card admin-login-card">
        <div class="card-header">
            <i class="fas fa-lock"></i>
            <h4>Административная панель</h4>
        </div>
        <div class="card-body">
            <?php if ($error): ?><div class="alert alert-danger" style="font-weight:300; font-size:0.9rem;"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label" style="font-weight:300; font-size:0.85rem; text-transform:uppercase; letter-spacing:1px;">Логин</label>
                    <input type="text" name="username" class="form-control" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label" style="font-weight:300; font-size:0.85rem; text-transform:uppercase; letter-spacing:1px;">Пароль</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-admin">Войти</button>
            </form>
            <div class="back-link">
                <a href="../index.php"><i class="fas fa-arrow-left me-1"></i>Вернуться на сайт</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
