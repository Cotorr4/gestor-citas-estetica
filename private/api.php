<?php
require_once 'config.php';

$action = $_GET['action'] ?? null;
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true) ?? $_GET;

switch ($action) {
    case 'listar_tratamientos':
        listarTratamientos();
        break;
    case 'crear_tratamiento':
        crearTratamiento($data);
        break;
    case 'listar_citas':
        listarCitas($data);
        break;
    case 'crear_cita':
        crearCita($data);
        break;
    case 'actualizar_cita':
        actualizarCita($data);
        break;
    case 'eliminar_cita':
        eliminarCita($data);
        break;
    case 'obtener_horarios_disponibles':
        obtenerHorariosDisponibles($data);
        break;
    case 'listar_citas_por_fecha':
        listarCitasPorFecha($data);
        break;
    default:
        echo json_encode(['error' => 'Acción no válida']);
}

function listarTratamientos() {
    global $conn;
    $result = $conn->query("SELECT * FROM tratamientos ORDER BY nombre ASC");
    $tratamientos = [];
    while ($row = $result->fetch_assoc()) {
        $tratamientos[] = $row;
    }
    echo json_encode($tratamientos);
}

function crearTratamiento($data) {
    global $conn;
    $nombre = $conn->real_escape_string($data['nombre'] ?? '');
    $descripcion = $conn->real_escape_string($data['descripcion'] ?? '');
    $duracion = intval($data['duracion'] ?? 30);
    $precio = floatval($data['precio'] ?? 0);

    if (!$nombre) {
        echo json_encode(['success' => false, 'error' => 'El nombre del tratamiento es requerido']);
        return;
    }

    $sql = "INSERT INTO tratamientos (nombre, descripcion, duracion_minutos, precio) 
            VALUES ('$nombre', '$descripcion', $duracion, $precio)";
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Tratamiento creado exitosamente', 'id' => $conn->insert_id]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

function crearCita($data) {
    global $conn;
    $cliente_nombre = $conn->real_escape_string($data['cliente_nombre'] ?? '');
    $cliente_telefono = $conn->real_escape_string($data['cliente_telefono'] ?? '');
    $cliente_email = $conn->real_escape_string($data['cliente_email'] ?? '');
    $tratamiento_id = intval($data['tratamiento_id'] ?? 0);
    $fecha_cita = $conn->real_escape_string($data['fecha_cita'] ?? '');
    $hora_cita = $conn->real_escape_string($data['hora_cita'] ?? '');
    $notas = $conn->real_escape_string($data['notas'] ?? '');

    if (!$cliente_nombre || !$tratamiento_id || !$fecha_cita || !$hora_cita) {
        echo json_encode(['success' => false, 'error' => 'Faltan campos requeridos']);
        return;
    }

    $fechaHora = $fecha_cita . ' ' . $hora_cita;
    
    // Verificar si el horario está disponible
    $check = $conn->query("SELECT id FROM citas 
                          WHERE fecha_cita = '$fechaHora' 
                          AND estado != 'cancelada'");
    
    if ($check->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Este horario ya está reservado']);
        return;
    }

    $sql = "INSERT INTO citas (cliente_nombre, cliente_telefono, cliente_email, tratamiento_id, 
                             fecha_cita, notas, estado, fecha_creacion) 
            VALUES ('$cliente_nombre', '$cliente_telefono', '$cliente_email', $tratamiento_id, 
                   '$fechaHora', '$notas', 'confirmada', NOW())";
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Cita creada exitosamente', 'id' => $conn->insert_id]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

function listarCitas($data) {
    global $conn;
    $filtro = '';
    
    if (isset($data['fecha'])) {
        $fecha = $conn->real_escape_string($data['fecha']);
        $filtro = " AND DATE(c.fecha_cita) = '$fecha'";
    }

    $result = $conn->query("SELECT c.*, t.nombre as tratamiento_nombre, t.precio 
                           FROM citas c 
                           LEFT JOIN tratamientos t ON c.tratamiento_id = t.id 
                           WHERE c.estado != 'cancelada' $filtro
                           ORDER BY c.fecha_cita ASC");
    $citas = [];
    while ($row = $result->fetch_assoc()) {
        $citas[] = $row;
    }
    echo json_encode($citas);
}

function listarCitasPorFecha($data) {
    global $conn;
    $fecha = $conn->real_escape_string($data['fecha'] ?? date('Y-m-d'));
    
    $result = $conn->query("SELECT c.*, t.nombre as tratamiento_nombre, t.precio, t.duracion_minutos
                           FROM citas c 
                           LEFT JOIN tratamientos t ON c.tratamiento_id = t.id 
                           WHERE DATE(c.fecha_cita) = '$fecha'
                           AND c.estado != 'cancelada'
                           ORDER BY c.fecha_cita ASC");
    $citas = [];
    while ($row = $result->fetch_assoc()) {
        $citas[] = $row;
    }
    echo json_encode($citas);
}

function actualizarCita($data) {
    global $conn;
    $id = intval($data['id'] ?? 0);
    $cliente_nombre = $conn->real_escape_string($data['cliente_nombre'] ?? '');
    $cliente_telefono = $conn->real_escape_string($data['cliente_telefono'] ?? '');
    $cliente_email = $conn->real_escape_string($data['cliente_email'] ?? '');
    $estado = $conn->real_escape_string($data['estado'] ?? 'confirmada');
    $notas = $conn->real_escape_string($data['notas'] ?? '');

    $sql = "UPDATE citas SET 
            cliente_nombre='$cliente_nombre',
            cliente_telefono='$cliente_telefono',
            cliente_email='$cliente_email',
            estado='$estado',
            notas='$notas'
            WHERE id=$id";
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Cita actualizada exitosamente']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

function eliminarCita($data) {
    global $conn;
    $id = intval($data['id'] ?? 0);
    
    $sql = "UPDATE citas SET estado='cancelada' WHERE id=$id";
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Cita cancelada exitosamente']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

function obtenerHorariosDisponibles($data) {
    global $conn;
    $fecha = $conn->real_escape_string($data['fecha'] ?? date('Y-m-d'));
    $tratamiento_id = intval($data['tratamiento_id'] ?? 1);

    // Obtener duración del tratamiento
    $tratRes = $conn->query("SELECT duracion_minutos FROM tratamientos WHERE id=$tratamiento_id");
    $trat = $tratRes->fetch_assoc();
    $duracion = $trat['duracion_minutos'] ?? 30;

    // Horarios disponibles: 09:00 a 18:00, cada 30 minutos
    $horarios = [];
    $inicio = strtotime("09:00");
    $fin = strtotime("18:00");
    
    // Obtener citas del día
    $citasRes = $conn->query("SELECT DATE_FORMAT(fecha_cita, '%H:%i') as hora 
                             FROM citas 
                             WHERE DATE(fecha_cita) = '$fecha' 
                             AND estado != 'cancelada'");
    $citasOcupadas = [];
    while ($row = $citasRes->fetch_assoc()) {
        $citasOcupadas[] = $row['hora'];
    }

    for ($t = $inicio; $t < $fin; $t += 1800) { // 1800 segundos = 30 minutos
        $hora = date('H:i', $t);
        if (!in_array($hora, $citasOcupadas)) {
            $horarios[] = $hora;
        }
    }

    echo json_encode($horarios);
}
?>
