<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$db = getDB();

// Delete post
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    flash('msg', 'Post deleted.');
    header('Location: posts.php');
    exit;
}

$status = $_GET['status'] ?? '';
$sql = "SELECT p.*, c.name as category_name, u.username as author FROM posts p 
        LEFT JOIN categories c ON p.category_id=c.id LEFT JOIN users u ON p.author_id=u.id";
$params = [];
if ($status) {
    $sql .= " WHERE p.status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY p.updated_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Posts - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="admin-content">
            <div class="admin-header">
                <h1>All Posts</h1>
                <a href="post-edit.php" class="btn btn-primary">+ New Post</a>
            </div>

            <?php if ($msg = flash('msg')): ?>
                <div class="alert success"><?= e($msg) ?></div>
            <?php endif; ?>

            <div class="filter-bar">
                <a href="posts.php" class="btn btn-sm <?= !$status ? 'btn-primary' : '' ?>">All</a>
                <a href="posts.php?status=published" class="btn btn-sm <?= $status==='published' ? 'btn-primary' : '' ?>">Published</a>
                <a href="posts.php?status=draft" class="btn btn-sm <?= $status==='draft' ? 'btn-primary' : '' ?>">Drafts</a>
                <a href="posts.php?status=archived" class="btn btn-sm <?= $status==='archived' ? 'btn-primary' : '' ?>">Archived</a>
            </div>

            <div class="card">
                <table class="data-table">
                    <thead>
                        <tr><th>Title</th><th>Category</th><th>Author</th><th>Status</th><th>Date</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($posts as $p): ?>
                        <tr>
                            <td><a href="post-edit.php?id=<?= $p['id'] ?>"><?= e($p['title']) ?></a></td>
                            <td><?= e($p['category_name'] ?? 'None') ?></td>
                            <td><?= e($p['author']) ?></td>
                            <td><span class="badge badge-<?= $p['status'] ?>"><?= $p['status'] ?></span></td>
                            <td><?= formatDate($p['updated_at']) ?></td>
                            <td>
                                <a href="post-edit.php?id=<?= $p['id'] ?>" class="btn btn-sm">Edit</a>
                                <a href="versions.php?post_id=<?= $p['id'] ?>" class="btn btn-sm">History</a>
                                <a href="posts.php?delete=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this post?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($posts)): ?>
                        <tr><td colspan="6">No posts found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
