<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$stmt = $conn->prepare("
    SELECT v.*, c.CategoryName,
           (SELECT COUNT(*) FROM Likes l WHERE l.VideoID = v.VideoID) AS LikeCount,
           (SELECT COUNT(*) FROM Comments cm WHERE cm.VideoID = v.VideoID) AS CommentCount
    FROM Videos v
    LEFT JOIN Categories c ON v.CategoryID = c.CategoryID
    WHERE v.UploaderID = ?
    ORDER BY v.CreatedAt DESC
");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$videos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include_once __DIR__ . '/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h1 class="page-title mb-0"><i class="bi bi-person-video3 text-danger"></i> Videolarım</h1>
        <a href="upload.php" class="btn btn-danger"><i class="bi bi-cloud-upload"></i> Yeni Video Yükle</a>
    </div>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <i class="bi bi-trash"></i> Video silindi.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($videos)): ?>
        <div class="playlist-empty">
            <i class="bi bi-camera-video" style="font-size:4rem; opacity:0.25;"></i>
            <h5 class="mt-3 text-muted">Henüz video yüklemediniz</h5>
            <a href="upload.php" class="btn btn-danger mt-2"><i class="bi bi-upload"></i> İlk Videonu Yükle</a>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 g-4">
            <?php foreach ($videos as $video): ?>
                <div class="col">
                    <div class="card video-card h-100 user-video-manage-card">
                        <a href="video_detail.php?id=<?= $video['VideoID'] ?>" class="text-decoration-none text-dark">
                            <?php if (!empty($video['ThumbnailURL'])): ?>
                                <img src="<?= htmlspecialchars($video['ThumbnailURL'], ENT_QUOTES, 'UTF-8') ?>" class="card-img-top" alt="<?= htmlspecialchars($video['Title'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <div class="thumbnail-placeholder"><i class="bi bi-play-circle text-white" style="font-size:3rem;opacity:.6;"></i></div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h6 class="card-title"><?= htmlspecialchars($video['Title'], ENT_QUOTES, 'UTF-8') ?></h6>
                                <div class="card-stats d-flex justify-content-between align-items-center mt-2">
                                    <span><?= $video['CategoryName'] ? htmlspecialchars($video['CategoryName'], ENT_QUOTES, 'UTF-8') : 'Kategorisiz' ?></span>
                                    <span><i class="bi bi-eye"></i> <?= number_format($video['ViewCount']) ?> &nbsp; <i class="bi bi-heart-fill text-danger"></i> <?= number_format($video['LikeCount']) ?></span>
                                </div>
                            </div>
                        </a>
                        <div class="card-footer user-video-actions">
                            <a href="user_video_edit.php?id=<?= $video['VideoID'] ?>" class="btn btn-outline-warning btn-sm w-100 mb-2">
                                <i class="bi bi-pencil-square"></i> Düzenle
                            </a>
                            <form method="POST" action="user_video_delete.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="video_id" value="<?= $video['VideoID'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Bu videoyu silmek istediğinize emin misiniz?')">
                                    <i class="bi bi-trash"></i> Sil
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include_once __DIR__ . '/footer.php'; ?>
