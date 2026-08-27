<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$pdo = getDB();
$message = '';

// Delete Action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM books WHERE id = :id");
    if ($stmt->execute(['id' => (int)$_GET['delete']])) {
        $message = '<div style="background:#EAF6ED; color:#1F6E3B; padding:12px; border-radius:6px; margin-bottom:20px;">বই সফলভাবে মুছে ফেলা হয়েছে।</div>';
    }
}

// Add/Update Action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = '<div style="background:#FDE8E8; color:#B91C1C; padding:12px; border-radius:6px; margin-bottom:20px;">নিরাপত্তা যাচাই ব্যর্থ হয়েছে!</div>';
    } else {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title = sanitizeInput($_POST['title_bn'] ?? '');
        $author_id = (int)($_POST['author_id'] ?? 1);
        $category_id = (int)($_POST['category_id'] ?? 1);
        $genre_tag = sanitizeInput($_POST['genre_tag_bn'] ?? 'উপন্যাস');
        $is_audiobook = isset($_POST['is_audiobook']) ? 1 : 0;
        $audio_duration = sanitizeInput($_POST['audio_duration_bn'] ?? '৪৫ মি.');
        $is_new_release = isset($_POST['is_new_release']) ? 1 : 0;

        // Auto Generate 2D Cover Theme Color from palette
        $palette = ['#2B3D4F', '#4A2E2B', '#1F3F35', '#4A3B32', '#34253A', '#1E3A4C', '#8C3820', '#1A2930'];
        $theme_color = !empty($_POST['theme_color']) ? sanitizeInput($_POST['theme_color']) : $palette[abs(crc32($title)) % count($palette)];

        if ($id > 0) {
            $sql = "UPDATE books SET title_bn = :title, author_id = :author_id, category_id = :category_id, genre_tag_bn = :genre, theme_color = :color, is_audiobook = :is_audio, audio_duration_bn = :audio_dur, is_new_release = :is_new WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'title' => $title, 'author_id' => $author_id, 'category_id' => $category_id,
                'genre' => $genre_tag, 'color' => $theme_color, 'is_audio' => $is_audiobook,
                'audio_dur' => $audio_duration, 'is_new' => $is_new_release, 'id' => $id
            ]);
            $message = '<div style="background:#EAF6ED; color:#1F6E3B; padding:12px; border-radius:6px; margin-bottom:20px;">বই সফলভাবে আপডেট করা হয়েছে।</div>';
        } else {
            $sql = "INSERT INTO books (title_bn, author_id, category_id, genre_tag_bn, theme_color, is_audiobook, audio_duration_bn, is_new_release) 
                    VALUES (:title, :author_id, :category_id, :genre, :color, :is_audio, :audio_dur, :is_new)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'title' => $title, 'author_id' => $author_id, 'category_id' => $category_id,
                'genre' => $genre_tag, 'color' => $theme_color, 'is_audio' => $is_audiobook,
                'audio_dur' => $audio_duration, 'is_new' => $is_new_release
            ]);
            $message = '<div style="background:#EAF6ED; color:#1F6E3B; padding:12px; border-radius:6px; margin-bottom:20px;">নতুন বই যুক্ত হয়েছে (স্বয়ংক্রিয় ২D কভার আর্ট তৈরি সম্পন্ন)।</div>';
        }
    }
}

$categories = $pdo->query("SELECT id, name_bn FROM categories ORDER BY name_bn ASC")->fetchAll();
$authors = $pdo->query("SELECT id, name_bn FROM authors ORDER BY name_bn ASC")->fetchAll();
$books = $pdo->query("SELECT b.*, a.name_bn as author_name FROM books b JOIN authors a ON b.author_id = a.id ORDER BY b.id DESC")->fetchAll();

$page_title = "বই পরিচালনা | JUFbook Admin";
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title><?= $page_title ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body style="background:#F8F5EE; padding:30px;">
    <div class="container" style="background:#FFF; padding:30px; border-radius:16px; border:1px solid #ECE5D8;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h2 class="page-section-title" style="margin:0;">বই পরিচালনা</h2>
            <a href="index.php" style="color:var(--accent-rust); text-decoration:none; font-weight:600;">← ড্যাশবোর্ডে ফিরুন</a>
        </div>

        <?= $message ?>

        <div style="display:flex; gap:30px; flex-wrap:wrap;">
            <!-- Form -->
            <form method="POST" style="flex:1; min-width:300px; background:#FAF7F2; padding:20px; border-radius:12px; border:1px solid #E2D8C7;">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="id" value="0">

                <div style="margin-bottom:12px;">
                    <label style="font-weight:600; font-size:13px;">বইয়ের শিরোনাম (বাংলা)</label>
                    <input type="text" name="title_bn" required style="width:100%; padding:10px; border-radius:6px; border:1px solid #CCC; margin-top:4px;">
                </div>

                <div style="margin-bottom:12px;">
                    <label style="font-weight:600; font-size:13px;">লেখক</label>
                    <select name="author_id" required style="width:100%; padding:10px; border-radius:6px; border:1px solid #CCC; margin-top:4px;">
                        <?php foreach($authors as $a): ?>
                            <option value="<?= $a['id'] ?>"><?= sanitizeOutput($a['name_bn']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom:12px;">
                    <label style="font-weight:600; font-size:13px;">ক্যাটাগরি</label>
                    <select name="category_id" required style="width:100%; padding:10px; border-radius:6px; border:1px solid #CCC; margin-top:4px;">
                        <?php foreach($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= sanitizeOutput($c['name_bn']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom:12px;">
                    <label style="font-weight:600; font-size:13px;">জনরা ট্যাগ</label>
                    <input type="text" name="genre_tag_bn" value="উপন্যাস" style="width:100%; padding:10px; border-radius:6px; border:1px solid #CCC; margin-top:4px;">
                </div>

                <div style="margin-bottom:12px;">
                    <label style="font-weight:600; font-size:13px;">কভার থিম কালার (খালি রাখলে স্বয়ংক্রিয়ভাবে তৈরি হবে)</label>
                    <input type="color" name="theme_color" value="#2B3D4F" style="width:100%; height:40px; border:none; margin-top:4px;">
                </div>

                <div style="margin-bottom:16px; display:flex; gap:16px;">
                    <label><input type="checkbox" name="is_audiobook" value="1"> অডিওবুক</label>
                    <label><input type="checkbox" name="is_new_release" value="1"> নতুন প্রকাশনা</label>
                </div>

                <button type="submit" class="btn-hero-cinematic-primary" style="width:100%; border:none; cursor:pointer;">সংরক্ষণ করুন</button>
            </form>

            <!-- Table -->
            <div style="flex:2; min-width:400px; overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; font-size:14px;">
                    <thead>
                        <tr style="border-bottom:2px solid #ECE5D8; text-align:left;">
                            <th style="padding:10px;">প্রচ্ছদ কালার</th>
                            <th style="padding:10px;">বইয়ের নাম</th>
                            <th style="padding:10px;">লেখক</th>
                            <th style="padding:10px;">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($books as $b): ?>
                        <tr style="border-bottom:1px solid #ECE5D8;">
                            <td style="padding:10px;">
                                <div style="width:24px; height:24px; border-radius:4px; background:<?= htmlspecialchars($b['theme_color'], ENT_QUOTES, 'UTF-8') ?>;"></div>
                            </td>
                            <td style="padding:10px; font-weight:600;"><?= sanitizeOutput($b['title_bn']) ?></td>
                            <td style="padding:10px;"><?= sanitizeOutput($b['author_name']) ?></td>
                            <td style="padding:10px;">
                                <a href="chapters.php?book_id=<?= $b['id'] ?>" style="color:#0077B6; font-weight:600; margin-right:10px;">অধ্যায়</a>
                                <a href="?delete=<?= $b['id'] ?>" onclick="return confirm('বইটি মুছে ফেলতে চান?');" style="color:#B91C1C;">মুছুন</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>