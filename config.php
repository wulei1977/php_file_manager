<?php
/**
 * 安全配置文件
 * 
 * 重要配置说明：
 * 1. ADMIN_PASSWORD_HASH - 管理员密码哈希（必须修改！）
 * 2. ALLOWED_EXTENSIONS - 允许上传的文件类型
 * 3. STRICT_MIME_CHECK - 是否启用严格的 MIME 类型检查
 *    - true: 更安全，但需要 fileinfo 扩展
 *    - false: 兼容性好，仅检查扩展名（推荐用于开发环境）
 */

// 修复 PHP-CGI 环境变量大小写问题（为了兼容我用C#开发的HTTP Server程序）
if (!empty($_SERVER)) {
    foreach ($_SERVER as $key => $value) {
        $upperKey = strtoupper($key);
        if ($key !== $upperKey && !isset($_SERVER[$upperKey])) {
            $_SERVER[$upperKey] = $value;
        }
    }
}

// 定义允许访问的根目录（项目根目录）
define('ALLOWED_ROOT', realpath(__DIR__));

// 定义上传目录
define('UPLOAD_DIR', ALLOWED_ROOT . DIRECTORY_SEPARATOR . 'uploads');

// 管理员密码（请修改为强密码）
// 使用命令生成哈希: php -r "echo password_hash('your_password', PASSWORD_DEFAULT);"
define('ADMIN_PASSWORD_HASH', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); // 默认密码: password

// 允许上传的文件类型（白名单）
define('ALLOWED_EXTENSIONS', [
    'jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg', 'ico',  // 图片
    'mp4', 'avi', 'mov', 'wmv', 'webm', 'mkv', 'flv',          // 视频
    'mp3', 'wav', 'ogg', 'aac', 'flac', 'm4a',                 // 音频
    'txt', 'md', 'markdown', 'log',                            // 文本
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',       // 文档
    'zip', 'rar', '7z', 'tar', 'gz', 'bz2',                    // 压缩包
    'html', 'htm', 'css', 'js', 'json', 'xml',                 // Web 文件（如需要）
    'vue', 'jsx', 'tsx', 'ts'                                  // 前端框架文件（如需要）
]);

// 允许的 MIME 类型
define('ALLOWED_MIME_TYPES', [
    // 图片
    'image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp', 'image/svg+xml', 'image/x-icon',
    // 视频
    'video/mp4', 'video/x-msvideo', 'video/quicktime', 'video/x-ms-wmv', 'video/webm', 'video/x-matroska', 'video/x-flv',
    // 音频
    'audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/aac', 'audio/flac', 'audio/mp4', 'audio/x-wav',
    // 文本
    'text/plain', 'text/markdown', 'text/html', 'text/css', 'text/javascript', 'text/xml',
    // 文档
    'application/pdf', 
    'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    // 压缩包
    'application/zip', 'application/x-rar-compressed', 'application/x-rar', 'application/x-7z-compressed', 
    'application/x-tar', 'application/gzip', 'application/x-bzip2',
    // JSON/XML
    'application/json', 'application/xml',
    // 其他
    'application/octet-stream'  // 通用二进制文件
]);

// 允许编辑的文件类型
define('EDITABLE_EXTENSIONS', [
    'txt', 'md', 'markdown', 'html', 'css', 'js', 'json', 'xml', 'php', 'ini', 'conf'
]);

// 最大上传文件大小（字节）
define('MAX_UPLOAD_SIZE', 100 * 1024 * 1024); // 100MB

// 是否启用严格的 MIME 类型检查
// true: 使用 fileinfo 扩展检测真实的 MIME 类型（更安全，但需要 fileinfo 扩展）
// false: 仅检查文件扩展名（兼容性好，但安全性稍低）
define('STRICT_MIME_CHECK', false);

// 会话配置（必须在 session_start() 之前调用）
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', 1);
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
}

// 错误报告（生产环境应设置为 0）
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// 创建上传目录
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

/**
 * 验证路径是否在允许的范围内
 */
function validatePath($path) {
    if (empty($path)) {
        return false;
    }
    
    $realPath = realpath($path);
    
    // 检查路径是否存在
    if ($realPath === false) {
        return false;
    }
    
    // 检查路径是否在允许的根目录内
    if (strpos($realPath, ALLOWED_ROOT) !== 0) {
        return false;
    }
    
    return $realPath;
}

/**
 * 生成 CSRF Token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * 验证 CSRF Token
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * 安全的 HTML 输出
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * 验证文件扩展名
 */
function validateFileExtension($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ALLOWED_EXTENSIONS);
}

/**
 * 验证文件 MIME 类型
 * 
 * @param string $filepath 临时文件路径
 * @param string $originalName 原始文件名（可选，用于扩展名检查）
 * @return bool
 */
function validateFileMimeType($filepath, $originalName = '') {
    // 如果不启用严格检查，直接使用扩展名验证
    if (!STRICT_MIME_CHECK) {
        // 优先使用原始文件名的扩展名
        $checkPath = !empty($originalName) ? $originalName : $filepath;
        return validateFileMimeTypeByExtension($checkPath);
    }
    
    // 启用严格检查时，尝试使用 fileinfo 扩展
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            // finfo_open 失败，使用备用方案
            $checkPath = !empty($originalName) ? $originalName : $filepath;
            return validateFileMimeTypeByExtension($checkPath);
        }
        
        $mimeType = finfo_file($finfo, $filepath);
        finfo_close($finfo);
        
        if ($mimeType === false) {
            // 无法检测 MIME 类型，使用备用方案
            $checkPath = !empty($originalName) ? $originalName : $filepath;
            return validateFileMimeTypeByExtension($checkPath);
        }
        
        return in_array($mimeType, ALLOWED_MIME_TYPES);
    } else {
        // fileinfo 扩展不可用，使用备用方案
        $checkPath = !empty($originalName) ? $originalName : $filepath;
        return validateFileMimeTypeByExtension($checkPath);
    }
}

/**
 * 通过文件扩展名验证 MIME 类型（备用方案）
 * 当 fileinfo 扩展不可用时使用
 * 
 * @param string $filepath 文件路径或文件名
 * @return bool
 */
function validateFileMimeTypeByExtension($filepath) {
    $ext = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
    
    // 如果扩展名在允许列表中，就认为是有效的
    // 这是一个简化的验证方案，安全性略低于 MIME 类型检测
    return in_array($ext, ALLOWED_EXTENSIONS);
}

/**
 * 生成安全的文件名
 */
function generateSafeFilename($originalName) {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $basename = pathinfo($originalName, PATHINFO_FILENAME);
    
    // 清理文件名
    $basename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $basename);
    $basename = substr($basename, 0, 50); // 限制长度
    
    // 添加时间戳和随机字符串
    $uniqueId = time() . '_' . bin2hex(random_bytes(4));
    
    return $basename . '_' . $uniqueId . '.' . $ext;
}

/**
 * 记录操作日志
 */
function logAction($action, $details = '') {
    $logFile = ALLOWED_ROOT . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'actions.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $user = $_SESSION['username'] ?? 'guest';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $logEntry = "[{$timestamp}] User: {$user} | IP: {$ip} | Action: {$action} | Details: {$details}\n";
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * 检查是否已登录
 */
function requireAuth() {
    if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
        header('Location: login.php');
        exit;
    }
}

/**
 * 检查文件是否可编辑
 */
function isEditable($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, EDITABLE_EXTENSIONS);
}
