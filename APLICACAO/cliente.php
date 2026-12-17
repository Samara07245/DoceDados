<?php
require "conexao.php";
$erro = "";
$tela = $_GET["tela"] ?? "consulta";
if (!in_array($tela, ["cadastro"], true)) $tela = "consulta";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tela = "cadastro";
    $cpf = trim($_POST["cpf"]);
    $nome = trim($_POST["nome"]);
    $telefone = trim($_POST["telefone"]);
    $endereco = trim($_POST["endereco"]);
    if ($endereco === "") $endereco = null;

    if (!preg_match("/^[0-9]{11}$/", $cpf) ||
        !preg_match("/^[0-9]{10,11}$/", $telefone) || $nome == "") {
        $erro = "Dados inválidos. Confira o documento, o nome e o telefone.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO cliente
                (cpf, nome_cliente, telefone_cliente, endereco_cliente) VALUES (?, ?, ?, ?)");
            $stmt->execute([$cpf, $nome, $telefone, $endereco]);
            header("Location: cliente.php?sucesso=1");
            exit;
        } catch (PDOException $e) {
            $erro = "Não foi possível cadastrar. Confira os dados e se o documento já existe.";
        }
    }
}
if ($tela == "consulta") {
    $busca = trim(filter_input(INPUT_GET, "busca") ?? "");
    $stmt = $conn->prepare("SELECT * FROM cliente WHERE nome_cliente ILIKE ? ORDER BY nome_cliente");
    $stmt->execute(["%" . $busca . "%"]);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DoceDados - Clientes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>
    <main>
        <h1>Clientes</h1>
<?php if ($erro == "" && isset($_GET["sucesso"])) { ?>
    <p class="mensagem sucesso" role="status">Cadastro realizado com sucesso!</p>
<?php } ?>
<?php if (!empty($erro)) { ?>
    <p class="mensagem erro" role="alert"><?= htmlspecialchars($erro) ?></p>
<?php } ?>
<div class="abas">
    <a class="<?= $tela == "consulta" ? 'selecionada' : '' ?>" href="cliente.php">Consultar clientes</a>
    <a class="<?= $tela == "cadastro" ? 'selecionada' : '' ?>" href="cliente.php?tela=cadastro">+ Novo cliente</a>
</div>
<?php if ($tela == "cadastro") { ?>
<section class="area-formulario">
    <h2>Cadastrar cliente</h2>
    <p class="subtitulo">Informe o CPF e o telefone somente com números.</p>
    <form method="POST" action="cliente.php?tela=cadastro">
        <p class="nota-campos">* Campos obrigatórios</p>
        <div class="campos">
            <label>Nome <span class="obrigatorio" aria-hidden="true">*</span><input name="nome" maxlength="100" required></label>
            <label>CPF <span class="obrigatorio" aria-hidden="true">*</span><input name="cpf" maxlength="11" pattern="[0-9]{11}" inputmode="numeric" required></label>
            <label>Telefone <span class="obrigatorio" aria-hidden="true">*</span><input name="telefone" maxlength="11" pattern="[0-9]{10,11}" inputmode="numeric" required></label>
            <label>Endereço (opcional)<input name="endereco" maxlength="255"></label>
        </div>
        <button>Cadastrar</button>
        <a class="botao secundario" href="cliente.php">Voltar a consulta</a>
    </form>
</section>
<?php } else { ?>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Clientes cadastrados</h2></div>
        <span class="contador"><?= count($clientes) ?> registros</span>
    </div>
    <form method="GET" class="filtros">
        <label>Buscar pelo nome<input name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Digite um nome"></label>
        <button>Buscar</button><a class="botao secundario" href="cliente.php">Limpar</a>
    </form>
    <?php if (empty($clientes)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Cliente / CPF</th><th>Telefone</th><th>Endereço</th></tr></thead>
        <tbody>
        <?php foreach ($clientes as $r) { ?>
            <tr>
                <td><strong><?= htmlspecialchars((string) ($r["nome_cliente"])) ?></strong>
                    <span class="info-secundaria"><?= htmlspecialchars(preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $r["cpf"])) ?></span></td>
                <td><?= htmlspecialchars(preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $r["telefone_cliente"])) ?></td>
                <td><?= htmlspecialchars((string) ($r["endereco_cliente"] ?? "Não informado")) ?></td>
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

            <h3>Cadastrar cliente</h3>
            <pre><code>INSERT INTO cliente (cpf, nome_cliente, telefone_cliente, endereco_cliente)
VALUES (?, ?, ?, ?);</code></pre>

            <h3>Consultar e pesquisar clientes</h3>
            <pre><code>SELECT * FROM cliente WHERE nome_cliente ILIKE ? ORDER BY nome_cliente;</code></pre>
        </details>
    </main>
</body>
</html>
