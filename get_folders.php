<?php
require_once 'config.php';
session_start();

// 要求身份验证
requireAuth();

header('Content-Type: application/json');

// 验证目录路径
$requestedDir = $_GET['dir'] ?? '';
$currentDir = validatePath($requestedDir);

if ($currentDir === false) {
    echo json_encode(['error' => '非法的目录访问']);
    exit;
}

$folders = [];

// 添加上级目录
$parentDir = dirname($currentDir);
if ($parentDir !== $currentDir) {
    $folders[] = [
        'name' => '.. (上级目录)',
        'path' => $parentDir
    ];
}

// 扫描当前目录
$files = scandir($currentDir);
foreach ($files as $file) {
    if ($file === '.' || $file === '..') continue;
    
    $fullPath = $currentDir . DIRECTORY_SEPARATOR . $file;
    if (is_dir($fullPath)) {
        $folders[] = [
            'name' => $file,
            'path' => $fullPath
        ];
    }
}

// 扫描根目录的其他文件夹（可选）
$rootDir = dirname(__FILE__);
if ($currentDir !== $rootDir) {
    $rootFiles = scandir($rootDir);
    foreach ($rootFiles as $file) {
        if ($file === '.' || $file === '..') continue;
        
        $fullPath = $rootDir . DIRECTORY_SEPARATOR . $file;
        if (is_dir($fullPath) && $fullPath !== $currentDir) {
            // 检查是否已经在列表中
            $exists = false;
            foreach ($folders as $folder) {
                if ($folder['path'] === $fullPath) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $folders[] = [
                    'name' => '📍 ' . $file . ' (根目录)',
                    'path' => $fullPath
                ];
            }
        }
    }
}

echo json_encode($folders);
