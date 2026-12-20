<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    $cookieOptions = [
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    session_set_cookie_params($cookieOptions);
    session_start();
}

$dbHost = '127.0.0.1';
$dbName = 'smart_inventory';
$dbUser = 'root';
$dbPassword = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Smart Inventory database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('تعذر الاتصال بقاعدة البيانات. تأكد من تشغيل MySQL واستيراد ملف database.sql.');
}

$adminCheck = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
$adminCheck->execute(['username' => 'العباد']);
if (!$adminCheck->fetch()) {
    $createAdmin = $pdo->prepare(
        'INSERT INTO users (username, password, role, status)
         VALUES (:username, :password, :role, :status)'
    );
    $createAdmin->execute([
        'username' => 'العباد',
        'password' => password_hash('123', PASSWORD_DEFAULT),
        'role' => 'admin',
        'status' => 'active',
    ]);
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals(csrf_token(), $submittedToken)) {
        http_response_code(403);
        exit('انتهت صلاحية الطلب أو رمز الحماية غير صحيح. أعد تحميل الصفحة وحاول مجدداً.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        set_flash('error', 'ليس لديك صلاحية الوصول إلى إدارة المستخدمين.');
        redirect('index.php');
    }
}

function layout_start(string $title, string $activePage): void
{
    $username = h($_SESSION['username'] ?? '');
    $roleLabel = ($_SESSION['role'] ?? '') === 'admin' ? 'مدير' : 'موظف';
    $flash = take_flash();
    ?>
    <!doctype html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> | المخزون الذكي</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <script src="script.js" defer></script>
    </head>
    <body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="index.php"><span class="brand-mark">م</span><span>المخزون الذكي<small>SMART INVENTORY</small></span></a>
            <nav class="main-nav" aria-label="القائمة الرئيسية">
                <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php"><span>▦</span> لوحة التحكم</a>
                <a class="<?= $activePage === 'products' ? 'active' : '' ?>" href="products.php"><span>▤</span> إدارة المنتجات</a>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a class="<?= $activePage === 'users' ? 'active' : '' ?>" href="users.php"><span>♙</span> إدارة المستخدمين</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-footer">
                <div class="user-avatar"><?= h(mb_substr($_SESSION['username'] ?? 'م', 0, 1, 'UTF-8')) ?></div>
                <div class="user-summary"><strong><?= $username ?></strong><small><?= h($roleLabel) ?></small></div>
                <form action="index.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="logout">
                    <button class="logout-button" type="submit" aria-label="تسجيل الخروج" title="تسجيل الخروج">↪</button>
                </form>
            </div>
        </aside>
        <main class="main-content">
            <header class="topbar"><div><p class="eyebrow">نظام إدارة المخزون</p><h1><?= h($title) ?></h1></div><span class="topbar-date"><?= h(date('Y/m/d')) ?></span></header>
            <?php if ($flash): ?>
                <div class="alert alert-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div>
            <?php endif; ?>
    <?php
}

function layout_end(): void
{
    ?>
        </main>
    </div>
    </body>
    </html>
    <?php
}
