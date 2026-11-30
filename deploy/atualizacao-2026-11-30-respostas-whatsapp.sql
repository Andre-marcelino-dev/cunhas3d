-- Atualização do banco: respostas do "Fale conosco" pelo WhatsApp (30/11/2026)
-- Rode uma única vez pelo phpMyAdmin: abra o banco do site -> aba "SQL" -> cole -> Executar.
-- Não apaga nada: cria a tabela com o histórico das respostas da loja.

CREATE TABLE `contact_replies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `contact_message_id` bigint unsigned NOT NULL,
  `body` text NOT NULL,
  `channel` varchar(20) NOT NULL DEFAULT 'whatsapp',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contact_replies_contact_message_id_foreign` (`contact_message_id`),
  CONSTRAINT `contact_replies_contact_message_id_foreign` FOREIGN KEY (`contact_message_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_30_180000_create_contact_replies_table', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
