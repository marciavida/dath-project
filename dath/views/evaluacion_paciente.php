<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}


$paciente_id = isset($_GET['id']) ? intval($_GET['id']) : 0;


if ($paciente_id <= 0) {
    header('Location: dashboard.php');
    exit;
}


$db = getDB();


// Obtener información del paciente
$stmt = $db->prepare("SELECT * FROM pacientes WHERE id = ? AND usuario_id = ?");
$stmt->execute([$paciente_id, $_SESSION['user_id']]);
$paciente = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$paciente) {
    header('Location: dashboard.php');
    exit;
}


// Calcular evaluaciones realizadas para este paciente
try {
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM evaluaciones WHERE paciente_id = ?");
    $stmt->execute([$paciente_id]);
    $total_evaluaciones = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
    $total_evaluaciones = 0;
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluación - <?php echo htmlspecialchars($paciente['nombre']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }


        /* Fondo con imagen de niños con TDAH */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.95) 0%, rgba(118, 75, 162, 0.95) 100%),
                        url('https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?w=1920') center/cover;
            z-index: -1;
        }


        /* Patrón decorativo */
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
            z-index: -1;
            pointer-events: none;
        }


        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }


        /* Header */
        .header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
            animation: fadeInDown 0.8s ease;
        }


        .header h1 {
            font-size: 3em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }


        .header .patient-name {
            font-size: 2em;
            font-weight: 600;
            margin-bottom: 15px;
            color: #ffd700;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }


        .header p {
            font-size: 1.2em;
            opacity: 0.95;
        }


        /* Tarjeta de información del paciente */
        .patient-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            animation: fadeInUp 0.8s ease 0.2s both;
            backdrop-filter: blur(10px);
        }


        .patient-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }


        .info-item {
            text-align: center;
            padding: 15px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px;
        }


        .info-item .label {
            font-size: 0.9em;
            color: #666;
            margin-bottom: 5px;
        }


        .info-item .value {
            font-size: 1.3em;
            font-weight: 700;
            color: #667eea;
        }


        /* Grid de opciones */
        .options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }


        .option-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.8s ease both;
            cursor: pointer;
        }


        .option-card:nth-child(1) {
            animation-delay: 0.3s;
        }


        .option-card:nth-child(2) {
            animation-delay: 0.4s;
        }


        .option-card:nth-child(3) {
            animation-delay: 0.5s;
        }


        .option-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            opacity: 0;
            transition: opacity 0.4s ease;
        }


        .option-card:hover {
            transform: translateY(-15px) scale(1.05);
            box-shadow: 0 20px 50px rgba(102, 126, 234, 0.4);
        }


        .option-card:hover::before {
            opacity: 1;
        }


        .option-card:hover .icon,
        .option-card:hover h3,
        .option-card:hover p {
            color: white;
            position: relative;
            z-index: 1;
        }


        .icon {
            font-size: 4em;
            margin-bottom: 20px;
            transition: all 0.4s ease;
        }


        .option-card h3 {
            font-size: 1.8em;
            margin-bottom: 15px;
            color: #333;
            transition: color 0.4s ease;
        }


        .option-card p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 25px;
            transition: color 0.4s ease;
        }


        .btn {
            display: inline-block;
            padding: 15px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1em;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            position: relative;
            z-index: 2;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }


        .option-card:hover .btn {
            background: white;
            color: #667eea;
            transform: scale(1.1);
            box-shadow: 0 8px 20px rgba(255, 255, 255, 0.3);
        }


        /* Botón de regreso */
        .back-button {
            display: inline-block;
            margin-bottom: 30px;
            padding: 12px 30px;
            background: rgba(255, 255, 255, 0.9);
            color: #667eea;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }


        .back-button:hover {
            background: white;
            transform: translateX(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }


        /* Animaciones */
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }


        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }


        /* Responsive */
        @media (max-width: 768px) {
            .header h1 {
                font-size: 2em;
            }


            .header .patient-name {
                font-size: 1.5em;
            }


            .options-grid {
                grid-template-columns: 1fr;
            }


            .option-card {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="back-button">← Volver al Dashboard</a>


        <div class="header">
            <h1>🧠 Evaluación TDAH</h1>
            <div class="patient-name">
                <?php echo htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellidos']); ?>
            </div>
            <p>Selecciona el tipo de evaluación que deseas realizar</p>
        </div>


        <div class="patient-card">
            <div class="patient-info">
                <div class="info-item">
                    <div class="label">👤 Edad</div>
                    <div class="value"><?php echo $paciente['edad']; ?> años</div>
                </div>
                <div class="info-item">
                    <div class="label">📞 Teléfono</div>
                    <div class="value"><?php echo htmlspecialchars($paciente['telefono'] ?: 'No registrado'); ?></div>
                </div>
                <div class="info-item">
                    <div class="label">📋 Evaluaciones</div>
                    <div class="value"><?php echo $total_evaluaciones; ?> realizadas</div>
                </div>
                <div class="info-item">
                    <div class="label">📅 Registro</div>
                    <div class="value"><?php echo date('d/m/Y', strtotime($paciente['fecha_registro'])); ?></div>
                </div>
            </div>
        </div>


        <div class="options-grid">
            <!-- Opción 1: Test de Atención -->
            <div class="option-card" onclick="location.href='test_atencion.php?id=<?php echo $paciente_id; ?>'">
                <div class="icon">🎯</div>
                <h3>Test de Atención</h3>
                <p>Evalúa la capacidad de concentración y atención sostenida del paciente mediante actividades interactivas</p>
                <a href="test_atencion.php?id=<?php echo $paciente_id; ?>" class="btn">Iniciar Test</a>
            </div>


            <!-- Opción 2: Evaluación Conductual -->
            <div class="option-card" onclick="location.href='evaluacion_conductual.php?id=<?php echo $paciente_id; ?>'">
                <div class="icon">📊</div>
                <h3>Evaluación Conductual</h3>
                <p>Cuestionario detallado sobre comportamientos y síntomas relacionados con el TDAH</p>
                <a href="evaluacion_conductual.php?id=<?php echo $paciente_id; ?>" class="btn">Comenzar</a>
            </div>


            <!-- Opción 3: Historial de Evaluaciones -->
            <div class="option-card" onclick="location.href='historial_evaluaciones.php?id=<?php echo $paciente_id; ?>'">
                <div class="icon">📈</div>
                <h3>Historial</h3>
                <p>Revisa todas las evaluaciones anteriores y observa el progreso del paciente a lo largo del tiempo</p>
                <a href="historial_evaluaciones.php?id=<?php echo $paciente_id; ?>" class="btn">Ver Historial</a>
            </div>
        </div>
    </div>


    <script>
        // Animación adicional al cargar
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.option-card');
           
            cards.forEach((card, index) => {
                card.style.animationDelay = `${0.3 + index * 0.1}s`;
            });
        });
    </script>
</body>
</html>
