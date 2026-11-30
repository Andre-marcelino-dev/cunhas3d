-- Atualização do banco: avisos de pedido param de chegar no aparelho depois que o cliente sai da conta (30/11/2026)
-- Rode uma única vez pelo phpMyAdmin: abra o banco do site -> aba "SQL" -> cole -> Executar.
-- Não apaga nada: acrescenta em cada aparelho o login (token do app) com que ele se inscreveu.

ALTER TABLE `push_subscriptions`
  ADD COLUMN `access_token_id` bigint unsigned NULL AFTER `user_id`,
  ADD INDEX `push_subscriptions_access_token_id_index` (`access_token_id`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_30_120000_add_access_token_to_push_subscriptions', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
