-- =============================================================================
-- Vitrine Digital de Projetos Acadêmicos — Senac Joinville
-- Schema MySQL 8 (utf8mb4). Execute em um banco vazio:
--   mysql -u USUARIO -p NOME_DO_BANCO < sql/schema.sql
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS tentativas_login, trabalho_palavras, palavras_chave, arquivos,
    trabalho_orientadores, orientadores, trabalho_autores, autores, trabalhos,
    unidades_curriculares, cursos, instituicoes, subareas, areas, edicoes, usuarios;

SET FOREIGN_KEY_CHECKS = 1;

-- Administradores e editores (RNF04, RNF05: senha guardada com password_hash)
CREATE TABLE usuarios (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(120) NOT NULL,
    email       VARCHAR(160) NOT NULL,
    senha_hash  VARCHAR(255) NOT NULL,
    perfil      ENUM('admin','editor') NOT NULL DEFAULT 'editor',
    ativo       TINYINT(1) NOT NULL DEFAULT 1,
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Edições da mostra (RF42–RF47). "atual" = edição exibida por padrão na vitrine.
CREATE TABLE edicoes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(120) NOT NULL,
    ano         SMALLINT UNSIGNED NOT NULL,
    descricao   TEXT NULL,
    atual       TINYINT(1) NOT NULL DEFAULT 0,
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_edicoes_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Áreas e subáreas do conhecimento (RF09, RF24, RF36)
CREATE TABLE areas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100) NOT NULL,
    descricao   VARCHAR(255) NULL,
    UNIQUE KEY uq_areas_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subareas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    area_id     INT UNSIGNED NOT NULL,
    nome        VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_subareas (area_id, nome),
    CONSTRAINT fk_subareas_area FOREIGN KEY (area_id) REFERENCES areas (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Instituições de ensino (RF14, RF23, RF37)
CREATE TABLE instituicoes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(160) NOT NULL,
    sigla       VARCHAR(30) NULL,
    cidade      VARCHAR(100) NULL,
    uf          CHAR(2) NULL,
    UNIQUE KEY uq_instituicoes_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cursos e unidades curriculares (RN01: todo trabalho pertence a uma UC de um curso)
CREATE TABLE cursos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(160) NOT NULL,
    UNIQUE KEY uq_cursos_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE unidades_curriculares (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curso_id    INT UNSIGNED NOT NULL,
    nome        VARCHAR(160) NOT NULL,
    UNIQUE KEY uq_uc (curso_id, nome),
    CONSTRAINT fk_uc_curso FOREIGN KEY (curso_id) REFERENCES cursos (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Entidade central (RN02, RN03, RN10). Situação: RF35, RN07, RN08.
CREATE TABLE trabalhos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo          VARCHAR(255) NOT NULL,
    resumo          TEXT NOT NULL,
    edicao_id       INT UNSIGNED NOT NULL,
    area_id         INT UNSIGNED NOT NULL,
    subarea_id      INT UNSIGNED NULL,
    instituicao_id  INT UNSIGNED NULL,
    uc_id           INT UNSIGNED NOT NULL,
    status          ENUM('rascunho','publicado','arquivado') NOT NULL DEFAULT 'rascunho',
    destaque        TINYINT(1) NOT NULL DEFAULT 0,
    criado_por      INT UNSIGNED NULL,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_trabalhos_vitrine (status, edicao_id, area_id),
    CONSTRAINT fk_trab_edicao  FOREIGN KEY (edicao_id)      REFERENCES edicoes (id)               ON DELETE RESTRICT,
    CONSTRAINT fk_trab_area    FOREIGN KEY (area_id)        REFERENCES areas (id)                 ON DELETE RESTRICT,
    CONSTRAINT fk_trab_subarea FOREIGN KEY (subarea_id)     REFERENCES subareas (id)              ON DELETE SET NULL,
    CONSTRAINT fk_trab_inst    FOREIGN KEY (instituicao_id) REFERENCES instituicoes (id)          ON DELETE RESTRICT,
    CONSTRAINT fk_trab_uc      FOREIGN KEY (uc_id)          REFERENCES unidades_curriculares (id) ON DELETE RESTRICT,
    CONSTRAINT fk_trab_usuario FOREIGN KEY (criado_por)     REFERENCES usuarios (id)              ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Autores (RN04: máx. 5 por trabalho — validado na aplicação; RN05: N:N)
-- LGPD: e-mail é opcional e nunca exibido publicamente.
CREATE TABLE autores (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(160) NOT NULL,
    email       VARCHAR(160) NULL,
    KEY idx_autores_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trabalho_autores (
    trabalho_id INT UNSIGNED NOT NULL,
    autor_id    INT UNSIGNED NOT NULL,
    ordem       TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (trabalho_id, autor_id),
    CONSTRAINT fk_ta_trabalho FOREIGN KEY (trabalho_id) REFERENCES trabalhos (id) ON DELETE CASCADE,
    CONSTRAINT fk_ta_autor    FOREIGN KEY (autor_id)    REFERENCES autores (id)   ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orientadores (RN14: exatamente 1 responsável + até 3 colaboradores — validado na aplicação)
CREATE TABLE orientadores (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(160) NOT NULL,
    titulacao   VARCHAR(60) NULL,
    email       VARCHAR(160) NULL,
    KEY idx_orientadores_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trabalho_orientadores (
    trabalho_id   INT UNSIGNED NOT NULL,
    orientador_id INT UNSIGNED NOT NULL,
    papel         ENUM('responsavel','colaborador') NOT NULL,
    PRIMARY KEY (trabalho_id, orientador_id),
    CONSTRAINT fk_to_trabalho   FOREIGN KEY (trabalho_id)   REFERENCES trabalhos (id)    ON DELETE CASCADE,
    CONSTRAINT fk_to_orientador FOREIGN KEY (orientador_id) REFERENCES orientadores (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Materiais complementares (RN11, RF27–RF30, RF39, RF40)
--   imagem/documento: arquivo enviado (caminho relativo a public/uploads)
--   video/link: endereço externo (url)
CREATE TABLE arquivos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trabalho_id INT UNSIGNED NOT NULL,
    tipo        ENUM('imagem','documento','video','link') NOT NULL,
    titulo      VARCHAR(255) NULL,
    caminho     VARCHAR(255) NULL,
    miniatura   VARCHAR(255) NULL,
    url         VARCHAR(500) NULL,
    alt         VARCHAR(255) NULL,
    mime        VARCHAR(100) NULL,
    tamanho     INT UNSIGNED NULL,
    ordem       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_arquivos_trabalho (trabalho_id, tipo, ordem),
    CONSTRAINT fk_arq_trabalho FOREIGN KEY (trabalho_id) REFERENCES trabalhos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Palavras-chave (RF15, RF26)
CREATE TABLE palavras_chave (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    termo       VARCHAR(80) NOT NULL,
    UNIQUE KEY uq_palavras_termo (termo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trabalho_palavras (
    trabalho_id INT UNSIGNED NOT NULL,
    palavra_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (trabalho_id, palavra_id),
    CONSTRAINT fk_tp_trabalho FOREIGN KEY (trabalho_id) REFERENCES trabalhos (id)      ON DELETE CASCADE,
    CONSTRAINT fk_tp_palavra  FOREIGN KEY (palavra_id)  REFERENCES palavras_chave (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Proteção contra força bruta no login
CREATE TABLE tentativas_login (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip          VARCHAR(45) NOT NULL,
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_tentativas (ip, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
