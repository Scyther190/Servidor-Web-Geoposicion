<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

$dataDir = 'tracks/'; // Directorio para guardar archivos por dispositivo
if (!file_exists($dataDir)) {
    mkdir($dataDir, 0755, true);
}

// Lógica para borrar el trazo de UN dispositivo específico
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['clear']) && $_GET['clear'] === 'true') {
    $deviceId = $_GET['device_id'] ?? 'unknown';
    $file = $dataDir . 'device_' . $deviceId . '.json';
    
    if (file_exists($file)) {
        unlink($file); // Borra el archivo
        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => 'Trazo borrado para dispositivo ' . $deviceId]);
    } else {
        // No es un error si el archivo no existe, significa que no hay trazo previo
        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => 'No hay trazo previo para borrar, listo para nuevo seguimiento.']);
    }
    exit();
}

// Lógica para guardar ubicaciones por dispositivo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if ($data && isset($data['device_id'])) {
        $deviceId = $data['device_id'];
        $file = $dataDir . 'device_' . $deviceId . '.json';

        $locations = [];
        if (file_exists($file)) {
            $existing_data = file_get_contents($file);
            $locations = json_decode($existing_data, true) ?: [];
        }

        $locations[] = $data;
        file_put_contents($file, json_encode($locations, JSON_PRETTY_PRINT));

        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => 'Ubicación agregada.']);
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Datos inválidos o falta device_id.']);
    }

// Lógica para obtener TODOS los dispositivos y sus trazos
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $allTracks = [];
    $files = glob($dataDir . 'device_*.json');
    
    foreach ($files as $file) {
        $deviceId = str_replace(['device_', '.json'], '', basename($file));
        $locations = json_decode(file_get_contents($file), true) ?: [];

        if (!empty($locations)) {
            $allTracks[] = [
                'device_id' => $deviceId,
                'locations' => $locations,
                'color' => getColorForDevice($deviceId) // Función para asignar colores
            ];
        }
    }
    
    echo json_encode($allTracks);
}

// Función para asignar colores únicos por dispositivo
function getColorForDevice($deviceId) {
    $colors = ['#FF0000', '#00FF00', '#0000FF', '#FFFF00', '#FF00FF', '#00FFFF', '#FFA500', '#800080', '#FFC0CB', '#A52A2A'];
    $index = crc32($deviceId) % count($colors);
    return $colors[abs($index)];
}
?>