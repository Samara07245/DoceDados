BEGIN;

INSERT INTO fornecedor
(cnpj, nome_fornec, telefone_fornec, endereco_fornec)
VALUES
('00000000000001', 'Distribuidora Sabor Minas', '31999991001', 'Belo Horizonte - MG'),
('00000000000002', 'Central de Ingredientes', '31999991002', 'Joao Monlevade - MG'),
('00000000000003', 'Emporio do Confeiteiro', '31999991003', NULL);

INSERT INTO cliente
(cpf, nome_cliente, telefone_cliente, endereco_cliente)
VALUES
('00000000001', 'Ana Silva', '31999992001', 'Rua das Flores, 120'),
('00000000002', 'Mariana Costa', '31999992002', 'Rua Tiradentes, 50'),
('00000000003', 'Pedro Santos', '31999992003', NULL),
('00000000004', 'Júlia Almeida', '31999992004', 'Rua das Acácias, 30'),
('00000000005', 'Lucas Ferreira', '31999992005', NULL),
('00000000006', 'Beatriz Rocha', '31999992006', 'Rua dos Ipês, 81');

INSERT INTO ingrediente
(nome_ing, unidade, qtd_min)
VALUES
('Farinha de trigo', 'kg', 2),
('Açúcar', 'kg', 1),
('Chocolate', 'kg', 1),
('Ovos', 'un', 12),
('Manteiga', 'kg', 0.5),
('Leite', 'l', 0.5),
('Leite condensado', 'kg', 1.5),
('Coco ralado', 'kg', 0.2),
('Essência de baunilha', 'l', 0.01);

INSERT INTO produto
(nome_produto, descricao)
VALUES
('Brownie', 'Brownie artesanal de chocolate'),
('Brigadeiro', 'Doce enrolado de chocolate'),
('Bolo de baunilha', NULL),
('Beijinho', 'Doce de coco'),
('Cookie', 'Biscoito com chocolate');

INSERT INTO compra
(data_compra, qtd_comprada, valor_pago, cnpj, id_ingrediente)
VALUES
(CURRENT_DATE - 15, 3, 18, '00000000000001', 1),
(CURRENT_DATE - 14, 2, 12, '00000000000002', 1),
(CURRENT_DATE - 15, 2, 10, '00000000000001', 2),
(CURRENT_DATE - 14, 1, 5, '00000000000002', 2),
(CURRENT_DATE - 15, 1.5, 67.50, '00000000000003', 3),
(CURRENT_DATE - 14, 1, 45, '00000000000001', 3),
(CURRENT_DATE - 15, 24, 30, '00000000000002', 4),
(CURRENT_DATE - 15, 2, 60, '00000000000002', 5),
(CURRENT_DATE - 15, 1, 6, '00000000000002', 6),
(CURRENT_DATE - 15, 4, 60, '00000000000001', 7),
(CURRENT_DATE - 15, 0.5, 16, '00000000000003', 8),
(CURRENT_DATE - 15, 0.03, 8, '00000000000003', 9);


UPDATE ingrediente I
SET qtd_ing = qtd_ing + (
    SELECT COALESCE(SUM(C.qtd_comprada), 0)
    FROM compra C
    WHERE C.id_ingrediente = I.id_ingrediente
);

INSERT INTO receita
(nome_receita, rendimento, modo_de_preparo, id_produto)
VALUES
('Tradicional', 10, 'Misturar os ingredientes e assar.', 1),
('Especial', 10, 'Misturar os ingredientes e assar.', 1),
('Tradicional', 15, 'Misturar e cozinhar até dar o ponto. Deixar esfriar e enrolar.', 2),
('Tradicional', 8, 'Misturar os ingredientes e assar.', 3),
('Tradicional', 15, 'Cozinhar, deixar esfriar e enrolar.', 4),
('Tradicional', 12, 'Misturar, modelar e assar.', 5);

INSERT INTO ingrediente_receita
(id_ingrediente, id_receita, qtd_usada)
VALUES
(1, 1, 0.3),
(2, 1, 0.2),
(3, 1, 0.25),
(4, 1, 3),
(5, 1, 0.15),
(1, 2, 0.25),
(2, 2, 0.15),
(3, 2, 0.4),
(4, 2, 3),
(5, 2, 0.2),
(3, 3, 0.1),
(5, 3, 0.03),
(7, 3, 0.395),
(1, 4, 0.4),
(2, 4, 0.25),
(4, 4, 3),
(5, 4, 0.15),
(6, 4, 0.25),
(9, 4, 0.005),
(5, 5, 0.03),
(7, 5, 0.395),
(8, 5, 0.1),
(1, 6, 0.3),
(2, 6, 0.15),
(3, 6, 0.15),
(4, 6, 1),
(5, 6, 0.12);

INSERT INTO lote
(qtd_execucoes, qtd_produzida, data_fabricacao, data_validade, observacoes, id_receita)
VALUES
(2, 20, CURRENT_DATE - 12, CURRENT_DATE - 7, NULL, 1),
(2, 30, CURRENT_DATE - 12, CURRENT_DATE - 6, NULL, 3),
(1, 8, CURRENT_DATE - 11, CURRENT_DATE - 6, NULL, 4),
(2, 20, CURRENT_DATE - 3, CURRENT_DATE + 3, NULL, 1),
(1, 10, CURRENT_DATE - 2, CURRENT_DATE + 3, NULL, 2),
(2, 30, CURRENT_DATE - 2, CURRENT_DATE + 4, NULL, 3),
(2, 30, CURRENT_DATE - 2, CURRENT_DATE + 4, NULL, 5),
(1, 15, CURRENT_DATE - 1, CURRENT_DATE + 5, 'Producao para encomendas', 3);


UPDATE ingrediente I
SET qtd_ing = qtd_ing - (
    SELECT COALESCE(SUM(IR.qtd_usada * L.qtd_execucoes), 0)
    FROM ingrediente_receita IR, lote L
    WHERE IR.id_receita = L.id_receita AND IR.id_ingrediente = I.id_ingrediente
);

INSERT INTO encomenda
(data_pedido, data_prevista, data_conclusao, status, cpf)
VALUES
(CURRENT_DATE - 13, CURRENT_DATE - 11, CURRENT_DATE - 11, 'concluida', '00000000001'),
(CURRENT_DATE - 12, CURRENT_DATE - 9, CURRENT_DATE - 9, 'concluida', '00000000002'),
(CURRENT_DATE - 4, CURRENT_DATE - 1, CURRENT_DATE - 1, 'concluida', '00000000001'),
(CURRENT_DATE - 3, CURRENT_DATE, CURRENT_DATE, 'concluida', '00000000003'),
(CURRENT_DATE - 2, CURRENT_DATE, CURRENT_DATE, 'concluida', '00000000004'),
(CURRENT_DATE - 1, CURRENT_DATE, CURRENT_DATE, 'concluida', '00000000002'),
(CURRENT_DATE - 1, CURRENT_DATE + 2, NULL, 'pendente', '00000000001'),
(CURRENT_DATE, CURRENT_DATE + 3, NULL, 'pendente', '00000000005'),
(CURRENT_DATE, CURRENT_DATE + 2, NULL, 'pendente', '00000000003'),
(CURRENT_DATE - 2, CURRENT_DATE + 1, NULL, 'cancelada', '00000000004');

INSERT INTO item_encomenda
(id_encomenda, id_produto, qtd_solicitada, preco_praticado)
VALUES
(1, 1, 10, 6),
(1, 2, 15, 3),
(2, 1, 10, 6),
(2, 2, 10, 3),
(2, 3, 4, 8),
(3, 1, 12, 6),
(3, 2, 10, 3),
(4, 2, 20, 3),
(4, 4, 12, 3),
(5, 1, 6, 6),
(5, 4, 10, 3),
(6, 2, 5, 3),
(7, 1, 5, 6),
(7, 4, 4, 3),
(8, 3, 3, 8),
(8, 5, 6, 5),
(9, 2, 12, 3),
(10, 1, 8, 6);

INSERT INTO retirada_lote
(id_encomenda, id_lote, qtd_retirada_lote)
VALUES
(1, 1, 10),
(1, 2, 15),
(2, 1, 10),
(2, 2, 10),
(2, 3, 4),
(3, 4, 8),
(3, 5, 4),
(3, 6, 10),
(4, 6, 15),
(4, 8, 5),
(4, 7, 12),
(5, 4, 6),
(5, 7, 10),
(6, 6, 5);

COMMIT;