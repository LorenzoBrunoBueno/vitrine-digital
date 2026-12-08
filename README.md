# Vitrine Digital de Projetos Acadêmicos — Faculdade Senac Joinville

Trabalho de Recuperação: Vitrine Digital de Projetos Acadêmicos

Site responsivo para apresentar, organizar, pesquisar e divulgar projetos acadêmicos.
Especificação: enunciado do trabalho de recuperação (não incluído no repositório).

**Tecnologias:** HTML5 · CSS3 · JavaScript · Bootstrap 5.3 (local, sem CDN) · PHP 8.1+ com PDO · MySQL 8 · Apache (XAMPP)

**Tipografia:** Poppins (títulos) e Inter (texto), hospedadas em `public/assets/fonts/` sob a licença SIL OFL 1.1 (arquivos `OFL-*.txt` na mesma pasta), sem serviços externos.

## Estrutura

```
app/                 código PHP (não acessível pela web)
  bootstrap.php      carregado por todas as páginas: config, erros, sessão
  config.example.php modelo de configuração → copiar para config.php
  db.php             conexão PDO e funções de consulta
  auth.php           login, perfis e permissões
  helpers.php        escape (XSS), CSRF, URLs, paginação, formatação
  layout.php         cabeçalho/rodapé público e do painel, cartão de trabalho
  upload.php         validação e processamento de imagens/PDFs
  repo/vitrine.php           consultas públicas (só trabalhos publicados)
  repo/trabalhos_admin.php   regras e gravação de trabalhos
  repo/cadastros.php         definição dos cadastros simples
public/              raiz do site (DocumentRoot)
  index.php, vitrine.php, trabalho.php, edicoes.php, sobre.php, contato.php, privacidade.php
  admin/             painel: login, painel, trabalhos, cadastros, usuários
  assets/            css, js, imagens, Bootstrap
  uploads/           arquivos enviados (execução de scripts bloqueada)
sql/schema.sql       criação das tabelas
sql/seed.sql         dados de exemplo (fictícios)
scripts/             criar_usuario.php, backup.sh
```

## Como rodar localmente

### Opção A — XAMPP
1. Copie a pasta do projeto para `htdocs/vitrine`.
2. No phpMyAdmin, crie o banco `vitrine` (utf8mb4_unicode_ci) e importe `sql/schema.sql` e depois `sql/seed.sql`.
3. Copie `app/config.example.php` para `app/config.php` e ajuste:
   `'base_url' => '/vitrine'` e os dados do banco (no XAMPP: usuário `root`, senha vazia).
4. Crie o primeiro administrador: `php scripts/criar_usuario.php`.
5. Acesse `http://localhost/vitrine/`. O `.htaccess` da raiz encaminha para `public/`.

### Opção B — servidor embutido do PHP
```bash
mysql -u root -p -e "CREATE DATABASE vitrine CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p vitrine < sql/schema.sql
mysql -u root -p vitrine < sql/seed.sql
cp app/config.example.php app/config.php   # ajuste usuário/senha; base_url ''
php scripts/criar_usuario.php
php -d upload_max_filesize=20M -d post_max_size=64M -S localhost:8000 -t public
```

## Perfis de acesso

| Ação | Editor | Administrador |
|---|:-:|:-:|
| Cadastrar, editar, publicar e arquivar trabalhos | ✔ | ✔ |
| Cadastrar e editar autores e orientadores | ✔ | ✔ |
| **Excluir** trabalhos, autores e orientadores (RN09) | | ✔ |
| Edições, áreas, subáreas, instituições, cursos, UCs | | ✔ |
| Usuários | | ✔ |

As permissões são verificadas no servidor em cada página e ação, não só no menu (`app/auth.php`).

## Decisões de modelagem

- **RN01:** tabelas `cursos` e `unidades_curriculares`. O trabalho aponta para a UC, e o curso vem dela.
- **RN14:** `trabalho_orientadores.papel` vale `responsavel` (exatamente 1) ou `colaborador` (até 3).
- **RN04:** até 5 autores, validado em `validar_trabalho()`.
- **Autores:** são digitados no formulário com sugestões dos nomes já cadastrados. Um nome já existente é reaproveitado (RN05), e um nome novo é cadastrado automaticamente.
- **Edição atual:** só uma edição pode estar marcada como atual. É ela que o site exibe por padrão.
- **Vídeos:** guardados como links (YouTube/Vimeo, incorporados na página), nunca como upload.
- **Contagens (RN13):** são calculadas por área **e** edição, considerando só trabalhos publicados.

## Segurança (resumo)

- **Consultas:** PDO com prepared statements reais, contra SQL injection.
- **Saída:** `e()` em toda saída HTML, contra XSS.
- **Formulários:** token CSRF em todos os formulários POST.
- **Senhas:** `password_hash`/`password_verify` (RNF05). `session_regenerate_id` no login e cookies `HttpOnly` + `SameSite`.
- **Login:** bloqueado após 5 falhas em 15 minutos por IP.
- **Uploads:**
  - o tipo é verificado pelo conteúdo (`finfo`) e o nome é aleatório;
  - as imagens são regravadas pelo GD, o que remove EXIF/GPS (LGPD) e reduz o tamanho (máx. 1600px + miniatura 640px, WebP);
  - a pasta `uploads/` não executa scripts.
- **Erros (RNF13):** com `debug => false`, o visitante vê uma página genérica e o detalhe vai para o log do PHP.

## Publicação no servidor do Senac (RNF18) — checklist

- [ ] Confirmar a versão do PHP (8.1 ou superior) e as extensões `pdo_mysql`, `gd` (com WebP), `fileinfo` e `exif`.
- [ ] Confirmar se o site fica numa subpasta. Se ficar, ajustar `base_url`.
- [ ] De preferência, apontar o DocumentRoot para `public/`. Se não for possível, o `.htaccess` da raiz cuida disso (requer `mod_rewrite` e `AllowOverride`).
- [ ] Garantir permissão de escrita do Apache em `public/uploads/`.
- [ ] Conferir os limites `upload_max_filesize` e `post_max_size` (já há `.htaccess` e `.user.ini` em `public/`).
- [ ] Em `app/config.php` de produção: `debug => false`, um usuário de banco próprio (não root) e senha forte.
- [ ] Ativar HTTPS e descomentar o redirecionamento em `public/.htaccess` (RNF06).
- [ ] Agendar `scripts/backup.sh` (ex.: diário via cron) e testar uma restauração (RNF14).
- [ ] Substituir os dados de exemplo e os textos de **Sobre**, **Contato** e **Privacidade** pelos oficiais.

## Rastreabilidade dos requisitos

| Requisitos | Onde |
|---|---|
| RF01–RF07 página inicial | `public/index.php`, `app/layout.php` |
| RF08–RF18 vitrine, filtros e busca | `public/vitrine.php`, `buscar_trabalhos()` |
| RF19–RF30 detalhes | `public/trabalho.php`, `trabalho_publicado()` |
| RF31 login | `public/admin/login.php`, `app/auth.php` |
| RF32–RF35, RF39, RF40 trabalhos | `public/admin/trabalhos.php`, `trabalho_form.php`, `app/repo/trabalhos_admin.php` |
| RF36–RF38, RF42, RF43 cadastros | `public/admin/cadastro.php`, `app/repo/cadastros.php` |
| RF41 indicadores | `public/admin/index.php` |
| RF44–RF47 edições | `trabalhos.edicao_id`, `public/edicoes.php`, seletor da vitrine |
| RN07, RN08, RN12, RN13 | `app/repo/vitrine.php` (filtro `SQL_PUBLICADO`) |
| RNF16 LGPD | `public/privacidade.php`, e-mails não exibidos, EXIF removido |

## Critérios de aceitação

Testados manualmente (via HTTP) durante o desenvolvimento:

| Critério | Resultado verificado |
|---|---|
| CA01–CA06 | Páginas públicas, filtro por área e busca por título/autor |
| CA07 | Painel sem login redireciona para o login |
| CA08–CA10 | Cadastro com upload; edição; rascunho some da vitrine (404) |
| CA11 | Nova edição disponível no formulário de trabalho |
| CA12 | Layout no celular (390px) |
