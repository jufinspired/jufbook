<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

$search_query = isset($_GET['q']) ? sanitize_input($_GET['q']) : '';
$page_title = "বই খুঁজুন | JUF";
require_once 'includes/header.php';

$books = [];
if (!empty($search_query)) {
    // Search by book title, author name, or category
    $sql = "SELECT b.id, b.title, b.slug, b.price, b.is_premium, c.name as category, c.cover_color, a.name as author_name 
            FROM books b 
            JOIN categories c ON b.category_id = c.id 
            JOIN authors a ON b.author_id = a.id 
            WHERE b.status = 'published' AND (b.title LIKE :q OR a.name LIKE :q OR c.name LIKE :q)
            ORDER BY b.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':q', '%' . $search_query . '%', PDO::PARAM_STR);
    $stmt->execute();
    $books = $stmt->fetchAll();
}
?>

<div class="container" style="min-height: 60vh; margin-top: 50px; margin-bottom: 50px;">
    <section class="section-header" style="text-align: center; margin-bottom: 40px;">
        <h1 class="section-title">আপনার পছন্দের বই খুঁজুন</h1>
        <form method="GET" action="search.php" style="max-width: 600px; margin: 30px auto; display: flex; gap: 10px;">
            <input type="text" name="q" value="<?= sanitize_output($search_query) ?>" placeholder="বইয়ের নাম, লেখক বা ক্যাটাগরি লিখুন..." required style="flex: 1; padding: 15px; border: 1px solid var(--border-light); border-radius: 8px; font-family: var(--font-sans); font-size: 16px;">
            <button type="submit" class="btn-primary" style="padding: 15px 30px; font-size: 16px; border-radius: 8px;">খুঁজুন</button>
        </form>
    </section>

    <?php if (!empty($search_query)): ?>
        <div class="section-label" style="margin-bottom: 20px;">
            "<?= sanitize_output($search_query) ?>" এর জন্য <?= to_bengali_number(count($books)) ?> টি ফলাফল পাওয়া গেছে
        </div>

        <?php if (empty($books)): ?>
            <div style="background: var(--card-bg); padding: 40px; border-radius: 12px; text-align: center; color: var(--text-muted); box-shadow: var(--shadow-soft);">
                <p>দুঃখিত, কোনো বই পাওয়া যায়নি। অন্য কোনো নাম দিয়ে চেষ্টা করুন।</p>
            </div>
        <?php else: ?>
            <div class="book-grid">
                <?php foreach ($books as $book): ?>
                    <a href="<?= BASE_URL ?>/details.php?slug=<?= sanitize_output($book['slug']) ?>" class="book-card">
                        <?= generate_dynamic_cover($book['title'], $book['author_name'], $book['category'], $book['cover_color']) ?>
                        
                        <div class="book-info">
                            <h3><?= sanitize_output($book['title']) ?></h3>
                            <p><?= sanitize_output($book['author_name']) ?></p>
                            <div class="rating">★★★★☆ <span style="color: var(--text-muted); font-size: 12px;">(৪.২)</span></div>
                            <?php if($book['is_premium']): ?>
                                <span style="display:inline-block; margin-top:5px; font-size:11px; background:var(--accent-terracotta); color:#fff; padding:2px 8px; border-radius:12px;">Premium</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>