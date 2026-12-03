<?php
// contacto_crear.php
require_once 'config/conexion.php';
require_once 'config/auth.php';
requerir_rol(['admin', 'vendedor']);

function e(?string $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

$esAdmin = es_admin();
$errores = [];

$valores = [
    'tipo'         => 'CLIENTE',
    'nombre_razon' => '',
    'empresa'      => '',
    'correo'       => '',
    'telefono'     => '',
    'dui'          => '',
    'nit'          => '',
    'direccion'    => '',
    'notas'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? null);

    $tipoRecibido = strtoupper(trim($_POST['tipo'] ?? ''));
    $nombreRazon  = trim($_POST['nombre_razon'] ?? '');
    $empresa      = trim($_POST['empresa'] ?? '');
    $correo       = mb_strtolower(trim($_POST['correo'] ?? ''), 'UTF-8');
    $telefonoRaw  = trim($_POST['telefono'] ?? '');
    $dui          = trim($_POST['dui'] ?? '');
    $nit          = trim($_POST['nit'] ?? '');
    $direccion    = trim($_POST['direccion'] ?? '');
    $notas        = trim($_POST['notas'] ?? '');

    $valores = [
        'tipo'         => $esAdmin ? $tipoRecibido : 'CLIENTE',
        'nombre_razon' => $nombreRazon,
        'empresa'      => $empresa,
        'correo'       => $correo,
        'telefono'     => $telefonoRaw,
        'dui'          => $dui,
        'nit'          => $nit,
        'direccion'    => $direccion,
        'notas'        => $notas,
    ];

    // RBAC estricto en servidor para el tipo de contacto
    if (!$esAdmin) {
        if ($tipoRecibido !== '' && $tipoRecibido !== 'CLIENTE') {
            $errores[] = 'No tienes permiso para registrar proveedores; solo puedes registrar clientes.';
        }
        $tipo = 'CLIENTE';
    } else {
        if (!in_array($tipoRecibido, ['CLIENTE', 'PROVEEDOR'], true)) {
            $errores[] = 'El tipo de contacto seleccionado no es válido.';
        }
        $tipo = $tipoRecibido;
    }

    if ($nombreRazon === '') {
        $errores[] = 'El nombre o razón social es obligatorio.';
    } elseif (mb_strlen($nombreRazon, 'UTF-8') > 150) {
        $errores[] = 'El nombre o razón social no puede exceder 150 caracteres.';
    }

    if ($empresa !== '' && mb_strlen($empresa, 'UTF-8') > 150) {
        $errores[] = 'El nombre de la empresa no puede exceder 150 caracteres.';
    }

    if ($correo === '') {
        $errores[] = 'El correo electrónico es obligatorio.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El formato del correo electrónico no es válido.';
    } elseif (mb_strlen($correo, 'UTF-8') > 100) {
        $errores[] = 'El correo electrónico no puede exceder 100 caracteres.';
    }

    $telefonoNormalizado = '';
    if ($telefonoRaw === '') {
        $errores[] = 'El teléfono es obligatorio.';
    } elseif (preg_match('/^(\d{4})-?(\d{4})$/', $telefonoRaw, $coincidenciaTel)) {
        $telefonoNormalizado = $coincidenciaTel[1] . '-' . $coincidenciaTel[2];
        $valores['telefono'] = $telefonoNormalizado;
    } else {
        $errores[] = 'El teléfono debe tener 8 dígitos salvadoreños (formato ####-#### o ########).';
    }

    if ($dui !== '' && !preg_match('/^\d{8}-\d$/', $dui)) {
        $errores[] = 'El DUI debe tener el formato ########-#.';
    }

    if ($nit !== '' && !preg_match('/^\d{4}-\d{6}-\d{3}-\d$/', $nit)) {
        $errores[] = 'El NIT debe tener el formato ####-######-###-#.';
    }

    if ($direccion !== '' && mb_strlen($direccion, 'UTF-8') > 255) {
        $errores[] = 'La dirección no puede exceder 255 caracteres.';
    }

    $idUsuarioCreacion = (int)($_SESSION['usuario_id'] ?? 0);
    if ($idUsuarioCreacion <= 0) {
        $errores[] = 'No se pudo identificar al usuario de la sesión.';
    }

    if (empty($errores)) {
        try {
            $stmtExistente = $pdo->prepare(
                'SELECT id_contacto, activo
                 FROM contactos
                 WHERE tipo = :tipo AND correo = :correo
                 LIMIT 1'
            );
            $stmtExistente->execute([
                ':tipo'   => $tipo,
                ':correo' => $correo,
            ]);
            $existente = $stmtExistente->fetch();

            if ($existente) {
                if ((int)$existente['activo'] === 0) {
                    $errores[] = 'Ya existe un contacto inactivo registrado con ese correo para este tipo. Contacta a un administrador.';
                } else {
                    $errores[] = 'Ya existe un contacto activo registrado con ese correo para este tipo.';
                }
            } else {
                $sqlInsert = 'INSERT INTO contactos
                              (tipo, nombre_razon, empresa, telefono, correo, dui, nit, direccion, notas, activo, id_usuario_creacion)
                              VALUES
                              (:tipo, :nombre_razon, :empresa, :telefono, :correo, :dui, :nit, :direccion, :notas, 1, :id_usuario_creacion)';
                $stmtInsert = $pdo->prepare($sqlInsert);
                $stmtInsert->execute([
                    ':tipo'                => $tipo,
                    ':nombre_razon'        => $nombreRazon,
                    ':empresa'             => $empresa !== '' ? $empresa : null,
                    ':telefono'            => $telefonoNormalizado,
                    ':correo'              => $correo,
                    ':dui'                 => $dui !== '' ? $dui : null,
                    ':nit'                 => $nit !== '' ? $nit : null,
                    ':direccion'           => $direccion !== '' ? $direccion : null,
                    ':notas'               => $notas !== '' ? $notas : null,
                    ':id_usuario_creacion' => $idUsuarioCreacion,
                ]);

                header('Location: clientes_proveedores.php?exito=' . urlencode('Contacto registrado correctamente.'));
                exit;
            }
        } catch (PDOException $ex) {
            if (isset($ex->errorInfo[1]) && (int)$ex->errorInfo[1] === 1062) {
                $errores[] = 'Ya existe un contacto (activo o inactivo) con ese correo para el tipo seleccionado.';
            } else {
                $errores[] = 'Ocurrió un error al guardar el contacto. Inténtalo nuevamente.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>PYME-Core | Registrar Contacto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <div class="container py-4" style="max-width: 760px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 text-primary mb-0">Registrar Contacto</h1>
                <small class="text-muted">Mini CRM — Alta segura de <?= $esAdmin ? 'clientes y proveedores' : 'clientes' ?></small>
            </div>
            <div class="d-flex gap-2">
                <a href="clientes_proveedores.php" class="btn btn-outline-secondary">Volver al listado</a>
                <a href="inventario.php" class="btn btn-outline-primary">Inventario</a>
            </div>
        </div>

        <?php if (!empty($errores)) : ?>
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    <?php foreach ($errores as $error) : ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Datos del Contacto</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="contacto_crear.php" class="row g-3" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(generarTokenCSRF()) ?>">

                    <div class="col-md-4">
                        <label for="tipo" class="form-label fw-bold">Tipo <span class="text-danger">*</span></label>
                        <?php if ($esAdmin) : ?>
                            <select name="tipo" id="tipo" class="form-select" required>
                                <option value="CLIENTE" <?= $valores['tipo'] === 'CLIENTE' ? 'selected' : '' ?>>Cliente</option>
                                <option value="PROVEEDOR" <?= $valores['tipo'] === 'PROVEEDOR' ? 'selected' : '' ?>>Proveedor</option>
                            </select>
                        <?php else : ?>
                            <input type="text" class="form-control" value="Cliente" readonly disabled>
                            <input type="hidden" name="tipo" value="CLIENTE">
                        <?php endif; ?>
                    </div>

                    <div class="col-md-8">
                        <label for="nombre_razon" class="form-label fw-bold">Nombre o Razón Social <span class="text-danger">*</span></label>
                        <input type="text" name="nombre_razon" id="nombre_razon" class="form-control" maxlength="150"
                               value="<?= e($valores['nombre_razon']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="empresa" class="form-label fw-bold">Empresa (Opcional)</label>
                        <input type="text" name="empresa" id="empresa" class="form-control" maxlength="150"
                               value="<?= e($valores['empresa']) ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="correo" class="form-label fw-bold">Correo Electrónico <span class="text-danger">*</span></label>
                        <input type="email" name="correo" id="correo" class="form-control" maxlength="100"
                               value="<?= e($valores['correo']) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="telefono" class="form-label fw-bold">Teléfono <span class="text-danger">*</span></label>
                        <input type="text" name="telefono" id="telefono" class="form-control" maxlength="9"
                               placeholder="2222-3333" value="<?= e($valores['telefono']) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="dui" class="form-label fw-bold">DUI (Opcional)</label>
                        <input type="text" name="dui" id="dui" class="form-control" maxlength="10"
                               placeholder="01234567-8" value="<?= e($valores['dui']) ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="nit" class="form-label fw-bold">NIT (Opcional)</label>
                        <input type="text" name="nit" id="nit" class="form-control" maxlength="17"
                               placeholder="0614-010190-101-1" value="<?= e($valores['nit']) ?>">
                    </div>

                    <div class="col-12">
                        <label for="direccion" class="form-label fw-bold">Dirección (Opcional)</label>
                        <input type="text" name="direccion" id="direccion" class="form-control" maxlength="255"
                               value="<?= e($valores['direccion']) ?>">
                    </div>

                    <div class="col-12">
                        <label for="notas" class="form-label fw-bold">Notas (Opcional)</label>
                        <textarea name="notas" id="notas" class="form-control" rows="3"><?= e($valores['notas']) ?></textarea>
                    </div>

                    <div class="col-12 d-flex justify-content-end gap-2 pt-2">
                        <a href="clientes_proveedores.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar Contacto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
