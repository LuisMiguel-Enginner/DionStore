-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 12/02/2026 às 12:11
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `sistema_veiculos`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `empresas`
--

CREATE TABLE `empresas` (
  `id` int(11) NOT NULL,
  `nome` varchar(150) NOT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `mecanicos`
--

CREATE TABLE `mecanicos` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `telefone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expires_at`, `used`, `created_at`) VALUES
(1, 2, '6c8bd7175fed590348d3b4666deaee90ce621df2907fb395c62ec8ceeb5d48eb', '2026-02-09 21:05:45', 0, '2026-02-09 16:05:45'),
(2, 2, '0fd3127eda89ae181253d806c25d7b7fca8c9fb5817fedc5a18d407e85cc815f', '2026-02-10 11:36:33', 0, '2026-02-10 10:36:33');

-- --------------------------------------------------------

--
-- Estrutura para tabela `perfil_permissoes`
--

CREATE TABLE `perfil_permissoes` (
  `perfil_id` int(11) NOT NULL,
  `permissao_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `perfil_permissoes`
--

INSERT INTO `perfil_permissoes` (`perfil_id`, `permissao_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(2, 1),
(2, 2),
(2, 3),
(3, 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `perfis`
--

CREATE TABLE `perfis` (
  `id` int(11) NOT NULL,
  `nome` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `perfis`
--

INSERT INTO `perfis` (`id`, `nome`) VALUES
(1, 'admin'),
(2, 'barracao'),
(3, 'visualizador');

-- --------------------------------------------------------

--
-- Estrutura para tabela `permissoes`
--

CREATE TABLE `permissoes` (
  `id` int(11) NOT NULL,
  `nome` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `permissoes`
--

INSERT INTO `permissoes` (`id`, `nome`) VALUES
(1, 'visualizar'),
(2, 'criar'),
(3, 'editar'),
(4, 'excluir');

-- --------------------------------------------------------

--
-- Estrutura para tabela `setores`
--

CREATE TABLE `setores` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `setores`
--

INSERT INTO `setores` (`id`, `nome`) VALUES
(1, 'Administrativo'),
(2, 'Barracão'),
(3, 'Operacional'),
(4, 'Visualização'),
(5, 'Resolve'),
(6, 'DieselDiag'),
(7, 'Aplicação'),
(8, 'a');

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `setor_id` int(11) DEFAULT NULL,
  `perfil_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `data_criacao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `setor_id`, `perfil_id`, `ativo`, `data_criacao`) VALUES
(2, 'Luis Miguel Gomes Oliveira', 'luismiguel.oliveira@chiptronic.com.br', '$2y$10$eeBv9hQUxhcEP9QmfmfxAuIU5weLV/gXAKfQTOrrUD4xayEO35MnC', 7, 1, 1, '2026-02-05 12:16:16'),
(9, 'Pedro', 'admin@sistema.com', '$2y$10$D3y0wUz.WnOYBEjLQvWMDO87y3cj0iU9a9DYXKFooK/NkwPTWdLq2', 6, 2, 1, '2026-02-10 11:44:11'),
(10, 'Cristian Mendes Angelo', 'e@gmail', '$2y$10$wmWa2n58YZNpQKy.Ufn3leJ2O.V2tLIy4yQ/0w0E7UNMtqUVXRp8C', 8, 3, 1, '2026-02-10 13:45:22'),
(11, 'Luis Miguel Gomes Oliveira', 'luismiguelgomesoliveira04@gmail.com', '$2y$10$aLvxXW7HmXzMUpari4klIud5Ayf2pRBs.OzDPbQ7vItAfdlDtgIWG', 5, 3, 1, '2026-02-10 13:53:14');

-- --------------------------------------------------------

--
-- Estrutura para tabela `veiculos`
--

CREATE TABLE `veiculos` (
  `id` int(10) UNSIGNED NOT NULL,
  `placa` varchar(8) NOT NULL,
  `empresa_id` int(10) UNSIGNED DEFAULT NULL,
  `proprietario_nome` varchar(150) DEFAULT NULL,
  `modelo` varchar(100) DEFAULT NULL,
  `montadora` varchar(100) DEFAULT NULL,
  `ano` smallint(5) UNSIGNED DEFAULT NULL,
  `combustivel` varchar(20) NOT NULL,
  `problema` text DEFAULT NULL,
  `mecanico_id` int(10) UNSIGNED DEFAULT NULL,
  `tempo_estimado_dias` int(10) UNSIGNED DEFAULT NULL,
  `valor_servico` decimal(10,2) DEFAULT NULL,
  `status` enum('Pendente','Em andamento','Concluído') NOT NULL DEFAULT 'Pendente',
  `data_chegada` date DEFAULT NULL,
  `pode_partida` enum('Sim','Não') DEFAULT NULL,
  `data_entrada` datetime NOT NULL DEFAULT current_timestamp(),
  `data_atualizacao` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `foto` varchar(255) DEFAULT NULL,
  `pode_mexer` varchar(10) DEFAULT NULL,
  `segmento` varchar(20) DEFAULT NULL,
  `previsao_saida` date DEFAULT NULL,
  `data_possivel_saida` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `veiculos`
--

INSERT INTO `veiculos` (`id`, `placa`, `empresa_id`, `proprietario_nome`, `modelo`, `montadora`, `ano`, `combustivel`, `problema`, `mecanico_id`, `tempo_estimado_dias`, `valor_servico`, `status`, `data_chegada`, `pode_partida`, `data_entrada`, `data_atualizacao`, `foto`, `pode_mexer`, `segmento`, `previsao_saida`, `data_possivel_saida`) VALUES
(17, '', 2, 'FAZENDA IOSHIDA', 'COLHEITADIRA DE CANA DE AÇUCAR', 'CASE', 2017, 'Diesel', NULL, NULL, NULL, NULL, 'Em andamento', '2026-02-01', 'Sim', '2026-02-10 08:48:49', '2026-02-10 08:48:49', NULL, 'Sim', 'Construção', '2026-02-10', NULL),
(20, 'ABC-4567', 1, 'TRANSMAION', 'ACTROS', 'MERCEDES', 2024, 'Diesel', NULL, NULL, 12, NULL, 'Em andamento', '2026-02-01', 'Sim', '2026-02-10 09:04:50', '2026-02-10 09:04:50', NULL, 'Sim', 'Pesados', NULL, '2026-02-13'),
(21, 'ABC-1238', 1, 'Xique Xique', 'FH 450', 'VOLVO', 2015, 'Diesel', NULL, NULL, 5, NULL, 'Em andamento', '2025-12-29', 'Sim', '2026-02-10 09:18:32', '2026-02-10 09:18:32', NULL, 'Sim', 'Leves', NULL, '2026-01-03'),
(22, '', 2, 'TRANSMAION', 'TRATOR', 'VALTRA', 2021, 'Diesel', NULL, NULL, 5, NULL, 'Em andamento', '2026-01-04', 'Sim', '2026-02-10 09:52:47', '2026-02-10 09:52:47', NULL, 'Sim', 'Agrícola', NULL, '2026-01-09'),
(23, '', 2, 'TRANSMAION', 'TRATOR', 'VALTRA', 2021, 'Diesel', NULL, NULL, 5, NULL, 'Em andamento', '2026-01-04', 'Sim', '2026-02-10 09:52:49', '2026-02-10 09:52:49', NULL, 'Sim', 'Agrícola', NULL, '2026-01-09'),
(24, '', 1, 'GINO CONCRETO', 'TRATOR', 'CASE', 2025, 'Diesel', NULL, NULL, 8, NULL, 'Pendente', '2026-02-05', 'Sim', '2026-02-10 09:57:54', '2026-02-10 10:32:32', 'uploads/veiculos/veiculo_24.jpg', 'Sim', 'Construção', NULL, '2026-02-13'),
(25, 'ABC-9874', 1, 'troque', 'PAJERO', 'MITSUBISHI', 2025, 'Diesel', NULL, NULL, 8, NULL, 'Em andamento', '2026-01-01', 'Sim', '2026-02-10 10:10:54', '2026-02-10 10:10:54', NULL, 'Sim', 'Leves', NULL, '2026-01-09'),
(26, '', 2, 'CAT', 'PÁ', 'CATERPILLAR', 2009, 'Diesel', NULL, NULL, 365, NULL, 'Concluído', '2025-12-28', 'Sim', '2026-02-10 10:19:39', '2026-02-10 11:00:59', NULL, 'Sim', 'Construção', NULL, '2026-12-28');

-- --------------------------------------------------------

--
-- Estrutura para tabela `veiculos_errado`
--

CREATE TABLE `veiculos_errado` (
  `id` int(11) NOT NULL,
  `placa` varchar(10) NOT NULL,
  `tipo_combustivel` varchar(50) DEFAULT NULL,
  `problema` text DEFAULT NULL,
  `solucao` text DEFAULT NULL,
  `tempo_previsto` int(11) DEFAULT NULL,
  `status` enum('disponivel','em_manutencao','finalizado') DEFAULT 'em_manutencao',
  `mecanico_id` int(11) DEFAULT NULL,
  `empresa_id` int(11) DEFAULT NULL,
  `data_entrada` datetime DEFAULT current_timestamp(),
  `data_saida` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `veiculo_historico`
--

CREATE TABLE `veiculo_historico` (
  `id` int(11) NOT NULL,
  `veiculo_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `acao` varchar(100) DEFAULT NULL,
  `observacao` text DEFAULT NULL,
  `data_acao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `empresas`
--
ALTER TABLE `empresas`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `mecanicos`
--
ALTER TABLE `mecanicos`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Índices de tabela `perfil_permissoes`
--
ALTER TABLE `perfil_permissoes`
  ADD PRIMARY KEY (`perfil_id`,`permissao_id`),
  ADD KEY `permissao_id` (`permissao_id`);

--
-- Índices de tabela `perfis`
--
ALTER TABLE `perfis`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `permissoes`
--
ALTER TABLE `permissoes`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `setores`
--
ALTER TABLE `setores`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `setor_id` (`setor_id`),
  ADD KEY `perfil_id` (`perfil_id`);

--
-- Índices de tabela `veiculos`
--
ALTER TABLE `veiculos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_placa` (`placa`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_empresa` (`empresa_id`),
  ADD KEY `idx_mecanico` (`mecanico_id`);

--
-- Índices de tabela `veiculos_errado`
--
ALTER TABLE `veiculos_errado`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `placa` (`placa`),
  ADD KEY `mecanico_id` (`mecanico_id`),
  ADD KEY `empresa_id` (`empresa_id`);

--
-- Índices de tabela `veiculo_historico`
--
ALTER TABLE `veiculo_historico`
  ADD PRIMARY KEY (`id`),
  ADD KEY `veiculo_id` (`veiculo_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `empresas`
--
ALTER TABLE `empresas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `mecanicos`
--
ALTER TABLE `mecanicos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `perfis`
--
ALTER TABLE `perfis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `permissoes`
--
ALTER TABLE `permissoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `setores`
--
ALTER TABLE `setores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `veiculos`
--
ALTER TABLE `veiculos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de tabela `veiculos_errado`
--
ALTER TABLE `veiculos_errado`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `veiculo_historico`
--
ALTER TABLE `veiculo_historico`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `perfil_permissoes`
--
ALTER TABLE `perfil_permissoes`
  ADD CONSTRAINT `perfil_permissoes_ibfk_1` FOREIGN KEY (`perfil_id`) REFERENCES `perfis` (`id`),
  ADD CONSTRAINT `perfil_permissoes_ibfk_2` FOREIGN KEY (`permissao_id`) REFERENCES `permissoes` (`id`);

--
-- Restrições para tabelas `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`setor_id`) REFERENCES `setores` (`id`),
  ADD CONSTRAINT `usuarios_ibfk_2` FOREIGN KEY (`perfil_id`) REFERENCES `perfis` (`id`);

--
-- Restrições para tabelas `veiculos_errado`
--
ALTER TABLE `veiculos_errado`
  ADD CONSTRAINT `veiculos_errado_ibfk_1` FOREIGN KEY (`mecanico_id`) REFERENCES `mecanicos` (`id`),
  ADD CONSTRAINT `veiculos_errado_ibfk_2` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Restrições para tabelas `veiculo_historico`
--
ALTER TABLE `veiculo_historico`
  ADD CONSTRAINT `veiculo_historico_ibfk_1` FOREIGN KEY (`veiculo_id`) REFERENCES `veiculos_errado` (`id`),
  ADD CONSTRAINT `veiculo_historico_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
