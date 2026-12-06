<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-brand">
            <img src="<?= htmlspecialchars($path_img_logo) ?>" alt="<?= htmlspecialchars(SITE_NAME) ?>">
            <h3><?= htmlspecialchars(SITE_NAME) ?></h3>
            <p>نسعد بتواصلكم واستفساراتكم في أي وقت</p>
        </div>

        <div class="footer-actions">
            <a href="https://wa.me/<?= htmlspecialchars(WHATSAPP) ?>" target="_blank" class="social-btn btn-wa">
                تواصل معنا واتساب
            </a>
            <a href="<?= htmlspecialchars(FACEBOOK) ?>" target="_blank" class="social-btn btn-fb">
                انضم لجروب الفيسبوك
            </a>
        </div>
    </div>
    <div class="footer-bottom">
        جميع الحقوق محفوظة &copy; <?= date('Y') ?> <?= htmlspecialchars(SITE_NAME) ?>
    </div>
</footer>