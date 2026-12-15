-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 26-Nov-2026 às 13:46
-- Versão do servidor: 10.4.32-MariaDB
-- versão do PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `projeto_pap`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `clientes`
--

CREATE TABLE `clientes` (
  `id` int(11) NOT NULL,
  `nome` varchar(120) NOT NULL,
  `email` varchar(180) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  `morada` varchar(255) DEFAULT NULL,
  `codigo_postal` varchar(20) DEFAULT NULL,
  `localidade` varchar(100) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `clientes`
--

INSERT INTO `clientes` (`id`, `nome`, `email`, `password_hash`, `telefone`, `criado_em`, `morada`, `codigo_postal`, `localidade`, `foto`) VALUES
(0, '', '', '', '', '0000-00-00 00:00:00', '', '', '', NULL),
(2, 'Dede Andrade', 'gomesandrade.dedee@gmail.com', '$2y$10$hwH3FSXGydcWakjVOHsvpukPk1p41ADQoM0g2z2oNPTRnxN8.L/7i', '+351928250950', '2026-10-29 11:42:45', 'Rua da cabine nº79', '3100-322', 'Pombal', NULL),
(3, 'Admin', 'andreandradegomes202928@gmail.com', '$2y$10$HIi.IXRvQ934cWtN4aCJFuQBNnPSTBsXhAL8JeZQLAAxiqBU6qPwi', '912345878', '2026-11-26 12:29:42', 'Rua da cabine nº79', '2400-090', 'Leiria', NULL);

-- --------------------------------------------------------

--
-- Estrutura da tabela `empresas`
--

CREATE TABLE `empresas` (
  `id` int(11) NOT NULL,
  `nome_empresa` varchar(180) NOT NULL,
  `nif` varchar(20) NOT NULL,
  `email` varchar(180) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `morada` varchar(255) DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  `tipo_empresa` varchar(40) DEFAULT NULL,
  `codigo_postal` varchar(8) DEFAULT NULL,
  `localidade` varchar(80) DEFAULT NULL,
  `estado_verificacao` varchar(20) NOT NULL DEFAULT 'pendente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `empresas`
--

INSERT INTO `empresas` (`id`, `nome_empresa`, `nif`, `email`, `password_hash`, `telefone`, `morada`, `criado_em`, `tipo_empresa`, `codigo_postal`, `localidade`, `estado_verificacao`) VALUES
(1, 'Gamipeças', '123456789', 'Gamipecas@gmail.com', '$2y$10$WHI5fs7Rpg3AL542uXh0Hu2iyAX8VSLR.Ldu6rU3gR5kDzSh5DeLa', '236 094 711', 'R. António Champalimaud, 3100-578 Pombal', '2026-10-29 12:25:41', 'Outro', '3100-578', 'Pombal', 'verificada');

-- --------------------------------------------------------

--
-- Estrutura da tabela `password_resets`
--

CREATE TABLE `password_resets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_type` varchar(10) NOT NULL,
  `account_id` int(11) NOT NULL,
  `email_hash` char(64) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `ip_hash` char(64) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `password_reset_attempts`
--

CREATE TABLE `password_reset_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email_hash` char(64) NOT NULL,
  `ip_hash` char(64) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `password_reset_attempts`
--

INSERT INTO `password_reset_attempts` (`id`, `email_hash`, `ip_hash`, `created_at`) VALUES
(1, 'ef9ce34133bc49f4f39772f4a56ee770c3d7335e89420072a40981173d9b13db', '12ca17b49af2289436f303e0166030a21e525d266e209267433801a8fd4071a0', '2026-11-26 12:14:54'),
(2, 'ef9ce34133bc49f4f39772f4a56ee770c3d7335e89420072a40981173d9b13db', '12ca17b49af2289436f303e0166030a21e525d266e209267433801a8fd4071a0', '2026-11-26 12:16:44'),
(4, 'ef9ce34133bc49f4f39772f4a56ee770c3d7335e89420072a40981173d9b13db', '12ca17b49af2289436f303e0166030a21e525d266e209267433801a8fd4071a0', '2026-11-26 12:22:42'),
(5, 'ef9ce34133bc49f4f39772f4a56ee770c3d7335e89420072a40981173d9b13db', '12ca17b49af2289436f303e0166030a21e525d266e209267433801a8fd4071a0', '2026-11-26 12:22:51'),
(6, '5bad41c77ac42d704faeb6fe99f5d990e17ddccec926544e19c8e063d98cff0d', '12ca17b49af2289436f303e0166030a21e525d266e209267433801a8fd4071a0', '2026-11-26 12:24:37'),
(7, '5bad41c77ac42d704faeb6fe99f5d990e17ddccec926544e19c8e063d98cff0d', '12ca17b49af2289436f303e0166030a21e525d266e209267433801a8fd4071a0', '2026-11-26 12:40:12'),
(8, '5bad41c77ac42d704faeb6fe99f5d990e17ddccec926544e19c8e063d98cff0d', '12ca17b49af2289436f303e0166030a21e525d266e209267433801a8fd4071a0', '2026-11-26 12:42:33');

-- --------------------------------------------------------

--
-- Estrutura da tabela `produtos`
--

CREATE TABLE `produtos` (
  `Id` int(11) NOT NULL,
  `Nome` varchar(200) NOT NULL,
  `Preco` decimal(10,2) NOT NULL,
  `Referencia` varchar(50) DEFAULT NULL,
  `Stock` int(11) DEFAULT 0,
  `empresa_id` int(11) DEFAULT NULL,
  `custo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `desconto_tipo` varchar(10) DEFAULT NULL,
  `desconto_valor` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `vendas_empresa`
--

CREATE TABLE `vendas_empresa` (
  `id` int(11) NOT NULL,
  `empresa_id` int(11) NOT NULL,
  `produto_id` int(11) DEFAULT NULL,
  `produto_nome` varchar(200) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `custo_unitario` decimal(10,2) NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Índices para tabela `empresas`
--
ALTER TABLE `empresas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nif` (`nif`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Índices para tabela `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_password_resets_token` (`token_hash`),
  ADD KEY `idx_password_resets_email_time` (`email_hash`,`created_at`),
  ADD KEY `idx_password_resets_ip_time` (`ip_hash`,`created_at`),
  ADD KEY `idx_password_resets_account` (`account_type`,`account_id`,`used_at`);

--
-- Índices para tabela `password_reset_attempts`
--
ALTER TABLE `password_reset_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reset_attempt_email_time` (`email_hash`,`created_at`),
  ADD KEY `idx_reset_attempt_ip_time` (`ip_hash`,`created_at`);

--
-- Índices para tabela `produtos`
--
ALTER TABLE `produtos`
  ADD PRIMARY KEY (`Id`),
  ADD KEY `idx_produtos_empresa_id` (`empresa_id`);

--
-- Índices para tabela `vendas_empresa`
--
ALTER TABLE `vendas_empresa`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_vendas_empresa_data` (`empresa_id`,`criado_em`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `empresas`
--
ALTER TABLE `empresas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `password_reset_attempts`
--
ALTER TABLE `password_reset_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `produtos`
--
ALTER TABLE `produtos`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `vendas_empresa`
--
ALTER TABLE `vendas_empresa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
