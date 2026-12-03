<?php
/* =========================================================
   includes/textos.php · textos editáveis do site
   - textos_def(): lista de todos os textos (grupo => chave => [rótulo, padrão, tipo])
   - tx('chave'): devolve o texto (já escapado) para usar no HTML
   Os textos alterados no painel ficam em data/site.json
   ========================================================= */

function textos_def(): array {
  return [
    'Página e cabeçalho' => [
      'titulo_pagina' => ['Título do separador do browser', 'LAM · Peças auto para oficinas · Distrito de Leiria', 'line'],
      'marca_placa'   => ['Etiqueta junto ao logótipo', 'PEÇAS AUTO', 'line'],
    ],
    'Topo da página inicial (hero)' => [
      'hero_pill'        => ['Etiqueta preta', 'Loja de peças auto · Entrega no próprio dia · Distrito de Leiria', 'line'],
      'hero_a'           => ['Título (parte normal)', 'Peças auto para a sua oficina,', 'line'],
      'hero_em'          => ['Título (parte destacada)', 'entregues hoje', 'line'],
      'hero_lede'        => ['Texto por baixo do título', 'Travões, motor, suspensão, pneus, elétrica e mais. Peças auto novas, usadas e recondicionadas de três empresas do distrito de Leiria. Levante na loja ou receba na oficina no próprio dia.', 'area'],
      'hero_placeholder' => ['Texto da caixa de pesquisa', 'Peça ou referência OEM (ex.: pastilhas, BRK-1024)', 'line'],
      'hero_botao'       => ['Botão de pesquisa', 'Procurar', 'line'],
    ],
    'Catálogo' => [
      'cat_eyebrow' => ['Etiqueta pequena', 'Catálogo', 'line'],
      'cat_titulo'  => ['Título da secção', 'Peças auto disponíveis', 'line'],
    ],
    'Como funciona' => [
      'como_eyebrow' => ['Etiqueta pequena', 'Como funciona', 'line'],
      'como_titulo'  => ['Título da secção', 'Da pesquisa à oficina em 3 passos', 'line'],
      'passo1_t' => ['Passo 1 · título', 'Pesquise', 'line'],
      'passo1_p' => ['Passo 1 · texto', 'Procure por referência OEM, peça ou categoria em todo o stock dos parceiros.', 'area'],
      'passo2_t' => ['Passo 2 · título', 'Contacte', 'line'],
      'passo2_p' => ['Passo 2 · texto', 'Contacte diretamente a empresa para confirmar a disponibilidade e combinar a compra.', 'area'],
      'passo3_t' => ['Passo 3 · título', 'Levante ou receba', 'line'],
      'passo3_p' => ['Passo 3 · texto', 'Combine o levantamento na loja ou a entrega diretamente com a empresa.', 'area'],
    ],
    'Localização' => [
      'lojas_eyebrow' => ['Etiqueta pequena', 'Localização', 'line'],
      'lojas_titulo'  => ['Título da secção', 'Onde levantar', 'line'],
      'lojas_sub'     => ['Subtítulo', 'Lojas físicas dos parceiros.', 'line'],
    ],
    'Empresas parceiras' => [
      'parc_eyebrow' => ['Etiqueta pequena', 'Rede', 'line'],
      'parc_titulo'  => ['Título da secção', 'Empresas parceiras', 'line'],
      'parc_sub'     => ['Subtítulo', 'Cada empresa mantém a sua marca, os seus preços e o seu stock.', 'line'],
    ],
    'Sobre o projeto' => [
      'proj_eyebrow' => ['Etiqueta pequena', 'Sobre o projeto', 'line'],
      'proj_titulo'  => ['Título', 'Digitalizar o setor automóvel da região.', 'line'],
      'proj_lead'    => ['Texto principal', 'O LAM reúne PMEs locais, como centros de abate, retificadoras e recondicionadores, para que vendam online com a sua própria marca. Junta o comércio eletrónico à vantagem de estar perto: levantamento no local e entrega no próprio dia.', 'area'],
      'pt1_t' => ['Cartão 1 · título', 'Missão', 'line'],
      'pt1_p' => ['Cartão 1 · texto', 'Dar às PMEs locais as ferramentas para competir com os grandes marketplaces nacionais.', 'area'],
      'pt2_t' => ['Cartão 2 · título', 'Modelo B2B', 'line'],
      'pt2_p' => ['Cartão 2 · texto', 'As empresas decidem preços e stock. O LAM é o canal de venda, não um concorrente.', 'area'],
      'pt3_t' => ['Cartão 3 · título', 'Proximidade', 'line'],
      'pt3_p' => ['Cartão 3 · texto', 'Entrega no próprio dia para oficinas num raio de 30 km.', 'area'],
      'pt4_t' => ['Cartão 4 · título', 'Economia circular', 'line'],
      'pt4_p' => ['Cartão 4 · texto', 'Cada peça reutilizada evita uma peça nova: menos CO₂ e mais anos de vida para os veículos.', 'area'],
    ],
    'Rodapé' => [
      'foot_texto' => ['Texto do rodapé', 'Loja de peças auto B2B que liga oficinas às empresas de peças do distrito de Leiria.', 'area'],
      'foot_copy'  => ['Linha de direitos', '© LAM · Peças auto B2B · Leiria', 'line'],
    ],
  ];
}

function textos_custom(): array {
  static $c = null;
  if ($c === null) {
    $f = __DIR__ . '/../data/site.json';
    $d = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
    $c = is_array($d) && is_array($d['textos'] ?? null) ? $d['textos'] : [];
  }
  return $c;
}

/* texto em bruto (sem escapar) */
function tx_raw(string $k): string {
  static $def = null;
  if ($def === null) { $def = []; foreach (textos_def() as $g) foreach ($g as $kk => $v) $def[$kk] = $v[1]; }
  $c = textos_custom();
  return (isset($c[$k]) && $c[$k] !== '') ? (string)$c[$k] : ($def[$k] ?? '');
}

/* texto pronto a pôr no HTML */
function tx(string $k): string { return htmlspecialchars(tx_raw($k), ENT_QUOTES, 'UTF-8'); }