<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

exigirLogin('empresa');
require_once __DIR__ . '/includes/perfil.php';
$dadosPerfil = def_dados_menu();
require_once __DIR__ . '/includes/empresa.php';

$empresaId = (int)$_SESSION['user_id'];
$mensagem = $_SESSION['empresa_flash'] ?? null;
unset($_SESSION['empresa_flash']);

function empresaPainelRedirecionar(string $url = 'dashboard.php'): void
{
    header('Location: ' . $url);
    exit;
}

function empresaPainelDecimal($valor): ?float
{
    if (!is_scalar($valor)) {
        return null;
    }
    $texto = str_replace(',', '.', trim((string)$valor));
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $texto)) {
        return null;
    }
    return (float)$texto;
}

function empresaPainelInteiro($valor)
{
    return is_scalar($valor) ? filter_var((string)$valor, FILTER_VALIDATE_INT) : false;
}

function empresaPainelFlash(string $tipo, string $texto): void
{
    $_SESSION['empresa_flash'] = [$tipo, $texto];
}

try {
    empresaGarantirVerificacao($conn);
    if (!empresaVerificada($conn, $empresaId) && !eAdmin()) {
        http_response_code(403);
        exit('A conta da empresa ainda não foi verificada por um administrador.');
    }

    $produtosMestre = $conn->query(
        'SELECT pm.id, pm.titulo, pm.marca_peca, pm.ref_fabricante, c.nome AS categoria
         FROM produtos_mestre pm
         INNER JOIN categorias c ON c.id = pm.categoria_id
         ORDER BY pm.titulo'
    )->fetch_all(MYSQLI_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf']) || !is_string($_POST['csrf']) || !csrfValido()) {
            throw new InvalidArgumentException('A sessão expirou. Atualiza a página e tenta novamente.');
        }

        $acao = is_string($_POST['acao'] ?? null) ? $_POST['acao'] : '';
        if ($acao === 'guardar_produto') {
            $idRaw = $_POST['id'] ?? '';
            $id = is_scalar($idRaw) && (string)$idRaw === '' ? 0 : empresaPainelInteiro($idRaw);
            $produtoMestreId = empresaPainelInteiro($_POST['produto_mestre_id'] ?? '');
            $estado = is_string($_POST['estado_peca'] ?? null) ? $_POST['estado_peca'] : '';
            $referencia = trim(is_scalar($_POST['referencia'] ?? null) ? (string)$_POST['referencia'] : '');
            $preco = empresaPainelDecimal($_POST['preco_sem_iva'] ?? null);
            $custo = empresaPainelDecimal($_POST['custo'] ?? null);
            $stock = empresaPainelInteiro($_POST['stock'] ?? '');
            $tipoDesconto = is_string($_POST['desconto_tipo'] ?? null) ? $_POST['desconto_tipo'] : '';
            $valorDesconto = $tipoDesconto === '' ? 0.0 : empresaPainelDecimal($_POST['desconto_valor'] ?? null);
            $taxaIva = empresaPainelDecimal($_POST['taxa_iva'] ?? null);
            $regimeIva = is_string($_POST['regime_iva'] ?? null) ? $_POST['regime_iva'] : '';
            $prazoMin = empresaPainelInteiro($_POST['prazo_entrega_min_dias'] ?? '');
            $prazoMax = empresaPainelInteiro($_POST['prazo_entrega_max_dias'] ?? '');
            $garantia = empresaPainelInteiro($_POST['garantia_meses'] ?? '');
            $ativa = isset($_POST['ativa']) ? 1 : 0;

            if ($id === false || $produtoMestreId === false || (!$id && !$produtoMestreId) || mb_strlen($referencia) > 100) {
                throw new InvalidArgumentException('Escolhe um produto do catálogo e indica uma referência até 100 caracteres.');
            }
            if (!in_array($estado, ['NOVO', 'USADO', 'RECONDICIONADO'], true)) {
                throw new InvalidArgumentException('Seleciona o estado da peça.');
            }
            if (!in_array($regimeIva, ['NORMAL', 'MARGEM'], true)) {
                throw new InvalidArgumentException('Seleciona um regime de IVA válido.');
            }
            if ($preco === null || $preco <= 0 || $custo === null || $stock === false || $stock < 0
                || $taxaIva === null || $taxaIva < 0 || $taxaIva > 100
                || $prazoMin === false || $prazoMin < 0 || $prazoMax === false || $prazoMax < $prazoMin
                || $garantia === false || $garantia < 0) {
                throw new InvalidArgumentException('Confirma os preços, IVA, stock, prazos e garantia.');
            }
            if (!in_array($tipoDesconto, ['', 'PCT', 'VAL'], true)
                || ($tipoDesconto !== '' && $valorDesconto === null)
                || ($valorDesconto !== null && $valorDesconto < 0)
                || ($tipoDesconto === 'PCT' && $valorDesconto > 100)
                || ($tipoDesconto === 'VAL' && $valorDesconto >= $preco)) {
                throw new InvalidArgumentException('O desconto deve ser uma percentagem até 100% ou um valor inferior ao preço.');
            }

            if ($id) {
                $stmt = $conn->prepare('SELECT id FROM ofertas WHERE id = ? AND empresa_id = ? LIMIT 1');
                $stmt->bind_param('ii', $id, $empresaId);
                $stmt->execute();
                $existe = (bool)$stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$existe) {
                    throw new InvalidArgumentException('A oferta não existe ou não pertence à tua empresa.');
                }
                $stmt = $conn->prepare(
                    'UPDATE ofertas
                     SET estado_peca = ?, ref_interna_empresa = ?, custo_sem_iva = ?, preco_sem_iva = ?,
                         taxa_iva = ?, regime_iva = ?, desconto_tipo = NULLIF(?, \'\'),
                         desconto_valor = ?, quantidade_stock = ?, prazo_entrega_min_dias = ?,
                         prazo_entrega_max_dias = ?, garantia_meses = ?, ativa = ?
                     WHERE id = ? AND empresa_id = ?'
                );
                $stmt->bind_param(
                    'ssdddssdiiiiiii',
                    $estado, $referencia, $custo, $preco, $taxaIva, $regimeIva, $tipoDesconto,
                    $valorDesconto, $stock, $prazoMin, $prazoMax, $garantia, $ativa, $id, $empresaId
                );
                $stmt->execute();
                $stmt->close();
            } else {
                $stmt = $conn->prepare('SELECT id FROM produtos_mestre WHERE id = ? LIMIT 1');
                $stmt->bind_param('i', $produtoMestreId);
                $stmt->execute();
                $produtoExiste = (bool)$stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$produtoExiste) {
                    throw new InvalidArgumentException('O produto selecionado já não existe no catálogo.');
                }
                $stmt = $conn->prepare(
                    'INSERT INTO ofertas
                        (produto_mestre_id, empresa_id, estado_peca, ref_interna_empresa, custo_sem_iva,
                         preco_sem_iva, taxa_iva, regime_iva, desconto_tipo, desconto_valor,
                         quantidade_stock, prazo_entrega_min_dias, prazo_entrega_max_dias, garantia_meses, ativa)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULLIF(?, \'\'), ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'iissdddssdiiiii',
                    $produtoMestreId, $empresaId, $estado, $referencia, $custo, $preco, $taxaIva,
                    $regimeIva, $tipoDesconto, $valorDesconto, $stock, $prazoMin, $prazoMax, $garantia, $ativa
                );
                $stmt->execute();
                $stmt->close();
            }

            empresaPainelFlash('ok', $id ? 'Oferta atualizada.' : 'Oferta publicada.');
            empresaPainelRedirecionar('#produtos');
        } elseif ($acao === 'apagar_produto') {
            $id = empresaPainelInteiro($_POST['id'] ?? '');
            if (!$id) {
                throw new InvalidArgumentException('Oferta inválida.');
            }
            $stmt = $conn->prepare('UPDATE ofertas SET ativa = 0 WHERE id = ? AND empresa_id = ?');
            $stmt->bind_param('ii', $id, $empresaId);
            $stmt->execute();
            $apagado = $stmt->affected_rows === 1;
            $stmt->close();
            if (!$apagado) {
                throw new InvalidArgumentException('A oferta não existe ou não pertence à tua empresa.');
            }
            empresaPainelFlash('ok', 'Oferta desativada.');
            empresaPainelRedirecionar('#produtos');
        } elseif ($acao === 'registar_venda') {
            $idOferta = empresaPainelInteiro($_POST['oferta_id'] ?? '');
            $quantidade = empresaPainelInteiro($_POST['quantidade'] ?? '');
            $precoVenda = empresaPainelDecimal($_POST['preco_venda'] ?? null);
            if (!$idOferta || !$quantidade || $quantidade < 1 || $precoVenda === null) {
                throw new InvalidArgumentException('Indica uma oferta, quantidade e preço de venda válidos.');
            }

            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare(
                    'SELECT pm.titulo, o.quantidade_stock, o.custo_sem_iva
                     FROM ofertas o
                     INNER JOIN produtos_mestre pm ON pm.id = o.produto_mestre_id
                     WHERE o.id = ? AND o.empresa_id = ? AND o.ativa = 1
                     FOR UPDATE'
                );
                $stmt->bind_param('ii', $idOferta, $empresaId);
                $stmt->execute();
                $produto = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$produto) {
                    throw new InvalidArgumentException('A oferta selecionada não pertence à tua empresa ou está inativa.');
                }
                if ((int)$produto['quantidade_stock'] < $quantidade) {
                    throw new InvalidArgumentException('Não existe stock suficiente para registar esta venda.');
                }

                $stmt = $conn->prepare('UPDATE ofertas SET quantidade_stock = quantidade_stock - ? WHERE id = ? AND empresa_id = ?');
                $stmt->bind_param('iii', $quantidade, $idOferta, $empresaId);
                $stmt->execute();
                $stmt->close();

                $nomeProduto = (string)$produto['titulo'];
                $custoUnitario = (float)$produto['custo_sem_iva'];
                $stmt = $conn->prepare(
                    'INSERT INTO vendas_empresa (empresa_id, oferta_id, produto_nome, quantidade, preco_unitario, custo_unitario)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('iisidd', $empresaId, $idOferta, $nomeProduto, $quantidade, $precoVenda, $custoUnitario);
                $stmt->execute();
                $stmt->close();
                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                throw $e;
            }

            empresaPainelFlash('ok', 'Venda registada e stock atualizado.');
            empresaPainelRedirecionar('#vendas');
        } else {
            throw new InvalidArgumentException('Ação não reconhecida.');
        }
    }

    $stmt = $conn->prepare(
        'SELECT o.id, pm.id AS produto_mestre_id, pm.titulo AS nome,
                pm.ref_fabricante AS referencia, o.ref_interna_empresa,
                o.preco_sem_iva, o.taxa_iva, o.regime_iva, o.estado_peca,
                o.quantidade_stock AS stock, o.custo_sem_iva AS custo,
                o.desconto_tipo, o.desconto_valor, o.ativa,
                o.prazo_entrega_min_dias, o.prazo_entrega_max_dias, o.garantia_meses,
                c.nome AS categoria
         FROM ofertas o
         INNER JOIN produtos_mestre pm ON pm.id = o.produto_mestre_id
         INNER JOIN categorias c ON c.id = pm.categoria_id
         WHERE o.empresa_id = ?
         ORDER BY o.id DESC'
    );
    $stmt->bind_param('i', $empresaId);
    $stmt->execute();
    $produtos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $conn->prepare(
        'SELECT COALESCE(SUM(quantidade * preco_unitario), 0) AS receita,
                COALESCE(SUM(quantidade * custo_unitario), 0) AS custos,
                COUNT(*) AS vendas
         FROM vendas_empresa WHERE empresa_id = ?'
    );
    $stmt->bind_param('i', $empresaId);
    $stmt->execute();
    $resumo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare(
        'SELECT produto_nome, quantidade, preco_unitario, custo_unitario, criado_em
         FROM vendas_empresa WHERE empresa_id = ? ORDER BY criado_em DESC, id DESC LIMIT 10'
    );
    $stmt->bind_param('i', $empresaId);
    $stmt->execute();
    $vendas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (InvalidArgumentException $e) {
    empresaPainelFlash('erro', $e->getMessage());
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        empresaPainelRedirecionar();
    }
    $erroPainel = $e->getMessage();
} catch (mysqli_sql_exception $e) {
    error_log('Painel da empresa: ' . $e->getMessage());
    http_response_code(500);
    $erroPainel = APP_DEBUG ? 'Erro de base de dados: ' . $e->getMessage() : 'Não foi possível carregar o painel neste momento.';
}

if (isset($produtos)) {
    $margemStock = 0.0;
    $stockTotal = 0;
    foreach ($produtos as $produto) {
        $stock = (int)$produto['stock'];
        $stockTotal += $stock;
        $margemStock += (empresaPrecoComDesconto($produto) - (float)$produto['custo']) * $stock;
    }
}
$receita = (float)($resumo['receita'] ?? 0);
$custos = (float)($resumo['custos'] ?? 0);
$lucroBruto = $receita - $custos;
$produtoEditar = null;
if (isset($produtos) && isset($_GET['editar']) && filter_var($_GET['editar'], FILTER_VALIDATE_INT)) {
    foreach ($produtos as $produto) {
        if ((int)$produto['id'] === (int)$_GET['editar']) {
            $produtoEditar = $produto;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel da empresa · LAM</title>
    <script>try{var d=document.documentElement,t=localStorage.getItem('lisam-theme'),c=localStorage.getItem('lisam-cor');if(t)d.dataset.theme=t;if(c)d.dataset.cor=c}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="src/backgroud.css">
    <style>
        .empresa-main{padding:42px 0 80px}
        .empresa-title{display:flex;justify-content:space-between;align-items:end;gap:20px;margin-bottom:28px}
        .empresa-title h1{margin:0;font-size:clamp(2rem,4vw,3rem)}
        .empresa-title p{margin:6px 0 0;color:var(--muted)}
        .empresa-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:34px}
        .empresa-card,.empresa-box{background:var(--card);border:2px solid var(--edge);border-radius:var(--r);box-shadow:4px 4px 0 var(--edge);padding:20px}
        .empresa-card span{display:block;color:var(--muted);font-size:.88rem;font-weight:700}
        .empresa-card strong{display:block;margin:8px 0;font-size:clamp(1.35rem,2.4vw,2rem);line-height:1.15}
        .empresa-card small{color:var(--muted)}
        .empresa-columns{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(300px,.9fr);gap:22px;align-items:start}
        .empresa-box{margin-bottom:22px}
        .empresa-box h2{margin:0 0 18px;font-size:1.35rem}
        .empresa-form{display:grid;grid-template-columns:1fr 1fr;gap:13px}
        .empresa-form label{display:grid;gap:6px;font-size:.9rem;font-weight:700}
        .empresa-form input,.empresa-form select{width:100%;padding:11px;border:1px solid var(--line);border-radius:6px;background:var(--bg);color:var(--txt);font:inherit}
        .empresa-form .wide{grid-column:1/-1}
        .empresa-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
        .empresa-actions form{margin:0}
        .empresa-small{font-size:.82rem;color:var(--muted)}
        .empresa-table-wrap{overflow-x:auto}
        .empresa-table{width:100%;border-collapse:collapse;font-size:.92rem}
        .empresa-table th,.empresa-table td{text-align:left;padding:11px 9px;border-bottom:1px solid var(--line);vertical-align:middle}
        .empresa-table th{color:var(--muted);font-size:.78rem;text-transform:uppercase}
        .empresa-price del{display:block;color:var(--muted);font-size:.8rem}
        .empresa-alert{padding:13px 16px;border:2px solid var(--brand);border-radius:var(--r);margin-bottom:22px}
        .empresa-alert.erro{border-color:var(--esgotado)}
        .empresa-empty{padding:16px 0;color:var(--muted)}
        @media(max-width:900px){.empresa-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.empresa-columns{grid-template-columns:1fr}}
        @media(max-width:560px){.empresa-title{align-items:start;flex-direction:column}.empresa-grid{gap:10px}.empresa-card{padding:14px}.empresa-form{grid-template-columns:1fr}.empresa-form .wide{grid-column:auto}}
    </style>
</head>
<body>
<header class="top">
    <div class="top-inner">
        <a href="index.php" class="brand">
            <span class="mark"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3.2"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1-2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1 2.1"/></svg></span>
            <span>L<b>AM</b></span>
        </a>
        <nav>
            <a href="index.php">Loja</a>
            <a href="#produtos">Produtos</a>
            <a href="#vendas">Vendas</a>
            <a class="site-profile-link" href="configura.php" aria-label="Perfil de <?= h($dadosPerfil['nome']) ?>">
                <?php if ($dadosPerfil['foto'] !== ''): ?>
                    <img class="site-account-avatar" src="<?= h($dadosPerfil['foto']) ?>" alt="">
                <?php else: ?>
                    <span class="site-account-avatar" aria-hidden="true">👤</span>
                <?php endif; ?>
            </a>
            <button class="theme" id="tema" type="button" aria-label="Alternar tema claro/escuro">🌙</button>
            <a href="logout.php" class="cta">Terminar sessão</a>
        </nav>
    </div>
</header>

<main class="wrap empresa-main">
    <div class="empresa-title">
        <div>
            <h1>Painel da empresa</h1>
            <p>Gere o catálogo, acompanha as vendas e consulta as margens.</p>
        </div>
    </div>

    <?php if (!empty($erroPainel)): ?>
        <div class="empresa-alert erro" role="alert"><?= h($erroPainel) ?></div>
    <?php endif; ?>
    <?php if ($mensagem): ?>
        <div class="empresa-alert <?= ($mensagem[0] ?? '') === 'erro' ? 'erro' : '' ?>" role="<?= ($mensagem[0] ?? '') === 'erro' ? 'alert' : 'status' ?>"><?= h($mensagem[1] ?? '') ?></div>
    <?php endif; ?>

    <?php if (isset($produtos)): ?>
    <section class="empresa-grid" aria-label="Resumo da empresa">
        <div class="empresa-card"><span>Receita registada sem IVA</span><strong><?= number_format($receita, 2, ',', ' ') ?> €</strong><small>Vendas que registaste</small></div>
        <div class="empresa-card"><span>Lucro bruto registado</span><strong><?= number_format($lucroBruto, 2, ',', ' ') ?> €</strong><small>Receita menos custo das peças</small></div>
        <div class="empresa-card"><span>Margem potencial em stock</span><strong><?= number_format($margemStock, 2, ',', ' ') ?> €</strong><small>Ao preço atual, antes de despesas e impostos</small></div>
        <div class="empresa-card"><span>Ofertas / unidades</span><strong><?= count($produtos) ?> / <?= $stockTotal ?></strong><small><?= (int)($resumo['vendas'] ?? 0) ?> vendas registadas</small></div>
    </section>

    <div class="empresa-columns">
        <section class="empresa-box" id="produtos">
            <h2><?= $produtoEditar ? 'Editar oferta' : 'Publicar oferta' ?></h2>
            <form class="empresa-form" method="post" action="dashboard.php#produtos">
                <?= csrfCampo() ?>
                <input type="hidden" name="acao" value="guardar_produto">
                <input type="hidden" name="id" value="<?= h((string)($produtoEditar['id'] ?? '')) ?>">
                    <label class="wide">Produto do catálogo
                        <select name="produto_mestre_id" required <?= $produtoEditar ? 'disabled' : '' ?>>
                            <option value="">Seleciona uma peça</option>
                            <?php foreach ($produtosMestre as $produtoMestre): ?>
                                <option value="<?= (int)$produtoMestre['id'] ?>" <?= (int)($produtoEditar['produto_mestre_id'] ?? 0) === (int)$produtoMestre['id'] ? 'selected' : '' ?>>
                                    <?= h($produtoMestre['titulo'] . ' · ' . $produtoMestre['marca_peca'] . ' ' . $produtoMestre['ref_fabricante'] . ' · ' . $produtoMestre['categoria']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($produtoEditar): ?><input type="hidden" name="produto_mestre_id" value="<?= (int)$produtoEditar['produto_mestre_id'] ?>"><?php endif; ?>
                        <?php if (!$produtosMestre): ?><small class="empresa-small">O catálogo ainda não tem peças. Pede a um administrador para adicionar produtos mestre.</small><?php endif; ?>
                </label>
                    <label>Estado da peça
                        <select name="estado_peca" required>
                            <?php foreach (['NOVO' => 'Novo', 'USADO' => 'Usado', 'RECONDICIONADO' => 'Recondicionado'] as $valor => $rotulo): ?>
                                <option value="<?= h($valor) ?>" <?= ($produtoEditar['estado_peca'] ?? 'NOVO') === $valor ? 'selected' : '' ?>><?= h($rotulo) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Referência interna
                        <input name="referencia" maxlength="100" value="<?= h($produtoEditar['ref_interna_empresa'] ?? '') ?>">
                </label>
                <label>Stock disponível
                    <input type="number" name="stock" min="0" step="1" required value="<?= h((string)($produtoEditar['stock'] ?? '0')) ?>">
                </label>
                    <label>Preço sem IVA (€)
                        <input type="number" name="preco_sem_iva" min="0.01" step="0.01" required value="<?= h((string)($produtoEditar['preco_sem_iva'] ?? '')) ?>">
                </label>
                <label>Custo de compra (€)
                    <input type="number" name="custo" min="0" step="0.01" required value="<?= h((string)($produtoEditar['custo'] ?? '0.00')) ?>">
                </label>
                    <label>Taxa de IVA (%)
                        <input type="number" name="taxa_iva" min="0" max="100" step="0.01" required value="<?= h((string)($produtoEditar['taxa_iva'] ?? '23.00')) ?>">
                    </label>
                    <label>Regime de IVA
                        <select name="regime_iva" required>
                            <option value="NORMAL" <?= ($produtoEditar['regime_iva'] ?? 'NORMAL') === 'NORMAL' ? 'selected' : '' ?>>Normal</option>
                            <option value="MARGEM" <?= ($produtoEditar['regime_iva'] ?? '') === 'MARGEM' ? 'selected' : '' ?>>Margem</option>
                        </select>
                    </label>
                <label>Tipo de desconto
                    <select name="desconto_tipo">
                        <option value="" <?= empty($produtoEditar['desconto_tipo']) ? 'selected' : '' ?>>Sem desconto</option>
                            <option value="PCT" <?= ($produtoEditar['desconto_tipo'] ?? '') === 'PCT' ? 'selected' : '' ?>>Percentagem</option>
                            <option value="VAL" <?= ($produtoEditar['desconto_tipo'] ?? '') === 'VAL' ? 'selected' : '' ?>>Valor fixo (€)</option>
                    </select>
                </label>
                <label>Valor do desconto
                    <input type="number" name="desconto_valor" min="0" step="0.01" value="<?= h((string)($produtoEditar['desconto_valor'] ?? '0.00')) ?>">
                </label>
                    <label>Entrega mínima (dias)
                        <input type="number" name="prazo_entrega_min_dias" min="0" step="1" required value="<?= h((string)($produtoEditar['prazo_entrega_min_dias'] ?? '1')) ?>">
                    </label>
                    <label>Entrega máxima (dias)
                        <input type="number" name="prazo_entrega_max_dias" min="0" step="1" required value="<?= h((string)($produtoEditar['prazo_entrega_max_dias'] ?? '2')) ?>">
                    </label>
                    <label>Garantia (meses)
                        <input type="number" name="garantia_meses" min="0" step="1" required value="<?= h((string)($produtoEditar['garantia_meses'] ?? '12')) ?>">
                    </label>
                    <label><span>Publicação</span>
                        <span><input type="checkbox" name="ativa" value="1" <?= !isset($produtoEditar['ativa']) || (int)$produtoEditar['ativa'] === 1 ? 'checked' : '' ?>> Oferta ativa</span>
                    </label>
                <div class="empresa-actions wide">
                    <button class="btn btn-primary" type="submit" <?= !$produtoEditar && !$produtosMestre ? 'disabled' : '' ?>><?= $produtoEditar ? 'Guardar alterações' : 'Publicar oferta' ?></button>
                    <?php if ($produtoEditar): ?><a href="dashboard.php#produtos">Cancelar edição</a><?php endif; ?>
                </div>
            </form>

            <h2 style="margin-top:32px">As tuas ofertas</h2>
            <?php if (!$produtos): ?>
                <p class="empresa-empty">Ainda não publicaste ofertas.</p>
            <?php else: ?>
                <div class="empresa-table-wrap">
                    <table class="empresa-table">
                        <thead><tr><th>Peça / condição</th><th>Preço com IVA</th><th>Stock</th><th>Estado</th><th>Ações</th></tr></thead>
                        <tbody>
                        <?php foreach ($produtos as $produto): ?>
                            <tr>
                                <td><strong><?= h($produto['nome']) ?></strong><br><span class="empresa-small"><?= h($produto['referencia']) ?> · <?= h($produto['categoria']) ?> · <?= h($produto['estado_peca']) ?></span></td>
                                <td class="empresa-price">
                                    <?= number_format(empresaPrecoComIva($produto), 2, ',', ' ') ?> €
                                </td>
                                <td><?= (int)$produto['stock'] ?></td>
                                <td><?= (int)$produto['ativa'] === 1 ? 'Ativa' : 'Inativa' ?></td>
                                <td><div class="empresa-actions">
                                    <a href="dashboard.php?editar=<?= (int)$produto['id'] ?>#produtos">Editar</a>
                                    <?php if ((int)$produto['ativa'] === 1): ?>
                                        <form method="post" action="dashboard.php#produtos" onsubmit="return confirm('Desativar esta oferta?')">
                                            <?= csrfCampo() ?><input type="hidden" name="acao" value="apagar_produto"><input type="hidden" name="id" value="<?= (int)$produto['id'] ?>">
                                            <button class="btn btn-ghost" type="submit">Desativar</button>
                                        </form>
                                    <?php endif; ?>
                                </div></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <div>
            <section class="empresa-box" id="vendas">
                <h2>Registar venda</h2>
                <?php $ofertasVenda = array_values(array_filter($produtos, fn($oferta) => (int)$oferta['ativa'] === 1 && (int)$oferta['stock'] > 0)); ?>
                <?php if (!$ofertasVenda): ?>
                    <p class="empresa-empty">Precisas de uma oferta ativa com stock para registar uma venda.</p>
                <?php else: ?>
                    <form class="empresa-form" method="post" action="dashboard.php#vendas">
                        <?= csrfCampo() ?><input type="hidden" name="acao" value="registar_venda">
                        <label class="wide">Oferta
                            <select name="oferta_id" id="vendaProduto" required>
                                <?php foreach ($ofertasVenda as $produto): ?>
                                    <option value="<?= (int)$produto['id'] ?>" data-preco="<?= number_format(empresaPrecoComDesconto($produto), 2, '.', '') ?>">
                                        <?= h($produto['nome']) ?> · <?= (int)$produto['stock'] ?> em stock
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Quantidade
                            <input type="number" name="quantidade" min="1" step="1" value="1" required>
                        </label>
                        <label>Preço vendido por unidade sem IVA (€)
                            <input type="number" name="preco_venda" id="precoVenda" min="0" step="0.01" required>
                        </label>
                        <p class="empresa-small wide">Preço sugerido após desconto, sem IVA. Podes alterá-lo para registar o valor efetivamente vendido.</p>
                        <div class="empresa-actions wide"><button class="btn btn-primary" type="submit">Guardar venda</button></div>
                    </form>
                <?php endif; ?>
            </section>

            <section class="empresa-box">
                <h2>Vendas recentes</h2>
                <?php if (!$vendas): ?>
                    <p class="empresa-empty">Ainda não há vendas registadas.</p>
                <?php else: ?>
                    <div class="empresa-table-wrap">
                        <table class="empresa-table">
                            <thead><tr><th>Produto / data</th><th>Qtd.</th><th>Receita</th><th>Lucro bruto</th></tr></thead>
                            <tbody>
                            <?php foreach ($vendas as $venda): $lucroVenda = ((float)$venda['preco_unitario'] - (float)$venda['custo_unitario']) * (int)$venda['quantidade']; ?>
                                <tr>
                                    <td><?= h($venda['produto_nome']) ?><br><span class="empresa-small"><?= date('d/m/Y H:i', strtotime($venda['criado_em'])) ?></span></td>
                                    <td><?= (int)$venda['quantidade'] ?></td>
                                    <td><?= number_format((float)$venda['preco_unitario'] * (int)$venda['quantidade'], 2, ',', ' ') ?> €</td>
                                    <td><?= number_format($lucroVenda, 2, ',', ' ') ?> €</td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="empresa-small">Lucro bruto = preço de venda e custo da peça sem IVA, antes de despesas.</p>
                <?php endif; ?>
            </section>
        </div>
    </div>
    <?php endif; ?>
</main>
<script>
const produtoVenda = document.getElementById('vendaProduto');
const precoVenda = document.getElementById('precoVenda');
function atualizarPrecoVenda() {
    if (!produtoVenda || !precoVenda) return;
    const opcao = produtoVenda.options[produtoVenda.selectedIndex];
    if (opcao && !precoVenda.dataset.editado) precoVenda.value = opcao.dataset.preco || '';
}
if (produtoVenda) produtoVenda.addEventListener('change', function () {
    if (precoVenda) delete precoVenda.dataset.editado;
    atualizarPrecoVenda();
});
if (precoVenda) precoVenda.addEventListener('input', function () { precoVenda.dataset.editado = 'true'; });
atualizarPrecoVenda();
</script>
<script src="src/animations.js"></script>
</body>
</html>
