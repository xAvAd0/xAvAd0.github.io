<?php
// ============================================
// SISTEMA DE RESTAURANTE - VERSIÓN COMPLETA
// SIN TOTAL DEL DÍA EN COCINA
// ============================================

// === FUNCIONES DE ARCHIVO ===
function leerJSON($archivo) {
    $ruta = __DIR__ . '/data/' . $archivo;
    if (!file_exists($ruta)) return [];
    return json_decode(file_get_contents($ruta), true) ?: [];
}

function escribirJSON($archivo, $datos) {
    $ruta = __DIR__ . '/data/' . $archivo;
    file_put_contents($ruta, json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// === CREAR CARPETA DATA ===
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0777, true);
}

// === INICIALIZAR ARCHIVOS VACÍOS ===
function inicializarDatos() {
    if (!file_exists(__DIR__ . '/data/categorias.json')) {
        escribirJSON('categorias.json', []);
    }
    if (!file_exists(__DIR__ . '/data/productos.json')) {
        escribirJSON('productos.json', []);
    }
    if (!file_exists(__DIR__ . '/data/complementos.json')) {
        escribirJSON('complementos.json', []);
    }
    if (!file_exists(__DIR__ . '/data/ordenes.json')) {
        escribirJSON('ordenes.json', []);
    }
    if (!file_exists(__DIR__ . '/data/config.json')) {
        escribirJSON('config.json', ['total_dia' => 0, 'ultimo_id' => 0]);
    }
}

// === API ===
if (isset($_GET['accion'])) {
    $accion = $_GET['accion'];
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    header('Content-Type: application/json');
    
    // === CATEGORÍAS ===
    if ($accion == 'get_categorias') {
        echo json_encode(leerJSON('categorias.json'));
        exit;
    }
    
    if ($accion == 'add_categoria') {
        $categorias = leerJSON('categorias.json');
        $categorias[] = ['id' => time(), 'nombre' => $data['nombre']];
        escribirJSON('categorias.json', $categorias);
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($accion == 'delete_categoria') {
        $categorias = leerJSON('categorias.json');
        $categorias = array_filter($categorias, fn($c) => $c['id'] != $data['id']);
        escribirJSON('categorias.json', array_values($categorias));
        echo json_encode(['success' => true]);
        exit;
    }
    
    // === PRODUCTOS ===
    if ($accion == 'get_productos') {
        $productos = leerJSON('productos.json');
        if (isset($_GET['categoria'])) {
            $productos = array_filter($productos, fn($p) => $p['categoria'] == $_GET['categoria']);
        }
        echo json_encode(array_values($productos));
        exit;
    }
    
    if ($accion == 'add_producto') {
        $productos = leerJSON('productos.json');
        $config = leerJSON('config.json');
        $productos[] = [
            'id' => ++$config['ultimo_id'],
            'nombre' => $data['nombre'],
            'categoria' => $data['categoria'],
            'precio' => (float)$data['precio']
        ];
        escribirJSON('productos.json', $productos);
        escribirJSON('config.json', $config);
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($accion == 'edit_producto') {
        $productos = leerJSON('productos.json');
        foreach ($productos as &$p) {
            if ($p['id'] == $data['id']) {
                $p['nombre'] = $data['nombre'];
                $p['precio'] = (float)$data['precio'];
                break;
            }
        }
        escribirJSON('productos.json', $productos);
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($accion == 'delete_producto') {
        $productos = leerJSON('productos.json');
        $productos = array_filter($productos, fn($p) => $p['id'] != $data['id']);
        escribirJSON('productos.json', array_values($productos));
        echo json_encode(['success' => true]);
        exit;
    }
    
    // === COMPLEMENTOS ===
    if ($accion == 'get_complementos') {
        echo json_encode(leerJSON('complementos.json'));
        exit;
    }
    
    if ($accion == 'add_complemento') {
        $complementos = leerJSON('complementos.json');
        $complementos[] = $data['nombre'];
        escribirJSON('complementos.json', $complementos);
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($accion == 'delete_complemento') {
        $complementos = leerJSON('complementos.json');
        $complementos = array_values(array_filter($complementos, fn($c) => $c != $data['nombre']));
        escribirJSON('complementos.json', $complementos);
        echo json_encode(['success' => true]);
        exit;
    }
    
    // === ÓRDENES ===
    if ($accion == 'crear_orden') {
        $ordenes = leerJSON('ordenes.json');
        $config = leerJSON('config.json');
        $orden = [
            'id' => ++$config['ultimo_id'],
            'cliente' => $data['cliente'],
            'fecha' => date('Y-m-d H:i:s'),
            'hora' => date('H:i'),
            'items' => $data['items'],
            'total' => array_sum(array_map(fn($i) => $i['precio'] * $i['cantidad'], $data['items'])),
            'estado' => 'Pendiente'
        ];
        $ordenes[] = $orden;
        $config['total_dia'] += $orden['total'];
        escribirJSON('ordenes.json', $ordenes);
        escribirJSON('config.json', $config);
        echo json_encode(['success' => true]);
        exit;
    }
    
    // === EDITAR ORDEN (agregar items) ===
    if ($accion == 'editar_orden') {
        $ordenes = leerJSON('ordenes.json');
        foreach ($ordenes as &$o) {
            if ($o['id'] == $data['id']) {
                foreach ($data['items'] as $item) {
                    $o['items'][] = $item;
                }
                $o['total'] = array_sum(array_map(fn($i) => $i['precio'] * $i['cantidad'], $o['items']));
                break;
            }
        }
        escribirJSON('ordenes.json', $ordenes);
        echo json_encode(['success' => true]);
        exit;
    }
    
    // === ELIMINAR ITEM INDIVIDUAL DE UNA ORDEN ===
    if ($accion == 'eliminar_item_orden') {
        $ordenes = leerJSON('ordenes.json');
        foreach ($ordenes as &$o) {
            if ($o['id'] == $data['orden_id']) {
                if (isset($o['items'][$data['item_index']])) {
                    array_splice($o['items'], $data['item_index'], 1);
                    $o['total'] = array_sum(array_map(fn($i) => $i['precio'] * $i['cantidad'], $o['items']));
                }
                break;
            }
        }
        escribirJSON('ordenes.json', $ordenes);
        echo json_encode(['success' => true]);
        exit;
    }
    
    // === ELIMINAR ORDEN COMPLETA ===
    if ($accion == 'eliminar_orden') {
        $ordenes = leerJSON('ordenes.json');
        $ordenes = array_filter($ordenes, fn($o) => $o['id'] != $data['id']);
        escribirJSON('ordenes.json', array_values($ordenes));
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($accion == 'get_orden') {
        $ordenes = leerJSON('ordenes.json');
        $orden = null;
        foreach ($ordenes as $o) {
            if ($o['id'] == $data['id']) {
                $orden = $o;
                break;
            }
        }
        echo json_encode($orden);
        exit;
    }
    
    if ($accion == 'get_ordenes') {
        $ordenes = leerJSON('ordenes.json');
        $activas = array_filter($ordenes, fn($o) => $o['estado'] != 'Entregada');
        echo json_encode(array_values($activas));
        exit;
    }
    
    if ($accion == 'actualizar_estado') {
        $ordenes = leerJSON('ordenes.json');
        foreach ($ordenes as &$o) {
            if ($o['id'] == $data['id']) {
                $o['estado'] = $data['estado'];
                break;
            }
        }
        escribirJSON('ordenes.json', $ordenes);
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($accion == 'get_total') {
        echo json_encode(['total' => leerJSON('config.json')['total_dia'] ?? 0]);
        exit;
    }
    
    if ($accion == 'reset_day') {
        $ordenes = leerJSON('ordenes.json');
        $ordenes = array_filter($ordenes, fn($o) => $o['estado'] != 'Entregada');
        escribirJSON('ordenes.json', array_values($ordenes));
        $config = leerJSON('config.json');
        $config['total_dia'] = 0;
        escribirJSON('config.json', $config);
        echo json_encode(['success' => true]);
        exit;
    }
    
    // === HISTORIAL DEL DÍA ===
    if ($accion == 'get_historial') {
        $ordenes = leerJSON('ordenes.json');
        $hoy = date('Y-m-d');
        $historial = array_filter($ordenes, function($o) use ($hoy) {
            return isset($o['fecha']) && date('Y-m-d', strtotime($o['fecha'])) == $hoy;
        });
        $historial = array_values($historial);
        usort($historial, function($a, $b) {
            return strtotime($b['fecha']) - strtotime($a['fecha']);
        });
        echo json_encode($historial);
        exit;
    }
    
    echo json_encode(['error' => 'Acción no válida']);
    exit;
}

// === INICIALIZAR ===
inicializarDatos();
$categorias = leerJSON('categorias.json');
$productos = leerJSON('productos.json');
$complementos = leerJSON('complementos.json');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🍽️ Restaurante</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f0f2f5; padding: 10px; }
        .container { max-width: 850px; margin: 0 auto; }
        .nav { display: flex; gap: 8px; margin-bottom: 15px; flex-wrap: wrap; }
        .nav button { flex:1; padding:12px; border:none; border-radius:10px; font-size:16px; font-weight:600; cursor:pointer; background:white; box-shadow:0 2px 8px rgba(0,0,0,0.08); transition: all 0.3s; }
        .nav button:hover { transform: translateY(-2px); }
        .nav button.active { background:#ff6b35; color:white; }
        .panel { display:none; background:white; border-radius:12px; padding:15px; box-shadow:0 2px 12px rgba(0,0,0,0.08); }
        .panel.active { display:block; }
        
        /* MESERO */
        .cliente-input { display:flex; gap:8px; margin-bottom:12px; flex-wrap:wrap; }
        .cliente-input input { flex:1; padding:10px; border:2px solid #ddd; border-radius:8px; font-size:16px; }
        .cliente-input input:focus { border-color:#ff6b35; outline:none; }
        .btn-nuevo { padding:10px 24px; background:#ff6b35; color:white; border:none; border-radius:8px; font-weight:700; cursor:pointer; transition: all 0.3s; }
        .btn-nuevo:hover:not(:disabled) { background:#e55a2b; transform: translateY(-2px); }
        .btn-nuevo:disabled { opacity:0.5; cursor:not-allowed; }
        .categorias { display:flex; gap:8px; overflow-x:auto; padding:8px 0; margin-bottom:10px; flex-wrap:wrap; }
        .categorias button { padding:8px 20px; border:2px solid #ddd; border-radius:20px; background:white; font-weight:600; cursor:pointer; white-space:nowrap; transition: all 0.3s; }
        .categorias button:hover { border-color:#ff6b35; }
        .categorias button.active { background:#ff6b35; color:white; border-color:#ff6b35; }
        .productos { display:grid; grid-template-columns:repeat(auto-fill, minmax(130px,1fr)); gap:8px; margin-bottom:12px; max-height:300px; overflow-y:auto; }
        .producto { padding:12px; background:#f8f9fa; border-radius:8px; text-align:center; cursor:pointer; border:2px solid transparent; transition: all 0.3s; }
        .producto:hover { border-color:#ff6b35; transform: translateY(-2px); }
        .producto:active { transform: scale(0.95); }
        .producto .precio { color:#ff6b35; font-weight:700; }
        .pedido-actual { border-top:2px solid #eee; padding-top:10px; max-height:250px; overflow-y:auto; }
        .item-pedido { display:flex; justify-content:space-between; align-items:center; padding:8px 10px; background:#f8f9fa; border-radius:6px; margin-bottom:4px; font-size:14px; flex-wrap:wrap; }
        .item-pedido .detalles { font-size:12px; color:#666; margin-top:2px; }
        .btn-eliminar { background:#e74c3c; color:white; border:none; border-radius:50%; width:24px; height:24px; cursor:pointer; font-size:16px; transition: all 0.3s; }
        .btn-eliminar:hover { background:#c0392b; transform: scale(1.1); }
        .total-pedido { display:flex; justify-content:space-between; align-items:center; padding:10px 0; font-weight:700; font-size:18px; flex-wrap:wrap; gap:8px; }
        .total-pedido span { color:#ff6b35; }
        .btn-enviar { padding:10px 30px; background:#27ae60; color:white; border:none; border-radius:8px; font-weight:700; cursor:pointer; transition: all 0.3s; }
        .btn-enviar:hover { background:#219a52; transform: translateY(-2px); }
        .btn-cancelar { padding:10px 20px; background:#e74c3c; color:white; border:none; border-radius:8px; cursor:pointer; transition: all 0.3s; }
        .btn-cancelar:hover { background:#c0392b; }
        
        /* MODAL PRODUCTO */
        .modal-overlay { position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.6); display:flex; align-items:center; justify-content:center; z-index:1000; padding:15px; }
        .modal { background:white; border-radius:12px; padding:20px; max-width:450px; width:100%; max-height:90vh; overflow-y:auto; animation: slideIn 0.3s ease; }
        @keyframes slideIn { from { transform: translateY(30px); opacity:0; } to { transform: translateY(0); opacity:1; } }
        .modal h2 { text-align:center; margin-bottom:15px; color:#2c3e50; }
        .cantidad { display:flex; justify-content:center; align-items:center; gap:20px; margin-bottom:15px; }
        .cantidad button { width:40px; height:40px; border-radius:50%; border:none; font-size:24px; background:#eee; cursor:pointer; transition: all 0.3s; }
        .cantidad button:hover { background:#ddd; transform: scale(1.1); }
        .cantidad span { font-size:24px; font-weight:700; min-width:30px; text-align:center; }
        .complementos label { display:inline-block; margin:3px 6px 3px 0; padding:4px 12px; background:#f0f2f5; border-radius:15px; font-size:14px; cursor:pointer; transition: all 0.3s; }
        .complementos label:hover { background:#e0e0e0; }
        .salsa-btns { display:flex; flex-wrap:wrap; gap:6px; margin:8px 0 12px; }
        .salsa-btns button { padding:6px 16px; border:2px solid #ddd; border-radius:15px; background:white; cursor:pointer; transition: all 0.3s; }
        .salsa-btns button:hover { border-color:#ff6b35; }
        .salsa-btns button.selected { background:#ff6b35; color:white; border-color:#ff6b35; }
        .notas-input { width:100%; padding:8px; border:2px solid #ddd; border-radius:6px; margin:8px 0 12px; font-family:inherit; resize:vertical; }
        .notas-input:focus { border-color:#ff6b35; outline:none; }
        .modal-actions { display:flex; gap:10px; }
        .modal-actions button { flex:1; padding:10px; border:none; border-radius:8px; font-weight:700; cursor:pointer; transition: all 0.3s; }
        .modal-actions button:hover { transform: translateY(-2px); }
        .btn-agregar { background:#27ae60; color:white; }
        .btn-agregar:hover { background:#219a52; }
        .btn-cerrar { background:#e74c3c; color:white; }
        .btn-cerrar:hover { background:#c0392b; }
        
        /* COCINA */
        .ordenes-grid { display:grid; gap:15px; }
        .orden-card { background:#f8f9fa; border-radius:10px; padding:15px; border-left:6px solid #95a5a6; transition: all 0.3s; }
        .orden-card:hover { box-shadow:0 4px 12px rgba(0,0,0,0.1); }
        .orden-card.pendiente { border-left-color:#e74c3c; }
        .orden-card.preparando { border-left-color:#f39c12; }
        .orden-card.lista { border-left-color:#27ae60; }
        .orden-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; margin-bottom:10px; }
        .orden-header h3 { font-size:20px; }
        .cliente-nombre { color:#ff6b35; font-weight:700; font-size:20px; }
        .estado-label { padding:4px 16px; border-radius:20px; font-size:15px; font-weight:700; }
        .estado-label.pendiente { background:#fde8e8; color:#e74c3c; }
        .estado-label.preparando { background:#fef9e7; color:#f39c12; }
        .estado-label.lista { background:#e8f8f0; color:#27ae60; }
        .estado-label.entregada { background:#eee; color:#95a5a6; }
        .orden-items { font-size:16px; }
        .orden-item { 
            padding:6px 0; 
            border-bottom:1px solid #eee; 
            display:flex; 
            justify-content:space-between; 
            align-items:flex-start; 
            flex-wrap:wrap; 
            gap:4px;
        }
        .orden-item:last-child { border-bottom:none; }
        .orden-item .item-info { flex:1; }
        .orden-item .categoria-tag { 
            display:inline-block; 
            background:#3498db; 
            color:white; 
            padding:1px 10px; 
            border-radius:12px; 
            font-size:12px; 
            font-weight:600;
            margin-left:6px;
        }
        .orden-item .detalles { font-size:14px; color:#666; padding-left:10px; margin-top:2px; }
        .orden-item .item-precio { font-weight:700; color:#27ae60; }
        .btn-eliminar-item { 
            background:#e74c3c; 
            color:white; 
            border:none; 
            border-radius:50%; 
            width:28px; 
            height:28px; 
            cursor:pointer; 
            font-size:16px; 
            font-weight:700;
            transition: all 0.3s;
            flex-shrink:0;
        }
        .btn-eliminar-item:hover { background:#c0392b; transform: scale(1.1); }
        .orden-acciones { display:flex; gap:6px; margin-top:12px; flex-wrap:wrap; }
        .orden-acciones button { flex:1; padding:8px 10px; border:none; border-radius:6px; font-size:14px; font-weight:600; cursor:pointer; transition: all 0.3s; }
        .orden-acciones button:hover { transform: translateY(-2px); }
        .btn-pendiente { background:#fde8e8; color:#e74c3c; }
        .btn-preparando { background:#fef9e7; color:#f39c12; }
        .btn-lista { background:#e8f8f0; color:#27ae60; }
        .btn-entregada { background:#eee; color:#95a5a6; }
        .btn-editar { background:#3498db; color:white; }
        .btn-editar:hover { background:#2980b9; }
        .btn-eliminar-orden { background:#e74c3c; color:white; }
        .btn-eliminar-orden:hover { background:#c0392b; }
        .btn-pendiente.active { background:#e74c3c; color:white; }
        .btn-preparando.active { background:#f39c12; color:white; }
        .btn-lista.active { background:#27ae60; color:white; }
        .btn-entregada.active { background:#95a5a6; color:white; }
        
        /* ADMIN */
        .admin-seccion { margin-bottom:20px; }
        .admin-seccion h3 { margin-bottom:8px; font-size:16px; color:#2c3e50; }
        .admin-input { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:8px; }
        .admin-input input, .admin-input select { flex:1; padding:8px; border:2px solid #ddd; border-radius:6px; font-size:14px; min-width:80px; }
        .admin-input input:focus, .admin-input select:focus { border-color:#3498db; outline:none; }
        .admin-input button { padding:8px 16px; background:#3498db; color:white; border:none; border-radius:6px; cursor:pointer; font-weight:600; transition: all 0.3s; }
        .admin-input button:hover { background:#2980b9; transform: translateY(-2px); }
        .admin-input button.btn-danger { background:#e74c3c; }
        .admin-input button.btn-danger:hover { background:#c0392b; }
        .lista-items { max-height:200px; overflow-y:auto; }
        .lista-items .item { display:flex; justify-content:space-between; align-items:center; padding:6px 10px; background:#f8f9fa; border-radius:6px; margin-bottom:3px; flex-wrap:wrap; gap:4px; }
        .lista-items .item button { padding:2px 10px; border:none; border-radius:4px; cursor:pointer; font-size:14px; transition: all 0.3s; }
        .lista-items .item button:hover { transform: scale(1.1); }
        .btn-edit { background:#f39c12; color:white; }
        .btn-del { background:#e74c3c; color:white; }
        .btn-del:hover { background:#c0392b; }
        .btn-reset { padding:10px 20px; background:#e74c3c; color:white; border:none; border-radius:8px; font-weight:700; cursor:pointer; transition: all 0.3s; }
        .btn-reset:hover { background:#c0392b; transform: translateY(-2px); }
        .text-center { text-align:center; }
        .text-muted { color:#999; }
        .mt-10 { margin-top:10px; }
        .mb-10 { margin-bottom:10px; }
        .flex-between { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; }
        
        /* HISTORIAL */
        .historial-item { 
            background:#f8f9fa; 
            border-radius:8px; 
            padding:10px; 
            margin-bottom:6px;
            border-left: 4px solid #27ae60;
        }
        .historial-item .cliente { color:#ff6b35; font-weight:700; font-size:16px; }
        .historial-item .total { color:#27ae60; font-weight:700; font-size:16px; }
        .historial-item .productos { font-size:14px; color:#555; margin-top:4px; }
        .historial-total { font-size:20px; color:#27ae60; font-weight:700; }
        
        @media (max-width:600px) { 
            .productos { grid-template-columns:repeat(2,1fr); } 
            .nav button { font-size:14px; padding:10px; }
            .categorias button { font-size:13px; padding:6px 14px; }
            .modal { padding:15px; }
            .orden-header h3 { font-size:17px; }
            .cliente-nombre { font-size:17px; }
            .orden-items { font-size:14px; }
        }
        @media (max-width:400px) {
            .productos { grid-template-columns:1fr 1fr; }
            .admin-input { flex-direction:column; }
            .admin-input input, .admin-input select { min-width:auto; }
            .orden-acciones button { font-size:11px; padding:6px; }
            .orden-item { flex-wrap:wrap; }
        }
    </style>
</head>
<body>
<div class="container">

<!-- ===== NAVEGACIÓN ===== -->
<nav class="nav">
    <button class="mesero active" onclick="mostrarPanel('mesero')">👨‍🍳 Mesero</button>
    <button class="cocina" onclick="mostrarPanel('cocina')">🍳 Cocina</button>
    <button class="admin" onclick="mostrarPanel('admin')">⚙️ Admin</button>
</nav>

<!-- ===== PANEL MESERO ===== -->
<div id="panel-mesero" class="panel active">
    <div class="cliente-input">
        <input type="text" id="cliente-input" placeholder="Nombre del cliente" oninput="document.getElementById('btn-nuevo').disabled = !this.value.trim()">
        <button class="btn-nuevo" id="btn-nuevo" disabled onclick="nuevoPedido()">+ Nuevo Pedido</button>
    </div>
    
    <div id="panel-pedido" style="display:none;">
        <div class="flex-between mb-10">
            <h3>Cliente: <span id="cliente-actual"></span></h3>
            <span style="font-weight:700;">Total: $<span id="total-pedido">0</span></span>
        </div>
        
        <div class="categorias" id="categorias">
            <!-- Cargado por JS -->
        </div>
        
        <div class="productos" id="productos-container">
            <p class="text-center text-muted" style="padding:20px;">Selecciona una categoría</p>
        </div>
        
        <div class="pedido-actual" id="pedido-actual">
            <p class="text-center text-muted" style="padding:15px;">No hay productos en el pedido</p>
        </div>
        
        <div class="total-pedido">
            <span>Total: $<span id="total-pedido2">0</span></span>
            <div>
                <button class="btn-cancelar" onclick="cancelarPedido()">Cancelar</button>
                <button class="btn-enviar" onclick="enviarPedido()">Enviar a cocina</button>
            </div>
        </div>
    </div>
</div>

<!-- ===== PANEL COCINA ===== -->
<div id="panel-cocina" class="panel">
    <div class="flex-between mb-10">
        <h3>📋 Órdenes Activas</h3>
        <!-- Total del día ELIMINADO de Cocina -->
    </div>
    <div class="ordenes-grid" id="ordenes-container">
        <p class="text-center text-muted" style="padding:30px;">No hay órdenes pendientes</p>
    </div>
</div>

<!-- ===== PANEL ADMIN ===== -->
<div id="panel-admin" class="panel">
    <div class="flex-between mb-10">
        <h3>⚙️ Administración</h3>
        <button class="btn-reset" onclick="resetDia()">🔄 Reiniciar Día</button>
    </div>
    
    <!-- CATEGORÍAS -->
    <div class="admin-seccion">
        <h3>📂 Categorías</h3>
        <div class="admin-input">
            <input type="text" id="admin-categoria-input" placeholder="Nueva categoría (ej: Quesadillas)">
            <button onclick="agregarCategoria()">Agregar Categoría</button>
        </div>
        <div class="lista-items" id="admin-categorias">
            <!-- Cargado por JS -->
        </div>
    </div>
    
    <!-- PRODUCTOS -->
    <div class="admin-seccion">
        <h3>📦 Productos</h3>
        <div class="admin-input">
            <select id="admin-categoria-select">
                <!-- Cargado por JS -->
            </select>
            <input type="text" id="admin-producto-input" placeholder="Nombre (ej: Chicharrón)">
            <input type="number" id="admin-precio-input" placeholder="Precio" step="0.01">
            <button onclick="agregarProducto()">Agregar</button>
        </div>
        <div class="lista-items" id="admin-productos">
            <!-- Cargado por JS -->
        </div>
    </div>
    
    <!-- COMPLEMENTOS -->
    <div class="admin-seccion">
        <h3>🧀 Complementos</h3>
        <div class="admin-input">
            <input type="text" id="admin-complemento-input" placeholder="Nuevo complemento (ej: Cebolla)">
            <button onclick="agregarComplemento()">Agregar</button>
        </div>
        <div class="lista-items" id="admin-complementos">
            <!-- Cargado por JS -->
        </div>
    </div>
    
    <!-- === HISTORIAL DEL DÍA === -->
    <div class="admin-seccion" style="border-top: 2px solid #eee; padding-top: 15px; margin-top: 15px;">
        <div class="flex-between mb-10">
            <h3>📋 Historial del Día</h3>
            <span class="historial-total">Total: $<span id="historial-total">0.00</span></span>
        </div>
        <div id="historial-container" style="max-height: 400px; overflow-y: auto;">
            <p class="text-center text-muted" style="padding:20px;">No hay pedidos entregados hoy</p>
        </div>
    </div>
</div>

</div>

<!-- ===== MODAL PRODUCTO ===== -->
<div id="modal-producto" class="modal-overlay" style="display:none;" onclick="if(event.target===this)cerrarModal()">
    <div class="modal">
        <h2 id="modal-nombre"></h2>
        <div class="cantidad">
            <button onclick="cambiarCantidad(-1)">−</button>
            <span id="modal-cantidad">1</span>
            <button onclick="cambiarCantidad(1)">+</button>
        </div>
        <div class="complementos">
            <p style="font-weight:600;margin-bottom:5px;">Complementos:</p>
            <div id="modal-complementos"></div>
        </div>
        <div style="margin:12px 0;">
            <p style="font-weight:600;margin-bottom:5px;">Salsa:</p>
            <div class="salsa-btns" id="modal-salsas">
                <button onclick="seleccionarSalsa('Sin salsa')" class="selected">Sin salsa</button>
                <button onclick="seleccionarSalsa('Verde')">Verde</button>
                <button onclick="seleccionarSalsa('Roja')">Roja</button>
                <button onclick="seleccionarSalsa('Ambas')">Ambas</button>
            </div>
        </div>
        <textarea class="notas-input" id="modal-notas" placeholder="Casos especiales (ej: bien dorada, sin aceite...)"></textarea>
        <div class="modal-actions">
            <button class="btn-agregar" onclick="agregarAlPedido()">➕ Agregar</button>
            <button class="btn-cerrar" onclick="cerrarModal()">Cancelar</button>
        </div>
    </div>
</div>

<!-- ===== MODAL EDITAR PEDIDO ===== -->
<div id="modal-editar" class="modal-overlay" style="display:none;" onclick="if(event.target===this)cerrarModalEditar()">
    <div class="modal">
        <h2>✏️ Editar Pedido - <span id="editar-cliente"></span></h2>
        <div style="margin-bottom:10px; font-size:15px; color:#666;">
            <strong>Productos actuales:</strong>
            <div id="editar-items-actuales" style="margin-top:5px;"></div>
        </div>
        <hr style="margin:10px 0;">
        <h3 style="font-size:16px; margin-bottom:8px;">Agregar más productos</h3>
        <div class="categorias" id="editar-categorias">
            <!-- Cargado por JS -->
        </div>
        <div class="productos" id="editar-productos" style="max-height:200px;">
            <p class="text-center text-muted" style="padding:20px;">Selecciona una categoría</p>
        </div>
        <div style="margin-top:10px; display:flex; gap:8px;">
            <button class="btn-agregar" onclick="agregarAEdicion()" style="flex:1;">➕ Agregar producto</button>
            <button class="btn-cerrar" onclick="cerrarModalEditar()" style="flex:1;">Cancelar</button>
        </div>
    </div>
</div>

<script>
// ============================================
// VARIABLES GLOBALES
// ============================================
let pedidoActual = [];
let productoSeleccionado = null;
let complementosGlobales = [];
let productosGlobales = [];
let categoriasGlobales = [];
let ordenEditando = null;
let pedidoEdicion = [];
let modoEdicion = false;

// ============================================
// NAVEGACIÓN
// ============================================
function mostrarPanel(panel) {
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav button').forEach(b => b.classList.remove('active'));
    document.getElementById('panel-'+panel).classList.add('active');
    document.querySelector('.nav .'+panel).classList.add('active');
    if(panel=='cocina') cargarOrdenes();
    if(panel=='admin') cargarAdmin();
}

// ============================================
// MESERO
// ============================================
function nuevoPedido() {
    const cliente = document.getElementById('cliente-input').value.trim();
    if(!cliente) return;
    pedidoActual = [];
    document.getElementById('cliente-actual').textContent = cliente;
    document.getElementById('panel-pedido').style.display = 'block';
    document.getElementById('btn-nuevo').disabled = true;
    document.getElementById('cliente-input').disabled = true;
    actualizarPedido();
    cargarCategoriasMesero();
}

function cargarCategoriasMesero() {
    fetch('?accion=get_categorias')
    .then(r => r.json())
    .then(data => {
        categoriasGlobales = data;
        const container = document.getElementById('categorias');
        if(!data.length) {
            container.innerHTML = '<p class="text-muted">No hay categorías. Ve a Admin para agregar.</p>';
            return;
        }
        container.innerHTML = data.map(c => 
            `<button onclick="cargarProductos('${c.nombre}')" data-cat="${c.nombre}">${c.nombre}</button>`
        ).join('');
        if(data.length) cargarProductos(data[0].nombre);
    });
}

function cargarProductos(categoria) {
    document.querySelectorAll('#categorias button').forEach(b => b.classList.remove('active'));
    document.querySelector(`#categorias button[data-cat="${categoria}"]`)?.classList.add('active');
    
    fetch(`?accion=get_productos&categoria=${encodeURIComponent(categoria)}`)
    .then(r => r.json())
    .then(data => {
        const container = document.getElementById('productos-container');
        if(!data.length) {
            container.innerHTML = '<p class="text-center text-muted" style="padding:20px;">No hay productos en esta categoría</p>';
            return;
        }
        productosGlobales = data;
        container.innerHTML = data.map(p => `
            <div class="producto" onclick="abrirModal(${p.id})">
                <div>${p.nombre}</div>
                <div class="precio">$${p.precio}</div>
            </div>
        `).join('');
    });
}

// === MODAL ===
function abrirModal(id) {
    productoSeleccionado = productosGlobales.find(p => p.id === id);
    if(!productoSeleccionado) return;
    
    document.getElementById('modal-nombre').textContent = productoSeleccionado.nombre;
    document.getElementById('modal-cantidad').textContent = 1;
    document.getElementById('modal-notas').value = '';
    
    fetch('?accion=get_complementos')
    .then(r => r.json())
    .then(data => {
        complementosGlobales = data;
        document.getElementById('modal-complementos').innerHTML = data.map(c => 
            `<label><input type="checkbox" value="${c}"> ${c}</label>`
        ).join('') || '<span class="text-muted">No hay complementos</span>';
    });
    
    document.querySelectorAll('#modal-salsas button').forEach(b => b.classList.remove('selected'));
    document.querySelector('#modal-salsas button:first-child').classList.add('selected');
    document.getElementById('modal-producto').style.display = 'flex';
}

function cerrarModal() {
    document.getElementById('modal-producto').style.display = 'none';
}

function cambiarCantidad(delta) {
    const span = document.getElementById('modal-cantidad');
    let val = parseInt(span.textContent) + delta;
    if(val < 1) val = 1;
    span.textContent = val;
}

function seleccionarSalsa(salsa) {
    document.querySelectorAll('#modal-salsas button').forEach(b => b.classList.remove('selected'));
    document.querySelectorAll('#modal-salsas button').forEach(b => {
        if(b.textContent === salsa) b.classList.add('selected');
    });
}

function agregarAlPedido() {
    const cantidad = parseInt(document.getElementById('modal-cantidad').textContent);
    const notas = document.getElementById('modal-notas').value.trim();
    const complementos = Array.from(document.querySelectorAll('#modal-complementos input:checked')).map(c => c.value);
    const salsaBtn = document.querySelector('#modal-salsas .selected');
    const salsa = salsaBtn ? salsaBtn.textContent : 'Sin salsa';
    
    const nuevoItem = {
        id: productoSeleccionado.id,
        nombre: productoSeleccionado.nombre,
        categoria: productoSeleccionado.categoria,
        precio: productoSeleccionado.precio,
        cantidad: cantidad,
        complementos: complementos,
        salsa: salsa,
        notas: notas
    };
    
    if (modoEdicion) {
        pedidoEdicion.push(nuevoItem);
        actualizarEdicion();
        cerrarModal();
        setTimeout(() => {
            document.getElementById('modal-editar').style.display = 'flex';
        }, 100);
    } else {
        pedidoActual.push(nuevoItem);
        actualizarPedido();
        cerrarModal();
    }
}

function actualizarPedido() {
    const container = document.getElementById('pedido-actual');
    let total = 0;
    if(!pedidoActual.length) {
        container.innerHTML = '<p class="text-center text-muted" style="padding:15px;">No hay productos en el pedido</p>';
        document.getElementById('total-pedido').textContent = '0';
        document.getElementById('total-pedido2').textContent = '0';
        return;
    }
    container.innerHTML = pedidoActual.map((item, i) => {
        const subtotal = item.precio * item.cantidad;
        total += subtotal;
        const detalles = [];
        if(item.salsa && item.salsa !== 'Sin salsa') detalles.push('🌶️ '+item.salsa);
        if(item.complementos.length) detalles.push('+ '+item.complementos.join(', '));
        if(item.notas) detalles.push('📝 '+item.notas);
        return `<div class="item-pedido">
            <div><strong>${item.cantidad}x ${item.nombre}</strong><div class="detalles">${detalles.join(' | ')}</div></div>
            <div><span style="font-weight:700;">$${subtotal}</span> <button class="btn-eliminar" onclick="eliminarItem(${i})">×</button></div>
        </div>`;
    }).join('');
    document.getElementById('total-pedido').textContent = total;
    document.getElementById('total-pedido2').textContent = total;
}

function eliminarItem(index) {
    pedidoActual.splice(index, 1);
    actualizarPedido();
}

function cancelarPedido() {
    if(pedidoActual.length && !confirm('¿Cancelar el pedido?')) return;
    pedidoActual = [];
    document.getElementById('panel-pedido').style.display = 'none';
    document.getElementById('btn-nuevo').disabled = false;
    document.getElementById('cliente-input').disabled = false;
    document.getElementById('cliente-input').value = '';
}

function enviarPedido() {
    if(!pedidoActual.length) { alert('No hay productos en el pedido'); return; }
    const cliente = document.getElementById('cliente-actual').textContent;
    fetch('?accion=crear_orden', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({cliente, items:pedidoActual})
    })
    .then(r=>r.json())
    .then(data=>{
        if(data.success) {
            alert('✅ Pedido enviado a cocina');
            pedidoActual = [];
            document.getElementById('panel-pedido').style.display = 'none';
            document.getElementById('btn-nuevo').disabled = false;
            document.getElementById('cliente-input').disabled = false;
            document.getElementById('cliente-input').value = '';
        }
    });
}

// ============================================
// COCINA
// ============================================
function cargarOrdenes() {
    fetch('?accion=get_ordenes')
    .then(r=>r.json())
    .then(ordenes=>{
        const container = document.getElementById('ordenes-container');
        if(!ordenes.length) {
            container.innerHTML = '<p class="text-center text-muted" style="padding:30px;">No hay órdenes pendientes</p>';
            return;
        }
        container.innerHTML = ordenes.map(o => `
            <div class="orden-card ${o.estado.toLowerCase()}">
                <div class="orden-header">
                    <div>
                        <h3>👤 <span class="cliente-nombre">${o.cliente}</span></h3>
                    </div>
                    <span class="estado-label ${o.estado.toLowerCase()}">${o.estado}</span>
                </div>
                <div class="orden-items">
                    ${o.items.map((item, index) => `
                        <div class="orden-item">
                            <div class="item-info">
                                <strong>${item.cantidad}x ${item.nombre}</strong>
                                <span class="categoria-tag">${item.categoria || 'Sin categoría'}</span>
                                ${item.salsa && item.salsa!=='Sin salsa' ? `<div class="detalles">🌶️ Salsa: ${item.salsa}</div>` : ''}
                                ${item.complementos && item.complementos.length ? `<div class="detalles">+ ${item.complementos.join(', ')}</div>` : ''}
                                ${item.notas ? `<div class="detalles">📝 ${item.notas}</div>` : ''}
                            </div>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span class="item-precio">$${item.precio * item.cantidad}</span>
                                <button class="btn-eliminar-item" onclick="eliminarItemOrden(${o.id}, ${index})" title="Eliminar este producto">✕</button>
                            </div>
                        </div>
                    `).join('')}
                </div>
                <div class="orden-acciones">
                    <button class="btn-pendiente ${o.estado==='Pendiente'?'active':''}" onclick="cambiarEstado(${o.id},'Pendiente')">Pendiente</button>
                    <button class="btn-preparando ${o.estado==='Preparando'?'active':''}" onclick="cambiarEstado(${o.id},'Preparando')">Preparando</button>
                    <button class="btn-lista ${o.estado==='Lista'?'active':''}" onclick="cambiarEstado(${o.id},'Lista')">Lista</button>
                    <button class="btn-entregada ${o.estado==='Entregada'?'active':''}" onclick="cambiarEstado(${o.id},'Entregada')">Entregada</button>
                    <button class="btn-editar" onclick="abrirEditarPedido(${o.id})">✏️ Editar</button>
                    <button class="btn-eliminar-orden" onclick="eliminarOrden(${o.id})">🗑️ Eliminar</button>
                </div>
            </div>
        `).join('');
    });
}

// === ELIMINAR ITEM INDIVIDUAL ===
function eliminarItemOrden(ordenId, itemIndex) {
    if(!confirm('¿Eliminar este producto del pedido?')) return;
    fetch('?accion=eliminar_item_orden', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({orden_id: ordenId, item_index: itemIndex})
    })
    .then(r=>r.json())
    .then(data=>{
        if(data.success) {
            cargarOrdenes();
        }
    });
}

function cambiarEstado(id, estado) {
    fetch('?accion=actualizar_estado', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({id, estado})
    })
    .then(()=>{ 
        cargarOrdenes(); 
        if (estado === 'Entregada') {
            setTimeout(cargarHistorial, 500);
        }
    });
}

function eliminarOrden(id) {
    if(!confirm('⚠️ ¿Eliminar este pedido completamente? Esta acción no se puede deshacer.')) return;
    fetch('?accion=eliminar_orden', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({id})
    })
    .then(()=>{ 
        cargarOrdenes(); 
    });
}

// === EDITAR PEDIDO DESDE COCINA ===
function abrirEditarPedido(id) {
    fetch('?accion=get_orden', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({id})
    })
    .then(r=>r.json())
    .then(orden => {
        if (!orden) { alert('Orden no encontrada'); return; }
        ordenEditando = orden;
        pedidoEdicion = [];
        modoEdicion = true;
        
        document.getElementById('editar-cliente').textContent = orden.cliente;
        
        const container = document.getElementById('editar-items-actuales');
        container.innerHTML = orden.items.map(item => 
            `<div style="padding:2px 0; font-size:14px;">${item.cantidad}x ${item.nombre} - $${item.precio * item.cantidad}</div>`
        ).join('');
        
        fetch('?accion=get_categorias')
        .then(r=>r.json())
        .then(data => {
            const catContainer = document.getElementById('editar-categorias');
            catContainer.innerHTML = data.map(c => 
                `<button onclick="cargarProductosEditar('${c.nombre}')" data-cat="${c.nombre}">${c.nombre}</button>`
            ).join('');
            if(data.length) cargarProductosEditar(data[0].nombre);
        });
        
        document.getElementById('modal-editar').style.display = 'flex';
    });
}

function cargarProductosEditar(categoria) {
    document.querySelectorAll('#editar-categorias button').forEach(b => b.classList.remove('active'));
    document.querySelector(`#editar-categorias button[data-cat="${categoria}"]`)?.classList.add('active');
    
    fetch(`?accion=get_productos&categoria=${encodeURIComponent(categoria)}`)
    .then(r=>r.json())
    .then(data => {
        const container = document.getElementById('editar-productos');
        if(!data.length) {
            container.innerHTML = '<p class="text-center text-muted" style="padding:20px;">No hay productos</p>';
            return;
        }
        container.innerHTML = data.map(p => `
            <div class="producto" onclick="abrirModalEditar(${p.id})">
                <div>${p.nombre}</div>
                <div class="precio">$${p.precio}</div>
            </div>
        `).join('');
        productosGlobales = data;
    });
}

function abrirModalEditar(id) {
    productoSeleccionado = productosGlobales.find(p => p.id === id);
    if(!productoSeleccionado) return;
    
    document.getElementById('modal-editar').style.display = 'none';
    
    document.getElementById('modal-nombre').textContent = productoSeleccionado.nombre;
    document.getElementById('modal-cantidad').textContent = 1;
    document.getElementById('modal-notas').value = '';
    
    fetch('?accion=get_complementos')
    .then(r=>r.json())
    .then(data => {
        document.getElementById('modal-complementos').innerHTML = data.map(c => 
            `<label><input type="checkbox" value="${c}"> ${c}</label>`
        ).join('') || '<span class="text-muted">No hay complementos</span>';
    });
    
    document.querySelectorAll('#modal-salsas button').forEach(b => b.classList.remove('selected'));
    document.querySelector('#modal-salsas button:first-child').classList.add('selected');
    document.getElementById('modal-producto').style.display = 'flex';
}

function actualizarEdicion() {
    const ultimo = pedidoEdicion[pedidoEdicion.length-1];
    const container = document.getElementById('editar-items-actuales');
    container.innerHTML += 
        `<div style="padding:2px 0; color:#27ae60; font-size:14px;">+ ${ultimo.cantidad}x ${ultimo.nombre}</div>`;
}

function agregarAEdicion() {
    if (!pedidoEdicion.length) { 
        alert('No has seleccionado ningún producto'); 
        return; 
    }
    if (!ordenEditando) return;
    
    fetch('?accion=editar_orden', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({
            id: ordenEditando.id,
            items: pedidoEdicion
        })
    })
    .then(r=>r.json())
    .then(data => {
        if(data.success) {
            modoEdicion = false;
            ordenEditando = null;
            pedidoEdicion = [];
            document.getElementById('modal-editar').style.display = 'none';
            cargarOrdenes();
        }
    });
}

function cerrarModalEditar() {
    document.getElementById('modal-editar').style.display = 'none';
    modoEdicion = false;
    ordenEditando = null;
    pedidoEdicion = [];
}

function resetDia() {
    if(!confirm('⚠️ ¿Reiniciar el día? Se eliminarán todas las órdenes entregadas.')) return;
    fetch('?accion=reset_day', {method:'POST'})
    .then(()=>{ 
        cargarOrdenes(); 
        cargarHistorial();
        alert('✅ Día reiniciado'); 
    });
}

// ============================================
// ADMIN
// ============================================
function cargarAdmin() {
    cargarCategoriasAdmin();
    cargarProductosAdmin();
    cargarComplementosAdmin();
    cargarHistorial();
}

// === CATEGORÍAS ADMIN ===
function cargarCategoriasAdmin() {
    fetch('?accion=get_categorias')
    .then(r=>r.json())
    .then(data=>{
        categoriasGlobales = data;
        const container = document.getElementById('admin-categorias');
        container.innerHTML = data.map(c => `
            <div class="item">
                <span>📂 ${c.nombre}</span>
                <button class="btn-del" onclick="eliminarCategoria(${c.id})">🗑️</button>
            </div>
        `).join('') || '<span class="text-muted">No hay categorías</span>';
        
        const select = document.getElementById('admin-categoria-select');
        select.innerHTML = data.map(c => 
            `<option value="${c.nombre}">${c.nombre}</option>`
        ).join('');
    });
}

function agregarCategoria() {
    const input = document.getElementById('admin-categoria-input');
    const nombre = input.value.trim();
    if(!nombre) { alert('Ingresa un nombre para la categoría'); return; }
    
    fetch('?accion=add_categoria', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({nombre})
    })
    .then(()=>{
        input.value = '';
        cargarCategoriasAdmin();
        cargarCategoriasMesero();
    });
}

function eliminarCategoria(id) {
    if(!confirm('¿Eliminar esta categoría?')) return;
    fetch('?accion=delete_categoria', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({id})
    })
    .then(()=>{
        cargarCategoriasAdmin();
        cargarCategoriasMesero();
    });
}

// === PRODUCTOS ADMIN ===
function cargarProductosAdmin() {
    fetch('?accion=get_productos')
    .then(r=>r.json())
    .then(data=>{
        const container = document.getElementById('admin-productos');
        container.innerHTML = data.map(p => `
            <div class="item">
                <span>${p.nombre} (${p.categoria}) - $${p.precio}</span>
                <div>
                    <button class="btn-edit" onclick="editarProducto(${p.id})">✏️</button>
                    <button class="btn-del" onclick="eliminarProducto(${p.id})">🗑️</button>
                </div>
            </div>
        `).join('') || '<span class="text-muted">No hay productos</span>';
    });
}

function agregarProducto() {
    const categoria = document.getElementById('admin-categoria-select').value;
    const nombre = document.getElementById('admin-producto-input').value.trim();
    const precio = document.getElementById('admin-precio-input').value;
    
    if(!categoria) { alert('Primero crea una categoría'); return; }
    if(!nombre) { alert('Ingresa un nombre para el producto'); return; }
    if(!precio || isNaN(precio) || parseFloat(precio) <= 0) { alert('Ingresa un precio válido'); return; }
    
    fetch('?accion=add_producto', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({categoria, nombre, precio:parseFloat(precio)})
    })
    .then(()=>{
        document.getElementById('admin-producto-input').value = '';
        document.getElementById('admin-precio-input').value = '';
        cargarProductosAdmin();
    });
}

function editarProducto(id) {
    fetch('?accion=get_productos')
    .then(r=>r.json())
    .then(data=>{
        const p = data.find(x=>x.id===id);
        if(!p) return;
        const nombre = prompt('Nuevo nombre:', p.nombre);
        if(nombre===null) return;
        const precio = prompt('Nuevo precio:', p.precio);
        if(precio===null) return;
        fetch('?accion=edit_producto', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify({id, nombre, precio:parseFloat(precio)})
        })
        .then(()=> cargarProductosAdmin());
    });
}

function eliminarProducto(id) {
    if(!confirm('¿Eliminar este producto?')) return;
    fetch('?accion=delete_producto', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({id})
    })
    .then(()=> cargarProductosAdmin());
}

// === COMPLEMENTOS ADMIN ===
function cargarComplementosAdmin() {
    fetch('?accion=get_complementos')
    .then(r=>r.json())
    .then(data=>{
        complementosGlobales = data;
        const container = document.getElementById('admin-complementos');
        container.innerHTML = data.map(c => `
            <div class="item">
                <span>${c}</span>
                <button class="btn-del" onclick="eliminarComplemento('${c}')">🗑️</button>
            </div>
        `).join('') || '<span class="text-muted">No hay complementos</span>';
    });
}

function agregarComplemento() {
    const input = document.getElementById('admin-complemento-input');
    const nombre = input.value.trim();
    if(!nombre) { alert('Ingresa un nombre para el complemento'); return; }
    
    fetch('?accion=add_complemento', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({nombre})
    })
    .then(()=>{
        input.value = '';
        cargarComplementosAdmin();
    });
}

function eliminarComplemento(nombre) {
    if(!confirm('¿Eliminar este complemento?')) return;
    fetch('?accion=delete_complemento', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({nombre})
    })
    .then(()=> cargarComplementosAdmin());
}

// === HISTORIAL DEL DÍA ===
function cargarHistorial() {
    fetch('?accion=get_historial')
    .then(r => r.json())
    .then(data => {
        const container = document.getElementById('historial-container');
        const totalSpan = document.getElementById('historial-total');
        
        if (!data.length) {
            container.innerHTML = '<p class="text-center text-muted" style="padding:20px;">No hay pedidos entregados hoy</p>';
            totalSpan.textContent = '0.00';
            return;
        }
        
        let totalDia = 0;
        container.innerHTML = data.map(orden => {
            totalDia += orden.total;
            return `
                <div class="historial-item">
                    <div class="flex-between">
                        <span class="cliente">👤 ${orden.cliente}</span>
                        <span class="total">$${orden.total.toFixed(2)}</span>
                    </div>
                    <div class="productos">
                        ${orden.items.map(item => 
                            `${item.cantidad}x ${item.nombre}`
                        ).join(' • ')}
                    </div>
                </div>
            `;
        }).join('');
        
        totalSpan.textContent = totalDia.toFixed(2);
    });
}

// ============================================
// INICIALIZACIÓN
// ============================================

setInterval(() => {
    if(document.getElementById('panel-cocina').classList.contains('active')) {
        cargarOrdenes();
    }
    if(document.getElementById('panel-admin').classList.contains('active')) {
        cargarHistorial();
    }
}, 5000);

cargarCategoriasMesero();
</script>
</body>
</html>