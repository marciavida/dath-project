<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';


// Función para enviar respuesta JSON
function sendResponse($success, $message, $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}


// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}


try {
    // Obtener datos del formulario
    $usuario = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
   
    // Validar campos vacíos
    if (empty($usuario) || empty($contrasena)) {
        sendResponse(false, 'Por favor completa todos los campos');
    }
   
    // Obtener conexión a la base de datos
    $db = getDB();
   
    // Buscar usuario en la base de datos
    $stmt = $db->prepare("
        SELECT id, usuario, contrasena, nombre, email, estado
        FROM usuarios
        WHERE usuario = :usuario AND estado = 'activo'
    ");
   
    $stmt->execute(['usuario' => $usuario]);
    $user = $stmt->fetch();
   
    // Verificar si el usuario existe y la contraseña es correcta
    if ($user && password_verify($contrasena, $user['contrasena'])) {
        // Actualizar último acceso
        $updateStmt = $db->prepare("
            UPDATE usuarios
            SET ultimo_acceso = NOW()
            WHERE id = :id
        ");
        $updateStmt->execute(['id' => $user['id']]);
       
        // Crear sesión
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['usuario'] = $user['usuario'];
        $_SESSION['nombre'] = $user['nombre'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['logged_in'] = true;
       
        // Registrar sesión en la tabla de sesiones (opcional)
        $token = bin2hex(random_bytes(32));
        $sessionStmt = $db->prepare("
            INSERT INTO sesiones (usuario_id, token, ip_address, user_agent, fecha_expiracion)
            VALUES (:usuario_id, :token, :ip, :user_agent, DATE_ADD(NOW(), INTERVAL 24 HOUR))
        ");
       
        $sessionStmt->execute([
            'usuario_id' => $user['id'],
            'token' => $token,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
       
        $_SESSION['token'] = $token;
       
        sendResponse(true, 'Inicio de sesión exitoso', [
            'usuario' => $user['usuario'],
            'nombre' => $user['nombre']
        ]);
       
    } else {
        sendResponse(false, 'Usuario o contraseña incorrectos');
    }
   
} catch (PDOException $e) {
    error_log("Error en login: " . $e->getMessage());
    sendResponse(false, 'Error en el servidor. Intenta más tarde.');
} catch (Exception $e) {
    error_log("Error general en login: " . $e->getMessage());
    sendResponse(false, 'Error inesperado. Intenta más tarde.');
}
?>
