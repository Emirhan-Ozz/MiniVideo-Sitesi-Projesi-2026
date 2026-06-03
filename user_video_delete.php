<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_videos.php');
    exit;
}

$videoId = (int)($_POST['video_id'] ?? 0);
if ($videoId <= 0) {
    header('Location: my_videos.php');
    exit;
}

if (($_SESSION['user_role'] ?? '') === 'admin') {
    $del = $conn->prepare("DELETE FROM Videos WHERE VideoID = ?");
    $del->bind_param('i', $videoId);
} else {
    $del = $conn->prepare("DELETE FROM Videos WHERE VideoID = ? AND UploaderID = ?");
    $del->bind_param('ii', $videoId, $_SESSION['user_id']);
}
$del->execute();

header('Location: my_videos.php?deleted=1');
exit;
