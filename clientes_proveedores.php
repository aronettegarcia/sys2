<?php
// clientes_proveedores.php
require_once 'config/conexion.php';
require_once 'config/auth.php';
requerir_rol(['admin', 'vendedor']);

function e(?string $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

$esAdmin = es_admin();
$q = trim($_GET['q'] ?? '');
$tipoSolicitado = strtoupper(trim($_GET['tipo'] ?? ''));

// RBAC estricto en servidor: vendedor solo ve CLIENTE, aunque manipule ?tipo=
if (!$esAdmin) {
    $tipoFiltro = 'CLIENTE';
} else {
    $tipoFiltro = in_array($tipoSolicitado, ['CLIENTE', 'PROVEEDOR'], true) ? $tipoSolicitado : '';
}

$sql = 'SELECT id_contacto, tipo, nombre_razon, empresa, telefono, correo, dui, nit, direccion, fecha_registro
        FROM contactos
        WHERE activo = 1';
$params = [];

if ($tipoFiltro !== '') {
    $sql .= ' AND tipo = :tipo';
    $params[':tipo'] = $tipoFiltro;
}

if ($q !== '') {
    $sql .= ' AND (nombre_razon LIKE :q1
                   OR empresa LIKE :q2
                   OR correo LIKE :q3
                   OR telefono LIKE :q4
                   OR dui LIKE :q5
                   OR nit LIKE :q6)';
    $termino = "%{$q}%";
    $params[':q1'] = $termino;
    $params[':q2'] = $termino;
    $params[':q3'] = $termino;
    $params[':q4'] = $termino;
    $params[':q5'] = $termino;
    $params[':q6'] = $termino;
}

$sql .= ' ORDER BY nombre_razon ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$contactos = $stmt->fetchAll();
?>
<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>PYME-Core | Mini CRM - Contactos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 text-primary mb-0">Mini CRM — <?= $esAdmin ? 'Clientes y Proveedores' : 'Clientes' ?></h1>
                <small class="text-muted">Directorio de contactos activos</small>
            </div>
            <div class="d-flex gap-2">
                <a href="contacto_crear.php" class="btn btn-success">+ Nuevo Contacto</a>
                <a href="inventario.php" class="btn btn-outline-primary">Inventario</a>
                <a href="index.php" class="btn btn-outline-secondary">Catálogo</a>
            </div>
        </div>

        <?php if (isset($_GET['exito'])) : ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= e($_GET['exito']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])) : ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= e($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="GET" action="clientes_proveedores.php" class="card card-body shadow-sm mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-md-<?= $esAdmin ? '6' : '9' ?>">
                    <label for="q" class="form-label fw-bold">Buscar</label>
                    <input type="text" name="q" id="q" class="form-control"
                           placeholder="Nombre, empresa, correo, teléfono, DUI o NIT..."
                           value="<?= e($q) ?>">
                </div>

                <?php if ($esAdmin) : ?>
                    <div class="col-md-3">
                        <label for="tipo" class="form-label fw-bold">Tipo</label>
                        <select name="tipo" id="tipo" class="form-select">
                            <option value="" <?= $tipoFiltro === '' ? 'selected' : '' ?>>Todos</option>
                            <option value="CLIENTE" <?= $tipoFiltro === 'CLIENTE' ? 'selected' : '' ?>>Clientes</option>
                            <option value="PROVEEDOR" <?= $tipoFiltro === 'PROVEEDOR' ? 'selected' : '' ?>>Proveedores</option>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                    <a href="clientes_proveedores.php" class="btn btn-outline-secondary">Limpiar</a>
                </div>
            </div>
        </form>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Tipo</th>
                                <th>Nombre / Empresa</th>
                                <th>Correo</th>
                                <th>Teléfono</th>
                                <th>Documentos</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($contactos)) : ?>
                                <?php foreach ($contactos as $c) : ?>
                                    <tr>
                                        <td>
                                            <span class="badge <?= $c['tipo'] === 'CLIENTE' ? 'bg-info text-dark' : 'bg-warning text-dark' ?>">
                                                <?= e($c['tipo']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?= e($c['nombre_razon']) ?></div>
                                            <?php if (!empty($c['empresa'])) : ?>
                                                <small class="text-muted"><?= e($c['empresa']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($c['correo']) ?></td>
                                        <td><code><?= e($c['telefono']) ?></code></td>
                                        <td class="small">
                                            <?php if (!empty($c['dui'])) : ?>
                                                <div>DUI: <code><?= e($c['dui']) ?></code></div>
                                            <?php endif; ?>
                                            <?php if (!empty($c['nit'])) : ?>
                                                <div>NIT: <code><?= e($c['nit']) ?></code></div>
                                            <?php endif; ?>
                                            <?php if (empty($c['dui']) && empty($c['nit'])) : ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="contacto_editar.php?id=<?= (int)$c['id_contacto'] ?>"
                                               class="btn btn-sm btn-outline-primary">Editar</a>

                                            <?php if ($esAdmin) : ?>
                                                <form action="contacto_desactivar.php" method="POST" class="d-inline"
                                                      onsubmit="return confirm('¿Seguro que deseas desactivar este contacto?');">
                                                    <input type="hidden" name="csrf_token" value="<?= e(generarTokenCSRF()) ?>">
                                                    <input type="hidden" name="id_contacto" value="<?= (int)$c['id_contacto'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Desactivar</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        No se encontraron contactos activos con los criterios seleccionados.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
