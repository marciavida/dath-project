<?php
// Configuración de la base de datos
//define('DB_HOST', 'localhost');
//define('DB_PORT', '3306');
//define('DB_NAME', 'tdah_system');
//define('DB_USER', 'digital');
//define('DB_PASS', 'root');
//define('DB_CHARSET', 'utf8mb4');


define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'tdah_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ];
        
        return new PDO($dsn, DB_USER, DB_PASS, $options);
        
    } catch(PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error de conexión a la base de datos'
        ]);
        exit;
    }
}
