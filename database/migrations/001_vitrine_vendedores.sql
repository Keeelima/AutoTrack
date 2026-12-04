-- ============================================================================
-- TrackCar - MIGRAÇÃO 001: vitrine pública + vendedores + WhatsApp
-- ----------------------------------------------------------------------------
-- Para quem JÁ TEM o banco da versão 1 instalado. NÃO use em banco novo
-- (para banco novo, importe database/trackcar.sql, que já inclui tudo isto).
--
-- ANTES DE IMPORTAR (veja o README):
--   1. Faça BACKUP do banco (phpMyAdmin > banco > Exportar).
--   2. Confirme o banco que o site usa: 'name' em config/local.php (padrão: trackcar).
--   3. No phpMyAdmin, CLIQUE NESSE BANCO na barra lateral e só então use a aba
--      "Importar". Este arquivo não escolhe o banco de propósito.
--
-- Requer MariaDB 10.2+ (o do XAMPP). É incremental e pode ser reexecutado sem
-- efeitos colaterais (usa IF NOT EXISTS). Não apaga nem sobrescreve dados.
-- ============================================================================

SET NAMES utf8mb4;

-- 1) Vendedores = a tabela `admins` existente, agora com telefone/WhatsApp e perfil.
--    phone: somente dígitos, formato internacional sem "+" (ex.: 5512988887777).
--    role : os administradores já existentes continuam 'admin' (DEFAULT 'admin' só vale
--           para as linhas atuais; o sistema sempre informa o perfil ao criar contas novas).
ALTER TABLE `admins`
  ADD COLUMN IF NOT EXISTS `phone` VARCHAR(15) NULL DEFAULT NULL AFTER `email`,
  ADD COLUMN IF NOT EXISTS `role`  ENUM('admin','seller') NOT NULL DEFAULT 'admin' AFTER `password_hash`;

-- 2) Relação do anúncio com o vendedor (ID, não texto).
ALTER TABLE `vehicles`
  ADD COLUMN IF NOT EXISTS `seller_id` INT UNSIGNED NULL DEFAULT NULL AFTER `status`,
  ADD INDEX IF NOT EXISTS `idx_vehicles_seller` (`seller_id`);

-- 3) Campos de fotos/arquivamento (já existem na v1; garantidos aqui por segurança).
ALTER TABLE `vehicles`       ADD COLUMN IF NOT EXISTS `deleted_at` DATETIME NULL DEFAULT NULL;
ALTER TABLE `vehicle_photos` ADD COLUMN IF NOT EXISTS `thumb_path` VARCHAR(80) NULL DEFAULT NULL AFTER `file_path`;

-- 4) Veículos que já existiam ficam sem dono. Atribuímos ao administrador de MENOR id
--    (normalmente o primeiro que você criou). Só afeta linhas com seller_id vazio.
--    Quer outro responsável? Troque os dados depois com:  php bin/manage-sellers.php transfer
UPDATE `vehicles`
   SET `seller_id` = (SELECT MIN(`id`) FROM `admins`)
 WHERE `seller_id` IS NULL
   AND EXISTS (SELECT 1 FROM `admins`);

-- 5) Chave estrangeira: impede apagar um vendedor que tenha anúncios (sem transferir antes).
ALTER TABLE `vehicles`
  ADD FOREIGN KEY IF NOT EXISTS `fk_vehicles_seller` (`seller_id`) REFERENCES `admins` (`id`);

-- 6) CONFERÊNCIA (opcional, rode separado): deve retornar 0 linhas sem vendedor.
--    SELECT COUNT(*) AS sem_vendedor FROM vehicles WHERE seller_id IS NULL;
--    Se retornar 0 e você quiser o rigor total do banco novo, execute depois:
--    ALTER TABLE vehicles MODIFY seller_id INT UNSIGNED NOT NULL;
