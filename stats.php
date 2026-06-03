<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/admin_auth.php';

$viewStats = $conn->query("
    SELECT v.VideoID, v.Title, v.ViewCount,
           COUNT(wh.HistoryID) AS WatchCount
    FROM Videos v
    LEFT JOIN Watch_History wh ON wh.VideoID = v.VideoID
    GROUP BY v.VideoID, v.Title, v.ViewCount
    ORDER BY WatchCount DESC
")->fetch_all(MYSQLI_ASSOC);

$activityLog = $conn->query("
    SELECT 'Video izledi' AS ActionText, 'İzlenme' AS ActionType,
           v.Title, v.VideoID, COALESCE(u.Username, 'Ziyaretçi') AS Username,
           wh.WatchedAt AS ActionDate
    FROM Watch_History wh
    JOIN Videos v ON wh.VideoID = v.VideoID
    LEFT JOIN Users u ON wh.UserID = u.UserID

    UNION ALL

    SELECT 'Video beğendi' AS ActionText, 'Beğeni' AS ActionType,
           v.Title, v.VideoID, COALESCE(u.Username, CONCAT('Ziyaretçi ', l.GuestIP)) AS Username,
           l.CreatedAt AS ActionDate
    FROM Likes l
    JOIN Videos v ON l.VideoID = v.VideoID
    LEFT JOIN Users u ON l.UserID = u.UserID

    UNION ALL

    SELECT 'Yorum yaptı' AS ActionText, 'Yorum' AS ActionType,
           v.Title, v.VideoID, u.Username AS Username,
           c.CreatedAt AS ActionDate
    FROM Comments c
    JOIN Videos v ON c.VideoID = v.VideoID
    JOIN Users u ON c.UserID = u.UserID

    UNION ALL

    SELECT 'Video yükledi' AS ActionText, 'Yükleme' AS ActionType,
           v.Title, v.VideoID, u.Username AS Username,
           v.CreatedAt AS ActionDate
    FROM Videos v
    JOIN Users u ON v.UploaderID = u.UserID

    UNION ALL

    SELECT 'Favorilere ekledi' AS ActionText, 'Favori' AS ActionType,
           v.Title, v.VideoID, u.Username AS Username,
           p.AddedAt AS ActionDate
    FROM Playlists p
    JOIN Videos v ON p.VideoID = v.VideoID
    JOIN Users u ON p.UserID = u.UserID

    ORDER BY ActionDate DESC
    LIMIT 100
")->fetch_all(MYSQLI_ASSOC);

$likeStats = $conn->query("
    SELECT v.VideoID, v.Title, COUNT(l.LikeID) AS LikeCount
    FROM Videos v
    LEFT JOIN Likes l ON l.VideoID = v.VideoID
    GROUP BY v.VideoID, v.Title
    ORDER BY LikeCount DESC
")->fetch_all(MYSQLI_ASSOC);

$totals = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM Videos)        AS total_videos,
        (SELECT COUNT(*) FROM Users)         AS total_users,
        (SELECT COUNT(*) FROM Watch_History) AS total_views,
        (SELECT COUNT(*) FROM Likes)         AS total_likes,
        (SELECT COUNT(*) FROM Comments)      AS total_comments
")->fetch_assoc();

include_once __DIR__ . '/admin_header.php';
?>

<!-- Özet Kartlar -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="fs-3 fw-bold text-primary"><?= $totals['total_videos'] ?></div>
                <div class="small text-muted"><i class="bi bi-collection-play"></i> Video</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="fs-3 fw-bold text-success"><?= $totals['total_users'] ?></div>
                <div class="small text-muted"><i class="bi bi-people"></i> Kullanıcı</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="fs-3 fw-bold text-info"><?= $totals['total_views'] ?></div>
                <div class="small text-muted"><i class="bi bi-eye"></i> İzlenme</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="fs-3 fw-bold text-danger"><?= $totals['total_likes'] ?></div>
                <div class="small text-muted"><i class="bi bi-heart-fill"></i> Beğeni</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="fs-3 fw-bold text-warning"><?= $totals['total_comments'] ?></div>
                <div class="small text-muted"><i class="bi bi-chat-dots"></i> Yorum</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- Video Başına İzlenme -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-bar-chart-line"></i> Video Başına İzlenme
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover admin-table mb-0">
                        <thead>
                            <tr>
                                <th>Video</th>
                                <th class="text-center">İzlenme</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($viewStats)): ?>
                                <tr><td colspan="2" class="text-center text-muted py-3">Henüz izlenme yok.</td></tr>
                            <?php else: ?>
                                <?php
                                $maxViews = max(array_column($viewStats, 'WatchCount')) ?: 1;
                                foreach ($viewStats as $row):
                                    $pct = $maxViews > 0 ? round(($row['WatchCount'] / $maxViews) * 100) : 0;
                                ?>
                                    <tr>
                                        <td>
                                            <a href="video_detail.php?id=<?= $row['VideoID'] ?>"
                                               target="_blank" class="text-decoration-none small">
                                                <?= htmlspecialchars($row['Title'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                            <div class="progress mt-1" style="height:4px;">
                                                <div class="progress-bar bg-info" style="width:<?= $pct ?>%"></div>
                                            </div>
                                        </td>
                                        <td class="text-center fw-bold"><?= $row['WatchCount'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-heart-fill text-danger"></i> Video Başına Beğeni
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover admin-table mb-0">
                        <thead>
                            <tr>
                                <th>Video</th>
                                <th class="text-center">Beğeni</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($likeStats)): ?>
                                <tr><td colspan="2" class="text-center text-muted py-3">Henüz beğeni yok.</td></tr>
                            <?php else: ?>
                                <?php
                                $maxLikes = max(array_column($likeStats, 'LikeCount')) ?: 1;
                                foreach ($likeStats as $row):
                                    $pct = $maxLikes > 0 ? round(($row['LikeCount'] / $maxLikes) * 100) : 0;
                                ?>
                                    <tr>
                                        <td>
                                            <a href="video_detail.php?id=<?= $row['VideoID'] ?>"
                                               target="_blank" class="text-decoration-none small">
                                                <?= htmlspecialchars($row['Title'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                            <div class="progress mt-1" style="height:4px;">
                                                <div class="progress-bar bg-danger" style="width:<?= $pct ?>%"></div>
                                            </div>
                                        </td>
                                        <td class="text-center fw-bold"><?= $row['LikeCount'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-activity"></i> Son Kullanıcı Aktiviteleri
                <small class="text-muted ms-2">Kullanıcının nerede ve ne yaptığı</small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover admin-table mb-0">
                        <thead>
                            <tr>
                                <th>Video / Yer</th>
                                <th>Kullanıcı</th>
                                <th>Eylem</th>
                                <th>Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($activityLog)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">Henüz aktivite kaydı yok.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($activityLog as $row): ?>
                                    <tr>
                                        <td>
                                            <a href="video_detail.php?id=<?= $row['VideoID'] ?>" target="_blank" class="text-decoration-none">
                                                <?= htmlspecialchars($row['Title'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <i class="bi bi-person"></i>
                                                <?= htmlspecialchars($row['Username'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                                $actionClass = 'activity-view';
                                                if ($row['ActionType'] === 'Beğeni') {
                                                    $actionClass = 'activity-like';
                                                } elseif ($row['ActionType'] === 'Yorum') {
                                                    $actionClass = 'activity-comment';
                                                } elseif ($row['ActionType'] === 'Yükleme') {
                                                    $actionClass = 'activity-upload';
                                                } elseif ($row['ActionType'] === 'Favori') {
                                                    $actionClass = 'activity-favorite';
                                                }
                                            ?>
                                            <span class="activity-badge <?= $actionClass ?>">
                                                <?= htmlspecialchars($row['ActionText'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td class="text-muted small">
                                            <?= date('d.m.Y H:i', strtotime($row['ActionDate'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
<?php include_once __DIR__ . '/footer.php'; ?>
