<?php
$page_title = "বাল্ক ইমপোর্ট (Chapters) | JUF Admin";
require_once 'includes/header.php';

$db = new Database();
$conn = $db->getConnection();
$message = '';

$book_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;
if ($book_id === 0) {
    echo "<div style='padding:40px;'>বই নির্বাচন করা হয়নি। <a href='books.php'>ফিরে যান</a></div>";
    require_once 'includes/footer.php';
    exit;
}

// Fetch Book Name for Display
$book_stmt = $conn->prepare("SELECT title FROM books WHERE id = :id");
$book_stmt->execute([':id' => $book_id]);
$book_title = $book_stmt->fetch()['title'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $message = '<div style="color: red; margin-bottom: 20px;">নিরাপত্তা ত্রুটি!</div>';
    } else {
        $file = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($file, "r")) !== FALSE) {
            // প্রথম লাইন (Header) স্কিপ করার জন্য
            $header = fgetcsv($handle, 10000, ","); 
            
            $sql = "INSERT INTO chapters (book_id, chapter_title, chapter_number, content, status) VALUES (:book_id, :title, :num, :content, 'published')";
            $stmt = $conn->prepare($sql);
            
            $count = 0;
            while (($data = fgetcsv($handle, 10000, ",")) !== FALSE) {
                if (isset($data[0], $data[1], $data[2])) {
                    $stmt->execute([
                        ':book_id' => $book_id,
                        ':num' => (int)$data[0],
                        ':title' => sanitize_input($data[1]),
                        ':content' => $data[2] // Raw HTML/Text
                    ]);
                    $count++;
                }
            }
            fclose($handle);
            $message = '<div style="color: green; margin-bottom: 20px;">সফলভাবে ' . to_bengali_number($count) . ' টি অধ্যায় আপলোড করা হয়েছে!</div>';
        } else {
            $message = '<div style="color: red; margin-bottom: 20px;">ফাইল আপলোড করতে সমস্যা হয়েছে।</div>';
        }
    }
}
?>

<div style="margin-bottom: 30px;">
    <h2>CSV আপলোড: <?= sanitize_output($book_title) ?></h2>
    <a href="chapters.php?book_id=<?= $book_id ?>" style="color: var(--accent-terracotta);">← অধ্যায় তালিকায় ফিরে যান</a>
</div>

<?= $message ?>

<div style="background: var(--card-bg); padding: 30px; border-radius: 8px; box-shadow: var(--shadow-soft); max-width: 600px;">
    <p style="margin-bottom: 15px; color: var(--text-muted); line-height: 1.6;">
        <strong>নির্দেশিকা:</strong> আপনার Excel (CSV) ফাইলের ঠিক ৩টি কলাম থাকতে হবে:<br>
        ১ম কলাম: <b>অধ্যায় নম্বর (যেমন: 1)</b><br>
        ২য় কলাম: <b>অধ্যায়ের নাম (যেমন: প্রথম পরিচ্ছেদ)</b><br>
        ৩য় কলাম: <b>গল্পের মূল টেক্সট</b><br>
        <i>(ফাইলের প্রথম সারিটি টাইটেল হিসেবে ধরা হবে এবং সেটি আপলোড হবে না।)</i>
    </p>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
        <div style="margin-bottom: 20px;">
            <input type="file" name="csv_file" accept=".csv" required style="width: 100%; padding: 10px; border: 1px solid var(--border-light); border-radius: 4px;">
        </div>
        <button type="submit" class="btn-primary" style="width: 100%;">CSV আপলোড করুন</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>