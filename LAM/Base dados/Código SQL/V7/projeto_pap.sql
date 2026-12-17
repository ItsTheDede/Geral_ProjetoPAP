-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 17-Dez-2026 às 10:45
-- Versão do servidor: 10.11.16-MariaDB
-- versão do PHP: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de dados: `projeto_pap`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `categorias`
--

CREATE TABLE `categorias` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `categoria_pai_id` bigint(20) UNSIGNED DEFAULT NULL,
  `nome` varchar(120) NOT NULL,
  `slug` varchar(140) NOT NULL,
  `id_artigo_generico_tecdoc` varchar(32) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `categorias`
--

INSERT INTO `categorias` (`id`, `categoria_pai_id`, `nome`, `slug`, `id_artigo_generico_tecdoc`) VALUES
(1, NULL, 'Sistema de Ignição', 'sistema-de-ignicao', NULL),
(2, 1, 'Vela de ignição', 'vela-de-ignicao', '10251'),
(3, NULL, 'Sistema Elétrico', 'sistema-eletrico', NULL),
(4, 3, 'Alternador', 'alternador', '2'),
(101, NULL, 'Filtros', 'filtros', NULL),
(102, 101, 'Filtro de óleo', 'filtro-de-oleo', NULL),
(103, 101, 'Filtro de ar', 'filtro-de-ar', NULL),
(104, 101, 'Filtro de habitáculo', 'filtro-de-habitaculo', NULL),
(105, NULL, 'Sistema de Travagem', 'sistema-de-travagem', NULL),
(106, 105, 'Pastilhas de travão', 'pastilhas-de-travao', NULL),
(107, 105, 'Disco de travão', 'disco-de-travao', NULL),
(108, 3, 'Bateria', 'bateria', NULL),
(109, 3, 'Motor de arranque', 'motor-de-arranque', NULL),
(110, NULL, 'Suspensão', 'suspensao', NULL),
(111, 110, 'Amortecedor', 'amortecedor', NULL),
(112, NULL, 'Distribuição', 'distribuicao', NULL),
(113, 112, 'Kit de distribuição', 'kit-de-distribuicao', NULL),
(114, NULL, 'Refrigeração', 'refrigeracao', NULL),
(115, 114, 'Bomba de água', 'bomba-de-agua', NULL),
(116, 101, 'Filtro de combustível', 'filtro-de-combustivel', NULL);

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
(3, 'Admin', 'andreandradegomes202928@gmail.com', '$2y$10$HIi.IXRvQ934cWtN4aCJFuQBNnPSTBsXhAL8JeZQLAAxiqBU6qPwi', '912345878', '2026-11-26 12:29:42', 'Rua da cabine nº79', '2400-090', 'Leiria', NULL),
(4, 'André Andrade Gomes', 'andreandradegomes2021@gmail.com', '$2y$10$/GuUymbWBPXL5Jut0h6FY.iLUt8jzF/EI6kScbx9gYb8JgM9VxgVy', '928250950', '2026-12-02 14:34:14', 'Rua da cabine nº79', '2400-090', 'Leiria', NULL);

-- --------------------------------------------------------

--
-- Estrutura da tabela `compatibilidade_veiculos`
--

CREATE TABLE `compatibilidade_veiculos` (
  `veiculo_id` bigint(20) UNSIGNED NOT NULL,
  `produto_mestre_id` bigint(20) UNSIGNED NOT NULL,
  `notas_compatibilidade` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `compatibilidade_veiculos`
--

INSERT INTO `compatibilidade_veiculos` (`veiculo_id`, `produto_mestre_id`, `notas_compatibilidade`) VALUES
(1, 1, 'Por confirmar pelo VIN'),
(1, 2, 'Verificar amperagem original antes da montagem'),
(1, 101, 'A partir de 06/2004'),
(1, 102, 'Até 05/2005'),
(1, 103, 'Confirmar pelo VIN'),
(1, 112, 'A partir de 06/2005'),
(1, 113, 'Confirmar pelo VIN'),
(2, 1, 'Por confirmar pelo VIN'),
(2, 101, 'Confirmar pelo VIN'),
(2, 113, 'Confirmar pelo VIN');

-- --------------------------------------------------------

--
-- Estrutura da tabela `detalhes_peca_recondicionada`
--

CREATE TABLE `detalhes_peca_recondicionada` (
  `oferta_id` bigint(20) UNSIGNED NOT NULL,
  `valor_casco_sem_iva` decimal(10,2) NOT NULL DEFAULT 0.00,
  `prazo_devolucao_casco_dias` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `condicoes_devolucao_casco` text DEFAULT NULL,
  `componentes_substituidos` text DEFAULT NULL,
  `certificado_bancada_teste` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `detalhes_peca_recondicionada`
--

INSERT INTO `detalhes_peca_recondicionada` (`oferta_id`, `valor_casco_sem_iva`, `prazo_devolucao_casco_dias`, `condicoes_devolucao_casco`, `componentes_substituidos`, `certificado_bancada_teste`) VALUES
(3, 25.00, 30, 'Devolução do casco antigo sem carcaça partida ou queimada no prazo de 30 dias.', 'Rolamentos novos, regulador de tensão e escovas substituídas.', 1),
(107, 20.00, 30, 'Devolver a peça antiga completa e sem danos na carcaça.', 'Escovas, casquilhos e solenoide.', 1);

-- --------------------------------------------------------

--
-- Estrutura da tabela `detalhes_peca_usada`
--

CREATE TABLE `detalhes_peca_usada` (
  `oferta_id` bigint(20) UNSIGNED NOT NULL,
  `codigo_etiqueta_interna` varchar(100) DEFAULT NULL,
  `grau_estado` enum('GRAU_A','GRAU_B','GRAU_C') NOT NULL DEFAULT 'GRAU_B',
  `veiculo_dador_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ano_dador` smallint(5) UNSIGNED DEFAULT NULL,
  `quilometragem_dador_km` int(10) UNSIGNED DEFAULT NULL,
  `codigo_cor_dador` varchar(32) DEFAULT NULL,
  `vin_dador` varchar(32) DEFAULT NULL,
  `notas_desmontagem` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `detalhes_peca_usada`
--

INSERT INTO `detalhes_peca_usada` (`oferta_id`, `codigo_etiqueta_interna`, `grau_estado`, `veiculo_dador_id`, `ano_dador`, `quilometragem_dador_km`, `codigo_cor_dador`, `vin_dador`, `notas_desmontagem`) VALUES
(2, 'ETQ-2026-0842', 'GRAU_A', 1, 2004, 142000, 'EZR', 'VF33CNFUB82000001', 'Testado em bancada a carregar a 14.2V antes da desmontagem.'),
(112, 'ETQ-TESTE-0112', 'GRAU_B', 2, 2007, 168000, NULL, NULL, 'Exemplo: testado antes da desmontagem.');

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
  `estado_verificacao` varchar(20) NOT NULL DEFAULT 'pendente',
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `empresas`
--

INSERT INTO `empresas` (`id`, `nome_empresa`, `nif`, `email`, `password_hash`, `telefone`, `morada`, `criado_em`, `tipo_empresa`, `codigo_postal`, `localidade`, `estado_verificacao`, `foto`) VALUES
(1, 'Gamipeças', '123456789', 'Gamipecas@gmail.com', '$2y$10$WHI5fs7Rpg3AL542uXh0Hu2iyAX8VSLR.Ldu6rU3gR5kDzSh5DeLa', '236 094 711', 'R. António Champalimaud, 3100-578 Pombal', '2026-10-29 12:25:41', 'Outro', '3100-578', 'Pombal', 'verificada', NULL),
(2, 'Abate Leiria Auto', '509876543', 'geral@abateleiria.pt', '$2y$10$WHI5fs7Rpg3AL542uXh0Hu2iyAX8VSLR.Ldu6rU3gR5kDzSh5DeLa', '244 000 111', 'Zona Industrial da Barosa, 2415-000 Leiria', '2026-11-26 13:00:00', 'Centro de Abate', '2415-000', 'Leiria', 'verificada', NULL);

-- --------------------------------------------------------

--
-- Estrutura da tabela `imagens_pecas`
--

CREATE TABLE `imagens_pecas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `produto_mestre_id` bigint(20) UNSIGNED DEFAULT NULL,
  `oferta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `url_imagem` varchar(500) NOT NULL,
  `foto_real` tinyint(1) NOT NULL DEFAULT 0,
  `ordem` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `imagens_pecas`
--

INSERT INTO `imagens_pecas` (`id`, `produto_mestre_id`, `oferta_id`, `url_imagem`, `foto_real`, `ordem`) VALUES
(1, 1, NULL, '/uploads/catalogo/ngk-bkr6ez-catalogo.jpg', 0, 1),
(2, 2, NULL, '/uploads/catalogo/valeo-439434-catalogo.jpg', 0, 1),
(3, NULL, 2, '/uploads/ofertas/abt-alt-307-001-real-1.jpg', 1, 1);

-- --------------------------------------------------------

--
-- Estrutura da tabela `ofertas`
--

CREATE TABLE `ofertas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `produto_mestre_id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` int(11) NOT NULL,
  `estado_peca` enum('NOVO','USADO','RECONDICIONADO') NOT NULL,
  `ref_interna_empresa` varchar(100) DEFAULT NULL,
  `custo_sem_iva` decimal(10,2) NOT NULL DEFAULT 0.00,
  `preco_sem_iva` decimal(10,2) NOT NULL,
  `taxa_iva` decimal(5,2) NOT NULL DEFAULT 23.00,
  `regime_iva` enum('NORMAL','MARGEM') NOT NULL DEFAULT 'NORMAL',
  `desconto_tipo` varchar(10) DEFAULT NULL,
  `desconto_valor` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantidade_stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `prazo_entrega_min_dias` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `prazo_entrega_max_dias` smallint(5) UNSIGNED NOT NULL DEFAULT 2,
  `garantia_meses` smallint(5) UNSIGNED NOT NULL DEFAULT 12,
  `ativa` tinyint(1) NOT NULL DEFAULT 1,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `ofertas`
--

INSERT INTO `ofertas` (`id`, `produto_mestre_id`, `empresa_id`, `estado_peca`, `ref_interna_empresa`, `custo_sem_iva`, `preco_sem_iva`, `taxa_iva`, `regime_iva`, `desconto_tipo`, `desconto_valor`, `quantidade_stock`, `prazo_entrega_min_dias`, `prazo_entrega_max_dias`, `garantia_meses`, `ativa`, `criado_em`, `atualizado_em`) VALUES
(1, 1, 1, 'NOVO', 'GAMI-BKR6EZ-01', 3.40, 6.50, 23.00, 'NORMAL', 'PCT', 10.00, 45, 1, 2, 24, 1, '2026-12-02 15:18:13', '2026-12-02 15:18:13'),
(2, 2, 2, 'USADO', 'ABT-ALT-307-001', 25.00, 55.00, 23.00, 'MARGEM', NULL, 0.00, 1, 1, 3, 6, 1, '2026-12-02 15:18:13', '2026-12-02 15:18:13'),
(3, 2, 1, 'RECONDICIONADO', 'GAMI-REC-439434', 65.00, 115.00, 23.00, 'NORMAL', NULL, 0.00, 40, 1, 2, 12, 1, '2026-12-02 15:18:13', '2026-12-10 08:56:36'),
(101, 101, 1, 'NOVO', 'GAMI-101', 4.20, 8.90, 23.00, 'NORMAL', NULL, 0.00, 30, 1, 2, 24, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(102, 102, 1, 'NOVO', 'GAMI-102', 6.00, 12.50, 23.00, 'NORMAL', NULL, 0.00, 20, 1, 2, 24, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(103, 103, 1, 'NOVO', 'GAMI-103', 5.50, 11.90, 23.00, 'NORMAL', 'PCT', 5.00, 18, 1, 2, 24, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(104, 104, 1, 'NOVO', 'GAMI-104', 19.00, 36.00, 23.00, 'NORMAL', 'PCT', 10.00, 12, 1, 2, 24, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(105, 105, 1, 'NOVO', 'GAMI-105', 24.00, 44.00, 23.00, 'NORMAL', NULL, 0.00, 8, 1, 2, 24, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(106, 106, 1, 'NOVO', 'GAMI-106', 62.00, 98.00, 23.00, 'NORMAL', NULL, 0.00, 5, 1, 2, 36, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(107, 107, 1, 'RECONDICIONADO', 'GAMI-REC-107', 48.00, 89.00, 23.00, 'NORMAL', NULL, 0.00, 13, 1, 2, 12, 1, '2026-12-17 09:01:05', '2026-12-17 09:43:17'),
(108, 108, 1, 'NOVO', 'GAMI-108', 32.00, 58.00, 23.00, 'NORMAL', NULL, 0.00, 10, 1, 2, 24, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(109, 109, 1, 'NOVO', 'GAMI-109', 38.00, 69.00, 23.00, 'NORMAL', NULL, 0.00, 6, 1, 2, 24, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(110, 110, 1, 'NOVO', 'GAMI-110', 21.00, 39.00, 23.00, 'NORMAL', NULL, 0.00, 7, 1, 2, 24, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(111, 111, 1, 'NOVO', 'GAMI-111', 3.10, 5.90, 23.00, 'NORMAL', NULL, 0.00, 40, 1, 2, 24, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(112, 107, 2, 'USADO', 'ABT-112', 15.00, 35.00, 23.00, 'MARGEM', NULL, 0.00, 1, 1, 2, 6, 1, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(113, 112, 1, 'NOVO', 'GAMI-113', 6.00, 12.50, 23.00, 'NORMAL', NULL, 0.00, 10, 1, 2, 12, 1, '2026-12-17 09:10:27', '2026-12-17 09:10:27'),
(114, 113, 1, 'NOVO', 'GAMI-114', 4.50, 9.90, 23.00, 'NORMAL', NULL, 0.00, 15, 1, 2, 12, 1, '2026-12-17 09:10:27', '2026-12-17 09:10:27');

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

--
-- Extraindo dados da tabela `produtos`
--

INSERT INTO `produtos` (`Id`, `Nome`, `Preco`, `Referencia`, `Stock`, `empresa_id`, `custo`, `desconto_tipo`, `desconto_valor`) VALUES
(1, 'Vela de ignição NGK BKR6EZ', 7.20, 'BKR6EZ', 45, 1, 3.40, 'PCT', 10.00),
(2, 'Alternador Valeo 12V 120A', 67.65, '439434', 1, 2, 25.00, NULL, 0.00),
(3, 'Alternador Valeo 12V 120A', 141.45, '439434', 40, 1, 65.00, NULL, 0.00),
(101, 'Filtro de óleo Bosch 1 457 429 249 (cartucho)', 10.95, '1 457 429 249', 30, 1, 4.20, NULL, 0.00),
(102, 'Filtro de ar Bosch 1 457 433 090', 15.38, '1 457 433 090', 20, 1, 6.00, NULL, 0.00),
(103, 'Filtro de habitáculo Bosch 1 987 435 026', 13.91, '1 987 435 026', 18, 1, 5.50, 'PCT', 5.00),
(104, 'Pastilhas de travão dianteiras Brembo', 39.85, 'TESTE-PT-001', 12, 1, 19.00, 'PCT', 10.00),
(105, 'Disco de travão dianteiro Brembo', 54.12, 'TESTE-DT-001', 8, 1, 24.00, NULL, 0.00),
(106, 'Bateria Bosch S4 12V 74Ah', 120.54, 'S4 008', 5, 1, 62.00, NULL, 0.00),
(107, 'Motor de arranque Valeo 12V', 109.47, 'TESTE-MA-001', 3, 1, 48.00, NULL, 0.00),
(108, 'Amortecedor dianteiro Monroe', 71.34, 'TESTE-AM-001', 10, 1, 32.00, NULL, 0.00),
(109, 'Kit de distribuição Gates', 84.87, 'TESTE-KD-001', 6, 1, 38.00, NULL, 0.00),
(110, 'Bomba de água SKF', 47.97, 'TESTE-BA-001', 7, 1, 21.00, NULL, 0.00),
(111, 'Vela de ignição NGK BKR5EZ', 7.26, 'BKR5EZ', 40, 1, 3.10, NULL, 0.00),
(112, 'Motor de arranque Valeo 12V', 43.05, 'TESTE-MA-001', 1, 2, 15.00, NULL, 0.00),
(113, 'Filtro de ar Bosch 1 457 433 337', 15.38, '1 457 433 337', 10, 1, 6.00, NULL, 0.00),
(114, 'Filtro de combustível Bosch 0 450 902 161', 12.18, '0 450 902 161', 15, 1, 4.50, NULL, 0.00);

-- --------------------------------------------------------

--
-- Estrutura da tabela `produtos_mestre`
--

CREATE TABLE `produtos_mestre` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `categoria_id` bigint(20) UNSIGNED NOT NULL,
  `marca_peca` varchar(100) NOT NULL,
  `ref_fabricante` varchar(100) NOT NULL,
  `ref_fabricante_limpa` varchar(100) NOT NULL,
  `ean` varchar(32) DEFAULT NULL,
  `titulo` varchar(255) NOT NULL,
  `posicao_montagem` varchar(100) DEFAULT NULL,
  `restricoes` text DEFAULT NULL,
  `conteudo_embalagem` varchar(255) DEFAULT NULL,
  `peso_kg` decimal(8,3) DEFAULT NULL,
  `comprimento_cm` decimal(7,2) DEFAULT NULL,
  `largura_cm` decimal(7,2) DEFAULT NULL,
  `altura_cm` decimal(7,2) DEFAULT NULL,
  `especificacoes_tecnicas` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`especificacoes_tecnicas`)),
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `produtos_mestre`
--

INSERT INTO `produtos_mestre` (`id`, `categoria_id`, `marca_peca`, `ref_fabricante`, `ref_fabricante_limpa`, `ean`, `titulo`, `posicao_montagem`, `restricoes`, `conteudo_embalagem`, `peso_kg`, `comprimento_cm`, `largura_cm`, `altura_cm`, `especificacoes_tecnicas`, `criado_em`, `atualizado_em`) VALUES
(1, 2, 'NGK', 'BKR6EZ', 'BKR6EZ', '0087295146194', 'Vela de ignição NGK BKR6EZ', 'Motor', 'Apenas para motores a gasolina 1.6 16V', '1 unidade por caixa', 0.052, 9.00, 2.50, 2.50, '{\"abertura_eletrodo_mm\": 0.9, \"rosca\": \"M14x1,25\", \"comprimento_rosca_mm\": 19, \"chave_mm\": 16}', '2026-12-02 15:18:13', '2026-12-17 09:02:45'),
(2, 4, 'Valeo', '439434', '439434', '3276424394345', 'Alternador Valeo 12V 120A', 'Motor / Lado direito', 'Para veículos com ar condicionado', '1 alternador', 5.800, 24.00, 19.00, 19.00, '{\"tensao_v\": 12, \"corrente_carga_a\": 120, \"polia_ribeiros\": 6}', '2026-12-02 15:18:13', '2026-12-02 15:18:13'),
(101, 102, 'Bosch', '1 457 429 249', '1457429249', NULL, 'Filtro de óleo Bosch 1 457 429 249 (cartucho)', 'Motor', 'Peugeot 307 1.6 16V a partir de 06/2004 (OPR 10073); confirmar pelo VIN', '1 filtro', NULL, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:02:45'),
(102, 103, 'Bosch', '1 457 433 090', '1457433090', NULL, 'Filtro de ar Bosch 1 457 433 090', 'Motor', '307 até 05/2005', '1 filtro', NULL, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:10:27'),
(103, 104, 'Bosch', '1 987 435 026', '1987435026', NULL, 'Filtro de habitáculo Bosch 1 987 435 026', 'Habitáculo', NULL, '1 filtro', NULL, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:10:27'),
(104, 106, 'Brembo', 'TESTE-PT-001', 'TESTEPT001', NULL, 'Pastilhas de travão dianteiras Brembo', 'Eixo dianteiro', NULL, 'Jogo de 4 pastilhas', 1.200, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(105, 107, 'Brembo', 'TESTE-DT-001', 'TESTEDT001', NULL, 'Disco de travão dianteiro Brembo', 'Eixo dianteiro', NULL, '1 disco', 6.500, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(106, 108, 'Bosch', 'S4 008', 'S4008', '4047023479594', 'Bateria Bosch S4 12V 74Ah', 'Compartimento do motor', NULL, '1 bateria', 17.500, 27.80, 17.50, 19.00, '{\"tensao_v\": 12, \"capacidade_ah\": 74, \"corrente_arranque_a\": 680}', '2026-12-17 09:01:05', '2026-12-17 09:02:45'),
(107, 109, 'Valeo', 'TESTE-MA-001', 'TESTEMA001', NULL, 'Motor de arranque Valeo 12V', 'Motor', NULL, '1 motor de arranque', 3.800, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(108, 111, 'Monroe', 'TESTE-AM-001', 'TESTEAM001', NULL, 'Amortecedor dianteiro Monroe', 'Eixo dianteiro', NULL, '1 amortecedor', 4.200, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(109, 113, 'Gates', 'TESTE-KD-001', 'TESTEKD001', NULL, 'Kit de distribuição Gates', 'Motor', NULL, 'Correia e tensor', 1.100, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(110, 115, 'SKF', 'TESTE-BA-001', 'TESTEBA001', NULL, 'Bomba de água SKF', 'Motor', NULL, 'Bomba e junta', 0.900, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(111, 2, 'NGK', 'BKR5EZ', 'BKR5EZ', NULL, 'Vela de ignição NGK BKR5EZ', 'Motor', NULL, '1 unidade', 0.052, NULL, NULL, NULL, NULL, '2026-12-17 09:01:05', '2026-12-17 09:01:05'),
(112, 103, 'Bosch', '1 457 433 337', '1457433337', NULL, 'Filtro de ar Bosch 1 457 433 337', NULL, '307 a partir de 06/2005', NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-17 09:10:27', '2026-12-17 09:10:27'),
(113, 116, 'Bosch', '0 450 902 161', '0450902161', NULL, 'Filtro de combustível Bosch 0 450 902 161', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-17 09:10:27', '2026-12-17 09:10:27');

-- --------------------------------------------------------

--
-- Estrutura da tabela `referencias_oem`
--

CREATE TABLE `referencias_oem` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `produto_mestre_id` bigint(20) UNSIGNED NOT NULL,
  `fabricante_veiculo` varchar(100) NOT NULL,
  `codigo_oem_original` varchar(100) NOT NULL,
  `codigo_oem_limpo` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `referencias_oem`
--

INSERT INTO `referencias_oem` (`id`, `produto_mestre_id`, `fabricante_veiculo`, `codigo_oem_original`, `codigo_oem_limpo`) VALUES
(1, 1, 'Peugeot', '5962.5G', '59625G'),
(2, 1, 'Citroën', '5962.7S', '59627S'),
(3, 2, 'Peugeot', '5705.FG', '5705FG'),
(4, 2, 'Citroën', '9654054280', '9654054280');

-- --------------------------------------------------------

--
-- Estrutura da tabela `veiculos`
--

CREATE TABLE `veiculos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ktype_externo` varchar(32) DEFAULT NULL,
  `marca` varchar(100) NOT NULL,
  `modelo` varchar(100) NOT NULL,
  `carrocaria` varchar(100) DEFAULT NULL,
  `versao_motor` varchar(120) DEFAULT NULL,
  `codigo_motor` varchar(50) DEFAULT NULL,
  `combustivel` varchar(30) DEFAULT NULL,
  `potencia_cv` smallint(5) UNSIGNED DEFAULT NULL,
  `cilindrada_cc` smallint(5) UNSIGNED DEFAULT NULL,
  `ano_inicio` smallint(5) UNSIGNED DEFAULT NULL,
  `ano_fim` smallint(5) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `veiculos`
--

INSERT INTO `veiculos` (`id`, `ktype_externo`, `marca`, `modelo`, `carrocaria`, `versao_motor`, `codigo_motor`, `combustivel`, `potencia_cv`, `cilindrada_cc`, `ano_inicio`, `ano_fim`) VALUES
(1, '13006', 'Peugeot', '307', 'Três volumes / Sedan', '1.6 16V', 'TU5JP4 (NFU)', 'Gasolina', 109, 1587, 2000, 2007),
(2, '17420', 'Citroën', 'C4', 'Berlina / 5 portas', '1.6 16V', 'TU5JP4 (NFU)', 'Gasolina', 109, 1587, 2004, 2011);

-- --------------------------------------------------------

--
-- Estrutura da tabela `vendas_empresa`
--

CREATE TABLE `vendas_empresa` (
  `id` int(11) NOT NULL,
  `empresa_id` int(11) NOT NULL,
  `oferta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `produto_nome` varchar(200) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `custo_unitario` decimal(10,2) NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `vendas_empresa`
--

INSERT INTO `vendas_empresa` (`id`, `empresa_id`, `oferta_id`, `produto_nome`, `quantidade`, `preco_unitario`, `custo_unitario`, `criado_em`) VALUES
(1, 1, 1, 'Vela de ignição NGK BKR6EZ', 4, 6.50, 3.40, '2026-11-26 13:30:00');

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `fk_categorias_pai` (`categoria_pai_id`);

--
-- Índices para tabela `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Índices para tabela `compatibilidade_veiculos`
--
ALTER TABLE `compatibilidade_veiculos`
  ADD PRIMARY KEY (`veiculo_id`,`produto_mestre_id`),
  ADD KEY `fk_compat_produto` (`produto_mestre_id`);

--
-- Índices para tabela `detalhes_peca_recondicionada`
--
ALTER TABLE `detalhes_peca_recondicionada`
  ADD PRIMARY KEY (`oferta_id`);

--
-- Índices para tabela `detalhes_peca_usada`
--
ALTER TABLE `detalhes_peca_usada`
  ADD PRIMARY KEY (`oferta_id`),
  ADD KEY `fk_usada_veiculo_dador` (`veiculo_dador_id`),
  ADD KEY `idx_cor_dador` (`codigo_cor_dador`),
  ADD KEY `idx_grau_estado` (`grau_estado`);

--
-- Índices para tabela `empresas`
--
ALTER TABLE `empresas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nif` (`nif`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Índices para tabela `imagens_pecas`
--
ALTER TABLE `imagens_pecas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_imagens_produto` (`produto_mestre_id`),
  ADD KEY `idx_imagens_oferta` (`oferta_id`);

--
-- Índices para tabela `ofertas`
--
ALTER TABLE `ofertas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pesquisa_oferta` (`produto_mestre_id`,`estado_peca`,`ativa`),
  ADD KEY `idx_oferta_empresa` (`empresa_id`,`estado_peca`);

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
  ADD KEY `fk_produtos_empresa` (`empresa_id`);

--
-- Índices para tabela `produtos_mestre`
--
ALTER TABLE `produtos_mestre`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_produtos_mestre_categoria` (`categoria_id`),
  ADD KEY `idx_ref_fabricante_limpa` (`ref_fabricante_limpa`),
  ADD KEY `idx_ean` (`ean`);
ALTER TABLE `produtos_mestre` ADD FULLTEXT KEY `ft_pesquisa_produto` (`titulo`,`marca_peca`,`ref_fabricante`);

--
-- Índices para tabela `referencias_oem`
--
ALTER TABLE `referencias_oem`
  ADD KEY `fk_oem_produto` (`produto_mestre_id`);

--
-- Índices para tabela `veiculos`
--
ALTER TABLE `veiculos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ktype_externo` (`ktype_externo`),
  ADD KEY `idx_pesquisa_veiculo` (`marca`,`modelo`,`ano_inicio`,`ano_fim`),
  ADD KEY `idx_codigo_motor` (`codigo_motor`);

--
-- Índices para tabela `vendas_empresa`
--
ALTER TABLE `vendas_empresa`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_vendas_empresa_data` (`empresa_id`,`criado_em`),
  ADD KEY `fk_vendas_oferta` (`oferta_id`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=117;

--
-- AUTO_INCREMENT de tabela `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `empresas`
--
ALTER TABLE `empresas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `imagens_pecas`
--
ALTER TABLE `imagens_pecas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `ofertas`
--
ALTER TABLE `ofertas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT de tabela `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `password_reset_attempts`
--
ALTER TABLE `password_reset_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `produtos_mestre`
--
ALTER TABLE `produtos_mestre`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=114;

--
-- Restrições para despejos de tabelas
--

--
-- Limitadores para a tabela `categorias`
--
ALTER TABLE `categorias`
  ADD CONSTRAINT `fk_categorias_pai` FOREIGN KEY (`categoria_pai_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `compatibilidade_veiculos`
--
ALTER TABLE `compatibilidade_veiculos`
  ADD CONSTRAINT `fk_compat_produto` FOREIGN KEY (`produto_mestre_id`) REFERENCES `produtos_mestre` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_compat_veiculo` FOREIGN KEY (`veiculo_id`) REFERENCES `veiculos` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `detalhes_peca_recondicionada`
--
ALTER TABLE `detalhes_peca_recondicionada`
  ADD CONSTRAINT `fk_recond_oferta` FOREIGN KEY (`oferta_id`) REFERENCES `ofertas` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `detalhes_peca_usada`
--
ALTER TABLE `detalhes_peca_usada`
  ADD CONSTRAINT `fk_usada_oferta` FOREIGN KEY (`oferta_id`) REFERENCES `ofertas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_usada_veiculo_dador` FOREIGN KEY (`veiculo_dador_id`) REFERENCES `veiculos` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `imagens_pecas`
--
ALTER TABLE `imagens_pecas`
  ADD CONSTRAINT `fk_imagens_oferta` FOREIGN KEY (`oferta_id`) REFERENCES `ofertas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_imagens_produto` FOREIGN KEY (`produto_mestre_id`) REFERENCES `produtos_mestre` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `ofertas`
--
ALTER TABLE `ofertas`
  ADD CONSTRAINT `fk_ofertas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `fk_ofertas_produto` FOREIGN KEY (`produto_mestre_id`) REFERENCES `produtos_mestre` (`id`);

--
-- Limitadores para a tabela `produtos`
--
ALTER TABLE `produtos`
  ADD CONSTRAINT `fk_produtos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Limitadores para a tabela `produtos_mestre`
--
ALTER TABLE `produtos_mestre`
  ADD CONSTRAINT `fk_produtos_mestre_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`);

--
-- Limitadores para a tabela `referencias_oem`
--
ALTER TABLE `referencias_oem`
  ADD CONSTRAINT `fk_oem_produto` FOREIGN KEY (`produto_mestre_id`) REFERENCES `produtos_mestre` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `vendas_empresa`
--
ALTER TABLE `vendas_empresa`
  ADD CONSTRAINT `fk_vendas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `fk_vendas_oferta` FOREIGN KEY (`oferta_id`) REFERENCES `ofertas` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
