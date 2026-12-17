<?php
require "conexao.php";
$erro = "";
$tela = $_GET["tela"] ?? "consulta";
if (!in_array($tela, ["cadastro"], true)) $tela = "consulta";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tela = "cadastro";
    $id_receita = $_POST["id_receita"];
    $execucoes = $_POST["qtd_execucoes"];
    $produzida = $_POST["qtd_produzida"];
    $fabricacao = $_POST["data_fabricacao"];
    $validade = $_POST["data_validade"];
    $observacoes = trim($_POST["observacoes"]);
    if ($observacoes === "") $observacoes = null;
    try {
        if (!preg_match('/^[1-9][0-9]*$/', $execucoes) || !preg_match('/^[1-9][0-9]*$/', $produzida) ||
            $fabricacao == "" || $validade == "" || $validade < $fabricacao) {
            throw new Exception("Dados inválidos. Confira as quantidades e datas.");
        }
        $conn->beginTransaction();
        $stmt = $conn->prepare("SELECT rendimento FROM receita WHERE id_receita = ?");
        $stmt->execute([$id_receita]);
        $rendimento = $stmt->fetchColumn();
        if ($rendimento === false || $produzida > $rendimento * $execucoes) throw new Exception("Quantidade produzida inválida.");
        $stmt = $conn->prepare("SELECT I.id_ingrediente, I.nome_ing, IR.qtd_usada * ? AS necessaria
            FROM ingrediente_receita IR, ingrediente I WHERE IR.id_ingrediente = I.id_ingrediente AND IR.id_receita = ? ORDER BY I.id_ingrediente");
        $stmt->execute([$execucoes, $id_receita]);
        $ingredientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($ingredientes)) throw new Exception("Receita sem ingredientes.");
        $stmt = $conn->prepare("UPDATE ingrediente SET qtd_ing = qtd_ing - ? WHERE id_ingrediente = ? AND qtd_ing >= ?");
        foreach ($ingredientes as $i) {
            $qtd = $i["necessaria"];
            $stmt->execute([$qtd, $i["id_ingrediente"], $qtd]);
            if ($stmt->rowCount() == 0) throw new Exception("Estoque insuficiente de " . $i["nome_ing"] . ".");
        }
        $stmt = $conn->prepare("INSERT INTO lote (qtd_execucoes, qtd_produzida, data_fabricacao, data_validade, observacoes, id_receita) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$execucoes, $produzida, $fabricacao, $validade, $observacoes, $id_receita]);
        $conn->commit();
        header("Location: lote.php?sucesso=1");
        exit;
    } catch (Exception $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $erro = $e instanceof PDOException ? "Não foi possível registrar o lote." : $e->getMessage();
    }
}
if ($tela == "cadastro") {
    $receitas = $conn->query("SELECT R.id_receita, R.nome_receita, R.rendimento, P.nome_produto FROM receita R, produto P WHERE R.id_produto = P.id_produto ORDER BY P.nome_produto, R.nome_receita")->fetchAll(PDO::FETCH_ASSOC);
}
if ($tela == "consulta") {
    $lotes = $conn->query("SELECT L.*, R.nome_receita, P.nome_produto, S.qtd_restante,
        L.data_validade < CURRENT_DATE AS vencido
        FROM lote L, receita R, produto P, saldo_lote S
        WHERE L.id_receita = R.id_receita AND R.id_produto = P.id_produto AND L.id_lote = S.id_lote
        ORDER BY L.data_fabricacao DESC, L.id_lote DESC")->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DoceDados - Produção</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>
    <main>
        <h1>Produção</h1>
<?php if ($erro == "" && isset($_GET["sucesso"])) { ?>
    <p class="mensagem sucesso" role="status">Produção registrada!</p>
<?php } ?>
<?php if (!empty($erro)) { ?>
    <p class="mensagem erro" role="alert"><?= htmlspecialchars($erro) ?></p>
<?php } ?>
<div class="abas">
    <a class="<?= $tela == "consulta" ? 'selecionada' : '' ?>" href="lote.php">Consultar lotes</a>
    <a class="<?= $tela == "cadastro" ? 'selecionada' : '' ?>" href="lote.php?tela=cadastro">+ Registrar produção</a>
</div>
<?php if ($tela == "cadastro") { ?>
<section class="area-formulario">
    <h2>Registrar lote</h2>
    <form method="POST" action="lote.php?tela=cadastro">
        <p class="nota-campos">* Campos obrigatórios</p>
        <div class="campos"><label>Receita <span class="obrigatorio" aria-hidden="true">*</span><select name="id_receita" required><option value="">Selecione</option>
        <?php foreach ($receitas as $r) { ?><option value="<?= $r["id_receita"] ?>"><?= htmlspecialchars($r["nome_produto"] . " — " . $r["nome_receita"]) ?> (<?= $r["rendimento"] ?> un)</option><?php } ?></select></label>
        <label>Execuções <span class="obrigatorio" aria-hidden="true">*</span><input type="number" name="qtd_execucoes" min="1" step="1" required></label><label>Quantidade produzida (un) <span class="obrigatorio" aria-hidden="true">*</span><input type="number" name="qtd_produzida" min="1" step="1" required></label>
        <label>Fabricação <span class="obrigatorio" aria-hidden="true">*</span><input type="date" name="data_fabricacao" required></label><label>Validade <span class="obrigatorio" aria-hidden="true">*</span><input type="date" name="data_validade" required></label></div>
        <label>Observações (opcional)<textarea name="observacoes" rows="2"></textarea></label><button>Registrar produção</button>
        <a class="botao secundario" href="lote.php">Voltar a consulta</a>
    </form>
</section>
<?php } else { ?>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Lotes produzidos</h2></div>
        <span class="contador"><?= count($lotes) ?> registros</span>
    </div>    <?php if (empty($lotes)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Lote / Produto</th><th>Produção</th><th>Saldo</th><th>Fabricação / Validade</th><th>Situação</th><th>Observações</th></tr></thead>
        <tbody>
        <?php foreach ($lotes as $l) { ?>
            <tr>
                <td><strong>#<?= $l["id_lote"] ?> — <?= htmlspecialchars($l["nome_produto"]) ?></strong><span class="info-secundaria"><?= htmlspecialchars($l["nome_receita"]) ?></span></td>
                <td><?= $l["qtd_produzida"] ?> un<span class="info-secundaria"><?= $l["qtd_execucoes"] ?> execução(ões)</span></td>
                <td class="numero"><?= $l["qtd_restante"] ?> un</td>
                <td><?= date("d/m/Y", strtotime($l["data_fabricacao"])) ?><span class="info-secundaria">Até <?= date("d/m/Y", strtotime($l["data_validade"])) ?></span></td>
                <td><span class="status <?= $l["vencido"] ? 'vencido' : ($l["qtd_restante"] == 0 ? 'neutro' : 'adequado') ?>"><?= $l["vencido"] ? 'Vencido' : ($l["qtd_restante"] == 0 ? 'Sem saldo' : 'Válido') ?></span></td>
                <td><?= htmlspecialchars($l["observacoes"] ?? "—") ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table></div>
    <?php } ?>
</section>
        <?php } ?>
        <details class="painel-sql">
            <summary>Principais comandos SQL</summary>
            <p class="subtitulo">
                Os sinais ? são parâmetros preenchidos pelo PDO.
            </p>

            <h3>Calcular quantidades necessárias de ingredientes</h3>
            <pre><code>SELECT I.id_ingrediente, I.nome_ing, IR.qtd_usada * ? AS necessaria
FROM ingrediente_receita IR, ingrediente I
WHERE IR.id_ingrediente = I.id_ingrediente
  AND IR.id_receita = ?
ORDER BY I.id_ingrediente;</code></pre>

            <h3>Descontar ingredientes se houver estoque suficiente</h3>
            <pre><code>UPDATE ingrediente SET qtd_ing = qtd_ing - ? WHERE id_ingrediente = ? AND qtd_ing &gt;= ?;</code></pre>

            <h3>Registrar lote</h3>
            <pre><code>INSERT INTO lote (qtd_execucoes, qtd_produzida, data_fabricacao, data_validade, observacoes, id_receita)
VALUES (?, ?, ?, ?, ?, ?);</code></pre>

            <h3>Consultar lotes, saldos e validade</h3>
            <pre><code>SELECT L.*, R.nome_receita, P.nome_produto, S.qtd_restante, L.data_validade &lt; CURRENT_DATE AS vencido
FROM lote L, receita R, produto P, saldo_lote S
WHERE L.id_receita = R.id_receita
  AND R.id_produto = P.id_produto
  AND L.id_lote = S.id_lote
ORDER BY L.data_fabricacao DESC, L.id_lote DESC;</code></pre>
        </details>
    </main>
</body>
</html>
