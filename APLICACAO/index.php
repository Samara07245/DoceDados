<?php
require "conexao.php";
$total_clientes = $conn->query("SELECT COUNT(*) FROM cliente")->fetchColumn();
$pendentes = $conn->query("SELECT COUNT(*) FROM encomenda WHERE status = 'pendente'")->fetchColumn();
$abaixo_minimo = $conn->query("SELECT COUNT(*) FROM ingrediente WHERE qtd_ing < qtd_min")->fetchColumn();
$produtos_disponiveis = $conn->query("SELECT COUNT(*) FROM estoque_produto WHERE qtd_disponivel > 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DoceDados - Página Inicial</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>
    <main>
        <h1>Página Inicial</h1>
<div class="painel">
    <a class="indicador" href="cliente.php"><span>Clientes cadastrados</span><strong><?= $total_clientes ?></strong><small>Consultar clientes →</small></a>
    <a class="indicador" href="encomenda.php?status=pendente"><span>Encomendas pendentes</span><strong class="amarelo"><?= $pendentes ?></strong><small>Acompanhar pedidos →</small></a>
    <a class="indicador" href="relatorio.php?relatorio=minimo"><span>Ingredientes abaixo do mínimo</span><strong class="vermelho"><?= $abaixo_minimo ?></strong><small>Ver insumos →</small></a>
    <a class="indicador" href="produto.php"><span>Produtos com estoque disponível</span><strong class="verde"><?= $produtos_disponiveis ?></strong><small>Consultar estoque →</small></a>
</div>
<h2>Acesso rápido</h2>
<div class="acessos">
    <a href="compra.php?tela=cadastro">Registrar compra →</a>
    <a href="lote.php?tela=cadastro">Registrar produção →</a>
    <a href="encomenda.php?tela=cadastro">Cadastrar encomenda →</a>
    <a href="relatorio.php">Consultar relatórios →</a>
</div>
        <details class="painel-sql">
            <summary>Principais comandos SQL</summary>
            <p class="subtitulo">
                Os sinais ? são parâmetros preenchidos pelo PDO.
            </p>

            <h3>Contar clientes cadastrados</h3>
            <pre><code>SELECT COUNT(*) FROM cliente;</code></pre>

            <h3>Contar encomendas pendentes</h3>
            <pre><code>SELECT COUNT(*) FROM encomenda WHERE status = 'pendente';</code></pre>

            <h3>Contar ingredientes abaixo do mínimo</h3>
            <pre><code>SELECT COUNT(*) FROM ingrediente WHERE qtd_ing &lt; qtd_min;</code></pre>

            <h3>Contar produtos com estoque disponível</h3>
            <pre><code>SELECT COUNT(*) FROM estoque_produto WHERE qtd_disponivel &gt; 0;</code></pre>
        </details>
    </main>
</body>
</html>
