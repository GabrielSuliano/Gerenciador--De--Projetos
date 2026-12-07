# Aplicação de projetos e contatos

As instruções de instalação e autenticação estão no [README principal](../README.md).

- `index.php` e `assets/js/index.js`: interface do catálogo.
- `api/portfolio.php`: projetos e mensagens de interessados.
- `api/contacts.php`: cadastro, consulta, alteração e exclusão de contatos.
- `config/database.php`: conexão PDO, configurada pelo ambiente.
- `instalar_banco.php`: criação do banco pela linha de comando.

Consulte [rotas e campos da API](../docs/API.md).

POST e PUT usam JSON com `Content-Type: application/json`. Nos contatos, nome, telefone e e-mail têm restrição de unicidade; um valor já cadastrado resulta em resposta 409.
