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
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluación Conductual - <?php echo htmlspecialchars($paciente['nombre']); ?></title>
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


        /* Fondo con imagen */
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


        .info-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            animation: fadeInUp 0.8s ease 0.2s both;
            backdrop-filter: blur(10px);
        }


        .info-card h2 {
            color: #667eea;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5em;
        }


        .info-card p {
            color: #555;
            line-height: 1.8;
            margin-bottom: 10px;
        }


        .info-card ul {
            margin-left: 20px;
            color: #555;
            line-height: 1.8;
        }


        .info-card ul li {
            margin-bottom: 8px;
        }


        .options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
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
        .option-card:hover p,
        .option-card:hover .features {
            color: white;
            position: relative;
            z-index: 1;
        }


        .icon {
            font-size: 5em;
            margin-bottom: 20px;
            transition: all 0.4s ease;
        }


        .option-card h3 {
            font-size: 2em;
            margin-bottom: 15px;
            color: #333;
            transition: color 0.4s ease;
        }


        .option-card p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
            transition: color 0.4s ease;
            font-size: 1.05em;
        }


        .features {
            text-align: left;
            margin: 20px 0;
            padding: 20px;
            background: rgba(102, 126, 234, 0.05);
            border-radius: 12px;
            transition: all 0.4s ease;
        }


        .features h4 {
            color: #667eea;
            margin-bottom: 12px;
            font-size: 1.1em;
            transition: color 0.4s ease;
        }


        .option-card:hover .features h4 {
            color: white;
        }


        .features ul {
            list-style: none;
            padding: 0;
        }


        .features ul li {
            padding: 6px 0;
            color: #555;
            transition: color 0.4s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }


        .features ul li::before {
            content: '✓';
            color: #48bb78;
            font-weight: bold;
            font-size: 1.2em;
        }


        .option-card:hover .features ul li::before {
            color: #ffd700;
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
            margin-top: 20px;
        }


        .option-card:hover .btn {
            background: white;
            color: #667eea;
            transform: scale(1.1);
            box-shadow: 0 8px 20px rgba(255, 255, 255, 0.3);
        }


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
        <a href="evaluacion_paciente.php?id=<?php echo $paciente_id; ?>" class="back-button">← Volver a Evaluaciones</a>


        <div class="header">
            <h1>📊 Evaluación Conductual</h1>
            <div class="patient-name">
                <?php echo htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellidos']); ?>
            </div>
            <p>Selecciona el método de evaluación conductual</p>
        </div>


        <div class="info-card">
            <h2>ℹ️ Acerca de la Evaluación Conductual</h2>
            <p>
                La evaluación conductual mediante audio y video permite observar y analizar el comportamiento del niño
                en tiempo real, proporcionando información valiosa sobre patrones de atención, hiperactividad e impulsividad.
            </p>
            <p><strong>Estas evaluaciones permiten:</strong></p>
            <ul>
                <li>Observar reacciones naturales del niño ante estímulos auditivos y visuales</li>
                <li>Registrar comportamientos específicos para análisis posterior</li>
                <li>Evaluar tiempo de atención sostenida</li>
                <li>Identificar patrones de distracción</li>
                <li>Documentar respuestas emocionales y conductuales</li>
            </ul>
        </div>


        <div class="options-grid">
            <!-- Opción 1: Evaluación por Audio -->
            <div class="option-card" onclick="location.href='evaluacion_audio.php?id=<?php echo $paciente_id; ?>'">
                <div class="icon">🎵</div>
                <h3>Evaluación por Audio</h3>
                <p>Evalúa la atención y respuesta del niño mediante estímulos auditivos</p>
               
                <div class="features">
                    <h4>Incluye:</h4>
                    <ul>
                        <li>Reproducción de canciones infantiles</li>
                        <li>Grabación de respuestas verbales</li>
                        <li>Análisis de atención auditiva</li>
                        <li>Registro de reacciones sonoras</li>
                        <li>Evaluación de seguimiento de instrucciones</li>
                    </ul>
                </div>


                <a href="evaluacion_audio.php?id=<?php echo $paciente_id; ?>" class="btn">🎤 Iniciar Evaluación</a>
            </div>


            <!-- Opción 2: Evaluación por Video -->
            <div class="option-card" onclick="location.href='evaluacion_video.php?id=<?php echo $paciente_id; ?>'">
                <div class="icon">🎥</div>
                <h3>Evaluación por Video</h3>
                <p>Observa y graba el comportamiento del niño mediante video en tiempo real</p>
               
                <div class="features">
                    <h4>Incluye:</h4>
                    <ul>
                        <li>Reproducción de videos educativos</li>
                        <li>Grabación de reacciones faciales</li>
                        <li>Análisis de movimientos corporales</li>
                        <li>Registro de tiempo de atención</li>
                        <li>Evaluación de conducta visual</li>
                    </ul>
                </div>


                <a href="evaluacion_video.php?id=<?php echo $paciente_id; ?>" class="btn">📹 Iniciar Evaluación</a>
            </div>
        </div>
    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.option-card');
           
            cards.forEach((card, index) => {
                card.style.animationDelay = `${0.3 + index * 0.1}s`;
            });
        });
    </script>
</body>
</html>
