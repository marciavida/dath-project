<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}


$mensaje = '';
$error = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $usuario_id = $_SESSION['user_id'];
    $nombre = trim($_POST['nombre']);
    $apellidos = trim($_POST['apellidos']);
    $edad = intval($_POST['edad']);
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);


    if (empty($nombre) || empty($apellidos) || $edad <= 0) {
        $error = 'Por favor completa todos los campos obligatorios.';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO pacientes (usuario_id, nombre, apellidos, edad, fecha_nacimiento, telefono, direccion) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$usuario_id, $nombre, $apellidos, $edad, $fecha_nacimiento, $telefono, $direccion]);
            $mensaje = 'Paciente registrado exitosamente.';
            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Error al registrar el paciente: ' . $e->getMessage();
        }
    }
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Paciente - Sistema TDAH</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }


        .container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            max-width: 600px;
            width: 100%;
        }


        h1 {
            color: #667eea;
            margin-bottom: 10px;
            text-align: center;
        }


        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }


        .form-group {
            margin-bottom: 20px;
        }


        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }


        .required {
            color: #f56565;
        }


        input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s ease;
        }


        input:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }


        textarea {
            resize: vertical;
            min-height: 100px;
        }


        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }


        .btn-primary {
            background: #667eea;
            color: white;
        }


        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }


        .btn-secondary {
            background: #e2e8f0;
            color: #333;
        }


        .btn-secondary:hover {
            background: #cbd5e0;
        }


        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }


        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }


        .alert-error {
            background: #fed7d7;
            color: #742a2a;
            border: 1px solid #fc8181;
        }


        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }


        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 Registrar Nuevo Paciente</h1>
        <p class="subtitle">Complete la información del paciente</p>


        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>


        <?php if ($mensaje): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>


        <form method="POST" action="">
            <div class="form-group">
                <label>Nombre <span class="required">*</span></label>
                <input type="text" name="nombre" required placeholder="Ej: Juan">
            </div>


            <div class="form-group">
                <label>Apellidos <span class="required">*</span></label>
                <input type="text" name="apellidos" required placeholder="Ej: Pérez García">
            </div>


            <div class="form-row">
                <div class="form-group">
                    <label>Edad <span class="required">*</span></label>
                    <input type="number" name="edad" required min="1" max="120" placeholder="Ej: 8">
                </div>


                <div class="form-group">
                    <label>Fecha de Nacimiento</label>
                    <input type="date" name="fecha_nacimiento">
                </div>
            </div>


            <div class="form-group">
                <label>Teléfono</label>
                <input type="tel" name="telefono" placeholder="Ej: 987654321">
            </div>


            <div class="form-group">
                <label>Dirección</label>
                <textarea name="direccion" placeholder="Ingrese la dirección completa del paciente"></textarea>
            </div>


            <button type="submit" class="btn btn-primary">✓ Registrar Paciente</button>
            <a href="dashboard.php" class="btn btn-secondary" style="display: block; text-align: center; text-decoration: none;">← Volver al Dashboard</a>
        </form>
    </div>
</body>
</html>
