<?php
require_once 'config.php';
session_start();

// 要求身份验证
requireAuth();

// 验证 CSRF Token
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    die('错误：CSRF 验证失败');
}

// 增加 PHP 上传限制（如果服务器允许）
@ini_set('upload_max_filesize', '100M');
@ini_set('post_max_size', '100M');
@ini_set('max_execution_time', '300');
@ini_set('max_input_time', '300');

// 验证目标目录
$requestedDir = $_POST['dir'] ?? '';
$targetDir = validatePath($requestedDir);

if ($targetDir === false) {
    die('错误：非法的目录访问');
}

if (!is_writable($targetDir)) {
    die('错误：目标目录不可写');
}

$uploadedFiles = [];
$errors = [];

// 获取上传错误信息
function getUploadErrorMessage($errorCode) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => '文件大小超过 php.ini 中 upload_max_filesize 的限制',
        UPLOAD_ERR_FORM_SIZE => '文件大小超过表单中 MAX_FILE_SIZE 的限制',
        UPLOAD_ERR_PARTIAL => '文件只上传了一部分',
        UPLOAD_ERR_NO_FILE => '没有文件被上传',
        UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
        UPLOAD_ERR_CANT_WRITE => '文件写入失败',
        UPLOAD_ERR_EXTENSION => '文件上传被 PHP 扩展阻止'
    ];
    return $errors[$errorCode] ?? '未知错误';
}

// 格式化文件大小
function formatSize($size) {
    $units = ['B', 'KB', 'MB', 'GB'];
    for ($i = 0; $size > 1024 && $i < 3; $i++) $size /= 1024;
    return round($size, 2) . ' ' . $units[$i];
}

if (isset($_FILES['files'])) {
    foreach ($_FILES['files']['tmp_name'] as $key => $tmpName) {
        $fileName = $_FILES['files']['name'][$key];
        $fileError = $_FILES['files']['error'][$key];
        $fileSize = $_FILES['files']['size'][$key];
        
        // 检查上传错误
        if ($fileError !== UPLOAD_ERR_OK) {
            $errorMsg = getUploadErrorMessage($fileError);
            $errors[] = "{$fileName}: {$errorMsg}";
            continue;
        }
        
        // 检查文件大小（0 字节）
        if ($fileSize === 0) {
            $errors[] = "{$fileName}: 文件大小为 0，无法上传";
            continue;
        }
        
        // 检查文件大小限制
        if ($fileSize > MAX_UPLOAD_SIZE) {
            $errors[] = "{$fileName}: 文件大小超过限制";
            continue;
        }
        
        // 验证文件扩展名
        $extValid = validateFileExtension($fileName);
        if (!$extValid) {
            $errors[] = "{$fileName}: 不允许的文件类型";
            logAction('upload_failed', "File rejected (extension): {$fileName}");
            continue;
        }
        
        // 验证 MIME 类型（传入原始文件名用于扩展名检查）
        $mimeValid = validateFileMimeType($tmpName, $fileName);
        if (!$mimeValid) {
            $errors[] = "{$fileName}: 文件类型验证失败";
            logAction('upload_failed', "File rejected (MIME): {$fileName}");
            continue;
        }
        
        // 生成安全的文件名
        $safeFileName = generateSafeFilename($fileName);
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $safeFileName;
        
        // 移动上传的文件
        if (move_uploaded_file($tmpName, $targetPath)) {
            // 设置文件权限（禁止执行）
            chmod($targetPath, 0644);
            
            $uploadedFiles[] = [
                'name' => $safeFileName,
                'size' => formatSize($fileSize),
                'original' => $fileName
            ];
            
            logAction('upload', "Uploaded file: {$fileName} as {$safeFileName}");
        } else {
            $errors[] = "{$fileName}: 移动文件失败，请检查目录权限";
        }
    }
}

// 返回结果页面
?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="UTF-8">
    <title>上传结果</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .success { color: #27ae60; margin-bottom: 10px; }
        .error { color: #e74c3c; margin-bottom: 10px; }
        .btn { padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>📤 上传结果</h2>
        
        <?php if (!empty($uploadedFiles)): ?>
            <h3 class="success">✅ 成功上传 <?= count($uploadedFiles) ?> 个文件：</h3>
            <ul>
                <?php foreach ($uploadedFiles as $file): ?>
                    <li class="success">
                        <?= e($file['original']) ?> → <?= e($file['name']) ?> (<?= $file['size'] ?>)
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <h3 class="error">❌ 上传失败：</h3>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li class="error"><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        
        <p>
            <a href="index.php?dir=<?= urlencode($targetDir) ?>" class="btn">🔙 返回文件列表</a>
        </p>
    </div>
</body>
</html>