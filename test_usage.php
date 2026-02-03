<?php

require_once __DIR__ . '/autoload.php';

use CommonBackendUtils\databases\DatabaseConfig;
use CommonBackendUtils\ls\LocalStorage;
use CommonBackendUtils\thirdparty\servers\ServerLoader;
use CommonBackendUtils\detections\user\is_online\OnlineDetector;
use CommonBackendUtils\php\PhpTooling;
use CommonBackendUtils\fs\backend\BackendSaver;

echo "--- Testing CommonBackendUtils ---\n";

// Test DatabaseConfig
$dbConfig = new DatabaseConfig('localhost', 'test_db', 'user', 'pass');
echo "DB Config DSN: " . $dbConfig->getDsn() . "\n";

// Test LocalStorage
$ls = new LocalStorage(__DIR__ . '/storage_test');
$ls->set('test_key', 'test_value');
echo "LS Get: " . $ls->get('test_key') . "\n";
$ls->clear();
rmdir(__DIR__ . '/storage_test');

// Test OnlineDetector
$online = new OnlineDetector($ls);
echo "Is Online (should be false): " . ($online->isOnline('user1') ? 'Yes' : 'No') . "\n";

// Test BackendSaver
$saver = new BackendSaver(__DIR__);
$saver->save('test_save.txt', 'Hello World');
echo "File Saved: " . (file_exists(__DIR__ . '/test_save.txt') ? 'Yes' : 'No') . "\n";
if (file_exists(__DIR__ . '/test_save.txt')) unlink(__DIR__ . '/test_save.txt');

// Test PhpTooling
$time = PhpTooling::benchmark(function() {
    usleep(1000);
});
echo "Benchmark: $time seconds\n";

// Test SimpleRouter
echo "Testing Router...\n";
$router = new \CommonBackendUtils\commonapi\SimpleRouter();
$router->get('/test/{id}', function($id) {
    echo "Route match: ID=$id\n";
});
// Mock server vars for dispatch
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
$router->dispatch('GET', '/test/123');
$output = ob_get_clean();
echo "Router Output: " . trim($output) . "\n";

// Test ClientFactory (HTTP)
try {
    $client = \CommonBackendUtils\thirdparty\clients\ClientFactory::create('http', ['timeout' => 5]);
    echo "HTTP Client Created: " . get_class($client) . "\n";
} catch (\Throwable $e) {
    echo "Client Factory Error: " . $e->getMessage() . "\n";
}

// --- New Feature Tests ---

// 1. Validation
echo "Testing Validator...\n";
$data = ['email' => 'invalid-email', 'age' => 10, 'name' => ''];
$validator = new \CommonBackendUtils\commonapi\validation\Validator($data);
$rules = [
    'email' => 'required|email',
    'age' => 'required|integer|min:18',
    'name' => 'required|string'
];
if ($validator->validate($rules)) {
    echo "Validation Passed (Unexpected)\n";
} else {
    echo "Validation Failed (Expected). Errors: " . json_encode($validator->errors()) . "\n";
}

// 2. Logging
echo "Testing Logger...\n";
$logger = new \CommonBackendUtils\logs\Logger(__DIR__ . '/storage/logs/app.log');
$logger->info("Test Info Message", ['user' => 'admin']);
$logger->error("Test Error Message");
echo "Log file created: " . (file_exists(__DIR__ . '/storage/logs/app.log') ? 'Yes' : 'No') . "\n";

// 3. Security
echo "Testing Security...\n";
$csrf = new \CommonBackendUtils\security\CsrfProtection();
$token = $csrf->getToken();
echo "CSRF Token: " . $token . "\n";
echo "Verify Token: " . ($csrf->verify($token) ? 'Valid' : 'Invalid') . "\n";

$enc = new \CommonBackendUtils\security\Encryption('my-secret-key-1234');
$encrypted = $enc->encrypt("Secret Message");
echo "Encrypted: $encrypted\n";
echo "Decrypted: " . $enc->decrypt($encrypted) . "\n";

// 4. Middleware
echo "Testing Middleware...\n";
$router = new \CommonBackendUtils\commonapi\SimpleRouter();
$router->use(function($next) {
    echo "[Middleware 1] Before\n";
    $next();
    echo "[Middleware 1] After\n";
});
$router->get('/mw-test', function() {
    echo "[Handler] Inside Route\n";
});
// Mock valid execution
ob_start();
$router->dispatch('GET', '/mw-test');
$mwOutput = ob_get_clean();
echo "Middleware Chain Output:\n$mwOutput\n";

echo "--- Tests Complete ---\n";
