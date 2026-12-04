<?php
// inventario.php
require_once 'config/conexion.php';
require_once 'config/auth.php';
requerir_autenticacion();

// 1. Productos en alerta de stock bajo o agotado
$sql_alertas = 'SELECT id_producto, codigo, nombre, stock_actual, stock_minimo
                FROM productos
                WHERE activo = 1 AND stock_actual <= stock_minimo
                ORDER BY stock_actual ASC';
$productos_alerta = $pdo->query($sql_alertas)->fetchAll();

// 2. Catálogo activo para el selector del formulario
$productos = $pdo->query('SELECT id_producto, codigo, nombre, stock_actual FROM productos WHERE activo = 1 ORDER BY nombre ASC')->fetchAll();

// 3. Contactos activos (según rol) para asociar al movimiento
$sql_contactos = 'SELECT id_contacto, tipo, nombre_razon FROM contactos WHERE activo = 1';
if (!es_admin()) {
    $sql_contactos .= " AND tipo = 'CLIENTE'";
}
$sql_contactos .= ' ORDER BY nombre_razon ASC';
$contactos = $pdo->query($sql_contactos)->fetchAll();

// 4. AQUÍ VA LA CONSULTA DE LA BITÁCORA KARDEX (Últimos 20 movimientos)
$sql_kardex = 'SELECT m.*, p.codigo, p.nombre AS producto, u.nombre_completo AS usuario, c.nombre_razon AS contacto
               FROM movimientos_inventario m
               INNER JOIN productos p ON m.id_producto = p.id_producto
               INNER JOIN usuarios u ON m.id_usuario = u.id_usuario
               LEFT JOIN contactos c ON m.id_contacto = c.id_contacto
               ORDER BY m.id_movimiento DESC
               LIMIT 20';
$movimientos = $pdo->query($sql_kardex)->fetchAll();
?>
<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>PYME-Core | Control de Inventario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 text-primary mb-0">Control de Inventario y Kardex</h1>
                <small class="text-muted">Registro transaccional de entradas, salidas y alertas de reposición</small>
            </div>
            <div class="d-flex gap-2">
                <a href="clientes_proveedores.php" class="btn btn-outline-info">Contactos</a>
                <a href="cotizador.php" class="btn btn-outline-primary">Cotizador</a>
                <a href="index.php" class="btn btn-outline-secondary">Volver al Catálogo</a>
            </div>
        </div>

        <?php if (isset($_GET['exito'])) : ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_GET['exito']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])) : ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- SECCIÓN DE ALERTAS DE STOCK BAJO -->
        <?php if (!empty($productos_alerta)) : ?>
            <div class="alert alert-warning border-warning shadow-sm mb-4">
                <h6 class="fw-bold mb-2">Alerta de Reposición: <?= count($productos_alerta) ?> producto(s) en stock crítico</h6>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($productos_alerta as $alerta) : ?>
                        <span class="badge <?= (int)$alerta['stock_actual'] === 0 ? 'bg-danger' : 'bg-dark' ?> p-2">
                            <?= htmlspecialchars($alerta['codigo']) ?> - <?= htmlspecialchars($alerta['nombre']) ?>:
                            <strong><?= (int)$alerta['stock_actual'] ?> unid.</strong> (Mín: <?= (int)$alerta['stock_minimo'] ?>)
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- FORMULARIO DE MOVIMIENTO DE INVENTARIO -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Registrar Entrada o Salida de Bodega</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="registrar_movimiento.php" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generarTokenCSRF()) ?>">

                    <div class="col-md-4">
                        <label for="id_producto" class="form-label fw-bold">Producto</label>
                        <select name="id_producto" id="id_producto" class="form-select" required>
                            <option value="">Seleccione un producto...</option>
                            <?php foreach ($productos as $p) : ?>
                                <option value="<?= $p['id_producto'] ?>">
                                    [<?= htmlspecialchars($p['codigo']) ?>] <?= htmlspecialchars($p['nombre']) ?> (Disp: <?= (int)$p['stock_actual'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="tipo_movimiento" class="form-label fw-bold">Tipo</label>
                        <select name="tipo_movimiento" id="tipo_movimiento" class="form-select" required>
                            <option value="ENTRADA">ENTRADA (+)</option>
                            <option value="SALIDA">SALIDA (-)</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="cantidad" class="form-label fw-bold">Cantidad</label>
                        <input type="number" name="cantidad" id="cantidad" class="form-control" min="1" value="1" required>
                    </div>

                    <div class="col-md-4">
                        <label for="id_contacto" class="form-label fw-bold">Proveedor / Cliente (Opcional)</label>
                        <select name="id_contacto" id="id_contacto" class="form-select">
                            <option value="">Movimiento interno / Sin contacto</option>
                            <?php foreach ($contactos as $c) : ?>
                                <option value="<?= $c['id_contacto'] ?>">
                                    [<?= htmlspecialchars($c['tipo']) ?>] <?= htmlspecialchars($c['nombre_razon']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-9">
                        <label for="motivo" class="form-label fw-bold">Motivo o Referencia Documental</label>
                        <input type="text" name="motivo" id="motivo" class="form-control" placeholder="Ej. Compra según CCF #4512 / Ajuste por merma" required>
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100 fw-bold">Procesar Movimiento</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TABLA DE HISTORIAL KARDEX -->
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="card-title mb-0">Bitácora de Movimientos (Kardex)</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-secondary">
                        <tr>
                            <th>Fecha</th>
                            <th>Producto</th>
                            <th class="text-center">Tipo</th>
                            <th class="text-center">Cant.</th>
                            <th class="text-center">Saldo (Ant → Nuevo)</th>
                            <th>Motivo / Contacto</th>
                            <th>Responsable</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($movimientos)) : ?>
                            <?php foreach ($movimientos as $m) : ?>
                                <tr>
                                    <td class="small"><?= htmlspecialchars($m['fecha_movimiento']) ?></td>
                                    <td>
                                        <code><?= htmlspecialchars($m['codigo']) ?></code>
                                        <span class="fw-bold"><?= htmlspecialchars($m['producto']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $m['tipo_movimiento'] === 'ENTRADA' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= htmlspecialchars($m['tipo_movimiento']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center fw-bold">
                                        <?= $m['tipo_movimiento'] === 'ENTRADA' ? '+' : '-' ?><?= (int)$m['cantidad'] ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="text-muted"><?= (int)$m['stock_anterior'] ?></span> →
                                        <strong><?= (int)$m['stock_nuevo'] ?></strong>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($m['motivo']) ?></div>
                                        <?php if ($m['contacto']) : ?>
                                            <small class="text-primary"><?= htmlspecialchars($m['contacto']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small"><?= htmlspecialchars($m['usuario']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="7" class="text-center py-3 text-muted">Aún no se han registrado movimientos de inventario.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>