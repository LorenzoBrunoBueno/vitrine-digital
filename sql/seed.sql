-- =============================================================================
-- Dados de EXEMPLO para desenvolvimento e demonstração.
-- Nomes de pessoas e trabalhos são fictícios. Substitua pelos dados reais.
-- Usuários NÃO são criados aqui: use  php scripts/criar_usuario.php
-- =============================================================================
SET NAMES utf8mb4;

INSERT INTO edicoes (id, nome, ano, descricao, atual) VALUES
 (1, 'Mostra de Projetos 2025', 2025, 'Primeira edição da mostra de projetos acadêmicos do Senac Joinville.', 0),
 (2, 'Mostra de Projetos 2026', 2026, 'Edição 2026 da mostra de projetos acadêmicos do Senac Joinville.', 1);

INSERT INTO areas (id, nome, descricao) VALUES
 (1, 'Ciências Exatas e Tecnologia', 'Computação, matemática, engenharias e tecnologias.'),
 (2, 'Ciências Humanas e Sociais', 'Educação, gestão, comunicação e sociedade.'),
 (3, 'Ciências da Saúde', 'Enfermagem, bem-estar e qualidade de vida.'),
 (4, 'Design e Artes', 'Design gráfico, moda, fotografia e produção cultural.');

INSERT INTO subareas (id, area_id, nome) VALUES
 (1, 1, 'Desenvolvimento de Software'), (2, 1, 'Redes e Infraestrutura'), (3, 1, 'Ciência de Dados'),
 (4, 2, 'Gestão de Pessoas'), (5, 2, 'Marketing'),
 (6, 3, 'Enfermagem'), (7, 3, 'Estética e Bem-estar'),
 (8, 4, 'Design Gráfico'), (9, 4, 'Fotografia');

INSERT INTO instituicoes (id, nome, sigla, cidade, uf) VALUES
 (1, 'Faculdade Senac Joinville', 'Senac', 'Joinville', 'SC');

INSERT INTO cursos (id, nome) VALUES
 (1, 'Análise e Desenvolvimento de Sistemas'),
 (2, 'Gestão de Recursos Humanos'),
 (3, 'Técnico em Enfermagem'),
 (4, 'Design Gráfico');

INSERT INTO unidades_curriculares (id, curso_id, nome) VALUES
 (1, 1, 'Projeto Integrador'), (2, 1, 'Desenvolvimento Full Stack'), (3, 1, 'Engenharia de Software'),
 (4, 2, 'Projeto Integrador'), (5, 3, 'Saúde Coletiva'), (6, 4, 'Projeto Integrador');

INSERT INTO orientadores (id, nome, titulacao) VALUES
 (1, 'Ana Paula Ribeiro', 'Mestre'), (2, 'Carlos Eduardo Lima', 'Doutor'),
 (3, 'Fernanda Souza', 'Especialista'), (4, 'Ricardo Almeida', 'Mestre');

INSERT INTO autores (id, nome) VALUES
 (1, 'Beatriz Martins'), (2, 'Gabriel Costa'), (3, 'Júlia Fernandes'), (4, 'Lucas Oliveira'),
 (5, 'Mariana Rocha'), (6, 'Pedro Henrique Silva'), (7, 'Rafaela Nunes'), (8, 'Thiago Pereira'),
 (9, 'Vitória Araújo'), (10, 'João Vítor Schmitt');

INSERT INTO trabalhos (id, titulo, resumo, edicao_id, area_id, subarea_id, instituicao_id, uc_id, status, destaque) VALUES
 (1, 'Sistema de agendamento para clínicas-escola',
  'Aplicação web para agendamento de atendimentos em clínicas-escola, com controle de horários, confirmação por e-mail e painel para a coordenação acompanhar a ocupação dos horários.',
  2, 1, 1, 1, 1, 'publicado', 1),
 (2, 'Monitoramento de qualidade do ar com sensores de baixo custo',
  'Protótipo de estação de monitoramento com microcontrolador e sensores de partículas, enviando leituras para um painel web que exibe a série histórica e alertas.',
  2, 1, 3, 1, 3, 'publicado', 1),
 (3, 'Programa de integração de novos colaboradores no varejo',
  'Proposta de programa de onboarding para empresas de varejo de Joinville, com trilhas de capacitação e indicadores de retenção nos primeiros 90 dias.',
  2, 2, 4, 1, 4, 'publicado', 0),
 (4, 'Cartilha ilustrada de prevenção de quedas em idosos',
  'Material educativo ilustrado para cuidadores e familiares, com orientações de adaptação do ambiente doméstico e exercícios de equilíbrio.',
  2, 3, 6, 1, 5, 'publicado', 1),
 (5, 'Identidade visual para feira de economia solidária',
  'Desenvolvimento de marca, paleta, tipografia e peças de divulgação para uma feira de economia solidária da região.',
  2, 4, 8, 1, 6, 'publicado', 0),
 (6, 'Chatbot de atendimento para secretaria acadêmica',
  'Assistente virtual para responder dúvidas frequentes de estudantes sobre matrícula, documentos e calendário acadêmico.',
  2, 1, 1, 1, 2, 'rascunho', 0),
 (7, 'Inventário de rede com descoberta automática de dispositivos',
  'Ferramenta para mapear dispositivos de uma rede local e gerar relatório de inventário com fabricante e serviços expostos.',
  1, 1, 2, 1, 1, 'publicado', 0),
 (8, 'Ensaio fotográfico sobre o patrimônio arquitetônico de Joinville',
  'Série fotográfica documentando construções históricas do centro da cidade, acompanhada de textos sobre sua história.',
  1, 4, 9, 1, 6, 'arquivado', 0);

INSERT INTO trabalho_autores (trabalho_id, autor_id, ordem) VALUES
 (1, 1, 1), (1, 2, 2), (1, 3, 3),
 (2, 4, 1), (2, 5, 2),
 (3, 6, 1), (3, 7, 2),
 (4, 8, 1), (4, 9, 2), (4, 3, 3),
 (5, 10, 1),
 (6, 2, 1),
 (7, 4, 1), (7, 6, 2),
 (8, 9, 1);

INSERT INTO trabalho_orientadores (trabalho_id, orientador_id, papel) VALUES
 (1, 1, 'responsavel'), (1, 2, 'colaborador'),
 (2, 2, 'responsavel'),
 (3, 3, 'responsavel'),
 (4, 4, 'responsavel'), (4, 3, 'colaborador'),
 (5, 3, 'responsavel'),
 (6, 1, 'responsavel'),
 (7, 2, 'responsavel'),
 (8, 3, 'responsavel');

INSERT INTO palavras_chave (id, termo) VALUES
 (1, 'agendamento'), (2, 'saúde'), (3, 'web'), (4, 'IoT'), (5, 'qualidade do ar'),
 (6, 'onboarding'), (7, 'varejo'), (8, 'idosos'), (9, 'prevenção'), (10, 'identidade visual'),
 (11, 'economia solidária'), (12, 'chatbot'), (13, 'redes'), (14, 'fotografia'), (15, 'patrimônio');

INSERT INTO trabalho_palavras (trabalho_id, palavra_id) VALUES
 (1, 1), (1, 2), (1, 3), (2, 4), (2, 5), (2, 3), (3, 6), (3, 7), (4, 8), (4, 9), (4, 2),
 (5, 10), (5, 11), (6, 12), (6, 3), (7, 13), (8, 14), (8, 15);

INSERT INTO arquivos (trabalho_id, tipo, titulo, url, ordem) VALUES
 (1, 'link', 'Repositório do código-fonte', 'https://github.com/', 1),
 (2, 'link', 'Painel de demonstração', 'https://example.org/', 1);
