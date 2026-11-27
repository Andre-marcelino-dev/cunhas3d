-- Atualização do banco: caixa de notificações dentro do app (27/11/2026)
-- Rode uma única vez pelo phpMyAdmin: abra o banco do site -> aba "SQL" -> cole -> Executar.
-- Não apaga nada: acrescenta uma coluna para guardar os avisos de pedido de cada cliente.

ALTER TABLE `push_messages`
  ADD COLUMN `user_id` bigint unsigned NULL DEFAULT NULL AFTER `id`,
  ADD CONSTRAINT `push_messages_user_id_foreign`
      FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_27_190000_add_user_to_push_messages', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
