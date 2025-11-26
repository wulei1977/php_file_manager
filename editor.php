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

if (!is_readable($file)) {
    die('文件不可读');
}

// 检查文件是否可编辑
if (!isEditable($file)) {
    die('此文件类型不允许编辑');
}

$content = '';
$message = '';

// 处理保存
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    // 验证 CSRF Token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        die('错误：CSRF 验证失败');
    }
    
    $newContent = $_POST['content'] ?? '';
    
    if (is_writable($file)) {
        // 备份原文件
        $backupFile = $file . '.backup.' . time();
        copy($file, $backupFile);
        
        if (file_put_contents($file, $newContent) !== false) {
            $message = '✅ 文件保存成功';
            logAction('edit_file', "Edited file: {$file}");
            
            // 删除备份
            @unlink($backupFile);
        } else {
            $message = '❌ 文件保存失败';
            // 恢复备份
            if (file_exists($backupFile)) {
                copy($backupFile, $file);
                @unlink($backupFile);
            }
        }
    } else {
        $message = '❌ 文件不可写';
    }
}

$content = file_get_contents($file);
$fileName = basename($file);
$fileDir = dirname($file);
$csrfToken = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="UTF-8">
    <title>编辑文件 - <?= htmlspecialchars($fileName) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: #2c3e50; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .toolbar { background: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .editor-container { background: white; border-radius: 5px; padding: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        textarea { width: 100%; height: 500px; font-family: 'Courier New', monospace; font-size: 14px; border: 1px solid #ddd; padding: 10px; resize: vertical; }
        .btn { padding: 10px 20px; margin: 5px; border: none; border-radius: 3px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #27ae60; color: white; }
        .btn-secondary { background: #95a5a6; color: white; }
        .message { padding: 10px; margin-bottom: 15px; border-radius: 3px; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .file-info { background: #ecf0f1; padding: 10px; border-radius: 3px; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📝 文本编辑器</h1>
        </div>
        
        <div class="toolbar">
            <a href="index.php?dir=<?= urlencode($fileDir) ?>" class="btn btn-secondary">🔙 返回文件列表</a>
            <button type="submit" form="editor-form" class="btn btn-success">💾 保存文件</button>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
                <?= e($message) ?>
            </div>
        <?php endif; ?>
        
        <div class="editor-container">
            <div class="file-info">
                <strong>文件路径:</strong> <?= e($file) ?><br>
                <strong>文件大小:</strong> <?= number_format(strlen($content)) ?> 字符<br>
                <strong>编码:</strong> UTF-8
            </div>
            
            <form id="editor-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="save">
                <textarea name="content" placeholder="在此编辑文件内容..."><?= e($content) ?></textarea>
            </form>
        </div>
    </div>
    
    <script>
        // 添加快捷键支持
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                document.getElementById('editor-form').submit();
            }
        });
        
        // 自动保存提醒
        let originalContent = document.querySelector('textarea').value;
        let hasChanges = false;
        
        document.querySelector('textarea').addEventListener('input', function() {
            hasChanges = this.value !== originalContent;
        });
        
        window.addEventListener('beforeunload', function(e) {
            if (hasChanges) {
                e.preventDefault();
                e.returnValue = '您有未保存的更改，确定要离开吗？';
            }
        });
    </script>
</body>
</html>