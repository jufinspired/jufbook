<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

require_admin();

$pdo = getDB();

// ১. লাইভ ট্র্যাকিং ও ভিজিটর অ্যানালিটিক্স
$totalViews = 0;
$uniqueVisitors = 0;
$todayViews = 0;

try {
    $totalViews = (int)$pdo->query("SELECT COUNT(*) FROM site_analytics")->fetchColumn();
    $uniqueVisitors = (int)$pdo->query("SELECT COUNT(DISTINCT ip_address) FROM site_analytics")->fetchColumn();
    $todayViews = (int)$pdo->query("SELECT COUNT(*) FROM site_analytics WHERE visit_date = CURDATE()")->fetchColumn();
} catch (Throwable $e) {
    // টেবিল তৈরি না থাকলে শূন্য থাকবে
}

// ২. ডাটাবেস মেট্রিক্স
$totalBooks = (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalAuthors = (int)$pdo->query("SELECT COUNT(*) FROM authors")->fetchColumn();
$totalSubscribers = (int)$pdo->query("SELECT COUNT(*) FROM subscribers")->fetchColumn();
$totalAudiobooks = (int)$pdo->query("SELECT COUNT(*) FROM books WHERE is_audiobook = 1")->fetchColumn();

// ৩. সর্বাধিক পঠিত শীর্ষ ৫টি বই (Live Ranking)
$topBooks = [];
try {
    $topBooksStmt = $pdo->query("
        SELECT b.id, b.title_bn, b.genre_tag_bn, b.theme_color, b.views_count, a.name_bn AS author_name 
        FROM books b 
        LEFT JOIN authors a ON b.author_id = a.id 
        ORDER BY b.views_count DESC, b.id DESC 
        LIMIT 5
    ");
    $topBooks = $topBooksStmt->fetchAll();
} catch (Throwable $e) {
    $topBooks = [];
}

// ৪. সম্প্রতি যুক্ত করা ৫টি বই
$recentBooksStmt = $pdo->query("
    SELECT b.id, b.title_bn, b.genre_tag_bn, b.theme_color, b.created_at, a.name_bn AS author_name 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    ORDER BY b.id DESC 
    LIMIT 5
");
$recentBooks = $recentBooksStmt->fetchAll();

$page_title = "অ্যাডমিন কমান্ড সেন্টার | JUFbook";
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
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time(); ?>">
    
    <style>
        :root {
            --admin-bg: #0F1115;
            --admin-surface: #181B20;
            --admin-border: #262B34;
            --admin-text-main: #F3F4F6;
            --admin-text-muted: #9CA3AF;
            --admin-accent: #BA4E2C;
            --admin-accent-glow: rgba(186, 78, 44, 0.25);
            --admin-card-hover: #1E232B;
        }

        body {
            background-color: var(--admin-bg);
            color: var(--admin-text-main);
            font-family: var(--font-ui);
            min-height: 100vh;
            margin: 0;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styling */
        .sidebar {
            width: 270px;
            background: var(--admin-surface);
            border-right: 1px solid var(--admin-border);
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .brand-box {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            padding-bottom: 25px;
            border-bottom: 1px solid var(--admin-border);
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 25px 0 0 0;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .nav-item a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: var(--admin-text-muted);
            text-decoration: none;
            font-weight: 600;
            font-size: 14.5px;
            border-radius: 12px;
            transition: all 0.25s ease;
        }

        .nav-item a:hover, .nav-item a.active {
            background: var(--admin-accent);
            color: #FFFFFF;
            box-shadow: 0 4px 16px var(--admin-accent-glow);
            transform: translateX(4px);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 35px 45px;
            overflow-y: auto;
        }

        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
        }

        .header-title h1 {
            font-family: var(--font-heading);
            font-size: 28px;
            color: #FFFFFF;
            margin: 0 0 4px 0;
        }

        .badge-live {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(16, 185, 129, 0.1);
            color: #10B981;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            background: #10B981;
            border-radius: 50%;
            animation: pulse 1.8s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        /* Metrics Cards Grid */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .metric-card {
            background: var(--admin-surface);
            border: 1px solid var(--admin-border);
            padding: 20px;
            border-radius: 18px;
            transition: all 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .metric-card:hover {
            transform: translateY(-4px);
            border-color: rgba(186, 78, 44, 0.4);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .metric-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .metric-label {
            font-size: 13px;
            color: var(--admin-text-muted);
            font-weight: 500;
        }

        .metric-icon {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            background: #232832;
        }

        .metric-value {
            font-family: var(--font-heading);
            font-size: 34px;
            font-weight: 700;
            color: #FFFFFF;
            line-height: 1;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 25px;
        }

        .panel-box {
            background: var(--admin-surface);
            border: 1px solid var(--admin-border);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .panel-box h3 {
            font-family: var(--font-heading);
            font-size: 17px;
            margin: 0 0 18px 0;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .styled-table {
            width: 100%;
            border-collapse: collapse;
        }

        .styled-table th {
            text-align: left;
            padding: 10px 12px;
            font-size: 12px;
            color: var(--admin-text-muted);
            border-bottom: 1px solid var(--admin-border);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .styled-table td {
            padding: 12px;
            font-size: 13.5px;
            border-bottom: 1px solid #1E232B;
        }

        .styled-table tr:last-child td {
            border-bottom: none;
        }

        .rank-tag {
            background: #202632;
            color: var(--admin-accent);
            padding: 2px 8px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 12px;
        }

        .book-pill-tag {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            color: #FFFFFF;
        }

        .quick-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .action-tile {
            background: #20252D;
            border: 1px solid var(--admin-border);
            padding: 14px 18px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            color: #FFFFFF;
            font-weight: 600;
            font-size: 13.5px;
            transition: all 0.2s ease;
        }

        .action-tile:hover {
            background: var(--admin-card-hover);
            border-color: var(--admin-accent);
            transform: translateX(3px);
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div>
            <a href="index.php" class="brand-box">
                <img src="../assets/images/logo.png" alt="Logo" style="height: 48px; width: auto; object-fit: contain;">
            </a>

            <ul class="nav-menu">
                <li class="nav-item"><a href="index.php" class="active"><span>📊</span> ড্যাশবোর্ড ও লাইভ ট্র্যাকিং</a></li>
                <li class="nav-item"><a href="books.php"><span>📚</span> বই পরিচালনা</a></li>
                <li class="nav-item"><a href="bulk_books.php"><span>📥</span> বাল্ক বই আপলোড</a></li>
                <li class="nav-item"><a href="settings.php"><span>⚙️</span> টাইপোগ্রাফি ও সাইট সেটিংস</a></li>
            </ul>
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <a href="<?= BASE_URL ?>/index.php" class="action-tile" style="background: transparent; color: var(--admin-text-muted); padding: 10px 14px;">
                <span>← মূল ওয়েবসাইট</span>
            </a>
            <a href="<?= BASE_URL ?>/logout.php" class="action-tile" style="background: rgba(220, 38, 38, 0.1); border-color: rgba(220, 38, 38, 0.2); color: #EF4444; justify-content: center;">
                🚪 লগআউট
            </a>
        </div>
    </aside>

    <!-- Main Workspace -->
    <main class="main-content">
        <div class="top-header">
            <div class="header-title">
                <h1>কন্ট্রোল ড্যাশবোর্ড</h1>
                <span style="font-size: 13.5px; color: var(--admin-text-muted);">রিয়েল-টাইম পাঠক ট্র্যাকিং এবং লাইব্রেরি কমান্ড সেন্টার</span>
            </div>
            <div class="badge-live">
                <div class="pulse-dot"></div>
                লাইভ ট্র্যাকার সক্রিয়
            </div>
        </div>

        <!-- Metric Stat Cards: লাইভ ভিজিটর ও সাইট ডেটা -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-top">
                    <span class="metric-label">মোট অনন্য ভিজিটর</span>
                    <div class="metric-icon" style="color: #60A5FA;">👥</div>
                </div>
                <div class="metric-value" style="color: #60A5FA;"><?= to_bengali_number($uniqueVisitors) ?></div>
            </div>

            <div class="metric-card">
                <div class="metric-top">
                    <span class="metric-label">সর্বমোট পেজ ভিউ</span>
                    <div class="metric-icon" style="color: #10B981;">👁️</div>
                </div>
                <div class="metric-value"><?= to_bengali_number($totalViews) ?></div>
            </div>

            <div class="metric-card">
                <div class="metric-top">
                    <span class="metric-label">আজকের পেজ ভিউ</span>
                    <div class="metric-icon" style="color: #F59E0B;">⚡</div>
                </div>
                <div class="metric-value" style="color: #10B981;"><?= to_bengali_number($todayViews) ?></div>
            </div>

            <div class="metric-card">
                <div class="metric-top">
                    <span class="metric-label">মোট প্রকাশিত বই</span>
                    <div class="metric-icon" style="color: var(--admin-accent);">📚</div>
                </div>
                <div class="metric-value" style="color: var(--admin-accent);"><?= to_bengali_number($totalBooks) ?></div>
            </div>
        </div>

        <!-- 2 Column Layout: লাইভ বই র‌্যাঙ্কিং + অ্যাকশন -->
        <div class="content-grid">
            <div>
                <!-- সর্বাধিক পঠিত বইয়ের তালিকা -->
                <div class="panel-box">
                    <h3>
                        <span>🔥 সর্বাধিক পঠিত বইয়ের লাইভ তালিকা</span>
                        <span style="font-size: 12px; color: var(--admin-text-muted);">র‌্যাঙ্কিং</span>
                    </h3>

                    <table class="styled-table">
                        <thead>
                            <tr>
                                <th>র‌্যাংক</th>
                                <th>বইয়ের নাম</th>
                                <th>লেখক</th>
                                <th style="text-align: right;">পড়ার সংখ্যা</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($topBooks)): ?>
                                <tr><td colspan="4" style="text-align: center; color: var(--admin-text-muted);">কোনো পড়ার তথ্য পাওয়া যায়নি।</td></tr>
                            <?php else: ?>
                                <?php foreach ($topBooks as $idx => $tb): ?>
                                    <tr>
                                        <td><span class="rank-tag">#<?= to_bengali_number($idx + 1) ?></span></td>
                                        <td style="font-weight: 600; color: #FFFFFF;"><?= sanitizeOutput($tb['title_bn']); ?></td>
                                        <td style="color: var(--admin-text-muted);"><?= sanitizeOutput($tb['author_name'] ?? 'অজানা'); ?></td>
                                        <td style="text-align: right; font-weight: 700; color: #F87171;">
                                            <?= to_bengali_number((int)($tb['views_count'] ?? 0)) ?> বার
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- সর্বশেষ সংযোজিত বই -->
                <div class="panel-box">
                    <h3>
                        <span>সর্বশেষ সংযোজিত বই</span>
                        <a href="books.php" style="font-size: 12.5px; color: var(--admin-accent); text-decoration: none;">সব দেখুন →</a>
                    </h3>

                    <table class="styled-table">
                        <thead>
                            <tr>
                                <th>বইয়ের নাম</th>
                                <th>লেখক</th>
                                <th>জনরা</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentBooks)): ?>
                                <tr><td colspan="3" style="text-align: center; color: var(--admin-text-muted);">কোনো বই পাওয়া যায়নি।</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentBooks as $rb): ?>
                                    <tr>
                                        <td style="font-weight: 600; color: #FFFFFF;">
                                            <?= sanitizeOutput($rb['title_bn']); ?>
                                        </td>
                                        <td style="color: var(--admin-text-muted);">
                                            <?= sanitizeOutput($rb['author_name'] ?? 'অজানা লেখক'); ?>
                                        </td>
                                        <td>
                                            <span class="book-pill-tag" style="background: <?= $rb['theme_color'] ?? '#243447'; ?>;">
                                                <?= sanitizeOutput($rb['genre_tag_bn'] ?? 'উপন্যাস'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- কুইক অ্যাকশন সাইড প্যানেল -->
            <div>
                <div class="panel-box">
                    <h3>দ্রুত অ্যাকশন</h3>
                    <div class="quick-actions">
                        <a href="books.php" class="action-tile">
                            <span>➕ নতুন বই প্রকাশ করুন</span>
                            <span>→</span>
                        </a>
                        <a href="bulk_books.php" class="action-tile">
                            <span>📥 CSV থেকে বাল্ক বই ইমপোর্ট</span>
                            <span>→</span>
                        </a>
                        <a href="settings.php" class="action-tile">
                            <span>⚙️ ফন্ট ও সাইট সেটিংস</span>
                            <span>→</span>
                        </a>
                        <div style="background: #14171C; padding: 16px; border-radius: 14px; border: 1px solid var(--admin-border); margin-top: 5px;">
                            <h4 style="font-size: 13px; color: #F59E0B; margin: 0 0 6px 0;">💡 অটো ২D ইঞ্জিন সক্রিয়</h4>
                            <p style="font-size: 12px; color: var(--admin-text-muted); margin: 0; line-height: 1.6;">
                                বই তৈরি বা সম্পাদনার সাথে সাথে সিস্টেম স্বয়ংক্রিয়ভাবে কালার কম্বিনেশন ও স্পাইন জ্যাকেট প্রস্তুত করে।
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>