<?php
//error_reporting(0);
//ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json; charset=utf-8');


require_once '../config/database.php';


function sendResponse($success, $message, $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}


try {
    $usuario = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $nombre= trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
   
    if (empty($usuario) || empty($contrasena) || empty($nombre) || empty($email)) {
        sendResponse(false, 'Por favor completa todos los campos');
    }
   
    if (strlen($usuario) < 4) {
        sendResponse(false, 'El usuario debe tener al menos 4 caracteres');
    }
   
    if (strlen($contrasena) < 6) {
        sendResponse(false, 'La contraseña debe tener al menos 6 caracteres');
    }
   
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, 'El email no es válido');
    }
   
    $db = getDB();
   
    $checkUserStmt = $db->prepare("SELECT id FROM usuarios WHERE usuario = :usuario");
    $checkUserStmt->execute(['usuario' => $usuario]);
   
    if ($checkUserStmt->fetch()) {
        sendResponse(false, 'El nombre de usuario ya está en uso');
    }
   
    $checkEmailStmt = $db->prepare("SELECT id FROM usuarios WHERE email = :email");
    $checkEmailStmt->execute(['email' => $email]);
   
    if ($checkEmailStmt->fetch()) {
        sendResponse(false, 'El email ya está registrado');
    }
   
    $contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);
   
    $insertStmt = $db->prepare("
        INSERT INTO usuarios (usuario, contrasena, nombre, email)
        VALUES (:usuario, :contrasena, :nombre, :email)
    ");
   
    $result = $insertStmt->execute([
        'usuario' => $usuario,
        'contrasena' => $contrasena_hash,
        'nombre' => $nombre,
        'email' => $email
    ]);
   
    if ($result) {
        $userId = $db->lastInsertId();
        sendResponse(true, 'Registro exitoso. Redirigiendo al login...', [
            'user_id' => $userId,
            'usuario' => $usuario
        ]);
    } else {
        sendResponse(false, 'Error al crear la cuenta');
    }
   
} catch (PDOException $e) {
    sendResponse(false, 'Error de base de datos');
} catch (Exception $e) {
    sendResponse(false, 'Error inesperado');
}
