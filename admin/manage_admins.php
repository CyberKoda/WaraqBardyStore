<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$current_admin_id = (int)$_SESSION['admin_id'];
$success_msg = '';
$error_msg = '';

// 1. تعديل بيانات الحساب الشخصي للأدمن الحالي
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['my_name'] ?? '');
    $new_pass = $_POST['my_password'] ?? '';

    if (empty($new_name)) {
        $error_msg = 'يرجى إدخال اسم المستخدم.';
    } else {
        // التأكد من عدم تكرار الاسم مع أدمن آخر
        $check = $db->prepare("SELECT id FROM users WHERE name = :name AND id != :id LIMIT 1");
        $check->execute(['name' => $new_name, 'id' => $current_admin_id]);

        if ($check->fetch()) {
            $error_msg = 'هذا الاسم مستخدم بالفعل من قبل مدير آخر.';
        } else {
            if (!empty($new_pass)) {
                if (strlen($new_pass) < 6) {
                    $error_msg = 'يجب أن تكون كلمة المرور الجديدة 6 أحرف على الأقل.';
                } else {
                    $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                    $upd = $db->prepare("UPDATE users SET name = :name, password = :pass WHERE id = :id");
                    $upd->execute(['name' => $new_name, 'pass' => $hashed, 'id' => $current_admin_id]);
                    $_SESSION['admin_name'] = $new_name;
                    $success_msg = 'تم تحديث اسم المستخدم وكلمة المرور بنجاح!';
                }
            } else {
                $upd = $db->prepare("UPDATE users SET name = :name WHERE id = :id");
                $upd->execute(['name' => $new_name, 'id' => $current_admin_id]);
                $_SESSION['admin_name'] = $new_name;
                $success_msg = 'تم تحديث اسم المستخدم بنجاح!';
            }
        }
    }
}

// 2. إضافة أدمن جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $admin_name = trim($_POST['new_admin_name'] ?? '');
    $admin_pass = $_POST['new_admin_password'] ?? '';

    if (empty($admin_name) || empty($admin_pass)) {
        $error_msg = 'يرجى إدخال اسم وكلمة مرور المدير الجديد.';
    } elseif (strlen($admin_pass) < 6) {
        $error_msg = 'يجب أن تكون كلمة مرور المدير الجديد 6 أحرف على الأقل.';
    } else {
        $check = $db->prepare("SELECT id FROM users WHERE name = :name LIMIT 1");
        $check->execute(['name' => $admin_name]);

        if ($check->fetch()) {
            $error_msg = 'اسم المستخدم هذا موجود بالفعل، اختر اسماً آخر.';
        } else {
            $hashed = password_hash($admin_pass, PASSWORD_DEFAULT);
            $now = date('Y-m-d H:i:s');
            $ins = $db->prepare("INSERT INTO users (name, password, user_type, created_at) VALUES (:name, :pass, 'admin', :created_at)");
            $ins->execute([
                'name'       => $admin_name,
                'pass'       => $hashed,
                'created_at' => $now
            ]);
            $success_msg = "تم إضافة المدير ($admin_name) بنجاح!";
        }
    }
}

// 3. حذف أدمن (مع منع حذف الحساب الحالي)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_admin'])) {
    $target_id = intval($_POST['target_id'] ?? 0);
    if ($target_id > 0 && $target_id !== $current_admin_id) {
        $del = $db->prepare("DELETE FROM users WHERE id = :id AND user_type = 'admin'");
        $del->execute(['id' => $target_id]);
        $success_msg = 'تم حذف حساب المدير بنجاح.';
    }
}

// جلب جميع المديرين
$admins_stmt = $db->query("SELECT id, name, created_at FROM users WHERE user_type = 'admin' ORDER BY id ASC");
$admins = $admins_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المديرين | <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/manage_admins.css">
    <link rel="icon" type="image/png" href="../<?= htmlspecialchars(ICON_PATH) ?>">
</head>

<body>

    <div class="navbar">
        <div class="brand">
            <img src="../<?= htmlspecialchars($path_img_logo) ?>" alt="اللوجو">
            <h1>إدارة حسابات الإدارة</h1>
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

        <div class="grid-two">
            <!-- كارت تعديل الحساب الشخصي -->
            <div class="card">
                <h2>تعديل بيانات حسابي</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>اسم المستخدم الحالي *</label>
                        <input type="text" name="my_name" value="<?= htmlspecialchars($_SESSION['admin_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>كلمة المرور الجديدة</label>
                        <input type="password" name="my_password" placeholder="اتركها فارغة إذا لم ترد تغييرها">
                        <span class="hint-text">6 أحرف على الأقل في حال الرغبة في التغيير</span>
                    </div>
                    <button type="submit" name="update_profile" class="btn-submit">حفظ التعديلات</button>
                </form>
            </div>

            <!-- كارت إضافة مدير جديد -->
            <div class="card">
                <h2>+ إضافة مدير جديد</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>اسم المدير الجديد *</label>
                        <input type="text" name="new_admin_name" placeholder="مثال: أحمد" required>
                    </div>
                    <div class="form-group">
                        <label>كلمة المرور *</label>
                        <input type="password" name="new_admin_password" placeholder="6 أحرف على الأقل" required>
                    </div>
                    <button type="submit" name="add_admin" class="btn-submit">إضافة المدير</button>
                </form>
            </div>
        </div>

        <!-- جدول المديرين الحاليين -->
        <div class="card">
            <h2>المديرون المسجلون في النظام (<?= count($admins) ?>)</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>تاريخ الإضافة</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $adm): ?>
                            <tr>
                                <td><strong><?= $adm['id'] ?></strong></td>
                                <td><?= htmlspecialchars($adm['name']) ?></td>
                                <td><?= $adm['created_at'] ?></td>
                                <td>
                                    <?php if ((int)$adm['id'] === $current_admin_id): ?>
                                        <span class="current-badge">حسابك الحالي</span>
                                    <?php else: ?>
                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف المدير (<?= htmlspecialchars($adm['name']) ?>)؟');">
                                            <input type="hidden" name="target_id" value="<?= $adm['id'] ?>">
                                            <button type="submit" name="delete_admin" class="btn-delete">حذف</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>

</html>