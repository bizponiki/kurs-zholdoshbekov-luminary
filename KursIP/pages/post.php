<?php
/**
 * Single Post View
 */
if (!isset($post)) return;
?>

<main>
    <article>
        <div class="container">
            <div class="post-hero reveal">
                <div class="post-meta">
                    <?php if (!empty($post['category'])): ?>
                        <span class="tag" style="background:rgba(139,92,246,0.12);color:var(--primary);padding:3px 10px;border-radius:20px;font-weight:500;"><?= htmlspecialchars($post['category']) ?></span>
                    <?php endif; ?>
                    <span><?= format_date($post['date'] ?? date('Y-m-d')) ?></span>
                    <span>·</span>
                    <span><?= reading_time($post['content'] ?? '') ?> мин. чтения</span>
                </div>
                <h1><?= htmlspecialchars($post['title']) ?></h1>
            </div>
        </div>

        <?php if (!empty($post['image'])): ?>
            <div class="container" style="text-align:center;">
                <img src="<?= htmlspecialchars($post['image']) ?>" alt="<?= htmlspecialchars($post['title']) ?>" class="post-hero-image reveal">
            </div>
        <?php endif; ?>

        <div class="post-content reveal">
            <?= render_content($post['content'] ?? '') ?>
        </div>

        <?php if (!empty($post['tags'])): ?>
        <div style="max-width:720px;margin:0 auto 40px;padding:0 24px;display:flex;gap:8px;flex-wrap:wrap;">
            <?php foreach (explode(',', $post['tags']) as $tag): ?>
                <span style="background:var(--bg-card);border:1px solid var(--border);padding:4px 14px;border-radius:20px;font-size:0.8rem;color:var(--text-secondary);">#<?= htmlspecialchars(trim($tag)) ?></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="interactions-section reveal">
            <?php
            $likes = $post['likes'] ?? [];
            $likeCount = count($likes);
            $hasLiked = is_logged_in() && in_array($_SESSION['user'], $likes);
            ?>
            <div style="max-width:720px;margin:0 auto 40px;padding:0 24px;display:flex;align-items:center;gap:16px;">
                <form action="index.php?page=post_action&action=like&slug=<?= urlencode($post['slug']) ?>" method="POST" style="margin:0;">
                    <button type="submit" class="like-button <?= $hasLiked ? 'liked' : '' ?>" <?= !is_logged_in() ? 'disabled title="Войдите, чтобы поставить лайк"' : '' ?>>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="<?= $hasLiked ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                        <span><?= $likeCount ?> Лайков</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="comments-section reveal" id="comments">
            <div style="max-width:720px;margin:0 auto 60px;padding:0 24px;">
                <h3>Комментарии (<?= count($post['comments'] ?? []) ?>)</h3>
                
                <div class="comments-list" style="margin-top:24px;">
                    <?php if (!empty($post['comments'])): ?>
                        <?php foreach ($post['comments'] as $comment): ?>
                            <div class="comment-card" style="background:var(--bg-card);padding:16px;border-radius:var(--radius-sm);margin-bottom:16px;border:1px solid var(--border);">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                                    <strong><?= htmlspecialchars($comment['user']) ?></strong>
                                    <span style="font-size:0.8rem;color:var(--text-muted);"><?= format_date($comment['date']) ?></span>
                                </div>
                                <div style="color:var(--text-secondary);font-size:0.95rem;line-height:1.5;">
                                    <?= nl2br(htmlspecialchars($comment['content'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color:var(--text-muted);font-style:italic;">Пока нет комментариев. Станьте первым, кто поделится мыслями!</p>
                    <?php endif; ?>
                </div>

                <div class="comment-form-wrap" style="margin-top:32px;">
                    <?php if (is_logged_in()): ?>
                        <h4>Оставить комментарий</h4>
                        <form action="index.php?page=post_action&action=comment&slug=<?= urlencode($post['slug']) ?>" method="POST" style="margin-top:16px;">
                            <textarea name="content" class="form-control" rows="4" required placeholder="Напишите ваш комментарий здесь..." style="width:100%;resize:vertical;margin-bottom:12px;"></textarea>
                            <button type="submit" class="btn btn-primary">Отправить комментарий</button>
                        </form>
                    <?php else: ?>
                        <div style="background:var(--bg-card);padding:24px;border-radius:var(--radius-sm);text-align:center;border:1px solid var(--border);">
                            <p style="margin-bottom:12px;color:var(--text-secondary);">Войдите или зарегистрируйтесь, чтобы присоединиться к обсуждению.</p>
                            <a href="index.php?page=login" class="btn btn-primary btn-sm">Войти</a>
                            <a href="index.php?page=register" class="btn btn-secondary btn-sm">Регистрация</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="post-nav reveal">
            <a href="index.php">← Назад ко всем постам</a>
        </div>
    </article>
</main>
