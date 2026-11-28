-- Atualização do banco: notificações do app Android instalado (APK), pelo Firebase (28/11/2026)
-- Rode uma única vez pelo phpMyAdmin: abra o banco do site -> aba "SQL" -> cole -> Executar.
-- Não apaga nada: acrescenta o "tipo" do aparelho (web = navegador, fcm = app Android).

ALTER TABLE `push_subscriptions`
  ADD COLUMN `tipo` varchar(10) NOT NULL DEFAULT 'web' AFTER `user_id`,
  MODIFY `public_key` varchar(255) NULL,
  MODIFY `auth_token` varchar(255) NULL;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_28_120000_add_fcm_to_push_subscriptions', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
