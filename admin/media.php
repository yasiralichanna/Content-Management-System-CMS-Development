<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();

// Upload handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['media_file'])) {
    $file = $_FILES['media_file'];
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];

    if ($file['error'] === UPLOAD_ERR_OK && in_array($file['type'], $allowed)) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('media_') . '.' . $ext;
        $dest = UPLOAD_DIR . $filename;

        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $db->prepare("INSERT INTO media (filename, original_name, mime_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?)")
               ->execute([$filename, $file['name'], $file['type'], $file['size'], $user['id']]);
            flash('msg', 'File uploaded successfully.');
        } else {
            flash('msg', 'Upload failed.');
        }
    } else {
        flash('msg', 'Invalid file type. Allowed: JPG, PNG, GIF, WebP, PDF');
    }
    header('Location: media.php');
    exit;
}

// Delete
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("SELECT filename FROM media WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $m = $stmt->fetch();
    if ($m) {
        @unlink(UPLOAD_DIR . $m['filename']);
        $db->prepare("DELETE FROM media WHERE id = ?")->execute([$_GET['delete']]);
        flash('msg', 'File deleted.');
    }
    header('Location: media.php');
    exit;
}

$media = $db->query("SELECT m.*, u.username as uploader FROM media m LEFT JOIN users u ON m.uploaded_by=u.id ORDER BY m.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Media - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="admin-content">
            <div class="admin-header"><h1>Media Library</h1></div>

            <?php if ($msg = flash('msg')): ?>
                <div class="alert success"><?= e($msg) ?></div>
            <?php endif; ?>

            <div class="card">
                <h3>Upload New File</h3>
                <form method="POST" enctype="multipart/form-data" class="upload-form">
                    <input type="file" name="media_file" accept="image/*,.pdf" required>
                    <button type="submit" class="btn btn-primary">Upload</button>
                </form>
            </div>

            <div class="card">
                <h3>All Media</h3>
                <div class="media-grid">
                    <?php foreach ($media as $m): ?>
                        <div class="media-item">
                            <?php if (str_starts_with($m['mime_type'], 'image/')): ?>
                                <img src="../uploads/<?= e($m['filename']) ?>" alt="<?= e($m['original_name']) ?>">
                            <?php else: ?>
                                <div class="file-icon">📄</div>
                            <?php endif; ?>
                            <div class="media-info">
                                <small title="<?= e($m['original_name']) ?>"><?= e(truncate($m['original_name'], 25)) ?></small>
                                <small><?= round($m['file_size'] / 1024) ?> KB</small>
                                <small>By <?= e($m['uploader']) ?></small>
                                <a href="media.php?delete=<?= $m['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($media)): ?>
                        <p>No media files uploaded yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
