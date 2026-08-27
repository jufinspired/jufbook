<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

require_admin();

$pdo = getDB();
$msg = '';

// ১. ডিলিট অথবা স্ট্যাটাস টগল
if (isset($_GET['action'], $_GET['id'])) {
    $r_id = (int)$_GET['id'];
    if (!verifyCSRFToken($_GET['token'] ?? '')) {
        $msg = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে!';
    } elseif ($_GET['action'] === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
        $stmt->execute([$r_id]);
        $msg = 'রিভিউ সফলভাবে মুছে ফেলা হয়েছে!';
    } elseif ($_GET['action'] === 'toggle') {
        $stmt = $pdo->prepare("UPDATE testimonials SET is_active = IF(is_active=1, 0, 1) WHERE id = ?");
        $stmt->execute([$r_id]);
        $msg = 'স্ট্যাটাস সফলভাবে পরিবর্তিত হয়েছে!';
    }
}

$reviews = $pdo->query("SELECT * FROM testimonials ORDER BY id DESC")->fetchAll();
$csrf_token = generateCSRFToken();
$page_title = "পাঠক রিভিউ মডারেশন | JUFbook Admin";
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeOutput($page_title) ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@600;700&display=swap">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time(); ?>">[cite: 2]
    
    <style>
        :root {
            --adm-bg: #0C0E12;
            --adm-surface: #15181E;
            --adm-border: #232730;
            --adm-text-main: #F3F4F6;
            --adm-text-muted: #9CA3AF;
            --adm-rust: #BA4E2C;
            --adm-accent-glow: rgba(186, 78, 44, 0.25);
        }

        body { background: var(--adm-bg); color: var(--adm-text-main); font-family: 'Hind Siliguri', sans-serif; margin: 0; min-height: 100vh; }
        .admin-wrap { display: flex; min-height: 100vh; }

        .sidebar { width: 270px; background: var(--adm-surface); border-right: 1px solid var(--adm-border); padding: 30px 20px; display: flex; flex-direction: column; justify-content: space-between; }
        .nav-menu { list-style: none; padding: 0; margin: 25px 0 0; display: flex; flex-direction: column; gap: 6px; }
        .nav-item a { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: var(--adm-text-muted); text-decoration: none; font-weight: 600; font-size: 14.5px; border-radius: 12px; transition: all 0.2s; }
        .nav-item a:hover, .nav-item a.active { background: var(--adm-rust); color: #fff; box-shadow: 0 4px 16px var(--adm-accent-glow); }

        .main-content { flex: 1; padding: 35px 45px; overflow-y: auto; }
        .box-panel { background: var(--adm-surface); border: 1px solid var(--adm-border); border-radius: 20px; padding: 26px; margin-bottom: 25px; }

        .styled-table { width: 100%; border-collapse: collapse; }
        .styled-table th { text-align: left; padding: 12px; font-size: 12.5px; color: var(--adm-text-muted); border-bottom: 1px solid var(--adm-border); text-transform: uppercase; }
        .styled-table td { padding: 14px 12px; font-size: 13.5px; border-bottom: 1px solid #1C2028; vertical-align: middle; }

        .badge-status { padding: 4px 10px; border-radius: 6px; font-size: 11.5px; font-weight: 600; }
        .badge-active { background: rgba(16, 185, 129, 0.15); color: #10B981; }
        .badge-inactive { background: rgba(239, 68, 68, 0.15); color: #EF4444; }

        .action-link { text-decoration: none; padding: 5px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; }
    </style>
</head>
<body>

<div class="admin-wrap">
    <aside class="sidebar">
        <div>
            <a href="index.php" style="display: flex; align-items: center; padding-bottom: 20px; border-bottom: 1px solid var(--adm-border);">
                <img src="../assets/images/logo.png" alt="Logo" style="height: 46px; object-fit: contain;">
            </a>
            <ul class="nav-menu">
                <li class="nav-item"><a href="index.php"><span>📊</span> ড্যাশবোর্ড</a></li>
                <li class="nav-item"><a href="books.php"><span>📚</span> বই পরিচালনা</a></li>
                <li class="nav-item"><a href="bulk_books.php"><span>📥</span> বাল্ক আপলোড</a></li>
                <li class="nav-item"><a href="reviews.php" class="active"><span>💬</span> রিভিউ মডারেশন</a></li>
                <li class="nav-item"><a href="settings.php"><span>⚙️</span> মাস্টার সেটিংস</a></li>
            </ul>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/index.php" class="nav-item" style="color: var(--adm-text-muted); text-decoration: none; padding: 10px 14px; display: block;">← মূল ওয়েবসাইট</a>
            <a href="<?= BASE_URL ?>/logout.php" style="background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.2); color: #EF4444; text-decoration: none; padding: 12px; text-align: center; border-radius: 10px; font-weight: 600; display: block; margin-top: 8px;">🚪 লগআউট</a>
        </div>
    </aside>

    <main class="main-content">
        <h1 style="font-family: 'Noto Serif Bengali', serif; font-size: 26px; margin: 0 0 6px 0;">পাঠক প্রতিক্রিয়া ও রিভিউ মডারেশন</h1>
        <p style="color: var(--adm-text-muted); font-size: 13.5px; margin-bottom: 30px;">পাঠকদের প্রেরিত রিভিউ প্রকাশ বা নিয়ন্ত্রণ করুন</p>

        <?php if ($msg): ?>
            <div style="background: rgba(16, 185, 129, 0.15); color: #10B981; padding: 12px; border-radius: 10px; margin-bottom: 20px;"><?= sanitizeOutput($msg) ?></div>
        <?php endif; ?>

        <div class="box-panel">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>পাঠক</th>
                        <th>অবস্থান</th>
                        <th>মতামত</th>
                        <th>স্ট্যাটাস</th>
                        <th style="text-align: right;">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reviews)): ?>
                        <tr><td colspan="5" style="text-align: center; color: var(--adm-text-muted);">কোনো রিভিউ পাওয়া যায়নি।</td></tr>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <tr>
                                <td style="font-weight: 600; color: #FFF;"><?= sanitizeOutput($rev['user_name_bn']) ?></td>
                                <td style="color: var(--adm-text-muted);"><?= sanitizeOutput($rev['user_location_bn']) ?></td>
                                <td style="color: #D1D5DB; max-width: 320px;"><?= sanitizeOutput($rev['review_bn']) ?></td>
                                <td>
                                    <span class="badge-status <?= $rev['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                        <?= $rev['is_active'] ? 'সক্রিয় (লাইভ)' : 'লুকানো' ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="reviews.php?action=toggle&id=<?= $rev['id'] ?>&token=<?= $csrf_token ?>" class="action-link" style="background: #20252D; color: #60A5FA;">টগল</a>
                                    <a href="reviews.php?action=delete&id=<?= $rev['id'] ?>&token=<?= $csrf_token ?>" class="action-link" style="background: rgba(239, 68, 68, 0.15); color: #EF4444; margin-left: 6px;" onclick="return confirm('মুছে ফেলতে চান?')">ডিলিট</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

</body>
</html>