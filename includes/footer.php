<?php
declare(strict_types=1);

$assetRoot = $assetRoot ?? '';
$pageScripts = $pageScripts ?? [];
?>
        </main>
    </div>
    <div id="sidebar-backdrop" class="sidebar-backdrop" hidden></div>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <script src="<?= htmlspecialchars($assetRoot . 'assets/js/app.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="<?= htmlspecialchars($assetRoot . 'assets/js/auth.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php foreach ($pageScripts as $script): ?>
        <script src="<?= htmlspecialchars($script, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
