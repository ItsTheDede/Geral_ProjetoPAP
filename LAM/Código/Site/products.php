<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/catalogo.php';

/* Caminhos das imagens. Altere aqui se os ficheiros tiverem outro nome ou extensão. */
$fotoHero  = 'assets/images/social/peças-sobresselentes-idosas-do-carro-do-lote-na-garagem-do-serviço-94477246.svg';
$logoMarca = 'assets/images/parcerias/GAMIPECAS_Logotipo_2019.svg';
// Codifica os acentos do nome do ficheiro para o URL funcionar em qualquer browser
$fotoHeroUrl = implode('/', array_map('rawurlencode', explode('/', $fotoHero)));

$ofertasCatalogo = [];
$categoriasCatalogo = [];
$erroBD   = '';

try {
    $ofertasCatalogo = catalogoOfertasDisponiveis($conn);
    $categoriasCatalogo = catalogoCategorias($conn);
} catch (mysqli_sql_exception $e) {
    error_log("Produtos: " . $e->getMessage());
    $erroBD = APP_DEBUG ? "Erro de base de dados: " . $e->getMessage() : "Não foi possível carregar os produtos neste momento.";
}
$nomeUtilizador = '';
if (utilizadorAutenticado()) {
    $nomeUtilizador = nomeSessao();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peças auto disponíveis | LAM</title>
    <script>try{var d=document.documentElement,t=localStorage.getItem('lisam-theme'),c=localStorage.getItem('lisam-cor');if(t)d.dataset.theme=t;if(c)d.dataset.cor=c}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="src/backgroud.css">
    <style>
        /* Logotipo da Gamipeças no lugar do ícone da marca */
        .brand .mark img{display:block;height:100%;width:auto;max-width:100%;object-fit:contain}
    </style>
</head>
<body>
    <?php $paginaAtiva = 'produtos'; require __DIR__ . '/cabecalho.php'; ?>

    <div class="page-hero" style="background-image:linear-gradient(color-mix(in srgb,var(--brand) 72%,transparent),color-mix(in srgb,var(--brand) 72%,transparent)),url('<?= $fotoHeroUrl ?>') !important;background-size:cover !important;background-position:center !important">
    <svg class="disc" viewBox="0 0 200 200" aria-hidden="true"><defs><circle id="fh" cx="100" cy="30" r="7"/></defs><circle class="a" cx="100" cy="100" r="96"/><circle class="b" cx="100" cy="100" r="82"/><circle class="a" cx="100" cy="100" r="64"/><g class="b"><use href="#fh"/><use href="#fh" transform="rotate(45 100 100)"/><use href="#fh" transform="rotate(90 100 100)"/><use href="#fh" transform="rotate(135 100 100)"/><use href="#fh" transform="rotate(180 100 100)"/><use href="#fh" transform="rotate(225 100 100)"/><use href="#fh" transform="rotate(270 100 100)"/><use href="#fh" transform="rotate(315 100 100)"/></g><circle class="b" cx="100" cy="100" r="30"/><circle class="a" cx="100" cy="100" r="22"/><g class="b"><circle cx="100" cy="86" r="4"/><circle cx="114" cy="100" r="4"/><circle cx="100" cy="114" r="4"/><circle cx="86" cy="100" r="4"/></g></svg>
    <div class="wrap">
        <h1>Peças auto disponíveis</h1>
        <p id="pecasSub">Stock atualizado pelas próprias lojas.</p>
    </div>
    </div>

    <main class="wrap">
    <section id="pecas" style="margin:40px 0 84px">
        <form class="carro-search" id="formCarro" role="search" aria-label="Pesquisar peças por carro">
            <div class="carro-search-title">
                <span aria-hidden="true">🚗</span>
                <div><strong>Pesquisar peças para o meu carro</strong><small>Indica os dados do veículo para encontrar peças compatíveis.</small></div>
            </div>
            <div class="carro-search-fields">
                <label>
                    <span>Marca</span>
                    <input id="marcaCarro" type="text" autocomplete="off" placeholder="Ex.: Peugeot">
                </label>
                <label>
                    <span>Modelo</span>
                    <input id="modeloCarro" type="text" autocomplete="off" placeholder="Ex.: 208">
                </label>
                <label>
                    <span>Ano</span>
                    <input id="anoCarro" type="number" min="1900" max="2100" inputmode="numeric" placeholder="Ex.: 2020">
                </label>
                <button class="btn btn-primary" type="submit">Pesquisar peças</button>
            </div>
        </form>
        <div class="cats" id="cats"></div>
        <div class="toolbar">
        <div class="chips" id="chipsEstado"></div>
        <select id="ordem" aria-label="Ordenar">
            <option value="">Ordenar: relevância</option>
            <option value="asc">Preço: mais baixo</option>
            <option value="desc">Preço: mais alto</option>
        </select>
        </div>
        <div class="pecas" id="pecasGrid"></div>
        <?php if ($erroBD): ?><p class="erro" style="display:block" role="alert"><?= h($erroBD) ?></p><?php endif; ?>
    </section>
    </main>

    <div class="produto-modal" id="produtoModal" hidden>
        <div class="produto-modal-backdrop" data-fechar-modal></div>
        <section class="produto-modal-content" role="dialog" aria-modal="true" aria-labelledby="produtoModalTitulo">
            <button class="produto-modal-close" type="button" data-fechar-modal aria-label="Fechar detalhes">&times;</button>
            <div id="produtoModalCorpo"></div>
        </section>
    </div>

    <button class="carrinho-flutuante" id="abrirCarrinho" type="button" aria-label="Abrir carrinho">
        <span aria-hidden="true">🛒</span>
        <span>Carrinho</span>
        <b id="carrinhoContador">0</b>
    </button>

    <div class="carrinho-modal" id="carrinhoModal" hidden>
        <div class="carrinho-backdrop" data-fechar-carrinho></div>
        <aside class="carrinho-drawer" role="dialog" aria-modal="true" aria-labelledby="carrinhoTitulo">
            <header class="carrinho-header">
                <div>
                    <span>Produtos selecionados</span>
                    <h2 id="carrinhoTitulo">O meu carrinho</h2>
                </div>
                <button type="button" data-fechar-carrinho aria-label="Fechar carrinho">&times;</button>
            </header>
            <div class="carrinho-itens" id="carrinhoItens"></div>
            <footer class="carrinho-footer">
                <div class="carrinho-total"><span>Total estimado</span><strong id="carrinhoTotal">0,00 €</strong></div>
                <button class="btn btn-primary" id="finalizarPedido" type="button">Finalizar pedido</button>
                <button class="btn btn-ghost" type="button" data-fechar-carrinho>Continuar a comprar</button>
            </footer>
        </aside>
    </div>

    <div class="hazard"></div>
    <footer class="foot">
    <div class="foot-grid">
        <div>
        <a href="index.php" class="brand"><span class="mark"><img src="<?= $logoMarca ?>" alt="Gamipeças" onerror="this.style.display='none';this.nextElementSibling.style.display='block'"><svg style="display:none" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3.2"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1-2.1"/></svg></span><span>L<b>AM</b></span></a>
        <p>Loja de peças auto B2B que liga oficinas às empresas de peças do distrito de Leiria.</p>
        </div>
        <div><h4>Plataforma</h4><a href="products.php">Peças</a><a href="parceiros.php">Parcerias</a><a href="index.php#lojas">Lojas</a></div>
        <div><h4>Conta</h4><a href="login.php">Entrar</a><a href="registro.php">Pedir acesso</a><a href="about.php">Sobre o projeto</a></div>
    </div>
    <div class="copy">© LAM · Peças auto B2B · Leiria</div>
    </footer>
    <div class="toast" id="toast"></div>
    <script>window.LAM_DATA = <?= json_encode(
        ['ofertas' => $ofertasCatalogo, 'categorias' => $categoriasCatalogo],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    ) ?>;</script>
    <script src="src/animations.js"></script>
</body>
</html>