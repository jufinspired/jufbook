<?php
$page_title = "অধ্যায় পরিচালনা | JUF Admin";
require_once 'includes/header.php';

$db = new Database();
$conn = $db->getConnection();
$message = '';

$book_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;
if ($book_id === 0) {
    header("Location: books.php");
    exit;
}

// Fetch Book Name
$book_stmt = $conn->prepare("SELECT title FROM books WHERE id = :id");
$book_stmt->execute([':id' => $book_id]);
$book_data = $book_stmt->fetch();
$book_title = $book_data ? sanitize_output($book_data['title']) : '';

// Handle Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $del_stmt = $conn->prepare("DELETE FROM chapters WHERE id = :id AND book_id = :book_id");
    if ($del_stmt->execute([':id' => $delete_id, ':book_id' => $book_id])) {
        $message = '<div style="color: green; margin-bottom: 20px;">অধ্যায় সফলভাবে মুছে ফেলা হয়েছে।</div>';
    }
}

// Handle Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $message = '<div style="color: red; margin-bottom: 20px;">নিরাপত্তা ত্রুটি!</div>';
    } else {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $chapter_title = sanitize_input($_POST['chapter_title']);
        $chapter_number = (int)$_POST['chapter_number'];
        $audio_file_url = sanitize_input($_POST['audio_file_url']);
        $status = $_POST['status'] === 'published' ? 'published' : 'draft';
        
        // Allow basic HTML formatting from Quill Editor (Safe tags only handled implicitly by UI design, parameter bound securely)
        $content = $_POST['content']; 

        if ($id > 0) {
            $sql = "UPDATE chapters SET chapter_title=:title, chapter_number=:num, content=:content, audio_file_url=:audio, status=:status WHERE id=:id AND book_id=:book_id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':title'=>$chapter_title, ':num'=>$chapter_number, ':content'=>$content, ':audio'=>$audio_file_url, ':status'=>$status, ':id'=>$id, ':book_id'=>$book_id]);
            $message = '<div style="color: green; margin-bottom: 20px;">অধ্যায় আপডেট করা হয়েছে।</div>';
        } else {
            $sql = "INSERT INTO chapters (book_id, chapter_title, chapter_number, content, audio_file_url, status) VALUES (:book_id, :title, :num, :content, :audio, :status)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':book_id'=>$book_id, ':title'=>$chapter_title, ':num'=>$chapter_number, ':content'=>$content, ':audio'=>$audio_file_url, ':status'=>$status]);
            $message = '<div style="color: green; margin-bottom: 20px;">নতুন অধ্যায় যুক্ত করা হয়েছে।</div>';
        }
    }
}

// Fetch Chapters
$chap_stmt = $conn->prepare("SELECT id, chapter_title, chapter_number, status FROM chapters WHERE book_id = :book_id ORDER BY chapter_number ASC");
$chap_stmt->execute([':book_id' => $book_id]);
$chapters = $chap_stmt->fetchAll();
?>

<!-- Quill Rich Text Editor CSS -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">

<div style="margin-bottom: 30px;">
    <h2>অধ্যায় পরিচালনা: <?= $book_title ?></h2>
    <a href="books.php" style="color: var(--text-muted);">← বইয়ের তালিকায় ফিরে যান</a>
</div>

<?= $message ?>

<div style="display: flex; gap: 40px; flex-wrap: wrap;">
    <!-- Add/Edit Form -->
    <div style="flex: 1; min-width: 400px; background: var(--card-bg); padding: 30px; border-radius: 8px; box-shadow: var(--shadow-soft);">
        <h3 style="margin-bottom: 20px;">নতুন অধ্যায় যুক্ত করুন</h3>
        <form method="POST" action="chapters.php?book_id=<?= $book_id ?>" id="chapterForm">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <input type="hidden" name="id" value="0">
            
            <div style="display: flex; gap: 20px; margin-bottom: 15px;">
                <div style="flex: 1;">
                    <label style="display:block; margin-bottom:5px; font-size:14px; color:var(--text-muted);">অধ্যায় নম্বর</label>
                    <input type="number" name="chapter_number" required style="width: 100%; padding: 10px; border: 1px solid var(--border-light); border-radius: 4px;">
                </div>
                <div style="flex: 2;">
                    <label style="display:block; margin-bottom:5px; font-size:14px; color:var(--text-muted);">অধ্যায়ের নাম</label>
                    <input type="text" name="chapter_title" required style="width: 100%; padding: 10px; border: 1px solid var(--border-light); border-radius: 4px;">
                </div>
            </div>

            <!-- Rich Text Editor Container -->
            <div style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px; font-size:14px; color:var(--text-muted);">গল্পের বিষয়বস্তু</label>
                <div id="editor-container" style="height: 300px; font-family: var(--font-serif); font-size: 18px;"></div>
                <!-- Hidden input to store editor HTML content -->
                <input type="hidden" name="content" id="hiddenContent">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px; font-size:14px; color:var(--text-muted);">অডিও লিংক (URL) - ঐচ্ছিক</label>
                <input type="url" name="audio_file_url" style="width: 100%; padding: 10px; border: 1px solid var(--border-light); border-radius: 4px;" placeholder="https://...">
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display:block; margin-bottom:5px; font-size:14px; color:var(--text-muted);">স্ট্যাটাস</label>
                <select name="status" style="width: 100%; padding: 10px; border: 1px solid var(--border-light); border-radius: 4px;">
                    <option value="published">Published</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
            <button type="submit" class="btn-primary" style="width: 100%;">অধ্যায় সেভ করুন</button>
        </form>
    </div>

    <!-- Chapters List -->
    <div style="flex: 1; min-width: 300px; background: var(--card-bg); padding: 30px; border-radius: 8px; box-shadow: var(--shadow-soft); height: fit-content;">
        <h3 style="margin-bottom: 20px;">অধ্যায়ের তালিকা</h3>
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 2px solid var(--border-light);">
                    <th style="padding: 10px;">পর্ব</th>
                    <th style="padding: 10px;">নাম</th>
                    <th style="padding: 10px;">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($chapters)): ?>
                    <tr><td colspan="3" style="padding: 15px; text-align: center; color: var(--text-muted);">কোনো অধ্যায় পাওয়া যায়নি</td></tr>
                <?php endif; ?>
                <?php foreach($chapters as $c): ?>
                <tr style="border-bottom: 1px solid var(--border-light);">
                    <td style="padding: 12px 10px;"><?= to_bengali_number($c['chapter_number']) ?></td>
                    <td style="padding: 12px 10px;"><?= sanitize_output($c['chapter_title']) ?></td>
                    <td style="padding: 12px 10px;">
                        <a href="?book_id=<?= $book_id ?>&delete=<?= $c['id'] ?>" onclick="return confirm('অধ্যায়টি মুছে ফেলতে চান?');" style="color: red; font-size: 14px;">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Quill Rich Text Editor JS Logic -->
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
<script>
    var quill = new Quill('#editor-container', {
        theme: 'snow',
        modules: {
            toolbar: [
                ['bold', 'italic', 'underline'],
                [{ 'header': [2, 3, false] }],
                [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                ['blockquote'],
                ['clean']
            ]
        }
    });

    // Sync Quill content to hidden input before form submission
    var form = document.getElementById('chapterForm');
    form.onsubmit = function() {
        var hiddenContent = document.getElementById('hiddenContent');
        hiddenContent.value = quill.root.innerHTML;
        return true;
    };
</script>

<?php require_once 'includes/footer.php'; ?>
<div style="margin-top: 20px; text-align: center;">
    <a href="import_chapters.php?book_id=<?= $book_id ?>" class="btn-primary" style="display: inline-block; margin-top: 10px; background: #3E5641;">+ CSV থেকে আপলোড করুন</a>
</div>