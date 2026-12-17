<?php
require "conexao.php";
$erro = "";
$tela = $_GET["tela"] ?? "consulta";
if (!in_array($tela, ["cadastro"], true)) $tela = "consulta";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tela = "cadastro";
    $cnpj = $_POST["cnpj"];
    $id = $_POST["id_ingrediente"];
    $data = $_POST["data_compra"];
    $qtd = trim($_POST["qtd_comprada"]);
    $valor = trim($_POST["valor_pago"]);
    try {
        if ($data == "" || !preg_match('/^[0-9]+(\.[0-9]+)?$/', $qtd) || $qtd <= 0 ||
            !preg_match('/^[0-9]+(\.[0-9]+)?$/', $valor)) {
            throw new Exception("Dados inválidos.");
        }
        $conn->beginTransaction();
        $stmt = $conn->prepare("SELECT unidade FROM ingrediente WHERE id_ingrediente = ? FOR UPDATE");
        $stmt->execute([$id]);
        $unidade = $stmt->fetchColumn();
        if ($unidade === false || ($unidade == "un" && !preg_match('/^[0-9]+(\.0+)?$/', $qtd))) {
            throw new Exception("Quantidade ou ingrediente inválido.");
        }
        $stmt = $conn->prepare("INSERT INTO compra (data_compra, qtd_comprada, valor_pago, cnpj, id_ingrediente) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$data, $qtd, $valor, $cnpj, $id]);
        $stmt = $conn->prepare("UPDATE ingrediente SET qtd_ing = qtd_ing + ? WHERE id_ingrediente = ?");
        $stmt->execute([$qtd, $id]);
        $conn->commit();
        header("Location: compra.php?sucesso=1");
        exit;
    } catch (Exception $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $erro = $e instanceof PDOException ? "Não foi possível registrar a compra." : $e->getMessage();
    }
}
$fornecedores = $conn->query("SELECT * FROM fornecedor ORDER BY nome_fornec")->fetchAll(PDO::FETCH_ASSOC);
if ($tela == "cadastro") {
    $ingredientes = $conn->query("SELECT * FROM ingrediente ORDER BY nome_ing")->fetchAll(PDO::FETCH_ASSOC);
}

$filtro = filter_input(INPUT_GET, "fornecedor") ?? "";
$sql = "SELECT C.*, F.nome_fornec, I.nome_ing, I.unidade
    FROM compra C, fornecedor F, ingrediente I
    WHERE C.cnpj = F.cnpj AND C.id_ingrediente = I.id_ingrediente";
$parametros = [];
if ($filtro != "") {
    $sql .= " AND C.cnpj = ?";
    $parametros = [$filtro];
}
$sql .= " ORDER BY C.data_compra DESC, C.id_compra DESC";

if ($tela == "consulta") {
    $stmt = $conn->prepare($sql);
    $stmt->execute($parametros);
    $compras = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>DoceDados - Compras</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <?php include "menu.php"; ?>
        <main>
            <h1>Compras</h1>
    <?php if ($erro == "" && isset($_GET["sucesso"])) { ?>
    <p class="mensagem sucesso" role="status">Compra registrada!</p>
<?php } ?>
<?php if (!empty($erro)) { ?>
        <p class="mensagem erro" role="alert"><?= htmlspecialchars($erro) ?></p>
    <?php } ?>
    <div class="abas">
    <a class="<?= $tela == "consulta" ? 'selecionada' : '' ?>" href="compra.php">Histórico de compras</a>
    <a class="<?= $tela == "cadastro" ? 'selecionada' : '' ?>" href="compra.php?tela=cadastro">+ Registrar compra</a>
</div>
<?php if ($tela == "cadastro") { ?>
<section class="area-formulario">
        <h2>Registrar compra</h2>
        <form method="POST" action="compra.php?tela=cadastro">
        <p class="nota-campos">* Campos obrigatórios</p>
            <div class="campos">
                <label>Fornecedor <span class="obrigatorio" aria-hidden="true">*</span><select name="cnpj" required><option value="">Selecione</option>
                <?php foreach ($fornecedores as $f) { ?><option value="<?= htmlspecialchars($f["cnpj"]) ?>"><?= htmlspecialchars($f["nome_fornec"]) ?></option><?php } ?></select></label>
                <label>Ingrediente <span class="obrigatorio" aria-hidden="true">*</span><select name="id_ingrediente" required><option value="">Selecione</option>
                <?php foreach ($ingredientes as $i) { ?><option value="<?= $i["id_ingrediente"] ?>"><?= htmlspecialchars($i["nome_ing"]) ?> (<?= $i["unidade"] ?>)</option><?php } ?></select></label>
                <label>Data da compra <span class="obrigatorio" aria-hidden="true">*</span><input type="date" name="data_compra" required></label>
                <label>Quantidade comprada <span class="obrigatorio" aria-hidden="true">*</span><input type="number" name="qtd_comprada" min="0" step="any" required></label>
                <label>Valor total pago (R$) <span class="obrigatorio" aria-hidden="true">*</span><input type="number" name="valor_pago" min="0" step="0.01" required></label>
            </div><button>Registrar compra</button>
            <a class="botao secundario" href="compra.php">Voltar a consulta</a>
    </form>
    </section>
    <?php } else { ?>
<section class="area-tabela">
        <div class="cabecalho-tabela">
            <div><h2>Histórico de compras</h2></div>
            <span class="contador"><?= count($compras) ?> registros</span>
        </div>
        <form class="filtros" method="GET"><label>Fornecedor<select name="fornecedor"><option value="">Todos</option>
            <?php foreach ($fornecedores as $f) { ?><option value="<?= htmlspecialchars($f["cnpj"]) ?>" <?= $filtro == $f["cnpj"] ? 'selected' : '' ?>><?= htmlspecialchars($f["nome_fornec"]) ?></option><?php } ?>
    </select></label><button>Filtrar</button><a class="botao secundario" href="compra.php">Limpar</a></form>
    <?php if (empty($compras)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Ingrediente</th><th>Fornecedor</th><th>Data</th><th>Quantidade</th><th>Valor pago</th></tr></thead>
        <tbody>
        <?php foreach ($compras as $c) { ?>
            <tr>
                <td><strong><?= htmlspecialchars($c["nome_ing"]) ?></strong><span class="info-secundaria">Compra #<?= $c["id_compra"] ?></span></td>
                <td><?= htmlspecialchars($c["nome_fornec"]) ?></td>
                <td><?= date("d/m/Y", strtotime($c["data_compra"])) ?></td>
                <td class="numero"><?= htmlspecialchars(str_replace(".", ",", (string) $c["qtd_comprada"])) ?> <?= $c["unidade"] ?></td>
                <td class="numero">R$ <?= number_format($c["valor_pago"], 2, ",", ".") ?></td>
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

            <h3>Registrar compra</h3>
            <pre><code>INSERT INTO compra (data_compra, qtd_comprada, valor_pago, cnpj, id_ingrediente)
VALUES (?, ?, ?, ?, ?);</code></pre>

            <h3>Acrescentar quantidade comprada ao estoque</h3>
            <pre><code>UPDATE ingrediente SET qtd_ing = qtd_ing + ? WHERE id_ingrediente = ?;</code></pre>

            <h3>Consultar compras (com ou sem filtro)</h3>
            <pre><code><?= htmlspecialchars($sql) ?>;</code></pre>
        </details>
    </main>
</body>
</html>
