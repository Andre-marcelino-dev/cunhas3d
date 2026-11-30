-- Atualização do banco: "Excluir minha conta" (LGPD) (30/11/2026)
-- Rode uma única vez pelo phpMyAdmin: abra o banco do site -> aba "SQL" -> cole -> Executar.
-- Não apaga nada: acrescenta em "users" a data em que o próprio cliente excluiu a conta.

ALTER TABLE `users`
  ADD COLUMN `anonymized_at` timestamp NULL AFTER `remember_token`;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_30_150000_add_anonymized_at_to_users', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
