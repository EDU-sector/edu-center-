<?php
require_once __DIR__ . '/../app/bootstrap.php';

/**
 * @param array{home?:bool,body_class?:string} $options
 *   home = true on the landing page: section links become plain "#anchors" so the
 *   browser scrolls smoothly in-page instead of reloading "/index.php#...".
 */
function renderHeader(string $title = 'EduTricity', array $options = []): void
{
    $base = !empty($options['home']) ? '' : '/index.php';
    $bodyClass = isset($options['body_class']) ? ' class="' . e($options['body_class']) . '"' : '';
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title); ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="/assets/css/style.css">
        <script>try{var t=localStorage.getItem('edutricity-theme');if(t==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}</script>
    </head>
    <body<?= $bodyClass; ?>>
        <header class="topbar">
            <div class="topbar-inner">
                <div class="brand-wrap">
                    <span class="brand-mark">EDU</span>
                    <a class="brand" href="/index.php">EduTricity</a>
                </div>

                <form class="search" method="get" action="/index.php" role="search">
                    <label class="sr-only" for="q">Search institutions</label>
                    <input id="q" type="search" name="q" maxlength="100" value="<?= e($_GET['q'] ?? ''); ?>" placeholder="Search schools, colleges, courses...">
                    <button type="submit">Search</button>
                </form>

                <nav class="topnav" aria-label="Main navigation">
                    <a href="<?= $base; ?>#compare" data-scroll>Compare</a>
                    <a href="<?= $base; ?>#institutions" data-scroll>Institutions</a>
                    <a href="<?= $base; ?>#faqs" data-scroll>FAQs</a>
                    <a href="<?= $base; ?>#suggest" data-scroll>Suggest</a>
                    <a href="/about.php">About</a>
                </nav>

                <div class="header-actions">
                    <button class="theme-toggle" type="button" aria-label="Toggle dark mode">
                        <span class="theme-toggle-icon">🌙</span>
                    </button>
                    <?php if (isAdmin()): ?>
                        <a class="ghost-btn" href="/admin/index.php">Admin</a>
                        <form method="post" action="/logout.php" class="inline-form">
                            <?= csrfField(); ?>
                            <button type="submit" class="ghost-btn">Sign out</button>
                        </form>
                    <?php elseif (isUser()): ?>
                        <span class="user-chip" title="Signed in"><?= e(clip(currentUserName(), 18)); ?></span>
                        <form method="post" action="/logout.php" class="inline-form">
                            <?= csrfField(); ?>
                            <button type="submit" class="ghost-btn">Sign out</button>
                        </form>
                    <?php else: ?>
                        <a class="ghost-btn" href="/login.php">Sign in</a>
                        <a class="primary-btn small" href="/register.php">Sign up</a>
                    <?php endif; ?>
                </div>
            </div>
        </header>
        <script src="/assets/js/app.js" defer></script>
    <?php
}
