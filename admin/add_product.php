<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);

    $raw_colors = $_POST['colors'] ?? [];
    $clean_colors = array_values(array_filter(array_map('trim', $raw_colors)));
    $colors_json = !empty($clean_colors) ? json_encode($clean_colors, JSON_UNESCAPED_UNICODE) : null;

    if (empty($name) || empty($description) || $price <= 0) {
        $error_msg = 'يرجى إدخال اسم المنتج، الوصف، وسعر صحيح.';
    } elseif (empty($_FILES['img1']['name'])) {
        $error_msg = 'الصورة الأولى (الرئيسية) مطلوبة.';
    } else {
        $upload_dir = '../assets/uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $uploaded_images = ['img1' => null, 'img2' => null, 'img3' => null];
        $upload_ok = true;

        foreach (['img1', 'img2', 'img3'] as $img_field) {
            if (!empty($_FILES[$img_field]['name'])) {
                $file_name = $_FILES[$img_field]['name'];
                $file_tmp = $_FILES[$img_field]['tmp_name'];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if (!in_array($ext, $allowed_ext)) {
                    $error_msg = "صيغة الصورة في ($img_field) غير مدعومة. الصيغ المسموحة: jpg, jpeg, png, webp.";
                    $upload_ok = false;
                    break;
                }

                $new_name = uniqid('prod_', true) . '.' . $ext;
                if (compressAndUploadImage($file_tmp, $upload_dir . $new_name)) {
                    $uploaded_images[$img_field] = $new_name;
                } else {
                    $error_msg = "فشل رفع الصورة ($img_field).";
                    $upload_ok = false;
                    break;
                }
            }
        }

        if ($upload_ok) {
            $now = date('Y-m-d H:i:s');
            $stmt = $db->prepare("INSERT INTO products (name, description, price, colors, img1, img2, img3, created_at) 
                                  VALUES (:name, :description, :price, :colors, :img1, :img2, :img3, :created_at)");
            $stmt->execute([
                'name'        => $name,
                'description' => $description,
                'price'       => $price,
                'colors'      => $colors_json,
                'img1'        => $uploaded_images['img1'],
                'img2'        => $uploaded_images['img2'],
                'img3'        => $uploaded_images['img3'],
                'created_at'  => $now
            ]);
            $success_msg = 'تم إضافة المنتج ونشره في المتجر بنجاح!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة منتج | <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/add_product.css">
    <link rel="icon" type="image/png" href="../<?= htmlspecialchars(ICON_PATH) ?>">


</head>

<body>

    <div class="navbar">
        <div class="brand">
            <img src="../<?= htmlspecialchars($path_img_logo) ?>" alt="اللوجو">
            <h1><?= htmlspecialchars(SITE_NAME) ?></h1>
        </div>
        <div class="nav-actions">
            <a href="dashboard.php" class="back-btn">الرئيسية</a>
            <a href="logout.php" class="logout-btn">تسجيل خروج</a>
        </div>
    </div>

    <div class="container">

        <?php if ($success_msg): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>+ إضافة منتج جديد</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label>اسم المنتج *</label>
                        <input type="text" name="name" placeholder="مثال: طقم ملاية سرير أطفال قطن" required>
                    </div>
                    <div class="form-group">
                        <label>السعر (جنيه) *</label>
                        <input type="number" step="0.01" name="price" placeholder="350" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>وصف المنتج *</label>
                    <textarea name="description" rows="4" placeholder="اكتب خامة المنتج، المقاسات، وعدد القطع..." required></textarea>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>الصورة الرئيسية (img1) *</label>
                        <input type="file" name="img1" accept="image/*" required>
                    </div>
                    <div class="form-group">
                        <label>الصورة الثانية (img2 - اختياري)</label>
                        <input type="file" name="img2" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label>الصورة الثالثة (img3 - اختياري)</label>
                        <input type="file" name="img3" accept="image/*">
                    </div>
                </div>

                <div class="form-group">
                    <label>الألوان المتوفرة (اختياري)</label>
                    <div id="colors-container">
                        <div class="color-row">
                            <input type="text" name="colors[]" placeholder="اكتب اللون (مثال: أحمر)">
                        </div>
                    </div>
                    <button type="button" class="btn-add-color" onclick="addColorField()">+ إضافة لون آخر</button>
                </div>

                <button type="submit" name="add_product" class="btn-submit">حفظ ونشر المنتج</button>
            </form>
        </div>

    </div>

    <script>
        function addColorField() {
            const container = document.getElementById('colors-container');
            const row = document.createElement('div');
            row.className = 'color-row';
            row.innerHTML = `
        <input type="text" name="colors[]" placeholder="اكتب اللون">
        <button type="button" class="btn-remove-color" onclick="this.parentElement.remove()">X</button>
    `;
            container.appendChild(row);
        }
    </script>

</body>

</html>