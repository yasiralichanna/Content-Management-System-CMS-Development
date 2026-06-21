<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

if (isset($_GET['logout'])) { logout(); }

$db = getDB();
$user = currentUser();

$postCount = $db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$pubCount = $db->query("SELECT COUNT(*) FROM posts WHERE status='published'")->fetchColumn();
$catCount = $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$mediaCount = $db->query("SELECT COUNT(*) FROM media")->fetchColumn();
$userCount = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();

$recentPosts = $db->query("SELECT p.*, u.username as author FROM posts p LEFT JOIN users u ON p.author_id=u.id ORDER BY p.updated_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="admin-content">
            <div class="admin-header">
                <h1>Dashboard</h1>
                <span>Welcome, <?= e($user['username']) ?> (<?= e($user['role']) ?>)</span>
            </div>

            <div class="stats-grid">
                <div class="stat-card"><h3><?= $postCount ?></h3><p>Total Posts</p></div>
                <div class="stat-card"><h3><?= $pubCount ?></h3><p>Published</p></div>
                <div class="stat-card"><h3><?= $catCount ?></h3><p>Categories</p></div>
                <div class="stat-card"><h3><?= $mediaCount ?></h3><p>Media Files</p></div>
                <?php if ($user['role'] === 'admin'): ?>
                <div class="stat-card"><h3><?= $userCount ?></h3><p>Users</p></div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Recent Posts</h2>
                <table class="data-table">
                    <thead>
                        <tr><th>Title</th><th>Author</th><th>Status</th><th>Updated</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentPosts as $p): ?>
                        <tr>
                            <td><?= e($p['title']) ?></td>
                            <td><?= e($p['author']) ?></td>
                            <td><span class="badge badge-<?= $p['status'] ?>"><?= $p['status'] ?></span></td>
                            <td><?= formatDate($p['updated_at']) ?></td>
                            <td><a href="post-edit.php?id=<?= $p['id'] ?>" class="btn btn-sm">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentPosts)): ?>
                        <tr><td colspan="5">No posts yet. <a href="post-edit.php">Create one!</a></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
