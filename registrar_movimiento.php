<?php
require_once 'config/conexion.php';
require_once 'config/auth.php';
requerir_autenticacion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: inventario.php');
    exit;
}

validarTokenCSRF($_POST['csrf_token'] ?? null);

$id_producto     = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
$tipo_movimiento = trim($_POST['tipo_movimiento'] ?? '');
$cantidad        = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);
$id_contacto_raw = trim($_POST['id_contacto'] ?? '');
$id_contacto     = null;
if ($id_contacto_raw !== '') {
    $id_contacto = filter_var($id_contacto_raw, FILTER_VALIDATE_INT);
    if (!$id_contacto || $id_contacto <= 0) {
        header('Location: inventario.php?error=' . urlencode('El contacto seleccionado no existe o no está disponible.'));
        exit;
    }
}
$motivo          = trim($_POST['motivo'] ?? '');
$id_usuario      = (int)$_SESSION['usuario_id'];

if (!$id_producto || !in_array($tipo_movimiento, ['ENTRADA', 'SALIDA'], true) || !$cantidad || $cantidad <= 0 || $motivo === '') {
    header('Location: inventario.php?error=' . urlencode('Datos inválidos. Verifica producto, tipo, cantidad y motivo.'));
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt_prod = $pdo->prepare('SELECT nombre, stock_actual FROM productos WHERE id_producto = :id AND activo = 1 FOR UPDATE');
    $stmt_prod->execute([':id' => $id_producto]);
    $producto = $stmt_prod->fetch();

    if (!$producto) {
        throw new Exception('El producto seleccionado no existe o está inactivo.');
    }

    if ($id_contacto !== null) {
        $sql_contacto = 'SELECT id_contacto FROM contactos WHERE id_contacto = :id AND activo = 1';
        if (!es_admin()) {
            $sql_contacto .= " AND tipo = 'CLIENTE'";
        }
        $sql_contacto .= ' LIMIT 1';
        $stmt_contacto = $pdo->prepare($sql_contacto);
        $stmt_contacto->execute([':id' => $id_contacto]);
        if (!$stmt_contacto->fetch()) {
            throw new Exception('El contacto seleccionado no existe o no está disponible.');
        }
    }
    
        $stock_anterior = (int)$producto['stock_actual'];

    if ($tipo_movimiento === 'ENTRADA') {
        $stock_nuevo = $stock_anterior + $cantidad;
    } else {
        if ($cantidad > $stock_anterior) {
            throw new Exception("Stock insuficiente para '{$producto['nombre']}'. Disponible: {$stock_anterior}.");
        }
        $stock_nuevo = $stock_anterior - $cantidad;
    }

    $sql_mov = 'INSERT INTO movimientos_inventario
                (id_producto, id_usuario, id_contacto, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, motivo)
                VALUES (:id_prod, :id_usr, :id_cont, :tipo, :cant, :ant, :nuevo, :motivo)';
    $pdo->prepare($sql_mov)->execute([
        ':id_prod' => $id_producto, ':id_usr' => $id_usuario, ':id_cont' => $id_contacto,
        ':tipo'    => $tipo_movimiento, ':cant' => $cantidad,
        ':ant'     => $stock_anterior, ':nuevo' => $stock_nuevo, ':motivo' => $motivo
    ]);

    $pdo->prepare('UPDATE productos SET stock_actual = :nuevo WHERE id_producto = :id')
        ->execute([':nuevo' => $stock_nuevo, ':id' => $id_producto]);

    $pdo->commit();
    header('Location: inventario.php?exito=' . urlencode("Movimiento registrado. Nuevo stock: {$stock_nuevo}."));
    exit;
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: inventario.php?error=' . urlencode($e->getMessage()));
    exit;
}