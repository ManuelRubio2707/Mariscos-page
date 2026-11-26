<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Manejo de peticiones preflight (CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Configuración de conexión a MarisqueriaDB
$host = "localhost";
$user = "root";          // Usuario de MySQL (por defecto 'root' en XAMPP/Laragon)
$pass = "";              // Contraseña de MySQL (vacía por defecto en XAMPP/Laragon)
$db   = "MarisqueriaDB"; // Nombre de tu base de datos

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

// Verificar conexión
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Error de conexión a MarisqueriaDB: " . $conn->connect_error]);
    exit;
}

$action = $_GET['action'] ?? '';
$data = json_decode(file_get_contents("php://input"), true);

switch ($action) {
    // 1. LISTAR TODOS LOS INSUMOS (Incluye unidad en cajas y fecha para el reporte)
    case 'listar':
        $sql = "SELECT id, nombre, cantidad, unidad_medida, categoria, imagen, fecha_actualizacion 
                FROM insumos 
                ORDER BY id ASC";
        $result = $conn->query($sql);

        if (!$result) {
            http_response_code(500);
            echo json_encode(["error" => "Error en consulta: " . $conn->error]);
            break;
        }

        $insumos = [];
        while ($row = $result->fetch_assoc()) {
            $row['id'] = (int)$row['id'];
            $row['cantidad'] = (int)$row['cantidad'];
            $insumos[] = $row;
        }
        echo json_encode($insumos);
        break;

    // 2. INSERTAR NUEVO INSUMO (Se guarda por defecto con unidad_medida = 'cajas')
    case 'insertar':
        if (empty($data['nombre'])) {
            http_response_code(400);
            echo json_encode(["error" => "El nombre del insumo es obligatorio"]);
            break;
        }

        $nombre = trim($data['nombre']);
        $cantidad = isset($data['cantidad']) ? (int)$data['cantidad'] : 0;
        $unidad = 'cajas';
        $categoria = $data['categoria'] ?? 'Pez';
        $imagen = $data['imagen'] ?? '';

        $stmt = $conn->prepare("INSERT INTO insumos (nombre, cantidad, unidad_medida, categoria, imagen) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sisss", $nombre, $cantidad, $unidad, $categoria, $imagen);

        if ($stmt->execute()) {
            echo json_encode([
                "success" => true,
                "id" => $conn->insert_id,
                "mensaje" => "Insumo registrado en cajas correctamente"
            ]);
        } else {
            http_response_code(500);
            echo json_encode(["error" => $stmt->error]);
        }
        $stmt->close();
        break;

    // 3. MODIFICAR INSUMO EXISTENTE (Actualiza automáticamente fecha_actualizacion en MySQL)
    case 'modificar':
        if (empty($data['id']) || empty($data['nombre'])) {
            http_response_code(400);
            echo json_encode(["error" => "ID y nombre son obligatorios para modificar"]);
            break;
        }

        $id = (int)$data['id'];
        $nombre = trim($data['nombre']);
        $cantidad = isset($data['cantidad']) ? (int)$data['cantidad'] : 0;
        $categoria = $data['categoria'] ?? 'Pez';
        $imagen = $data['imagen'] ?? '';

        $stmt = $conn->prepare("UPDATE insumos SET nombre = ?, cantidad = ?, categoria = ?, imagen = ? WHERE id = ?");
        $stmt->bind_param("sissi", $nombre, $cantidad, $categoria, $imagen, $id);

        if ($stmt->execute()) {
            echo json_encode([
                "success" => true,
                "mensaje" => "Insumo actualizado correctamente"
            ]);
        } else {
            http_response_code(500);
            echo json_encode(["error" => $stmt->error]);
        }
        $stmt->close();
        break;

    default:
        http_response_code(400);
        echo json_encode(["error" => "Acción no válida"]);
        break;
}

$conn->close();
?>