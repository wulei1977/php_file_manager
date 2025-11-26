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
$content = file_get_contents($file);
?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Markdown 查看器 - <?= htmlspecialchars($fileName) ?></title>
    <link rel="stylesheet" href="./js/github-markdown.min.css">
    <link rel="stylesheet" href="./js/github.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: #2c3e50; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .toolbar { background: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 10px 20px; margin: 0 5px; border: none; border-radius: 3px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; transition: all 0.2s; }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #229954; }
        .btn-group { display: flex; gap: 5px; }
        .markdown-body { background: white; padding: 40px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); min-height: 400px; }
        .file-info { background: #ecf0f1; padding: 10px 15px; border-radius: 3px; font-size: 14px; color: #555; }
        .raw-content { display: none; background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .raw-content pre { background: #f6f8fa; padding: 16px; border-radius: 6px; overflow-x: auto; white-space: pre-wrap; word-wrap: break-word; font-family: 'Courier New', monospace; font-size: 14px; line-height: 1.5; }
        .view-toggle { display: flex; gap: 5px; }
        .view-toggle .btn { padding: 8px 16px; }
        .view-toggle .btn.active { background: #2c3e50; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📝 Markdown 查看器</h1>
            <div class="file-info">
                <?= htmlspecialchars($fileName) ?>
            </div>
        </div>
        
        <div class="toolbar">
            <div class="btn-group">
                <a href="index.php?dir=<?= urlencode($fileDir) ?>" class="btn btn-secondary">🔙 返回</a>
                <a href="editor.php?file=<?= urlencode($file) ?>" class="btn btn-primary">✏️ 编辑</a>
                <a href="serve_file.php?file=<?= urlencode($file) ?>" download="<?= htmlspecialchars($fileName) ?>" class="btn btn-success">⬇️ 下载</a>
            </div>
            <div class="view-toggle">
                <button class="btn btn-primary active" onclick="switchView('rendered')">📄 渲染视图</button>
                <button class="btn btn-secondary" onclick="switchView('raw')">📋 源码视图</button>
            </div>
        </div>

        <div id="rendered-view" class="markdown-body">
            <!-- Markdown 渲染内容将显示在这里 -->
        </div>

        <div id="raw-view" class="raw-content">
            <pre><?= htmlspecialchars($content) ?></pre>
        </div>
    </div>

    <script src="./js/marked.min.js"></script>
    <script src="./js/core.min.js"></script>
    <script src="./js/javascript.min.js"></script>
    <script src="./js/python.min.js"></script>
    <script src="./js/java.min.js"></script>
    <script src="./js/php.min.js"></script>
    <script src="./js/css.min.js"></script>
    <script src="./js/xml.min.js"></script>
    <script src="./js/bash.min.js"></script>
    <script src="./js/json.min.js"></script>
    <script src="./js/sql.min.js"></script>
    
    <script>
        // Markdown 内容
        const markdownContent = <?= json_encode($content) ?>;

        // 配置 marked
        marked.setOptions({
            highlight: function(code, lang) {
                if (lang && hljs.getLanguage(lang)) {
                    try {
                        return hljs.highlight(code, { language: lang }).value;
                    } catch (err) {}
                }
                return hljs.highlightAuto(code).value;
            },
            breaks: true,
            gfm: true
        });

        // 渲染 Markdown
        document.getElementById('rendered-view').innerHTML = marked.parse(markdownContent);

        // 视图切换
        function switchView(view) {
            const renderedView = document.getElementById('rendered-view');
            const rawView = document.getElementById('raw-view');
            const buttons = document.querySelectorAll('.view-toggle .btn');

            if (view === 'rendered') {
                renderedView.style.display = 'block';
                rawView.style.display = 'none';
                buttons[0].classList.add('active');
                buttons[0].classList.remove('btn-secondary');
                buttons[0].classList.add('btn-primary');
                buttons[1].classList.remove('active');
                buttons[1].classList.remove('btn-primary');
                buttons[1].classList.add('btn-secondary');
            } else {
                renderedView.style.display = 'none';
                rawView.style.display = 'block';
                buttons[1].classList.add('active');
                buttons[1].classList.remove('btn-secondary');
                buttons[1].classList.add('btn-primary');
                buttons[0].classList.remove('active');
                buttons[0].classList.remove('btn-primary');
                buttons[0].classList.add('btn-secondary');
            }
        }
    </script>
</body>
</html>
