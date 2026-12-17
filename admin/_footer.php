        </div>
        <footer class="admin-footer"><span>© <?= date('Y') ?> FoodieAI · Admin Console</span><span>Made for smarter food experiences <i class="bi bi-heart-fill"></i></span></footer>
    </main>
</div>
<div class="admin-sidebar-overlay" data-sidebar-close></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('admin/assets/admin.js')) ?>"></script>
<?php if (!empty($extraScripts)): ?><?= $extraScripts ?><?php endif; ?>
</body>
</html>
