<?php
/**
 * Script para obtener ciudades según la provincia seleccionada
 */

// Incluir archivo de configuración de base de datos
require_once 'config/db.php';

// Verificar si se ha enviado la provincia
if (isset($_GET['provincia'])) {
    // Conectar a la base de datos
    $conexion = conectarDB();
    
    // Obtener y limpiar la provincia
    $provincia = limpiarDato($_GET['provincia'], $conexion);
    
    // Arreglo de ciudades por provincia (datos de ejemplo)
    $ciudades_por_provincia = [
        'Azuay' => ['Cuenca', 'Gualaceo', 'Paute', 'Sigsig', 'Girón', 'Santa Isabel', 'Chordeleg', 'Nabón', 'Oña', 'Pucará', 'San Fernando', 'Sevilla de Oro', 'Guachapala', 'El Pan', 'Camilo Ponce Enríquez'],
        'Bolívar' => ['Guaranda', 'Chimbo', 'San Miguel', 'Chillanes', 'Echeandía', 'Caluma', 'Las Naves'],
        'Cañar' => ['Azogues', 'Biblián', 'Cañar', 'La Troncal', 'El Tambo', 'Déleg', 'Suscal'],
        'Carchi' => ['Tulcán', 'San Pedro de Huaca', 'Montúfar', 'Bolívar', 'Espejo', 'Mira'],
        'Chimborazo' => ['Riobamba', 'Alausí', 'Colta', 'Chambo', 'Chunchi', 'Guamote', 'Guano', 'Pallatanga', 'Penipe', 'Cumandá'],
        'Cotopaxi' => ['Latacunga', 'La Maná', 'Pangua', 'Pujilí', 'Salcedo', 'Saquisilí', 'Sigchos'],
        'El Oro' => ['Machala', 'Arenillas', 'Atahualpa', 'Balsas', 'Chilla', 'El Guabo', 'Huaquillas', 'Marcabelí', 'Pasaje', 'Piñas', 'Portovelo', 'Santa Rosa', 'Zaruma', 'Las Lajas'],
        'Esmeraldas' => ['Esmeraldas', 'Eloy Alfaro', 'Muisne', 'Quinindé', 'San Lorenzo', 'Atacames', 'Rioverde'],
        'Galápagos' => ['San Cristóbal', 'Isabela', 'Santa Cruz'],
        'Guayas' => ['Guayaquil', 'Alfredo Baquerizo Moreno', 'Balao', 'Balzar', 'Colimes', 'Daule', 'Durán', 'El Empalme', 'El Triunfo', 'Milagro', 'Naranjal', 'Naranjito', 'Palestina', 'Pedro Carbo', 'Samborondón', 'Santa Lucía', 'Salitre', 'San Jacinto de Yaguachi', 'Playas', 'Simón Bolívar', 'Coronel Marcelino Maridueña', 'Lomas de Sargentillo', 'Nobol', 'General Antonio Elizalde', 'Isidro Ayora'],
        'Imbabura' => ['Ibarra', 'Antonio Ante', 'Cotacachi', 'Otavalo', 'Pimampiro', 'San Miguel de Urcuquí'],
        'Loja' => ['Loja', 'Calvas', 'Catamayo', 'Celica', 'Chaguarpamba', 'Espíndola', 'Gonzanamá', 'Macará', 'Paltas', 'Puyango', 'Saraguro', 'Sozoranga', 'Zapotillo', 'Pindal', 'Quilanga', 'Olmedo'],
        'Los Ríos' => ['Babahoyo', 'Baba', 'Montalvo', 'Puebloviejo', 'Quevedo', 'Urdaneta', 'Ventanas', 'Vinces', 'Palenque', 'Buena Fe', 'Valencia', 'Mocache', 'Quinsaloma'],
        'Manabí' => ['Portoviejo', 'Bolívar', 'Chone', 'El Carmen', 'Flavio Alfaro', 'Jipijapa', 'Junín', 'Manta', 'Montecristi', 'Paján', 'Pichincha', 'Rocafuerte', 'Santa Ana', 'Sucre', 'Tosagua', '24 de Mayo', 'Pedernales', 'Olmedo', 'Puerto López', 'Jama', 'Jaramijó', 'San Vicente'],
        'Morona Santiago' => ['Morona', 'Gualaquiza', 'Limón Indanza', 'Palora', 'Santiago', 'Sucúa', 'Huamboya', 'San Juan Bosco', 'Taisha', 'Logroño', 'Pablo Sexto', 'Tiwintza'],
        'Napo' => ['Tena', 'Archidona', 'El Chaco', 'Quijos', 'Carlos Julio Arosemena Tola'],
        'Orellana' => ['Francisco de Orellana', 'Aguarico', 'La Joya de los Sachas', 'Loreto'],
        'Pastaza' => ['Pastaza', 'Mera', 'Santa Clara', 'Arajuno'],
        'Pichincha' => ['Quito', 'Cayambe', 'Mejía', 'Pedro Moncayo', 'Rumiñahui', 'San Miguel de los Bancos', 'Pedro Vicente Maldonado', 'Puerto Quito'],
        'Santa Elena' => ['Santa Elena', 'La Libertad', 'Salinas'],
        'Santo Domingo de los Tsáchilas' => ['Santo Domingo'],
        'Sucumbíos' => ['Lago Agrio', 'Gonzalo Pizarro', 'Putumayo', 'Shushufindi', 'Sucumbíos', 'Cascales', 'Cuyabeno'],
        'Tungurahua' => ['Ambato', 'Baños de Agua Santa', 'Cevallos', 'Mocha', 'Patate', 'Quero', 'San Pedro de Pelileo', 'Santiago de Píllaro', 'Tisaleo'],
        'Zamora Chinchipe' => ['Zamora', 'Chinchipe', 'Nangaritza', 'Yacuambi', 'Yantzaza', 'El Pangui', 'Centinela del Cóndor', 'Palanda', 'Paquisha']
    ];
    
    // Obtener las ciudades para la provincia seleccionada
    $ciudades = isset($ciudades_por_provincia[$provincia]) ? $ciudades_por_provincia[$provincia] : [];
    
    // Devolver las ciudades en formato JSON
    header('Content-Type: application/json');
    echo json_encode($ciudades);
    
    // Cerrar la conexión
    $conexion->close();
} else {
    // Si no se ha enviado la provincia, devolver un arreglo vacío
    header('Content-Type: application/json');
    echo json_encode([]);
}
?>