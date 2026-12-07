    </main>
  </div>
</div>
<div class="toast-container position-fixed top-0 end-0 p-3" id="toasts"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= asset('assets/js/app.js') ?>"></script>
<?php if (!empty($pageJs)): ?><script src="<?= asset('assets/js/pages/' . basename($pageJs) . '.js') ?>"></script><?php endif; ?>
</body>
</html>
