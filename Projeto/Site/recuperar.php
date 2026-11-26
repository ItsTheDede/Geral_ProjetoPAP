<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/empresa.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

empresaGarantirVerificacao($conn);
$conn->query(
    'CREATE TABLE IF NOT EXISTS password_resets (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        account_type VARCHAR(10) NOT NULL,
        account_id INT NOT NULL,
        email_hash CHAR(64) NOT NULL,
        token_hash CHAR(64) NOT NULL,
        ip_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_password_resets_token (token_hash),
        INDEX idx_password_resets_email_time (email_hash, created_at),
        INDEX idx_password_resets_ip_time (ip_hash, created_at),
        INDEX idx_password_resets_account (account_type, account_id, used_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);
$conn->query(
    'DELETE FROM password_resets
     WHERE expires_at < NOW() OR (used_at IS NOT NULL AND used_at < DATE_SUB(NOW(), INTERVAL 1 DAY))
     LIMIT 500'
);
$conn->query(
    'CREATE TABLE IF NOT EXISTS password_reset_attempts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        email_hash CHAR(64) NOT NULL,
        ip_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        INDEX idx_reset_attempt_email_time (email_hash, created_at),
        INDEX idx_reset_attempt_ip_time (ip_hash, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

function enviarEmailRecuperacao(string $destinatario, string $url): void
{
    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('Dependências Composer em falta. Executa composer install.');
    }
    require_once $autoload;

    $utilizadorSmtp = (string)getenv('LAM_SMTP_USERNAME');
    $passwordSmtp = (string)getenv('LAM_SMTP_PASSWORD');
    $remetente = (string)(getenv('LAM_SMTP_FROM') ?: $utilizadorSmtp);
    if ($utilizadorSmtp === '' || $passwordSmtp === '' || !filter_var($remetente, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Configuração SMTP incompleta. Define LAM_SMTP_USERNAME, LAM_SMTP_PASSWORD e LAM_SMTP_FROM.');
    }

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = (string)(getenv('LAM_SMTP_HOST') ?: 'smtp.gmail.com');
    $mail->SMTPAuth = true;
    $mail->Username = $utilizadorSmtp;
    $mail->Password = $passwordSmtp;
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int)(getenv('LAM_SMTP_PORT') ?: 587);
    $mail->Timeout = 15;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($remetente, 'LAM · Peças auto');
    $mail->addAddress($destinatario);
    $mail->isHTML(true);
    $mail->Subject = 'Recuperação da palavra-passe LAM';
    $mail->Body = '<p>Recebemos um pedido para alterar a palavra-passe da tua conta LAM.</p>'
        . '<p><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">Criar nova palavra-passe</a></p>'
        . '<p>Este link é válido durante 30 minutos e só pode ser utilizado uma vez. Se não fizeste este pedido, ignora esta mensagem.</p>';
    $mail->AltBody = "Recebemos um pedido para alterar a palavra-passe da tua conta LAM.\n"
        . "Abre este link em 30 minutos: $url\n"
        . 'Se não fizeste este pedido, ignora esta mensagem.';
    $mail->send();
}

$erro = '';
$mensagem = '';
$tokenRecebido = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (is_string($_POST['token'] ?? null) ? $_POST['token'] : '')
    : (is_string($_GET['token'] ?? null) ? $_GET['token'] : '');
$tokenValidoFormato = (bool)preg_match('/\A[a-f0-9]{64}\z/', $tokenRecebido);
$mostrarFormularioPassword = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || !is_string($_POST['csrf']) || !csrfValido()) {
        http_response_code(403);
        $erro = 'Sessão expirada. Atualiza a página e tenta novamente.';
    } elseif ($tokenRecebido !== '') {
        if (!$tokenValidoFormato) {
            $erro = 'Este link de recuperação é inválido ou já expirou.';
        } else {
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $confirmar = is_string($_POST['confirmar'] ?? null) ? $_POST['confirmar'] : '';
            if (strlen($password) < 8) {
                $erro = 'A palavra-passe deve ter pelo menos 8 caracteres.';
            } elseif ($password !== $confirmar) {
                $erro = 'As palavras-passe não coincidem.';
            } else {
                $tokenHash = hash('sha256', $tokenRecebido);
                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare(
                        'SELECT id, account_type, account_id
                         FROM password_resets
                         WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                         LIMIT 1 FOR UPDATE'
                    );
                    $stmt->bind_param('s', $tokenHash);
                    $stmt->execute();
                    $reset = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if (!$reset) {
                        $conn->rollback();
                        $erro = 'Este link de recuperação é inválido ou já expirou.';
                    } else {
                        $tabelas = ['cliente' => 'clientes', 'empresa' => 'empresas'];
                        $tabela = $tabelas[$reset['account_type']] ?? '';
                        if ($tabela === '') {
                            throw new RuntimeException('Tipo de conta inesperado num pedido de recuperação.');
                        }

                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $accountId = (int)$reset['account_id'];
                        $accountType = (string)$reset['account_type'];
                        $stmt = $conn->prepare("UPDATE `$tabela` SET password_hash = ? WHERE id = ?");
                        $stmt->bind_param('si', $hash, $accountId);
                        $stmt->execute();
                        $contaAtualizada = $stmt->affected_rows === 1;
                        $stmt->close();
                        if (!$contaAtualizada) {
                            throw new RuntimeException('A conta associada ao pedido de recuperação já não existe.');
                        }

                        $stmt = $conn->prepare(
                            'UPDATE password_resets SET used_at = NOW()
                             WHERE account_type = ? AND account_id = ? AND used_at IS NULL'
                        );
                        $stmt->bind_param('si', $accountType, $accountId);
                        $stmt->execute();
                        $stmt->close();
                        $conn->commit();
                        $_SESSION['registo_sucesso'] = 'Palavra-passe atualizada. Já podes iniciar sessão.';
                        header('Location: login.php');
                        exit;
                    }
                } catch (Throwable $e) {
                    $conn->rollback();
                    error_log('Recuperação de palavra-passe: ' . $e->getMessage());
                    http_response_code(500);
                    $erro = 'Não foi possível atualizar a palavra-passe. Tenta novamente mais tarde.';
                }
            }
        }
    } else {
        $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Indica um endereço de email válido.';
        } else {
            $mensagem = 'Se existir uma conta associada a este email, receberás uma mensagem com os próximos passos.';
            $emailHash = hash('sha256', $email);
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            $ipHash = hash('sha256', $ip);

            try {
                $conn->query('DELETE FROM password_reset_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 500');
                $stmt = $conn->prepare(
                    'SELECT COUNT(*) AS total FROM password_reset_attempts
                     WHERE email_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
                );
                $stmt->bind_param('s', $emailHash);
                $stmt->execute();
                $pedidosEmail = (int)$stmt->get_result()->fetch_assoc()['total'];
                $stmt->close();

                $stmt = $conn->prepare(
                    'SELECT COUNT(*) AS total FROM password_reset_attempts
                     WHERE ip_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
                );
                $stmt->bind_param('s', $ipHash);
                $stmt->execute();
                $pedidosIp = (int)$stmt->get_result()->fetch_assoc()['total'];
                $stmt->close();

                $stmt = $conn->prepare('INSERT INTO password_reset_attempts (email_hash, ip_hash) VALUES (?, ?)');
                $stmt->bind_param('ss', $emailHash, $ipHash);
                $stmt->execute();
                $stmt->close();

                if ($pedidosEmail < 3 && $pedidosIp < 10) {
                    $contas = [];
                    foreach (['empresa' => 'empresas', 'cliente' => 'clientes'] as $tipo => $tabela) {
                        $stmt = $conn->prepare("SELECT id FROM `$tabela` WHERE LOWER(email) = ? LIMIT 1");
                        $stmt->bind_param('s', $email);
                        $stmt->execute();
                        $id = $stmt->get_result()->fetch_assoc()['id'] ?? null;
                        $stmt->close();
                        if ($id !== null) {
                            $contas[] = ['tipo' => $tipo, 'id' => (int)$id];
                        }
                    }

                    if (count($contas) === 1) {
                        $baseUrl = rtrim((string)getenv('LAM_APP_URL'), '/');
                        $urlInfo = parse_url($baseUrl);
                        $scheme = is_array($urlInfo) ? ($urlInfo['scheme'] ?? '') : '';
                        $host = is_array($urlInfo) ? strtolower($urlInfo['host'] ?? '') : '';
                        $hostLocal = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
                        if ($baseUrl === '' || !is_array($urlInfo)
                            || !in_array($scheme, ['http', 'https'], true)
                            || empty($host)
                            || isset($urlInfo['user']) || isset($urlInfo['pass'])
                            || isset($urlInfo['query']) || isset($urlInfo['fragment'])
                            || ($scheme !== 'https' && !$hostLocal)) {
                            throw new RuntimeException('Define LAM_APP_URL com a URL HTTPS pública do projeto.');
                        }

                        $token = bin2hex(random_bytes(32));
                        $tokenHash = hash('sha256', $token);
                        $conta = $contas[0];
                        $stmt = $conn->prepare(
                            'UPDATE password_resets SET used_at = NOW()
                             WHERE account_type = ? AND account_id = ? AND used_at IS NULL'
                        );
                        $stmt->bind_param('si', $conta['tipo'], $conta['id']);
                        $stmt->execute();
                        $stmt->close();

                        $stmt = $conn->prepare(
                            'INSERT INTO password_resets (account_type, account_id, email_hash, token_hash, ip_hash, expires_at)
                             VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
                        );
                        $stmt->bind_param('sisss', $conta['tipo'], $conta['id'], $emailHash, $tokenHash, $ipHash);
                        $stmt->execute();
                        $stmt->close();

                        $url = $baseUrl . '/recuperar.php?token=' . rawurlencode($token);
                        try {
                            enviarEmailRecuperacao($email, $url);
                        } catch (Throwable $e) {
                            $stmt = $conn->prepare('DELETE FROM password_resets WHERE token_hash = ?');
                            $stmt->bind_param('s', $tokenHash);
                            $stmt->execute();
                            $stmt->close();
                            throw $e;
                        }
                    }
                }
            } catch (Throwable $e) {
                error_log('Envio de recuperação de palavra-passe: ' . $e->getMessage());
            }
        }
    }
}

if ($tokenRecebido !== '') {
    if (!$tokenValidoFormato) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $erro === '') {
            $erro = 'Este link de recuperação é inválido ou já expirou.';
        }
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST' || $erro !== '') {
        $tokenHash = hash('sha256', $tokenRecebido);
        $stmt = $conn->prepare(
            'SELECT id FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $mostrarFormularioPassword = (bool)$stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$mostrarFormularioPassword && $erro === '') {
            $erro = 'Este link de recuperação é inválido ou já expirou.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recuperar palavra-passe · LAM</title>
    <script>try{var d=document.documentElement,t=localStorage.getItem('lisam-theme'),c=localStorage.getItem('lisam-cor');if(t)d.dataset.theme=t;if(c)d.dataset.cor=c}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="src/backgroud.css">
</head>
<body>
<header class="top">
    <div class="top-inner">
        <a href="index.php" class="brand"><span class="mark"></span><span>L<b>AM</b></span></a>
        <nav><a href="index.php">Início</a><a href="login.php" class="cta">Entrar</a></nav>
    </div>
</header>
<main class="login-page">
    <div class="login-side"><div><h1>Recupera o acesso à <span class="gtext">tua conta</span>.</h1></div></div>
    <div class="form-wrap">
        <section class="card">
            <?php if ($mostrarFormularioPassword): ?>
                <h2>Criar nova palavra-passe</h2>
                <p class="sub">Escolhe uma palavra-passe nova com pelo menos 8 caracteres.</p>
                <form method="post" action="recuperar.php">
                    <?= csrfCampo() ?>
                    <input type="hidden" name="token" value="<?= h($tokenRecebido) ?>">
                    <div class="campo"><label for="password">Nova palavra-passe</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required></div>
                    <div class="campo"><label for="confirmar">Confirmar palavra-passe</label><input id="confirmar" name="confirmar" type="password" autocomplete="new-password" minlength="8" required></div>
                    <?php if ($erro): ?><p class="erro" style="display:block" role="alert"><?= h($erro) ?></p><?php endif; ?>
                    <button class="entrar" type="submit">Guardar palavra-passe</button>
                </form>
            <?php elseif ($tokenRecebido !== ''): ?>
                <h2>Link inválido ou expirado</h2>
                <?php if ($erro): ?><p class="erro" style="display:block" role="alert"><?= h($erro) ?></p><?php endif; ?>
                <p><a href="recuperar.php">Pedir um novo link</a></p>
            <?php else: ?>
                <h2>Recuperar palavra-passe</h2>
                <p class="sub">Indica o email associado à tua conta. Se existir, enviaremos um link de recuperação.</p>
                <?php if ($mensagem): ?><p class="ok" style="display:block" role="status"><?= h($mensagem) ?></p><?php endif; ?>
                <form method="post" action="recuperar.php">
                    <?= csrfCampo() ?>
                    <div class="campo"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required></div>
                    <?php if ($erro): ?><p class="erro" style="display:block" role="alert"><?= h($erro) ?></p><?php endif; ?>
                    <button class="entrar" type="submit">Enviar link</button>
                </form>
                <p class="novo"><a href="login.php">Voltar ao início de sessão</a></p>
            <?php endif; ?>
        </section>
    </div>
</main>
<script src="src/animations.js"></script>
</body>
</html>
