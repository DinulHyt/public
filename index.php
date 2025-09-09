<?php
/**
 * Finance Dashboard - Main Entry Point
 * PHP MVC Finance Admin Dashboard
 */

// Define application root
define('APP_ROOT', dirname(__DIR__));

// Start session
session_start();

// Load configuration
require_once APP_ROOT . '/config/config.php';

// Autoloader for classes
spl_autoload_register(function ($class) {
    $directories = [
        APP_ROOT . '/app/core/',
        APP_ROOT . '/app/controllers/',
        APP_ROOT . '/app/models/'
    ];

    foreach ($directories as $directory) {
        $file = $directory . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Load helper functions
require_once APP_ROOT . '/app/helpers.php';

// Error handler
set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return;
    }
    
    $error = [
        'severity' => $severity,
        'message' => $message,
        'file' => $file,
        'line' => $line,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if (APP_DEBUG) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px; border: 1px solid #f5c6cb; border-radius: 4px;'>";
        echo "<strong>Error:</strong> {$message}<br>";
        echo "<strong>File:</strong> {$file}<br>";
        echo "<strong>Line:</strong> {$line}<br>";
        echo "</div>";
    }
    
    // Log error
    if (LOG_ENABLED) {
        $logFile = LOG_PATH . 'error_' . date('Y-m-d') . '.log';
        $logMessage = "[{$error['timestamp']}] {$error['message']} in {$error['file']} on line {$error['line']}\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
});

// Exception handler
set_exception_handler(function($exception) {
    $error = [
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if (APP_DEBUG) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px; border: 1px solid #f5c6cb; border-radius: 4px;'>";
        echo "<strong>Uncaught Exception:</strong> {$error['message']}<br>";
        echo "<strong>File:</strong> {$error['file']}<br>";
        echo "<strong>Line:</strong> {$error['line']}<br>";
        if (APP_DEBUG) {
            echo "<strong>Stack Trace:</strong><br><pre>{$error['trace']}</pre>";
        }
        echo "</div>";
    } else {
        echo "<h1>500 - Internal Server Error</h1>";
        echo "<p>Something went wrong. Please try again later.</p>";
    }
    
    // Log exception
    if (LOG_ENABLED) {
        $logFile = LOG_PATH . 'exception_' . date('Y-m-d') . '.log';
        $logMessage = "[{$error['timestamp']}] {$error['message']} in {$error['file']} on line {$error['line']}\n";
        $logMessage .= "Stack trace:\n{$error['trace']}\n\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
});

try {
    // Initialize database connection
    $database = new Database();
    
    // Initialize router
    $router = new Router();
    
    // Get current request
    $requestMethod = $_SERVER['REQUEST_METHOD'];
    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    // Remove base path from URI (finance-dashboard/public)
    $scriptName = $_SERVER['SCRIPT_NAME']; // /finance-dashboard/public/index.php
    $basePath = dirname($scriptName); // /finance-dashboard/public

    // Remove the base path to get the route
    if (strpos($requestUri, $basePath) === 0) {
        $requestUri = substr($requestUri, strlen($basePath));
    }

    // Ensure URI starts with /
    if (empty($requestUri)) {
        $requestUri = '/';
    } elseif ($requestUri[0] !== '/') {
        $requestUri = '/' . $requestUri;
    }
    
    // Load routes from config
    global $routes;
    foreach ($routes as $route => $handler) {
        $router->addRoute($route, $handler);
    }
    
    // Handle the request
    $router->handleRequest($requestMethod, $requestUri);
    
} catch (Exception $e) {
    // This will be caught by the exception handler
    throw $e;
}

// Clean up
if (isset($database)) {
    $database->close();
}
