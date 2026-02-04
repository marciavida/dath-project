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


// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $respuestas = $_POST['respuestas'] ?? [];
   
    // Calcular puntaje
    $puntaje_total = 0;
    $total_preguntas = 0;
   
    foreach ($respuestas as $pregunta_id => $valor) {
        $puntaje_total += intval($valor);
        $total_preguntas++;
    }
   
    // Calcular porcentaje
    $porcentaje = ($total_preguntas > 0) ? ($puntaje_total / ($total_preguntas * 3)) * 100 : 0;
   
    // Determinar resultado y recomendaciones
    if ($porcentaje >= 70) {
        $nivel_riesgo = "ALTO";
        $color_resultado = "#e53e3e";
        $mensaje = "Los síntomas evaluados sugieren una alta probabilidad de TDAH.";
        $recomendacion = "Se recomienda consultar con un especialista en neurología pediátrica o psiquiatría infantil lo antes posible para una evaluación profesional completa.";
    } elseif ($porcentaje >= 40) {
        $nivel_riesgo = "MODERADO";
        $color_resultado = "#f59e0b";
        $mensaje = "Se observan algunos síntomas que podrían estar relacionados con TDAH.";
        $recomendacion = "Se sugiere una evaluación por un profesional de la salud para descartar o confirmar el diagnóstico. Mientras tanto, observe y documente los comportamientos del niño.";
    } else {
        $nivel_riesgo = "BAJO";
        $color_resultado = "#48bb78";
        $mensaje = "Los síntomas evaluados no sugieren un riesgo significativo de TDAH en este momento.";
        $recomendacion = "Continue con el seguimiento normal del desarrollo del niño. Si observa cambios significativos en el comportamiento, consulte con su pediatra.";
    }
   
    // Guardar evaluación en la base de datos
    try {
        $resultado_json = json_encode([
            'puntaje_total' => $puntaje_total,
            'total_preguntas' => $total_preguntas,
            'porcentaje' => $porcentaje,
            'nivel_riesgo' => $nivel_riesgo,
            'respuestas' => $respuestas
        ]);
       
        $stmt = $db->prepare("INSERT INTO evaluaciones (paciente_id, usuario_id, tipo_evaluacion, puntaje, resultado, observaciones) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $paciente_id,
            $_SESSION['user_id'],
            'Test de Atención TDAH (< 5 años)',
            $puntaje_total,
            $resultado_json,
            $_POST['observaciones_adicionales'] ?? ''
        ]);
       
        $evaluacion_guardada = true;
    } catch (PDOException $e) {
        $error_guardado = "Error al guardar la evaluación: " . $e->getMessage();
    }
}


// Preguntas del test organizadas por categorías
$categorias = [
    [
        'nombre' => '🎯 Inatención',
        'descripcion' => 'Síntomas relacionados con dificultad para mantener la atención',
        'preguntas' => [
            '¿El niño/a tiene dificultad para prestar atención a los detalles o comete errores frecuentes en actividades?',
            '¿Tiene problemas para mantener la atención en juegos o actividades lúdicas?',
            '¿Parece no escuchar cuando se le habla directamente?',
            '¿No sigue instrucciones simples o no termina las tareas que se le asignan?',
            '¿Tiene dificultad para organizar sus juguetes o actividades?',
            '¿Evita o se muestra reacio a realizar actividades que requieren esfuerzo mental sostenido?',
            '¿Pierde con frecuencia objetos necesarios para sus actividades (juguetes, lápices, etc.)?',
            '¿Se distrae fácilmente con estímulos externos (ruidos, movimientos, etc.)?'
        ]
    ],
    [
        'nombre' => '⚡ Hiperactividad',
        'descripcion' => 'Síntomas relacionados con exceso de movimiento y actividad',
        'preguntas' => [
            '¿El niño/a mueve excesivamente las manos o los pies, o se retuerce en el asiento?',
            '¿Se levanta en situaciones donde se espera que permanezca sentado (comidas, actividades)?',
            '¿Corre o salta excesivamente en situaciones inapropiadas?',
            '¿Tiene dificultad para jugar o realizar actividades tranquilas?',
            '¿Está "en marcha" constantemente o actúa como si tuviera un "motor" interno?',
            '¿Habla excesivamente, incluso cuando no es apropiado?'
        ]
    ],
    [
        'nombre' => '🔄 Impulsividad',
        'descripcion' => 'Síntomas relacionados con falta de autocontrol',
        'preguntas' => [
            '¿El niño/a responde antes de que se terminen de hacer las preguntas?',
            '¿Tiene dificultad para esperar su turno en juegos o actividades?',
            '¿Interrumpe o se entromete en conversaciones o juegos de otros?',
            '¿Actúa sin pensar en las consecuencias, incluso en situaciones peligrosas?',
            '¿Tiene dificultad para controlar sus emociones (rabietas frecuentes e intensas)?'
        ]
    ],
    [
        'nombre' => '👥 Conducta Social',
        'descripcion' => 'Síntomas relacionados con interacciones sociales',
        'preguntas' => [
            '¿Tiene dificultad para seguir las reglas en juegos grupales?',
            '¿Muestra problemas para relacionarse con otros niños de su edad?',
            '¿Presenta conductas agresivas o desafiantes frecuentemente?',
            '¿Tiene dificultad para adaptarse a nuevas situaciones o cambios de rutina?'
        ]
    ],
    [
        'nombre' => '😴 Patrones de Sueño y Alimentación',
        'descripcion' => 'Síntomas relacionados con hábitos de sueño y alimentación',
        'preguntas' => [
            '¿Tiene dificultades persistentes para conciliar el sueño o mantenerlo?',
            '¿Presenta problemas significativos durante las comidas (no se queda sentado, se distrae fácilmente)?',
            '¿Muestra resistencia constante a las rutinas establecidas?'
        ]
    ]
];
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test TDAH - <?php echo htmlspecialchars($paciente['nombre']); ?></title>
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
            max-width: 900px;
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
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }


        .patient-name {
            font-size: 1.8em;
            color: #ffd700;
            margin-bottom: 10px;
        }


        .header p {
            font-size: 1.1em;
            opacity: 0.95;
        }


        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            padding: 12px 30px;
            background: rgba(255, 255, 255, 0.9);
            color: #667eea;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }


        .back-button:hover {
            background: white;
            transform: translateX(-5px);
        }


        .info-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }


        .info-card h2 {
            color: #667eea;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }


        .info-card ul {
            margin-left: 20px;
            color: #555;
            line-height: 1.8;
        }


        .info-card ul li {
            margin-bottom: 8px;
        }


        .categoria {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }


        .categoria-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid #667eea;
        }


        .categoria-header h3 {
            color: #667eea;
            font-size: 1.5em;
            margin-bottom: 5px;
        }


        .categoria-header p {
            color: #666;
            font-size: 0.95em;
        }


        .pregunta {
            margin-bottom: 25px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s ease;
        }


        .pregunta:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }


        .pregunta-texto {
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            font-size: 1.05em;
        }


        .opciones {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
        }


        .opcion {
            position: relative;
        }


        .opcion input[type="radio"] {
            position: absolute;
            opacity: 0;
        }


        .opcion label {
            display: block;
            padding: 12px 15px;
            background: white;
            border: 2px solid #ddd;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }


        .opcion input[type="radio"]:checked + label {
            background: #667eea;
            color: white;
            border-color: #667eea;
            transform: scale(1.05);
        }


        .opcion label:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }


        .observaciones {
            margin-top: 30px;
        }


        .observaciones label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }


        .observaciones textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-family: inherit;
            font-size: 1em;
            resize: vertical;
            min-height: 100px;
        }


        .observaciones textarea:focus {
            outline: none;
            border-color: #667eea;
        }


        .btn-submit {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1.2em;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }


        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }


        /* Resultado */
        .resultado {
            background: white;
            border-radius: 15px;
            padding: 40px;
            margin-top: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            text-align: center;
            animation: fadeInUp 0.6s ease;
        }


        .resultado h2 {
            font-size: 2em;
            margin-bottom: 20px;
            color: #333;
        }


        .resultado-nivel {
            font-size: 3em;
            font-weight: 900;
            margin: 20px 0;
            padding: 20px;
            border-radius: 15px;
            background: #f8f9fa;
        }


        .resultado-porcentaje {
            font-size: 4em;
            font-weight: 900;
            margin: 20px 0;
        }


        .resultado-mensaje {
            font-size: 1.2em;
            color: #555;
            margin: 20px 0;
            line-height: 1.6;
        }


        .resultado-recomendacion {
            background: #f0f4ff;
            padding: 25px;
            border-radius: 12px;
            border-left: 5px solid #667eea;
            text-align: left;
            margin: 25px 0;
        }


        .resultado-recomendacion h3 {
            color: #667eea;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }


        .resultado-recomendacion p {
            color: #444;
            line-height: 1.8;
        }


        .botones-resultado {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }


        .btn-secondary {
            padding: 15px 30px;
            background: #e9ecef;
            color: #333;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            text-align: center;
        }


        .btn-secondary:hover {
            background: #cbd5e0;
            transform: translateY(-2px);
        }


        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }


        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border-left: 5px solid #48bb78;
        }


        .alert-error {
            background: #fed7d7;
            color: #742a2a;
            border-left: 5px solid #f56565;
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
           
            .opciones {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="evaluacion_paciente.php?id=<?php echo $paciente_id; ?>" class="back-button">← Volver a Evaluaciones</a>


        <?php if (!isset($evaluacion_guardada)): ?>
            <div class="header">
                <h1>🎯 Test de Evaluación TDAH</h1>
                <div class="patient-name"><?php echo htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellidos']); ?></div>
                <p>Evaluación para niños menores de 5 años</p>
            </div>


            <div class="info-card">
                <h2>📋 Instrucciones Importantes</h2>
                <ul>
                    <li><strong>Este test es orientativo:</strong> No reemplaza una evaluación médica profesional</li>
                    <li><strong>Responda honestamente:</strong> Base sus respuestas en el comportamiento del niño durante los últimos 6 meses</li>
                    <li><strong>Escala de frecuencia:</strong>
                        <ul>
                            <li>Nunca (0 puntos) - El comportamiento no se presenta</li>
                            <li>A veces (1 punto) - Se presenta ocasionalmente</li>
                            <li>Frecuentemente (2 puntos) - Se presenta varias veces por semana</li>
                            <li>Siempre (3 puntos) - Se presenta diariamente o casi siempre</li>
                        </ul>
                    </li>
                    <li><strong>Tiempo estimado:</strong> 10-15 minutos</li>
                    <li><strong>Recuerde:</strong> Solo un profesional puede diagnosticar TDAH</li>
                </ul>
            </div>


            <form method="POST" action="" id="testForm">
                <?php foreach ($categorias as $cat_index => $categoria): ?>
                    <div class="categoria">
                        <div class="categoria-header">
                            <h3><?php echo $categoria['nombre']; ?></h3>
                            <p><?php echo $categoria['descripcion']; ?></p>
                        </div>


                        <?php foreach ($categoria['preguntas'] as $preg_index => $pregunta): ?>
                            <?php $pregunta_id = "cat{$cat_index}_preg{$preg_index}"; ?>
                            <div class="pregunta">
                                <div class="pregunta-texto">
                                    <?php echo ($preg_index + 1) . ". " . $pregunta; ?>
                                </div>
                                <div class="opciones">
                                    <div class="opcion">
                                        <input type="radio" name="respuestas[<?php echo $pregunta_id; ?>]" value="0" id="<?php echo $pregunta_id; ?>_0" required>
                                        <label for="<?php echo $pregunta_id; ?>_0">Nunca</label>
                                    </div>
                                    <div class="opcion">
                                        <input type="radio" name="respuestas[<?php echo $pregunta_id; ?>]" value="1" id="<?php echo $pregunta_id; ?>_1">
                                        <label for="<?php echo $pregunta_id; ?>_1">A veces</label>
                                    </div>
                                    <div class="opcion">
                                        <input type="radio" name="respuestas[<?php echo $pregunta_id; ?>]" value="2" id="<?php echo $pregunta_id; ?>_2">
                                        <label for="<?php echo $pregunta_id; ?>_2">Frecuentemente</label>
                                    </div>
                                    <div class="opcion">
                                        <input type="radio" name="respuestas[<?php echo $pregunta_id; ?>]" value="3" id="<?php echo $pregunta_id; ?>_3">
                                        <label for="<?php echo $pregunta_id; ?>_3">Siempre</label>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>


                <div class="categoria">
                    <div class="observaciones">
                        <label>💬 Observaciones Adicionales (Opcional):</label>
                        <textarea name="observaciones_adicionales" placeholder="Escriba aquí cualquier información adicional que considere relevante sobre el comportamiento del niño..."></textarea>
                    </div>
                </div>


                <button type="submit" class="btn-submit">✓ Completar Evaluación</button>
            </form>


        <?php else: ?>
            <div class="resultado">
                <?php if (isset($evaluacion_guardada)): ?>
                    <div class="alert alert-success">
                        ✓ Evaluación guardada exitosamente
                    </div>
                <?php endif; ?>


                <?php if (isset($error_guardado)): ?>
                    <div class="alert alert-error">
                        <?php echo $error_guardado; ?>
                    </div>
                <?php endif; ?>


                <h2>📊 Resultado de la Evaluación</h2>
               
                <div class="resultado-porcentaje" style="color: <?php echo $color_resultado; ?>">
                    <?php echo round($porcentaje); ?>%
                </div>


                <div class="resultado-nivel" style="color: <?php echo $color_resultado; ?>">
                    Nivel de Riesgo: <?php echo $nivel_riesgo; ?>
                </div>


                <div class="resultado-mensaje">
                    <?php echo $mensaje; ?>
                </div>


                <div class="resultado-recomendacion">
                    <h3>💡 Recomendaciones</h3>
                    <p><?php echo $recomendacion; ?></p>
                </div>


                <div class="resultado-recomendacion">
                    <h3>⚠️ Información Importante</h3>
                    <p>
                        <strong>Este test es solo una herramienta de orientación.</strong> El diagnóstico de TDAH debe ser realizado por un profesional de la salud especializado (neurología pediátrica, psiquiatría infantil o psicología clínica) mediante una evaluación integral que incluye:
                    </p>
                    <ul style="margin-top: 10px; margin-left: 20px; text-align: left;">
                        <li>Entrevistas clínicas detalladas</li>
                        <li>Observación directa del comportamiento</li>
                        <li>Evaluaciones neuropsicológicas</li>
                        <li>Información de diferentes contextos (hogar, guardería/escuela)</li>
                        <li>Descarte de otras condiciones médicas</li>
                    </ul>
                </div>


                <div class="botones-resultado">
                    <a href="test_atencion.php?id=<?php echo $paciente_id; ?>" class="btn-secondary">🔄 Nueva Evaluación</a>
                    <a href="historial_evaluaciones.php?id=<?php echo $paciente_id; ?>" class="btn-secondary">📈 Ver Historial</a>
                    <a href="evaluacion_paciente.php?id=<?php echo $paciente_id; ?>" class="btn-secondary">← Volver</a>
                </div>
            </div>
        <?php endif; ?>
    </div>


    <script>
        document.getElementById('testForm')?.addEventListener('submit', function(e) {
            const radios = document.querySelectorAll('input[type="radio"]');
            const preguntas = new Set();
           
            radios.forEach(radio => {
                preguntas.add(radio.name);
            });
           
            let respondidas = 0;
            preguntas.forEach(pregunta => {
                if (document.querySelector(`input[name="${pregunta}"]:checked`)) {
                    respondidas++;
                }
            });
           
            if (respondidas < preguntas.size) {
                e.preventDefault();
                alert('Por favor responda todas las preguntas antes de continuar.');
                return false;
            }
        });
    </script>
</body>
</html>