<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/empresa.php';

if (!eAdmin()) {
    http_response_code(utilizadorAutenticado() ? 403 : 401);
    exit('Sem permissão para verificar empresas.');
}

empresaGarantirVerificacao($conn);
$mensagem = $_SESSION['empresa_verificacao_flash'] ?? null;
unset($_SESSION['empresa_verificacao_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || !is_string($_POST['csrf']) || !csrfValido()) {
        http_response_code(403);
        exit('Pedido inválido. Atualiza a página e tenta novamente.');
    }

    $empresaId = filter_var($_POST['empresa_id'] ?? '', FILTER_VALIDATE_INT);
    $estado = is_string($_POST['estado'] ?? null) ? $_POST['estado'] : '';
    if (!$empresaId || !in_array($estado, ['pendente', 'verificada', 'rejeitada'], true)) {
        http_response_code(400);
        exit('Empresa ou estado inválido.');
    }

    $stmt = $conn->prepare('UPDATE empresas SET estado_verificacao = ? WHERE id = ?');
    $stmt->bind_param('si', $estado, $empresaId);
    $stmt->execute();
    $atualizada = $stmt->affected_rows === 1;
    $stmt->close();
    if (!$atualizada) {
        $stmt = $conn->prepare('SELECT id FROM empresas WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $empresaId);
        $stmt->execute();
        $existe = (bool)$stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$existe) {
            http_response_code(404);
            exit('A empresa indicada não existe.');
        }
    }

    $_SESSION['empresa_verificacao_flash'] = 'Estado da empresa atualizado.';
    header('Location: verificar_empresas.php');
    exit;
}

$empresas = $conn->query(
    'SELECT id, nome_empresa, nif, tipo_empresa, email, estado_verificacao, criado_em
     FROM empresas ORDER BY FIELD(estado_verificacao, "pendente", "verificada", "rejeitada"), criado_em DESC'
)->fetch_all(MYSQLI_ASSOC);
$rotulosEstado = ['pendente' => 'Pendente', 'verificada' => 'Verificada', 'rejeitada' => 'Rejeitada'];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Verificação de empresas · LAM</title>
    <script>try{var d=document.documentElement,t=localStorage.getItem('lisam-theme'),c=localStorage.getItem('lisam-cor');if(t)d.dataset.theme=t;if(c)d.dataset.cor=c}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="src/backgroud.css">
    <style>
        .verif-main{padding:40px 0 80px}
        .verif-box{background:var(--card);border:2px solid var(--edge);border-radius:var(--r);box-shadow:var(--shadow);padding:22px}
        .verif-box h1{margin-top:0}
        .verif-note{padding:14px;background:var(--soft);border-left:4px solid var(--brand);margin-bottom:20px}
        .verif-table-wrap{overflow-x:auto}
        .verif-table{width:100%;border-collapse:collapse}
        .verif-table th,.verif-table td{text-align:left;padding:12px 10px;border-bottom:1px solid var(--line);vertical-align:middle}
        .verif-table th{font-size:.8rem;color:var(--muted);text-transform:uppercase}
        .verif-actions{display:flex;gap:8px;flex-wrap:wrap}
        .verif-actions form{margin:0}
        .verif-message{padding:12px 16px;border:2px solid var(--ok);margin-bottom:18px;border-radius:var(--r)}
        @media(max-width:700px){.verif-box{padding:14px}.verif-table{min-width:720px}}
    </style>
</head>
<body>
<header class="top">
    <div class="top-inner">
        <a href="painel.php" class="brand"><span class="mark"></span><span>L<b>AM</b></span></a>
        <nav><a href="painel.php">Painel de administração</a><a href="logout.php" class="cta">Terminar sessão</a></nav>
    </div>
</header>
<main class="wrap verif-main">
    <section class="verif-box">
        <h1>Verificação de empresas</h1>
        <p class="verif-note">Antes de aprovar, confirma por contacto direto a posse do email, o NIF e a autorização do representante. Só empresas verificadas podem iniciar sessão no painel empresarial e publicar produtos.</p>
        <?php if ($mensagem): ?><p class="verif-message" role="status"><?= h($mensagem) ?></p><?php endif; ?>
        <?php if (!$empresas): ?>
            <p>Ainda não existem contas empresariais.</p>
        <?php else: ?>
            <div class="verif-table-wrap">
                <table class="verif-table">
                    <thead><tr><th>Empresa</th><th>NIF</th><th>Contacto</th><th>Estado</th><th>Ações</th></tr></thead>
                    <tbody>
                    <?php foreach ($empresas as $empresa): ?>
                        <tr>
                            <td><strong><?= h($empresa['nome_empresa']) ?></strong><br><?= h($empresa['tipo_empresa'] ?? '') ?></td>
                            <td><?= h($empresa['nif']) ?></td>
                            <td><?= h($empresa['email']) ?></td>
                            <td><?= h($rotulosEstado[$empresa['estado_verificacao']] ?? 'Pendente') ?></td>
                            <td><div class="verif-actions">
                                <?php foreach (['verificada' => 'Aprovar', 'rejeitada' => 'Rejeitar', 'pendente' => 'Pôr pendente'] as $novoEstado => $rotulo): ?>
                                    <?php if ($empresa['estado_verificacao'] !== $novoEstado): ?>
                                        <form method="post">
                                            <?= csrfCampo() ?>
                                            <input type="hidden" name="empresa_id" value="<?= (int)$empresa['id'] ?>">
                                            <input type="hidden" name="estado" value="<?= h($novoEstado) ?>">
                                            <button class="btn <?= $novoEstado === 'rejeitada' ? 'btn-ghost' : 'btn-primary' ?>" type="submit"><?= h($rotulo) ?></button>
                                        </form>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<script src="src/animations.js"></script>
</body>
</html>
