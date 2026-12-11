-- Rode UMA vez no phpMyAdmin (aba SQL), com o banco do sistema selecionado.
-- Deixa o CNS opcional sem apagar nenhum dado.
ALTER TABLE funcionarios MODIFY cns CHAR(15) NULL;
ALTER TABLE pacientes    MODIFY cns CHAR(15) NULL;
