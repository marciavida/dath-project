<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}


$db = getDB();
$user_id = $_SESSION['user_id'];


// Obtener información del usuario
$stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);


// Verificar que el usuario existe
if (!$user) {
    session_destroy();
    header('Location: login.html');
    exit;
}


// Obtener total de usuarios
try {
    $stmt = $db->query("SELECT COUNT(*) as total FROM usuarios");
    $total_usuarios = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
    $total_usuarios = 0;
}


// Obtener total de evaluaciones
try {
    $stmt = $db->query("SELECT COUNT(*) as total FROM evaluaciones");
    $total_evaluaciones = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
    $total_evaluaciones = 0;
}


// Obtener total de pacientes del usuario actual
try {
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM pacientes WHERE usuario_id = ?");
    $stmt->execute([$user_id]);
    $total_pacientes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
    $total_pacientes = 0;
}


// Obtener lista de pacientes del usuario
try {
    $stmt = $db->prepare("SELECT * FROM pacientes WHERE usuario_id = ? ORDER BY fecha_registro DESC");
    $stmt->execute([$user_id]);
    $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pacientes = [];
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema TDAH</title>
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
            padding: 20px;
        }


        .container {
            max-width: 1200px;
            margin: 0 auto;
        }


        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }


        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }


        .header p {
            font-size: 1.2em;
            opacity: 0.9;
        }


        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }


        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }


        .card h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 1.5em;
            display: flex;
            align-items: center;
            gap: 10px;
        }


        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }


        .info-row:last-child {
            border-bottom: none;
        }


        .info-label {
            font-weight: 600;
            color: #555;
        }


        .info-value {
            color: #333;
        }


        .btn {
            display: inline-block;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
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


        .btn-danger {
            background: #f56565;
            color: white;
        }


        .btn-danger:hover {
            background: #e53e3e;
        }


        .btn-success {
            background: #48bb78;
            color: white;
        }


        .btn-success:hover {
            background: #38a169;
        }


        .stat-number {
            font-size: 3em;
            font-weight: bold;
            color: #667eea;
            margin: 15px 0;
        }


        .stat-label {
            color: #666;
            font-size: 1.1em;
        }


        .patient-list {
            margin-top: 20px;
        }


        .patient-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }


        .patient-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }


        .patient-info h3 {
            color: #333;
            margin-bottom: 5px;
        }


        .patient-info p {
            color: #666;
            font-size: 0.9em;
        }


        .action-buttons {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }


        .icon {
            font-size: 1.2em;
        }


        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }


        .empty-state p {
            margin-bottom: 20px;
        }


        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
           
            .header h1 {
                font-size: 2em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>¡Bienvenido, <?php echo htmlspecialchars($user['nombre'] ?? $user['usuario'] ?? 'Usuario'); ?>!</h1>
            <p>Sistema de Detección TDAH - Panel de Control</p>
        </div>


        <div class="dashboard-grid">
            <!-- Información de la cuenta -->
            <div class="card">
                <h2><span class="icon">👤</span> Información de tu Cuenta</h2>
                <div class="info-row">
                    <span class="info-label">Usuario:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['usuario'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Nombre Completo:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['nombre'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Fecha de Registro:</span>
                    <span class="info-value"><?php echo isset($user['fecha_registro']) ? date('d/m/Y H:i', strtotime($user['fecha_registro'])) : 'N/A'; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Último Acceso:</span>
                    <span class="info-value"><?php echo isset($user['ultimo_acceso']) ? date('d/m/Y H:i', strtotime($user['ultimo_acceso'])) : 'N/A'; ?></span>
                </div>
                <div class="action-buttons">
                    <a href="../controllers/logout.php" class="btn btn-danger">Cerrar Sesión</a>
                </div>
            </div>


            <!-- Estadísticas -->
            <div class="card">
                <h2><span class="icon">📊</span> Usuarios Activos</h2>
                <div class="stat-number"><?php echo $total_usuarios; ?></div>
                <div class="stat-label">Total de usuarios registrados</div>
            </div>


            <div class="card">
                <h2><span class="icon">📋</span> Evaluaciones</h2>
                <div class="stat-number"><?php echo $total_evaluaciones; ?></div>
                <div class="stat-label">Evaluaciones realizadas</div>
            </div>


            <!-- Pacientes del usuario -->
            <div class="card" style="grid-column: 1 / -1;">
                <h2><span class="icon">🏥</span> Mis Pacientes (<?php echo $total_pacientes; ?>)</h2>
               
                <div class="action-buttons">
                    <a href="registrar_paciente.php" class="btn btn-success">+ Registrar Nuevo Paciente</a>
                </div>


                <div class="patient-list">
                    <?php if (count($pacientes) > 0): ?>
                        <?php foreach ($pacientes as $paciente): ?>
                            <div class="patient-item">
                                <div class="patient-info">
                                    <h3><?php echo htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellidos']); ?></h3>
                                    <p>
                                        <strong>Edad:</strong> <?php echo $paciente['edad']; ?> años |
                                        <strong>Teléfono:</strong> <?php echo htmlspecialchars($paciente['telefono'] ?? 'No registrado'); ?> |
                                        <strong>Registrado:</strong> <?php echo date('d/m/Y', strtotime($paciente['fecha_registro'])); ?>
                                    </p>
                                </div>
                                <div>
                                    <a href="evaluacion_paciente.php?id=<?php echo $paciente['id']; ?>" class="btn btn-primary">Ver Evaluaciones</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>Aún no has registrado ningún paciente.</p>
                            <p>Haz clic en el botón de arriba para registrar tu primer paciente.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
