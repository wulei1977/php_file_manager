<?php
require_once 'config.php';
session_start();

// 要求身份验证
requireAuth();

// 验证文件路径
$requestedFile = $_GET['file'] ?? '';
$file = validatePath($requestedFile);

if ($file === false) {
    die('错误：非法的文件访问');
}

if (!file_exists($file)) {
    die('文件不存在');
}

if (!is_file($file)) {
    die('不是有效的文件');
}

$fileName = basename($file);
$fileDir = dirname($file);
$fileSize = filesize($file);
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

// 判断文件类型
$isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'bmp', 'webp']);
$isVideo = in_array($ext, ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm']);
$isAudio = in_array($ext, ['mp3', 'wav', 'ogg', 'aac', 'flac']);

function formatSize($size) {
    $units = ['B', 'KB', 'MB', 'GB'];
    for ($i = 0; $size > 1024 && $i < 3; $i++) $size /= 1024;
    return round($size, 2) . ' ' . $units[$i];
}
?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="UTF-8">
    <title>查看文件 - <?= htmlspecialchars($fileName) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: #2c3e50; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .toolbar { background: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .viewer-container { background: white; border-radius: 5px; padding: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); text-align: center; }
        .btn { padding: 10px 20px; margin: 5px; border: none; border-radius: 3px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: white; }
        .btn-secondary { background: #95a5a6; color: white; }
        .file-info { background: #ecf0f1; padding: 15px; border-radius: 3px; margin-bottom: 20px; text-align: left; }
        .media-container { max-width: 100%; margin: 20px 0; }
        .media-container img { max-width: 100%; height: auto; border-radius: 5px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .media-container video { width: 100%; max-height: 600px; border-radius: 5px; background: #000; }
        .media-container audio { width: 100%; max-width: 600px; border-radius: 5px; }
        .not-supported { padding: 40px; color: #666; font-size: 18px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👁️ 文件查看器</h1>
        </div>
        
        <div class="toolbar">
            <a href="index.php?dir=<?= urlencode($fileDir) ?>" class="btn btn-secondary">🔙 返回文件列表</a>
            <a href="serve_file.php?file=<?= urlencode($file) ?>" download="<?= htmlspecialchars($fileName) ?>" class="btn btn-primary">⬇️ 下载文件</a>
        </div>
        
        <div class="viewer-container">
            <div class="file-info">
                <h3>📄 文件信息</h3>
                <p><strong>文件名:</strong> <?= htmlspecialchars($fileName) ?></p>
                <p><strong>文件路径:</strong> <?= htmlspecialchars($file) ?></p>
                <p><strong>文件大小:</strong> <?= formatSize($fileSize) ?></p>
                <p><strong>文件类型:</strong> <?= strtoupper($ext) ?></p>
                <p><strong>修改时间:</strong> <?= date('Y-m-d H:i:s', filemtime($file)) ?></p>
            </div>
            
            <div class="media-container">
                <?php if ($isImage): ?>
                    <h3>🖼️ 图片预览</h3>
                    <img src="serve_file.php?file=<?= urlencode($file) ?>" alt="<?= htmlspecialchars($fileName) ?>">
                    
                <?php elseif ($isVideo): ?>
                    <h3>🎬 视频播放</h3>
                    <video controls preload="metadata" style="max-width: 100%; max-height: 600px;">
                        <source src="serve_file.php?file=<?= urlencode($file) ?>" type="video/<?= $ext === 'mov' ? 'quicktime' : $ext ?>">
                        您的浏览器不支持视频播放。
                    </video>
                    
                <?php elseif ($isAudio): ?>
                    <h3>🎵 音频播放</h3>
                    <audio controls preload="metadata" style="width: 100%; max-width: 600px;">
                        <source src="serve_file.php?file=<?= urlencode($file) ?>" type="audio/<?= $ext === 'mp3' ? 'mpeg' : $ext ?>">
                        您的浏览器不支持音频播放。
                    </audio>
                    
                <?php else: ?>
                    <div class="not-supported">
                        <h3>📄 文件预览</h3>
                        <p>此文件类型不支持在线预览</p>
                        <p>请下载文件后使用相应的应用程序打开</p>
                        <br>
                        <a href="serve_file.php?file=<?= urlencode($file) ?>" download="<?= htmlspecialchars($fileName) ?>" class="btn btn-primary">⬇️ 下载文件</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>