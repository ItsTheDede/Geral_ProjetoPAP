<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$pesquisa = is_string($_GET['q'] ?? null) ? trim((string)$_GET['q']) : '';
$parceiroFiltro = is_string($_GET['parceiro'] ?? null) ? trim((string)$_GET['parceiro']) : '';
$erro = '';
$oficinas = [];

$parceiros = [
    ['nome' => 'Gamipeças', 'local' => 'Pombal', 'logo' => 'assets/images/parcerias/GAMIPECAS_Logotipo_2019.svg'],
    ['nome' => 'Rodapeças', 'local' => 'Carriço', 'logo' => 'assets/images/parcerias/rodapecas.svg'],
];

if ($parceiroFiltro !== '' && $pesquisa === '') {
    foreach ($parceiros as $parceiro) {
        if ($parceiro['nome'] === $parceiroFiltro) {
            $pesquisa = $parceiro['local'];
            break;
        }
    }
}

try {
    $sql = "SELECT nome_empresa, tipo_empresa, email, telefone, morada, codigo_postal, localidade
            FROM empresas
            WHERE estado_verificacao = 'verificada'
              AND LOWER(tipo_empresa) LIKE '%oficina%'";
    $params = [];
    $tipos = '';
    if ($pesquisa !== '') {
        $sql .= " AND (LOWER(nome_empresa) LIKE ? OR LOWER(morada) LIKE ?
                       OR LOWER(codigo_postal) LIKE ? OR LOWER(localidade) LIKE ?)";
        $termo = '%' . mb_strtolower($pesquisa, 'UTF-8') . '%';
        $params = [$termo, $termo, $termo, $termo];
        $tipos = 'ssss';
    }
    $sql .= ' ORDER BY localidade, nome_empresa';

    if ($params) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($tipos, ...$params);
        $stmt->execute();
        $oficinas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $oficinas = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
} catch (mysqli_sql_exception $e) {
    error_log('Oficinas: ' . $e->getMessage());
    $erro = 'Não foi possível carregar as oficinas neste momento.';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oficinas perto das empresas parceiras | LAM</title>
    <script>try{var d=document.documentElement,t=localStorage.getItem('lisam-theme'),c=localStorage.getItem('lisam-cor');if(t)d.dataset.theme=t;if(c)d.dataset.cor=c}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="src/backgroud.css">
    <style>
        .oficinas-hero{padding:58px 0 26px}.oficinas-hero h1{max-width:760px;margin:10px 0 12px;font-size:clamp(2.2rem,5vw,4rem);line-height:.98}.oficinas-hero p{max-width:650px;color:var(--muted);line-height:1.6}
        .oficinas-pesquisa{display:grid;grid-template-columns:minmax(180px,1fr) 220px auto;gap:12px;padding:18px;margin:20px 0 34px;border:2px solid var(--edge);border-radius:14px;background:var(--card);box-shadow:var(--shadow)}
        .oficinas-pesquisa label{display:flex;flex-direction:column;gap:6px;font-size:12px;font-weight:800}.oficinas-pesquisa input,.oficinas-pesquisa select{height:44px;width:100%;box-sizing:border-box;border:2px solid var(--edge);border-radius:8px;background:var(--card);color:var(--ink);padding:0 12px;font-family:inherit}.oficinas-pesquisa .btn{height:44px;align-self:end}
        .parceiros-proximidade{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-bottom:34px}.parceiro-proximidade{display:flex;align-items:center;gap:14px;padding:16px;border:2px solid var(--edge);border-radius:12px;background:var(--card)}.parceiro-proximidade img{width:64px;height:64px;padding:8px;border:2px solid var(--edge);border-radius:10px;background:#fff;object-fit:contain}.parceiro-proximidade strong,.parceiro-proximidade span{display:block}.parceiro-proximidade span{margin-top:3px;color:var(--muted);font-size:12px}.parceiro-proximidade a{margin-left:auto}
        .oficinas-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px}.oficina-card{padding:20px;border:2px solid var(--edge);border-radius:14px;background:var(--card);box-shadow:var(--shadow)}.oficina-card h3{margin:8px 0 6px}.oficina-card .tipo{display:inline-block;padding:4px 9px;border-radius:999px;background:var(--brand);color:#000;font-size:11px;font-weight:800}.oficina-dados{display:grid;gap:7px;margin:14px 0 18px;color:var(--muted);font-size:13px}.oficina-dados span{overflow-wrap:anywhere}.oficina-card .acoes{display:flex;gap:8px;flex-wrap:wrap}.oficinas-vazio{grid-column:1/-1;padding:48px 20px;text-align:center;border:2px dashed var(--edge);border-radius:14px;color:var(--muted)}
        @media(max-width:700px){.oficinas-pesquisa{grid-template-columns:1fr}.parceiros-proximidade{grid-template-columns:1fr}.parceiro-proximidade{flex-wrap:wrap}.parceiro-proximidade a{margin-left:78px}}
    </style>
</head>
<body>
    <?php $paginaAtiva = 'oficinas'; require __DIR__ . '/cabecalho.php'; ?>
    <main class="wrap">
        <section class="oficinas-hero">
            <span class="eyebrow">Rede de oficinas</span>
            <h1>Encontre oficinas perto das empresas parceiras</h1>
            <p>Pesquise por localidade, código postal ou nome e encontre oficinas da rede LAM próximas dos nossos parceiros.</p>
        </section>
        <form class="oficinas-pesquisa" method="get" role="search">
            <label>Localidade ou código postal<input type="search" name="q" value="<?= h($pesquisa) ?>" placeholder="Ex.: Pombal ou 3100"></label>
            <label>Empresa parceira<select name="parceiro"><option value="">Todas as empresas</option><?php foreach ($parceiros as $parceiro): ?><option value="<?= h($parceiro['nome']) ?>" <?= $parceiroFiltro === $parceiro['nome'] ? 'selected' : '' ?>><?= h($parceiro['nome']) ?> · <?= h($parceiro['local']) ?></option><?php endforeach; ?></select></label>
            <button class="btn btn-primary" type="submit">Pesquisar oficinas</button>
        </form>
        <div class="parceiros-proximidade">
            <?php foreach ($parceiros as $parceiro): ?>
                <article class="parceiro-proximidade">
                    <img src="<?= h($parceiro['logo']) ?>" alt="<?= h($parceiro['nome']) ?>" onerror="this.style.display='none'">
                    <div><strong><?= h($parceiro['nome']) ?></strong><span>Parceiro em <?= h($parceiro['local']) ?></span></div>
                    <a class="btn btn-ghost" href="oficinas.php?parceiro=<?= urlencode($parceiro['nome']) ?>">Ver oficinas</a>
                </article>
            <?php endforeach; ?>
        </div>
        <section>
            <div class="sec-head"><span class="eyebrow">Resultados</span><h2><?= $pesquisa !== '' ? 'Oficinas para «' . h($pesquisa) . '»' : 'Oficinas da rede' ?></h2></div>
            <?php if ($erro): ?><p class="erro" style="display:block"><?= h($erro) ?></p><?php endif; ?>
            <div class="oficinas-grid">
                <?php if (!$oficinas): ?>
                    <div class="oficinas-vazio">Ainda não existem oficinas verificadas correspondentes à pesquisa.</div>
                <?php else: ?>
                    <?php foreach ($oficinas as $oficina): ?>
                        <article class="oficina-card">
                            <span class="tipo"><?= h($oficina['tipo_empresa'] ?: 'Oficina') ?></span>
                            <h3><?= h($oficina['nome_empresa']) ?></h3>
                            <div class="oficina-dados">
                                <?php if (!empty($oficina['morada'])): ?><span>📍 <?= h(trim($oficina['morada'] . ' ' . $oficina['codigo_postal'] . ' ' . $oficina['localidade'])) ?></span><?php endif; ?>
                                <?php if (!empty($oficina['telefone'])): ?><span>☎ <?= h($oficina['telefone']) ?></span><?php endif; ?>
                                <?php if (!empty($oficina['email'])): ?><span>✉ <?= h($oficina['email']) ?></span><?php endif; ?>
                            </div>
                            <?php if (!empty($oficina['email'])): ?><div class="acoes"><a class="btn btn-primary" href="mailto:<?= h($oficina['email']) ?>">Contactar oficina</a></div><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <footer class="foot"><div class="copy">© LAM · Peças auto B2B · Leiria</div></footer>
    <script src="src/animations.js"></script>
</body>
</html>