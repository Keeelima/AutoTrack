-- ============================================================================
-- TrackCar - RECRIAR O BANCO DO ZERO (somente para ambiente de TESTE)
-- ----------------------------------------------------------------------------
-- ATENÇÃO: este arquivo APAGA o banco `trackcar` inteiro (veículos, fotos,
-- vendedores, tudo) e cria de novo já no esquema mais recente (vitrine pública,
-- vendedores com telefone/WhatsApp, veículos ligados ao vendedor, fotos, CSV).
-- NÃO use onde existam dados reais. Para produção use trackcar.sql (que nunca
-- apaga nada) ou a migração em database/migrations/.
--
-- COMO USAR: phpMyAdmin > aba "Importar" no nível do SERVIDOR (sem selecionar
-- banco) > escolha este arquivo > Executar.
-- Depois: crie o administrador por linha de comando (não há usuário/senha padrão):
--   C:\xampp\php\php.exe bin\create-admin.php
-- E apague as fotos antigas em storage\photos\ (os arquivos não somem sozinhos).
-- ============================================================================

DROP DATABASE IF EXISTS `trackcar`;

SET NAMES utf8mb4;

CREATE DATABASE `trackcar`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `trackcar`;

-- ---------------------------------------------------------------------------
-- Vendedores/administradores (criados somente por CLI: bin/create-admin.php e
-- bin/manage-sellers.php). `phone` guarda só dígitos em formato internacional,
-- sem "+" (ex.: 5512988887777), usado no link do WhatsApp dos anúncios.
-- ---------------------------------------------------------------------------
CREATE TABLE `admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100) NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `phone`         VARCHAR(15)  NULL DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('admin','seller') NOT NULL DEFAULT 'seller',
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`),
  CONSTRAINT `chk_admins_is_active` CHECK (`is_active` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Veículos. A marca é texto livre (já normalizado em MAIÚSCULAS pela aplicação),
-- sem tabela de marcas, para não bloquear fabricantes menos comuns.
-- A placa é única mesmo para veículos arquivados (deleted_at preenchido).
-- `seller_id` liga o anúncio ao vendedor (ID); RESTRICT impede apagar um vendedor
-- que ainda tenha anúncios (transfira antes: php bin/manage-sellers.php transfer).
-- ---------------------------------------------------------------------------
CREATE TABLE `vehicles` (
  `id`         BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `brand`      VARCHAR(60)      NOT NULL,
  `model`      VARCHAR(80)      NOT NULL,
  `year`       SMALLINT UNSIGNED NOT NULL,
  `color`      VARCHAR(40)      NOT NULL,
  `plate`      CHAR(7)          NOT NULL,
  `price`      DECIMAL(12,2)    NOT NULL,
  `status`     ENUM('disponivel','reservado','vendido') NOT NULL DEFAULT 'disponivel',
  `seller_id`  INT UNSIGNED     NOT NULL,
  `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME         NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vehicles_plate` (`plate`),
  KEY `idx_vehicles_seller` (`seller_id`),
  CONSTRAINT `fk_vehicles_seller` FOREIGN KEY (`seller_id`) REFERENCES `admins` (`id`),
  KEY `idx_vehicles_brand_model` (`brand`, `model`),
  KEY `idx_vehicles_status` (`status`),
  KEY `idx_vehicles_price` (`price`),
  KEY `idx_vehicles_year` (`year`),
  KEY `idx_vehicles_deleted_status` (`deleted_at`, `status`),
  CONSTRAINT `chk_vehicles_year`  CHECK (`year` BETWEEN 1900 AND 2100),
  CONSTRAINT `chk_vehicles_price` CHECK (`price` > 0),
  CONSTRAINT `chk_vehicles_plate` CHECK (CHAR_LENGTH(`plate`) = 7)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Fotos (máx. 5 por veículo, garantido pelo banco):
--  * `position` só aceita 1..5 e é único por veículo => no máximo 5 linhas;
--  * `cover_vehicle_id` é uma coluna gerada, preenchida só na foto de capa;
--    o índice único dela garante no máximo UMA capa por veículo.
-- `file_path`/`thumb_path` são nomes de arquivo dentro de storage/photos/.
-- ---------------------------------------------------------------------------
CREATE TABLE `vehicle_photos` (
  `id`               BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `vehicle_id`       BIGINT UNSIGNED  NOT NULL,
  `file_path`        VARCHAR(80)      NOT NULL,
  `thumb_path`       VARCHAR(80)      NULL DEFAULT NULL,
  `mime_type`        VARCHAR(20)      NOT NULL,
  `alt_text`         VARCHAR(160)     NOT NULL,
  `position`         TINYINT UNSIGNED NOT NULL,
  `is_cover`         TINYINT(1)       NOT NULL DEFAULT 0,
  `cover_vehicle_id` BIGINT UNSIGNED GENERATED ALWAYS AS (IF(`is_cover` = 1, `vehicle_id`, NULL)) VIRTUAL,
  `created_at`       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_photos_file_path` (`file_path`),
  UNIQUE KEY `uq_photos_vehicle_position` (`vehicle_id`, `position`),
  UNIQUE KEY `uq_photos_one_cover_per_vehicle` (`cover_vehicle_id`),
  CONSTRAINT `fk_photos_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
  CONSTRAINT `chk_photos_position` CHECK (`position` BETWEEN 1 AND 5),
  CONSTRAINT `chk_photos_is_cover` CHECK (`is_cover` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Tentativas de login com falha (limitação de tentativas)
-- ---------------------------------------------------------------------------
CREATE TABLE `login_attempts` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key_hash`     CHAR(64)        NOT NULL,
  `ip`           VARCHAR(45)     NOT NULL,
  `attempted_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_key_time` (`key_hash`, `attempted_at`),
  KEY `idx_attempts_ip_time` (`ip`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
