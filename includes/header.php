<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/functions.php';

$pdo_head = getDB();
$site_settings = [];
try {
    $site_settings = $pdo_head->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable $e) {
    $site_settings = [];
}

// ১. মেইনটেন্যান্স মোড যাচাই
$is_maintenance = ($site_settings['maintenance_mode'] ?? '0') === '1';
if ($is_maintenance && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin')) {
    die('<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><title>রক্ষণাবেক্ষণ চলছে</title><style>body{background:#F8F5EE;color:#1C1917;font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;text-align:center;}.box{background:#FFF;padding:40px;border-radius:16px;border:1px solid #ECE5D8;box-shadow:0 10px 30px rgba(0,0,0,0.05);max-width:500px;}</style></head><body><div class="box"><h2>🛠️ সাইটের রক্ষণাবেক্ষণ চলছে</h2><p>আমরা দ্রুত নতুন সাহিত্য সম্ভার ও আপডেট নিয়ে ফিরছি। অনুগ্রহ করে কিছুক্ষণ পর পুনরায় চেষ্টা করুন।</p></div></body></html>');
}

// ২. অ্যানালিটিক্স ভিজিটর ট্র্যাকার কল
if (function_exists('trackSiteVisit')) {
    trackSiteVisit($pdo_head);
}

// ৩. ডাইনামিক এসইও ও টাইপোগ্রাফি ভেরিয়েবল
$meta_title   = $site_settings['meta_title'] ?? "JUFbook - বাংলা ই-বুক ও অডিওবুক";
$meta_desc    = $site_settings['meta_description'] ?? "বাঙালির অমর সাহিত্য সম্ভারের প্রিমিয়াম ডিজিটাল ই-বুক ও অডিওবুক সংগ্রহ।";
$dyn_heading  = $site_settings['font_heading'] ?? 'Noto Serif Bengali';
$dyn_body     = $site_settings['font_body'] ?? 'Hind Siliguri';
$dyn_english  = $site_settings['font_english'] ?? 'Cinzel';
$anti_copy    = ($site_settings['anti_copy_protection'] ?? '1') === '1';
$watermark    = ($site_settings['reader_watermark'] ?? '0') === '1';

// ৪. অ্যানাউন্সমেন্ট নোটিশ বার
$notice_active = ($site_settings['announcement_active'] ?? '0') === '1';
$notice_text   = $site_settings['announcement_text'] ?? '';
$notice_bg     = $site_settings['announcement_bg'] ?? '#BA4E2C';

$page_title = $page_title ?? $meta_title;
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeOutput($page_title) ?></title>
    <meta name="description" content="<?= sanitizeOutput($meta_desc) ?>">
    
    <!-- OpenGraph / Social Meta Tags -->
    <meta property="og:title" content="<?= sanitizeOutput($page_title) ?>">
    <meta property="og:description" content="<?= sanitizeOutput($meta_desc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= BASE_URL ?>/assets/images/logo.png">

    <!-- Google Web Fonts Repository -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Alkatra&family=Anek+Bangla:wght@400;600;700&family=Atma:wght@500;700&family=Baloo+Da+2:wght@500;700&family=Cinzel:wght@600;700&family=Galada&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;600;700&family=Lora:ital,wght@0,600;1,400&family=Merriweather:wght@400;700&family=Mina:wght@400;700&family=Montserrat:wght@500;700&family=Noto+Sans+Bengali:wght@400;600&family=Noto+Serif+Bengali:wght@600;700&family=Outfit:wght@500;600;700&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@500;600;700&family=Tiro+Bangla:ital@0;1&display=swap">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= time(); ?>">[cite: 2]

    <!-- কাস্টম হেডার স্ক্রিপ্টস (Google Analytics / Header Scripts) -->
    <?= $site_settings['header_scripts'] ?? '' ?>

    <!-- ডাইনামিক অ্যাডমিন ফন্ট ও অ্যান্টি-কপি রুলস -->
    <style>
        :root {
            --font-heading: '<?= $dyn_heading ?>', 'Tiro Bangla', serif !important;
            --font-ui: '<?= $dyn_body ?>', 'Hind Siliguri', sans-serif !important;
            --font-brand: '<?= $dyn_english ?>', 'Cinzel', serif !important;
        }
        body { font-family: var(--font-ui) !important; }
        h1, h2, h3, .juf-jacket-title, .hero-slide-title { font-family: var(--font-heading) !important; }

        .juf-announcement-bar {
            background: <?= htmlspecialchars($notice_bg, ENT_QUOTES, 'UTF-8') ?>;
            color: #FFFFFF;
            padding: 8px 16px;
            font-size: 13.5px;
            font-weight: 600;
            text-align: center;
            position: relative;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        <?php if ($anti_copy): ?>
        body, .site-main {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }
        <?php endif; ?>

        <?php if ($watermark): ?>
        .reader-watermark-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            pointer-events: none;
            z-index: 9999;
            opacity: 0.04;
            display: flex;
            flex-wrap: wrap;
            align-content: space-around;
            justify-content: space-around;
            font-size: 20px;
            font-weight: 700;
            color: #000;
            transform: rotate(-25deg);
        }
        <?php endif; ?>
    </style>

    <?php if ($anti_copy): ?>
    <script>
        document.addEventListener('contextmenu', e => e.preventDefault());
        document.addEventListener('keydown', e => {
            if ((e.ctrlKey && (e.key === 'u' || e.key === 'c' || e.key === 's')) || e.key === 'F12') {
                e.preventDefault();
            }
        });
    </script>
    <?php endif; ?>
</head>
<body>

    <?php if ($watermark): ?>
        <div class="reader-watermark-overlay">
            <?php 
                $uName = $_SESSION['user_name'] ?? ($_SERVER['REMOTE_ADDR'] ?? 'JUFbook Reader');
                for ($w = 0; $w < 12; $w++): 
            ?>
                <div>JUFBOOK • <?= sanitizeOutput((string)$uName) ?></div>
            <?php endfor; ?>
        </div>
    <?php endif; ?>

    <?php if ($notice_active && !empty($notice_text)): ?>
        <div class="juf-announcement-bar">
            <span>📢</span>
            <span><?= sanitizeOutput($notice_text) ?></span>
        </div>
    <?php endif; ?>

    <header class="juf-header container">
        <div class="juf-header-wrap">
            <a href="<?= BASE_URL ?>/index.php" class="juf-brand-logo-wrap">
                <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="JUF বই" class="juf-site-logo">
            </a>
            <nav class="juf-nav">
                <a href="<?= BASE_URL ?>/index.php">হোমপেজ</a>
                <a href="<?= BASE_URL ?>/search.php">বই খুঁজুন</a>
                <a href="<?= BASE_URL ?>/authors.php">লেখকরা</a>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= BASE_URL ?>/profile.php">প্রোফাইল</a>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="<?= BASE_URL ?>/admin/index.php" style="color: var(--accent-rust); font-weight:700;">অ্যাডমিন</a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/logout.php" class="juf-auth-btn" style="background:#4A2E2B;">লগআউট</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/login.php" class="juf-auth-btn">লগইন করুন</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="site-main container">