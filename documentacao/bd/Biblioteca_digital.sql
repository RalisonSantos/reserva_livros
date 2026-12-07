-- =========================================================
-- Biblioteca Digital
-- Cria a estrutura atual do banco de dados.
-- Execute somente em um banco novo/vazio.
-- =========================================================

CREATE DATABASE IF NOT EXISTS biblioteca_digital
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE biblioteca_digital;

-- ---------------------------------------------------------
-- Bibliotecarios
-- O primeiro bibliotecario sera cadastrado pelo proprio sistema.
-- ativo = 1: conta ativa | ativo = 0: conta desativada
-- ---------------------------------------------------------
CREATE TABLE bibliotecarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Usuarios/alunos
-- ativo = 1: conta ativa | ativo = 0: conta desativada
-- ---------------------------------------------------------
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Autores
-- ---------------------------------------------------------
CREATE TABLE autores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    biografia TEXT
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Categorias
-- ---------------------------------------------------------
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    descricao TEXT
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Livros
-- ---------------------------------------------------------
CREATE TABLE livros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    autor_id INT NOT NULL,
    categoria_id INT NOT NULL,
    bibliotecario_id INT NOT NULL,
    isbn VARCHAR(20),
    ano_publicacao YEAR,
    descricao TEXT,
    arquivo VARCHAR(255),
    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_livros_autor (autor_id),
    INDEX idx_livros_categoria (categoria_id),
    INDEX idx_livros_bibliotecario (bibliotecario_id),

    CONSTRAINT fk_livros_autor
        FOREIGN KEY (autor_id) REFERENCES autores(id),
    CONSTRAINT fk_livros_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    CONSTRAINT fk_livros_bibliotecario
        FOREIGN KEY (bibliotecario_id) REFERENCES bibliotecarios(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Reservas
-- local_retirada e data_retirada sao preenchidos na aprovacao.
-- ---------------------------------------------------------
CREATE TABLE reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    livro_id INT NOT NULL,
    data_reserva DATETIME DEFAULT CURRENT_TIMESTAMP,
    data_expiracao DATETIME NULL,
    local_retirada VARCHAR(255) NULL,
    data_retirada DATETIME NULL,
    status ENUM(
        'PENDENTE',
        'APROVADA',
        'RECUSADA',
        'ATIVA',
        'CANCELADA',
        'CONCLUIDA'
    ) NOT NULL DEFAULT 'PENDENTE',

    INDEX idx_reservas_usuario (usuario_id),
    INDEX idx_reservas_livro_status (livro_id, status),

    CONSTRAINT fk_reservas_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    CONSTRAINT fk_reservas_livro
        FOREIGN KEY (livro_id) REFERENCES livros(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Emprestimos
-- data_prevista_devolucao = prazo combinado.
-- data_devolucao = data/hora efetiva em que o livro foi devolvido.
-- ---------------------------------------------------------
CREATE TABLE emprestimos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    livro_id INT NOT NULL,
    reserva_id INT NULL,
    data_inicio DATETIME DEFAULT CURRENT_TIMESTAMP,
    data_prevista_devolucao DATETIME NULL,
    data_devolucao DATETIME NULL,
    status ENUM(
        'ATIVO',
        'DEVOLVIDO',
        'ATRASADO'
    ) NOT NULL DEFAULT 'ATIVO',

    INDEX idx_emprestimos_usuario (usuario_id),
    INDEX idx_emprestimos_livro_status (livro_id, status),
    INDEX idx_emprestimos_reserva (reserva_id),

    CONSTRAINT fk_emprestimos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    CONSTRAINT fk_emprestimos_livro
        FOREIGN KEY (livro_id) REFERENCES livros(id),
    CONSTRAINT fk_emprestimos_reserva
        FOREIGN KEY (reserva_id) REFERENCES reservas(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Avaliacoes
-- Cada aluno pode avaliar cada livro uma unica vez.
-- ---------------------------------------------------------
CREATE TABLE avaliacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    livro_id INT NOT NULL,
    nota INT NOT NULL,
    comentario TEXT,
    data_avaliacao DATETIME DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_avaliacoes_usuario (usuario_id),
    INDEX idx_avaliacoes_livro (livro_id),

    CONSTRAINT uq_avaliacoes_usuario_livro
        UNIQUE (usuario_id, livro_id),
    CONSTRAINT chk_avaliacoes_nota
        CHECK (nota >= 1 AND nota <= 5),
    CONSTRAINT fk_avaliacoes_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    CONSTRAINT fk_avaliacoes_livro
        FOREIGN KEY (livro_id) REFERENCES livros(id)
) ENGINE=InnoDB;
