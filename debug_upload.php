<?php
require_once 'config.php';
session_start();

// 临时禁用身份验证用于调试
// requireAuth();

?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="UTF-8">
    <title>上传调试</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .result { margin: 20px 0; padding: 15px; background: #f5f5f5; border-radius: 5px; }
        .success { color: #27ae60; }
        .error { color: #e74c3c; }
    </style>
</head>
<body>
    <h1>文件上传调试</h1>
    
    <div class="result">
        <h3>当前配置:</h3>
        <p>STRICT_MIME_CHECK: <?= STRICT_MIME_CHECK ? 'true' : 'false' ?></p>
        <p>fileinfo 扩展: <?= function_exists('finfo_open') ? '已启用' : '未启用' ?></p>
        <p>允许的扩展名数量: <?= count(ALLOWED_EXTENSIONS) ?></p>
    </div>
    
    <div class="result">
        <h3>允许的文件类型:</h3>
        <p><?= implode(', ', ALLOWED_EXTENSIONS) ?></p>
    </div>
    
    <h2>测试文件验证</h2>
    <form method="post">
        <input type="text" name="test_filename" placeholder="输入文件名测试，如: test.pdf" style="padding: 10px; width: 300px;">
        <button type="submit" style="padding: 10px 20px;">测试</button>
    </form>
    
    <?php
    if (isset($_POST['test_filename'])) {
        $testFile = $_POST['test_filename'];
        $ext = strtolower(pathinfo($testFile, PATHINFO_EXTENSION));
        
        echo '<div class="result">';
        echo '<h3>测试结果: ' . htmlspecialchars($testFile) . '</h3>';
        echo '<p>扩展名: ' . htmlspecialchars($ext) . '</p>';
        
        $extValid = validateFileExtension($testFile);
        echo '<p class="' . ($extValid ? 'success' : 'error') . '">';
        echo '扩展名验证: ' . ($extValid ? '✅ 通过' : '❌ 失败');
        echo '</p>';
        
        $mimeValid = validateFileMimeTypeByExtension($testFile);
        echo '<p class="' . ($mimeValid ? 'success' : 'error') . '">';
        echo 'MIME 验证: ' . ($mimeValid ? '✅ 通过' : '❌ 失败');
        echo '</p>';
        
        echo '<p><strong>最终结果: ';
        if ($extValid && $mimeValid) {
            echo '<span class="success">✅ 可以上传</span>';
        } else {
            echo '<span class="error">❌ 无法上传</span>';
        }
        echo '</strong></p>';
        echo '</div>';
    }
    ?>
    
    <h2>测试实际文件</h2>
    <p>选择一个文件测试验证逻辑（不会真正上传）</p>
    <form method="post" enctype="multipart/form-data">
        <input type="file" name="test_file">
        <button type="submit" name="test_real_file">测试文件</button>
    </form>
    
    <?php
    if (isset($_POST['test_real_file']) && isset($_FILES['test_file'])) {
        $file = $_FILES['test_file'];
        
        echo '<div class="result">';
        echo '<h3>实际文件测试</h3>';
        echo '<p>文件名: ' . htmlspecialchars($file['name']) . '</p>';
        echo '<p>大小: ' . number_format($file['size']) . ' 字节</p>';
        echo '<p>临时路径: ' . htmlspecialchars($file['tmp_name']) . '</p>';
        
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        echo '<p>扩展名: ' . htmlspecialchars($ext) . '</p>';
        
        $extValid = validateFileExtension($file['name']);
        echo '<p class="' . ($extValid ? 'success' : 'error') . '">';
        echo '扩展名验证: ' . ($extValid ? '✅ 通过' : '❌ 失败');
        echo '</p>';
        
        $mimeValid = validateFileMimeType($file['tmp_name'], $file['name']);
        echo '<p class="' . ($mimeValid ? 'success' : 'error') . '">';
        echo 'MIME 验证: ' . ($mimeValid ? '✅ 通过' : '❌ 失败');
        echo '</p>';
        
        // 如果启用了 fileinfo，显示检测到的 MIME 类型
        if (function_exists('finfo_open') && STRICT_MIME_CHECK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detectedMime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                echo '<p>检测到的 MIME 类型: ' . htmlspecialchars($detectedMime) . '</p>';
            }
        }
        
        echo '<p><strong>最终结果: ';
        if ($extValid && $mimeValid) {
            echo '<span class="success">✅ 可以上传</span>';
        } else {
            echo '<span class="error">❌ 无法上传</span>';
        }
        echo '</strong></p>';
        echo '</div>';
    }
    ?>
</body>
</html>
