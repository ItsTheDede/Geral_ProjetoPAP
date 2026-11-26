<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/textos.php';

$fotoHero = 'assets/images/social/images.svg';

// Define o logo se o config.php não o tiver definido (ajusta o caminho)
if (empty($logoMarca)) {
    $logoMarca = 'assets/images/logo.svg';
}

// Dados geridos pelo painel (painel.php)
$site = is_file(__DIR__ . '/data/site.json') ? (json_decode(file_get_contents(__DIR__ . '/data/site.json'), true) ?: []) : [];
if (!empty($site['settings']['fotoHero']))  $fotoHero  = $site['settings']['fotoHero'];
if (!empty($site['settings']['logoMarca'])) $logoMarca = $site['settings']['logoMarca'];
$lamData = ['pecas' => $site['pecas'] ?? [], 'parceiros' => $site['parceiros'] ?? []];

// Vai buscar o nome do utilizador logado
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
    <title><?= tx('titulo_pagina') ?></title>
    <script>try{var d=document.documentElement,t=localStorage.getItem('lisam-theme'),c=localStorage.getItem('lisam-cor');if(t)d.dataset.theme=t;if(c)d.dataset.cor=c}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="src/backgroud.css">
</head>
<body>
    <header class="top">
        <div class="top-inner">
            <a href="index.php" class="brand">
                <span class="mark">
                    <img src="<?= h($logoMarca) ?>" alt="Gamipeças" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                    <svg style="display:none" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3.2"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1-2.1"/></svg>
                </span>
                <span>L<b>AM</b></span>
            </a>
            <span class="plate hide-s"><span><?= tx('marca_placa') ?></span></span>
            <button class="burger" aria-label="Menu">☰</button>
            <nav>
                <a href="index.php" class="active">Início</a>
                <a href="products.php">Produtos</a>
                <a href="parceiros.php">Parcerias</a>
                <a href="about.php">Sobre o projeto</a>
                <button class="theme" id="tema" type="button" aria-label="Alternar tema claro/escuro">🌙</button>

                <?php if (utilizadorAutenticado()): ?>
                    <div class="user-menu">
                        <button class="user-btn" id="userBtn" type="button" aria-haspopup="true" aria-expanded="false">
                            <span class="avatar">👤</span>
                            <span class="nome"><?= h($nomeUtilizador) ?></span>
                            <span class="seta">▼</span>
                        </button>
                        <div class="dropdown" id="userDropdown" hidden>
                            <a href="configura.php"><span>⚙️</span> Definições</a>
                            <?php if (utilizadorAutenticado('empresa')): ?>
                            <a href="dashboard.php"><span>🏢</span> Painel da empresa</a>
                            <?php endif; ?>
                            <?php if (eAdmin()): ?>
                            <a href="painel.php"><span>🛠️</span> Painel de administração</a>
                            <?php endif; ?>
                            <a href="logout.php" class="sair"><span>🚪</span> Terminar sessão</a>
                        </div>
                    </div><!-- fecha .user-menu -->
                <?php else: ?>
                    <!-- Botões para quem não está logado -->
                    <a href="login.php" class="cta">Entrar</a>
                    <a href="registro.php" class="cta btn-ghost" style="margin-left: 6px;">Criar conta</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="hero" style="background-image:linear-gradient(color-mix(in srgb,var(--brand) 72%,transparent),color-mix(in srgb,var(--brand) 72%,transparent)),url('<?= h($fotoHero) ?>') !important;background-size:cover !important;background-position:center !important">
        <svg class="deco d1" viewBox="0 0 200 200" aria-hidden="true"><defs><circle id="fh" cx="100" cy="30" r="7"/></defs><circle cx="100" cy="100" r="96" fill="#000"/><circle cx="100" cy="100" r="82" fill="#ffd500"/><circle cx="100" cy="100" r="64" fill="#000"/><g fill="#ffd500"><use href="#fh"/><use href="#fh" transform="rotate(45 100 100)"/><use href="#fh" transform="rotate(90 100 100)"/><use href="#fh" transform="rotate(135 100 100)"/><use href="#fh" transform="rotate(180 100 100)"/><use href="#fh" transform="rotate(225 100 100)"/><use href="#fh" transform="rotate(270 100 100)"/><use href="#fh" transform="rotate(315 100 100)"/></g><circle cx="100" cy="100" r="30" fill="#ffd500"/><circle cx="100" cy="100" r="22" fill="#000"/><g fill="#ffd500"><circle cx="100" cy="86" r="4"/><circle cx="114" cy="100" r="4"/><circle cx="100" cy="114" r="4"/><circle cx="86" cy="100" r="4"/></g></svg>
        <svg class="deco d2" viewBox="0 0 200 200" aria-hidden="true"><defs><rect id="tr" x="90" y="2" width="20" height="16" rx="3"/></defs><circle cx="100" cy="100" r="98" fill="#000"/><g fill="#ffd500"><use href="#tr"/><use href="#tr" transform="rotate(30 100 100)"/><use href="#tr" transform="rotate(60 100 100)"/><use href="#tr" transform="rotate(90 100 100)"/><use href="#tr" transform="rotate(120 100 100)"/><use href="#tr" transform="rotate(150 100 100)"/><use href="#tr" transform="rotate(180 100 100)"/><use href="#tr" transform="rotate(210 100 100)"/><use href="#tr" transform="rotate(240 100 100)"/><use href="#tr" transform="rotate(270 100 100)"/><use href="#tr" transform="rotate(300 100 100)"/><use href="#tr" transform="rotate(330 100 100)"/></g><circle cx="100" cy="100" r="68" fill="#fff" stroke="#ffd500" stroke-width="6"/><g stroke="#000" stroke-width="12" stroke-linecap="round"><path d="M100 100V44M100 100l53 -17M100 100l33 46M100 100l-33 46M100 100l-53 -17"/></g><circle cx="100" cy="100" r="14" fill="#000"/></svg>

        <div class="hero-inner">
            <div class="pill"><i></i> <?= tx('hero_pill') ?></div>
            <h1><?= tx('hero_a') ?> <em><?= tx('hero_em') ?></em>.</h1>
            <p class="lede"><?= tx('hero_lede') ?></p>
            <form class="procura" id="formProcura" onsubmit="return false">
                <input type="text" id="q" name="q" aria-label="Pesquisar" placeholder="<?= tx('hero_placeholder') ?>">
                <button class="btn btn-primary" type="submit"><?= tx('hero_botao') ?></button>
            </form>
            <div class="quick" id="quick"></div>
        </div>
        <div class="stats rv" id="stats"></div>
    </div>

    <div class="ticker"><div class="track" id="track"></div></div>
    <div class="hazard"></div>

    <main class="wrap">
        <section id="pecas" style="margin-top:84px">
            <div class="sec-head rv">
                <span class="eyebrow"><?= tx('cat_eyebrow') ?></span>
                <h2><?= tx('cat_titulo') ?></h2>
                <p id="pecasSub">Stock atualizado pelas próprias lojas.</p>
            </div>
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
        </section>

        <section id="como">
            <div class="sec-head rv">
                <span class="eyebrow"><?= tx('como_eyebrow') ?></span>
                <h2><?= tx('como_titulo') ?></h2>
            </div>
            <div class="passos">
                <div class="passo rv"><span class="n">1</span><div class="pi">🔎</div><h3><?= tx('passo1_t') ?></h3><p><?= tx('passo1_p') ?></p></div>
                <div class="passo rv"><span class="n">2</span><div class="pi">🛒</div><h3><?= tx('passo2_t') ?></h3><p><?= tx('passo2_p') ?></p></div>
                <div class="passo rv"><span class="n">3</span><div class="pi">🚚</div><h3><?= tx('passo3_t') ?></h3><p><?= tx('passo3_p') ?></p></div>
            </div>
        </section>

        <section id="lojas">
            <div class="mapa-top">
                <div class="sec-head rv" style="margin:0">
                    <span class="eyebrow"><?= tx('lojas_eyebrow') ?></span>
                    <h2><?= tx('lojas_titulo') ?></h2>
                    <p><?= tx('lojas_sub') ?></p>
                </div>
                <div class="leg" id="leg"></div>
            </div>
            <div id="mapa"></div>
        </section>

        <section id="parceiros">
            <div class="sec-head rv">
                <span class="eyebrow"><?= tx('parc_eyebrow') ?></span>
                <h2><?= tx('parc_titulo') ?></h2>
                <p><?= tx('parc_sub') ?></p>
            </div>
            <div class="parceiros" id="parceirosList"></div>
        </section>

        <section id="projeto">
            <div class="sobre rv">
                <div>
                    <span class="eyebrow"><?= tx('proj_eyebrow') ?></span>
                    <h2><?= tx('proj_titulo') ?></h2>
                    <p class="lead"><?= tx('proj_lead') ?></p>
                </div>
                <div class="pontos">
                    <div><span class="pe">🎯</span><h3><?= tx('pt1_t') ?></h3><p><?= tx('pt1_p') ?></p></div>
                    <div><span class="pe">🤝</span><h3><?= tx('pt2_t') ?></h3><p><?= tx('pt2_p') ?></p></div>
                    <div><span class="pe">📍</span><h3><?= tx('pt3_t') ?></h3><p><?= tx('pt3_p') ?></p></div>
                    <div><span class="pe">♻️</span><h3><?= tx('pt4_t') ?></h3><p><?= tx('pt4_p') ?></p></div>
                </div>
            </div>
        </section>
    </main>

    <div class="hazard"></div>

    <footer class="foot">
        <div class="foot-grid">
            <div>
                <a href="index.php" class="brand">
                    <span class="mark">
                        <img src="<?= h($logoMarca) ?>" alt="Gamipeças" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                        <svg style="display:none" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3.2"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1-2.1"/></svg>
                    </span>
                    <span>L<b>AM</b></span>
                </a>
                <p><?= tx('foot_texto') ?></p>
            </div>
            <div><h4>Plataforma</h4><a href="products.php">Peças</a><a href="parceiros.php">Parcerias</a><a href="index.php#lojas">Lojas</a></div>
            <div><h4>Conta</h4><a href="login.php">Entrar</a><a href="registro.php">Pedir acesso</a><a href="about.php">Sobre o projeto</a></div>
        </div>
        <div class="copy"><?= tx('foot_copy') ?></div>
    </footer>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <!-- Dados vindos do painel (peças e parceiros) -->
    <script>window.LAM_DATA = <?= json_encode($lamData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>

    <!-- Leaflet tem de carregar ANTES do teu script -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script src="src/animations.js"></script>
    <script src="src/cores.js"></script>
</body>
</html>