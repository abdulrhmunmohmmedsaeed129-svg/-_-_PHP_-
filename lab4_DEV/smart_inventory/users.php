<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') !== 'create_user') {
        http_response_code(400);
        exit('العملية المطلوبة غير معروفة.');
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $role = (string) ($_POST['role'] ?? '');
    if ($username === '' || mb_strlen($username, 'UTF-8') > 100) {
        set_flash('error', 'أدخل اسم مستخدم صحيحاً لا يتجاوز 100 حرف.');
        redirect('users.php');
    }
    if (strlen($password) < 8) {
        set_flash('error', 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل.');
        redirect('users.php');
    }
    if (!in_array($role, ['admin', 'employee'], true)) {
        set_flash('error', 'نوع المستخدم المحدد غير صحيح.');
        redirect('users.php');
    }

    $existing = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
    $existing->execute(['username' => $username]);
    if ($existing->fetch()) {
        set_flash('error', 'اسم المستخدم مستخدم بالفعل. اختر اسماً آخر.');
        redirect('users.php');
    }

    try {
        $create = $pdo->prepare(
            'INSERT INTO users (username, password, role, status)
             VALUES (:username, :password, :role, :status)'
        );
        $create->execute([
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'status' => 'active',
        ]);
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            set_flash('error', 'اسم المستخدم مستخدم بالفعل. اختر اسماً آخر.');
            redirect('users.php');
        }
        error_log('Smart Inventory user creation failed: ' . $exception->getMessage());
        set_flash('error', 'تعذر إنشاء المستخدم بسبب خطأ في قاعدة البيانات.');
        redirect('users.php');
    }

    set_flash('success', 'تم إنشاء المستخدم بنجاح.');
    redirect('users.php');
}

$users = $pdo->query('SELECT id, username, role, status, created_at FROM users ORDER BY id DESC')->fetchAll();
layout_start('إدارة المستخدمين', 'users');
?>
<section class="page-intro"><div><p>إدارة الوصول إلى النظام</p><h2>المستخدمون والصلاحيات</h2></div><span class="count-pill"><?= count($users) ?> مستخدم</span></section>
<div class="users-layout">
    <section class="panel form-panel">
        <div class="panel-heading"><div><p class="eyebrow">حساب جديد</p><h2>إضافة مستخدم</h2></div><span class="heading-icon">＋</span></div>
        <form method="post" action="users.php" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="create_user">
            <label>اسم المستخدم<input type="text" name="username" required maxlength="100" autocomplete="off" placeholder="أدخل اسم المستخدم"></label>
            <label>نوع المستخدم<select name="role" required><option value="employee">موظف</option><option value="admin">مدير</option></select></label>
            <label>كلمة المرور<input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="8 أحرف على الأقل"><small class="field-help">استخدم كلمة مرور قوية لا تقل عن 8 أحرف.</small></label>
            <button type="submit" class="button button-primary button-wide">تسجيل المستخدم <span>←</span></button>
        </form>
        <div class="permission-note"><strong>ملاحظة الصلاحيات</strong><p>الموظف يستطيع إدارة المنتجات فقط. إدارة المستخدمين وإنشاء المديرين متاحة للمدير حصراً.</p></div>
    </section>
    <section class="panel users-table-panel">
        <div class="panel-heading"><div><p class="eyebrow">الحسابات المسجلة</p><h2>قائمة المستخدمين</h2></div></div>
        <div class="table-wrap"><table><thead><tr><th>المستخدم</th><th>الصلاحية</th><th>الحالة</th><th>تاريخ الإنشاء</th></tr></thead><tbody>
        <?php foreach ($users as $user): ?>
            <tr><td class="product-cell"><span class="user-avatar small-avatar"><?= h(mb_substr($user['username'], 0, 1, 'UTF-8')) ?></span><strong><?= h($user['username']) ?></strong></td><td><span class="role-badge <?= $user['role'] === 'admin' ? 'role-admin' : 'role-employee' ?>"><?= $user['role'] === 'admin' ? 'مدير' : 'موظف' ?></span></td><td><span class="status-badge"><?= $user['status'] === 'active' ? 'نشط' : 'غير نشط' ?></span></td><td><?= h(date('Y/m/d', strtotime($user['created_at']))) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
</div>
<?php layout_end(); ?>
