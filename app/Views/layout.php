<?php
// Mise en page du Back Office (comme layout.php de l'atelier) : head + sidebar + header + $content + footer + scripts.
// Chaque page prépare son HTML avec ob_start(), le met dans $content avec ob_get_clean(), définit $title et $currentPage, puis inclut ce fichier.
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/sidebar.php';
?>
    <div class="overlay" id="overlay"></div>
    <main class="main-wrapper">
      <?php require __DIR__ . '/partials/header.php'; ?>
<?= $content ?? '' ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
    </main>
<?php require __DIR__ . '/partials/scripts.php'; ?>
