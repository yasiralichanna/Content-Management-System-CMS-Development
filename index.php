<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
session_start();

$db = getDB();
$page = $_GET['page'] ?? 'home';
$slug = $_GET['slug'] ?? '';
$catSlug = $_GET['category'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if ($page === 'post' && $slug): 
        $metaStmt = $db->prepare("SELECT meta_title, meta_description, title, excerpt FROM posts WHERE slug = ? AND status='published'");
        $metaStmt->execute([$slug]);
        $meta = $metaStmt->fetch();
        if ($meta):
    ?>
    <title><?= e($meta['meta_title'] ?: $meta['title']) ?> - <?= SITE_NAME ?></title>
    <meta name="description" content="<?= e($meta['meta_description'] ?: $meta['excerpt']) ?>">
    <?php else: ?>
    <title>Not Found - <?= SITE_NAME ?></title>
    <?php endif; else: ?>
    <title><?= SITE_NAME ?> - Your Content Hub</title>
    <meta name="description" content="Welcome to <?= SITE_NAME ?>, your source for quality content.">
    <?php endif; ?>
</head>
<body>
    <header class="site-header">
        <div class="container">
            <a href="index.php" class="logo"><?= SITE_NAME ?></a>
            <nav>
                <a href="index.php">Home</a>
                <?php
                $navCats = $db->query("SELECT name, slug FROM categories ORDER BY name LIMIT 5")->fetchAll();
                foreach ($navCats as $nc):
                ?>
                <a href="index.php?page=category&category=<?= e($nc['slug']) ?>"><?= e($nc['name']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>

    <main class="container main-content">
    <?php
    if ($page === 'post' && $slug):
        // Single post view
        $stmt = $db->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug, u.username as author 
                              FROM posts p LEFT JOIN categories c ON p.category_id=c.id LEFT JOIN users u ON p.author_id=u.id 
                              WHERE p.slug = ? AND p.status='published'");
        $stmt->execute([$slug]);
        $post = $stmt->fetch();

        if ($post):
    ?>
        <article class="single-post">
            <?php if ($post['featured_image']): ?>
                <img src="uploads/<?= e($post['featured_image']) ?>" alt="<?= e($post['title']) ?>" class="featured-img">
            <?php endif; ?>
            <div class="post-meta">
                <?php if ($post['category_name']): ?>
                    <a href="index.php?page=category&category=<?= e($post['category_slug']) ?>" class="cat-link"><?= e($post['category_name']) ?></a>
                <?php endif; ?>
                <span>By <?= e($post['author']) ?></span>
                <span><?= formatDate($post['published_at']) ?></span>
            </div>
            <h1><?= e($post['title']) ?></h1>
            <div class="post-content"><?= $post['content'] ?></div>
        </article>
    <?php else: ?>
        <div class="not-found"><h1>404 - Post Not Found</h1><p><a href="index.php">← Back to Home</a></p></div>
    <?php endif;

    elseif ($page === 'category' && $catSlug):
        $catInfo = $db->prepare("SELECT * FROM categories WHERE slug = ?");
        $catInfo->execute([$catSlug]);
        $cat = $catInfo->fetch();
    ?>
        <h1 class="page-title">Category: <?= e($cat['name'] ?? 'Unknown') ?></h1>
        <?php if ($cat && $cat['description']): ?>
            <p class="cat-desc"><?= e($cat['description']) ?></p>
        <?php endif; ?>
        <div class="post-grid">
        <?php
        $posts = getPosts($db, 'published', 20, 0, $catSlug);
        foreach ($posts as $p):
        ?>
            <article class="post-card">
                <?php if ($p['featured_image']): ?>
                    <img src="uploads/<?= e($p['featured_image']) ?>" alt="<?= e($p['title']) ?>">
                <?php endif; ?>
                <div class="post-card-body">
                    <span class="cat-tag"><?= e($p['category_name'] ?? '') ?></span>
                    <h2><a href="index.php?page=post&slug=<?= e($p['slug']) ?>"><?= e($p['title']) ?></a></h2>
                    <p><?= e(truncate(strip_tags($p['excerpt'] ?: $p['content']))) ?></p>
                    <small><?= e($p['author']) ?> · <?= formatDate($p['published_at']) ?></small>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (empty($posts)): ?><p>No posts in this category.</p><?php endif; ?>
        </div>
    <?php
    else:
        // Home - all published posts
        $posts = getPosts($db, 'published', 12);
    ?>
        <h1 class="page-title">Latest Posts</h1>
        <div class="post-grid">
        <?php foreach ($posts as $p): ?>
            <article class="post-card">
                <?php if ($p['featured_image']): ?>
                    <img src="uploads/<?= e($p['featured_image']) ?>" alt="<?= e($p['title']) ?>">
                <?php endif; ?>
                <div class="post-card-body">
                    <span class="cat-tag"><?= e($p['category_name'] ?? '') ?></span>
                    <h2><a href="index.php?page=post&slug=<?= e($p['slug']) ?>"><?= e($p['title']) ?></a></h2>
                    <p><?= e(truncate(strip_tags($p['excerpt'] ?: $p['content']))) ?></p>
                    <small><?= e($p['author']) ?> · <?= formatDate($p['published_at']) ?></small>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (empty($posts)): ?><p>No posts published yet.</p><?php endif; ?>
        </div>
    <?php endif; ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
