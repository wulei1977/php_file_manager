<?php
require_once 'config.php';
session_start();

// 要求身份验证
requireAuth();

// 验证文件路径
$requestedFile = $_GET['file'] ?? '';
$file = validatePath($requestedFile);

// 验证文件存在
if ($file === false || !file_exists($file) || !is_file($file)) {
    header('HTTP/1.0 404 Not Found');
    die('文件不存在或访问被拒绝');
}

// 获取文件信息
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$fileName = basename($file);
$fileSize = filesize($file);

// 设置正确的 MIME 类型
$mimeTypes = [
    // 图片
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'svg' => 'image/svg+xml',
    'bmp' => 'image/bmp',
    'webp' => 'image/webp',
    'ico' => 'image/x-icon',
    
    // 视频
    'mp4' => 'video/mp4',
    'avi' => 'video/x-msvideo',
    'mov' => 'video/quicktime',
    'wmv' => 'video/x-ms-wmv',
    'flv' => 'video/x-flv',
    'webm' => 'video/webm',
    'mkv' => 'video/x-matroska',
    
    // 音频
    'mp3' => 'audio/mpeg',
    'wav' => 'audio/wav',
    'ogg' => 'audio/ogg',
    'aac' => 'audio/aac',
    'flac' => 'audio/flac',
    'm4a' => 'audio/mp4',
];

$mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';

// 检查是否为视频或音频文件
$isMedia = in_array($ext, ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', 'mp3', 'wav', 'ogg', 'aac', 'flac', 'm4a']);

// 处理 Range 请求（用于视频/音频流）
$start = 0;
$end = $fileSize - 1;
$length = $fileSize;

if ($isMedia && isset($_SERVER['HTTP_RANGE'])) {
    // 解析 Range 头
    if (preg_match('/bytes=(\d+)-(\d*)/', $_SERVER['HTTP_RANGE'], $matches)) {
        $start = intval($matches[1]);
        if (!empty($matches[2])) {
            $end = intval($matches[2]);
        }
        
        // 验证范围
        if ($start > $end || $start >= $fileSize || $end >= $fileSize) {
            header('HTTP/1.1 416 Requested Range Not Satisfiable');
            header('Content-Range: bytes */' . $fileSize);
            exit;
        }
        
        $length = $end - $start + 1;
        
        // 发送 206 Partial Content 响应
        header('HTTP/1.1 206 Partial Content');
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $fileSize);
    } else {
        header('HTTP/1.1 200 OK');
    }
} else {
    header('HTTP/1.1 200 OK');
}

// 设置通用响应头
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . $length);
header('Content-Disposition: inline; filename="' . $fileName . '"');
header('Accept-Ranges: bytes');
header('Cache-Control: public, max-age=3600');

// 禁用输出缓冲
if (ob_get_level()) {
    ob_end_clean();
}

// 打开文件并输出指定范围的内容
$fp = fopen($file, 'rb');
if ($fp === false) {
    header('HTTP/1.0 500 Internal Server Error');
    die('无法读取文件');
}

// 移动到起始位置
if ($start > 0) {
    fseek($fp, $start);
}

// 分块输出文件内容
$bufferSize = 8192; // 8KB 缓冲区
$bytesRemaining = $length;

while (!feof($fp) && $bytesRemaining > 0) {
    $bytesToRead = min($bufferSize, $bytesRemaining);
    $buffer = fread($fp, $bytesToRead);
    
    if ($buffer === false) {
        break;
    }
    
    echo $buffer;
    flush();
    
    $bytesRemaining -= strlen($buffer);
}

fclose($fp);
exit;
