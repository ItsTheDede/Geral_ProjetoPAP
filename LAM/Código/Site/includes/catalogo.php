<?php

require_once __DIR__ . '/empresa.php';

function catalogoCategorias(mysqli $conn): array
{
    $resultado = $conn->query(
        'SELECT DISTINCT c.id, c.nome
         FROM categorias c
         INNER JOIN produtos_mestre pm ON pm.categoria_id = c.id
         ORDER BY c.nome'
    );
    return $resultado->fetch_all(MYSQLI_ASSOC);
}

function catalogoOfertasDisponiveis(mysqli $conn): array
{
    $resultado = $conn->query(
        "SELECT o.id AS oferta_id, pm.id AS produto_mestre_id,
                pm.titulo, pm.marca_peca, pm.ref_fabricante,
                c.nome AS categoria, o.estado_peca, o.preco_sem_iva,
                o.taxa_iva, o.regime_iva, o.desconto_tipo, o.desconto_valor,
                o.quantidade_stock, e.nome_empresa AS empresa, e.email AS email_empresa,
                o.ref_interna_empresa, o.prazo_entrega_min_dias,
                o.prazo_entrega_max_dias, o.garantia_meses,
                COALESCE(
                    (SELECT i.url_imagem
                     FROM imagens_pecas i
                     WHERE i.oferta_id = o.id
                     ORDER BY i.foto_real DESC, i.ordem, i.id
                     LIMIT 1),
                    (SELECT i.url_imagem
                     FROM imagens_pecas i
                     WHERE i.produto_mestre_id = pm.id AND i.oferta_id IS NULL
                     ORDER BY i.ordem, i.id
                     LIMIT 1)
                ) AS imagem,
                (SELECT GROUP_CONCAT(r.codigo_oem_original SEPARATOR ' ')
                 FROM referencias_oem r
                 WHERE r.produto_mestre_id = pm.id) AS referencias_oem
         FROM ofertas o
         INNER JOIN produtos_mestre pm ON pm.id = o.produto_mestre_id
         INNER JOIN categorias c ON c.id = pm.categoria_id
         INNER JOIN empresas e ON e.id = o.empresa_id
         WHERE o.ativa = 1
           AND o.quantidade_stock > 0
           AND e.estado_verificacao = 'verificada'
         ORDER BY pm.titulo, o.preco_sem_iva, e.nome_empresa"
    );
    $ofertas = $resultado->fetch_all(MYSQLI_ASSOC);

    foreach ($ofertas as &$oferta) {
        $oferta['ref'] = $oferta['ref_fabricante'];
        $oferta['cat'] = $oferta['categoria'];
        $oferta['loja'] = $oferta['empresa'];
        $oferta['preco'] = empresaPrecoComIva($oferta);
        $oferta['estado'] = match ($oferta['estado_peca']) {
            'USADO' => 'Usado',
            'RECONDICIONADO' => 'Recondicionado',
            default => 'Novo',
        };
        $oferta['cor'] = 'c2';
        $oferta['imagem'] = ltrim((string)($oferta['imagem'] ?? ''), '/');
        if ($oferta['imagem'] !== '' && !preg_match('/\Ahttps?:\/\//i', $oferta['imagem'])
            && !is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oferta['imagem']))) {
            $oferta['imagem'] = '';
        }
    }
    unset($oferta);

    return $ofertas;
}
