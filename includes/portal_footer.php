</main>
<footer class="pfoot">&copy; <?= date('Y') ?> <?= e(setting('district_name', 'Water District')) ?> · <?= e(setting('district_contact', '')) ?></footer>
<div class="toast-container position-fixed top-0 end-0 p-3" id="toasts"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= asset('assets/js/app.js') ?>"></script>
<script src="<?= asset('assets/js/pages/portal.js') ?>"></script>
</body>
</html>
