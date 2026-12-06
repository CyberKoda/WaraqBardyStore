<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$success_msg = '';

// 1. معالجة تغيير حالة الطلب (للحالة التالية أو الإلغاء)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $order_id = intval($_POST['order_id'] ?? 0);
    $target_status = $_POST['target_status'] ?? '';
    $now = date('Y-m-d H:i:s');

    $time_column = match ($target_status) {
        'جاري'        => 'processing_at',
        'تم الشحن'    => 'shipped_at',
        'تم الاستلام' => 'delivered_at',
        'ملغي'        => 'canceled_at',
        default       => null
    };

    if ($order_id > 0 && $time_column !== null) {
        $sql = "UPDATE orders SET status = :status, $time_column = :time_val WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            'status'   => $target_status,
            'time_val' => $now,
            'id'       => $order_id
        ]);
        $success_msg = "تم تحديث الطلب رقم #$order_id إلى ($target_status).";
    }
}

// 2. حساب عدد الطلبات في كل حالة للأزرار
$counts = [
    'الكل'        => 0,
    'جديد'        => 0,
    'جاري'        => 0,
    'تم الشحن'    => 0,
    'تم الاستلام' => 0,
    'ملغي'        => 0
];

$count_stmt = $db->query("SELECT status, COUNT(*) as total FROM orders GROUP BY status");
while ($row = $count_stmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($counts[$row['status']])) {
        $counts[$row['status']] = (int)$row['total'];
    }
    $counts['الكل'] += (int)$row['total'];
}

// 3. تحديد الفلتر النشط وجلب الطلبات المطابقة
$allowed_filters = ['الكل', 'جديد', 'جاري', 'تم الشحن', 'تم الاستلام', 'ملغي'];
$current_filter = $_GET['status'] ?? 'جديد'; // الافتراضي عرض الطلبات الجديدة أولاً
if (!in_array($current_filter, $allowed_filters)) {
    $current_filter = 'الكل';
}

if ($current_filter === 'الكل') {
    $orders_stmt = $db->query("
        SELECT orders.*, products.name AS product_name, products.price AS product_price 
        FROM orders 
        LEFT JOIN products ON orders.product_id = products.id 
        ORDER BY orders.id DESC
    ");
} else {
    $orders_stmt = $db->prepare("
        SELECT orders.*, products.name AS product_name, products.price AS product_price 
        FROM orders 
        LEFT JOIN products ON orders.product_id = products.id 
        WHERE orders.status = :status
        ORDER BY orders.id DESC
    ");
    $orders_stmt->execute(['status' => $current_filter]);
}
$orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);

// خريطة الحالة التالية لكل حالة
$next_steps = [
    'جديد'     => ['status' => 'جاري',        'label' => 'تحويل إلى جاري'],
    'جاري'     => ['status' => 'تم الشحن',    'label' => 'تأكيد الشحن'],
    'تم الشحن' => ['status' => 'تم الاستلام', 'label' => 'تم الاستلام']
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>متابعة الطلبات | <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/orders.css">
    <link rel="icon" type="image/png" href="../<?= htmlspecialchars(ICON_PATH) ?>">


</head>

<body>

    <div class="navbar">
        <div class="brand">
            <img src="../<?= htmlspecialchars($path_img_logo) ?>" alt="اللوجو">
            <h1>متابعة الطلبات</h1>
        </div>
        <div class="nav-actions">
            <a href="dashboard.php" class="back-btn">الرئيسية</a>
            <a href="logout.php" class="logout-btn">تسجيل خروج</a>
        </div>
    </div>

    <div class="container">

        <?php if ($success_msg): ?>
            <div class="alert"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>

        <!-- أزرار عرض الطلبات حسب الحالة مع العداد -->
        <div class="filter-tabs">
            <?php foreach ($counts as $status_name => $total_count): ?>
                <a href="orders.php?status=<?= urlencode($status_name) ?>"
                    class="tab-btn <?= $current_filter === $status_name ? 'active' : '' ?>">
                    <span><?= htmlspecialchars($status_name) ?></span>
                    <span class="tab-count"><?= $total_count ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>العميل والهاتف</th>
                            <th>المحافظة والعنوان</th>
                            <th>المنتج والتفاصيل</th>
                            <th>الإجمالي</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                            <th>سجل الأوقات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="8" class="empty-table">لا توجد طلبات في قسم (<?= htmlspecialchars($current_filter) ?>) حالياً.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order):
                                $status = $order['status'];
                                $status_class = 'status-' . str_replace(' ', '-', $status);
                                $total = ($order['product_price'] ?? 0) * $order['quantity'];
                                $wa_phone = preg_replace('/^0/', '20', preg_replace('/\D/', '', $order['phone']));
                                $can_cancel = !in_array($status, ['تم الاستلام', 'ملغي']);
                                $next_step = $next_steps[$status] ?? null;
                            ?>
                                <tr>
                                    <td><strong>#<?= $order['id'] ?></strong></td>
                                    <td>
                                        <strong><?= htmlspecialchars($order['customer_name']) ?></strong><br>
                                        <?= htmlspecialchars($order['phone']) ?><br>
                                        <a href="https://wa.me/<?= $wa_phone ?>" target="_blank" class="wa-link">واتساب مباشر</a>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($order['governorate']) ?></strong><br>
                                        <small><?= htmlspecialchars($order['address']) ?></small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($order['product_name'] ?? 'منتج محذوف') ?><br>
                                        <small>
                                            الكمية: <strong><?= $order['quantity'] ?></strong>
                                            <?php if (!empty($order['selected_color'])): ?>
                                                | اللون: <strong><?= htmlspecialchars($order['selected_color']) ?></strong>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td><strong><?= number_format($total, 0) ?> ج.م</strong></td>
                                    <td>
                                        <span class="badge <?= $status_class ?>"><?= htmlspecialchars($status) ?></span>
                                    </td>
                                    <td>
                                        <div class="actions-cell">
                                            <!-- زر الانتقال للحالة التالية -->
                                            <?php if ($next_step): ?>
                                                <form method="POST">
                                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                    <input type="hidden" name="target_status" value="<?= $next_step['status'] ?>">
                                                    <button type="submit" name="change_status" class="btn-next">
                                                        <?= $next_step['label'] ?> &larr;
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <!-- زر إلغاء الطلب مع رسالة تأكيد -->
                                            <?php if ($can_cancel): ?>
                                                <form method="POST" onsubmit="return confirm('هل أنت متأكد من إلغاء الطلب رقم #<?= $order['id'] ?>؟ لا يمكن التراجع عن هذا الإجراء.');">
                                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                    <input type="hidden" name="target_status" value="ملغي">
                                                    <button type="submit" name="change_status" class="btn-cancel">
                                                        إلغاء الطلب
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if (!$next_step && !$can_cancel): ?>
                                                <small style="color: #888;">مكتمل</small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="time-log">
                                        <div>الطلب: <?= $order['created_at'] ?></div>
                                        <?php if ($order['processing_at']): ?><div>جاري: <?= $order['processing_at'] ?></div><?php endif; ?>
                                        <?php if ($order['shipped_at']): ?><div>الشحن: <?= $order['shipped_at'] ?></div><?php endif; ?>
                                        <?php if ($order['delivered_at']): ?><div>الاستلام: <?= $order['delivered_at'] ?></div><?php endif; ?>
                                        <?php if ($order['canceled_at']): ?><div>الإلغاء: <?= $order['canceled_at'] ?></div><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>

</html>