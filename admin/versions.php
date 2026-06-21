<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();

$post_id = $_GET['post_id'] ?? null;
if (!$post_id) { header('Location: posts.php'); exit; }

// Restore version
if (isset($_GET['restore'])) {
    $stmt = $db->prepare("SELECT * FROM post_versions WHERE id = ? AND post_id = ?");
    $stmt->execute([$_GET['restore'], $post_id]);
    $ver = $stmt->fetch();
    if ($ver) {
        // Save current as new version first
        $current = $db->prepare("SELECT title, content FROM posts WHERE id = ?");
        $current->execute([$post_id]);
        $cur = $current->fetch();
        $db->prepare("INSERT INTO post_versions (post_id, title, content, version_note, created_by) VALUES (?, ?, ?, ?, ?)")
           ->execute([$post_id, $cur['title'], $cur['content'], 'Before restore', $user['id']]);

        // Restore
        $db->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ?")
           ->execute([$ver['title'], $ver['content'], $post_id]);
        flash('msg', 'Version restored successfully.');
        header('Location: post-edit.php?id=' . $post_id);
        exit;
    }
}

$post = $db->prepare("SELECT title FROM posts WHERE id = ?");
$post->execute([$post_id]);
$postData = $post->fetch();

$versions = $db->prepare("SELECT v.*, u.username FROM post_versions v LEFT JOIN users u ON v.created_by=u.id WHERE v.post_id = ? ORDER BY v.created_at DESC");
$versions->execute([$post_id]);
$versions = $versions->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Version History - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="admin-content">
            <div class="admin-header">
                <h1>Version History: <?= e($postData['title']) ?></h1>
                <a href="post-edit.php?id=<?= $post_id ?>" class="btn">← Back to Post</a>
            </div>

            <?php if ($msg = flash('msg')): ?>
                <div class="alert success"><?= e($msg) ?></div>
            <?php endif; ?>

            <?php if (empty($versions)): ?>
                <div class="card"><p>No version history yet. Versions are created automatically when you edit a post.</p></div>
            <?php endif; ?>

            <?php foreach ($versions as $v): ?>
                <div class="card version-card">
                    <div class="version-header">
                        <div>
                            <strong>Version from <?= formatDate($v['created_at']) ?></strong>
                            <small>at <?= date('H:i:s', strtotime($v['created_at'])) ?></small>
                            <span class="badge">by <?= e($v['username']) ?></span>
                            <?php if ($v['version_note']): ?>
                                <em>— <?= e($v['version_note']) ?></em>
                            <?php endif; ?>
                        </div>
                        <a href="versions.php?post_id=<?= $post_id ?>&restore=<?= $v['id'] ?>" class="btn btn-sm btn-primary" onclick="return confirm('Restore this version? Current content will be saved as a new version.')">Restore</a>
                    </div>
                    <details>
                        <summary>View Content</summary>
                        <div class="version-content">
                            <h4><?= e($v['title']) ?></h4>
                            <div class="version-body"><?= $v['content'] ?></div>
                        </div>
                    </details>
                </div>
            <?php endforeach; ?>
        </main>
    </div>
</body>
</html>
