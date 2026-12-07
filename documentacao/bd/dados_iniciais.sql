-- =========================================================
-- Biblioteca Digital
-- Insere autores, categorias e livros de demonstracao.
-- Pode ser executado novamente sem duplicar esses registros.
-- Execute depois de cadastrar pelo menos um bibliotecario ativo.
-- =========================================================

USE biblioteca_digital;

-- ---------------------------------------------------------
-- Autores iniciais
-- ---------------------------------------------------------
INSERT INTO autores (nome, biografia)
SELECT 'Machado de Assis',
       'Escritor brasileiro, autor de obras importantes da literatura nacional.'
WHERE NOT EXISTS (
    SELECT 1 FROM autores WHERE nome = 'Machado de Assis'
);

INSERT INTO autores (nome, biografia)
SELECT 'Clarice Lispector',
       'Escritora brasileira conhecida por seus romances e contos.'
WHERE NOT EXISTS (
    SELECT 1 FROM autores WHERE nome = 'Clarice Lispector'
);

INSERT INTO autores (nome, biografia)
SELECT 'José de Alencar',
       'Romancista brasileiro, autor de obras do romantismo.'
WHERE NOT EXISTS (
    SELECT 1 FROM autores WHERE nome = 'José de Alencar'
);

-- ---------------------------------------------------------
-- Categorias iniciais
-- ---------------------------------------------------------
INSERT INTO categorias (nome, descricao)
SELECT 'Romance',
       'Obras literárias que desenvolvem narrativas ficcionais.'
WHERE NOT EXISTS (
    SELECT 1 FROM categorias WHERE nome = 'Romance'
);

INSERT INTO categorias (nome, descricao)
SELECT 'Conto',
       'Narrativas ficcionais curtas.'
WHERE NOT EXISTS (
    SELECT 1 FROM categorias WHERE nome = 'Conto'
);

INSERT INTO categorias (nome, descricao)
SELECT 'Literatura Brasileira',
       'Obras de autores da literatura brasileira.'
WHERE NOT EXISTS (
    SELECT 1 FROM categorias WHERE nome = 'Literatura Brasileira'
);

INSERT INTO categorias (nome, descricao)
SELECT 'Tecnologia',
       'Livros sobre computação, informática e tecnologia.'
WHERE NOT EXISTS (
    SELECT 1 FROM categorias WHERE nome = 'Tecnologia'
);

-- ---------------------------------------------------------
-- Livros iniciais
-- Os IDs sao obtidos pelos nomes, sem presumir IDs fixos.
-- O bibliotecario_id usa o primeiro bibliotecario ATIVO.
-- ---------------------------------------------------------

-- Dom Casmurro
INSERT INTO livros (
    titulo, autor_id, categoria_id, bibliotecario_id,
    ano_publicacao, descricao
)
SELECT
    'Dom Casmurro',
    a.id,
    c.id,
    (SELECT MIN(id) FROM bibliotecarios WHERE ativo = 1),
    1899,
    'Romance de Machado de Assis que narra a historia de Bentinho e Capitu.'
FROM autores a
CROSS JOIN categorias c
WHERE a.nome = 'Machado de Assis'
  AND c.nome = 'Romance'
  AND EXISTS (SELECT 1 FROM bibliotecarios WHERE ativo = 1)
  AND NOT EXISTS (
      SELECT 1 FROM livros WHERE titulo = 'Dom Casmurro'
  );

-- O Guarani
INSERT INTO livros (
    titulo, autor_id, categoria_id, bibliotecario_id,
    ano_publicacao, descricao
)
SELECT
    'O Guarani',
    a.id,
    c.id,
    (SELECT MIN(id) FROM bibliotecarios WHERE ativo = 1),
    1857,
    'Romance de José de Alencar, obra representativa do romantismo brasileiro.'
FROM autores a
CROSS JOIN categorias c
WHERE a.nome = 'José de Alencar'
  AND c.nome = 'Romance'
  AND EXISTS (SELECT 1 FROM bibliotecarios WHERE ativo = 1)
  AND NOT EXISTS (
      SELECT 1 FROM livros WHERE titulo = 'O Guarani'
  );

-- A Hora da Estrela
INSERT INTO livros (
    titulo, autor_id, categoria_id, bibliotecario_id,
    ano_publicacao, descricao
)
SELECT
    'A Hora da Estrela',
    a.id,
    c.id,
    (SELECT MIN(id) FROM bibliotecarios WHERE ativo = 1),
    1977,
    'Romance de Clarice Lispector que acompanha a historia de Macabéa.'
FROM autores a
CROSS JOIN categorias c
WHERE a.nome = 'Clarice Lispector'
  AND c.nome = 'Romance'
  AND EXISTS (SELECT 1 FROM bibliotecarios WHERE ativo = 1)
  AND NOT EXISTS (
      SELECT 1 FROM livros WHERE titulo = 'A Hora da Estrela'
  );

-- O primeiro bibliotecario deve ser cadastrado pela tela inicial
-- do sistema, definindo sua propria senha.
-- Os demais bibliotecarios sao cadastrados por um bibliotecario autenticado.
