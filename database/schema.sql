-- ============================================================
-- AVALONBROKER SIGNAL SYSTEM - SCHEMA DO BANCO DE DADOS
-- ============================================================

CREATE DATABASE IF NOT EXISTS `avalonbroker`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `avalonbroker`;

-- ============================================================
-- TABELA: users
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nome`       VARCHAR(100) NOT NULL,
    `email`      VARCHAR(150) NOT NULL UNIQUE,
    `senha`      VARCHAR(255) NOT NULL,
    `tipo`       ENUM('admin','user') NOT NULL DEFAULT 'user',
    `ativo`      TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABELA: candles
-- ============================================================
CREATE TABLE IF NOT EXISTS `candles` (
    `id`         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `par`        VARCHAR(30) NOT NULL,
    `timeframe`  VARCHAR(10) NOT NULL,
    `open`       DECIMAL(18,8) NOT NULL,
    `high`       DECIMAL(18,8) NOT NULL,
    `low`        DECIMAL(18,8) NOT NULL,
    `close`      DECIMAL(18,8) NOT NULL,
    `volume`     DECIMAL(18,8) NOT NULL DEFAULT 0,
    `timestamp`  BIGINT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_par_timeframe` (`par`, `timeframe`),
    INDEX `idx_timestamp` (`timestamp`),
    UNIQUE KEY `uk_par_tf_ts` (`par`, `timeframe`, `timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABELA: signals
-- ============================================================
CREATE TABLE IF NOT EXISTS `signals` (
    `id`             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `par`            VARCHAR(30) NOT NULL,
    `tipo`           ENUM('COMPRA','VENDA') NOT NULL,
    `entrada`        DECIMAL(18,8) NOT NULL,
    `timeframe`      VARCHAR(10) NOT NULL,
    `score`          TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `probabilidade`  DECIMAL(5,2) NOT NULL DEFAULT 0,
    `forca`          ENUM('MUITO FORTE','FORTE','MÉDIO') NOT NULL DEFAULT 'MÉDIO',
    `resultado`      ENUM('PENDENTE','WIN','LOSS') NOT NULL DEFAULT 'PENDENTE',
    `ema_alinhada`   TINYINT(1) NOT NULL DEFAULT 0,
    `rsi_correto`    TINYINT(1) NOT NULL DEFAULT 0,
    `tendencia`      ENUM('ALTA','BAIXA','LATERAL') NOT NULL DEFAULT 'LATERAL',
    `horario`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_par` (`par`),
    INDEX `idx_horario` (`horario`),
    INDEX `idx_resultado` (`resultado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABELA: stats
-- ============================================================
CREATE TABLE IF NOT EXISTS `stats` (
    `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `par`            VARCHAR(30) NOT NULL DEFAULT 'GERAL',
    `wins`           INT UNSIGNED NOT NULL DEFAULT 0,
    `losses`         INT UNSIGNED NOT NULL DEFAULT 0,
    `total`          INT UNSIGNED NOT NULL DEFAULT 0,
    `winrate`        DECIMAL(5,2) NOT NULL DEFAULT 0,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_par` (`par`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABELA: settings
-- ============================================================
CREATE TABLE IF NOT EXISTS `settings` (
    `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `chave`          VARCHAR(50) NOT NULL UNIQUE,
    `valor`          VARCHAR(255) NOT NULL,
    `descricao`      VARCHAR(255) DEFAULT NULL,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABELA: signal_patterns (auto-aprendizado)
-- ============================================================
CREATE TABLE IF NOT EXISTS `signal_patterns` (
    `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `par`            VARCHAR(30) NOT NULL,
    `timeframe`      VARCHAR(10) NOT NULL,
    `tendencia`      VARCHAR(10) NOT NULL,
    `ema_config`     VARCHAR(50) NOT NULL,
    `rsi_range`      VARCHAR(20) NOT NULL,
    `wins`           INT UNSIGNED NOT NULL DEFAULT 0,
    `losses`         INT UNSIGNED NOT NULL DEFAULT 0,
    `score_medio`    DECIMAL(5,2) NOT NULL DEFAULT 0,
    `peso`           DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_pattern` (`par`, `timeframe`, `tendencia`, `ema_config`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DADOS INICIAIS
-- ============================================================

-- Admin padrão (senha: admin123)
INSERT IGNORE INTO `users` (`nome`, `email`, `senha`, `tipo`) VALUES
('Administrador', 'admin@avalonbroker.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Configurações padrão
INSERT IGNORE INTO `settings` (`chave`, `valor`, `descricao`) VALUES
('ema1', '5', 'EMA rápida 1'),
('ema2', '9', 'EMA rápida 2'),
('ema3', '21', 'EMA média'),
('ema4', '50', 'EMA lenta'),
('rsi_periodo', '14', 'Período do RSI'),
('score_minimo', '50', 'Score mínimo para gerar sinal'),
('engine_ativo', '1', 'Motor de sinais ativo (1=sim, 0=não)'),
('pares_ativos', 'USD/TRY OTC,EUR/USD OTC,GBP/USD OTC,USD/JPY OTC,AUD/USD OTC', 'Pares monitorados'),
('timeframes_ativos', '1m,5m,15m', 'Timeframes monitorados'),
('max_sinais_hora', '20', 'Máximo de sinais por hora'),
('filtro_lateralizacao', '1', 'Bloquear sinais em lateralização'),
('filtro_volatilidade', '1', 'Bloquear sinais em alta volatilidade'),

-- Feed externo (opcional)
('feed_mode', 'internal', 'Modo do feed de candles: internal|tv_udf|custom_rest'),
('feed_tv_base_url', 'https://trade.avalonbroker.com', 'Base URL do TradingView UDF'),
('feed_tv_path', '', 'Path do TradingView UDF (ex: tv)'),
('feed_symbol_template', '{PAIR}', 'Template do símbolo ({PAIR} normalizado / {PAIR_RAW})'),
('feed_rest_url_template', '', 'URL template REST custom'),
('feed_auth_token', '', 'Bearer token (opcional)'),
('feed_cookie', '', 'Cookie header (opcional)'),
('feed_extra_headers', '', 'Headers extras (um por linha)'),
('feed_timeout_sec', '8', 'Timeout do feed (segundos)');

-- Stats iniciais
INSERT IGNORE INTO `stats` (`par`, `wins`, `losses`, `total`, `winrate`) VALUES
('GERAL', 0, 0, 0, 0);
