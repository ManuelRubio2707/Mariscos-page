<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "MarisqueriaDB";

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Error de conexión a MarisqueriaDB: " . $conn->connect_error]);
    exit;
}

// Asegurar que exista la carpeta 'img/' localmente
$uploadDir = __DIR__ . '/img/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Función auxiliar para procesar y guardar la imagen en la carpeta local 'img/'
function guardarImagenLocal($fileInputName, $uploadDir) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null; // No se subió archivo nuevo
    }

    $file = $_FILES[$fileInputName];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    if (!in_array($ext, $permitidas)) {
        return false; // Formato no permitido
    }

    // Generar nombre único para evitar sobrescribir archivos con el mismo nombre
    $nuevoNombre = uniqid('insumo_') . '.' . $ext;
    $rutaDestino = $uploadDir . $nuevoNombre;

    if (move_uploaded_file($file['tmp_name'], $rutaDestino)) {
        return 'img/' . $nuevoNombre; // Ruta relativa que se guarda en MySQL
    }

    return false;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    // 1. LISTAR TODOS LOS INSUMOS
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

    // 2. INSERTAR NUEVO INSUMO CON IMAGEN LOCAL
    case 'insertar':
        $nombre = trim($_POST['nombre'] ?? '');
        if (empty($nombre)) {
            http_response_code(400);
            echo json_encode(["error" => "El nombre del insumo es obligatorio"]);
            break;
        }

        $cantidad = isset($_POST['cantidad']) ? (int)$_POST['cantidad'] : 0;
        $unidad = 'cajas';
        $categoria = $_POST['categoria'] ?? 'Pez';

        $rutaImagen = guardarImagenLocal('imagen', $uploadDir);
        if ($rutaImagen === false) {
            http_response_code(400);
            echo json_encode(["error" => "Formato de imagen inválido (usa JPG, PNG o WEBP)"]);
            break;
        }
        // Si no seleccionó archivo, asigna ruta local por defecto
        if ($rutaImagen === null) {
            $rutaImagen = 'img/default.png';
        }

        $stmt = $conn->prepare("INSERT INTO insumos (nombre, cantidad, unidad_medida, categoria, imagen) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sisss", $nombre, $cantidad, $unidad, $categoria, $rutaImagen);

        if ($stmt->execute()) {
            echo json_encode([
                "success" => true,
                "id" => $conn->insert_id,
                "imagen" => $rutaImagen
            ]);
        } else {
            http_response_code(500);
            echo json_encode(["error" => $stmt->error]);
        }
        $stmt->close();
        break;

    // 3. MODIFICAR INSUMO (Mantiene la foto local anterior si no se sube una nueva)
    case 'modificar':
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $nombre = trim($_POST['nombre'] ?? '');

        if ($id <= 0 || empty($nombre)) {
            http_response_code(400);
            echo json_encode(["error" => "ID y nombre son obligatorios"]);
            break;
        }

        $cantidad = isset($_POST['cantidad']) ? (int)$_POST['cantidad'] : 0;
        $categoria = $_POST['categoria'] ?? 'Pez';

        $rutaImagenNueva = guardarImagenLocal('imagen', $uploadDir);
        if ($rutaImagenNueva === false) {
            http_response_code(400);
            echo json_encode(["error" => "Formato de imagen inválido"]);
            break;
        }

        if ($rutaImagenNueva !== null) {
            // Se subió una imagen nueva: actualizamos todos los campos incluida la imagen
            $stmt = $conn->prepare("UPDATE insumos SET nombre = ?, cantidad = ?, categoria = ?, imagen = ? WHERE id = ?");
            $stmt->bind_param("sissi", $nombre, $cantidad, $categoria, $rutaImagenNueva, $id);
        } else {
            // No se eligió archivo nuevo: conservamos la imagen local que ya tenía
            $stmt = $conn->prepare("UPDATE insumos SET nombre = ?, cantidad = ?, categoria = ? WHERE id = ?");
            $stmt->bind_param("sisi", $nombre, $cantidad, $categoria, $id);
        }

        if ($stmt->execute()) {
            echo json_encode(["success" => true]);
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
