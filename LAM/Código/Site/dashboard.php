<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

exigirLogin('empresa');
require_once __DIR__ . '/includes/perfil.php';
$dadosPerfil = def_dados_menu();
require_once __DIR__ . '/includes/empresa.php';

const PAINEL_STOCK_BAIXO = 3;   // a partir daqui a oferta aparece como "stock baixo"
const PAINEL_POR_PAGINA  = 12;  // vendas por página na aba Finanças

$empresaId = (int)$_SESSION['user_id'];
$mensagem = $_SESSION['empresa_flash'] ?? null;
unset($_SESSION['empresa_flash']);
$abaAtual = null; // aba para onde voltar depois de uma ação

/* ------------------------------------------------------------------ */
/* Funções auxiliares                                                  */
/* ------------------------------------------------------------------ */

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

function empresaPainelEuro(float $v): string
{
    return number_format($v, 2, ',', ' ') . ' €';
}

/** Período escolhido na aba Finanças: 7, 30, 90 ou 365 dias. */
function empresaPainelPeriodo(): int
{
    $p = isset($_GET['periodo']) ? filter_var($_GET['periodo'], FILTER_VALIDATE_INT) : 30;
    return in_array($p, [7, 30, 90, 365], true) ? $p : 30;
}

/** Primeiro dia (Y-m-d) do período. Acima de 90 dias agrupa-se por mês (12 meses). */
function empresaPainelInicio(int $dias): string
{
    return $dias > 90
        ? date('Y-m-d', strtotime('first day of -11 months'))
        : date('Y-m-d', strtotime('-' . ($dias - 1) . ' days'));
}

function empresaPainelOfertaExiste(mysqli $conn, int $id, int $empresaId): bool
{
    $stmt = $conn->prepare('SELECT id FROM ofertas WHERE id = ? AND empresa_id = ? LIMIT 1');
    $stmt->bind_param('ii', $id, $empresaId);
    $stmt->execute();
    $existe = (bool)$stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $existe;
}

/** Série temporal, totais e top de produtos para um período. */
function empresaPainelResumo(mysqli $conn, int $empresaId, int $dias): array
{
    $mensal = $dias > 90;
    $fmt = $mensal ? '%Y-%m' : '%Y-%m-%d';
    $inicio = empresaPainelInicio($dias) . ' 00:00:00';

    $stmt = $conn->prepare(
        "SELECT DATE_FORMAT(criado_em, '$fmt') AS k,
                SUM(quantidade * preco_unitario) AS receita,
                SUM(quantidade * custo_unitario) AS custos,
                SUM(quantidade) AS unidades,
                COUNT(*) AS vendas
         FROM vendas_empresa
         WHERE empresa_id = ? AND criado_em >= ?
         GROUP BY k"
    );
    $stmt->bind_param('is', $empresaId, $inicio);
    $stmt->execute();
    $linhas = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $linhas[$r['k']] = $r;
    }
    $stmt->close();

    $serie = [];
    $tot = ['receita' => 0.0, 'custos' => 0.0, 'unidades' => 0, 'vendas' => 0];
    $n = $mensal ? 12 : $dias;
    for ($i = $n - 1; $i >= 0; $i--) {
        if ($mensal) {
            $t = strtotime($i === 0 ? 'first day of this month' : "first day of -$i months");
            $k = date('Y-m', $t);
            $rotulo = date('m/Y', $t);
        } else {
            $t = strtotime("-$i days");
            $k = date('Y-m-d', $t);
            $rotulo = date('d/m', $t);
        }
        $r = $linhas[$k] ?? null;
        $rec = $r ? (float)$r['receita'] : 0.0;
        $cus = $r ? (float)$r['custos'] : 0.0;
        $serie[] = ['l' => $rotulo, 'r' => round($rec, 2), 'c' => round($cus, 2)];
        $tot['receita'] += $rec;
        $tot['custos'] += $cus;
        $tot['unidades'] += $r ? (int)$r['unidades'] : 0;
        $tot['vendas'] += $r ? (int)$r['vendas'] : 0;
    }

    $stmt = $conn->prepare(
        'SELECT produto_nome, SUM(quantidade) AS unidades,
                SUM(quantidade * preco_unitario) AS receita,
                SUM(quantidade * (preco_unitario - custo_unitario)) AS lucro
         FROM vendas_empresa
         WHERE empresa_id = ? AND criado_em >= ?
         GROUP BY produto_nome
         ORDER BY lucro DESC
         LIMIT 5'
    );
    $stmt->bind_param('is', $empresaId, $inicio);
    $stmt->execute();
    $top = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return ['serie' => $serie, 'tot' => $tot, 'top' => $top, 'inicio' => $inicio];
}

/** Receita e custos entre duas datas (para comparar com o período anterior). */
function empresaPainelTotais(mysqli $conn, int $empresaId, string $de, string $ate): array
{
    $stmt = $conn->prepare(
        'SELECT COALESCE(SUM(quantidade * preco_unitario), 0) AS receita,
                COALESCE(SUM(quantidade * custo_unitario), 0) AS custos
         FROM vendas_empresa
         WHERE empresa_id = ? AND criado_em >= ? AND criado_em < ?'
    );
    $stmt->bind_param('iss', $empresaId, $de, $ate);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ['receita' => (float)$r['receita'], 'custos' => (float)$r['custos']];
}

function empresaPainelTendencia(float $atual, float $anterior): string
{
    if ($anterior <= 0) {
        return '';
    }
    $p = ($atual - $anterior) / $anterior * 100;
    return '<span class="empresa-trend ' . ($p >= 0 ? 'up' : 'down') . '">'
        . ($p >= 0 ? '▲ +' : '▼ ') . number_format($p, 1, ',', ' ') . '% vs. 30 dias anteriores</span>';
}

function empresaPainelCsv($valor): string
{
    $s = (string)$valor;
    // Evita injeção de fórmulas ao abrir no Excel
    return ($s !== '' && strpbrk($s[0], '=+-@') !== false) ? "'" . $s : $s;
}

/* ------------------------------------------------------------------ */
/* Lógica                                                              */
/* ------------------------------------------------------------------ */

$periodo = empresaPainelPeriodo();

try {
    empresaGarantirVerificacao($conn);
    if (!empresaVerificada($conn, $empresaId) && !eAdmin()) {
        http_response_code(403);
        exit('A conta da empresa ainda não foi verificada por um administrador.');
    }

    /* Exportação das vendas do período em CSV (abre bem no Excel português) */
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['exportar'] ?? '') === 'vendas') {
        $inicioExp = empresaPainelInicio($periodo) . ' 00:00:00';
        $stmt = $conn->prepare(
            'SELECT criado_em, produto_nome, quantidade, preco_unitario, custo_unitario
             FROM vendas_empresa WHERE empresa_id = ? AND criado_em >= ?
             ORDER BY criado_em DESC, id DESC'
        );
        $stmt->bind_param('is', $empresaId, $inicioExp);
        $stmt->execute();
        $res = $stmt->get_result();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="vendas-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Data', 'Produto', 'Quantidade', 'Preço unit. s/IVA', 'Custo unit. s/IVA', 'Receita', 'Lucro bruto'], ';', '"', '');
        while ($v = $res->fetch_assoc()) {
            $q = (int)$v['quantidade'];
            $pu = (float)$v['preco_unitario'];
            $cu = (float)$v['custo_unitario'];
            fputcsv($out, [
                date('d/m/Y H:i', strtotime($v['criado_em'])),
                empresaPainelCsv($v['produto_nome']),
                $q,
                number_format($pu, 2, ',', ''),
                number_format($cu, 2, ',', ''),
                number_format($pu * $q, 2, ',', ''),
                number_format(($pu - $cu) * $q, 2, ',', ''),
            ], ';', '"', '');
        }
        fclose($out);
        $stmt->close();
        exit;
    }

    $produtosMestre = $conn->query(
        'SELECT pm.id, pm.titulo, pm.marca_peca, pm.ref_fabricante, c.nome AS categoria
         FROM produtos_mestre pm
         INNER JOIN categorias c ON c.id = pm.categoria_id
         ORDER BY pm.titulo'
    )->fetch_all(MYSQLI_ASSOC);

    $categorias = $conn->query('SELECT id, nome FROM categorias ORDER BY nome')->fetch_all(MYSQLI_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf']) || !is_string($_POST['csrf']) || !csrfValido()) {
            throw new InvalidArgumentException('A sessão expirou. Atualiza a página e tenta novamente.');
        }

        $acao = is_string($_POST['acao'] ?? null) ? $_POST['acao'] : '';
        $abaAtual = [
            'criar_produto'   => 'criar',
            'guardar_produto' => 'produtos',
            'apagar_produto'  => 'produtos',
            'reativar_produto' => 'produtos',
            'ajustar_stock'   => 'produtos',
            'registar_venda'  => 'financas',
            'anular_venda'    => 'financas',
        ][$acao] ?? 'visao';

        if ($acao === 'criar_produto') {
            $titulo = trim(is_scalar($_POST['titulo'] ?? null) ? (string)$_POST['titulo'] : '');
            $marca = trim(is_scalar($_POST['marca_peca'] ?? null) ? (string)$_POST['marca_peca'] : '');
            $refFab = trim(is_scalar($_POST['ref_fabricante'] ?? null) ? (string)$_POST['ref_fabricante'] : '');
            $categoriaId = empresaPainelInteiro($_POST['categoria_id'] ?? '');

            if ($titulo === '' || mb_strlen($titulo) > 200
                || $marca === '' || mb_strlen($marca) > 100
                || $refFab === '' || mb_strlen($refFab) > 100) {
                throw new InvalidArgumentException('Preenche o título (até 200), a marca e a referência do fabricante (até 100 caracteres).');
            }
            if (!$categoriaId) {
                throw new InvalidArgumentException('Seleciona uma categoria.');
            }

            $stmt = $conn->prepare('SELECT id FROM categorias WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $categoriaId);
            $stmt->execute();
            $catExiste = (bool)$stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$catExiste) {
                throw new InvalidArgumentException('A categoria selecionada não existe.');
            }

            $stmt = $conn->prepare('SELECT id FROM produtos_mestre WHERE LOWER(marca_peca) = LOWER(?) AND LOWER(ref_fabricante) = LOWER(?) LIMIT 1');
            $stmt->bind_param('ss', $marca, $refFab);
            $stmt->execute();
            $duplicado = (bool)$stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($duplicado) {
                throw new InvalidArgumentException('Já existe uma peça com essa marca e referência. Usa-a na aba "Ofertas".');
            }

            $stmt = $conn->prepare('INSERT INTO produtos_mestre (titulo, marca_peca, ref_fabricante, categoria_id) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('sssi', $titulo, $marca, $refFab, $categoriaId);
            $stmt->execute();
            $stmt->close();

            empresaPainelFlash('ok', 'Produto criado no catálogo. Já o podes publicar como oferta.');
            empresaPainelRedirecionar('dashboard.php#produtos');
        } elseif ($acao === 'guardar_produto') {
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
                if (!empresaPainelOfertaExiste($conn, $id, $empresaId)) {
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
            empresaPainelRedirecionar('dashboard.php#produtos');
        } elseif ($acao === 'apagar_produto') {
            $id = empresaPainelInteiro($_POST['id'] ?? '');
            if (!$id || !empresaPainelOfertaExiste($conn, $id, $empresaId)) {
                throw new InvalidArgumentException('A oferta não existe ou não pertence à tua empresa.');
            }
            $stmt = $conn->prepare('UPDATE ofertas SET ativa = 0 WHERE id = ? AND empresa_id = ?');
            $stmt->bind_param('ii', $id, $empresaId);
            $stmt->execute();
            $stmt->close();
            empresaPainelFlash('ok', 'Oferta desativada.');
            empresaPainelRedirecionar('dashboard.php#produtos');
        } elseif ($acao === 'reativar_produto') {
            $id = empresaPainelInteiro($_POST['id'] ?? '');
            if (!$id || !empresaPainelOfertaExiste($conn, $id, $empresaId)) {
                throw new InvalidArgumentException('A oferta não existe ou não pertence à tua empresa.');
            }
            $stmt = $conn->prepare('UPDATE ofertas SET ativa = 1 WHERE id = ? AND empresa_id = ?');
            $stmt->bind_param('ii', $id, $empresaId);
            $stmt->execute();
            $stmt->close();
            empresaPainelFlash('ok', 'Oferta reativada.');
            empresaPainelRedirecionar('dashboard.php#produtos');
        } elseif ($acao === 'ajustar_stock') {
            $id = empresaPainelInteiro($_POST['id'] ?? '');
            $novoStock = empresaPainelInteiro($_POST['stock'] ?? '');
            if (!$id || $novoStock === false || $novoStock < 0 || $novoStock > 1000000) {
                throw new InvalidArgumentException('Indica um stock válido (número inteiro, 0 ou mais).');
            }
            if (!empresaPainelOfertaExiste($conn, $id, $empresaId)) {
                throw new InvalidArgumentException('A oferta não existe ou não pertence à tua empresa.');
            }
            $stmt = $conn->prepare('UPDATE ofertas SET quantidade_stock = ? WHERE id = ? AND empresa_id = ?');
            $stmt->bind_param('iii', $novoStock, $id, $empresaId);
            $stmt->execute();
            $stmt->close();
            empresaPainelFlash('ok', 'Stock atualizado.');
            empresaPainelRedirecionar('dashboard.php#produtos');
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
            empresaPainelRedirecionar('dashboard.php#financas');
        } elseif ($acao === 'anular_venda') {
            $idVenda = empresaPainelInteiro($_POST['id'] ?? '');
            if (!$idVenda) {
                throw new InvalidArgumentException('Venda inválida.');
            }

            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare('SELECT oferta_id, quantidade FROM vendas_empresa WHERE id = ? AND empresa_id = ? FOR UPDATE');
                $stmt->bind_param('ii', $idVenda, $empresaId);
                $stmt->execute();
                $venda = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$venda) {
                    throw new InvalidArgumentException('A venda não existe ou não pertence à tua empresa.');
                }

                if ($venda['oferta_id'] !== null) {
                    $ofertaVenda = (int)$venda['oferta_id'];
                    $qtdVenda = (int)$venda['quantidade'];
                    $stmt = $conn->prepare('UPDATE ofertas SET quantidade_stock = quantidade_stock + ? WHERE id = ? AND empresa_id = ?');
                    $stmt->bind_param('iii', $qtdVenda, $ofertaVenda, $empresaId);
                    $stmt->execute();
                    $stmt->close();
                }

                $stmt = $conn->prepare('DELETE FROM vendas_empresa WHERE id = ? AND empresa_id = ?');
                $stmt->bind_param('ii', $idVenda, $empresaId);
                $stmt->execute();
                $stmt->close();
                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                throw $e;
            }

            empresaPainelFlash('ok', 'Venda anulada e stock reposto.');
            empresaPainelRedirecionar('dashboard.php#financas');
        } else {
            throw new InvalidArgumentException('Ação não reconhecida.');
        }
    }

    /* Ofertas da empresa */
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

    /* Totais desde sempre */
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

    /* Visão geral: últimos 30 dias e comparação com os 30 anteriores */
    $resumo30 = empresaPainelResumo($conn, $empresaId, 30);
    $inicio30 = empresaPainelInicio(30);
    $anterior30 = empresaPainelTotais(
        $conn, $empresaId,
        date('Y-m-d', strtotime($inicio30 . ' -30 days')) . ' 00:00:00',
        $inicio30 . ' 00:00:00'
    );

    /* Finanças: período escolhido */
    $resumoPer = $periodo === 30 ? $resumo30 : empresaPainelResumo($conn, $empresaId, $periodo);

    $totalVendasPer = (int)$resumoPer['tot']['vendas'];
    $totalPaginas = max(1, (int)ceil($totalVendasPer / PAINEL_POR_PAGINA));
    $pagina = isset($_GET['pagina']) ? (int)filter_var($_GET['pagina'], FILTER_VALIDATE_INT) : 1;
    $pagina = min(max(1, $pagina), $totalPaginas);
    $offset = ($pagina - 1) * PAINEL_POR_PAGINA;
    $limite = PAINEL_POR_PAGINA;

    $stmt = $conn->prepare(
        'SELECT id, produto_nome, quantidade, preco_unitario, custo_unitario, criado_em
         FROM vendas_empresa WHERE empresa_id = ? AND criado_em >= ?
         ORDER BY criado_em DESC, id DESC LIMIT ? OFFSET ?'
    );
    $stmt->bind_param('isii', $empresaId, $resumoPer['inicio'], $limite, $offset);
    $stmt->execute();
    $vendas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $conn->prepare(
        'SELECT produto_nome, quantidade, preco_unitario, custo_unitario, criado_em
         FROM vendas_empresa WHERE empresa_id = ? ORDER BY criado_em DESC, id DESC LIMIT 5'
    );
    $stmt->bind_param('i', $empresaId);
    $stmt->execute();
    $vendasRecentes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (InvalidArgumentException $e) {
    empresaPainelFlash('erro', $e->getMessage());
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        empresaPainelRedirecionar('dashboard.php' . ($abaAtual ? '#' . $abaAtual : ''));
    }
    $erroPainel = $e->getMessage();
} catch (mysqli_sql_exception $e) {
    error_log('Painel da empresa: ' . $e->getMessage());
    http_response_code(500);
    $erroPainel = APP_DEBUG ? 'Erro de base de dados: ' . $e->getMessage() : 'Não foi possível carregar o painel neste momento.';
}

/* Indicadores de stock */
$margemStock = 0.0;
$valorStockCusto = 0.0;
$stockTotal = 0;
$ofertasAtivas = 0;
$esgotadas = 0;
$stockBaixo = 0;
$alertas = [];
if (isset($produtos)) {
    foreach ($produtos as $of) {
        $stk = (int)$of['stock'];
        $stockTotal += $stk;
        $margemStock += (empresaPrecoComDesconto($of) - (float)$of['custo']) * $stk;
        $valorStockCusto += (float)$of['custo'] * $stk;
        if ((int)$of['ativa'] === 1) {
            $ofertasAtivas++;
            if ($stk <= 0) {
                $esgotadas++;
                $alertas[] = $of;
            } elseif ($stk <= PAINEL_STOCK_BAIXO) {
                $stockBaixo++;
                $alertas[] = $of;
            }
        }
    }
    usort($alertas, fn($a, $b) => (int)$a['stock'] <=> (int)$b['stock']);
    $alertas = array_slice($alertas, 0, 6);
}

$receita30 = (float)($resumo30['tot']['receita'] ?? 0);
$custos30 = (float)($resumo30['tot']['custos'] ?? 0);
$lucro30 = $receita30 - $custos30;
$margemPct30 = $receita30 > 0 ? $lucro30 / $receita30 * 100 : 0;

$receitaPer = (float)($resumoPer['tot']['receita'] ?? 0);
$custosPer = (float)($resumoPer['tot']['custos'] ?? 0);
$lucroPer = $receitaPer - $custosPer;
$margemPctPer = $receitaPer > 0 ? $lucroPer / $receitaPer * 100 : 0;
$ticketMedio = ($resumoPer['tot']['vendas'] ?? 0) > 0 ? $receitaPer / $resumoPer['tot']['vendas'] : 0;

$receitaTotal = (float)($resumo['receita'] ?? 0);
$lucroTotal = $receitaTotal - (float)($resumo['custos'] ?? 0);

$produtoEditar = null;
if (isset($produtos) && isset($_GET['editar']) && filter_var($_GET['editar'], FILTER_VALIDATE_INT)) {
    foreach ($produtos as $of) {
        if ((int)$of['id'] === (int)$_GET['editar']) {
            $produtoEditar = $of;
            break;
        }
    }
}

$nomePeriodo = [7 => '7 dias', 30 => '30 dias', 90 => '90 dias', 365 => '12 meses'][$periodo];
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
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
    <noscript><style>.empresa-panel{display:block!important}</style></noscript>
    <style>
        .empresa-main{--ok:#2e9e6b;--warn:#e0a100;padding:42px 0 80px}
        .empresa-title{display:flex;justify-content:space-between;align-items:end;gap:20px;margin-bottom:22px}
        .empresa-title h1{margin:0;font-size:clamp(2rem,4vw,3rem)}
        .empresa-title p{margin:6px 0 0;color:var(--muted)}

        /* Abas */
        .empresa-tabs{display:flex;gap:8px;margin-bottom:26px;border-bottom:2px solid var(--edge);overflow-x:auto;scrollbar-width:none}
        .empresa-tabs::-webkit-scrollbar{display:none}
        .empresa-tab{padding:11px 18px;border:2px solid var(--edge);border-bottom:0;border-radius:var(--r) var(--r) 0 0;background:var(--card);color:var(--txt);font-weight:700;text-decoration:none;position:relative;top:2px;white-space:nowrap}
        .empresa-tab:hover{background:var(--bg)}
        .empresa-tab.ativo{background:var(--brand);color:#fff}
        .empresa-tab .n{display:inline-block;margin-left:6px;padding:1px 7px;border-radius:99px;background:rgba(127,127,127,.25);font-size:.75rem}
        .empresa-panel{display:none}
        .empresa-panel.ativo{display:block}

        /* Cartões e caixas */
        .empresa-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:22px}
        .empresa-card,.empresa-box{background:var(--card);border:2px solid var(--edge);border-radius:var(--r);box-shadow:4px 4px 0 var(--edge);padding:20px}
        .empresa-card span{display:block;color:var(--muted);font-size:.88rem;font-weight:700}
        .empresa-card strong{display:block;margin:8px 0;font-size:clamp(1.3rem,2.2vw,1.9rem);line-height:1.15}
        .empresa-card small{color:var(--muted);display:block}
        .empresa-card.destaque{border-color:var(--brand)}
        .empresa-card.aviso strong{color:var(--warn)}
        .empresa-card.perigo strong{color:var(--esgotado)}
        .empresa-trend{display:block;margin-top:4px;font-size:.78rem;font-weight:700}
        .empresa-trend.up{color:var(--ok)}
        .empresa-trend.down{color:var(--esgotado)}
        .empresa-columns{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:22px;align-items:start}
        .empresa-columns.assimetrico{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}
        .empresa-box{margin-bottom:22px}
        .empresa-box h2{margin:0 0 16px;font-size:1.3rem;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
        .empresa-box h2 small{font-size:.8rem;font-weight:600;color:var(--muted)}
        .empresa-narrow{max-width:820px}

        /* Formulários */
        .empresa-form{display:grid;grid-template-columns:1fr 1fr;gap:13px}
        .empresa-form label{display:grid;gap:6px;font-size:.9rem;font-weight:700}
        .empresa-form input,.empresa-form select{width:100%;padding:11px;border:1px solid var(--line);border-radius:6px;background:var(--bg);color:var(--txt);font:inherit}
        .empresa-form input:focus,.empresa-form select:focus,.empresa-tools input:focus,.empresa-tools select:focus{outline:2px solid var(--brand);outline-offset:1px}
        .empresa-form input[type=checkbox]{width:auto}
        .empresa-form .wide{grid-column:1/-1}
        .empresa-form fieldset{grid-column:1/-1;border:1px dashed var(--line);border-radius:var(--r);padding:14px;margin:0;display:grid;grid-template-columns:1fr 1fr;gap:13px}
        .empresa-form legend{padding:0 8px;font-weight:800;font-size:.85rem;color:var(--muted);text-transform:uppercase}
        .empresa-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
        .empresa-actions form{margin:0}
        .empresa-small{font-size:.82rem;color:var(--muted)}
        .empresa-hint{grid-column:1/-1;padding:10px 12px;border:1px solid var(--warn);border-radius:6px;font-size:.86rem;display:none}

        /* Pré-visualização de preço */
        .empresa-preview{grid-column:1/-1;display:grid;grid-template-columns:repeat(4,1fr);gap:10px;padding:14px;border-radius:var(--r);background:var(--bg);border:1px solid var(--line)}
        .empresa-preview div span{display:block;font-size:.75rem;color:var(--muted);font-weight:700;text-transform:uppercase}
        .empresa-preview div strong{font-size:1.1rem}
        .empresa-preview .neg{color:var(--esgotado)}
        .empresa-preview .pos{color:var(--ok)}

        /* Tabelas */
        .empresa-table-wrap{overflow-x:auto}
        .empresa-table{width:100%;border-collapse:collapse;font-size:.92rem}
        .empresa-table th,.empresa-table td{text-align:left;padding:11px 9px;border-bottom:1px solid var(--line);vertical-align:middle}
        .empresa-table th{color:var(--muted);font-size:.78rem;text-transform:uppercase;white-space:nowrap}
        .empresa-table tr[hidden]{display:none}
        .empresa-table .num{text-align:right;white-space:nowrap}
        .empresa-stock{display:flex;gap:4px;align-items:center;margin:0}
        .empresa-stock input{width:70px;padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg);color:var(--txt);font:inherit}
        .empresa-badge{display:inline-block;padding:2px 9px;border-radius:99px;font-size:.74rem;font-weight:800;border:1px solid currentColor;white-space:nowrap}
        .empresa-badge.ok{color:var(--ok)}
        .empresa-badge.baixo{color:var(--warn)}
        .empresa-badge.esgotado{color:var(--esgotado)}
        .empresa-badge.off{color:var(--muted)}

        /* Ferramentas (pesquisa, filtros) */
        .empresa-tools{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
        .empresa-tools input,.empresa-tools select{padding:10px;border:1px solid var(--line);border-radius:6px;background:var(--bg);color:var(--txt);font:inherit}
        .empresa-tools input[type=search]{flex:1;min-width:180px}
        .empresa-pills{display:flex;gap:6px;flex-wrap:wrap}
        .empresa-pill{padding:7px 14px;border:2px solid var(--edge);border-radius:99px;text-decoration:none;color:var(--txt);font-weight:700;font-size:.85rem;background:var(--card)}
        .empresa-pill.ativo{background:var(--brand);color:#fff}

        /* Gráfico */
        .empresa-chart{width:100%}
        .empresa-chart svg{width:100%;height:auto;display:block}
        .empresa-chart .grid{stroke:var(--line);stroke-width:1}
        .empresa-chart .eixo{fill:var(--muted);font-size:11px}
        .empresa-chart .bar-r{fill:var(--brand)}
        .empresa-chart .bar-l{fill:var(--ok)}
        .empresa-chart .hit{fill:transparent}
        .empresa-chart .hit:hover{fill:rgba(127,127,127,.12)}
        .empresa-legenda{display:flex;gap:16px;font-size:.82rem;color:var(--muted);margin-top:8px}
        .empresa-legenda i{display:inline-block;width:11px;height:11px;border-radius:3px;margin-right:6px;vertical-align:-1px}

        /* Listas */
        .empresa-lista{list-style:none;margin:0;padding:0}
        .empresa-lista li{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--line)}
        .empresa-lista li:last-child{border-bottom:0}
        .empresa-catalogo{max-height:340px;overflow:auto}
        .empresa-catalogo li[hidden]{display:none}
        .empresa-steps{counter-reset:s;list-style:none;margin:0;padding:0;display:grid;gap:10px}
        .empresa-steps li{counter-increment:s;display:flex;gap:12px;align-items:center;padding:12px;border:1px solid var(--line);border-radius:var(--r)}
        .empresa-steps li::before{content:counter(s);display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:var(--brand);color:#fff;font-weight:800;flex:none}
        .empresa-steps li.feito{opacity:.55;text-decoration:line-through}
        .empresa-steps li.feito::before{content:"✓";background:var(--ok)}
        .empresa-paginas{display:flex;gap:6px;flex-wrap:wrap;margin-top:14px;align-items:center}

        .empresa-empty{padding:16px 0;color:var(--muted)}
        .empresa-alert{padding:13px 16px;border:2px solid var(--brand);border-radius:var(--r);margin-bottom:22px}
        .empresa-alert.erro{border-color:var(--esgotado)}

        /* Notificação (toast) */
        .empresa-toast{position:fixed;top:84px;right:18px;z-index:50;max-width:360px;padding:14px 40px 14px 16px;background:var(--card);border:2px solid var(--ok);border-radius:var(--r);box-shadow:4px 4px 0 var(--edge);animation:toastIn .25s ease}
        .empresa-toast.erro{border-color:var(--esgotado)}
        .empresa-toast button{position:absolute;top:6px;right:8px;background:none;border:0;color:var(--txt);font-size:1.2rem;cursor:pointer}
        @keyframes toastIn{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}

        @media(max-width:1000px){.empresa-columns,.empresa-columns.assimetrico{grid-template-columns:1fr}}
        @media(max-width:900px){.empresa-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.empresa-preview{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:560px){.empresa-title{align-items:start;flex-direction:column}.empresa-grid{gap:10px}.empresa-card{padding:14px}.empresa-form,.empresa-form fieldset{grid-template-columns:1fr}.empresa-form .wide{grid-column:auto}.empresa-tab{padding:10px 12px;font-size:.85rem}.empresa-toast{left:12px;right:12px;max-width:none}}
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
            <a href="#visao">Visão geral</a>
            <a href="#produtos">Ofertas</a>
            <a href="#financas">Finanças</a>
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
            <p>Cria produtos, gere as ofertas e acompanha custos e ganhos.</p>
        </div>
    </div>

    <?php if (!empty($erroPainel)): ?>
        <div class="empresa-alert erro" role="alert"><?= h($erroPainel) ?></div>
    <?php endif; ?>
    <?php if ($mensagem): ?>
        <div class="empresa-toast <?= ($mensagem[0] ?? '') === 'erro' ? 'erro' : '' ?>" id="toast" role="<?= ($mensagem[0] ?? '') === 'erro' ? 'alert' : 'status' ?>">
            <?= h($mensagem[1] ?? '') ?>
            <button type="button" aria-label="Fechar" onclick="this.parentNode.remove()">×</button>
        </div>
    <?php endif; ?>

    <?php if (isset($produtos)): ?>

    <nav class="empresa-tabs" role="tablist" aria-label="Secções do painel">
        <a class="empresa-tab" href="#visao" data-aba="visao" role="tab">Visão geral</a>
        <a class="empresa-tab" href="#criar" data-aba="criar" role="tab">Criar produto</a>
        <a class="empresa-tab" href="#produtos" data-aba="produtos" role="tab">Ofertas<span class="n"><?= count($produtos) ?></span></a>
        <a class="empresa-tab" href="#financas" data-aba="financas" role="tab">Finanças</a>
    </nav>

    <!-- ============ ABA: VISÃO GERAL ============ -->
    <section class="empresa-panel" id="aba-visao" role="tabpanel">
        <?php
            $temCatalogo = count($produtosMestre) > 0;
            $temOfertas = count($produtos) > 0;
            $temVendas = (int)($resumo['vendas'] ?? 0) > 0;
        ?>
        <?php if (!$temOfertas || !$temVendas): ?>
        <div class="empresa-box">
            <h2>Primeiros passos</h2>
            <ol class="empresa-steps">
                <li class="<?= $temCatalogo ? 'feito' : '' ?>"><span>Garante que a peça existe no catálogo. <a href="#criar">Criar produto</a></span></li>
                <li class="<?= $temOfertas ? 'feito' : '' ?>"><span>Publica a tua oferta com preço e stock. <a href="#produtos">Ir para Ofertas</a></span></li>
                <li class="<?= $temVendas ? 'feito' : '' ?>"><span>Regista a tua primeira venda. <a href="#financas">Ir para Finanças</a></span></li>
            </ol>
        </div>
        <?php endif; ?>

        <div class="empresa-grid" aria-label="Resumo dos últimos 30 dias">
            <div class="empresa-card destaque"><span>Receita (30 dias)</span><strong><?= empresaPainelEuro($receita30) ?></strong><small>Sem IVA</small><?= empresaPainelTendencia($receita30, $anterior30['receita']) ?></div>
            <div class="empresa-card"><span>Lucro bruto (30 dias)</span><strong><?= empresaPainelEuro($lucro30) ?></strong><small>Margem média <?= number_format($margemPct30, 1, ',', ' ') ?>%</small><?= empresaPainelTendencia($lucro30, $anterior30['receita'] - $anterior30['custos']) ?></div>
            <div class="empresa-card"><span>Vendas / unidades (30 dias)</span><strong><?= (int)$resumo30['tot']['vendas'] ?> / <?= (int)$resumo30['tot']['unidades'] ?></strong><small><?= (int)($resumo['vendas'] ?? 0) ?> vendas desde o início</small></div>
            <div class="empresa-card"><span>Ofertas ativas</span><strong><?= $ofertasAtivas ?> <small style="display:inline">de <?= count($produtos) ?></small></strong><small><?= $stockTotal ?> unidades em stock</small></div>
        </div>
        <div class="empresa-grid">
            <div class="empresa-card <?= $esgotadas > 0 ? 'perigo' : '' ?>"><span>Ofertas esgotadas</span><strong><?= $esgotadas ?></strong><small>Ativas sem stock</small></div>
            <div class="empresa-card <?= $stockBaixo > 0 ? 'aviso' : '' ?>"><span>Stock baixo</span><strong><?= $stockBaixo ?></strong><small>Até <?= PAINEL_STOCK_BAIXO ?> unidades</small></div>
            <div class="empresa-card"><span>Valor do stock (custo)</span><strong><?= empresaPainelEuro($valorStockCusto) ?></strong><small>Capital parado em stock</small></div>
            <div class="empresa-card"><span>Margem potencial em stock</span><strong><?= empresaPainelEuro($margemStock) ?></strong><small>Ao preço atual, antes de despesas</small></div>
        </div>

        <div class="empresa-columns assimetrico">
            <section class="empresa-box">
                <h2>Receita e lucro <small>últimos 30 dias</small></h2>
                <div class="empresa-chart" id="graficoVisao"></div>
                <div class="empresa-legenda"><span><i style="background:var(--brand)"></i>Receita</span><span><i style="background:var(--ok)"></i>Lucro bruto</span></div>
            </section>
            <section class="empresa-box">
                <h2>Precisam de atenção</h2>
                <?php if (!$alertas): ?>
                    <p class="empresa-empty">Tudo em ordem: nenhuma oferta ativa com stock baixo.</p>
                <?php else: ?>
                    <ul class="empresa-lista">
                        <?php foreach ($alertas as $of): $sk = (int)$of['stock']; ?>
                            <li>
                                <span><strong><?= h($of['nome']) ?></strong><br><span class="empresa-small"><?= h($of['referencia']) ?></span></span>
                                <span><span class="empresa-badge <?= $sk <= 0 ? 'esgotado' : 'baixo' ?>"><?= $sk <= 0 ? 'Esgotada' : $sk . ' un.' ?></span>
                                    <a href="dashboard.php?editar=<?= (int)$of['id'] ?>#produtos">Repor</a></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <div class="empresa-columns">
            <section class="empresa-box">
                <h2>Mais rentáveis <small>30 dias</small></h2>
                <?php if (!$resumo30['top']): ?>
                    <p class="empresa-empty">Ainda não há vendas nos últimos 30 dias.</p>
                <?php else: ?>
                    <div class="empresa-table-wrap"><table class="empresa-table">
                        <thead><tr><th>Produto</th><th class="num">Un.</th><th class="num">Receita</th><th class="num">Lucro</th></tr></thead>
                        <tbody>
                        <?php foreach ($resumo30['top'] as $t): ?>
                            <tr><td><?= h($t['produto_nome']) ?></td><td class="num"><?= (int)$t['unidades'] ?></td><td class="num"><?= empresaPainelEuro((float)$t['receita']) ?></td><td class="num"><?= empresaPainelEuro((float)$t['lucro']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </section>
            <section class="empresa-box">
                <h2>Últimas vendas <a class="empresa-small" href="#financas">ver todas</a></h2>
                <?php if (!$vendasRecentes): ?>
                    <p class="empresa-empty">Ainda não há vendas registadas.</p>
                <?php else: ?>
                    <ul class="empresa-lista">
                        <?php foreach ($vendasRecentes as $v): ?>
                            <li>
                                <span><?= h($v['produto_nome']) ?><br><span class="empresa-small"><?= date('d/m/Y H:i', strtotime($v['criado_em'])) ?> · <?= (int)$v['quantidade'] ?> un.</span></span>
                                <strong><?= empresaPainelEuro((float)$v['preco_unitario'] * (int)$v['quantidade']) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </section>

    <!-- ============ ABA: CRIAR PRODUTO ============ -->
    <section class="empresa-panel" id="aba-criar" role="tabpanel">
        <div class="empresa-columns">
            <div class="empresa-box">
                <h2>Criar produto no catálogo</h2>
                <p class="empresa-small" style="margin-top:-6px;margin-bottom:16px">Só precisas disto quando a peça ainda não existe. Antes de criar, confirma na lista ao lado. Depois de criada, publica a tua oferta na aba "Ofertas".</p>
                <form class="empresa-form" id="criarForm" method="post" action="dashboard.php#criar" autocomplete="off">
                    <?= csrfCampo() ?>
                    <input type="hidden" name="acao" value="criar_produto">
                    <label class="wide">Título da peça
                        <input name="titulo" maxlength="200" required placeholder="Ex.: Pastilhas de travão dianteiras">
                    </label>
                    <label>Marca da peça
                        <input name="marca_peca" id="cMarca" maxlength="100" required placeholder="Ex.: Bosch">
                    </label>
                    <label>Referência do fabricante
                        <input name="ref_fabricante" id="cRef" maxlength="100" required placeholder="Ex.: 0 986 494 123">
                    </label>
                    <div class="empresa-hint" id="cAviso" role="status"></div>
                    <label class="wide">Categoria
                        <select name="categoria_id" required>
                            <option value="">Seleciona uma categoria</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>"><?= h($cat['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div class="empresa-actions wide">
                        <button class="btn btn-primary" type="submit" <?= !$categorias ? 'disabled' : '' ?>>Criar produto</button>
                        <?php if (!$categorias): ?><span class="empresa-small">Ainda não há categorias. Pede a um administrador para as criar.</span><?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="empresa-box">
                <h2>Catálogo existente <small><?= count($produtosMestre) ?> peças</small></h2>
                <div class="empresa-tools"><input type="search" id="catBusca" placeholder="Pesquisar por título, marca ou referência…" aria-label="Pesquisar no catálogo"></div>
                <?php if (!$produtosMestre): ?>
                    <p class="empresa-empty">O catálogo ainda está vazio.</p>
                <?php else: ?>
                    <ul class="empresa-lista empresa-catalogo" id="catLista">
                        <?php foreach ($produtosMestre as $pm): ?>
                            <li data-busca="<?= h($pm['titulo'] . ' ' . $pm['marca_peca'] . ' ' . $pm['ref_fabricante'] . ' ' . $pm['categoria']) ?>"
                                data-marca="<?= h(mb_strtolower($pm['marca_peca'], 'UTF-8')) ?>" data-ref="<?= h(mb_strtolower($pm['ref_fabricante'], 'UTF-8')) ?>">
                                <span><strong><?= h($pm['titulo']) ?></strong><br><span class="empresa-small"><?= h($pm['marca_peca']) ?> · <?= h($pm['ref_fabricante']) ?> · <?= h($pm['categoria']) ?></span></span>
                                <button type="button" class="btn btn-ghost" data-usar="<?= (int)$pm['id'] ?>">Oferecer</button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ============ ABA: OFERTAS ============ -->
    <section class="empresa-panel" id="aba-produtos" role="tabpanel">
        <div class="empresa-box">
            <h2><?= $produtoEditar ? 'Editar oferta' : 'Publicar oferta' ?>
                <?php if ($produtoEditar): ?><a class="empresa-small" href="dashboard.php#produtos">Cancelar edição</a><?php endif; ?></h2>
            <form class="empresa-form" id="ofertaForm" method="post" action="dashboard.php#produtos" autocomplete="off">
                <?= csrfCampo() ?>
                <input type="hidden" name="acao" value="guardar_produto">
                <input type="hidden" name="id" value="<?= h((string)($produtoEditar['id'] ?? '')) ?>">
                <label class="wide">Produto do catálogo
                    <select name="produto_mestre_id" required <?= $produtoEditar ? 'disabled' : '' ?>>
                        <option value="">Seleciona uma peça</option>
                        <?php foreach ($produtosMestre as $pm): ?>
                            <option value="<?= (int)$pm['id'] ?>" <?= (int)($produtoEditar['produto_mestre_id'] ?? 0) === (int)$pm['id'] ? 'selected' : '' ?>>
                                <?= h($pm['titulo'] . ' · ' . $pm['marca_peca'] . ' ' . $pm['ref_fabricante'] . ' · ' . $pm['categoria']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($produtoEditar): ?><input type="hidden" name="produto_mestre_id" value="<?= (int)$produtoEditar['produto_mestre_id'] ?>"><?php endif; ?>
                    <?php if (!$produtosMestre): ?><small class="empresa-small">O catálogo ainda não tem peças. Cria uma na aba "Criar produto".</small><?php endif; ?>
                </label>

                <fieldset>
                    <legend>Peça e stock</legend>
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
                    <label><span>Publicação</span>
                        <span><input type="checkbox" name="ativa" value="1" <?= !isset($produtoEditar['ativa']) || (int)$produtoEditar['ativa'] === 1 ? 'checked' : '' ?>> Oferta ativa (visível na loja)</span>
                    </label>
                </fieldset>

                <fieldset>
                    <legend>Preço e IVA</legend>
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
                </fieldset>

                <div class="empresa-preview" aria-live="polite">
                    <div><span>Preço final s/ IVA</span><strong id="pvFinal">—</strong></div>
                    <div><span>Preço com IVA</span><strong id="pvIva">—</strong></div>
                    <div><span>Margem por unidade</span><strong id="pvMargem">—</strong></div>
                    <div><span>Margem %</span><strong id="pvPct">—</strong></div>
                </div>

                <fieldset>
                    <legend>Entrega e garantia</legend>
                    <label>Entrega mínima (dias)
                        <input type="number" name="prazo_entrega_min_dias" min="0" step="1" required value="<?= h((string)($produtoEditar['prazo_entrega_min_dias'] ?? '1')) ?>">
                    </label>
                    <label>Entrega máxima (dias)
                        <input type="number" name="prazo_entrega_max_dias" min="0" step="1" required value="<?= h((string)($produtoEditar['prazo_entrega_max_dias'] ?? '2')) ?>">
                    </label>
                    <label>Garantia (meses)
                        <input type="number" name="garantia_meses" min="0" step="1" required value="<?= h((string)($produtoEditar['garantia_meses'] ?? '12')) ?>">
                    </label>
                </fieldset>

                <div class="empresa-actions wide">
                    <button class="btn btn-primary" type="submit" <?= !$produtoEditar && !$produtosMestre ? 'disabled' : '' ?>><?= $produtoEditar ? 'Guardar alterações' : 'Publicar oferta' ?></button>
                    <?php if ($produtoEditar): ?><a href="dashboard.php#produtos">Cancelar edição</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="empresa-box">
            <h2>As tuas ofertas <small id="ofContador"><?= count($produtos) ?> ofertas · <?= $stockTotal ?> unidades</small></h2>
            <?php if (!$produtos): ?>
                <p class="empresa-empty">Ainda não publicaste ofertas.</p>
            <?php else: ?>
                <div class="empresa-tools">
                    <input type="search" id="ofBusca" placeholder="Pesquisar por nome, referência ou categoria…" aria-label="Pesquisar ofertas">
                    <select id="ofFiltro" aria-label="Filtrar ofertas">
                        <option value="todas">Todas</option>
                        <option value="ativas">Ativas</option>
                        <option value="inativas">Inativas</option>
                        <option value="baixo">Stock baixo</option>
                        <option value="esgotadas">Esgotadas</option>
                    </select>
                    <select id="ofOrdem" aria-label="Ordenar ofertas">
                        <option value="recentes">Mais recentes</option>
                        <option value="nome">Nome (A–Z)</option>
                        <option value="preco">Preço (maior)</option>
                        <option value="stock">Stock (menor)</option>
                        <option value="margem">Margem % (maior)</option>
                    </select>
                </div>
                <div class="empresa-table-wrap">
                    <table class="empresa-table">
                        <thead><tr><th>Peça / condição</th><th class="num">Preço c/ IVA</th><th class="num">Margem</th><th>Stock</th><th>Estado</th><th>Ações</th></tr></thead>
                        <tbody id="ofCorpo">
                        <?php foreach ($produtos as $i => $of):
                            $stk = (int)$of['stock'];
                            $ativa = (int)$of['ativa'] === 1;
                            $nivel = $stk <= 0 ? 'esgotado' : ($stk <= PAINEL_STOCK_BAIXO ? 'baixo' : 'ok');
                            $pf = empresaPrecoComDesconto($of);
                            $mg = $pf - (float)$of['custo'];
                            $mgPct = $pf > 0 ? $mg / $pf * 100 : 0;
                        ?>
                            <tr data-id="<?= (int)$of['id'] ?>" data-pos="<?= $i ?>"
                                data-busca="<?= h($of['nome'] . ' ' . $of['referencia'] . ' ' . $of['ref_interna_empresa'] . ' ' . $of['categoria']) ?>"
                                data-nome="<?= h($of['nome']) ?>" data-ativa="<?= $ativa ? 1 : 0 ?>" data-nivel="<?= $nivel ?>"
                                data-preco="<?= h(number_format(empresaPrecoComIva($of), 2, '.', '')) ?>" data-stock="<?= $stk ?>" data-margem="<?= h(number_format($mgPct, 2, '.', '')) ?>">
                                <td><strong><?= h($of['nome']) ?></strong><br><span class="empresa-small"><?= h($of['referencia']) ?> · <?= h($of['categoria']) ?> · <?= h($of['estado_peca']) ?></span></td>
                                <td class="num"><?= empresaPainelEuro(empresaPrecoComIva($of)) ?></td>
                                <td class="num"><?= empresaPainelEuro($mg) ?><br><span class="empresa-small"><?= number_format($mgPct, 1, ',', ' ') ?>%</span></td>
                                <td>
                                    <form class="empresa-stock" method="post" action="dashboard.php#produtos">
                                        <?= csrfCampo() ?><input type="hidden" name="acao" value="ajustar_stock"><input type="hidden" name="id" value="<?= (int)$of['id'] ?>">
                                        <input type="number" name="stock" min="0" step="1" value="<?= $stk ?>" aria-label="Stock de <?= h($of['nome']) ?>">
                                        <button class="btn btn-ghost" type="submit" title="Guardar stock">OK</button>
                                    </form>
                                </td>
                                <td>
                                    <?php if (!$ativa): ?><span class="empresa-badge off">Inativa</span>
                                    <?php elseif ($nivel === 'esgotado'): ?><span class="empresa-badge esgotado">Esgotada</span>
                                    <?php elseif ($nivel === 'baixo'): ?><span class="empresa-badge baixo">Stock baixo</span>
                                    <?php else: ?><span class="empresa-badge ok">Ativa</span><?php endif; ?>
                                </td>
                                <td><div class="empresa-actions">
                                    <a href="dashboard.php?editar=<?= (int)$of['id'] ?>#produtos">Editar</a>
                                    <form method="post" action="dashboard.php#produtos" <?= $ativa ? 'onsubmit="return confirm(\'Desativar esta oferta?\')"' : '' ?>>
                                        <?= csrfCampo() ?><input type="hidden" name="acao" value="<?= $ativa ? 'apagar_produto' : 'reativar_produto' ?>"><input type="hidden" name="id" value="<?= (int)$of['id'] ?>">
                                        <button class="btn btn-ghost" type="submit"><?= $ativa ? 'Desativar' : 'Reativar' ?></button>
                                    </form>
                                </div></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="empresa-empty" id="ofVazio" hidden>Nenhuma oferta corresponde à pesquisa.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- ============ ABA: FINANÇAS ============ -->
    <section class="empresa-panel" id="aba-financas" role="tabpanel">
        <div class="empresa-tools" style="justify-content:space-between;align-items:center">
            <div class="empresa-pills" aria-label="Período">
                <?php foreach ([7 => '7 dias', 30 => '30 dias', 90 => '90 dias', 365 => '12 meses'] as $d => $rot): ?>
                    <a class="empresa-pill <?= $d === $periodo ? 'ativo' : '' ?>" href="dashboard.php?periodo=<?= $d ?>#financas"><?= h($rot) ?></a>
                <?php endforeach; ?>
            </div>
            <a class="btn btn-ghost" href="dashboard.php?exportar=vendas&amp;periodo=<?= $periodo ?>">Exportar CSV (<?= h($nomePeriodo) ?>)</a>
        </div>

        <div class="empresa-grid" aria-label="Resumo financeiro">
            <div class="empresa-card destaque"><span>Receita s/ IVA</span><strong><?= empresaPainelEuro($receitaPer) ?></strong><small><?= (int)$resumoPer['tot']['vendas'] ?> vendas · <?= h($nomePeriodo) ?></small></div>
            <div class="empresa-card"><span>Custos das peças vendidas</span><strong><?= empresaPainelEuro($custosPer) ?></strong><small>Custo de compra s/ IVA</small></div>
            <div class="empresa-card"><span>Lucro bruto</span><strong><?= empresaPainelEuro($lucroPer) ?></strong><small>Margem <?= number_format($margemPctPer, 1, ',', ' ') ?>%</small></div>
            <div class="empresa-card"><span>Ticket médio</span><strong><?= empresaPainelEuro((float)$ticketMedio) ?></strong><small><?= (int)$resumoPer['tot']['unidades'] ?> unidades vendidas</small></div>
        </div>

        <div class="empresa-columns assimetrico">
            <section class="empresa-box">
                <h2>Receita e lucro <small><?= h($nomePeriodo) ?><?= $periodo > 90 ? ' · por mês' : '' ?></small></h2>
                <div class="empresa-chart" id="graficoFin"></div>
                <div class="empresa-legenda"><span><i style="background:var(--brand)"></i>Receita</span><span><i style="background:var(--ok)"></i>Lucro bruto</span></div>
                <p class="empresa-small" style="margin-top:10px">Desde o início: receita <?= empresaPainelEuro($receitaTotal) ?> · lucro bruto <?= empresaPainelEuro($lucroTotal) ?> · margem potencial em stock <?= empresaPainelEuro($margemStock) ?>.</p>
            </section>
            <section class="empresa-box">
                <h2>Registar venda</h2>
                <?php $ofertasVenda = array_values(array_filter($produtos, fn($oferta) => (int)$oferta['ativa'] === 1 && (int)$oferta['stock'] > 0)); ?>
                <?php if (!$ofertasVenda): ?>
                    <p class="empresa-empty">Precisas de uma oferta ativa com stock para registar uma venda.</p>
                <?php else: ?>
                    <form class="empresa-form" id="vendaForm" method="post" action="dashboard.php#financas" style="grid-template-columns:1fr">
                        <?= csrfCampo() ?><input type="hidden" name="acao" value="registar_venda">
                        <label>Oferta
                            <select name="oferta_id" id="vendaProduto" required>
                                <?php foreach ($ofertasVenda as $of): ?>
                                    <option value="<?= (int)$of['id'] ?>"
                                            data-preco="<?= number_format(empresaPrecoComDesconto($of), 2, '.', '') ?>"
                                            data-custo="<?= number_format((float)$of['custo'], 2, '.', '') ?>"
                                            data-stock="<?= (int)$of['stock'] ?>">
                                        <?= h($of['nome']) ?> · <?= (int)$of['stock'] ?> em stock
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Quantidade
                            <input type="number" name="quantidade" id="vendaQtd" min="1" step="1" value="1" required>
                        </label>
                        <label>Preço vendido por unidade s/ IVA (€)
                            <input type="number" name="preco_venda" id="precoVenda" min="0" step="0.01" required>
                        </label>
                        <p class="empresa-small" id="vendaResumo">&nbsp;</p>
                        <div class="empresa-actions"><button class="btn btn-primary" type="submit">Guardar venda</button></div>
                    </form>
                <?php endif; ?>
            </section>
        </div>

        <div class="empresa-columns">
            <section class="empresa-box">
                <h2>Vendas <small><?= $totalVendasPer ?> no período</small></h2>
                <?php if (!$vendas): ?>
                    <p class="empresa-empty">Não há vendas registadas neste período.</p>
                <?php else: ?>
                    <div class="empresa-table-wrap">
                        <table class="empresa-table">
                            <thead><tr><th>Produto / data</th><th class="num">Qtd.</th><th class="num">Receita</th><th class="num">Lucro</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($vendas as $v): $lucroVenda = ((float)$v['preco_unitario'] - (float)$v['custo_unitario']) * (int)$v['quantidade']; ?>
                                <tr>
                                    <td><?= h($v['produto_nome']) ?><br><span class="empresa-small"><?= date('d/m/Y H:i', strtotime($v['criado_em'])) ?></span></td>
                                    <td class="num"><?= (int)$v['quantidade'] ?></td>
                                    <td class="num"><?= empresaPainelEuro((float)$v['preco_unitario'] * (int)$v['quantidade']) ?></td>
                                    <td class="num"><?= empresaPainelEuro($lucroVenda) ?></td>
                                    <td class="num">
                                        <form method="post" action="dashboard.php?periodo=<?= $periodo ?>&amp;pagina=<?= $pagina ?>#financas" onsubmit="return confirm('Anular esta venda? O stock será reposto.')">
                                            <?= csrfCampo() ?><input type="hidden" name="acao" value="anular_venda"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                            <button class="btn btn-ghost" type="submit">Anular</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($totalPaginas > 1): ?>
                        <div class="empresa-paginas">
                            <?php if ($pagina > 1): ?><a class="empresa-pill" href="dashboard.php?periodo=<?= $periodo ?>&amp;pagina=<?= $pagina - 1 ?>#financas">← Anterior</a><?php endif; ?>
                            <span class="empresa-small">Página <?= $pagina ?> de <?= $totalPaginas ?></span>
                            <?php if ($pagina < $totalPaginas): ?><a class="empresa-pill" href="dashboard.php?periodo=<?= $periodo ?>&amp;pagina=<?= $pagina + 1 ?>#financas">Seguinte →</a><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <p class="empresa-small">Lucro bruto = preço de venda menos custo da peça, sem IVA, antes de despesas.</p>
                <?php endif; ?>
            </section>

            <section class="empresa-box">
                <h2>Mais rentáveis <small><?= h($nomePeriodo) ?></small></h2>
                <?php if (!$resumoPer['top']): ?>
                    <p class="empresa-empty">Sem vendas neste período.</p>
                <?php else: ?>
                    <div class="empresa-table-wrap"><table class="empresa-table">
                        <thead><tr><th>Produto</th><th class="num">Un.</th><th class="num">Receita</th><th class="num">Lucro</th></tr></thead>
                        <tbody>
                        <?php foreach ($resumoPer['top'] as $t): ?>
                            <tr><td><?= h($t['produto_nome']) ?></td><td class="num"><?= (int)$t['unidades'] ?></td><td class="num"><?= empresaPainelEuro((float)$t['receita']) ?></td><td class="num"><?= empresaPainelEuro((float)$t['lucro']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </section>
        </div>
    </section>

    <?php endif; ?>
</main>

<script>
(function () {
    'use strict';
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
    var norm = function (s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
    var eur = function (v) { return v.toLocaleString('pt-PT', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; };

    /* ---------- Abas (#visao | #criar | #produtos | #financas) ---------- */
    var abas = ['visao', 'criar', 'produtos', 'financas'];
    function mostrarAba() {
        var h = location.hash.replace('#', '');
        if (abas.indexOf(h) === -1) h = 'visao';
        $$('.empresa-panel').forEach(function (p) { p.classList.toggle('ativo', p.id === 'aba-' + h); });
        $$('.empresa-tab').forEach(function (t) {
            var on = t.dataset.aba === h;
            t.classList.toggle('ativo', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        desenharGraficos();
    }
    window.addEventListener('hashchange', mostrarAba);

    /* ---------- Notificação ---------- */
    var toast = $('#toast');
    if (toast) setTimeout(function () { if (toast.parentNode) toast.remove(); }, 7000);

    /* ---------- Gráfico de barras em SVG ---------- */
    var dadosVisao = <?= json_encode($resumo30['serie'] ?? [], $jsonFlags) ?>;
    var dadosFin = <?= json_encode($resumoPer['serie'] ?? [], $jsonFlags) ?>;

    function grafico(el, dados) {
        if (!el) return;
        var total = dados.reduce(function (a, d) { return a + d.r + d.c; }, 0);
        if (!dados.length || total === 0) {
            el.innerHTML = '<p class="empresa-empty">Ainda não há vendas neste período para mostrar no gráfico.</p>';
            return;
        }
        var W = 720, H = 260, m = { t: 14, r: 10, b: 28, l: 56 };
        var iw = W - m.l - m.r, ih = H - m.t - m.b;
        var vals = [0];
        dados.forEach(function (d) { vals.push(d.r, d.r - d.c); });
        var max = Math.max.apply(null, vals), min = Math.min.apply(null, vals);
        if (max === min) max = min + 1;
        var span = max - min;
        var y = function (v) { return m.t + ih - (v - min) / span * ih; };
        var bw = iw / dados.length;
        var barW = Math.max(1.5, Math.min(bw * 0.38, 14));
        var passo = Math.ceil(dados.length / 8);
        var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Gráfico de receita e lucro bruto">';
        for (var i = 0; i <= 4; i++) {
            var v = min + span * i / 4, yy = y(v);
            s += '<line class="grid" x1="' + m.l + '" x2="' + (W - m.r) + '" y1="' + yy + '" y2="' + yy + '"/>';
            s += '<text class="eixo" x="' + (m.l - 8) + '" y="' + (yy + 4) + '" text-anchor="end">' +
                Math.round(v).toLocaleString('pt-PT') + '</text>';
        }
        dados.forEach(function (d, i) {
            var x0 = m.l + i * bw, cx = x0 + bw / 2, lucro = d.r - d.c, z = y(0);
            var yr = y(d.r), yl = y(lucro);
            s += '<rect class="bar-r" x="' + (cx - barW) + '" y="' + Math.min(yr, z) + '" width="' + barW + '" height="' + Math.max(0.5, Math.abs(yr - z)) + '" rx="2"/>';
            s += '<rect class="bar-l" x="' + cx + '" y="' + Math.min(yl, z) + '" width="' + barW + '" height="' + Math.max(0.5, Math.abs(yl - z)) + '" rx="2"/>';
            s += '<rect class="hit" x="' + x0 + '" y="' + m.t + '" width="' + bw + '" height="' + ih + '"><title>' +
                d.l + ': receita ' + eur(d.r) + ', lucro ' + eur(lucro) + '</title></rect>';
            if (i % passo === 0) s += '<text class="eixo" x="' + cx + '" y="' + (H - 8) + '" text-anchor="middle">' + d.l + '</text>';
        });
        s += '</svg>';
        el.innerHTML = s;
    }
    function desenharGraficos() {
        var h = location.hash.replace('#', '');
        if (abas.indexOf(h) === -1) h = 'visao';
        if (h === 'visao') grafico($('#graficoVisao'), dadosVisao);
        if (h === 'financas') grafico($('#graficoFin'), dadosFin);
    }

    /* ---------- Criar produto: pesquisa no catálogo e aviso de duplicado ---------- */
    var catBusca = $('#catBusca'), catItens = $$('#catLista li');
    if (catBusca) catBusca.addEventListener('input', function () {
        var q = norm(catBusca.value);
        catItens.forEach(function (li) { li.hidden = q !== '' && norm(li.dataset.busca).indexOf(q) === -1; });
    });
    var cMarca = $('#cMarca'), cRef = $('#cRef'), cAviso = $('#cAviso');
    function verificarDuplicado() {
        if (!cMarca || !cRef || !cAviso) return;
        var m = cMarca.value.trim().toLowerCase(), r = cRef.value.trim().toLowerCase();
        var dup = m && r && catItens.some(function (li) { return li.dataset.marca === m && li.dataset.ref === r; });
        cAviso.style.display = dup ? 'block' : 'none';
        cAviso.textContent = dup ? 'Esta peça já existe no catálogo. Usa o botão "Oferecer" na lista em vez de a criar de novo.' : '';
    }
    if (cMarca) { cMarca.addEventListener('input', verificarDuplicado); cRef.addEventListener('input', verificarDuplicado); }

    /* "Oferecer": salta para as ofertas com a peça selecionada */
    $$('[data-usar]').forEach(function (b) {
        b.addEventListener('click', function () {
            var sel = $('#ofertaForm select[name="produto_mestre_id"]');
            if (sel && !sel.disabled) sel.value = b.dataset.usar;
            location.hash = '#produtos';
            var f = $('#ofertaForm input[name="preco_sem_iva"]');
            if (f) setTimeout(function () { f.focus(); }, 50);
        });
    });

    /* ---------- Ofertas: pesquisa, filtro e ordenação ---------- */
    var corpo = $('#ofCorpo');
    if (corpo) {
        var busca = $('#ofBusca'), filtro = $('#ofFiltro'), ordem = $('#ofOrdem'), vazio = $('#ofVazio');
        var aplicar = function () {
            var q = norm(busca.value), f = filtro.value, o = ordem.value;
            var linhas = $$('tr[data-id]', corpo);
            linhas.sort(function (a, b) {
                switch (o) {
                    case 'nome': return a.dataset.nome.localeCompare(b.dataset.nome, 'pt');
                    case 'preco': return parseFloat(b.dataset.preco) - parseFloat(a.dataset.preco);
                    case 'stock': return parseInt(a.dataset.stock, 10) - parseInt(b.dataset.stock, 10);
                    case 'margem': return parseFloat(b.dataset.margem) - parseFloat(a.dataset.margem);
                    default: return parseInt(a.dataset.pos, 10) - parseInt(b.dataset.pos, 10);
                }
            });
            var visiveis = 0;
            linhas.forEach(function (tr) {
                corpo.appendChild(tr);
                var ativa = tr.dataset.ativa === '1', nivel = tr.dataset.nivel;
                var okF = f === 'todas' || (f === 'ativas' && ativa) || (f === 'inativas' && !ativa) ||
                    (f === 'baixo' && ativa && nivel === 'baixo') || (f === 'esgotadas' && ativa && nivel === 'esgotado');
                var okQ = q === '' || norm(tr.dataset.busca).indexOf(q) !== -1;
                tr.hidden = !(okF && okQ);
                if (!tr.hidden) visiveis++;
            });
            if (vazio) vazio.hidden = visiveis !== 0;
        };
        [busca, filtro, ordem].forEach(function (e) { e.addEventListener('input', aplicar); });
    }

    /* ---------- Formulário da oferta: pré-visualização de preço e margem ---------- */
    var fo = $('#ofertaForm');
    if (fo) {
        var num = function (n) {
            var e = fo.elements[n];
            return e ? (parseFloat(String(e.value).replace(',', '.')) || 0) : 0;
        };
        var calc = function () {
            var preco = num('preco_sem_iva'), custo = num('custo'), tipo = fo.elements['desconto_tipo'].value, dv = num('desconto_valor');
            var fin = tipo === 'PCT' ? preco * (1 - dv / 100) : (tipo === 'VAL' ? preco - dv : preco);
            var margem = fin - custo, pct = fin > 0 ? margem / fin * 100 : 0;
            var normal = fo.elements['regime_iva'].value === 'NORMAL';
            $('#pvFinal').textContent = preco > 0 ? eur(fin) : '—';
            $('#pvIva').textContent = preco > 0 ? (normal ? eur(fin * (1 + num('taxa_iva') / 100)) : 'regime margem') : '—';
            var pm = $('#pvMargem'), pp = $('#pvPct');
            pm.textContent = preco > 0 ? eur(margem) : '—';
            pp.textContent = preco > 0 ? pct.toLocaleString('pt-PT', { maximumFractionDigits: 1 }) + '%' : '—';
            [pm, pp].forEach(function (e) { e.className = preco > 0 ? (margem < 0 ? 'neg' : 'pos') : ''; });
        };
        fo.addEventListener('input', calc);
        calc();
    }

    /* ---------- Registar venda: preço sugerido e resumo ---------- */
    var sel = $('#vendaProduto'), preco = $('#precoVenda'), qtd = $('#vendaQtd'), resumo = $('#vendaResumo');
    function atualizarVenda(redefinirPreco) {
        if (!sel || !preco || !qtd) return;
        var op = sel.options[sel.selectedIndex];
        if (!op) return;
        qtd.max = op.dataset.stock || '';
        if (redefinirPreco || !preco.dataset.editado) preco.value = op.dataset.preco || '';
        var q = parseInt(qtd.value, 10) || 0, p = parseFloat(preco.value) || 0, c = parseFloat(op.dataset.custo) || 0;
        if (resumo) resumo.textContent = q > 0 && p > 0
            ? 'Total: ' + eur(q * p) + ' · lucro bruto estimado: ' + eur(q * (p - c)) + ' (máx. ' + (op.dataset.stock || 0) + ' un.)'
            : '\u00a0';
    }
    if (sel) {
        sel.addEventListener('change', function () { delete preco.dataset.editado; atualizarVenda(true); });
        qtd.addEventListener('input', function () { atualizarVenda(false); });
        preco.addEventListener('input', function () { preco.dataset.editado = 'true'; atualizarVenda(false); });
        atualizarVenda(true);
    }

    mostrarAba();
})();
</script>
<script src="src/animations.js"></script>
</body>
</html>