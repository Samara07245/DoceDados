CREATE VIEW saldo_lote AS
SELECT L.id_lote, L.qtd_produzida - COALESCE(SUM(RL.qtd_retirada_lote), 0) AS qtd_restante
FROM lote L LEFT JOIN retirada_lote RL ON L.id_lote = RL.id_lote
GROUP BY L.id_lote, L.qtd_produzida;


CREATE VIEW estoque_produto AS
SELECT R.id_produto, SUM(S.qtd_restante) AS qtd_disponivel
FROM receita R, lote L, saldo_lote S
WHERE R.id_receita = L.id_receita AND L.id_lote = S.id_lote AND L.data_validade >= CURRENT_DATE
GROUP BY R.id_produto;