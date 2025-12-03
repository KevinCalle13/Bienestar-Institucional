<?php
function registrarCambioEstado($conn, $becaId, $estadoAnterior, $estadoNuevo, $observaciones) {
    $fechaCambio = date('Y-m-d H:i:s');
    
    $stmt = $conn->prepare("INSERT INTO historial_becas (beca_id, fecha_cambio, estado_anterior, estado_nuevo, observaciones) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $becaId, $fechaCambio, $estadoAnterior, $estadoNuevo, $observaciones);
    
    $resultado = $stmt->execute();
    $stmt->close();
    
    return $resultado;
}

function obtenerHistorialBeca($conn, $becaId) {
    $query = "SELECT fecha_cambio, estado_anterior, estado_nuevo, observaciones 
             FROM historial_becas 
             WHERE beca_id = ? 
             ORDER BY fecha_cambio DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $becaId);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $stmt->close();
    
    $historial = [];
    while ($registro = $resultado->fetch_assoc()) {
        $registro['fecha_cambio'] = date('d/m/Y H:i:s', strtotime($registro['fecha_cambio']));
        $historial[] = $registro;
    }
    
    return $historial;
}

function formatearHistorialParaVista($historial) {
    $html = '<div class="timeline">';
    
    foreach ($historial as $registro) {
        $html .= '<div class="timeline-item">';
        $html .= '<div class="timeline-date">' . $registro['fecha_cambio'] . '</div>';
        $html .= '<div class="timeline-content">';
        $html .= '<p><strong>Cambio de estado:</strong> ' . 
                htmlspecialchars($registro['estado_anterior']) . ' → ' . 
                htmlspecialchars($registro['estado_nuevo']) . '</p>';
        if (!empty($registro['observaciones'])) {
            $html .= '<p><strong>Observaciones:</strong> ' . 
                    htmlspecialchars($registro['observaciones']) . '</p>';
        }
        $html .= '</div></div>';
    }
    
    $html .= '</div>';
    return $html;
}
?>