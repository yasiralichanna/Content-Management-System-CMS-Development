<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

// Add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)")
           ->execute([$_POST['username'], $_POST['email'], $hash, $_POST['role']]);
        flash('msg', 'User created.');
    } elseif ($_POST['action'] === 'edit') {
        $sql = "UPDATE users SET username=?, email=?, role=? WHERE id=?";
        $params = [$_POST['username'], $_POST['email'], $_POST['role'], $_POST['user_id']];
        if (!empty($_POST['password'])) {
            $sql = "UPDATE users SET username=?, email=?, role=?, password=? WHERE id=?";
            $params = [$_POST['username'], $_POST['email'], $_POST['role'], password_hash($_POST['password'], PASSWORD_DEFAULT), $_POST['user_id']];
        }
        $db->prepare($sql)->execute($params);
        flash('msg', 'User updated.');
    }
    header('Location: users.php');
    exit;
}

// Delete
if (isset($_GET['delete']) && $_GET['delete'] != $_SESSION['user_id']) {
    $db->prepare("DELETE FROM users WHERE id = ?")->execute([$_GET['delete']]);
    flash('msg', 'User deleted.');
    header('Location: users.php');
    exit;
}

$users = $db->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
$editUser = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editUser = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="admin-content">
            <div class="admin-header"><h1>User Management</h1></div>

            <?php if ($msg = flash('msg')): ?>
                <div class="alert success"><?= e($msg) ?></div>
            <?php endif; ?>

            <div class="two-col">
                <div class="card">
                    <h3><?= $editUser ? 'Edit' : 'Add New' ?> User</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="<?= $editUser ? 'edit' : 'add' ?>">
                        <?php if ($editUser): ?>
                            <input type="hidden" name="user_id" value="<?= $editUser['id'] ?>">
                        <?php endif; ?>
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" value="<?= e($editUser['username'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?= e($editUser['email'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Password <?= $editUser ? '(leave blank to keep)' : '' ?></label>
                            <input type="password" name="password" <?= !$editUser ? 'required' : '' ?>>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role">
                                <option value="editor" <?= ($editUser['role'] ?? '') === 'editor' ? 'selected' : '' ?>>Editor</option>
                                <option value="admin" <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary"><?= $editUser ? 'Update' : 'Add' ?> User</button>
                        <?php if ($editUser): ?><a href="users.php" class="btn">Cancel</a><?php endif; ?>
                    </form>
                </div>

                <div class="card">
                    <h3>All Users</h3>
                    <table class="data-table">
                        <thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= e($u['username']) ?></td>
                                <td><?= e($u['email']) ?></td>
                                <td><span class="badge badge-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
                                <td><?= formatDate($u['created_at']) ?></td>
                                <td>
                                    <a href="users.php?edit=<?= $u['id'] ?>" class="btn btn-sm">Edit</a>
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <a href="users.php?delete=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a>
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
