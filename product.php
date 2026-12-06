<?php
require_once 'assets/includes/condb.php';

$product_id = intval($_GET['id'] ?? 0);
if ($product_id <= 0) {
    header("Location: index.php");
    exit;
}

// جلب بيانات المنتج
$stmt = $db->prepare("SELECT * FROM products WHERE is_deleted = 0 AND id = :id LIMIT 1");
$stmt->execute(['id' => $product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header("Location: index.php");
    exit;
}

// تجميع الصور المتوفرة فقط (من 1 إلى 4 صور بحد أقصى)
$images = [];
foreach (['img1', 'img2', 'img3', 'img4'] as $col) {
    if (!empty($product[$col])) {
        $images[] = $product[$col];
    }
}

// فك تشفير الألوان إن وجدت
$colors = !empty($product['colors']) ? json_decode($product['colors'], true) : [];
if (!is_array($colors)) {
    $colors = [];
}

$success_msg = '';
$error_msg = '';

// معالجة إرسال الطلب
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_order'])) {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $governorate = trim($_POST['governorate'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $selected_color = trim($_POST['selected_color'] ?? '');
    $quantity = max(1, intval($_POST['quantity'] ?? 1));

    if (empty($customer_name) || empty($phone) || empty($governorate) || empty($address)) {
        $error_msg = 'يرجى ملء جميع البيانات المطلوبة لإتمام الطلب.';
    } elseif (!empty($colors) && empty($selected_color)) {
        $error_msg = 'يرجى اختيار اللون المطلوب.';
    } else {
        $now = date('Y-m-d H:i:s');
        $insert = $db->prepare("INSERT INTO orders (product_id, customer_name, phone, governorate, address, selected_color, quantity, status, created_at) 
                                VALUES (:product_id, :customer_name, :phone, :governorate, :address, :selected_color, :quantity, 'جديد', :created_at)");
        $insert->execute([
            'product_id'     => $product['id'],
            'customer_name'  => $customer_name,
            'phone'          => $phone,
            'governorate'    => $governorate,
            'address'        => $address,
            'selected_color' => !empty($selected_color) ? $selected_color : null,
            'quantity'       => $quantity,
            'created_at'     => $now
        ]);

        $success_msg = 'تم استلام طلبك بنجاح! سنتواصل معك هاتفياً قريباً لتأكيد الطلب.';
    }
}

$governorates = [
    'القاهرة',
    'الجيزة',
    'الإسكندرية',
    'الدقهلية',
    'الشرقية',
    'المنوفية',
    'القليوبية',
    'البحيرة',
    'الغربية',
    'بور سعيد',
    'دمياط',
    'الإسماعيلية',
    'السويس',
    'كفر الشيخ',
    'الفيوم',
    'بني سويف',
    'مطروح',
    'شمال سيناء',
    'جنوب سيناء',
    'المنيا',
    'أسيوط',
    'سوهاج',
    'قنا',
    'البحر الأحمر',
    'الأقصر',
    'أسوان',
    'الواحات'
];



?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> | <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/product.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(ICON_PATH) ?>">

</head>

<body>

    <header class="navbar">
        <a href="index.php" class="brand">
            <img src="<?= htmlspecialchars($path_img_logo) ?>" alt="<?= htmlspecialchars(SITE_NAME) ?>">
            <h1><?= htmlspecialchars(SITE_NAME) ?></h1>
        </a>
        <div class="nav-actions">
            <?php if (isset($_SESSION['admin_id'])): ?>
                <a href="admin/dashboard.php" class="admin-return-btn">لوحة التحكم</a>
            <?php endif; ?>
            <a href="index.php" class="back-store">كل المنتجات</a>
        </div>
    </header>


    <main class="container">

        <?php if ($success_msg): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <div class="product-wrapper">
            <!-- قسم الصور -->
            <div class="gallery-section">
                <div class="main-img-box">
                    <img id="mainProductImg" src="assets/uploads/<?= htmlspecialchars($images[0]) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                </div>

                <!-- تظهر الصور المصغرة فقط إذا كان المنتج يحتوي على أكثر من صورة -->
                <?php if (count($images) > 1): ?>
                    <div class="thumbnails-row">
                        <?php foreach ($images as $index => $img): ?>
                            <div class="thumb-item <?= $index === 0 ? 'active' : '' ?>" onclick="changeImage(this, 'assets/uploads/<?= htmlspecialchars($img) ?>')">
                                <img src="assets/uploads/<?= htmlspecialchars($img) ?>" alt="صورة <?= $index + 1 ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- قسم التفاصيل ونموذج الشراء -->
            <div class="details-section">
                <h2><?= htmlspecialchars($product['name']) ?></h2>
                <div class="price-tag"><?= number_format($product['price'], 0) ?> جنيه</div>
                <div class="description-box"><?= htmlspecialchars($product['description']) ?></div>

                <form method="POST" action="">
                    <?php if (!empty($colors)): ?>
                        <span class="option-label">اختر اللون:</span>
                        <div class="colors-list">
                            <?php foreach ($colors as $idx => $color): ?>
                                <label class="color-radio">
                                    <input type="radio" name="selected_color" value="<?= htmlspecialchars($color) ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                                    <span><?= htmlspecialchars($color) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <span class="option-label">الكمية:</span>
                    <div class="qty-control">
                        <button type="button" class="qty-btn" onclick="updateQty(-1)">-</button>
                        <input type="number" id="qtyInput" name="quantity" class="qty-input" value="1" min="1" readonly>
                        <button type="button" class="qty-btn" onclick="updateQty(1)">+</button>
                    </div>

                    <div class="order-box">
                        <h3>اطلب الآن (الدفع عند الاستلام)</h3>
                        <div class="form-group">
                            <input type="text" name="customer_name" placeholder="الاسم بالكامل *" required>
                        </div>
                        <div class="form-group">
                            <input type="tel" name="phone" placeholder="رقم الهاتف (يفضل واتساب) *" required>
                        </div>
                        <div class="form-group">
                            <select name="governorate" required>
                                <option value="">اختر المحافظة *</option>
                                <?php foreach ($governorates as $gov): ?>
                                    <option value="<?= $gov ?>"><?= $gov ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <textarea name="address" rows="2" placeholder="العنوان بالتفصيل (المركز/الحي - الشارع - رقم العقار) *" required></textarea>
                        </div>

                        <div class="total-bar">
                            <span>الإجمالي (بدون مصاريف الشحن):</span>
                            <span id="totalPrice"><?= number_format($product['price'], 0) ?> جنيه</span>
                        </div>

                        <button type="submit" name="submit_order" class="btn-order">تأكيد الطلب الآن</button>
                    </div>
                </form>
            </div>
        </div>

    </main>
    <?php
    include 'assets/includes/footer.php';
    ?>
    <script>
        const unitPrice = <?= (float)$product['price'] ?>;

        function changeImage(thumbElement, src) {
            document.getElementById('mainProductImg').src = src;
            document.querySelectorAll('.thumb-item').forEach(el => el.classList.remove('active'));
            thumbElement.classList.add('active');
        }

        function updateQty(delta) {
            const input = document.getElementById('qtyInput');
            let current = parseInt(input.value) || 1;
            current += delta;
            if (current < 1) current = 1;
            input.value = current;

            const total = current * unitPrice;
            document.getElementById('totalPrice').textContent = total.toLocaleString('en-US') + ' جنيه';
        }
    </script>

</body>

</html>