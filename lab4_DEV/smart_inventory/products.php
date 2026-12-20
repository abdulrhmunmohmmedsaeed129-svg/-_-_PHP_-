<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$productId || $productId < 1) {
            set_flash('error', 'المنتج المحدد غير صحيح.');
            redirect('products.php');
        }
        $delete = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $delete->execute(['id' => $productId]);
        set_flash($delete->rowCount() === 1 ? 'success' : 'error', $delete->rowCount() === 1 ? 'تم حذف المنتج بنجاح.' : 'لم يتم العثور على المنتج المطلوب.');
        redirect('products.php');
    }

    if (!in_array($action, ['add', 'update'], true)) {
        http_response_code(400);
        exit('العملية المطلوبة غير معروفة.');
    }

    $productName = trim((string) ($_POST['product_name'] ?? ''));
    $productCode = strtoupper(trim((string) ($_POST['product_code'] ?? '')));
    $priceInput = trim((string) ($_POST['price'] ?? ''));
    $discountInput = trim((string) ($_POST['discount_coupon'] ?? ''));
    $amountPattern = '/^\d{1,10}(?:\.\d{1,2})?$/D';

    if ($productName === '' || mb_strlen($productName, 'UTF-8') > 150) {
        set_flash('error', 'أدخل اسم منتج صحيحاً لا يتجاوز 150 حرفاً.');
        redirect('products.php');
    }
    if ($productCode === '' || strlen($productCode) > 64 || !preg_match('/^[A-Z0-9_-]+$/D', $productCode)) {
        set_flash('error', 'رمز المنتج مطلوب، ويجب أن يتكون من أحرف إنجليزية أو أرقام أو - أو _.');
        redirect('products.php');
    }
    if (!preg_match($amountPattern, $priceInput) || (float) $priceInput <= 0) {
        set_flash('error', 'أدخل سعراً أكبر من صفر وبحد أقصى منزلتين عشريتين.');
        redirect('products.php');
    }
    if (!preg_match($amountPattern, $discountInput)) {
        set_flash('error', 'أدخل قيمة خصم صحيحة غير سالبة وبحد أقصى منزلتين عشريتين.');
        redirect('products.php');
    }

    $price = (float) $priceInput;
    $discount = (float) $discountInput;
    if ($discount > $price) {
        set_flash('error', 'لا يمكن أن يكون كوبون الخصم أكبر من سعر المنتج.');
        redirect('products.php');
    }

    $productId = null;
    if ($action === 'update') {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$productId || $productId < 1) {
            set_flash('error', 'المنتج المحدد للتعديل غير صحيح.');
            redirect('products.php');
        }
    }

    try {
        if ($action === 'add') {
            $save = $pdo->prepare(
                'INSERT INTO products
                    (product_name, price, discount_coupon, remaining_price, product_code, unit, created_by)
                 VALUES
                    (:product_name, :price, :discount_coupon, :remaining_price, :product_code, :unit, :created_by)'
            );
            $save->execute([
                'product_name' => $productName,
                'price' => number_format($price, 2, '.', ''),
                'discount_coupon' => number_format($discount, 2, '.', ''),
                'remaining_price' => number_format($price - $discount, 2, '.', ''),
                'product_code' => $productCode,
                'unit' => 'حبة',
                'created_by' => (int) $_SESSION['user_id'],
            ]);
        } else {
            $save = $pdo->prepare(
                'UPDATE products
                 SET product_name = :product_name, price = :price, discount_coupon = :discount_coupon,
                     remaining_price = :remaining_price, product_code = :product_code
                 WHERE id = :id'
            );
            $save->execute([
                'product_name' => $productName,
                'price' => number_format($price, 2, '.', ''),
                'discount_coupon' => number_format($discount, 2, '.', ''),
                'remaining_price' => number_format($price - $discount, 2, '.', ''),
                'product_code' => $productCode,
                'id' => $productId,
            ]);
            if ($save->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT id FROM products WHERE id = :id LIMIT 1');
                $exists->execute(['id' => $productId]);
                if (!$exists->fetch()) {
                    set_flash('error', 'لم يتم العثور على المنتج المطلوب تعديله.');
                    redirect('products.php');
                }
            }
        }
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            set_flash('error', 'رمز المنتج مستخدم بالفعل. أدخل رمزاً فريداً.');
            redirect('products.php');
        }
        error_log('Smart Inventory product save failed: ' . $exception->getMessage());
        set_flash('error', 'تعذر حفظ المنتج بسبب خطأ في قاعدة البيانات.');
        redirect('products.php');
    }

    set_flash('success', $action === 'add' ? 'تمت إضافة المنتج بنجاح.' : 'تم تحديث المنتج بنجاح.');
    redirect('products.php');
}

$products = $pdo->query(
    'SELECT id, product_name, price, discount_coupon, remaining_price, product_code, unit
     FROM products ORDER BY id DESC'
)->fetchAll();
$selectedProduct = null;
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
if ($editId && $editId > 0) {
    $selectProduct = $pdo->prepare(
        'SELECT id, product_name, price, discount_coupon, remaining_price, product_code, unit
         FROM products WHERE id = :id LIMIT 1'
    );
    $selectProduct->execute(['id' => $editId]);
    $selectedProduct = $selectProduct->fetch() ?: null;
    if (!$selectedProduct) {
        set_flash('error', 'لم يتم العثور على المنتج المطلوب.');
    }
}
$activeTab = $selectedProduct ? 'edit' : 'add';

layout_start('إدارة المنتجات', 'products');
?>
<section class="page-intro"><div><p>تابع منتجاتك وأسعارها بسهولة</p><h2>إدارة المنتجات</h2></div><span class="count-pill"><?= count($products) ?> منتج</span></section>
<div class="product-workspace" data-active-tab="<?= h($activeTab) ?>">
    <section class="panel product-form-panel">
        <div class="tabs" role="tablist" aria-label="واجهات إدارة المنتجات">
            <button type="button" class="tab-button" id="add-tab" role="tab" aria-controls="add-panel" aria-selected="true">＋ إضافة منتج</button>
            <button type="button" class="tab-button" id="edit-tab" role="tab" aria-controls="edit-panel" aria-selected="false">✎ تعديل وإدارة</button>
        </div>
        <div class="tab-panel" id="add-panel" role="tabpanel" aria-labelledby="add-tab">
            <div class="panel-heading"><div><p class="eyebrow">منتج جديد</p><h2>أدخل بيانات المنتج</h2></div><span class="heading-icon">＋</span></div>
            <form method="post" action="products.php" class="form-stack">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="add">
                <label>اسم المنتج<input type="text" name="product_name" required maxlength="150" placeholder="مثال: عصير"></label>
                <div class="form-row">
                    <label>سعر المنتج<input type="number" name="price" required min="0.01" step="0.01" placeholder="0.00"></label>
                    <label>كوبون الخصم<input type="number" name="discount_coupon" required min="0" step="0.01" value="0" placeholder="0.00"></label>
                </div>
                <label>رمز المنتج<input type="text" name="product_code" required maxlength="64" pattern="[A-Za-z0-9_-]+" placeholder="مثال: JUICE001"><small class="field-help">أحرف إنجليزية وأرقام فقط، مع السماح بـ - و _.</small></label>
                <div class="calculation-hint"><span>المتبقي بعد الخصم</span><strong data-remaining-preview>—</strong></div>
                <button type="submit" class="button button-primary button-wide">حفظ المنتج <span>←</span></button>
            </form>
        </div>
        <div class="tab-panel" id="edit-panel" role="tabpanel" aria-labelledby="edit-tab" hidden>
            <div class="panel-heading"><div><p class="eyebrow">تحديث البيانات</p><h2><?= $selectedProduct ? 'تعديل المنتج المحدد' : 'اختر منتجاً من الجدول' ?></h2></div><span class="heading-icon">✎</span></div>
            <?php if ($selectedProduct): ?>
                <form method="post" action="products.php" class="form-stack">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="product_id" value="<?= (int) $selectedProduct['id'] ?>">
                    <label>اسم المنتج<input type="text" name="product_name" required maxlength="150" value="<?= h($selectedProduct['product_name']) ?>"></label>
                    <div class="form-row">
                        <label>سعر المنتج<input type="number" name="price" required min="0.01" step="0.01" value="<?= h($selectedProduct['price']) ?>"></label>
                        <label>كوبون الخصم<input type="number" name="discount_coupon" required min="0" step="0.01" value="<?= h($selectedProduct['discount_coupon']) ?>"></label>
                    </div>
                    <label>رمز المنتج<input type="text" name="product_code" required maxlength="64" pattern="[A-Za-z0-9_-]+" value="<?= h($selectedProduct['product_code']) ?>"></label>
                    <div class="calculation-hint"><span>المتبقي بعد الخصم</span><strong data-remaining-preview><?= h($selectedProduct['remaining_price']) ?></strong></div>
                    <div class="button-row">
                        <button type="submit" name="action" value="update" class="button button-primary">حفظ التعديلات</button>
                        <button type="submit" name="action" value="delete" formnovalidate class="button button-danger" data-confirm="هل أنت متأكد من حذف هذا المنتج؟ لا يمكن التراجع عن الحذف.">حذف المنتج</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="empty-selection"><span>✎</span><p>اختر المنتج الذي تريد تعديله من الجدول أدناه.</p></div>
            <?php endif; ?>
        </div>
    </section>
    <section class="panel products-table-panel">
        <div class="panel-heading"><div><p class="eyebrow">مخزونك</p><h2>قائمة المنتجات</h2></div><span class="count-pill"><?= count($products) ?> منتج</span></div>
        <?php if (!$products): ?>
            <div class="empty-state"><span>▤</span><strong>لم تتم إضافة منتجات</strong><p>استخدم نموذج الإضافة للبدء.</p></div>
        <?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>رقم المنتج</th><th>اسم المنتج</th><th>السعر</th><th>كوبون الخصم</th><th>المتبقي</th><th>الوحدة</th><th>الرمز</th><th>الإجراءات</th></tr></thead><tbody>
            <?php foreach ($products as $product): ?>
                <tr class="<?= $selectedProduct && (int) $selectedProduct['id'] === (int) $product['id'] ? 'selected-row' : '' ?>">
                    <td><?= (int) $product['id'] ?></td>
                    <td class="product-name"><?= h($product['product_name']) ?></td>
                    <td><?= h($product['price']) ?></td>
                    <td><?= h($product['discount_coupon']) ?></td>
                    <td><strong class="remaining"><?= h($product['remaining_price']) ?></strong></td>
                    <td><?= h($product['unit']) ?></td>
                    <td><span class="code-chip"><?= h($product['product_code']) ?></span></td>
                    <td><div class="table-actions">
                        <a class="action-link" href="products.php?edit=<?= (int) $product['id'] ?>&amp;tab=edit">تعديل</a>
                        <form method="post" action="products.php" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <button type="submit" class="action-link delete-link" data-confirm="هل أنت متأكد من حذف المنتج «<?= h($product['product_name']) ?>»؟">حذف</button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
</div>
<?php layout_end(); ?>
