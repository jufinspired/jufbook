<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

require_admin();

$pdo = getDB();
$feedback = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'নিরাপত্তা টোকেন যাচাই ব্যর্থ হয়েছে।';
    } else {
        $file = $_FILES['csv_file'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            if (strtolower($ext) !== 'csv') {
                $error = 'অনুগ্রহ করে সঠিক .CSV ফাইল আপলোড করুন।';
            } else {
                $handle = fopen($file['tmp_name'], 'r');
                $row = 0;
                $successCount = 0;
                
                $pdo->beginTransaction();
                try {
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        $row++;
                        if ($row === 1) continue; // Skip header row
                        
                        // Format: Title, Author ID, Category ID, Genre Tag BN, Theme Color
                        $title    = trim((string)($data[0] ?? ''));
                        $authorId = (int)($data[1] ?? 1);
                        $catId    = (int)($data[2] ?? 1);
                        $genre    = trim((string)($data[3] ?? 'উপন্যাস'));
                        $color    = trim((string)($data[4] ?? '#1A2930'));

                        if (!empty($title)) {
                            $stmt = $pdo->prepare("INSERT INTO books (title_bn, author_id, category_id, genre_tag_bn, theme_color) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$title, $authorId, $catId, $genre, $color]);
                            $successCount++;
                        }
                    }
                    $pdo->commit();
                    fclose($handle);
                    $feedback = "সফলভাবে {$successCount} টি বই বাল্ক আপলোড সম্পন্ন হয়েছে!";
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $error = "আপলোড ব্যর্থ হয়েছে: " . $e->getMessage();
                }
            }
        } else {
            $error = 'ফাইল আপলোডে ত্রুটি দেখা দিয়েছে।';
        }
    }
}

$csrf_token = generateCSRFToken();
$page_title = "বাল্ক বই আপলোড | JUFbook Admin";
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
        .box-panel { background: var(--adm-surface); border: 1px solid var(--adm-border); border-radius: 20px; padding: 30px; max-width: 650px; }
        .box-panel h3 { font-family: 'Noto Serif Bengali', serif; font-size: 18px; margin: 0 0 12px 0; color: #FFFFFF; }

        .form-control-file { width: 100%; padding: 16px; background: #101216; border: 2px dashed var(--adm-border); color: #FFFFFF; border-radius: 12px; font-size: 14px; box-sizing: border-box; outline: none; margin-bottom: 20px; text-align: center; }
        .form-control-file:hover { border-color: var(--adm-rust); }

        .btn-upload { background: linear-gradient(135deg, var(--adm-rust), #9E3E1C); color: #fff; border: none; padding: 14px 38px; border-radius: 999px; font-weight: 600; font-size: 15px; cursor: pointer; width: 100%; box-shadow: 0 4px 16px var(--adm-accent-glow); }
        .alert-success { background: rgba(16, 185, 129, 0.15); color: #10B981; padding: 14px; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); }
        .alert-error { background: rgba(239, 68, 68, 0.15); color: #EF4444; padding: 14px; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2); }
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
                <li class="nav-item"><a href="bulk_books.php" class="active"><span>📥</span> বাল্ক আপলোড</a></li>
                <li class="nav-item"><a href="reviews.php"><span>💬</span> রিভিউ মডারেশন</a></li>
                <li class="nav-item"><a href="settings.php"><span>⚙️</span> মাস্টার সেটিংস</a></li>
            </ul>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/index.php" class="nav-item" style="color: var(--adm-text-muted); text-decoration: none; padding: 10px 14px; display: block;">← মূল ওয়েবসাইট</a>
            <a href="<?= BASE_URL ?>/logout.php" style="background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.2); color: #EF4444; text-decoration: none; padding: 12px; text-align: center; border-radius: 10px; font-weight: 600; display: block; margin-top: 8px;">🚪 লগআউট</a>
        </div>
    </aside>

    <main class="main-content">
        <h1 style="font-family: 'Noto Serif Bengali', serif; font-size: 26px; margin: 0 0 6px 0;">বাল্ক বই আপলোড হাব</h1>
        <p style="color: var(--adm-text-muted); font-size: 13.5px; margin-bottom: 30px;">CSV ফাইলের মাধ্যমে একসাথে শতাধিক বই ডেটাবেসে ইমপোর্ট করুন</p>

        <?php if ($feedback): ?>
            <div class="alert-success"><?= sanitizeOutput($feedback); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert-error"><?= sanitizeOutput($error); ?></div>
        <?php endif; ?>

        <div class="box-panel">
            <h3>📥 CSV ফাইল নির্বাচন করুন</h3>
            <p style="font-size: 13px; color: var(--adm-text-muted); margin-bottom: 20px;">
                কলাম ফরম্যাট: <code style="color: #60A5FA; background:#101216; padding: 2px 6px; border-radius: 4px;">Title, AuthorID, CategoryID, GenreTag, ColorCode</code>
            </p>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
                <input type="file" name="csv_file" accept=".csv" class="form-control-file" required>
                <button type="submit" class="btn-upload">CSV ফাইল আপলোড সম্পন্ন করুন</button>
            </form>
        </div>
    </main>
</div>

</body>
</html>