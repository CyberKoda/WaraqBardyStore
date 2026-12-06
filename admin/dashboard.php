<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم | <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="icon" type="image/png" href="../<?= htmlspecialchars(ICON_PATH) ?>">


</head>

<body>

    <div class="navbar">
        <div class="brand">
            <img src="../<?= htmlspecialchars($path_img_logo) ?>" alt="اللوجو">
            <h1>لوحة تحكم <?= htmlspecialchars(SITE_NAME) ?></h1>
        </div>
        <div class="nav-actions">
            <span class="welcome-text">أهلاً، <?= htmlspecialchars($_SESSION['admin_name'] ?? 'المدير') ?></span>
            <a href="logout.php" class="logout-btn">تسجيل خروج</a>
        </div>
    </div>

    <div class="dashboard-container">
        <div class="cards-grid">
            <a href="add_product.php" class="nav-card">
                <div class="card-icon">+</div>
                <h2>إضافة منتج</h2>
                <p>رفع صور وتفاصيل منتج جديد للمتجر</p>
            </a>

            <a href="orders.php" class="nav-card">
                <div class="card-icon">&#128230;</div>
                <h2>متابعة الطلبات</h2>
                <p>عرض طلبات العملاء وتحديث حالة الشحن</p>
            </a>

            <a href="../" class="nav-card">
                <div class="card-icon">🛍️</div>
                <h2>تصفح المنتجات</h2>
                <p>تصفح المنتجات كزائر</p>
            </a>

            <a href="edit_product.php" class="nav-card">
                <div class="card-icon">⚙️</div>
                <h2>تعديل منتج</h2>
                <p>تعديل او حذف منتج</p>
            </a>

            <a href="manage_admins.php" class="nav-card">
                <div class="card-icon">👥</div>
                <h2>إدارة المديرين</h2>
                <p>تعديل بياناتك أو إضافة مديرين لمتابعة الطلبات</p>
            </a>

        </div>
    </div>

</body>

</html>