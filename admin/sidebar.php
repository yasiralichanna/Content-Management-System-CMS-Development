<nav class="sidebar">
    <div class="sidebar-header">
        <h2>📝 <?= SITE_NAME ?></h2>
    </div>
    <ul class="sidebar-nav">
        <li><a href="index.php">📊 Dashboard</a></li>
        <li><a href="posts.php">📄 Posts</a></li>
        <li><a href="post-edit.php">➕ New Post</a></li>
        <li><a href="categories.php">📁 Categories</a></li>
        <li><a href="media.php">🖼️ Media</a></li>
        <?php if (currentUser()['role'] === 'admin'): ?>
        <li><a href="users.php">👥 Users</a></li>
        <?php endif; ?>
        <li><a href="../index.php" target="_blank">🌐 View Site</a></li>
        <li><a href="index.php?logout=1">🚪 Logout</a></li>
    </ul>
</nav>
