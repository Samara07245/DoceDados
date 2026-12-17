--Estoque de ingredientes
SELECT nome_ing AS "Ingrediente", unidade AS "Unidade",
       qtd_ing AS "Estoque", qtd_min AS "Mínimo"
FROM ingrediente
ORDER BY nome_ing;

--Ingredientes abaixo do mínimo
SELECT nome_ing AS "Ingrediente", unidade AS "Unidade",
       qtd_ing AS "Estoque", qtd_min AS "Mínimo"
FROM ingrediente
WHERE qtd_ing < qtd_min
ORDER BY nome_ing;

--Histórico de compras por fornecedor
SELECT F.nome_fornec AS "Fornecedor", C.data_compra AS "Data",
       I.nome_ing AS "Ingrediente", C.qtd_comprada AS "Quantidade",
       I.unidade AS "Unidade", C.valor_pago AS "Valor pago (R$)"
FROM fornecedor F, compra C, ingrediente I
WHERE F.cnpj = C.cnpj
  AND C.id_ingrediente = I.id_ingrediente
ORDER BY F.nome_fornec, C.data_compra, C.id_compra;

--Estoque disponível de produtos
SELECT P.nome_produto AS "Produto",
       COALESCE(E.qtd_disponivel, 0) AS "Estoque disponível (un)"
FROM produto P
LEFT JOIN estoque_produto E
    ON P.id_produto = E.id_produto
ORDER BY P.nome_produto;

--Lotes, saldos e validades
SELECT L.id_lote AS "Lote", P.nome_produto AS "Produto",
       R.nome_receita AS "Receita", L.data_fabricacao AS "Fabricação",
       L.data_validade AS "Validade", L.qtd_produzida AS "Produzido",
       S.qtd_restante AS "Saldo",
       L.data_validade < CURRENT_DATE AS "Situação"
FROM lote L, receita R, produto P, saldo_lote S
WHERE L.id_receita = R.id_receita