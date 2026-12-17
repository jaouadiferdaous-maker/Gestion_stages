<?php
/**
 * footer.php — pied de page commun, à inclure après includes/header.php.
 * Ferme le <main> ouvert par header.php, puis </body> et </html>.
 * Aucune ressource externe : seul le script local assets/js/script.js.
 */
require_once __DIR__ . '/config.php';
?>
</main>

<footer class="footer gs-footer">
    <p>&copy; <?= date('Y') ?> — Gestion des Stages</p>
</footer>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
