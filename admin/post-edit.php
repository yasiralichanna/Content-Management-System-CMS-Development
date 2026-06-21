<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();

$post = null;
$isEdit = false;

if (isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $post = $stmt->fetch();
    $isEdit = true;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $slug = createSlug($_POST['slug'] ?: $title);
    $content = $_POST['content'];
    $excerpt = trim($_POST['excerpt']);
    $meta_title = trim($_POST['meta_title']);
    $meta_description = trim($_POST['meta_description']);
    $category_id = $_POST['category_id'] ?: null;
    $status = $_POST['status'];
    $featured_image = $_POST['featured_image'] ?? '';
    $published_at = ($status === 'published') ? date('Y-m-d H:i:s') : null;

    if ($isEdit) {
        // Save version before updating
        $db->prepare("INSERT INTO post_versions (post_id, title, content, version_note, created_by) VALUES (?, ?, ?, ?, ?)")
           ->execute([$post['id'], $post['title'], $post['content'], 'Auto-saved before edit', $user['id']]);

        $stmt = $db->prepare("UPDATE posts SET title=?, slug=?, content=?, excerpt=?, meta_title=?, meta_description=?, category_id=?, status=?, featured_image=?, published_at=COALESCE(published_at, ?) WHERE id=?");
        $stmt->execute([$title, $slug, $content, $excerpt, $meta_title, $meta_description, $category_id, $status, $featured_image, $published_at, $post['id']]);
        flash('msg', 'Post updated successfully.');
        header('Location: post-edit.php?id=' . $post['id']);
    } else {
        $stmt = $db->prepare("INSERT INTO posts (title, slug, content, excerpt, meta_title, meta_description, category_id, author_id, status, featured_image, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $slug, $content, $excerpt, $meta_title, $meta_description, $category_id, $user['id'], $status, $featured_image, $published_at]);
        $newId = $db->lastInsertId();
        flash('msg', 'Post created successfully.');
        header('Location: post-edit.php?id=' . $newId);
    }
    exit;
}

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$media = $db->query("SELECT * FROM media ORDER BY created_at DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit' : 'New' ?> Post - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.tiny.cloud/1/jdsxb15qu0zbfok6ibe0yflej0e6jkfh74mp5z2k106kc9xq/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="admin-content">
            <div class="admin-header">
                <h1><?= $isEdit ? 'Edit Post' : 'New Post' ?></h1>
                <?php if ($isEdit): ?>
                    <a href="versions.php?post_id=<?= $post['id'] ?>" class="btn">📜 Version History</a>
                <?php endif; ?>
            </div>

            <?php if ($msg = flash('msg')): ?>
                <div class="alert success"><?= e($msg) ?></div>
            <?php endif; ?>

            <form method="POST" class="post-form">
                <div class="form-main">
                    <div class="card">
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="title" value="<?= e($post['title'] ?? '') ?>" required class="input-large">
                        </div>
                        <div class="form-group">
                            <label>Slug (SEO URL)</label>
                            <input type="text" name="slug" value="<?= e($post['slug'] ?? '') ?>" placeholder="auto-generated from title">
                        </div>
                        <div class="form-group">
                            <label>Content</label>
                            <textarea name="content" id="editor"><?= e($post['content'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Excerpt</label>
                            <textarea name="excerpt" rows="3"><?= e($post['excerpt'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="card">
                        <h3>🔍 SEO Settings</h3>
                        <div class="form-group">
                            <label>Meta Title</label>
                            <input type="text" name="meta_title" value="<?= e($post['meta_title'] ?? '') ?>" maxlength="60">
                            <small>Recommended: 50-60 characters</small>
                        </div>
                        <div class="form-group">
                            <label>Meta Description</label>
                            <textarea name="meta_description" rows="2" maxlength="160"><?= e($post['meta_description'] ?? '') ?></textarea>
                            <small>Recommended: 150-160 characters</small>
                        </div>
                    </div>
                </div>

                <div class="form-sidebar">
                    <div class="card">
                        <h3>Publish</h3>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="draft" <?= ($post['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                                <option value="published" <?= ($post['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                                <option value="archived" <?= ($post['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full"><?= $isEdit ? 'Update' : 'Create' ?> Post</button>
                    </div>

                    <div class="card">
                        <h3>Category</h3>
                        <div class="form-group">
                            <select name="category_id">
                                <option value="">-- None --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= ($post['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="card">
                        <h3>Featured Image</h3>
                        <div class="form-group">
                            <input type="text" name="featured_image" id="featured_image" value="<?= e($post['featured_image'] ?? '') ?>" placeholder="Image URL or filename">
                            <?php if (!empty($post['featured_image'])): ?>
                                <img src="../uploads/<?= e($post['featured_image']) ?>" class="preview-img" alt="Preview">
                            <?php endif; ?>
                        </div>
                        <div class="media-picker">
                            <p><small>Recent uploads:</small></p>
                            <?php foreach ($media as $m): ?>
                                <img src="../uploads/<?= e($m['filename']) ?>" class="thumb" onclick="document.getElementById('featured_image').value='<?= e($m['filename']) ?>'" alt="<?= e($m['original_name']) ?>">
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>

    <script>
        tinymce.init({
            selector: '#editor',
            height: 400,
            menubar: true,
            plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount',
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | image link | code | help',
            content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 16px; }'
        });
    </script>
</body>
</html>
