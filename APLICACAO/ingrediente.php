<?php
require "conexao.php";
$erro = "";
$tela = $_GET["tela"] ?? "consulta";
if (!in_array($tela, ["cadastro", "alterar"], true)) $tela = "consulta";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tela = isset($_POST["alterar"]) ? "alterar" : "cadastro";
    try {
        $minimo = trim($_POST["qtd_min"]);
        if (!preg_match('/^[0-9]+(\.[0-9]+)?$/', $minimo)) {
            throw new Exception("Quantidade mínima inválida.");
        }
        if (isset($_POST["cadastrar"])) {
            $nome = trim($_POST["nome"]);
            $unidade = $_POST["unidade"];
            if ($nome == "" || !in_array($unidade, ["kg", "un", "l"])) {
                throw new Exception("Dados inválidos.");
            }
        } else {
            $id = $_POST["id_ingrediente"];
            $stmt = $conn->prepare("SELECT unidade FROM ingrediente WHERE id_ingrediente = ?");
            $stmt->execute([$id]);
            $unidade = $stmt->fetchColumn();
        }
        if ($unidade === false || ($unidade == "un" && !preg_match('/^[0-9]+(\.0+)?$/', $minimo))) {
            throw new Exception("Ingredientes em unidades exigem quantidades inteiras.");
        }
        if (isset($_POST["cadastrar"])) {
            $stmt = $conn->prepare("INSERT INTO ingrediente (nome_ing, unidade, qtd_min) VALUES (?, ?, ?)");
            $stmt->execute([$nome, $unidade, $minimo]);
        } else {
            $stmt = $conn->prepare("UPDATE ingrediente SET qtd_min = ? WHERE id_ingrediente = ?");
            $stmt->execute([$minimo, $id]);
        }
        header("Location: ingrediente.php?sucesso=1");
        exit;
    } catch (Exception $e) {
        $erro = $e instanceof PDOException ? "Não foi possível salvar o ingrediente." : $e->getMessage();
    }
}
if ($tela != "cadastro") {
    $ingredientes = $conn->query("SELECT *, qtd_ing < qtd_min AS alerta FROM ingrediente ORDER BY nome_ing")->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DoceDados - Ingredientes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>
    <main>
        <h1>Ingredientes</h1>
<?php if ($erro == "" && isset($_GET["sucesso"])) { ?>
    <p class="mensagem sucesso" role="status">Ingrediente salvo com sucesso!</p>
<?php } ?>
<?php if (!empty($erro)) { ?>
    <p class="mensagem erro" role="alert"><?= htmlspecialchars($erro) ?></p>
<?php } ?>
<div class="abas">
    <a class="<?= $tela == "consulta" ? 'selecionada' : '' ?>" href="ingrediente.php">Consultar estoque</a>
    <a class="<?= $tela == "cadastro" ? 'selecionada' : '' ?>" href="ingrediente.php?tela=cadastro">+ Novo ingrediente</a>
    <a class="<?= $tela == "alterar" ? 'selecionada' : '' ?>" href="ingrediente.php?tela=alterar">Alterar mínimo</a>
</div>
<?php if ($tela == "cadastro") { ?>
<section class="area-formulario">
    <h2>Cadastrar ingrediente</h2>
    <form method="POST" action="ingrediente.php?tela=cadastro">
        <p class="nota-campos">* Campos obrigatórios</p>
        <div class="campos"><label>Nome <span class="obrigatorio" aria-hidden="true">*</span><input name="nome" maxlength="100" required></label>
        <label>Unidade<select name="unidade"><option>kg</option><option>un</option><option>l</option></select></label>
        <label>Quantidade mínima <span class="obrigatorio" aria-hidden="true">*</span><input type="number" name="qtd_min" min="0" step="any" value="0" required></label></div>
        <button name="cadastrar">Cadastrar</button>
        <a class="botao secundario" href="ingrediente.php">Voltar a consulta</a>
    </form>
</section>
<?php } elseif ($tela == "alterar") { ?>
<section class="area-formulario">
    <h2>Alterar quantidade mínima</h2>
    <form method="POST" action="ingrediente.php?tela=alterar">
        <p class="nota-campos">* Campos obrigatórios</p>
        <div class="campos"><label>Ingrediente <span class="obrigatorio" aria-hidden="true">*</span><select name="id_ingrediente" required><option value="">Selecione</option>
        <?php foreach ($ingredientes as $i) { ?><option value="<?= $i["id_ingrediente"] ?>"><?= htmlspecialchars($i["nome_ing"]) ?> (<?= $i["unidade"] ?>)</option><?php } ?>
        </select></label><label>Novo mínimo <span class="obrigatorio" aria-hidden="true">*</span><input type="number" name="qtd_min" min="0" step="any" required></label></div>
        <button name="alterar">Alterar</button>
        <a class="botao secundario" href="ingrediente.php">Voltar a consulta</a>
    </form>
</section>
<?php } else { ?>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Controle de estoque</h2></div>
        <span class="contador"><?= count($ingredientes) ?> registros</span>
    </div>    <?php if (empty($ingredientes)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Ingrediente</th><th>Estoque atual</th><th>Mínimo</th><th>Situação</th></tr></thead>
        <tbody>
        <?php foreach ($ingredientes as $i) { ?>
            <tr>
                <td><strong><?= htmlspecialchars($i["nome_ing"]) ?></strong></td>
                <td class="numero <?= $i["alerta"] ? 'vermelho' : '' ?>"><?= htmlspecialchars(str_replace(".", ",", (string) $i["qtd_ing"])) ?> <?= $i["unidade"] ?></td>
                <td><?= htmlspecialchars(str_replace(".", ",", (string) $i["qtd_min"])) ?> <?= $i["unidade"] ?></td>
                <td><span class="status <?= $i["alerta"] ? 'alerta' : 'adequado' ?>"><?= $i["alerta"] ? 'Abaixo do mínimo' : 'Adequado' ?></span></td>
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

            <h3>Cadastrar ingrediente</h3>
            <pre><code>INSERT INTO ingrediente (nome_ing, unidade, qtd_min) VALUES (?, ?, ?);</code></pre>

            <h3>Alterar quantidade mínima</h3>
            <pre><code>UPDATE ingrediente SET qtd_min = ? WHERE id_ingrediente = ?;</code></pre>

            <h3>Consultar estoque e situação dos ingredientes</h3>
            <pre><code>SELECT *, qtd_ing &lt; qtd_min AS alerta
FROM ingrediente
ORDER BY nome_ing;</code></pre>
        </details>
    </main>
</body>
</html>
