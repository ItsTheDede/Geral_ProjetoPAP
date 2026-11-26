<?php

function empresaGarantirVerificacao(mysqli $conn): void
{
    $colunas = [];
    $resultado = $conn->query('SHOW COLUMNS FROM empresas');
    while ($coluna = $resultado->fetch_assoc()) {
        $colunas[strtolower($coluna['Field'])] = true;
    }

    if (!isset($colunas['estado_verificacao'])) {
        $conn->query(
            "ALTER TABLE empresas
             ADD COLUMN estado_verificacao VARCHAR(20) NOT NULL DEFAULT 'pendente'"
        );
    }
}

function empresaVerificada(mysqli $conn, int $empresaId): bool
{
    $stmt = $conn->prepare('SELECT estado_verificacao FROM empresas WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $empresaId);
    $stmt->execute();
    $resultado = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return ($resultado['estado_verificacao'] ?? '') === 'verificada';
}

function empresaGarantirEstruturaPainel(mysqli $conn): void
{
    empresaGarantirVerificacao($conn);

    $colunas = [];
    $resultado = $conn->query('SHOW COLUMNS FROM produtos');
    while ($coluna = $resultado->fetch_assoc()) {
        $colunas[strtolower($coluna['Field'])] = true;
    }

    $alteracoes = [];
    if (!isset($colunas['empresa_id'])) {
        $alteracoes[] = 'ADD COLUMN empresa_id INT NULL';
        $alteracoes[] = 'ADD INDEX idx_produtos_empresa_id (empresa_id)';
    }
    if (!isset($colunas['custo'])) {
        $alteracoes[] = 'ADD COLUMN custo DECIMAL(10,2) NOT NULL DEFAULT 0.00';
    }
    if (!isset($colunas['desconto_tipo'])) {
        $alteracoes[] = 'ADD COLUMN desconto_tipo VARCHAR(10) NULL';
    }
    if (!isset($colunas['desconto_valor'])) {
        $alteracoes[] = 'ADD COLUMN desconto_valor DECIMAL(10,2) NOT NULL DEFAULT 0.00';
    }
    if ($alteracoes) {
        $conn->query('ALTER TABLE produtos ' . implode(', ', $alteracoes));
    }

    $conn->query(
        'CREATE TABLE IF NOT EXISTS vendas_empresa (
            id INT NOT NULL AUTO_INCREMENT,
            empresa_id INT NOT NULL,
            produto_id INT NULL,
            produto_nome VARCHAR(200) NOT NULL,
            quantidade INT NOT NULL,
            preco_unitario DECIMAL(10,2) NOT NULL,
            custo_unitario DECIMAL(10,2) NOT NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_vendas_empresa_data (empresa_id, criado_em)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function empresaPrecoComDesconto(array $produto): float
{
    $preco = max(0, (float)($produto['preco'] ?? 0));
    $valor = max(0, (float)($produto['desconto_valor'] ?? 0));

    if (($produto['desconto_tipo'] ?? '') === 'percent') {
        $preco -= $preco * min(100, $valor) / 100;
    } elseif (($produto['desconto_tipo'] ?? '') === 'fixed') {
        $preco -= min($preco, $valor);
    }

    return round(max(0, $preco), 2);
}
