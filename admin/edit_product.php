<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$success_msg = isset($_GET['deleted']) ? 'تم حذف المنتج من المتجر بنجاح.' : '';
$error_msg = '';
$product_id = intval($_GET['id'] ?? 0);
$product = null;

// إذا تم تحديد منتج معين للتعديل
if ($product_id > 0) {
    // 1. معالجة الحذف الناعم
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
        $del_stmt = $db->prepare("UPDATE products SET is_deleted = 1 WHERE id = :id");
        $del_stmt->execute(['id' => $product_id]);
        header("Location: edit_product.php?deleted=1");
        exit;
    }

    // جلب بيانات المنتج الحالية
    $stmt = $db->prepare("SELECT * FROM products WHERE id = :id AND is_deleted = 0 LIMIT 1");
    $stmt->execute(['id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header("Location: edit_product.php");
        exit;
    }

    // 2. معالجة حفظ التعديلات
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);

        $raw_colors = $_POST['colors'] ?? [];
        $clean_colors = array_values(array_filter(array_map('trim', $raw_colors)));
        $colors_json = !empty($clean_colors) ? json_encode($clean_colors, JSON_UNESCAPED_UNICODE) : null;

        if (empty($name) || empty($description) || $price <= 0) {
            $error_msg = 'يرجى إدخال اسم المنتج، الوصف، وسعر صحيح.';
        } else {
            $upload_dir = '../assets/uploads/';
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
            $final_images = [
                'img1' => $product['img1'],
                'img2' => $product['img2'],
                'img3' => $product['img3']
            ];
            $upload_ok = true;

            foreach (['img1', 'img2', 'img3'] as $img_field) {
                if (!empty($_FILES[$img_field]['name'])) {
                    $file_name = $_FILES[$img_field]['name'];
                    $file_tmp = $_FILES[$img_field]['tmp_name'];
                    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                    if (!in_array($ext, $allowed_ext)) {
                        $error_msg = "صيغة الصورة في ($img_field) غير مدعومة.";
                        $upload_ok = false;
                        break;
                    }

                    $new_name = uniqid('prod_', true) . '.' . $ext;
                    if (compressAndUploadImage($file_tmp, $upload_dir . $new_name)) {
                        $final_images[$img_field] = $new_name;
                    } else {
                        $error_msg = "فشل رفع الصورة ($img_field).";
                        $upload_ok = false;
                        break;
                    }
                }
            }

            if ($upload_ok) {
                $upd = $db->prepare("UPDATE products 
                                     SET name = :name, description = :description, price = :price, 
                                         colors = :colors, img1 = :img1, img2 = :img2, img3 = :img3 
                                     WHERE id = :id");
                $upd->execute([
                    'name'        => $name,
                    'description' => $description,
                    'price'       => $price,
                    'colors'      => $colors_json,
                    'img1'        => $final_images['img1'],
                    'img2'        => $final_images['img2'],
                    'img3'        => $final_images['img3'],
                    'id'          => $product_id
                ]);

                // تحديث البيانات المعروضة في الصفحة فوراً
                $stmt->execute(['id' => $product_id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);
                $success_msg = 'تم حفظ تعديلات المنتج بنجاح!';
            }
        }
    }
} else {
    // جلب جميع المنتجات المتاحة لاختيار واحد منها
    $all_stmt = $db->query("SELECT id, name, price, img1 FROM products WHERE is_deleted = 0 ORDER BY id DESC");
    $all_products = $all_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل وحذف المنتجات | <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/edit_product.css">
    <link rel="icon" type="image/png" href="../<?= htmlspecialchars(ICON_PATH) ?>">


</head>

<body>

    <div class="navbar">
        <div class="brand">
            <img src="../<?= htmlspecialchars($path_img_logo) ?>" alt="اللوجو">
            <h1>إدارة وتعديل المنتجات</h1>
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

        <?php if (!$product): ?>
            <div class="search-box">
                <input type="search" id="productSearch" onkeyup="filterProducts()" onsearch="filterProducts()" placeholder="ابحث باسم المنتج لتعديله أو حذفه...">
                <button type="button" onclick="filterProducts()">بحث</button>
            </div>


            <!-- شاشة اختيار المنتج المطلوب تعديله -->
            <div class="card">
                <div class="card-header">
                    <h2>اختر منتجاً لتعديله أو حذفه</h2>
                </div>

                <?php if (empty($all_products)): ?>
                    <p style="text-align: center; color: #777; padding: 30px;">لا توجد منتجات متاحة حالياً.</p>
                <?php else: ?>
                    <div class="select-grid">
                        <?php foreach ($all_products as $item): ?>
                            <a href="edit_product.php?id=<?= (int)$item['id'] ?>" class="select-card">
                                <img src="../assets/uploads/<?= htmlspecialchars($item['img1']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                <div class="select-card-body">
                                    <h3><?= htmlspecialchars($item['name']) ?></h3>
                                    <span><?= number_format($item['price'], 0) ?> جنيه</span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php else:
            $existing_colors = !empty($product['colors']) ? json_decode($product['colors'], true) : [];
            if (!is_array($existing_colors)) $existing_colors = [];
        ?>
            <!-- نموذج تعديل وحذف المنتج المحدد -->
            <div class="card">
                <div class="card-header">
                    <h2>تعديل: <?= htmlspecialchars($product['name']) ?></h2>
                    <a href="edit_product.php" class="all-products-link">&rarr; اختيار منتج آخر</a>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>اسم المنتج *</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>السعر (جنيه) *</label>
                            <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($product['price']) ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>وصف المنتج *</label>
                        <textarea name="description" rows="4" required><?= htmlspecialchars($product['description']) ?></textarea>
                    </div>

                    <div class="form-grid">
                        <?php foreach (['img1' => 'الصورة الرئيسية (img1)', 'img2' => 'الصورة الثانية (img2)', 'img3' => 'الصورة الثالثة (img3)'] as $field => $label): ?>
                            <div class="form-group img-edit-box">
                                <label><?= $label ?></label>
                                <?php if (!empty($product[$field])): ?>
                                    <img src="../assets/uploads/<?= htmlspecialchars($product[$field]) ?>" alt="صورة" class="current-thumb">
                                <?php else: ?>
                                    <span class="no-img-text">لا توجد صورة مرفوعة</span>
                                <?php endif; ?>
                                <input type="file" name="<?= $field ?>" accept="image/*">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="form-group">
                        <label>الألوان المتوفرة</label>
                        <div id="colors-container">
                            <?php if (!empty($existing_colors)): ?>
                                <?php foreach ($existing_colors as $index => $col): ?>
                                    <div class="color-row">
                                        <input type="text" name="colors[]" value="<?= htmlspecialchars($col) ?>">
                                        <?php if ($index > 0): ?>
                                            <button type="button" class="btn-remove-color" onclick="this.parentElement.remove()">X</button>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="color-row">
                                    <input type="text" name="colors[]" placeholder="اكتب اللون (مثال: أحمر)">
                                </div>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn-add-color" onclick="addColorField()">+ إضافة لون آخر</button>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_product" class="btn-save">حفظ ونشر التعديلات</button>
                        <button type="submit" name="delete_product" class="btn-delete" onclick="return confirm('هل أنت متأكد من حذف هذا المنتج؟ لن يظهر للعملاء مرة أخرى.');">حذف المنتج</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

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


        function filterProducts() {
            const query = document.getElementById('productSearch').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.select-card');

            cards.forEach(card => {
                const productName = card.querySelector('h3').textContent.toLowerCase();
                card.style.display = productName.includes(query) ? 'flex' : 'none';
            });
        }
    </script>

</body>

</html>