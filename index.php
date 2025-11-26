<?php
require_once 'config.php';
session_start();

// 要求身份验证
requireAuth();

// 验证并获取当前目录
$requestedDir = $_GET['dir'] ?? ALLOWED_ROOT;
$currentDir = validatePath($requestedDir);

if ($currentDir === false) {
    die('错误：非法的目录访问');
}

// 生成 CSRF Token
$csrfToken = generateCSRFToken();

function formatSize($size) {
    $units = ['B', 'KB', 'MB', 'GB'];
    for ($i = 0; $size > 1024 && $i < 3; $i++) $size /= 1024;
    return round($size, 2) . ' ' . $units[$i];
}

function getFileIcon($file) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $icons = [
        'txt' => '📄', 'php' => '🐘', 'html' => '🌐', 'css' => '🎨', 'js' => '⚡',
        'jpg' => '🖼️', 'jpeg' => '🖼️', 'png' => '🖼️', 'gif' => '🖼️', 'svg' => '🖼️',
        'mp4' => '🎬', 'avi' => '🎬', 'mov' => '🎬', 'mp3' => '🎵', 'wav' => '🎵',
        'pdf' => '📕', 'zip' => '📦', 'rar' => '📦',
        'md' => '📝', 'markdown' => '📝'
    ];
    return $icons[$ext] ?? '📄';
}

function return_bytes($val) {
    $val = trim($val);
    $last = strtolower($val[strlen($val)-1]);
    $val = (int)$val;
    switch($last) {
        case 'g': $val *= 1024;
        case 'm': $val *= 1024;
        case 'k': $val *= 1024;
    }
    return $val;
}
?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>文件管理器</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: #2c3e50; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .toolbar { background: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .file-list { background: white; border-radius: 5px; overflow: hidden; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .file-item { display: flex; align-items: center; padding: 12px 15px; border-bottom: 1px solid #eee; transition: background 0.2s; }
        .file-item:hover { background: #f8f9fa; }
        .file-icon { font-size: 20px; margin-right: 10px; }
        .file-name { flex: 1; }
        .file-size { width: 100px; text-align: right; color: #666; font-size: 14px; }
        .file-actions { width: 150px; text-align: right; }
        .btn { padding: 5px 10px; margin: 0 2px; border: none; border-radius: 3px; cursor: pointer; text-decoration: none; font-size: 12px; }
        .btn-primary { background: #3498db; color: white; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-success { background: #27ae60; color: white; }
        .btn-warning { background: #f39c12; color: white; }
        .upload-form { margin-bottom: 15px; }
        .upload-form input[type="file"] { margin-right: 10px; }
        .breadcrumb { margin-bottom: 15px; }
        .breadcrumb a { color: #3498db; text-decoration: none; margin-right: 5px; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 10% auto; padding: 20px; border-radius: 5px; width: 80%; max-width: 600px; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .close { font-size: 28px; font-weight: bold; cursor: pointer; color: #aaa; }
        .close:hover { color: #000; }
        .folder-list { max-height: 400px; overflow-y: auto; border: 1px solid #ddd; border-radius: 3px; }
        .folder-item { padding: 10px; border-bottom: 1px solid #eee; cursor: pointer; transition: background 0.2s; }
        .folder-item:hover { background: #f8f9fa; }
        .folder-item.selected { background: #e3f2fd; }
        
        /* 悬浮提示样式 */
        .tooltip-wrapper { position: relative; display: inline-block; }
        .tooltip { visibility: hidden; position: absolute; z-index: 100; background-color: rgba(0, 0, 0, 0.85); color: white; text-align: center; padding: 6px 10px; border-radius: 4px; font-size: 12px; white-space: nowrap; bottom: 125%; left: 50%; transform: translateX(-50%); opacity: 0; transition: opacity 0.3s, visibility 0.3s; }
        .tooltip::after { content: ""; position: absolute; top: 100%; left: 50%; margin-left: -5px; border-width: 5px; border-style: solid; border-color: rgba(0, 0, 0, 0.85) transparent transparent transparent; }
        .tooltip-wrapper:hover .tooltip { visibility: visible; opacity: 1; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📁 文件管理器</h1>
            <div style="text-align: right;">
                <span style="color: #ecf0f1; margin-right: 15px;">👤 <?= e($_SESSION['username']) ?></span>
                <a href="logout.php" style="color: #ecf0f1; text-decoration: none; padding: 5px 15px; background: rgba(255,255,255,0.2); border-radius: 3px;">🚪 退出</a>
            </div>
        </div>
        
        <div class="toolbar">
            <div class="breadcrumb">
                <strong>当前路径:</strong>
                <?php
                $parts = explode(DIRECTORY_SEPARATOR, $currentDir);
                $path = '';
                foreach ($parts as $i => $part) {
                    if ($part) {
                        $path .= $part . DIRECTORY_SEPARATOR;
                        echo '<a href="?dir=' . urlencode($path) . '">' . htmlspecialchars($part) . '</a> / ';
                    }
                }
                ?>
            </div>
            
            <form class="upload-form" method="post" enctype="multipart/form-data" action="upload.php" onsubmit="return validateUpload()">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="dir" value="<?= e($currentDir) ?>">
                <input type="file" name="files[]" multiple id="fileInput">
                <button type="submit" class="btn btn-success">📤 上传文件</button>
                <small style="color: #666; margin-left: 10px;">
                    最大: <?= ini_get('upload_max_filesize') ?> / 文件, <?= ini_get('post_max_size') ?> / 总计
                </small>
            </form>
            
            <form style="display: inline-block;" method="post" action="actions.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="dir" value="<?= e($currentDir) ?>">
                <input type="text" name="folder_name" placeholder="新文件夹名称" style="padding: 5px;" pattern="[a-zA-Z0-9_\-\u4e00-\u9fa5]+" title="只能包含字母、数字、下划线、连字符和中文">
                <button type="submit" name="action" value="create_folder" class="btn btn-primary">📁 创建文件夹</button>
            </form>
        </div>

        <div class="file-list">
            <?php if (dirname($currentDir) !== $currentDir): ?>
            <div class="file-item">
                <div class="file-icon">📁</div>
                <div class="file-name">
                    <a href="?dir=<?= urlencode(dirname($currentDir)) ?>" style="text-decoration: none; color: #2c3e50;">
                        <strong>.. (上级目录)</strong>
                    </a>
                </div>
                <div class="file-size"></div>
                <div class="file-actions"></div>
            </div>
            <?php endif; ?>

            <?php
            $files = scandir($currentDir);
            $directories = [];
            $regularFiles = [];

            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                $fullPath = $currentDir . DIRECTORY_SEPARATOR . $file;
                if (is_dir($fullPath)) {
                    $directories[] = $file;
                } else {
                    $regularFiles[] = $file;
                }
            }

            sort($directories);
            sort($regularFiles);

            // 显示文件夹
            foreach ($directories as $dir):
                $fullPath = $currentDir . DIRECTORY_SEPARATOR . $dir;
            ?>
            <div class="file-item">
                <div class="file-icon">📁</div>
                <div class="file-name">
                    <a href="?dir=<?= urlencode($fullPath) ?>" style="text-decoration: none; color: #2c3e50;">
                        <strong><?= htmlspecialchars($dir) ?></strong>
                    </a>
                </div>
                <div class="file-size">文件夹</div>
                <div class="file-actions">
                    <span class="tooltip-wrapper">
                        <button onclick="openMoveModal('<?= htmlspecialchars($dir, ENT_QUOTES) ?>', 'folder')" class="btn btn-warning">📦</button>
                        <span class="tooltip">移动文件夹</span>
                    </span>
                    <form style="display: inline;" method="post" action="actions.php" onsubmit="return confirm('确定删除此文件夹？')">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="dir" value="<?= e($currentDir) ?>">
                        <input type="hidden" name="file" value="<?= e($dir) ?>">
                        <span class="tooltip-wrapper">
                            <button type="submit" name="action" value="delete" class="btn btn-danger">🗑️</button>
                            <span class="tooltip">删除文件夹</span>
                        </span>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>

            <?php
            // 显示文件
            foreach ($regularFiles as $file):
                $fullPath = $currentDir . DIRECTORY_SEPARATOR . $file;
                $size = filesize($fullPath);
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'svg']);
                $isVideo = in_array($ext, ['mp4', 'avi', 'mov', 'wmv']);
                $isAudio = in_array($ext, ['mp3', 'wav', 'ogg']);
                $isMarkdown = in_array($ext, ['md', 'markdown']);
                $isText = in_array($ext, ['txt', 'php', 'html', 'css', 'js', 'json', 'xml']);
            ?>
            <div class="file-item">
                <div class="file-icon"><?= getFileIcon($file) ?></div>
                <div class="file-name">
                    <?php if ($isImage || $isVideo || $isAudio): ?>
                        <a href="viewer.php?file=<?= urlencode($fullPath) ?>" style="text-decoration: none; color: #2c3e50;">
                            <?= htmlspecialchars($file) ?>
                        </a>
                    <?php elseif ($isMarkdown): ?>
                        <a href="markdown_viewer.php?file=<?= urlencode($fullPath) ?>" style="text-decoration: none; color: #2c3e50;">
                            <?= htmlspecialchars($file) ?>
                        </a>
                    <?php elseif ($isText): ?>
                        <a href="editor.php?file=<?= urlencode($fullPath) ?>" style="text-decoration: none; color: #2c3e50;">
                            <?= htmlspecialchars($file) ?>
                        </a>
                    <?php else: ?>
                        <?= htmlspecialchars($file) ?>
                    <?php endif; ?>
                </div>
                <div class="file-size"><?= formatSize($size) ?></div>
                <div class="file-actions">
                    <span class="tooltip-wrapper">
                        <a href="serve_file.php?file=<?= urlencode($fullPath) ?>" download="<?= htmlspecialchars($file) ?>" class="btn btn-primary">⬇️</a>
                        <span class="tooltip">下载文件</span>
                    </span>
                    <span class="tooltip-wrapper">
                        <button onclick="openMoveModal('<?= htmlspecialchars($file, ENT_QUOTES) ?>', 'file')" class="btn btn-warning">📦</button>
                        <span class="tooltip">移动文件</span>
                    </span>
                    <form style="display: inline;" method="post" action="actions.php" onsubmit="return confirm('确定删除此文件？')">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="dir" value="<?= e($currentDir) ?>">
                        <input type="hidden" name="file" value="<?= e($file) ?>">
                        <span class="tooltip-wrapper">
                            <button type="submit" name="action" value="delete" class="btn btn-danger">🗑️</button>
                            <span class="tooltip">删除文件</span>
                        </span>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 移动文件模态框 -->
    <div id="moveModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📦 移动文件</h3>
                <span class="close" onclick="closeMoveModal()">&times;</span>
            </div>
            <p>选择目标文件夹：<strong id="selectedFileName"></strong></p>
            <div class="folder-list" id="folderList">
                <!-- 文件夹列表将通过JavaScript动态加载 -->
            </div>
            <div style="margin-top: 20px; text-align: right;">
                <button onclick="closeMoveModal()" class="btn" style="background: #95a5a6;">取消</button>
                <button onclick="confirmMove()" class="btn btn-success">确认移动</button>
            </div>
        </div>
    </div>

    <script>
        let selectedFile = '';
        let selectedType = '';
        let selectedTargetDir = '';
        const currentDir = <?= json_encode($currentDir) ?>;

        function openMoveModal(fileName, type) {
            selectedFile = fileName;
            selectedType = type;
            selectedTargetDir = '';
            document.getElementById('selectedFileName').textContent = fileName;
            document.getElementById('moveModal').style.display = 'block';
            loadFolders();
        }

        function closeMoveModal() {
            document.getElementById('moveModal').style.display = 'none';
        }

        function loadFolders() {
            fetch('get_folders.php?dir=' + encodeURIComponent(currentDir))
                .then(response => response.json())
                .then(folders => {
                    const folderList = document.getElementById('folderList');
                    folderList.innerHTML = '';
                    
                    folders.forEach(folder => {
                        const div = document.createElement('div');
                        div.className = 'folder-item';
                        div.textContent = '📁 ' + folder.name;
                        div.onclick = function() {
                            document.querySelectorAll('.folder-item').forEach(el => el.classList.remove('selected'));
                            div.classList.add('selected');
                            selectedTargetDir = folder.path;
                        };
                        folderList.appendChild(div);
                    });
                })
                .catch(error => {
                    console.error('加载文件夹失败:', error);
                    alert('加载文件夹列表失败');
                });
        }

        function confirmMove() {
            if (!selectedTargetDir) {
                alert('请选择目标文件夹');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'actions.php';

            const fields = {
                'csrf_token': '<?= e($csrfToken) ?>',
                'action': 'move',
                'dir': currentDir,
                'file': selectedFile,
                'target_dir': selectedTargetDir
            };

            for (const key in fields) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = fields[key];
                form.appendChild(input);
            }

            document.body.appendChild(form);
            form.submit();
        }

        // 点击模态框外部关闭
        window.onclick = function(event) {
            const modal = document.getElementById('moveModal');
            if (event.target === modal) {
                closeMoveModal();
            }
        }

        // 上传文件验证
        function validateUpload() {
            const fileInput = document.getElementById('fileInput');
            const files = fileInput.files;
            
            if (files.length === 0) {
                alert('请选择要上传的文件');
                return false;
            }

            // 获取 PHP 配置的最大上传大小（转换为字节）
            const maxFileSize = <?= return_bytes(ini_get('upload_max_filesize')) ?>;
            const maxPostSize = <?= return_bytes(ini_get('post_max_size')) ?>;
            
            let totalSize = 0;
            const oversizedFiles = [];
            
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                totalSize += file.size;
                
                if (file.size > maxFileSize) {
                    oversizedFiles.push(file.name + ' (' + formatBytes(file.size) + ')');
                }
            }
            
            if (oversizedFiles.length > 0) {
                alert('以下文件超过单个文件大小限制 (' + formatBytes(maxFileSize) + '):\n\n' + oversizedFiles.join('\n'));
                return false;
            }
            
            if (totalSize > maxPostSize) {
                alert('所有文件总大小 (' + formatBytes(totalSize) + ') 超过限制 (' + formatBytes(maxPostSize) + ')');
                return false;
            }
            
            return true;
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
    </script>
</body>
</html>