# Projetos e contatos

Painel para organizar os projetos de um portfólio e receber mensagens de interessados. Permite filtrar o catálogo, marcar destaques e exportar a seleção em JSON. O repositório também tem uma API de contatos, sem interface própria.

Feito com PHP, MySQL e JavaScript. O acesso ao banco usa PDO.

## Configuração local

Você precisa de PHP 8 ou superior, PDO MySQL, mbstring e MySQL/MariaDB.

Configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS` no ambiente do PHP. O arquivo [.env.example](.env.example) serve de referência; ele não é carregado automaticamente.

Importe `gerenciador_e_criador_de_projetos/database.sql` em um banco local novo. Outra opção é executar o instalador pela linha de comando:

```bash
php gerenciador_e_criador_de_projetos/instalar_banco.php
php -S localhost:8000 -t gerenciador_e_criador_de_projetos
```

Abra `http://localhost:8000/index.php`.

## Administração

Defina `ADMIN_USER` e `ADMIN_PASSWORD_HASH` no ambiente. O hash deve ser gerado com `password_hash` do PHP para uma senha sua, sem salvar esses valores no repositório. Acesse `/api/admin.php` para autenticar no navegador.

Contatos, resumo de mensagens e alterações no catálogo exigem autenticação. A consulta de projetos e o envio de mensagem ficam públicos. Fora do ambiente local, a autenticação exige HTTPS.

## API e testes

As rotas e os campos aceitos estão em [docs/API.md](docs/API.md).

```bash
php tests/integration.php
```

O teste precisa de um banco novo com nome terminado em `_test`. Ele verifica buscas e controle de acesso por HTTP. A configuração usada no CI está em [.github/workflows/quality.yml](.github/workflows/quality.yml).
