<?php
// Mise en page du Front Office : head + spinner + navbar + $content + footer + scripts.
// Variables : $title, $currentPage, $content, $extraScripts (facultatif).
require __DIR__ . '/includes/top.php';
?>
<?= $content ?? '' ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
