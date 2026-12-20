<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $statement = $pdo->prepare(
        'SELECT id, username, password, role, status FROM users WHERE username = :username LIMIT 1'
    );
    $statement->execute(['username' => $username]);
    $user = $statement->fetch();

    if ($user && $user['status'] === 'active' && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        redirect('index.php');
    }

    set_flash('error', 'اسم المستخدم أو كلمة المرور غير صحيحة، أو أن الحساب غير نشط.');
    redirect('login.php');
}

$flash = take_flash();
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول | المخزون الذكي</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
<main class="login-card">
    <a class="brand login-brand" href="login.php"><span class="brand-mark">م</span><span>المخزون الذكي<small>SMART INVENTORY</small></span></a>
    <div class="login-heading"><p class="eyebrow">مرحباً بعودتك</p><h1>تسجيل الدخول</h1><p>سجّل دخولك للوصول إلى لوحة إدارة المخزون.</p></div>
    <div class="demo-credentials"><strong>بيانات الدخول التجريبية</strong><span>اسم المستخدم: <b>العباد</b></span><span>كلمة المرور: <b>123</b></span></div>
    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type']) ?>" role="alert"><?= h($flash['message']) ?></div>
    <?php endif; ?>
    <form method="post" action="login.php" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <label>اسم المستخدم<input type="text" name="username" autocomplete="username" required autofocus maxlength="100"></label>
        <label>كلمة المرور<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="button button-primary button-wide" type="submit">تسجيل الدخول <span>←</span></button>
    </form>
    <p class="login-footnote">نظام آمن لإدارة منتجاتك ومخزونك</p>
</main>
</body>
</html>
