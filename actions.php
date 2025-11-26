<?php
require_once 'config.php';
session_start();

// 要求身份验证
requireAuth();

// 验证 CSRF Token
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    die('错误：CSRF 验证失败');
}

// 验证当前目录
$requestedDir = $_POST['dir'] ?? '';
$currentDir = validatePath($requestedDir);

if ($currentDir === false) {
    die('错误：非法的目录访问');
}

$action = $_POST['action'] ?? '';
$file = $_POST['file'] ?? '';

$message = '';
$success = false;

switch ($action) {
    case 'delete':
        if ($file) {
            // 验证文件名（防止路径遍历）
            if (strpos($file, '..') !== false || strpos($file, '/') !== false || strpos($file, '\\') !== false) {
                $message = "非法的文件名";
                break;
            }
            
            $fullPath = $currentDir . DIRECTORY_SEPARATOR . $file;
            
            // 验证路径
            if (validatePath($fullPath) === false) {
                $message = "非法的文件路径";
                break;
            }
            
            if (is_file($fullPath)) {
                if (unlink($fullPath)) {
                    $message = "文件 '{$file}' 删除成功";
                    $success = true;
                    logAction('delete_file', "Deleted file: {$fullPath}");
                } else {
                    $message = "删除文件失败";
                }
            } elseif (is_dir($fullPath)) {
                if (rmdir($fullPath)) {
                    $message = "文件夹 '{$file}' 删除成功";
                    $success = true;
                    logAction('delete_folder', "Deleted folder: {$fullPath}");
                } else {
                    $message = "删除文件夹失败（请确保文件夹为空）";
                }
            }
        }
        break;
        
    case 'create_folder':
        $folderName = $_POST['folder_name'] ?? '';
        
        // 验证文件夹名称
        if (empty($folderName)) {
            $message = "文件夹名称不能为空";
            break;
        }
        
        // 只允许字母、数字、下划线、连字符和中文
        if (!preg_match('/^[a-zA-Z0-9_\-\x{4e00}-\x{9fa5}]+$/u', $folderName)) {
            $message = "文件夹名称只能包含字母、数字、下划线、连字符和中文";
            break;
        }
        
        // 防止路径遍历
        if (strpos($folderName, '..') !== false || strpos($folderName, '/') !== false || strpos($folderName, '\\') !== false) {
            $message = "文件夹名称不能包含特殊字符";
            break;
        }
        
        $folderPath = $currentDir . DIRECTORY_SEPARATOR . $folderName;
        
        // 验证路径
        if (strpos(realpath(dirname($folderPath)), ALLOWED_ROOT) !== 0) {
            $message = "非法的路径";
            break;
        }
        
        if (!file_exists($folderPath)) {
            if (mkdir($folderPath, 0755)) {
                $message = "文件夹 '{$folderName}' 创建成功";
                $success = true;
                logAction('create_folder', "Created folder: {$folderPath}");
            } else {
                $message = "创建文件夹失败";
            }
        } else {
            $message = "文件夹已存在";
        }
        break;
        
    case 'rename':
        $newName = $_POST['new_name'] ?? '';
        if ($file && $newName) {
            $oldPath = $currentDir . DIRECTORY_SEPARATOR . $file;
            $newPath = $currentDir . DIRECTORY_SEPARATOR . $newName;
            if (rename($oldPath, $newPath)) {
                $message = "重命名成功";
                $success = true;
            } else {
                $message = "重命名失败";
            }
        }
        break;
        
    case 'move':
        $requestedTargetDir = $_POST['target_dir'] ?? '';
        
        // 验证文件名
        if (strpos($file, '..') !== false || strpos($file, '/') !== false || strpos($file, '\\') !== false) {
            $message = "非法的文件名";
            break;
        }
        
        // 验证目标目录
        $targetDir = validatePath($requestedTargetDir);
        
        if ($file && $targetDir !== false) {
            if (!is_dir($targetDir)) {
                $message = "目标文件夹不存在";
                break;
            }
            
            $sourcePath = $currentDir . DIRECTORY_SEPARATOR . $file;
            $targetPath = $targetDir . DIRECTORY_SEPARATOR . $file;
            
            // 验证源路径
            if (validatePath($sourcePath) === false) {
                $message = "非法的源文件路径";
                break;
            }
            
            // 检查源文件是否存在
            if (!file_exists($sourcePath)) {
                $message = "源文件不存在";
                break;
            }
            
            // 检查目标位置是否已存在同名文件
            if (file_exists($targetPath)) {
                $message = "目标位置已存在同名文件或文件夹";
                break;
            }
            
            // 检查是否移动到自己的子目录（针对文件夹）
            if (is_dir($sourcePath) && strpos(realpath($targetDir), realpath($sourcePath)) === 0) {
                $message = "不能将文件夹移动到自己的子目录中";
                break;
            }
            
            if (rename($sourcePath, $targetPath)) {
                $message = (is_dir($targetPath) ? "文件夹" : "文件") . " '{$file}' 移动成功";
                $success = true;
                logAction('move', "Moved {$sourcePath} to {$targetPath}");
            } else {
                $message = "移动失败，请检查权限";
            }
        } else {
            $message = "参数不完整或路径非法";
        }
        break;
}
?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="UTF-8">
    <title>操作结果</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .success { color: #27ae60; }
        .error { color: #e74c3c; }
        .btn { padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>⚙️ 操作结果</h2>
        
        <?php if ($message): ?>
            <p class="<?= $success ? 'success' : 'error' ?>">
                <?= $success ? '✅' : '❌' ?> <?= e($message) ?>
            </p>
        <?php endif; ?>
        
        <p>
            <a href="index.php?dir=<?= urlencode($currentDir) ?>" class="btn">🔙 返回文件列表</a>
        </p>
    </div>
</body>
</html>