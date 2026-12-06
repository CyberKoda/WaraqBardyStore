<?php

require_once 'assets/includes/condb.php';

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    // بحث غير حساس لحالة الأحرف باستخدام LIKE
    $stmt = $db->prepare("SELECT id, name, price, img1 FROM products WHERE is_deleted = 0 AND name LIKE :search ORDER BY id DESC");
    $stmt->execute(['search' => '%' . $search . '%']);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // جلب جميع المنتجات مرتبة من الأحدث للأقدم
    $stmt = $db->query("SELECT id, name, price, img1 FROM products WHERE is_deleted = 0 ORDER BY id DESC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(ICON_PATH) ?>">


</head>

<body>

    <header class="navbar">
        <a href="index.php" class="brand">
            <img src="<?= htmlspecialchars($path_img_logo) ?>" alt="<?= htmlspecialchars(SITE_NAME) ?>">
            <h1><?= htmlspecialchars(SITE_NAME) ?></h1>
        </a>

        <?php if (isset($_SESSION['admin_id'])): ?>
            <a href="admin/dashboard.php" class="admin-return-btn">لوحة التحكم</a>
        <?php endif; ?>
    </header>


    <section class="hero-banner">
        <h2>تسوق أحدث المنتجات بأفضل الأسعار</h2>
        <p>اطلب الآن والدفع نقداً عند الاستلام</p>
    </section>

    <main class="container">
        <form method="GET" action="index.php" class="search-form">
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="ابحث عن منتج بالاسم...">
            <button type="submit">بحث</button>
            <?php if ($search !== ''): ?>
                <a href="index.php" class="reset-search">إلغاء</a>
            <?php endif; ?>
        </form>

        <?php if (empty($products)): ?>
            <div class="empty-store">
                <?= $search !== '' ? 'لا توجد منتجات مطابقة لبحثك: "' . htmlspecialchars($search) . '"' : 'لا توجد منتجات معروضة حالياً، ترقبوا تشكيلتنا الجديدة قريباً!' ?>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <a href="product.php?id=<?= (int)$product['id'] ?>" class="product-card">
                        <div class="card-img-wrapper">
                            <img src="assets/uploads/<?= htmlspecialchars($product['img1']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                        </div>
                        <div class="card-body">
                            <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                            <div class="card-footer">
                                <span class="product-price"><?= number_format($product['price'], 0) ?> جنيه</span>
                                <span class="order-badge">عرض التفاصيل</span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php
    include 'assets/includes/footer.php';
    ?>

</body>

</html>