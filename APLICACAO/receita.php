<?php
require "conexao.php";
$erro = "";
$tela = $_GET["tela"] ?? "consulta";
if (!in_array($tela, ["cadastro"], true)) $tela = "consulta";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tela = "cadastro";
}

$sql_receitas = "SELECT R.*, P.nome_produto
    FROM receita R, produto P
    WHERE R.id_produto = P.id_produto";

$id_detalhe = filter_input(INPUT_GET, "detalhe", FILTER_VALIDATE_INT);
$detalhe = false;
$composicao = [];

if ($id_detalhe > 0 && $tela == "consulta" && $_SERVER["REQUEST_METHOD"] != "POST") {
    $stmt = $conn->prepare($sql_receitas . " AND R.id_receita = ?");
    $stmt->execute([$id_detalhe]);
    $detalhe = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($detalhe) {
        $stmt = $conn->prepare("SELECT I.nome_ing, I.unidade, IR.qtd_usada FROM ingrediente_receita IR, ingrediente I WHERE IR.id_ingrediente = I.id_ingrediente AND IR.id_receita = ? ORDER BY I.nome_ing");
        $stmt->execute([$id_detalhe]);
        $composicao = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $erro = "Receita não encontrada.";
    }
}

// Os ingredientes do cadastro não são necessários na tela de detalhes.
if (!$detalhe && $tela == "cadastro") {
    $ingredientes = $conn->query("SELECT * FROM ingrediente ORDER BY nome_ing")->fetchAll(PDO::FETCH_ASSOC);
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_produto = $_POST["id_produto"];
    $nome_produto = trim($_POST["nome_produto"]);
    $descricao = trim($_POST["descricao"]);
    if ($descricao === "") $descricao = null;
    $nome_receita = trim($_POST["nome_receita"]);
    $rendimento = $_POST["rendimento"];
    $modo = trim($_POST["modo"]);
    try {
        if ($id_produto == "" || $nome_receita == "" || $modo == "" ||
            !preg_match('/^[1-9][0-9]*$/', $rendimento) || ($id_produto == "novo" && $nome_produto == "")) {
            throw new Exception("Preencha os dados da receita e do produto.");
        }
        $composicao = [];
        foreach ($ingredientes as $i) {
            $id = $i["id_ingrediente"];
            $qtd = trim($_POST["qtd"][$id] ?? "");
            if ($qtd === "") continue;
            if (!preg_match('/^[0-9]+(\.[0-9]+)?$/', $qtd) || $qtd <= 0 ||
                ($i["unidade"] == "un" && !preg_match('/^[0-9]+(\.0+)?$/', $qtd))) {
                throw new Exception("Quantidade inválida de " . $i["nome_ing"] . ".");
            }
            $composicao[$id] = $qtd;
        }
        if (empty($composicao)) throw new Exception("Informe pelo menos um ingrediente.");
        $conn->beginTransaction();
        if ($id_produto == "novo") {
            $stmt = $conn->prepare("INSERT INTO produto (nome_produto, descricao) VALUES (?, ?) RETURNING id_produto");
            $stmt->execute([$nome_produto, $descricao]);
            $id_produto = $stmt->fetchColumn();
        }
        $stmt = $conn->prepare("INSERT INTO receita (nome_receita, rendimento, modo_de_preparo, id_produto) VALUES (?, ?, ?, ?) RETURNING id_receita");
        $stmt->execute([$nome_receita, $rendimento, $modo, $id_produto]);
        $id_receita = $stmt->fetchColumn();
        $stmt = $conn->prepare("INSERT INTO ingrediente_receita (id_ingrediente, id_receita, qtd_usada) VALUES (?, ?, ?)");
        foreach ($composicao as $id => $qtd) $stmt->execute([$id, $id_receita, $qtd]);
        $conn->commit();
        header("Location: receita.php?sucesso=1");
        exit;
    } catch (Exception $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $erro = $e instanceof PDOException ? "Não foi possível cadastrar a receita." : $e->getMessage();
    }
}
// Carregar apenas os dados necessários para a tela escolhida.
if (!$detalhe && $tela == "cadastro") {
    $produtos = $conn->query("SELECT * FROM produto ORDER BY nome_produto")->fetchAll(PDO::FETCH_ASSOC);
}
if (!$detalhe && $tela == "consulta") {
    $receitas = $conn->query($sql_receitas . " ORDER BY P.nome_produto, R.nome_receita")->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DoceDados - Receitas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>
    <main>
        <h1>Receitas</h1>
<?php if ($erro == "" && isset($_GET["sucesso"])) { ?>
    <p class="mensagem sucesso" role="status">Receita cadastrada com sucesso!</p>
<?php } ?>
<?php if (!empty($erro)) { ?>
    <p class="mensagem erro" role="alert"><?= htmlspecialchars($erro) ?></p>
<?php } ?>
<?php if ($detalhe) { ?>
    <p><a class="botao secundario" href="receita.php">← Voltar às receitas</a></p>
    <section class="area-formulario">
        <h2><?= htmlspecialchars($detalhe["nome_produto"]) ?> — <?= htmlspecialchars($detalhe["nome_receita"]) ?></h2>
        <p><strong>Rendimento:</strong> <?= $detalhe["rendimento"] ?> un</p>
        <h3>Modo de preparo</h3><p class="texto-longo"><?= htmlspecialchars($detalhe["modo_de_preparo"]) ?></p>
    </section>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Composição da receita</h2></div>
        <span class="contador"><?= count($composicao) ?> registros</span>
    </div>    <?php if (empty($composicao)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Ingrediente</th><th>Quantidade</th></tr></thead>
        <tbody>
        <?php foreach ($composicao as $i) { ?>
            <tr>
                <td><?= htmlspecialchars($i["nome_ing"]) ?></td><td class="numero"><?= htmlspecialchars(str_replace(".", ",", (string) $i["qtd_usada"])) ?> <?= $i["unidade"] ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table></div>
    <?php } ?>
</section>
<?php } else { ?>
<div class="abas">
    <a class="<?= $tela == "consulta" ? 'selecionada' : '' ?>" href="receita.php">Consultar receitas</a>
    <a class="<?= $tela == "cadastro" ? 'selecionada' : '' ?>" href="receita.php?tela=cadastro">+ Nova receita</a>
</div>
<?php if ($tela == "cadastro") { ?>
<section class="area-formulario">
    <h2>Cadastrar receita</h2>
    <form method="POST" action="receita.php?tela=cadastro">
        <p class="nota-campos">* Campos obrigatórios</p>
        <div class="campos"><label>Produto <span class="obrigatorio" aria-hidden="true">*</span><select name="id_produto" required><option value="">Selecione</option><option value="novo" <?= ($_GET["produto"] ?? "") == "novo" ? 'selected' : '' ?>>Novo produto</option>
        <?php foreach ($produtos as $p) { ?><option value="<?= $p["id_produto"] ?>"><?= htmlspecialchars($p["nome_produto"]) ?></option><?php } ?>
        </select></label></div>
        <fieldset><legend>Somente para novo produto</legend><div class="campos"><label>Nome do produto<input name="nome_produto" maxlength="100"></label><label>Descrição<textarea name="descricao" rows="2"></textarea></label></div></fieldset>
        <div class="campos"><label>Nome da receita <span class="obrigatorio" aria-hidden="true">*</span><input name="nome_receita" maxlength="100" required></label><label>Rendimento (un) <span class="obrigatorio" aria-hidden="true">*</span><input type="number" name="rendimento" min="1" step="1" required></label></div>
        <label>Modo de preparo <span class="obrigatorio" aria-hidden="true">*</span><textarea name="modo" rows="4" required></textarea></label>
        <h3>Ingredientes</h3><p class="subtitulo">Preencha apenas os ingredientes usados em uma execução.</p>
        <div class="campos">
        <?php foreach ($ingredientes as $i) { ?>
            <label><?= htmlspecialchars($i["nome_ing"]) ?> (<?= $i["unidade"] ?>)<input type="number" name="qtd[<?= $i["id_ingrediente"] ?>]" min="0" step="<?= $i["unidade"] == 'un' ? '1' : 'any' ?>"></label>
        <?php } ?>
        </div><button>Cadastrar receita</button>
        <a class="botao secundario" href="receita.php">Voltar à consulta</a>
    </form>
</section>
<?php } else { ?>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Receitas cadastradas</h2></div>
        <span class="contador"><?= count($receitas) ?> registros</span>
    </div>    <?php if (empty($receitas)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Produto / Receita</th><th>Rendimento</th><th>Detalhes</th></tr></thead>
        <tbody>
        <?php foreach ($receitas as $r) { ?>
            <tr>
                <td><strong><?= htmlspecialchars($r["nome_produto"]) ?></strong><span class="info-secundaria"><?= htmlspecialchars($r["nome_receita"]) ?></span></td>
                <td><?= $r["rendimento"] ?> un</td><td><a class="botao secundario" href="receita.php?detalhe=<?= $r["id_receita"] ?>">Ver receita</a></td>
            </tr>
        <?php } ?>
        </tbody>
    </table></div>
    <?php } ?>
</section>
<?php } ?>
        <?php } ?>
        <details class="painel-sql">
            <summary>Principais comandos SQL</summary>
            <p class="subtitulo">
                Os sinais ? são parâmetros preenchidos pelo PDO.
            </p>

            <h3>Cadastrar produto</h3>
            <pre><code>INSERT INTO produto (nome_produto, descricao) VALUES (?, ?) RETURNING id_produto;</code></pre>

            <h3>Cadastrar receita</h3>
            <pre><code>INSERT INTO receita (nome_receita, rendimento, modo_de_preparo, id_produto)
VALUES (?, ?, ?, ?)
RETURNING id_receita;</code></pre>

            <h3>Cadastrar composição da receita</h3>
            <pre><code>INSERT INTO ingrediente_receita (id_ingrediente, id_receita, qtd_usada) VALUES (?, ?, ?);</code></pre>

            <h3>Consultar ingredientes da receita</h3>
            <pre><code>SELECT I.nome_ing, I.unidade, IR.qtd_usada
FROM ingrediente_receita IR, ingrediente I
WHERE IR.id_ingrediente = I.id_ingrediente
  AND IR.id_receita = ?
ORDER BY I.nome_ing;</code></pre>
        </details>
    </main>
</body>
</html>
