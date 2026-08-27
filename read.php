<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();

$book_id = isset($_GET['book']) ? (int)$_GET['book'] : (isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0);
$chapter_id = isset($_GET['chapter']) ? (int)$_GET['chapter'] : (isset($_GET['chapter_id']) ? (int)$_GET['chapter_id'] : 0);

if ($book_id <= 0 || $chapter_id <= 0) {
    header("Location: index.php");
    exit;
}

// ট্র্যাকিং
if (function_exists('incrementBookView')) {
    incrementBookView($pdo, $book_id);
}

// Fetch current chapter and book details
$query = "SELECT c.*, b.title_bn as book_title, b.is_audiobook, b.genre_tag_bn, b.theme_color 
          FROM chapters c 
          JOIN books b ON c.book_id = b.id 
          WHERE c.id = :chapter_id AND c.book_id = :book_id LIMIT 1";
$stmt = $pdo->prepare($query);
$stmt->execute([':chapter_id' => $chapter_id, ':book_id' => $book_id]);
$chapter = $stmt->fetch();

if (!$chapter) {
    header("Location: details.php?id=" . $book_id);
    exit;
}

// Fetch Next and Previous Chapters
$nav_query = "SELECT id, chapter_number FROM chapters WHERE book_id = :book_id ORDER BY chapter_number ASC";
$nav_stmt = $pdo->prepare($nav_query);
$nav_stmt->execute([':book_id' => $book_id]);
$all_chapters = $nav_stmt->fetchAll();

$prev_chapter_id = null;
$next_chapter_id = null;

for ($i = 0; $i < count($all_chapters); $i++) {
    if ($all_chapters[$i]['id'] == $chapter_id) {
        if ($i > 0) $prev_chapter_id = $all_chapters[$i - 1]['id'];
        if ($i < count($all_chapters) - 1) $next_chapter_id = $all_chapters[$i + 1]['id'];
        break;
    }
}

$page_title = sanitizeOutput($chapter['chapter_title_bn'] ?? 'অধ্যায়') . " — " . sanitizeOutput($chapter['book_title']);
require_once __DIR__ . '/includes/header.php'; 
?>

<!-- Zen Reading Wrapper -->
<div style="max-width: 800px; margin: 40px auto 90px auto; padding: 0 20px;">
    
    <!-- Header Controls -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 1px solid #ECE5D8; padding-bottom: 15px;">
        <a href="details.php?id=<?= $book_id ?>" style="color: var(--accent-rust); text-decoration: none; font-weight: 600; font-size: 14px;">← সূচিপত্রে ফিরে যান</a>
        
        <!-- Interactive Font Size Changer -->
        <div style="display: flex; gap: 8px;">
            <button onclick="changeFontSize(-1)" style="padding: 4px 10px; border: 1px solid #ECE5D8; background: #FFF; border-radius: 6px; cursor: pointer; font-weight: 700;">A-</button>
            <button onclick="changeFontSize(1)" style="padding: 4px 10px; border: 1px solid #ECE5D8; background: #FFF; border-radius: 6px; cursor: pointer; font-weight: 700;">A+</button>
        </div>
    </div>

    <div style="text-align: center; margin-bottom: 35px;">
        <span style="font-size: 13px; color: var(--accent-rust); font-weight: 700; text-transform: uppercase;">— <?= sanitizeOutput($chapter['book_title']) ?> —</span>
        <h1 style="font-family: var(--font-heading); font-size: 28px; margin-top: 6px;">
            পর্ব <?= to_bengali_number((int)($chapter['chapter_number'] ?? 1)) ?>: <?= sanitizeOutput($chapter['chapter_title_bn'] ?? '') ?>
        </h1>
    </div>

    <!-- Audio Player Module -->
    <?php if (!empty($chapter['audio_file_url'])): ?>
    <div style="background: #FFFFFF; padding: 15px 20px; border-radius: 16px; display: flex; align-items: center; gap: 15px; margin-bottom: 35px; border: 1px solid #ECE5D8;">
        <div style="width: 38px; height: 38px; background: var(--accent-rust); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff;">🔊</div>
        <audio controls style="width: 100%; height: 35px; outline: none;">
            <source src="<?= sanitizeOutput($chapter['audio_file_url']) ?>" type="audio/mpeg">
        </audio>
    </div>
    <?php endif; ?>

    <!-- Reading Story Body -->
    <div id="reader-content-body" style="font-family: var(--font-heading); font-size: 18px; line-height: 1.9; color: #2C2825; text-align: justify; word-wrap: break-word;">
        <?= $chapter['content'] ?? '<p>এই অধ্যায়ের কোনো লেখা পাওয়া যায়নি।</p>'; ?>
    </div>

    <!-- Floating Navigation Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 50px; padding-top: 25px; border-top: 1px solid #ECE5D8;">
        <?php if ($prev_chapter_id): ?>
            <a href="read.php?book=<?= $book_id ?>&chapter=<?= $prev_chapter_id ?>" class="btn-hero-cinematic-secondary" style="text-decoration: none;">← আগের পর্ব</a>
        <?php else: ?>
            <span style="opacity: 0.4;">← আগের পর্ব</span>
        <?php endif; ?>

        <a href="details.php?id=<?= $book_id ?>" style="color: var(--accent-rust); font-weight: 700; text-decoration: none;">সূচিপত্র</a>

        <?php if ($next_chapter_id): ?>
            <a href="read.php?book=<?= $book_id ?>&chapter=<?= $next_chapter_id ?>" class="btn-hero-cinematic-primary" style="text-decoration: none;">পরের পর্ব →</a>
        <?php else: ?>
            <span style="opacity: 0.4;">পরের পর্ব →</span>
        <?php endif; ?>
    </div>
</div>

<script>
let currentFs = 18;
function changeFontSize(delta) {
    currentFs = Math.min(28, Math.max(14, currentFs + delta));
    const el = document.getElementById('reader-content-body');
    if (el) el.style.fontSize = currentFs + 'px';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>