<?php
/**
 * Cabeçalho partilhado (logo, pesquisa, navegação e área da conta).
 *
 * Variáveis que a página pode definir ANTES de incluir este ficheiro:
 *   $paginaAtiva  -> 'inicio' | 'produtos' | 'parcerias' | 'sobre' | '' (marca o link ativo)
 *   $cabecalhoJs  -> true se a página NÃO carrega o animations.js (liga tema, menu e burger aqui)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';     // eAdmin()
require_once __DIR__ . '/includes/perfil.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$paginaAtiva = $paginaAtiva ?? '';
$cabecalhoJs = $cabecalhoJs ?? false;
$marcaPlaca = $marcaPlaca ?? 'PEÇAS AUTO';
if (empty($logoMarca)) {
    $logoMarca = 'assets/images/logo.svg';
}

$logado = utilizadorAutenticado();
$menu   = $logado ? def_dados_menu() : ['nome' => '', 'foto' => ''];
$ativo  = fn(string $p): string => $paginaAtiva === $p ? ' class="active"' : '';
$buscaGlobal = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
?>
<header class="top">
    <div class="top-inner">
        <a href="index.php" class="brand">
            <span class="mark">
                <img src="<?= h($logoMarca) ?>" alt="Gamipeças" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                <svg style="display:none" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3.2"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1-2.1"/></svg>
            </span>
            <span>L<b>AM</b></span>
        </a>
        <span class="plate hide-s"><span><?= h($marcaPlaca) ?></span></span>
        <form class="site-search" action="products.php" method="get" role="search">
            <label class="sr-only" for="q">Pesquisar produtos</label>
            <input id="q" type="search" name="q" value="<?= h($buscaGlobal) ?>" placeholder="Pesquisar produto ou referência">
            <button type="submit" aria-label="Pesquisar">⌕</button>
        </form>
        <div class="nav-primary" aria-label="Navegação principal">
            <a href="index.php"<?= $ativo('inicio') ?><?= $paginaAtiva === 'inicio' ? ' aria-current="page"' : '' ?>>Início</a>
            <a href="products.php"<?= $ativo('produtos') ?><?= $paginaAtiva === 'produtos' ? ' aria-current="page"' : '' ?>>Produtos</a>
        </div>
        <button class="burger" type="button" aria-label="Abrir menu" aria-controls="siteMenu" aria-expanded="false">☰</button>
        <nav class="site-menu" id="siteMenu" aria-label="Outras páginas e conta" hidden>
            <div class="site-menu-links">
                <a href="parceiros.php"<?= $ativo('parcerias') ?>>Parcerias</a>
                <a href="about.php"<?= $ativo('sobre') ?>>Sobre o projeto</a>
                <a href="index.php#lojas">Lojas</a>
            </div>
            <div class="site-menu-tools">
                <button class="theme" id="tema" type="button" aria-label="Alternar tema claro/escuro">🌙 Tema</button>
                <?php if ($logado): ?>
                    <div class="site-account">
                        <div class="site-account-name"><span aria-hidden="true">👤</span><?= h($menu['nome']) ?></div>
                        <a href="configura.php">Definições da conta</a>
                        <?php if (utilizadorAutenticado('empresa')): ?>
                            <a href="dashboard.php">Painel da empresa</a>
                        <?php endif; ?>
                        <?php if (eAdmin()): ?>
                            <a href="painel.php">Painel de administração</a>
                        <?php endif; ?>
                        <a href="logout.php" class="sair">Terminar sessão</a>
                    </div>
                <?php else: ?>
                    <div class="site-account">
                        <a href="login.php" class="cta">Iniciar sessão</a>
                        <a href="registro.php" class="cta btn-ghost">Criar conta</a>
                    </div>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<?php if ($cabecalhoJs): ?>
<script>
(function () {
    var root = document.documentElement;

    var tema = document.getElementById('tema');
    function icone() { if (tema) tema.textContent = root.dataset.theme === 'dark' ? '☀️' : '🌙'; }
    icone();
    if (tema) tema.addEventListener('click', function () {
        var novo = root.dataset.theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = novo;
        try { localStorage.setItem('lisam-theme', novo); } catch (e) {}
        icone();
    });

    var burger = document.querySelector('.burger');
    var menu = document.getElementById('siteMenu');
    function fecharMenu() {
        if (menu && burger) {
            menu.hidden = true;
            burger.setAttribute('aria-expanded', 'false');
            burger.setAttribute('aria-label', 'Abrir menu');
        }
    }
    if (burger && menu) {
        burger.addEventListener('click', function (e) {
            e.stopPropagation();
            menu.hidden = !menu.hidden;
            burger.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
            burger.setAttribute('aria-label', menu.hidden ? 'Abrir menu' : 'Fechar menu');
        });
        menu.addEventListener('click', function (e) { e.stopPropagation(); });
        document.addEventListener('click', fecharMenu);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !menu.hidden) {
                fecharMenu();
                burger.focus();
            }
        });
    }
})();
</script>
<?php endif; ?>