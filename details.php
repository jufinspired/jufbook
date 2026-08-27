<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($book_id <= 0) {
    header("Location: index.php");
    exit;
}

// বই ভিউ ট্র্যাকিং
if (function_exists('incrementBookView')) {
    incrementBookView($pdo, $book_id);
}

$stmt = $pdo->prepare("
    SELECT b.*, a.name_bn AS author_name, c.name_bn AS category_name 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    LEFT JOIN categories c ON b.category_id = c.id 
    WHERE b.id = :id LIMIT 1
");
$stmt->execute(['id' => $book_id]);
$book = $stmt->fetch();

if (!$book) {
    header("Location: index.php");
    exit;
}

// ইউজার রিভিউ সাবমিশন প্রসেস
$rev_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $rev_msg = 'নিরাপত্তা টোকেন যাচাই ব্যর্থ হয়েছে!';
    } else {
        $u_name = sanitizeInput($_POST['reviewer_name'] ?? 'পাঠক');
        $u_rev  = sanitizeInput($_POST['review_text'] ?? '');
        $u_loc  = sanitizeInput($_POST['reviewer_location'] ?? 'বাংলাদেশ/ভারত');

        if (!empty($u_rev)) {
            try {
                $revStmt = $pdo->prepare("INSERT INTO testimonials (user_name_bn, user_location_bn, review_bn, is_active) VALUES (?, ?, ?, 1)");
                $revStmt->execute([$u_name, $u_loc, $u_rev]);
                $rev_msg = 'ধন্যবাদ! আপনার পাঠ প্রতিক্রিয়া সফলভাবে যুক্ত হয়েছে।';
            } catch (Throwable $e) {
                $rev_msg = 'প্রতিক্রিয়া সংরক্ষণে সমস্যা হয়েছে!';
            }
        }
    }
}

$chap_stmt = $pdo->prepare("SELECT id, chapter_title_bn, chapter_number FROM chapters WHERE book_id = :bid ORDER BY chapter_number ASC");
$chap_stmt->execute(['bid' => $book['id']]);
$chapters = $chap_stmt->fetchAll();

$csrf_token = generateCSRFToken();
$page_title = sanitizeOutput($book['title_bn']) . " — " . sanitizeOutput($book['author_name']) . " | JUFbook";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="margin-top: 40px; margin-bottom: 70px;">
    <div style="display: flex; flex-wrap: wrap; gap: 45px; background: #FFFFFF; padding: 40px; border-radius: 24px; border: 1px solid #ECE5D8;">
        
        <!-- 2D Cover Rendering -->
        <div style="flex: 0 0 240px; max-width: 260px;">
            <?= GraphicEngine::renderBookCover($book['title_bn'], $book['author_name'], $book['genre_tag_bn'] ?? 'উপন্যাস', $book['theme_color']); ?>
        </div>
        
        <!-- Info -->
        <div style="flex: 1; min-width: 300px;">
            <div class="section-overline-label">— <?= sanitizeOutput($book['genre_tag_bn'] ?? 'উপন্যাস'); ?> —</div>
            <h1 class="page-section-title" style="margin: 4px 0 6px;"><?= sanitizeOutput($book['title_bn']); ?></h1>
            <h3 style="font-family: var(--font-ui-system); font-weight: 500; color: var(--text-muted); font-size: 18px; margin-bottom: 18px;">লেখক: <?= sanitizeOutput($book['author_name']); ?></h3>
            
            <p style="font-size: 14.5px; color: #555; line-height: 1.7; margin-bottom: 20px;">
                <?= sanitizeOutput($book['short_desc_bn'] ?? 'বাঙালির অমর সাহিত্য সম্ভারের এক কালজয়ী সৃষ্টি। ক্লাসিক সাহিত্য পাঠের প্রিমিয়াম ডিজিটাল অভিজ্ঞতা উপভোগ করুন।'); ?>
            </p>

            <div style="margin-bottom: 24px; display: flex; gap: 10px; align-items: center;">
                <?php if (!empty($book['is_audiobook'])): ?>
                    <span style="background: #0077B6; color: #fff; padding: 4px 14px; border-radius: 999px; font-size: 12px; font-weight: 600;">🔊 অডিওবুক (<?= sanitizeOutput($book['audio_duration_bn'] ?? '৪৫ মি.'); ?>)</span>
                <?php endif; ?>
                <span style="color: #777; font-size: 13px;">👁️ মোট পাঠ: <?= to_bengali_number((int)($book['views_count'] ?? 0)); ?> বার</span>
            </div>

            <?php if (!empty($chapters)): ?>
                <a href="read.php?book_id=<?= (int)$book['id']; ?>&chapter_id=<?= (int)$chapters[0]['id']; ?>" class="btn-hero-cinematic-primary" style="display: inline-block; padding: 12px 34px;">পড়া শুরু করুন</a>
            <?php else: ?>
                <button class="btn-hero-cinematic-secondary" disabled style="opacity:0.6; cursor:not-allowed;">শীঘ্রই আসছে</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Chapter Accordion -->
    <div style="margin-top: 50px; max-width: 850px; margin-left: auto; margin-right: auto;">
        <h2 class="page-section-title" style="text-align: center; margin-bottom: 24px;">সূচিপত্র</h2>
        <div style="background: #FFFFFF; border-radius: 16px; border: 1px solid #ECE5D8; overflow: hidden; margin-bottom: 45px;">
            <ul style="list-style: none; padding: 0; margin: 0;">
                <?php if (empty($chapters)): ?>
                    <li style="padding: 20px; text-align: center; color: #777;">কোনো অধ্যায় এখনো যুক্ত করা হয়নি।</li>
                <?php else: ?>
                    <?php foreach ($chapters as $idx => $chap): ?>
                        <li style="border-bottom: 1px solid #ECE5D8;">
                            <a href="read.php?book_id=<?= (int)$book['id']; ?>&chapter_id=<?= (int)$chap['id']; ?>" style="display: flex; justify-content: space-between; padding: 16px 24px; color: #1C1917; text-decoration: none; font-weight: 500;">
                                <span><strong style="color: var(--accent-rust); margin-right: 8px;">পর্ব <?= to_bengali_number($chap['chapter_number'] ?? ($idx + 1)); ?>:</strong> <?= sanitizeOutput($chap['chapter_title_bn']); ?></span>
                                <span style="color: var(--accent-rust);">পড়ুন →</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Reader Review Form -->
        <div style="background: #FFFFFF; border-radius: 16px; border: 1px solid #ECE5D8; padding: 30px;">
            <h3 style="font-family: var(--font-heading); font-size: 20px; margin-bottom: 15px;">পাঠকের প্রতিক্রিয়া ও মতামত লিখুন</h3>
            <?php if ($rev_msg): ?>
                <div style="background: #EBF8F2; color: #10B981; padding: 10px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; margin-bottom: 15px;"><?= $rev_msg; ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 14px;">
                    <input type="text" name="reviewer_name" placeholder="আপনার নাম..." required style="padding: 10px 14px; border: 1px solid #ECE5D8; border-radius: 8px; outline: none; font-family: var(--font-ui-system);">
                    <input type="text" name="reviewer_location" placeholder="ঠিকানা/শহর..." style="padding: 10px 14px; border: 1px solid #ECE5D8; border-radius: 8px; outline: none; font-family: var(--font-ui-system);">
                </div>
                <textarea name="review_text" rows="3" placeholder="বইটি সম্পর্কে আপনার অভিমত প্রকাশ করুন..." required style="width: 100%; padding: 12px 14px; border: 1px solid #ECE5D8; border-radius: 8px; outline: none; font-family: var(--font-ui-system); box-sizing: border-box; margin-bottom: 14px;"></textarea>
                <button type="submit" name="submit_review" value="1" class="btn-hero-cinematic-primary" style="border: none; cursor: pointer;">মতামত প্রকাশ করুন</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>