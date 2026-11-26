<?php
/* =========================================================
   painel.php · Painel de administração do LAM (v2)
   Visão geral · Imagens · Textos · Peças · Parceiros
   Base de dados (ver/editar/inserir/apagar/exportar) · Consola SQL
   Editor de ficheiros · Definições
   Dados do painel: data/site.json · admins: data/admins.json · BD: data/db.json
   ========================================================= */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';   // sessão do site + eAdmin()

/* Interruptores de segurança: põe false para desligar uma ferramenta */
const PERMITIR_SQL      = true;
const PERMITIR_FICHEIROS = true;

const RAIZ    = __DIR__;
const DATA    = RAIZ . '/data';
const IMGDIR  = RAIZ . '/assets/images';
const PASTAS  = ['parcerias' => 'Logótipos', 'social' => 'Fotos / hero', 'produtos' => 'Fotos de peças', 'geral' => 'Geral'];
const CATS    = ['Motor','Travagem','Suspensão','Elétrica','Arrefecimento','Iluminação','Pneus','Carroçaria'];
const ESTADOS = ['Novo','Usado','Recondicionado'];
const MIMES   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
const POR_PAG = 25;

require_once RAIZ . '/includes/textos.php';

/* ---------- Utilitários ---------- */
if (!function_exists('h')) { function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
function u(string $p): string { return implode('/', array_map('rawurlencode', explode('/', $p))); }
function ler(string $f, $def = []) { $p = DATA . "/$f"; return is_file($p) ? (json_decode((string)file_get_contents($p), true) ?? $def) : $def; }
function gravar(string $f, $d): void { file_put_contents(DATA . "/$f", json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX); }
function aviso(string $m, string $t = 'ok'): void { $_SESSION['flash'] = [$t, $m]; }
function ir(string $url) { header("Location: $url"); exit; }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function tok(): string { return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">'; }
function site(): array { $d = ler('site.json', []); if (!is_array($d)) $d = []; return $d + ['settings' => [], 'pecas' => [], 'parceiros' => [], 'textos' => []]; }

if (!is_dir(DATA)) mkdir(DATA, 0755, true);
if (!is_file(DATA . '/.htaccess')) file_put_contents(DATA . '/.htaccess', "Require all denied\nDeny from all\n");
foreach (PASTAS as $k => $_) if (!is_dir(IMGDIR . "/$k")) mkdir(IMGDIR . "/$k", 0755, true);

/* ---------- Imagens ---------- */
function imagens(): array {
  $out = [];
  foreach (PASTAS as $k => $_) {
    $fs = glob(IMGDIR . "/$k/*.{jpg,jpeg,png,webp,gif,svg,JPG,JPEG,PNG,WEBP,GIF,SVG}", GLOB_BRACE) ?: [];
    foreach ($fs as $f) $out[] = ['pasta' => $k, 'nome' => basename($f), 'path' => "assets/images/$k/" . basename($f), 'kb' => (int)round(filesize($f) / 1024)];
  }
  return $out;
}
function caminhoSeguro(string $rel): ?string {
  if (!preg_match('#^assets/images/(' . implode('|', array_keys(PASTAS)) . ')/[^/\\\\]+$#', $rel)) return null;
  $p = RAIZ . '/' . $rel; return is_file($p) ? $p : null;
}
function slug(string $s): string {
  $s = @iconv('UTF-8', 'ASCII//TRANSLIT', pathinfo($s, PATHINFO_FILENAME)) ?: 'img';
  return trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-') ?: 'img';
}
function selImg(string $nome, string $atual, array $imgs, string $pasta = ''): string {
  $o = '<option value="">— nenhuma —</option>';
  foreach ($imgs as $i) {
    if ($pasta && $i['pasta'] !== $pasta && $i['path'] !== $atual) continue;
    $o .= '<option value="' . h($i['path']) . '"' . ($i['path'] === $atual ? ' selected' : '') . '>' . h($i['pasta'] . '/' . $i['nome']) . '</option>';
  }
  return '<div class="selimg"><select name="' . h($nome) . '" onchange="prevImg(this)">' . $o . '</select><img alt="" src="' . ($atual ? h(u($atual)) : '') . '"' . ($atual ? '' : ' hidden') . '></div>';
}

/* ---------- Base de dados ---------- */
function db(): ?PDO {
  static $pdo = false;
  if ($pdo !== false) return $pdo;
  $pdo = null; $c = ler('db.json', []);
  if (!empty($c['db'])) {
    try {
      $pdo = new PDO('mysql:host=' . ($c['host'] ?: 'localhost') . ';dbname=' . $c['db'] . ';charset=utf8mb4', (string)($c['user'] ?? 'root'), (string)($c['pass'] ?? ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    } catch (Throwable $e) { $GLOBALS['dberr'] = $e->getMessage(); }
  }
  return $pdo;
}
function q(string $id): string { return '`' . str_replace('`', '``', $id) . '`'; }
function tabelas(PDO $p): array { return $p->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN); }
function colunas(PDO $p, string $t): array { return $p->query('SHOW COLUMNS FROM ' . q($t))->fetchAll(); }
function pkcol(array $cols): ?string { $k = array_values(array_filter($cols, fn($c) => $c['Key'] === 'PRI')); return count($k) === 1 ? $k[0]['Field'] : null; }
function mascarar(string $n): bool { return (bool)preg_match('/pass|hash|senha|token/i', $n); }
function cifrar(string $n): bool { return (bool)preg_match('/pass|senha/i', $n); }
function cel($v, string $n): string {
  if ($v === null) return '<i style="opacity:.5">NULL</i>';
  if (mascarar($n)) return '••••••';
  $v = (string)$v; return h(mb_strlen($v) > 70 ? mb_substr($v, 0, 70) . '…' : $v);
}

/* ---------- Ficheiros editáveis ---------- */
function ficheiros(): array {
  $ok = ['php','css','js','html','htm','json','txt','md','htaccess'];
  $skip = ['data','assets','vendor','node_modules','.git','uploads'];
  $out = [];
  $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator(RAIZ, FilesystemIterator::SKIP_DOTS),
    function ($f) use ($skip) { return $f->isDir() ? !in_array($f->getFilename(), $skip, true) : true; }));
  foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(RAIZ) + 1));
    if (!in_array(strtolower($f->getExtension()), $ok, true) || $rel === 'painel.php') continue;
    $out[] = $rel;
  }
  sort($out); return $out;
}

/* ---------- Autenticação ---------- */
/* Primeiro admin: só a partir do próprio computador (localhost) e só se ainda não houver lista */
$emailSessao = strtolower(trim((string)($_SESSION['user_email'] ?? '')));
if (!is_file(DATA . '/admins.json') && $emailSessao !== '' && utilizadorAutenticado() && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
  gravar('admins.json', [$emailSessao]);
}
$estado = eAdmin() ? 'ok' : 'negado';
if ($estado === 'negado') {
  if (!utilizadorAutenticado()) ir('login.php');
  http_response_code(403);
}

/* exportar CSV (GET) */
if ($estado === 'ok' && isset($_GET['csv']) && ($pdo = db())) {
  $tn = (string)$_GET['csv'];
  if (in_array($tn, tabelas($pdo), true)) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/\W+/', '_', $tn) . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); $prim = true;
    $st = $pdo->query('SELECT * FROM ' . q($tn));
    while ($r = $st->fetch()) { if ($prim) { fputcsv($o, array_keys($r), ',', '"', '\\'); $prim = false; } fputcsv($o, $r, ',', '"', '\\'); }
    exit;
  }
}

/* ---------- POST ---------- */
$semRedirect = false; $sqlRes = null; $sqlTxt = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Pedido inválido.'); }
  $a = (string)($_POST['a'] ?? '');

  if ($estado !== 'ok') { http_response_code(403); exit('Sem permissão.'); }

  $S = site(); $sec = 'inicio'; $extra = '';

  try {
    if ($a === 'upload') {
      $sec = 'imagens';
      $pasta = array_key_exists($_POST['pasta'] ?? '', PASTAS) ? $_POST['pasta'] : 'geral';
      $n = 0; $f = $_FILES['imgs'] ?? null;
      if ($f && is_array($f['name'])) foreach ($f['name'] as $i => $nome) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if ($f['error'][$i] !== UPLOAD_ERR_OK || $f['size'][$i] > 5 * 1024 * 1024) { aviso("«$nome» falhou (máx. 5 MB).", 'err'); continue; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'][$i]);
        if (!isset(MIMES[$mime]) || !@getimagesize($f['tmp_name'][$i])) { aviso("«$nome» não é uma imagem válida.", 'err'); continue; }
        $dest = slug($nome) . '-' . bin2hex(random_bytes(3)) . '.' . MIMES[$mime];
        if (move_uploaded_file($f['tmp_name'][$i], IMGDIR . "/$pasta/$dest")) $n++;
      }
      if ($n) aviso("$n imagem(ns) carregada(s).");
    }
    elseif ($a === 'apagar_img') { $sec = 'imagens'; $p = caminhoSeguro((string)($_POST['path'] ?? '')); if ($p && unlink($p)) aviso('Imagem apagada.'); }

    elseif ($a === 'textos') {
      $sec = 'textos'; $novo = [];
      foreach (textos_def() as $g) foreach ($g as $k => $d) {
        $v = trim(str_replace("\r\n", "\n", (string)($_POST['t'][$k] ?? '')));
        if ($v !== '' && $v !== $d[1]) $novo[$k] = $v;
      }
      $S['textos'] = $novo; gravar('site.json', $S); aviso('Textos guardados. (Campos vazios voltam ao texto original.)');
    }

    elseif ($a === 'peca') {
      $sec = 'pecas'; $id = $_POST['id'] ?: bin2hex(random_bytes(4));
      $novo = ['id' => $id, 'titulo' => trim($_POST['titulo']), 'ref' => strtoupper(trim($_POST['ref'])),
        'cat' => in_array($_POST['cat'], CATS, true) ? $_POST['cat'] : CATS[0], 'loja' => trim($_POST['loja']),
        'preco' => max(0, (float)str_replace(',', '.', $_POST['preco'])),
        'estado' => in_array($_POST['estado'], ESTADOS, true) ? $_POST['estado'] : 'Novo',
        'img' => caminhoSeguro((string)$_POST['img']) ? $_POST['img'] : ''];
      if ($novo['titulo'] === '' || $novo['ref'] === '') { aviso('Título e referência são obrigatórios.', 'err'); ir('painel.php?s=pecas'); }
      $S['pecas'] = array_values(array_filter($S['pecas'], fn($x) => $x['id'] !== $id)); $S['pecas'][] = $novo;
      gravar('site.json', $S); aviso('Peça guardada.');
    }
    elseif ($a === 'peca_apagar') { $sec = 'pecas'; $S['pecas'] = array_values(array_filter($S['pecas'], fn($x) => $x['id'] !== $_POST['id'])); gravar('site.json', $S); aviso('Peça apagada.'); }

    elseif ($a === 'parceiro') {
      $sec = 'parceiros'; $id = $_POST['id'] ?: bin2hex(random_bytes(4));
      $novo = ['id' => $id, 'nome' => trim($_POST['nome']), 'sigla' => strtoupper(substr(trim($_POST['sigla']), 0, 3)),
        'cor' => in_array($_POST['cor'], ['c1','c2','c3'], true) ? $_POST['cor'] : 'c1',
        'desc' => trim($_POST['desc']), 'local' => trim($_POST['local']), 'nota' => trim($_POST['nota']) ?: '4.5',
        'logo' => caminhoSeguro((string)$_POST['logo']) ? $_POST['logo'] : ''];
      if ($novo['nome'] === '') { aviso('O nome é obrigatório.', 'err'); ir('painel.php?s=parceiros'); }
      $S['parceiros'] = array_values(array_filter($S['parceiros'], fn($x) => $x['id'] !== $id)); $S['parceiros'][] = $novo;
      gravar('site.json', $S); aviso('Parceiro guardado.');
    }
    elseif ($a === 'parceiro_apagar') { $sec = 'parceiros'; $S['parceiros'] = array_values(array_filter($S['parceiros'], fn($x) => $x['id'] !== $_POST['id'])); gravar('site.json', $S); aviso('Parceiro apagado.'); }

    elseif ($a === 'settings') {
      $sec = 'definicoes';
      foreach (['fotoHero', 'logoMarca'] as $k) { $v = (string)($_POST[$k] ?? ''); $S['settings'][$k] = caminhoSeguro($v) ? $v : ''; }
      gravar('site.json', $S); aviso('Definições guardadas.');
    }
    elseif ($a === 'admin_add') {
      $sec = 'definicoes'; $em = strtolower(trim((string)$_POST['email']));
      if (!filter_var($em, FILTER_VALIDATE_EMAIL)) aviso('Email inválido.', 'err');
      else { $l = adminsLista(); if (!in_array($em, $l, true)) { $l[] = $em; gravar('admins.json', $l); } aviso('Administrador adicionado.'); }
    }
    elseif ($a === 'admin_rem') {
      $sec = 'definicoes'; $em = strtolower(trim((string)$_POST['email'])); $l = adminsLista();
      if (count($l) <= 1) aviso('Tem de existir pelo menos um administrador.', 'err');
      else { gravar('admins.json', array_values(array_filter($l, fn($x) => $x !== $em))); aviso('Administrador removido.'); }
    }

    /* ----- Base de dados ----- */
    elseif ($a === 'dbcfg') {
      $sec = 'db';
      $c = ['host' => trim($_POST['host']) ?: 'localhost', 'db' => trim($_POST['db']), 'user' => trim($_POST['user']), 'pass' => (string)$_POST['pass']];
      new PDO("mysql:host={$c['host']};dbname={$c['db']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
      gravar('db.json', $c); aviso('Ligação à base de dados guardada.');
    }
    elseif ($a === 'dbdesligar') { $sec = 'db'; @unlink(DATA . '/db.json'); aviso('Ligação removida.'); }
    elseif ($a === 'db_guardar' || $a === 'db_apagar') {
      $sec = 'db'; $pdo = db(); $tn = (string)$_POST['t'];
      if (!$pdo || !in_array($tn, tabelas($pdo), true)) throw new Exception('Tabela inválida.');
      $extra = '&t=' . urlencode($tn);
      $cols = colunas($pdo, $tn); $pk = pkcol($cols); $orig = (string)($_POST['pk'] ?? '');
      if ($a === 'db_apagar') {
        if (!$pk) throw new Exception('Esta tabela não tem chave primária única.');
        $pdo->prepare('DELETE FROM ' . q($tn) . ' WHERE ' . q($pk) . ' = ?')->execute([$orig]); aviso('Linha apagada.');
      } else {
        $set = []; $val = [];
        foreach ($cols as $c) {
          $n = $c['Field']; if (!isset($_POST['f'][$n])) continue;
          $v = (string)$_POST['f'][$n];
          if ($orig !== '' && $n === $pk) continue;
          if (stripos($c['Extra'], 'auto_increment') !== false && $v === '') continue;
          if (cifrar($n)) { if ($v === '') continue; $v = password_hash($v, PASSWORD_DEFAULT); }
          elseif ($orig === '' && $v === '') continue;
          $set[$n] = ($v === '' && $c['Null'] === 'YES') ? null : $v;
        }
        if (!$set) throw new Exception('Nada para guardar.');
        if ($orig !== '' && $pk) {
          $pdo->prepare('UPDATE ' . q($tn) . ' SET ' . implode(',', array_map(fn($n) => q($n) . '=?', array_keys($set))) . ' WHERE ' . q($pk) . '=?')->execute([...array_values($set), $orig]);
          aviso('Linha atualizada.');
        } else {
          $pdo->prepare('INSERT INTO ' . q($tn) . ' (' . implode(',', array_map('q', array_keys($set))) . ') VALUES (' . implode(',', array_fill(0, count($set), '?')) . ')')->execute(array_values($set));
          aviso('Linha inserida.');
        }
      }
    }
    elseif ($a === 'db_sql' && PERMITIR_SQL) {
      $sec = 'sql'; $semRedirect = true; $sqlTxt = (string)($_POST['sql'] ?? '');
      $pdo = db(); if (!$pdo) throw new Exception('Sem ligação à base de dados.');
      $st = $pdo->query($sqlTxt);
      $sqlRes = $st->columnCount() > 0 ? ['rows' => array_slice($st->fetchAll(), 0, 200)] : ['msg' => $st->rowCount() . ' linha(s) afetada(s).'];
    }

    /* ----- Ficheiros ----- */
    elseif ($a === 'ficheiro' && PERMITIR_FICHEIROS) {
      $sec = 'ficheiros'; $rel = (string)$_POST['f'];
      if (!in_array($rel, ficheiros(), true)) throw new Exception('Ficheiro não permitido.');
      $extra = '&f=' . urlencode($rel);
      if (!is_dir(DATA . '/backups')) mkdir(DATA . '/backups', 0755, true);
      copy(RAIZ . '/' . $rel, DATA . '/backups/' . str_replace('/', '__', $rel) . '.' . date('Ymd-His') . '.bak');
      file_put_contents(RAIZ . '/' . $rel, (string)$_POST['conteudo'], LOCK_EX);
      aviso("«$rel» guardado (cópia de segurança criada em data/backups).");
    }
  } catch (Throwable $e) { aviso('Erro: ' . $e->getMessage(), 'err'); if ($sec === 'sql') $sqlRes = ['err' => $e->getMessage()]; }

  if (!$semRedirect) ir("painel.php?s=$sec$extra");
}

/* ---------- Estado para o HTML ---------- */
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$NAV = [
  'Conteúdo' => ['inicio' => ['🏠', 'Visão geral'], 'imagens' => ['🖼️', 'Imagens'], 'textos' => ['✏️', 'Textos do site'], 'pecas' => ['⚙️', 'Peças'], 'parceiros' => ['🤝', 'Parceiros']],
  'Dados'    => ['db' => ['🗄️', 'Base de dados']] + (PERMITIR_SQL ? ['sql' => ['⌨️', 'Consola SQL']] : []),
  'Sistema'  => (PERMITIR_FICHEIROS ? ['ficheiros' => ['📁', 'Ficheiros do site']] : []) + ['definicoes' => ['🔧', 'Definições']],
];
$validas = []; foreach ($NAV as $g) foreach ($g as $k => $_) $validas[] = $k;
$sec = in_array($_GET['s'] ?? ($_POST['s'] ?? 'inicio'), $validas, true) ? ($_GET['s'] ?? 'inicio') : 'inicio';
if ($semRedirect) $sec = 'sql';
$titulos = []; foreach ($NAV as $g) foreach ($g as $k => $v) $titulos[$k] = $v[1];
$S = $estado === 'ok' ? site() : null;
$imgs = $estado === 'ok' ? imagens() : [];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title><?= $estado === 'ok' ? h($titulos[$sec]) . ' · ' : '' ?>Painel LAM</title>
<script>try{var d=document.documentElement,t=localStorage.getItem('lisam-theme'),c=localStorage.getItem('lisam-cor');if(t)d.dataset.theme=t;if(c)d.dataset.cor=c}catch(e){}</script>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;600;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="src/backgroud.css">
<style>
body{background:var(--bg2)}
.shell{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:100vh}
.side{background:var(--head);border-right:3px solid var(--edge);padding:18px 12px;position:sticky;top:0;height:100vh;overflow:auto;display:flex;flex-direction:column;gap:3px}
.side .brand{margin:0 6px 10px}
.side h6{margin:16px 10px 4px;font-size:11px;letter-spacing:.09em;text-transform:uppercase;color:var(--muted)}
.nv{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;text-decoration:none;font-weight:700;font-size:14px;color:var(--muted);border:2px solid transparent}
.nv:hover{background:var(--soft);color:var(--ink)}
.nv.on{background:var(--brand);color:var(--on);border-color:var(--edge)}
.side .fim{margin-top:auto;padding-top:14px;display:flex;gap:6px;flex-wrap:wrap}
.main{padding:28px clamp(16px,3vw,40px) 80px;max-width:1240px;width:100%}
.main>h1{margin:0 0 4px;font-size:clamp(26px,3.5vw,36px)}
.main>.sub{color:var(--muted);margin:0 0 22px}
.painel{background:var(--card);border:2px solid var(--edge);border-radius:var(--r);box-shadow:var(--shadow);padding:22px;margin-bottom:22px}
.painel h2{margin:0 0 14px;font-size:19px}
.painel.flat{padding:0;overflow:hidden}
.flash{padding:12px 16px;border:2px solid var(--ok);background:rgba(22,163,74,.12);color:var(--ok);border-radius:6px;font-weight:700;margin-bottom:18px;word-break:break-word}
.flash.err{border-color:var(--esgotado);background:rgba(220,38,38,.1);color:var(--esgotado)}
.row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0 14px}
.stat{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:22px}
.stat a{border:2px solid var(--edge);border-radius:var(--r);padding:16px;background:var(--card);text-decoration:none;color:var(--muted);font-size:13px;transition:.15s}
.stat a:hover{transform:translate(-2px,-2px);box-shadow:5px 5px 0 var(--brand)}
.stat b{display:block;font-size:28px;color:var(--ink);letter-spacing:-.03em}
.galeria{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:16px}
.thumb{border:2px solid var(--edge);border-radius:6px;overflow:hidden;background:var(--bg2);display:flex;flex-direction:column}
.thumb .im{height:120px;display:grid;place-items:center;background:repeating-conic-gradient(#8882 0 25%,transparent 0 50%) 0 0/16px 16px;font-size:12px;color:var(--muted)}
.thumb img{max-width:100%;max-height:100%;object-fit:contain}
.thumb .i{padding:8px 10px;font-size:12px;color:var(--muted);word-break:break-all}
.thumb .acoes{display:flex;gap:6px;padding:0 10px 10px;margin-top:auto}
.mini{font:inherit;font-size:12px;font-weight:700;padding:6px 10px;border:2px solid var(--edge);border-radius:6px;background:var(--card);color:var(--ink);cursor:pointer;text-decoration:none;display:inline-block}
.mini:hover{background:var(--brand);color:var(--on)} .mini.del:hover{background:var(--esgotado);color:#fff;border-color:var(--esgotado)}
.drop{display:block;border:3px dashed var(--edge);border-radius:8px;padding:30px 16px;text-align:center;cursor:pointer;background:var(--soft);color:var(--ink);margin-bottom:14px}
.drop.on{background:var(--brand);color:var(--on)} .drop input{display:none}
.selimg{display:flex;gap:10px;align-items:center} .selimg select{flex:1} .selimg img{width:46px;height:46px;object-fit:contain;border:2px solid var(--edge);border-radius:6px;background:#fff}
.campo textarea,textarea.cod{padding:12px 15px;border:2px solid var(--edge);border-radius:6px;background:var(--card);color:var(--ink);font:inherit;width:100%;resize:vertical}
textarea.cod{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px;line-height:1.5;min-height:420px;tab-size:2;white-space:pre}
.campo .tp{font-weight:400;color:var(--muted);font-size:11px;margin-left:6px}
.tabela img{width:38px;height:38px;object-fit:contain;border-radius:4px;background:#fff;border:1px solid var(--edge);vertical-align:middle}
.tabela td.acao{display:flex;gap:6px}
.tabela td{max-width:340px;overflow:hidden;text-overflow:ellipsis}
.pag{display:flex;gap:8px;align-items:center;margin-top:14px;flex-wrap:wrap}
.lojas{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px}
.lojas a{border:2px solid var(--edge);border-radius:var(--r);padding:16px;background:var(--card);text-decoration:none;color:var(--ink);font-weight:800;display:block}
.lojas a:hover{background:var(--brand);color:var(--on)} .lojas small{display:block;font-weight:400;color:var(--muted)} .lojas a:hover small{color:var(--on)}
.aviso{padding:12px 16px;border:2px dashed var(--baixo);color:var(--baixo);border-radius:6px;font-size:13px;margin-bottom:14px}
.login{max-width:420px;margin:12vh auto}
.fich{columns:2;column-gap:20px;font-size:13px;font-family:ui-monospace,Menlo,monospace}
.fich a{display:block;padding:3px 0;color:var(--link)}
@media(max-width:860px){.shell{grid-template-columns:1fr}.side{position:static;height:auto;flex-direction:row;flex-wrap:wrap;border-right:0;border-bottom:3px solid var(--edge)}.side h6{display:none}.side .fim{margin:0}.fich{columns:1}}
</style>
</head>
<body>
<?php if ($estado !== 'ok'): ?>
  <div class="login card">
    <h2>Sem permissão</h2>
    <p class="sub">A tua conta não tem acesso ao painel de administração.</p>
    <a class="btn btn-primary" href="index.php">Voltar ao site</a>
  </div>
<?php else: ?>
<div class="shell">
  <aside class="side">
    <a href="index.php" class="brand"><span class="mark" style="width:34px;height:34px"></span><span>L<b>AM</b></span></a>
    <a class="nv" href="verificar_empresas.php"><span>✓</span>Verificação de empresas</a>
    <?php foreach ($NAV as $grupo => $itens): if (!$itens) continue; ?>
      <h6><?= h($grupo) ?></h6>
      <?php foreach ($itens as $k => $v): ?><a class="nv <?= $sec === $k ? 'on' : '' ?>" href="?s=<?= $k ?>"><span><?= $v[0] ?></span><?= h($v[1]) ?></a><?php endforeach; ?>
    <?php endforeach; ?>
    <div class="fim">
      <a class="mini" href="index.php" target="_blank">Ver site ↗</a>
      <button class="mini" type="button" id="tm">🌓 Tema</button>
      <a class="mini del" href="logout.php">Sair</a>
    </div>
  </aside>

  <main class="main">
    <h1><?= h($titulos[$sec]) ?></h1>
    <p class="sub">Painel de administração do LAM</p>
    <?php if ($flash): ?><div class="flash <?= $flash[0] === 'err' ? 'err' : '' ?>"><?= h($flash[1]) ?></div><?php endif; ?>

<?php if ($sec === 'inicio'):
  $nTab = null; if ($pdo = db()) { try { $nTab = count(tabelas($pdo)); } catch (Throwable $e) {} }
  $nTxt = count($S['textos']); ?>
    <div class="stat">
      <a href="?s=imagens"><b><?= count($imgs) ?></b>Imagens</a>
      <a href="?s=textos"><b><?= $nTxt ?></b>Textos alterados</a>
      <a href="?s=pecas"><b><?= count($S['pecas']) ?></b>Peças no painel</a>
      <a href="?s=parceiros"><b><?= count($S['parceiros']) ?></b>Parceiros no painel</a>
      <a href="?s=db"><b><?= $nTab ?? '—' ?></b><?= $nTab === null ? 'BD por ligar' : 'Tabelas na BD' ?></a>
    </div>
    <section class="painel"><h2>Por onde começar</h2>
      <p><b>Imagens</b> → carrega fotos e logótipos. <b>Textos do site</b> → muda qualquer título ou parágrafo da página inicial. <b>Base de dados</b> → vê e edita utilizadores, reservas e tudo o resto. <b>Ficheiros do site</b> → edita o código (PHP, CSS, JS) com cópia de segurança automática.</p>
      <p style="color:var(--muted);font-size:13px">Peças e parceiros daqui só aparecem no site depois de aplicares as alterações ao <code>index.php</code> e <code>animations.js</code>.</p>
    </section>

<?php elseif ($sec === 'imagens'): ?>
    <section class="painel"><h2>Carregar imagens</h2>
      <form method="post" enctype="multipart/form-data"><?= tok() ?><input type="hidden" name="a" value="upload">
        <div class="campo" style="max-width:320px"><label>Guardar em</label>
          <select name="pasta"><?php foreach (PASTAS as $k => $n): ?><option value="<?= $k ?>"><?= h($n) ?> (<?= $k ?>)</option><?php endforeach; ?></select></div>
        <label class="drop" id="drop"><input type="file" name="imgs[]" id="fi" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
          <b>Arraste imagens para aqui</b><br><small>ou clique para escolher · JPG, PNG, WEBP, GIF · máx. 5 MB cada</small><div id="fn" style="margin-top:8px;font-weight:700"></div></label>
        <button class="btn btn-primary" type="submit">Carregar</button>
      </form>
    </section>
    <section class="painel"><h2>Biblioteca (<?= count($imgs) ?>)</h2>
      <?php if (!$imgs): ?><p class="vazio">Ainda não há imagens.</p><?php endif; ?>
      <div class="galeria">
      <?php foreach ($imgs as $i): ?>
        <div class="thumb"><div class="im"><img src="<?= h(u($i['path'])) ?>" alt="" loading="lazy" onerror="this.replaceWith(document.createTextNode('sem pré-visualização'))"></div>
          <div class="i"><b><?= h($i['pasta']) ?></b>/<?= h($i['nome']) ?><br><?= $i['kb'] ?> KB</div>
          <div class="acoes">
            <button type="button" class="mini" onclick="navigator.clipboard.writeText('<?= h($i['path']) ?>');this.textContent='Copiado ✓'">Copiar caminho</button>
            <form method="post" onsubmit="return confirm('Apagar esta imagem?')"><?= tok() ?><input type="hidden" name="a" value="apagar_img"><input type="hidden" name="path" value="<?= h($i['path']) ?>"><button class="mini del">🗑</button></form>
          </div></div>
      <?php endforeach; ?>
      </div>
    </section>

<?php elseif ($sec === 'textos'): ?>
    <p class="aviso">Só funciona depois de o <code>index.php</code> usar a função <code>tx('chave')</code> (já incluído no novo index.php). Apaga o conteúdo de um campo para voltar ao texto original.</p>
    <form method="post"><?= tok() ?><input type="hidden" name="a" value="textos">
    <?php foreach (textos_def() as $grupo => $campos): ?>
      <section class="painel"><h2><?= h($grupo) ?></h2><div class="row">
      <?php foreach ($campos as $k => $d): $v = tx_raw($k); ?>
        <div class="campo" style="<?= $d[2] === 'area' ? 'grid-column:1/-1' : '' ?>"><label><?= h($d[0]) ?></label>
          <?php if ($d[2] === 'area'): ?><textarea name="t[<?= h($k) ?>]" rows="3"><?= h($v) ?></textarea>
          <?php else: ?><input name="t[<?= h($k) ?>]" value="<?= h($v) ?>"><?php endif; ?></div>
      <?php endforeach; ?></div></section>
    <?php endforeach; ?>
      <button class="btn btn-primary" type="submit">Guardar todos os textos</button>
    </form>

<?php elseif ($sec === 'pecas'):
  $e = null; foreach ($S['pecas'] as $p) if ($p['id'] === ($_GET['edit'] ?? '')) $e = $p;
  $lojas = $S['parceiros'] ? array_column($S['parceiros'], 'nome') : ['Samiparts', 'Guipeças', 'Gamipeças']; ?>
    <section class="painel"><h2><?= $e ? 'Editar peça' : 'Nova peça' ?></h2>
      <form method="post"><?= tok() ?><input type="hidden" name="a" value="peca"><input type="hidden" name="id" value="<?= h($e['id'] ?? '') ?>">
        <div class="row">
          <div class="campo"><label>Título</label><input name="titulo" required value="<?= h($e['titulo'] ?? '') ?>"></div>
          <div class="campo"><label>Referência OEM</label><input name="ref" required value="<?= h($e['ref'] ?? '') ?>"></div>
          <div class="campo"><label>Categoria</label><select name="cat"><?php foreach (CATS as $c): ?><option <?= ($e['cat'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
          <div class="campo"><label>Loja</label><select name="loja"><?php foreach ($lojas as $n): ?><option <?= ($e['loja'] ?? '') === $n ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select></div>
          <div class="campo"><label>Preço (€)</label><input name="preco" inputmode="decimal" required value="<?= h($e['preco'] ?? '') ?>"></div>
          <div class="campo"><label>Estado</label><select name="estado"><?php foreach (ESTADOS as $c): ?><option <?= ($e['estado'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="campo"><label>Foto da peça</label><?= selImg('img', $e['img'] ?? '', $imgs, 'produtos') ?></div>
        <button class="btn btn-primary" type="submit">Guardar</button> <?php if ($e): ?><a class="btn btn-ghost" href="?s=pecas">Cancelar</a><?php endif; ?>
      </form></section>
    <section class="painel flat"><div class="tabela-wrap"><table class="tabela">
      <thead><tr><th></th><th>Peça</th><th>Ref.</th><th>Categoria</th><th>Loja</th><th>Estado</th><th class="r">Preço</th><th></th></tr></thead><tbody>
      <?php foreach ($S['pecas'] as $p): ?><tr>
        <td><?= $p['img'] ? '<img src="' . h(u($p['img'])) . '" alt="">' : '—' ?></td><td><?= h($p['titulo']) ?></td><td class="ref"><b><?= h($p['ref']) ?></b></td>
        <td><?= h($p['cat']) ?></td><td><?= h($p['loja']) ?></td><td><?= h($p['estado']) ?></td><td class="r preco-s"><?= number_format((float)$p['preco'], 2, ',', ' ') ?> €</td>
        <td class="acao"><a class="mini" href="?s=pecas&edit=<?= h($p['id']) ?>">Editar</a>
          <form method="post" onsubmit="return confirm('Apagar peça?')"><?= tok() ?><input type="hidden" name="a" value="peca_apagar"><input type="hidden" name="id" value="<?= h($p['id']) ?>"><button class="mini del">🗑</button></form></td></tr>
      <?php endforeach; if (!$S['pecas']): ?><tr><td colspan="8" class="vazio">Sem peças no painel. Enquanto estiver vazio, o site usa as peças de demonstração.</td></tr><?php endif; ?>
      </tbody></table></div></section>

<?php elseif ($sec === 'parceiros'):
  $e = null; foreach ($S['parceiros'] as $p) if ($p['id'] === ($_GET['edit'] ?? '')) $e = $p; ?>
    <section class="painel"><h2><?= $e ? 'Editar parceiro' : 'Novo parceiro' ?></h2>
      <form method="post"><?= tok() ?><input type="hidden" name="a" value="parceiro"><input type="hidden" name="id" value="<?= h($e['id'] ?? '') ?>">
        <div class="row">
          <div class="campo"><label>Nome</label><input name="nome" required value="<?= h($e['nome'] ?? '') ?>"></div>
          <div class="campo"><label>Sigla (até 3)</label><input name="sigla" maxlength="3" value="<?= h($e['sigla'] ?? '') ?>"></div>
          <div class="campo"><label>Cor</label><select name="cor"><?php foreach (['c1' => 'Azul', 'c2' => 'Rosa', 'c3' => 'Verde'] as $k => $n): ?><option value="<?= $k ?>" <?= ($e['cor'] ?? '') === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></div>
          <div class="campo"><label>Localidade</label><input name="local" value="<?= h($e['local'] ?? '') ?>"></div>
          <div class="campo"><label>Nota (ex.: 4.8)</label><input name="nota" value="<?= h($e['nota'] ?? '') ?>"></div>
        </div>
        <div class="campo"><label>Descrição</label><input name="desc" value="<?= h($e['desc'] ?? '') ?>"></div>
        <div class="campo"><label>Logótipo</label><?= selImg('logo', $e['logo'] ?? '', $imgs, 'parcerias') ?></div>
        <button class="btn btn-primary" type="submit">Guardar</button> <?php if ($e): ?><a class="btn btn-ghost" href="?s=parceiros">Cancelar</a><?php endif; ?>
      </form></section>
    <section class="painel flat"><div class="tabela-wrap"><table class="tabela">
      <thead><tr><th></th><th>Nome</th><th>Local</th><th>Descrição</th><th></th></tr></thead><tbody>
      <?php foreach ($S['parceiros'] as $p): ?><tr><td><?= $p['logo'] ? '<img src="' . h(u($p['logo'])) . '" alt="">' : h($p['sigla']) ?></td><td><b><?= h($p['nome']) ?></b></td><td><?= h($p['local']) ?></td><td><?= h($p['desc']) ?></td>
        <td class="acao"><a class="mini" href="?s=parceiros&edit=<?= h($p['id']) ?>">Editar</a>
          <form method="post" onsubmit="return confirm('Apagar parceiro?')"><?= tok() ?><input type="hidden" name="a" value="parceiro_apagar"><input type="hidden" name="id" value="<?= h($p['id']) ?>"><button class="mini del">🗑</button></form></td></tr>
      <?php endforeach; if (!$S['parceiros']): ?><tr><td colspan="5" class="vazio">Sem parceiros no painel. O site usa os de demonstração até adicionar o primeiro.</td></tr><?php endif; ?>
      </tbody></table></div></section>

<?php elseif ($sec === 'db'):
  $pdo = db();
  if (!$pdo):
    $c = ler('db.json', []) + ['host' => 'localhost', 'db' => '', 'user' => 'root', 'pass' => '']; ?>
    <section class="painel"><h2>Ligar à base de dados MySQL</h2>
      <?php if (!empty($GLOBALS['dberr'])): ?><div class="flash err">Não foi possível ligar: <?= h($GLOBALS['dberr']) ?></div><?php endif; ?>
      <p style="color:var(--muted)">Usa os mesmos dados do teu <code>includes/config.php</code>. No XAMPP o normal é utilizador <code>root</code> e palavra-passe vazia.</p>
      <form method="post" style="max-width:480px"><?= tok() ?><input type="hidden" name="a" value="dbcfg">
        <div class="campo"><label>Servidor</label><input name="host" value="<?= h($c['host']) ?>"></div>
        <div class="campo"><label>Nome da base de dados</label><input name="db" value="<?= h($c['db']) ?>" required></div>
        <div class="campo"><label>Utilizador</label><input name="user" value="<?= h($c['user']) ?>"></div>
        <div class="campo"><label>Palavra-passe</label><input type="password" name="pass" value="<?= h($c['pass']) ?>"></div>
        <button class="btn btn-primary" type="submit">Testar e guardar</button>
      </form></section>
  <?php else:
    $tabs = tabelas($pdo); $tn = (string)($_GET['t'] ?? '');
    if (!in_array($tn, $tabs, true)): ?>
    <section class="painel"><h2>Tabelas (<?= count($tabs) ?>)</h2>
      <div class="lojas">
      <?php foreach ($tabs as $t) { $n = '?'; try { $n = $pdo->query('SELECT COUNT(*) FROM ' . q($t))->fetchColumn(); } catch (Throwable $e) {} ?>
        <a href="?s=db&t=<?= urlencode($t) ?>"><?= h($t) ?><small><?= h($n) ?> linhas</small></a>
      <?php } ?>
      </div>
      <form method="post" style="margin-top:18px" onsubmit="return confirm('Remover a ligação guardada?')"><?= tok() ?><input type="hidden" name="a" value="dbdesligar"><button class="mini">Mudar ligação</button></form>
    </section>
    <?php else:
      $cols = colunas($pdo, $tn); $pk = pkcol($cols);
      $qs = trim((string)($_GET['q'] ?? '')); $pg = max(1, (int)($_GET['p'] ?? 1));
      $edit = $_GET['edit'] ?? null; $novo = isset($_GET['novo']);
      if ($edit !== null || $novo):
        $row = [];
        if ($edit !== null && $pk) { $st = $pdo->prepare('SELECT * FROM ' . q($tn) . ' WHERE ' . q($pk) . ' = ?'); $st->execute([$edit]); $row = $st->fetch() ?: []; }
        $lista = '?s=db&t=' . urlencode($tn); ?>
    <section class="painel"><h2><?= $row ? 'Editar linha' : 'Nova linha' ?> · <?= h($tn) ?></h2>
      <form method="post"><?= tok() ?><input type="hidden" name="a" value="db_guardar"><input type="hidden" name="t" value="<?= h($tn) ?>"><input type="hidden" name="pk" value="<?= h($row ? $row[$pk] : '') ?>">
        <?php foreach ($cols as $c): $n = $c['Field']; $v = $row[$n] ?? null; $auto = stripos($c['Extra'], 'auto_increment') !== false;
          $longo = (bool)preg_match('/text|blob|json/i', $c['Type']); ?>
          <div class="campo"><label><?= h($n) ?><span class="tp"><?= h($c['Type']) ?><?= $c['Key'] === 'PRI' ? ' · chave' : '' ?><?= $auto ? ' · automático' : '' ?></span></label>
          <?php if (mascarar($n)): ?><input type="password" name="f[<?= h($n) ?>]" placeholder="<?= $row ? 'deixar vazio para manter' : '' ?>" autocomplete="new-password">
          <?php elseif ($row && $n === $pk): ?><input value="<?= h($v) ?>" disabled>
          <?php elseif ($longo): ?><textarea name="f[<?= h($n) ?>]" rows="4"><?= h($v) ?></textarea>
          <?php else: ?><input name="f[<?= h($n) ?>]" value="<?= h($v) ?>" <?= (!$row && $auto) ? 'placeholder="(automático)"' : '' ?>><?php endif; ?></div>
        <?php endforeach; ?>
        <?php if (preg_match('/pass|senha/i', implode(' ', array_column($cols, 'Field')))): ?><p class="aviso">Campos de palavra-passe são guardados cifrados (password_hash).</p><?php endif; ?>
        <button class="btn btn-primary" type="submit">Guardar</button> <a class="btn btn-ghost" href="<?= $lista ?>">Cancelar</a>
      </form></section>
      <?php else:
        $where = ''; $par = [];
        if ($qs !== '') { $where = ' WHERE CONCAT_WS(CHAR(32),' . implode(',', array_map(fn($c) => 'CAST(' . q($c['Field']) . ' AS CHAR)', $cols)) . ') LIKE ?'; $par[] = '%' . $qs . '%'; }
        $st = $pdo->prepare('SELECT COUNT(*) FROM ' . q($tn) . $where); $st->execute($par); $total = (int)$st->fetchColumn();
        $paginas = max(1, (int)ceil($total / POR_PAG)); $pg = min($pg, $paginas);
        $st = $pdo->prepare('SELECT * FROM ' . q($tn) . $where . ' LIMIT ' . POR_PAG . ' OFFSET ' . (($pg - 1) * POR_PAG)); $st->execute($par); $rows = $st->fetchAll();
        $base = '?s=db&t=' . urlencode($tn) . ($qs !== '' ? '&q=' . urlencode($qs) : ''); ?>
    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:14px">
      <a class="mini" href="?s=db">← Tabelas</a><b style="font-size:18px"><?= h($tn) ?></b><span style="color:var(--muted)"><?= $total ?> linhas</span>
      <form method="get" style="margin-left:auto;display:flex;gap:6px"><input type="hidden" name="s" value="db"><input type="hidden" name="t" value="<?= h($tn) ?>">
        <input name="q" value="<?= h($qs) ?>" placeholder="Pesquisar…" style="padding:8px 12px;border:2px solid var(--edge);border-radius:6px;background:var(--card);color:var(--ink)"><button class="mini">Pesquisar</button></form>
      <a class="btn btn-primary" style="padding:8px 14px" href="<?= $base ?>&novo=1">+ Nova linha</a>
      <a class="mini" href="?csv=<?= urlencode($tn) ?>">⬇ CSV</a>
    </div>
    <?php if (!$pk): ?><p class="aviso">Esta tabela não tem chave primária única: só dá para ver e inserir (usa a consola SQL para o resto).</p><?php endif; ?>
    <section class="painel flat"><div class="tabela-wrap"><table class="tabela">
      <thead><tr><?php foreach ($cols as $c): ?><th><?= h($c['Field']) ?></th><?php endforeach; ?><th></th></tr></thead><tbody>
      <?php foreach ($rows as $r): ?><tr>
        <?php foreach ($cols as $c): ?><td title="<?= mascarar($c['Field']) ? '' : h($r[$c['Field']] ?? '') ?>"><?= cel($r[$c['Field']], $c['Field']) ?></td><?php endforeach; ?>
        <td class="acao"><?php if ($pk): ?><a class="mini" href="<?= $base ?>&edit=<?= urlencode((string)$r[$pk]) ?>">Editar</a>
          <form method="post" onsubmit="return confirm('Apagar esta linha? Não dá para desfazer.')"><?= tok() ?><input type="hidden" name="a" value="db_apagar"><input type="hidden" name="t" value="<?= h($tn) ?>"><input type="hidden" name="pk" value="<?= h($r[$pk]) ?>"><button class="mini del">🗑</button></form><?php endif; ?></td></tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="<?= count($cols) + 1 ?>" class="vazio">Sem linhas.</td></tr><?php endif; ?>
      </tbody></table></div></section>
    <div class="pag"><?php if ($pg > 1): ?><a class="mini" href="<?= $base ?>&p=<?= $pg - 1 ?>">← Anterior</a><?php endif; ?>
      <span style="color:var(--muted)">Página <?= $pg ?> de <?= $paginas ?></span>
      <?php if ($pg < $paginas): ?><a class="mini" href="<?= $base ?>&p=<?= $pg + 1 ?>">Seguinte →</a><?php endif; ?></div>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

<?php elseif ($sec === 'sql' && PERMITIR_SQL): ?>
    <p class="aviso">⚠ Isto executa SQL diretamente na base de dados (UPDATE, DELETE, DROP…). Faz uma exportação antes de mexer em dados importantes.</p>
    <section class="painel"><form method="post"><?= tok() ?><input type="hidden" name="a" value="db_sql">
      <textarea class="cod" name="sql" style="min-height:160px" placeholder="SELECT * FROM utilizadores LIMIT 10;"><?= h($sqlTxt) ?></textarea>
      <p><button class="btn btn-primary" type="submit">Executar</button></p></form></section>
    <?php if ($sqlRes): ?><section class="painel flat">
      <?php if (isset($sqlRes['err'])): ?><div class="flash err" style="margin:16px"><?= h($sqlRes['err']) ?></div>
      <?php elseif (isset($sqlRes['msg'])): ?><div class="flash" style="margin:16px"><?= h($sqlRes['msg']) ?></div>
      <?php elseif (!$sqlRes['rows']): ?><p class="vazio">Sem resultados.</p>
      <?php else: ?><div class="tabela-wrap"><table class="tabela"><thead><tr><?php foreach (array_keys($sqlRes['rows'][0]) as $k): ?><th><?= h($k) ?></th><?php endforeach; ?></tr></thead><tbody>
        <?php foreach ($sqlRes['rows'] as $r): ?><tr><?php foreach ($r as $k => $v): ?><td><?= cel($v, (string)$k) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
        <p class="vazio">Máximo de 200 linhas mostradas.</p><?php endif; ?>
    </section><?php endif; ?>

<?php elseif ($sec === 'ficheiros' && PERMITIR_FICHEIROS):
  $lista = ficheiros(); $f = (string)($_GET['f'] ?? ''); $abrir = in_array($f, $lista, true);
  if ($abrir): ?>
    <p><a class="mini" href="?s=ficheiros">← Ficheiros</a> <b style="margin-left:8px;font-family:ui-monospace,monospace"><?= h($f) ?></b></p>
    <p class="aviso">Cada gravação cria uma cópia em <code>data/backups/</code>. Um erro de sintaxe em PHP pode deixar a página em branco: se acontecer, restaura a cópia.</p>
    <form method="post"><?= tok() ?><input type="hidden" name="a" value="ficheiro"><input type="hidden" name="f" value="<?= h($f) ?>">
      <textarea class="cod" name="conteudo" id="cod" spellcheck="false"><?= h((string)file_get_contents(RAIZ . '/' . $f)) ?></textarea>
      <p><button class="btn btn-primary" type="submit">Guardar ficheiro</button></p></form>
  <?php else: ?>
    <section class="painel"><h2>Ficheiros editáveis (<?= count($lista) ?>)</h2>
      <div class="fich"><?php foreach ($lista as $x): ?><a href="?s=ficheiros&f=<?= urlencode($x) ?>"><?= h($x) ?></a><?php endforeach; ?></div></section>
  <?php endif; ?>

<?php else: ?>
    <section class="painel"><h2>Imagens do site</h2>
      <form method="post"><?= tok() ?><input type="hidden" name="a" value="settings">
        <div class="campo"><label>Foto do hero (fundo da página inicial)</label><?= selImg('fotoHero', $S['settings']['fotoHero'] ?? '', $imgs) ?></div>
        <div class="campo"><label>Logótipo da marca (cabeçalho e rodapé)</label><?= selImg('logoMarca', $S['settings']['logoMarca'] ?? '', $imgs) ?></div>
        <button class="btn btn-primary" type="submit">Guardar</button>
      </form></section>
    <section class="painel"><h2>Administradores</h2>
      <p style="color:var(--muted)">Só as contas com estes emails veem o link e conseguem abrir o painel. A conta tem de existir no site (criada em registro.php).</p>
      <?php foreach (adminsLista() as $em): ?>
        <form method="post" style="display:flex;gap:10px;align-items:center;margin-bottom:8px" onsubmit="return confirm('Remover este administrador?')"><?= tok() ?><input type="hidden" name="a" value="admin_rem"><input type="hidden" name="email" value="<?= h($em) ?>">
          <b><?= h($em) ?></b><button class="mini del">Remover</button></form>
      <?php endforeach; ?>
      <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px"><?= tok() ?><input type="hidden" name="a" value="admin_add">
        <input type="email" name="email" placeholder="email@exemplo.pt" required style="padding:10px 14px;border:2px solid var(--edge);border-radius:6px;background:var(--card);color:var(--ink);min-width:260px">
        <button class="btn btn-primary" type="submit">Adicionar admin</button></form>
    </section>
<?php endif; ?>
  </main>
</div>
<script>
function prevImg(s){var i=s.parentNode.querySelector('img');if(s.value){i.src=s.value.split('/').map(encodeURIComponent).join('/');i.hidden=false}else i.hidden=true}
var fi=document.getElementById('fi'),dr=document.getElementById('drop');
if(fi){
  var nomes=function(){document.getElementById('fn').textContent=[].map.call(fi.files,function(f){return f.name}).join(', ')};
  fi.addEventListener('change',nomes);
  ['dragenter','dragover'].forEach(function(e){dr.addEventListener(e,function(x){x.preventDefault();dr.classList.add('on')})});
  ['dragleave','drop'].forEach(function(e){dr.addEventListener(e,function(x){x.preventDefault();dr.classList.remove('on')})});
  dr.addEventListener('drop',function(x){fi.files=x.dataTransfer.files;nomes()});
}
var cod=document.getElementById('cod');
if(cod)cod.addEventListener('keydown',function(e){if(e.key==='Tab'){e.preventDefault();var s=cod.selectionStart;cod.value=cod.value.slice(0,s)+'  '+cod.value.slice(cod.selectionEnd);cod.selectionStart=cod.selectionEnd=s+2}});
document.getElementById('tm').addEventListener('click',function(){var n=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=n;try{localStorage.setItem('lisam-theme',n)}catch(e){}});
</script>
<?php endif; ?>
</body>
</html>