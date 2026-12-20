<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('login.php');
    }
    http_response_code(400);
    exit('العملية المطلوبة غير معروفة.');
}

require_login();
$productCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$recentProducts = $pdo->query(
    'SELECT id, product_name, price, discount_coupon, remaining_price, unit, product_code
     FROM products ORDER BY created_at DESC, id DESC LIMIT 5'
)->fetchAll();

layout_start('لوحة التحكم', 'dashboard');
?>
<section class="welcome-banner">
    <div><span class="welcome-tag">نظرة عامة</span><h2>أهلاً بك، <?= h($_SESSION['username']) ?> 👋</h2><p>إليك ملخص سريع عن حالة مخزونك اليوم.</p></div>
    <a class="button button-light" href="products.php">إدارة المنتجات <span>←</span></a>
</section>
<section class="stats-grid" aria-label="إحصائيات المخزون">
    <article class="stat-card"><div class="stat-icon green">▤</div><p>إجمالي المنتجات</p><strong><?= $productCount ?></strong><small>منتج مسجل في النظام</small></article>
    <article class="stat-card"><div class="stat-icon blue">♙</div><p>المستخدمون</p><strong><?= $userCount ?></strong><small>حساب نشط في النظام</small></article>
    <article class="stat-card"><div class="stat-icon gold">✓</div><p>حالة النظام</p><strong class="status-text">يعمل</strong><small>قاعدة البيانات متصلة</small></article>
</section>
<section class="panel">
    <div class="panel-heading"><div><p class="eyebrow">آخر الإضافات</p><h2>أحدث المنتجات</h2></div><a class="text-link" href="products.php">عرض كل المنتجات ←</a></div>
    <?php if (!$recentProducts): ?>
        <div class="empty-state"><span>▤</span><strong>لا توجد منتجات بعد</strong><p>ابدأ بإضافة أول منتج إلى مخزونك.</p><a class="button button-primary" href="products.php">إضافة منتج</a></div>
    <?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>المنتج</th><th>السعر</th><th>الخصم</th><th>المتبقي</th><th>الرمز</th></tr></thead><tbody>
        <?php foreach ($recentProducts as $product): ?>
            <tr><td class="product-cell"><span class="product-icon">▤</span><strong><?= h($product['product_name']) ?></strong></td><td><?= h($product['price']) ?></td><td><?= h($product['discount_coupon']) ?></td><td><strong class="remaining"><?= h($product['remaining_price']) ?></strong> <small><?= h($product['unit']) ?></small></td><td><span class="code-chip"><?= h($product['product_code']) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<?php layout_end(); ?>
