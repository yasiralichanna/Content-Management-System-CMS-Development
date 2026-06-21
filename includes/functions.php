<?php
function createSlug($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}

function truncate($text, $length = 150) {
    return strlen($text) > $length ? substr($text, 0, $length) . '...' : $text;
}

function flash($key, $msg = null) {
    if ($msg) {
        $_SESSION['flash'][$key] = $msg;
    } else {
        $m = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $m;
    }
}

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    return $date ? date('M d, Y', strtotime($date)) : '';
}

function getPosts($db, $status = 'published', $limit = 10, $offset = 0, $categorySlug = null) {
    $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug, u.username as author 
            FROM posts p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN users u ON p.author_id = u.id 
            WHERE p.status = ?";
    $params = [$status];
    if ($categorySlug) {
        $sql .= " AND c.slug = ?";
        $params[] = $categorySlug;
    }
    $limit = (int) $limit;
    $offset = (int) $offset;
    $sql .= " ORDER BY p.published_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
