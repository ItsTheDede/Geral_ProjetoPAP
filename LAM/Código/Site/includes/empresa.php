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

function empresaPrecoComDesconto(array $produto): float
{
    $preco = max(0, (float)($produto['preco_sem_iva'] ?? $produto['preco'] ?? 0));
    $valor = max(0, (float)($produto['desconto_valor'] ?? 0));
    $tipo = strtoupper((string)($produto['desconto_tipo'] ?? ''));

    if (in_array($tipo, ['PCT', 'PERCENT'], true)) {
        $preco -= $preco * min(100, $valor) / 100;
    } elseif (in_array($tipo, ['VAL', 'FIXO', 'FIXED'], true)) {
        $preco -= min($preco, $valor);
    }

    return round(max(0, $preco), 2);
}

function empresaPrecoComIva(array $produto): float
{
    $taxa = max(0, (float)($produto['taxa_iva'] ?? 0));
    return round(empresaPrecoComDesconto($produto) * (1 + $taxa / 100), 2);
}
