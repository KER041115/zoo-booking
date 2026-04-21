<?php
/**
 * Error handling configuration
 */

// 错误日志目录
define('LOG_DIR', __DIR__ . '/../logs/');

// 创建日志目录
if (!file_exists(LOG_DIR)) {
    mkdir(LOG_DIR, 0755, true);
}

/**
 * 记录错误日志
 */
function logError($message, $file = '', $line = 0) {
    $log_entry = date('Y-m-d H:i:s') . ' | ';
    $log_entry .= ($file ? basename($file) . ':' . $line . ' | ' : '');
    $log_entry .= $message . PHP_EOL;
    
    error_log($log_entry, 3, LOG_DIR . 'error.log');
}

/**
 * 记录数据库错误
 */
function logDbError($query, $error) {
    logError("DB Error: $error | Query: $query");
}

/**
 * 自定义异常处理
 */
function customExceptionHandler($exception) {
    logError(
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    );
    
    if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1') {
        echo '<div class="alert alert-danger m-3">';
        echo '<strong>Error:</strong> ' . htmlspecialchars($exception->getMessage());
        echo '<br><small>' . htmlspecialchars($exception->getFile()) . ' line ' . $exception->getLine() . '</small>';
        echo '</div>';
    } else {
        echo '<div class="alert alert-danger m-3">';
        echo 'An error occurred. Please try again later or contact support.';
        echo '</div>';
    }
}

set_exception_handler('customExceptionHandler');