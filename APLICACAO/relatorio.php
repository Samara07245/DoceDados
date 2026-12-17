<?php
require "conexao.php";
$opcoes = [
    "ingrediente" => "Estoque de ingredientes",
    "minimo" => "Ingredientes abaixo do mínimo",
    "compra" => "Histórico de compras por fornecedor",
    "produto" => "Estoque disponível de produtos",
    "lote" => "Lotes, saldos e validades",
    "venda" => "Produtos mais vendidos",
    "cliente" => "Clientes com mais encomendas"
];
$relatorio = filter_input(INPUT_GET, "relatorio") ?? "ingrediente";
if (!isset($opcoes[$relatorio])) $relatorio = "ingrediente";
$descricoes = [
    "ingrediente" => "Quantidades atuais e mínimas de todos os ingredientes.",
    "minimo" => "Ingredientes cujo estoque está abaixo da quantidade mínima.",
    "compra" => "Compras registradas, organizadas por fornecedor e data.",
    "produto" => "Saldo de produtos em lotes dentro da validade, incluindo produtos sem estoque.",
    "lote" => "Histórico dos lotes, inclusive os vencidos.",
    "venda" => "Quantidade vendida em encomendas concluídas, em ordem decrescente.",
    "cliente" => "Quantidade de pedidos de cada cliente, considerando todos os status."
];

switch ($relatorio) {

    case "minimo":
        $sql = 'SELECT nome_ing AS "Ingrediente", unidade AS "Unidade",
                       qtd_ing AS "Estoque", qtd_min AS "Mínimo"
                FROM ingrediente
                WHERE qtd_ing < qtd_min
                ORDER BY nome_ing';
        break;

    case "compra":
        $sql = 'SELECT F.nome_fornec AS "Fornecedor", C.data_compra AS "Data",
                       I.nome_ing AS "Ingrediente", C.qtd_comprada AS "Quantidade",
                       I.unidade AS "Unidade", C.valor_pago AS "Valor pago (R$)"
                FROM fornecedor F, compra C, ingrediente I
                WHERE F.cnpj = C.cnpj
                  AND C.id_ingrediente = I.id_ingrediente
                ORDER BY F.nome_fornec, C.data_compra, C.id_compra';
        break;

    case "produto":
        $sql = 'SELECT P.nome_produto AS "Produto",
                       COALESCE(E.qtd_disponivel, 0) AS "Estoque disponível (un)"
                FROM produto P
                LEFT JOIN estoque_produto E
                    ON P.id_produto = E.id_produto
                ORDER BY P.nome_produto';
        break;

    case "lote":
        $sql = 'SELECT L.id_lote AS "Lote", P.nome_produto AS "Produto",
                       R.nome_receita AS "Receita", L.data_fabricacao AS "Fabricação",
                       L.data_validade AS "Validade", L.qtd_produzida AS "Produzido",
                       S.qtd_restante AS "Saldo",
                       L.data_validade < CURRENT_DATE AS "Situação"
                FROM lote L, receita R, produto P, saldo_lote S
                WHERE L.id_receita = R.id_receita
                  AND R.id_produto = P.id_produto
                  AND L.id_lote = S.id_lote
                ORDER BY L.data_validade, L.id_lote';
        break;

    case "venda":
        $sql = 'SELECT P.nome_produto AS "Produto",
                       SUM(IE.qtd_solicitada) AS "Quantidade vendida"
                FROM produto P, item_encomenda IE, encomenda E
                WHERE P.id_produto = IE.id_produto
                  AND IE.id_encomenda = E.id_encomenda
                  AND E.status = \'concluida\'
                GROUP BY P.id_produto, P.nome_produto
                ORDER BY "Quantidade vendida" DESC, P.nome_produto';
        break;

    case "cliente":
        $sql = 'SELECT C.cpf AS "CPF", C.nome_cliente AS "Cliente",
                       COUNT(E.id_encomenda) AS "Total de encomendas"
                FROM cliente C
                LEFT JOIN encomenda E ON C.cpf = E.cpf
                GROUP BY C.cpf, C.nome_cliente
                ORDER BY "Total de encomendas" DESC, C.nome_cliente';
        break;

    default:
        $sql = 'SELECT nome_ing AS "Ingrediente", unidade AS "Unidade",
                       qtd_ing AS "Estoque", qtd_min AS "Mínimo"
                FROM ingrediente
                ORDER BY nome_ing';
}

$dados = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DoceDados - Relatórios</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>
    <main>
        <h1>Relatórios</h1>
        <p class="subtitulo">Selecione uma consulta para acompanhar os dados do negócio.</p>
<div class="opcoes-relatorio">
    <?php foreach ($opcoes as $chave => $nome) { ?>
        <a class="<?= $relatorio == $chave ? 'selecionado' : '' ?>" href="relatorio.php?relatorio=<?= $chave ?>"><?= htmlspecialchars($nome) ?></a>
    <?php } ?>
</div>
<section class="area-tabela">
    <div class="cabecalho-tabela"><div><h2><?= htmlspecialchars($opcoes[$relatorio]) ?></h2><p class="subtitulo"><?= htmlspecialchars($descricoes[$relatorio]) ?></p></div><span class="contador"><?= count($dados) ?> registros</span></div>
    <?php if (empty($dados)) { ?>
        <p class="vazio"><?= $relatorio == "minimo" ? 'Nenhum ingrediente abaixo do mínimo.' : 'Nenhum registro encontrado.' ?></p>
    <?php } else { ?>
        <div class="rolagem"><table><thead><tr>
        <?php foreach (array_keys($dados[0]) as $coluna) { ?><th><?= htmlspecialchars($coluna) ?></th><?php } ?>
        </tr></thead><tbody>
        <?php foreach ($dados as $linha) { ?><tr>
            <?php foreach ($linha as $coluna => $valor) { ?><td>
                <?php if (in_array($coluna, ["Data", "Fabricação", "Validade"])) { ?>
                    <?= date("d/m/Y", strtotime($valor)) ?>
                <?php } elseif ($coluna == "Valor pago (R$)") { ?>
                    R$ <?= number_format($valor, 2, ",", ".") ?>
                <?php } elseif (in_array($coluna, ["Estoque", "Mínimo", "Quantidade"])) { ?>
                    <?= htmlspecialchars(str_replace(".", ",", (string) $valor)) ?>
                <?php } elseif ($coluna == "CPF") { ?>
                    <?= htmlspecialchars(preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $valor)) ?>
                <?php } elseif ($coluna == "Situação") { ?>
                    <span class="status <?= $valor ? 'vencido' : 'adequado' ?>"><?= $valor ? 'Vencido' : 'Válido' ?></span>
                <?php } else { ?>
                    <?= htmlspecialchars((string) ($valor ?? "—")) ?>
                <?php } ?>
            </td><?php } ?>
        </tr><?php } ?>
        </tbody></table></div>
    <?php } ?>
</section>
        <details class="painel-sql">
            <summary>SQL do relatório</summary>
            <p class="subtitulo">Consulta do relatório selecionado.</p>
            <pre><code><?= htmlspecialchars($sql) ?>;</code></pre>
        </details>
    </main>
</body>
</html>
