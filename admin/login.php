<?php
require_once '../assets/includes/condb.php';

// إذا كان الأدمن مسجل دخوله بالفعل، يتم تحويله للوحة التحكم مباشرة
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($password)) {
        $error = 'يرجى إدخال اسم المستخدم وكلمة المرور.';
    } else {
        // جلب بيانات المستخدم من جدول users
        $stmt = $db->prepare("SELECT id, name, password, user_type FROM users WHERE name = :name AND user_type = 'admin' LIMIT 1");
        $stmt->execute(['name' => $name]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // التحقق من وجود المستخدم ومطابقة كلمة المرور المشفرة
        if ($user && !empty($user['password']) && password_verify($password, $user['password'])) {
            // تجديد معرف الجلسة لزيادة الأمان
            session_regenerate_id(true);

            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_name'] = $user['name'];

            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="icon" type="image/png" href="../<?= htmlspecialchars(ICON_PATH) ?>">


</head>

<body>

    <div class="login-card">
        <img src="../<?= htmlspecialchars($path_img_logo) ?>" alt="<?= htmlspecialchars(SITE_NAME) ?>" class="logo">
        <h2>تسجيل دخول الإدارة</h2>
        <p class="subtitle"> <?= htmlspecialchars(SITE_NAME) ?></p>

        <?php if (!empty($error)): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="name">اسم المستخدم</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">كلمة المرور</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit">دخول</button>
        </form>
    </div>

</body>

</html>