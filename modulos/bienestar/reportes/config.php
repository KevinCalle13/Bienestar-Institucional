<?php
require_once '../../../conexion.php';

// Obtener responsables activos de la base de datos
function obtenerResponsables() {
    global $conex;
    $sql = "SELECT id, nombre FROM responsables_reportes WHERE estado = 'activo' ORDER BY nombre";
    $result = $conex->query($sql);
    $responsables = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $responsables[] = $row;
        }
    }
    
    return $responsables;
}
// Lista de responsables de seguimiento
$responsables = [
    'ALBARRACÍN YUPA JAIME RIGOBERTO',
    'AVILA VILLA MAIRA VICTORIA',
    'BANEGAS ULLAURI RÓMULO HERNAN',
    'CALDAS LEÓN SEBASTIÁN DANILO',
    'GUACHÚN GUACHÚN BAIRON FERNANDO',
    'GUAMANRRIGRA MOCHA SEGUNDO RAÚL',
    'LOJANO LAZO MONICA FABIOLA',
    'LOZANO YUNEZ LUIS FERNANDO',
    'HUAYAMAVE ANGUINSACA BELEN MAGDALENA',
    'MATOVELLE SOLANO LAURA NIEVES',
    'MAXI JARA BRYAM ISMAEL',
    'MEJÍA JIMÉNEZ MAURO ANDRÉS',
    'NARANJO RODRIGUEZ LUIS MIGUEL',
    'ORELLANA VÁSQUEZ FABIOLA ELIZABETH',
    'ROBLES YEPEZ YOLI GENESIS',
    'SARMIENTO INGA JAVIER HUMBERTO',
    'SARMIENTO SARMIENTO DANIEL ANÍBAL',
    'SOTO TOROMORENO ADRIANA DEL CARMEN',
    'ULQUIANGO BARRERA MIGUEL SANTIAGO',
    'YAMIL YASSER YUNEZ LÓPEZ',
    'YUNEZ BAQUERO EDITH MERCEDES MARITZA'
];