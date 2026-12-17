<?php
require "conexao.php";
$erro = "";
$tela = $_GET["tela"] ?? "consulta";
if (!in_array($tela, ["cadastro"], true)) $tela = "consulta";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tela = "cadastro";
    $cnpj = trim($_POST["cnpj"]);
    $nome = trim($_POST["nome"]);
    $telefone = trim($_POST["telefone"]);
    $endereco = trim($_POST["endereco"]);
    if ($endereco === "") $endereco = null;

    if (!preg_match("/^[0-9]{14}$/", $cnpj) ||
        !preg_match("/^[0-9]{10,11}$/", $telefone) || $nome == "") {
        $erro = "Dados inválidos. Confira o documento, o nome e o telefone.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO fornecedor
                (cnpj, nome_fornec, telefone_fornec, endereco_fornec) VALUES (?, ?, ?, ?)");
            $stmt->execute([$cnpj, $nome, $telefone, $endereco]);
            header("Location: fornecedor.php?sucesso=1");
            exit;
        } catch (PDOException $e) {
            $erro = "Não foi possível cadastrar. Confira os dados e se o documento já existe.";
        }
    }
}
if ($tela == "consulta") {
    $busca = trim(filter_input(INPUT_GET, "busca") ?? "");
    $stmt = $conn->prepare("SELECT * FROM fornecedor WHERE nome_fornec ILIKE ? ORDER BY nome_fornec");
    $stmt->execute(["%" . $busca . "%"]);
    $fornecedores = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DoceDados - Fornecedores</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>
    <main>
        <h1>Fornecedores</h1>
<?php if ($erro == "" && isset($_GET["sucesso"])) { ?>
    <p class="mensagem sucesso" role="status">Cadastro realizado com sucesso!</p>
<?php } ?>
<?php if (!empty($erro)) { ?>
    <p class="mensagem erro" role="alert"><?= htmlspecialchars($erro) ?></p>
<?php } ?>
<div class="abas">
    <a class="<?= $tela == "consulta" ? 'selecionada' : '' ?>" href="fornecedor.php">Consultar fornecedores</a>
    <a class="<?= $tela == "cadastro" ? 'selecionada' : '' ?>" href="fornecedor.php?tela=cadastro">+ Novo fornecedor</a>
</div>
<?php if ($tela == "cadastro") { ?>
<section class="area-formulario">
    <h2>Cadastrar fornecedor</h2>
    <p class="subtitulo">Informe o documento e o telefone somente com números.</p>
    <form method="POST" action="fornecedor.php?tela=cadastro">
        <p class="nota-campos">* Campos obrigatórios</p>
        <div class="campos">
            <label>Nome <span class="obrigatorio" aria-hidden="true">*</span><input name="nome" maxlength="100" required></label>
            <label>CNPJ <span class="obrigatorio" aria-hidden="true">*</span><input name="cnpj" maxlength="14" pattern="[0-9]{14}" inputmode="numeric" required></label>
            <label>Telefone <span class="obrigatorio" aria-hidden="true">*</span><input name="telefone" maxlength="11" pattern="[0-9]{10,11}" inputmode="numeric" required></label>
            <label>Endereço (opcional)<input name="endereco" maxlength="255"></label>
        </div>
        <button>Cadastrar</button>
        <a class="botao secundario" href="fornecedor.php">Voltar a consulta</a>
    </form>
</section>
<?php } else { ?>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Fornecedores cadastrados</h2></div>
        <span class="contador"><?= count($fornecedores) ?> registros</span>
    </div>
    <form method="GET" class="filtros">
        <label>Buscar pelo nome<input name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Digite um nome"></label>
        <button>Buscar</button><a class="botao secundario" href="fornecedor.php">Limpar</a>
    </form>
    <?php if (empty($fornecedores)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Fornecedor / CNPJ</th><th>Telefone</th><th>Endereço</th></tr></thead>
        <tbody>
        <?php foreach ($fornecedores as $r) { ?>
            <tr>
                <td><strong><?= htmlspecialchars((string) ($r["nome_fornec"])) ?></strong>
                    <span class="info-secundaria"><?= htmlspecialchars(preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $r["cnpj"])) ?></span></td>
                <td><?= htmlspecialchars(preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $r["telefone_fornec"])) ?></td>
                <td><?= htmlspecialchars((string) ($r["endereco_fornec"] ?? "Não informado")) ?></td>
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

            <h3>Cadastrar fornecedor</h3>
            <pre><code>INSERT INTO fornecedor (cnpj, nome_fornec, telefone_fornec, endereco_fornec)
VALUES (?, ?, ?, ?);</code></pre>

            <h3>Consultar e pesquisar fornecedores</h3>
            <pre><code>SELECT * FROM fornecedor WHERE nome_fornec ILIKE ? ORDER BY nome_fornec;</code></pre>
        </details>
    </main>
</body>
</html>
