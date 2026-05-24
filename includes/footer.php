<?php
require_once __DIR__ . '/chat_bubble.php';
/**
 * includes/footer.php
 * Cierra container-fluid y main-content, carga Bootstrap JS y dashboard.js.
 * Incluir siempre al final de cada página antes de cerrar el archivo.
 */
$basePath = $basePath ?? '';
?>
    </div><!-- /container-fluid -->
</div><!-- /main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $basePath ?>assets/js/dashboard.js"></script>
<?php if (isset($extraJs)) echo $extraJs; ?>
</body>
</html>