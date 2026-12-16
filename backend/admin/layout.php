<?php
/**
 * layout.php — gemeinsames HTML-Gerüst für Admin-Seiten.
 *
 * Verwendung:
 *   $PAGE_TITLE = 'Übersicht';
 *   $ACTIVE = 'overview';
 *   include __DIR__ . '/layout.php';
 *   // ... Inhalt ...
 *   include __DIR__ . '/layout_end.php';
 */

declare(strict_types=1);

$PAGE_TITLE = $PAGE_TITLE ?? 'Verwaltung';
$ACTIVE     = $ACTIVE ?? '';
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= pu_e($PAGE_TITLE) ?> – Premium Umzüge Verwaltung</title>
  <link rel="stylesheet" href="admin.css.php">
</head>
<body>
  <header class="top">
    <div class="wrap top-inner">
      <a href="index.php" class="top-brand">Premium Umzüge<span>Anfragen-Verwaltung</span></a>
      <nav>
        <a href="index.php"<?= $ACTIVE === 'overview' ? ' style="color:#fff;font-weight:600;"' : '' ?>>Übersicht</a>
        <a href="../../index.html" target="_blank" rel="noopener">Website</a>
        <a href="logout.php">Abmelden</a>
      </nav>
    </div>
  </header>
  <main class="wrap">
