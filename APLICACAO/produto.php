<?php
require "conexao.php";
$produtos = $conn->query("SELECT P.*, COALESCE(E.qtd_disponivel, 0) AS estoque
    FROM produto P LEFT JOIN estoque_produto E ON P.id_produto = E.id_produto
    ORDER BY P.nome_produto")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DoceDados - Produtos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>
    <main>
        <h1>Produtos</h1>
<p><a class="botao" href="receita.php?tela=cadastro&amp;produto=novo">+ Cadastrar produto com a receita</a></p>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Catálogo de produtos</h2></div>
        <span class="contador"><?= count($produtos) ?> registros</span>
    </div>    <?php if (empty($produtos)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Produto</th><th>Estoque disponível</th><th>Situação</th></tr></thead>
        <tbody>
        <?php foreach ($produtos as $p) { ?>
            <tr>
                <td><strong><?= htmlspecialchars($p["nome_produto"]) ?></strong><span class="info-secundaria"><?= htmlspecialchars($p["descricao"] ?? "Sem descrição") ?></span></td>
                <td class="numero"><?= $p["estoque"] ?> un</td>
                <td><span class="status <?= $p["estoque"] > 0 ? 'adequado' : 'neutro' ?>"><?= $p["estoque"] > 0 ? 'Disponível' : 'Sem estoque' ?></span></td>
            </tr>
        <?php } ?>
        </tbody>
    </table></div>
    <?php } ?>
</section>
        <details class="painel-sql">
            <summary>Principais comandos SQL</summary>
            <p class="subtitulo">
                Os sinais ? são parâmetros preenchidos pelo PDO.
            </p>

            <h3>Consultar produtos e estoque disponível</h3>
            <pre><code>SELECT P.*, COALESCE(E.qtd_disponivel, 0) AS estoque
FROM produto P
LEFT JOIN estoque_produto E
  ON P.id_produto = E.id_produto
ORDER BY P.nome_produto;</code></pre>
        </details>
    </main>
</body>
</html>
