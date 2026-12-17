<?php $pagina = basename($_SERVER["SCRIPT_NAME"]); ?>
<header class="menu-lateral">
    <div class="marca-area">
        <a class="marca" href="index.php">DoceDados</a>
        <span>Gestão de confeitaria</span>
    </div>
    <nav aria-label="Menu principal">
        <div class="grupo-menu">
            <p>Geral</p>
            <a href="index.php" class="<?= $pagina == 'index.php' ? 'ativo' : '' ?>">Início</a>
        </div>
        <div class="grupo-menu">
            <p>Cadastros</p>
            <a href="cliente.php" class="<?= $pagina == 'cliente.php' ? 'ativo' : '' ?>">Clientes</a>
            <a href="fornecedor.php" class="<?= $pagina == 'fornecedor.php' ? 'ativo' : '' ?>">Fornecedores</a>
            <a href="ingrediente.php" class="<?= $pagina == 'ingrediente.php' ? 'ativo' : '' ?>">Ingredientes</a>
            <a href="produto.php" class="<?= $pagina == 'produto.php' ? 'ativo' : '' ?>">Produtos</a>
            <a href="receita.php" class="<?= $pagina == 'receita.php' ? 'ativo' : '' ?>">Receitas</a>
        </div>
        <div class="grupo-menu">
            <p>Operações</p>
            <a href="compra.php" class="<?= $pagina == 'compra.php' ? 'ativo' : '' ?>">Compras</a>
            <a href="lote.php" class="<?= $pagina == 'lote.php' ? 'ativo' : '' ?>">Produção</a>
            <a href="encomenda.php" class="<?= $pagina == 'encomenda.php' ? 'ativo' : '' ?>">Encomendas</a>
        </div>
        <div class="grupo-menu">
            <p>Gerenciamento</p>
            <a href="relatorio.php" class="<?= $pagina == 'relatorio.php' ? 'ativo' : '' ?>">Relatórios</a>
        </div>
    </nav>
</header>
