<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$db = getDB();

// Add/Edit category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = createSlug($_POST['slug'] ?: $name);
    $description = trim($_POST['description']);

    if (isset($_POST['edit_id']) && $_POST['edit_id']) {
        $db->prepare("UPDATE categories SET name=?, slug=?, description=? WHERE id=?")->execute([$name, $slug, $description, $_POST['edit_id']]);
        flash('msg', 'Category updated.');
    } else {
        $db->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)")->execute([$name, $slug, $description]);
        flash('msg', 'Category created.');
    }
    header('Location: categories.php');
    exit;
}

// Delete
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM categories WHERE id = ? AND slug != 'uncategorized'")->execute([$_GET['delete']]);
    flash('msg', 'Category deleted.');
    header('Location: categories.php');
    exit;
}

$categories = $db->query("SELECT c.*, COUNT(p.id) as post_count FROM categories c LEFT JOIN posts p ON c.id=p.category_id GROUP BY c.id ORDER BY c.name")->fetchAll();
$editCat = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editCat = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="admin-content">
            <div class="admin-header"><h1>Categories</h1></div>

            <?php if ($msg = flash('msg')): ?>
                <div class="alert success"><?= e($msg) ?></div>
            <?php endif; ?>

            <div class="two-col">
                <div class="card">
                    <h3><?= $editCat ? 'Edit' : 'Add New' ?> Category</h3>
                    <form method="POST">
                        <?php if ($editCat): ?>
                            <input type="hidden" name="edit_id" value="<?= $editCat['id'] ?>">
                        <?php endif; ?>
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" value="<?= e($editCat['name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Slug</label>
                            <input type="text" name="slug" value="<?= e($editCat['slug'] ?? '') ?>" placeholder="auto-generated">
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="3"><?= e($editCat['description'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary"><?= $editCat ? 'Update' : 'Add' ?> Category</button>
                        <?php if ($editCat): ?>
                            <a href="categories.php" class="btn">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="card">
                    <h3>All Categories</h3>
                    <table class="data-table">
                        <thead><tr><th>Name</th><th>Slug</th><th>Posts</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($categories as $c): ?>
                            <tr>
                                <td><?= e($c['name']) ?></td>
                                <td><?= e($c['slug']) ?></td>
                                <td><?= $c['post_count'] ?></td>
                                <td>
                                    <a href="categories.php?edit=<?= $c['id'] ?>" class="btn btn-sm">Edit</a>
                                    <?php if ($c['slug'] !== 'uncategorized'): ?>
                                    <a href="categories.php?delete=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
