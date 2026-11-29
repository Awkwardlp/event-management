        </main>
    </div>
</div>

<script>
    window.APP_BASE_URL = <?= json_encode(base_url(), JSON_UNESCAPED_SLASHES) ?>;
    window.CSRF_TOKEN = <?= json_encode(\App\Core\Session::csrfToken()) ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/motion.js')) ?>"></script>
<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $scriptPath): ?>
        <script src="<?= e(base_url($scriptPath)) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
