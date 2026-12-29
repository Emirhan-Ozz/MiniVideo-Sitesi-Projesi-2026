<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$videoId = (int)($_GET['id'] ?? $_POST['video_id'] ?? 0);
if ($videoId <= 0) {
    header('Location: my_videos.php');
    exit;
}

if (($_SESSION['user_role'] ?? '') === 'admin') {
    $stmt = $conn->prepare("SELECT * FROM Videos WHERE VideoID = ?");
    $stmt->bind_param('i', $videoId);
} else {
    $stmt = $conn->prepare("SELECT * FROM Videos WHERE VideoID = ? AND UploaderID = ?");
    $stmt->bind_param('ii', $videoId, $_SESSION['user_id']);
}
$stmt->execute();
$editVideo = $stmt->get_result()->fetch_assoc();
if (!$editVideo) {
    header('Location: my_videos.php');
    exit;
}

$cats = $conn->query("SELECT * FROM Categories ORDER BY CategoryName")->fetch_all(MYSQLI_ASSOC);
$message = '';

function user_edit_save_video_file(array $file, int $userId): array {
    $maxSize = 200 * 1024 * 1024;
    $allowedExt = ['mp4', 'webm', 'ogg'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK) return [false, 'Video dosyası yüklenemedi.', ''];
    if ($file['size'] > $maxSize) return [false, 'Video en fazla 200 MB olabilir.', ''];
    if (!in_array($ext, $allowedExt, true)) return [false, 'Sadece MP4, WEBM veya OGG video yükleyebilirsiniz.', ''];

    $uploadDir = __DIR__ . '/uploads/videos/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $safeName = 'video_edit_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $safeName)) {
        return [false, 'Dosya uploads/videos klasörüne taşınamadı.', ''];
    }
    return [true, '', 'uploads/videos/' . $safeName];
}

function user_edit_save_thumbnail(?array $thumbFile, string $generatedData, int $userId): string {
    $thumbDir = __DIR__ . '/uploads/thumbnails/';
    if (!is_dir($thumbDir)) mkdir($thumbDir, 0777, true);

    if ($thumbFile && isset($thumbFile['error']) && $thumbFile['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($thumbFile['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed, true)) {
            $safeName = 'thumb_edit_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($thumbFile['tmp_name'], $thumbDir . $safeName)) {
                return 'uploads/thumbnails/' . $safeName;
            }
        }
    }

    if ($generatedData !== '' && preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,/', $generatedData)) {
        $data = preg_replace('/^data:image\/(jpeg|jpg|png|webp);base64,/', '', $generatedData);
        $binary = base64_decode($data, true);
        if ($binary !== false) {
            $safeName = 'thumb_auto_edit_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
            if (file_put_contents($thumbDir . $safeName, $binary) !== false) {
                return 'uploads/thumbnails/' . $safeName;
            }
        }
    }
    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $videoURL = trim($_POST['video_url'] ?? '');
    $thumbURL = trim($_POST['thumb_url'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
    $videoSource = $_POST['video_source'] ?? 'youtube';
    $generatedThumbData = $_POST['generated_thumbnail'] ?? '';

    if ($title === '') {
        $message = '<div class="alert alert-danger">Başlık zorunludur.</div>';
    } else {
        if ($videoSource === 'file') {
            $hasFile = isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK;
            if ($hasFile) {
                [$ok, $err, $newVideoURL] = user_edit_save_video_file($_FILES['video_file'], (int)$_SESSION['user_id']);
                if (!$ok) {
                    $message = '<div class="alert alert-danger">' . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . '</div>';
                } else {
                    $videoURL = $newVideoURL;
                }
            } else {
                $videoURL = $editVideo['VideoURL'];
            }
        } elseif (!preg_match('#^https?://#i', $videoURL)) {
            $message = '<div class="alert alert-danger">http:// ya da https:// ile başlayan bir video URL girin.</div>';
        }

        if ($message === '') {
            $newThumb = user_edit_save_thumbnail($_FILES['thumbnail_file'] ?? null, $generatedThumbData, (int)$_SESSION['user_id']);
            if ($newThumb !== '') {
                $thumbURL = $newThumb;
            } elseif ($thumbURL === '') {
                $thumbURL = $editVideo['ThumbnailURL'];
            }

            if ($categoryId !== null) {
                $upd = $conn->prepare("UPDATE Videos SET Title=?, Description=?, VideoURL=?, ThumbnailURL=?, CategoryID=? WHERE VideoID=? AND (UploaderID=? OR ?='admin')");
                $role = $_SESSION['user_role'] ?? 'user';
                $upd->bind_param('ssssiiis', $title, $description, $videoURL, $thumbURL, $categoryId, $videoId, $_SESSION['user_id'], $role);
            } else {
                $upd = $conn->prepare("UPDATE Videos SET Title=?, Description=?, VideoURL=?, ThumbnailURL=?, CategoryID=NULL WHERE VideoID=? AND (UploaderID=? OR ?='admin')");
                $role = $_SESSION['user_role'] ?? 'user';
                $upd->bind_param('ssssiis', $title, $description, $videoURL, $thumbURL, $videoId, $_SESSION['user_id'], $role);
            }
            $upd->execute();
            header('Location: video_detail.php?id=' . $videoId . '&updated=1');
            exit;
        }
    }
}

include_once __DIR__ . '/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 user-edit-card">
                <div class="card-header bg-dark text-white fw-semibold d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-pencil-square text-warning"></i> Videoyu Düzenle</span>
                    <a href="video_detail.php?id=<?= $editVideo['VideoID'] ?>" class="btn btn-sm btn-outline-secondary">Detaya Dön</a>
                </div>
                <div class="card-body">
                    <?= $message ?>
                    <form method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="video_id" value="<?= $editVideo['VideoID'] ?>">
                        <?php include __DIR__ . '/video_form_fields.php'; ?>
                        <div class="mt-3 d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Değişiklikleri Kaydet</button>
                            <a href="video_detail.php?id=<?= $editVideo['VideoID'] ?>" class="btn btn-secondary">İptal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/footer.php'; ?>
