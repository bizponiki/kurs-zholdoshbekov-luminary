<?php
/**
 * Homepage — Hero + Featured Post + Posts Grid
 */
$searchQuery = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

$posts = get_filtered_posts($searchQuery, $categoryFilter);
$categories = get_all_categories();

$isFiltering = ($searchQuery !== '' || $categoryFilter !== '');

$featured = null;
$gridPosts = [];

if (!$isFiltering && !empty($posts)) {
    $featured = $posts[0];
    $gridPosts = array_slice($posts, 1);
} else {
    $gridPosts = $posts;
}
?>

<main>
    <!-- Hero -->
    <section class="hero">
        <div class="container hero-content">
            <h1>Добро пожаловать в <span class="highlight"><?= SITE_TITLE ?></span></h1>
            <p><?= SITE_DESCRIPTION ?></p>
        </div>
    </section>

    <div class="container">
        <!-- Categories Filter -->
        <div class="categories-filter reveal" style="margin-top: 16px; margin-bottom: 40px; display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
            <span style="font-weight: 500; color: var(--text-secondary);">Категории:</span>
            <a href="index.php<?= $searchQuery ? '?search='.urlencode($searchQuery) : '' ?>" class="tag <?= $categoryFilter === '' ? 'active' : '' ?>" style="text-decoration: none; border: 1px solid var(--border); padding: 6px 16px; border-radius: 20px; color: <?= $categoryFilter === '' ? '#fff' : 'var(--text)' ?>; background: <?= $categoryFilter === '' ? 'var(--primary)' : 'var(--bg-card)' ?>; transition: all var(--transition);">Все</a>
            <?php foreach ($categories as $cat): ?>
                <a href="index.php?category=<?= urlencode($cat) ?><?= $searchQuery ? '&search='.urlencode($searchQuery) : '' ?>" class="tag <?= $categoryFilter === $cat ? 'active' : '' ?>" style="text-decoration: none; border: 1px solid var(--border); padding: 6px 16px; border-radius: 20px; color: <?= $categoryFilter === $cat ? '#fff' : 'var(--text)' ?>; background: <?= $categoryFilter === $cat ? 'var(--primary)' : 'var(--bg-card)' ?>; transition: all var(--transition);">
                    <?= htmlspecialchars($cat) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($isFiltering): ?>
                <a href="index.php" style="margin-left: auto; color: var(--text-muted); font-size: 0.9rem; text-decoration: underline;">Сбросить всё</a>
            <?php endif; ?>
        </div>

        <?php if ($featured): ?>
        <!-- Featured Post -->
        <a href="index.php?page=post&slug=<?= urlencode($featured['slug']) ?>" class="featured-post reveal">
            <?php if (!empty($featured['image'])): ?>
                <div class="post-card-image-wrap">
                    <img src="<?= htmlspecialchars($featured['image']) ?>" alt="<?= htmlspecialchars($featured['title']) ?>" class="featured-post-image">
                </div>
            <?php else: ?>
                <div style="background: linear-gradient(135deg, var(--primary), var(--accent)); min-height: 340px;"></div>
            <?php endif; ?>
            <div class="featured-post-body">
                <span class="featured-label">★ В центре внимания</span>
                <h2><?= htmlspecialchars($featured['title']) ?></h2>
                <p><?= excerpt($featured['content'] ?? '', 200) ?></p>
                <div class="featured-post-meta">
                    <span><?= format_date($featured['date'] ?? date('Y-m-d')) ?></span>
                    <span>·</span>
                    <span><?= reading_time($featured['content'] ?? '') ?> мин. чтения</span>
                    <?php if (!empty($featured['category'])): ?>
                        <span>·</span>
                        <span><?= htmlspecialchars($featured['category']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </a>
        <?php endif; ?>

        <?php if (!empty($gridPosts)): ?>
        <!-- Posts Grid -->
        <div class="section-header reveal">
            <h2><?= $isFiltering ? 'Результаты поиска' : 'Последние посты' ?></h2>
        </div>

        <div class="posts-grid">
            <?php foreach ($gridPosts as $p): ?>
            <a href="index.php?page=post&slug=<?= urlencode($p['slug']) ?>" class="post-card reveal">
                <?php if (!empty($p['image'])): ?>
                    <div class="post-card-image-wrap">
                        <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" class="post-card-image">
                    </div>
                <?php endif; ?>
                <div class="post-card-body">
                    <div class="post-card-meta">
                        <?php if (!empty($p['category'])): ?>
                            <span class="tag"><?= htmlspecialchars($p['category']) ?></span>
                        <?php endif; ?>
                        <span><?= format_date($p['date'] ?? date('Y-m-d')) ?></span>
                    </div>
                    <h3><?= htmlspecialchars($p['title']) ?></h3>
                    <p><?= excerpt($p['content'] ?? '', 120) ?></p>
                    <div class="post-card-footer">
                        <span><?= reading_time($p['content'] ?? '') ?> мин. чтения</span>
                        <span>Читать далее →</span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (empty($posts)): ?>
        <div class="no-posts-msg reveal">
            <?php if ($isFiltering): ?>
                <p>По вашему запросу ничего не найдено. Попробуйте изменить параметры поиска.</p>
            <?php else: ?>
                <p>Пока нет постов. <a href="index.php?page=admin">Создать первый пост →</a></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</main>
