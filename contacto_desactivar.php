<?php
// contacto_desactivar.php
require_once 'config/conexion.php';
require_once 'config/auth.php';
requerir_rol(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: clientes_proveedores.php');
    exit;
}

validarTokenCSRF($_POST['csrf_token'] ?? null);

$idContacto = filter_input(INPUT_POST, 'id_contacto', FILTER_VALIDATE_INT);
if (!$idContacto || $idContacto <= 0) {
    header('Location: clientes_proveedores.php?error=' . urlencode('Contacto no encontrado o no disponible.'));
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE contactos SET activo = 0 WHERE id_contacto = :id AND activo = 1');
    $stmt->execute([':id' => $idContacto]);

    if ($stmt->rowCount() === 0) {
        header('Location: clientes_proveedores.php?error=' . urlencode('Contacto no encontrado o no disponible.'));
        exit;
    }

    header('Location: clientes_proveedores.php?exito=' . urlencode('Contacto desactivado correctamente.'));
    exit;
} catch (PDOException $e) {
    header('Location: clientes_proveedores.php?error=' . urlencode('No se pudo desactivar el contacto. Inténtalo nuevamente.'));
    exit;
}
