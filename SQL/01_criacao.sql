--DOMINIOS

CREATE DOMAIN inteiro_positivo AS INTEGER CHECK (VALUE > 0);
CREATE DOMAIN decimal_positivo AS NUMERIC CHECK (VALUE > 0);
CREATE DOMAIN decimal_nao_negativo AS NUMERIC CHECK (VALUE >= 0);
CREATE DOMAIN unidade_medida AS VARCHAR(2) CHECK (VALUE IN ('kg','un','l'));
CREATE DOMAIN situacao_encomenda AS VARCHAR(9) CHECK (VALUE IN ('pendente','concluida','cancelada'));

--TABELAS

CREATE TABLE fornecedor (
    cnpj CHAR(14) PRIMARY KEY,
    nome_fornec VARCHAR(100) NOT NULL,
    telefone_fornec VARCHAR(11) NOT NULL,
    endereco_fornec VARCHAR(255)
);

CREATE TABLE cliente (
    cpf CHAR(11) PRIMARY KEY,
    nome_cliente VARCHAR(100) NOT NULL,
    telefone_cliente VARCHAR(11) NOT NULL,
    endereco_cliente VARCHAR(255)
);

CREATE TABLE ingrediente (
    id_ingrediente INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome_ing VARCHAR(100) NOT NULL UNIQUE,
    unidade unidade_medida NOT NULL,
    qtd_ing decimal_nao_negativo NOT NULL DEFAULT 0,
    qtd_min decimal_nao_negativo NOT NULL DEFAULT 0
);

CREATE TABLE produto (
    id_produto INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome_produto VARCHAR(100) NOT NULL UNIQUE,
    descricao TEXT
);

CREATE TABLE compra (
    id_compra INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    data_compra DATE NOT NULL,
    qtd_comprada decimal_positivo NOT NULL,
    valor_pago decimal_nao_negativo NOT NULL,
    cnpj CHAR(14) NOT NULL,
    id_ingrediente INTEGER NOT NULL,

    FOREIGN KEY (cnpj) REFERENCES fornecedor(cnpj),
    FOREIGN KEY (id_ingrediente) REFERENCES ingrediente(id_ingrediente)
);

CREATE TABLE receita (
    id_receita INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome_receita VARCHAR(100) NOT NULL,
    rendimento inteiro_positivo NOT NULL,
    modo_de_preparo TEXT NOT NULL,
    id_produto INTEGER NOT NULL,

    FOREIGN KEY (id_produto) REFERENCES produto(id_produto),
    UNIQUE (id_produto, nome_receita)
);

CREATE TABLE lote (
    id_lote INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    qtd_execucoes inteiro_positivo NOT NULL,
    qtd_produzida inteiro_positivo NOT NULL,
    data_validade DATE NOT NULL,
    data_fabricacao DATE NOT NULL,
    observacoes TEXT,
    id_receita INTEGER NOT NULL,

    FOREIGN KEY (id_receita) REFERENCES receita(id_receita),
    CHECK (data_validade >= data_fabricacao)
);

CREATE TABLE encomenda (
    id_encomenda INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    data_pedido DATE NOT NULL,
    data_prevista DATE NOT NULL,
    data_conclusao DATE,
    status situacao_encomenda NOT NULL DEFAULT 'pendente',
    cpf CHAR(11) NOT NULL,

    FOREIGN KEY (cpf) REFERENCES cliente(cpf),
    CHECK (data_prevista >= data_pedido),
    CHECK (data_conclusao >= data_pedido),
    CHECK ((status = 'concluida' AND data_conclusao IS NOT NULL) OR
        (status <> 'concluida' AND data_conclusao IS NULL))
);

CREATE TABLE ingrediente_receita (
    id_ingrediente INTEGER,
    id_receita INTEGER,
    qtd_usada decimal_positivo NOT NULL,

    PRIMARY KEY (id_ingrediente, id_receita),
    FOREIGN KEY (id_ingrediente) REFERENCES ingrediente(id_ingrediente),
    FOREIGN KEY (id_receita) REFERENCES receita(id_receita)
);

CREATE TABLE item_encomenda (
    id_encomenda INTEGER,
    id_produto INTEGER,
    qtd_solicitada inteiro_positivo NOT NULL,
    preco_praticado decimal_nao_negativo NOT NULL,

    PRIMARY KEY (id_encomenda, id_produto),
    FOREIGN KEY (id_encomenda) REFERENCES encomenda(id_encomenda),
    FOREIGN KEY (id_produto) REFERENCES produto(id_produto)
);

CREATE TABLE retirada_lote (
    id_encomenda INTEGER,
    id_lote INTEGER,
    qtd_retirada_lote inteiro_positivo NOT NULL,

    PRIMARY KEY (id_encomenda, id_lote),
    FOREIGN KEY (id_encomenda) REFERENCES encomenda(id_encomenda),
    FOREIGN KEY (id_lote) REFERENCES lote(id_lote)
);