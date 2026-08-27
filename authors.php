<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();

$page_title = "সকল লেখক | JUFbook";
require_once __DIR__ . '/includes/header.php';

try {
    $stmt = $pdo->query("SELECT id, name_bn, designation_bn FROM authors ORDER BY name_bn ASC");
    $authors = $stmt->fetchAll();
} catch (Exception $e) {
    $authors = [];
}
?>

<div class="container" style="min-height: 65vh; margin-top: 40px; margin-bottom: 60px;">
    <section class="section-header" style="margin-bottom: 30px; text-align: center;">
        <div class="section-overline-label">— লেখকদের জগৎ —</div>
        <h1 class="page-section-title" style="margin-top: 4px;">আমাদের সকল লেখক</h1>
    </section>

    <?php if (empty($authors)): ?>
        <p style="color: var(--text-muted); font-family: var(--font-ui-system); text-align: center;">এখনো কোনো লেখকের প্রোফাইল যুক্ত করা হয়নি।</p>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 24px; text-align: center;">
            <?php foreach ($authors as $a): 
                $initial = GraphicEngine::getFirstBengaliChar($a['name_bn']);
                $themeColor = ['#2B3D4F', '#4A2E2B', '#1F3F35', '#4A3B32', '#34253A', '#1E3A4C'][abs(crc32($a['name_bn'])) % 6];
            ?>
                <div class="author-card" style="background: #FFFFFF; padding: 24px 16px; border-radius: 16px; border: 1px solid #ECE5D8; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="author-circle-disc" style="background: <?= $themeColor; ?>; width: 75px; height: 75px; margin: 0 auto 12px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.12);">
                        <span class="author-initial-char" style="color: #fff; font-size: 26px; font-family: var(--font-heading); font-weight: 700;"><?= $initial; ?></span>
                    </div>
                    <h4 style="font-size: 15px; font-weight: 600; color: #1C1917; font-family: var(--font-ui-system); margin-bottom: 3px;"><?= sanitizeOutput($a['name_bn']); ?></h4>
                    <p style="font-size: 12px; color: #777; font-family: var(--font-ui-system);"><?= sanitizeOutput($a['designation_bn'] ?? 'সাহিত্যিক'); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>