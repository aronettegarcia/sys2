-- Módulo 3: Mini CRM - Extensión de la tabla contactos
-- Ejecutar sobre la base de datos bd_practica

ALTER TABLE `contactos`
  MODIFY COLUMN `documento` VARCHAR(20) NULL DEFAULT NULL,
  MODIFY COLUMN `correo` VARCHAR(100) NOT NULL,
  ADD COLUMN `empresa` VARCHAR(150) NULL DEFAULT NULL AFTER `nombre_razon`,
  ADD COLUMN `dui` VARCHAR(10) NULL DEFAULT NULL AFTER `correo`,
  ADD COLUMN `nit` VARCHAR(17) NULL DEFAULT NULL AFTER `dui`,
  ADD COLUMN `direccion` VARCHAR(255) NULL DEFAULT NULL AFTER `nit`,
  ADD COLUMN `notas` TEXT NULL DEFAULT NULL AFTER `direccion`,
  ADD COLUMN `activo` TINYINT(1) NOT NULL DEFAULT 1 AFTER `notas`,
  ADD COLUMN `id_usuario_creacion` INT(11) NOT NULL AFTER `activo`,
  ADD UNIQUE KEY `uq_contactos_correo_tipo` (`tipo`, `correo`),
  ADD KEY `idx_contactos_activo_tipo` (`activo`, `tipo`),
  ADD KEY `idx_contactos_usuario` (`id_usuario_creacion`),
  ADD CONSTRAINT `fk_contactos_usuario`
    FOREIGN KEY (`id_usuario_creacion`) REFERENCES `usuarios` (`id_usuario`);
