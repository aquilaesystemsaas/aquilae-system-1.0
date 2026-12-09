<?php
// Salva e entrega os dados do site (arquivos em /data) e as fotos (em /uploads). Não precisa de banco de dados.
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out($x, $c = 200) { http_response_code($c); echo json_encode($x, JSON_UNESCAPED_UNICODE); exit; }
function auth($p) {
  if (SENHA === '' || SENHA === 'troque-esta-senha') out(['erro' => 'Defina uma senha no arquivo config.php'], 403);
  if (!is_string($p) || !hash_equals(SENHA, $p)) out(['erro' => 'Senha incorreta'], 401);
}
$a = $_GET['action'] ?? '';
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower($_GET['slug'] ?? ''));
$dd = __DIR__ . '/data'; $ud = __DIR__ . '/uploads';
foreach ([$dd, $ud] as $d) { if (!is_dir($d)) @mkdir($d, 0755, true); }
if (!file_exists("$dd/.htaccess")) @file_put_contents("$dd/.htaccess", "Require all denied\n");
$ld = "$dd/leads"; if (!is_dir($ld)) @mkdir($ld, 0755, true);
if (!file_exists("$ud/.htaccess")) @file_put_contents("$ud/.htaccess", '<FilesMatch "\.(php|phtml|phar)$">' . "\n" . "Require all denied\n</FilesMatch>\n");
function lead_read($f) { if (!is_file($f)) return []; $j = json_decode(file_get_contents($f), true); return is_array($j) ? $j : []; }
function lead_write($f, $a) { return file_put_contents($f, json_encode(array_values($a), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false; }
function clean($s, $n) { $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', trim((string)$s)); return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n); }

if ($a === 'ping') out(['ok' => true]);

if ($a === 'get') {
  $f = "$dd/$slug.json";
  if ($slug === '' || !is_file($f)) { echo '{}'; exit; }
  readfile($f); exit;
}

if ($a === 'list') {
  $l = [];
  foreach (glob("$dd/*.json") ?: [] as $f) $l[] = basename($f, '.json');
  out($l);
}

if ($a === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $raw = file_get_contents('php://input');
  if (strlen($raw) > 3000000) out(['erro' => 'Dados grandes demais'], 413);
  $b = json_decode($raw, true);
  auth($b['senha'] ?? '');
  if ($slug === '' || !is_array($b['data'] ?? null)) out(['erro' => 'Dados inválidos'], 400);
  $ok = file_put_contents("$dd/$slug.json", json_encode($b['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
  if ($ok === false) out(['erro' => 'Não consegui gravar. Verifique a permissão da pasta data/'], 500);
  out(['ok' => true]);
}

if ($a === 'upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) out(['erro' => 'Imagem maior que o limite da hospedagem'], 413);
  auth($_POST['senha'] ?? '');
  $f = $_FILES['f'] ?? null;
  if ($slug === '' || !$f || $f['error'] !== UPLOAD_ERR_OK) out(['erro' => 'Envio inválido (limite da hospedagem?)'], 400);
  if ($f['size'] > 10 * 1024 * 1024) out(['erro' => 'Imagem maior que 10 MB'], 413);
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
  if (!$ext || !@getimagesize($f['tmp_name'])) out(['erro' => 'Envie apenas imagens JPG, PNG ou WEBP'], 415);
  $dir = "$ud/$slug"; if (!is_dir($dir)) @mkdir($dir, 0755, true);
  $name = bin2hex(random_bytes(6)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) out(['erro' => 'Não consegui gravar a imagem. Verifique a permissão da pasta uploads/'], 500);
  out(['url' => "uploads/$slug/$name"]);
}

// ===== Pedidos de avaliação ("Quero vender meu imóvel") =====
// Envio pelo site (público): guarda os dados em data/leads/<slug>.json e as fotos em uploads/<slug>/leads/
if ($a === 'lead' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) out(['erro' => 'As fotos passaram do limite da hospedagem. Envie menos fotos.'], 413);
  if (!empty($_POST['site_url'])) out(['ok' => true]); // campo-armadilha: robôs preenchem, pessoas não
  if ($slug === '' || !is_file("$dd/$slug.json")) out(['erro' => 'Site não encontrado.'], 404);
  $rf = "$ld/.rate-" . md5($_SERVER['REMOTE_ADDR'] ?? 'x'); $now = time();
  $ts = array_values(array_filter(array_map('intval', is_file($rf) ? file($rf, FILE_IGNORE_NEW_LINES) : []), function ($t) use ($now) { return $t > $now - 3600; }));
  if (count($ts) >= 5) out(['erro' => 'Muitos envios seguidos. Tente de novo mais tarde.'], 429);
  $nome = clean($_POST['nome'] ?? '', 80); $zap = clean($_POST['zap'] ?? '', 30); $tipo = clean($_POST['tipo'] ?? '', 30);
  $bairro = clean($_POST['bairro'] ?? '', 80); $valor = clean($_POST['valor'] ?? '', 30);
  if ($nome === '' || strlen(preg_replace('/\D/', '', $zap)) < 10 || $tipo === '' || $bairro === '') out(['erro' => 'Preencha nome, WhatsApp, tipo e bairro.'], 400);
  $fotos = []; $F = $_FILES['fotos'] ?? null;
  if ($F && is_array($F['name'])) {
    $dir = "$ud/$slug/leads"; if (!is_dir($dir)) @mkdir($dir, 0755, true);
    foreach ($F['name'] as $i => $nm) {
      if (count($fotos) >= 8) break;
      if ($F['error'][$i] !== UPLOAD_ERR_OK || $F['size'][$i] > 10 * 1024 * 1024) continue;
      $tmp = $F['tmp_name'][$i];
      $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
      $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
      if (!$ext || !@getimagesize($tmp)) continue;
      $name = bin2hex(random_bytes(6)) . '.' . $ext;
      if (move_uploaded_file($tmp, "$dir/$name")) $fotos[] = "uploads/$slug/leads/$name";
    }
  }
  $f = "$ld/$slug.json"; $L = lead_read($f);
  if (count($L) >= 500) out(['erro' => 'Caixa de pedidos cheia. Tente novamente mais tarde.'], 507);
  array_unshift($L, ['id' => bin2hex(random_bytes(5)), 'criado' => date('c'), 'nome' => $nome, 'zap' => $zap, 'tipo' => $tipo, 'bairro' => $bairro, 'valor' => $valor, 'fotos' => $fotos, 'status' => 'novo', 'nota' => '']);
  if (!lead_write($f, $L)) out(['erro' => 'Não consegui gravar o pedido. Verifique a permissão da pasta data/'], 500);
  $ts[] = $now; @file_put_contents($rf, implode("\n", $ts), LOCK_EX);
  out(['ok' => true]);
}
// Painel (exige senha): listar, atualizar status/anotação e excluir pedidos
if (in_array($a, ['leads', 'lead_update', 'lead_delete'], true) && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $b = json_decode(file_get_contents('php://input'), true); if (!is_array($b)) $b = [];
  auth($b['senha'] ?? '');
  if ($slug === '') out(['erro' => 'Site inválido'], 400);
  $f = "$ld/$slug.json"; $L = lead_read($f);
  if ($a === 'leads') out(['leads' => $L]);
  $id = (string)($b['id'] ?? ''); $k = null;
  foreach ($L as $i => $l) { if (($l['id'] ?? '') === $id) { $k = $i; break; } }
  if ($k === null) out(['erro' => 'Pedido não encontrado'], 404);
  if ($a === 'lead_update') {
    $p = is_array($b['patch'] ?? null) ? $b['patch'] : [];
    if (isset($p['status']) && in_array($p['status'], ['novo', 'contato', 'avaliado', 'captado', 'perdido'], true)) $L[$k]['status'] = $p['status'];
    if (isset($p['nota'])) $L[$k]['nota'] = clean($p['nota'], 2000);
  } else {
    foreach (($L[$k]['fotos'] ?? []) as $u) {
      if (preg_match('#^uploads/' . preg_quote($slug, '#') . '/leads/[a-f0-9]+\.(jpg|png|webp)$#', $u)) @unlink(__DIR__ . '/' . $u);
    }
    array_splice($L, $k, 1);
  }
  if (!lead_write($f, $L)) out(['erro' => 'Não consegui gravar. Verifique a permissão da pasta data/'], 500);
  out(['ok' => true]);
}

out(['erro' => 'Ação inválida'], 400);
