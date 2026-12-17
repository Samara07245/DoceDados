<?php
require "conexao.php";
$erro = "";
$tela = $_GET["tela"] ?? "consulta";
if (!in_array($tela, ["cadastro"], true)) $tela = "consulta";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tela = isset($_POST["cadastrar"]) ? "cadastro" : "consulta";
}

// Consultas e operações da encomenda.
$sql_produtos = "SELECT * FROM produto ORDER BY nome_produto";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        if (isset($_POST["cancelar"])) {
            $stmt = $conn->prepare("UPDATE encomenda SET status = 'cancelada' WHERE id_encomenda = ? AND status = 'pendente'");
            $stmt->execute([$_POST["cancelar"]]);
            if ($stmt->rowCount() == 0) throw new Exception("Encomenda não pode ser cancelada.");
        } elseif (isset($_POST["concluir"])) {
            $id = $_POST["concluir"];
            $conn->beginTransaction();
            $stmt = $conn->prepare("SELECT id_encomenda FROM encomenda WHERE id_encomenda = ? AND status = 'pendente' AND data_pedido <= CURRENT_DATE FOR UPDATE");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() === false) throw new Exception("Encomenda não pode ser concluída.");
            $stmt = $conn->prepare("SELECT id_produto, qtd_solicitada FROM item_encomenda WHERE id_encomenda = ?");
            $stmt->execute([$id]);
            $faltam = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            if (empty($faltam)) throw new Exception("Encomenda sem produtos.");
            // Bloqueia apenas o lote; a receita não é alterada.
            $consulta_lote = $conn->prepare("SELECT R.id_produto FROM lote L, receita R
                WHERE L.id_receita = R.id_receita AND L.id_lote = ? AND L.data_validade >= CURRENT_DATE FOR UPDATE OF L");
            $consulta_saldo = $conn->prepare("SELECT qtd_restante FROM saldo_lote WHERE id_lote = ?");
            $inserir = $conn->prepare("INSERT INTO retirada_lote (id_encomenda, id_lote, qtd_retirada_lote) VALUES (?, ?, ?)");
            $retiradas = $_POST["retirada"] ?? [];
            ksort($retiradas, SORT_NUMERIC);
            foreach ($retiradas as $id_lote => $qtd) {
                $qtd = trim($qtd);
                if ($qtd === "") continue;
                if (!preg_match('/^[1-9][0-9]*$/', $qtd)) throw new Exception("Quantidade inválida.");
                $consulta_lote->execute([$id_lote]);
                $produto = $consulta_lote->fetchColumn();
                if ($produto === false || !isset($faltam[$produto])) throw new Exception("Lote inválido para esta encomenda.");
                // Consultar o saldo depois de bloquear a linha do lote.
                $consulta_saldo->execute([$id_lote]);
                $saldo = $consulta_saldo->fetchColumn();
                if ($saldo === false || $qtd > $saldo || $qtd > $faltam[$produto]) throw new Exception("Quantidade retirada incorreta.");
                $inserir->execute([$id, $id_lote, $qtd]);
                $faltam[$produto] -= $qtd;
            }
            if (array_sum($faltam) != 0) throw new Exception("Atenda todos os produtos solicitados.");
            $stmt = $conn->prepare("UPDATE encomenda SET status = 'concluida', data_conclusao = CURRENT_DATE WHERE id_encomenda = ?");
            $stmt->execute([$id]);
            $conn->commit();
        } elseif (isset($_POST["cadastrar"])) {
            $cpf = $_POST["cpf"];
            $pedido = $_POST["data_pedido"];
            $prevista = $_POST["data_prevista"];
            if ($pedido == "" || $prevista == "" || $prevista < $pedido) throw new Exception("Datas inválidas.");
            $produtos = $conn->query($sql_produtos)->fetchAll(PDO::FETCH_ASSOC);
            $itens = [];
            foreach ($produtos as $p) {
                $id = $p["id_produto"];
                $qtd = trim($_POST["qtd"][$id] ?? "");
                $preco = trim($_POST["preco"][$id] ?? "");
                if ($qtd === "" && $preco === "") continue;
                if (!preg_match('/^[1-9][0-9]*$/', $qtd) || !preg_match('/^[0-9]+(\.[0-9]+)?$/', $preco)) throw new Exception("Quantidade ou preço inválido.");
                $itens[] = [$id, $qtd, $preco];
            }
            if (empty($itens)) throw new Exception("Informe pelo menos um produto.");
            $conn->beginTransaction();
            $stmt = $conn->prepare("INSERT INTO encomenda (data_pedido, data_prevista, cpf) VALUES (?, ?, ?) RETURNING id_encomenda");
            $stmt->execute([$pedido, $prevista, $cpf]);
            $id_encomenda = $stmt->fetchColumn();
            $stmt = $conn->prepare("INSERT INTO item_encomenda (id_encomenda, id_produto, qtd_solicitada, preco_praticado) VALUES (?, ?, ?, ?)");
            foreach ($itens as $i) $stmt->execute([$id_encomenda, $i[0], $i[1], $i[2]]);
            $conn->commit();
        } else {
            throw new Exception("Operação inválida.");
        }
        if (isset($_POST["concluir"])) {
            header("Location: encomenda.php?detalhe=" . $id . "&sucesso=concluir");
        } elseif (isset($_POST["cancelar"])) {
            header("Location: encomenda.php?sucesso=cancelar");
        } else {
            header("Location: encomenda.php?sucesso=cadastrar");
        }
        exit;
    } catch (Exception $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $erro = $e instanceof PDOException ? "Não foi possível realizar a operação." : $e->getMessage();
    }
}
$status = filter_input(INPUT_GET, "status") ?? "";
if (!in_array($status, ["pendente", "concluida", "cancelada"])) $status = "";
$nomes_status = ["pendente" => "Pendente", "concluida" => "Concluída", "cancelada" => "Cancelada"];
$sql_encomendas = "SELECT E.*, C.nome_cliente, SUM(IE.qtd_solicitada * IE.preco_praticado) AS total
    FROM encomenda E, cliente C, item_encomenda IE
    WHERE E.cpf = C.cpf AND E.id_encomenda = IE.id_encomenda";
$agrupamento = " GROUP BY E.id_encomenda, C.nome_cliente";
$id_concluir = filter_input(INPUT_GET, "concluir", FILTER_VALIDATE_INT);
$id_detalhe = filter_input(INPUT_GET, "detalhe", FILTER_VALIDATE_INT);
$id = $id_concluir > 0 ? $id_concluir : $id_detalhe;
$detalhe = false;
$itens = [];
$lotes = [];
$retiradas = [];
// SQL base também apresentado na seção de comandos.
$sql = $sql_encomendas . $agrupamento . " ORDER BY E.data_pedido DESC, E.id_encomenda DESC";
if ($id > 0 && $tela == "consulta") {
    $sql = $sql_encomendas . " AND E.id_encomenda = ?" . $agrupamento;
    $stmt = $conn->prepare($sql);
    $stmt->execute([$id]);
    $detalhe = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($detalhe) {
        $stmt = $conn->prepare("SELECT IE.*, P.nome_produto, IE.qtd_solicitada * IE.preco_praticado AS subtotal
            FROM item_encomenda IE, produto P WHERE IE.id_produto = P.id_produto AND IE.id_encomenda = ? ORDER BY P.nome_produto");
        $stmt->execute([$id]);
        $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($id_concluir > 0 && $detalhe["status"] == "pendente") {
            $stmt = $conn->prepare("SELECT L.id_lote, P.nome_produto, L.data_validade, S.qtd_restante, IE.qtd_solicitada
                FROM lote L, receita R, produto P, saldo_lote S, item_encomenda IE
                WHERE L.id_receita = R.id_receita AND R.id_produto = P.id_produto AND L.id_lote = S.id_lote AND P.id_produto = IE.id_produto
                AND IE.id_encomenda = ? AND L.data_validade >= CURRENT_DATE AND S.qtd_restante > 0 ORDER BY P.nome_produto, L.data_validade, L.id_lote");
            $stmt->execute([$id]);
            $lotes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($detalhe["status"] == "concluida") {
            $stmt = $conn->prepare("SELECT RL.id_lote, P.nome_produto, RL.qtd_retirada_lote
                FROM retirada_lote RL, lote L, receita R, produto P WHERE RL.id_lote = L.id_lote AND L.id_receita = R.id_receita AND R.id_produto = P.id_produto AND RL.id_encomenda = ? ORDER BY P.nome_produto, RL.id_lote");
            $stmt->execute([$id]);
            $retiradas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } else $erro = "Encomenda não encontrada.";
}
// Consultas do formulário: somente durante o cadastro.
if (!$detalhe && $tela == "cadastro") {
    $clientes = $conn->query("SELECT * FROM cliente ORDER BY nome_cliente")->fetchAll(PDO::FETCH_ASSOC);
    if (!isset($produtos)) {
        $produtos = $conn->query($sql_produtos)->fetchAll(PDO::FETCH_ASSOC);
    }

}

// Listagem: somente na tela de consulta.
if (!$detalhe && $tela == "consulta") {
    $sql = $sql_encomendas;
    $parametros = [];
    if ($status != "") {
        $sql .= " AND E.status = ?";
        $parametros = [$status];
    }
    $sql .= $agrupamento . " ORDER BY E.data_pedido DESC, E.id_encomenda DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($parametros);
    $encomendas = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DoceDados - Encomendas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>
    <main>
        <h1>Encomendas</h1>
<?php if ($erro == "" && isset($_GET["sucesso"])) { ?>
    <p class="mensagem sucesso" role="status">
        <?php if ($_GET["sucesso"] == "concluir") { ?>
            Encomenda concluída com sucesso!
        <?php } elseif ($_GET["sucesso"] == "cancelar") { ?>
            Encomenda cancelada com sucesso!
        <?php } else { ?>
            Encomenda cadastrada com sucesso!
        <?php } ?>
    </p>
<?php } ?>
<?php if (!empty($erro)) { ?>
    <p class="mensagem erro" role="alert"><?= htmlspecialchars($erro) ?></p>
<?php } ?>
<?php if ($detalhe) { ?>
    <p><a class="botao secundario" href="encomenda.php">← Voltar as encomendas</a></p>
    <section class="area-formulario">
        <div class="cabecalho-tabela"><div><h2><?= $id_concluir > 0 && $detalhe["status"] == "pendente" ? 'Concluir encomenda' : 'Detalhes da encomenda' ?> #<?= $id ?></h2><p class="subtitulo"><?= htmlspecialchars($detalhe["nome_cliente"]) ?></p></div><span class="status <?= $detalhe["status"] ?>"><?= $nomes_status[$detalhe["status"]] ?></span></div>
        <div class="resumo"><div><small>Data do pedido</small><strong><?= date("d/m/Y", strtotime($detalhe["data_pedido"])) ?></strong></div><div><small>Entrega prevista</small><strong><?= date("d/m/Y", strtotime($detalhe["data_prevista"])) ?></strong></div><div><small>Conclusão</small><strong><?= $detalhe["data_conclusao"] ? date("d/m/Y", strtotime($detalhe["data_conclusao"])) : '—' ?></strong></div><div><small>Valor total</small><strong>R$ <?= number_format($detalhe["total"], 2, ",", ".") ?></strong></div></div>
        <?php if ($id_concluir <= 0 && $detalhe["status"] == "pendente") { ?><p><a class="botao" href="encomenda.php?concluir=<?= $id ?>">Concluir encomenda</a></p><?php } ?>
    </section>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Produtos solicitados</h2><p class="subtitulo">Confira as quantidades e os valores do pedido.</p></div>
        <span class="contador"><?= count($itens) ?> registros</span>
    </div>    <?php if (empty($itens)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Produto</th><th>Quantidade</th><th>Preço unitário</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($itens as $i) { ?>
            <tr>
                <td><strong><?= htmlspecialchars($i["nome_produto"]) ?></strong></td><td><?= $i["qtd_solicitada"] ?> un</td><td>R$ <?= number_format($i["preco_praticado"], 2, ",", ".") ?></td><td class="numero">R$ <?= number_format($i["subtotal"], 2, ",", ".") ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table></div>
    <?php } ?>
</section>
    <?php if ($id_concluir > 0 && $detalhe["status"] == "pendente") { ?>
    <section class="area-formulario">
        <h2>Retirada de lotes</h2><p class="subtitulo">Preencha somente os lotes utilizados. A soma das retiradas deve atender exatamente cada produto solicitado.</p>
        <?php if (empty($lotes)) { ?><p class="mensagem erro">Não há lotes disponíveis para os produtos solicitados.</p><?php } else { ?>
        <form method="POST" action="encomenda.php?concluir=<?= $id ?>">
            <div class="rolagem"><table><thead><tr><th>Lote / Produto</th><th>Validade</th><th>Saldo</th><th>Retirada (un)</th></tr></thead><tbody>
            <?php foreach ($lotes as $l) { ?><tr>
                <td><strong><?= htmlspecialchars($l["nome_produto"]) ?></strong><span class="info-secundaria">Lote #<?= $l["id_lote"] ?> · Pedido: <?= $l["qtd_solicitada"] ?> un</span></td>
                <td><?= date("d/m/Y", strtotime($l["data_validade"])) ?></td><td><?= $l["qtd_restante"] ?> un</td>
                <td><input aria-label="Retirada do lote <?= $l["id_lote"] ?>" type="number" name="retirada[<?= $l["id_lote"] ?>]" min="1" step="1" max="<?= $l["qtd_restante"] ?>" placeholder="—" value="<?= htmlspecialchars((string) ($_POST["retirada"][$l["id_lote"]] ?? "")) ?>"></td>
            </tr><?php } ?></tbody></table></div>
            <div class="acoes"><button name="concluir" value="<?= $id ?>">Confirmar conclusão</button><a class="botao secundario" href="encomenda.php?detalhe=<?= $id ?>">Voltar aos detalhes</a></div>
        </form><?php } ?>
    </section>
    <?php } elseif ($detalhe["status"] == "concluida") { ?>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Lotes utilizados</h2><p class="subtitulo">Histórico das retiradas realizadas.</p></div>
        <span class="contador"><?= count($retiradas) ?> registros</span>
    </div>    <?php if (empty($retiradas)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Lote</th><th>Produto</th><th>Quantidade retirada</th></tr></thead>
        <tbody>
        <?php foreach ($retiradas as $r) { ?>
            <tr>
                <td>#<?= $r["id_lote"] ?></td><td><?= htmlspecialchars($r["nome_produto"]) ?></td><td><?= $r["qtd_retirada_lote"] ?> un</td>
            </tr>
        <?php } ?>
        </tbody>
    </table></div>
    <?php } ?>
</section>
    <?php } ?>
<?php } else { ?>
<div class="abas">
    <a class="<?= $tela == "consulta" ? 'selecionada' : '' ?>" href="encomenda.php">Consultar encomendas</a>
    <a class="<?= $tela == "cadastro" ? 'selecionada' : '' ?>" href="encomenda.php?tela=cadastro">+ Nova encomenda</a>
</div>
<?php if ($tela == "cadastro") { ?>
<section class="area-formulario">
    <h2>Cadastrar encomenda</h2>
    <form method="POST" action="encomenda.php?tela=cadastro">
        <p class="nota-campos">* Campos obrigatórios</p>
        <div class="campos"><label>Cliente <span class="obrigatorio" aria-hidden="true">*</span><select name="cpf" required><option value="">Selecione</option>
        <?php foreach ($clientes as $c) { ?><option value="<?= htmlspecialchars($c["cpf"]) ?>"><?= htmlspecialchars($c["nome_cliente"] . ' — ' . $c["cpf"]) ?></option><?php } ?></select></label>
        <label>Data do pedido <span class="obrigatorio" aria-hidden="true">*</span><input type="date" name="data_pedido" required></label><label>Entrega prevista <span class="obrigatorio" aria-hidden="true">*</span><input type="date" name="data_prevista" required></label></div>
        <h3>Produtos solicitados</h3><p class="subtitulo">Informe quantidade e preço unitário apenas dos produtos desejados.</p>
        <div class="rolagem"><table><thead><tr><th>Produto</th><th>Quantidade</th><th>Preço unitário (R$)</th></tr></thead><tbody>
        <?php foreach ($produtos as $p) { ?><tr><td><?= htmlspecialchars($p["nome_produto"]) ?></td>
        <td><input type="number" aria-label="Quantidade de <?= htmlspecialchars($p["nome_produto"]) ?>" name="qtd[<?= $p["id_produto"] ?>]" min="1" step="1"></td>
        <td><input type="number" aria-label="Preço de <?= htmlspecialchars($p["nome_produto"]) ?>" name="preco[<?= $p["id_produto"] ?>]" min="0" step="0.01"></td></tr><?php } ?></tbody></table></div>
        <button name="cadastrar">Cadastrar encomenda</button>
        <a class="botao secundario" href="encomenda.php">Voltar a consulta</a>
    </form>
</section>
<?php } else { ?>
<section class="area-tabela">
    <div class="cabecalho-tabela">
        <div><h2>Encomendas cadastradas</h2></div>
        <span class="contador"><?= count($encomendas) ?> registros</span>
    </div>
    <form method="GET" class="filtros"><label>Status<select name="status"><option value="">Todos</option>
        <?php foreach ($nomes_status as $chave => $nome) { ?><option value="<?= $chave ?>" <?= $status == $chave ? 'selected' : '' ?>><?= $nome ?></option><?php } ?></select></label>
        <button>Filtrar</button><a class="botao secundario" href="encomenda.php">Limpar</a>
    </form>
    <?php if (empty($encomendas)) { ?>
        <p class="vazio">Nenhum registro encontrado.</p>
    <?php } else { ?>
    <div class="rolagem"><table>
        <thead><tr><th>Pedido / Cliente</th><th>Pedido / Entrega prevista</th><th>Status</th><th>Valor total</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($encomendas as $e) { ?>
            <tr>
                <td><strong>#<?= $e["id_encomenda"] ?> — <?= htmlspecialchars($e["nome_cliente"]) ?></strong></td>
                <td><?= date("d/m/Y", strtotime($e["data_pedido"])) ?><span class="info-secundaria">Entrega: <?= date("d/m/Y", strtotime($e["data_prevista"])) ?></span></td>
                <td><span class="status <?= $e["status"] ?>"><?= $nomes_status[$e["status"]] ?></span></td>
                <td class="numero">R$ <?= number_format($e["total"], 2, ",", ".") ?></td>
                <td><div class="acoes"><a class="botao secundario" href="encomenda.php?detalhe=<?= $e["id_encomenda"] ?>">Detalhes</a>
                    <?php if ($e["status"] == "pendente") { ?><a class="botao" href="encomenda.php?concluir=<?= $e["id_encomenda"] ?>">Concluir</a>
                    <form method="POST" action="encomenda.php"><button class="perigo" name="cancelar" value="<?= $e["id_encomenda"] ?>">Cancelar</button></form><?php } ?></div></td>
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

            <h3>Cancelar encomenda pendente</h3>
            <pre><code>UPDATE encomenda SET status = 'cancelada' WHERE id_encomenda = ? AND status = 'pendente';</code></pre>

            <h3>Registrar retirada do lote</h3>
            <pre><code>INSERT INTO retirada_lote (id_encomenda, id_lote, qtd_retirada_lote) VALUES (?, ?, ?);</code></pre>

            <h3>Concluir encomenda</h3>
            <pre><code>UPDATE encomenda
SET status = 'concluida', data_conclusao = CURRENT_DATE
WHERE id_encomenda = ?;</code></pre>

            <h3>Cadastrar encomenda</h3>
            <pre><code>INSERT INTO encomenda (data_pedido, data_prevista, cpf)
VALUES (?, ?, ?)
RETURNING id_encomenda;</code></pre>

            <h3>Cadastrar itens da encomenda</h3>
            <pre><code>INSERT INTO item_encomenda (id_encomenda, id_produto, qtd_solicitada, preco_praticado)
VALUES (?, ?, ?, ?);</code></pre>

            <h3>Consultar encomendas (listagem ou detalhes)</h3>
            <pre><code><?= htmlspecialchars($sql) ?>;</code></pre>

            <h3>Consultar lotes disponíveis para conclusão</h3>
            <pre><code>SELECT L.id_lote, P.nome_produto, L.data_validade, S.qtd_restante, IE.qtd_solicitada
FROM lote L, receita R, produto P, saldo_lote S, item_encomenda IE
WHERE L.id_receita = R.id_receita
  AND R.id_produto = P.id_produto
  AND L.id_lote = S.id_lote
  AND P.id_produto = IE.id_produto
  AND IE.id_encomenda = ?
  AND L.data_validade &gt;= CURRENT_DATE
  AND S.qtd_restante &gt; 0
ORDER BY P.nome_produto, L.data_validade, L.id_lote;</code></pre>
        </details>
    </main>
</body>
</html>
