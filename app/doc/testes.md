# Testes

## 1. Estratégia

A suíte tem três camadas:

| Camada | Ferramenta | Arquivo | O que cobre |
|---|---|---|---|
| Unitária | PHP puro | `tests/unit.php` | Validator, helpers de data/hora, Models, hash de senha e configuração de upload. |
| Integração HTTP | Python 3 (`urllib`) | `tests/integration.py` | API completa, autenticação, CSRF, rate limit, CRUD, uploads, admin, LGPD, páginas e headers. |
| Manual | Navegador | — | Responsividade, acessibilidade, navegação por teclado e percepção visual. |

A suíte de integração sobe um servidor embutido do PHP em uma porta livre (ou usa `--base-url`), executa os testes unitários e HTTP e grava o relatório obrigatório em `app/doc/testes/relatorio-AAAA-MM-DD-HHmm.md`.

## 2. Como executar

### Testes unitários

```bash
php tests/unit.php
```

Saída JSON (usada pelo runner):

```bash
php tests/unit.php --json
```

### Integração completa + relatório

```bash
python3 tests/integration.py
```

Contra um servidor já em execução:

```bash
php -S 127.0.0.1:8099 -t public public/router.php
python3 tests/integration.py --base-url http://127.0.0.1:8099
```

Variáveis opcionais:

```bash
SEED_ADMIN_EMAIL=admin@agenda.test \
SEED_ADMIN_PASSWORD='Admin@12345' \
python3 tests/integration.py
```

Pré-requisitos:

- Banco migrado e seed aplicado.
- `php` no `PATH`.
- `python3` 3.10+.
- Servidor com permissão de escrita em `app/uploads/` e `app/etc/logs/`.

## 3. O que a integração cobre

### Autenticação

- `GET /api/auth/csrf`.
- Rotas protegidas sem sessão retornam 401.
- Cadastro com senha fraca, e-mail inválido e e-mail duplicado.
- Cadastro válido (perfil `user`).
- Login com senha errada e login válido.
- Sessão via `/api/auth/me`.
- Login do administrador.

### CSRF e segurança

- Escrita sem `X-CSRF-Token` retorna 419.
- JSON malformado retorna 400 sem stack trace.
- Rota inexistente 404; método errado 405.
- Headers `X-Frame-Options`, CSP e `X-Content-Type-Options`.
- CSS servido; `/views/login.html` bloqueado (404).
- Redirecionamento de página protegida e de login com sessão ativa.
- Rate limit após 5 falhas (429).

### Planejamento e agenda

- Criação de planejamento.
- Rejeição de período inválido.
- Listagem.
- Agenda semanal com 7 dias.
- Exceção de cancelamento.
- Remoção de exceção.
- Exceção com horários personalizados.

### Registros de sono

- Criação com duração de 480 minutos.
- Listagem no histórico.
- Atualização.
- Rejeição de duração > 24 h.
- Escopo por usuário: admin não enxerga nem exclui registro de terceiro (IDOR).

### Uploads

- Upload PNG válido.
- Download autenticado com bytes idênticos e `Content-Disposition: attachment`.
- Outro usuário comum recebe 403.
- Arquivo de tipo inválido recebe 415.
- Exclusão e 404 posterior.

### Administração

- Estatísticas.
- Busca de usuários.
- CRUD de recomendações.
- Usuário comum recebe 403.
- Admin não exclui a própria conta.
- Exclusão de usuária de teste e atualização da busca.
- Sessão da conta excluída deixa de autenticar.

### Privacidade (LGPD)

- Exportação com usuário, planejamentos e registros.
- Exclusão da própria conta com senha errada (422).
- Exclusão da própria conta com senha correta, sessão encerrada e conta removida.

## 4. Critérios de aceite

- [x] Nenhuma rota pessoal acessível sem autenticação.
- [x] Nenhum usuário acessa dados de outro.
- [x] CSRF obrigatório em `POST`, `PUT` e `DELETE`.
- [x] Senhas armazenadas com hash e verificadas com `password_verify()`.
- [x] Rate limit no login.
- [x] Upload fora do webroot, com MIME/tamanho validados e download autenticado.
- [x] Erros de validação por campo no envelope JSON.
- [x] Nenhum stack trace exposto ao cliente.
- [x] Admin separado de usuário comum.
- [x] Exportação e exclusão de dados do titular.
- [ ] Testes automatizados de navegador (Playwright/Selenium) — não implementados.
- [ ] Varredura automatizada de acessibilidade (axe/Lighthouse) — não implementada.
- [ ] Teste de carga — não implementado.

## 5. Relatórios

O relatório mais recente é gerado automaticamente a cada execução. Consulte a pasta:

- [`app/doc/testes/`](testes/)
- Última execução: [`relatorio-2026-12-03-1444.md`](testes/relatorio-2026-12-03-1444.md) (60/60 casos, 100%)

Formato obrigatório: [`relatorio-template.md`](testes/relatorio-template.md).

Cada relatório contém: identificação, escopo, resumo, resultados por suíte, falhas com evidências, cobertura, checklist de segurança, riscos/pendências e conclusão.

## 6. Cobertura

Não há ferramenta de coverage instalada. A cobertura é descrita por comportamento:

- **Services:** criação/listagem/atualização/exclusão de planos, exceções, registros, uploads, autenticação e administração.
- **Segurança:** CSRF, sessão, rate limit, autorização, IDOR, uploads e headers.
- **Frontend:** fluxos principais exercitados manualmente e por inspeção; sem automação de navegador.

Para medir cobertura de linhas no futuro, instale Xdebug/PCOV e uma ferramenta como PHPUnit/Pest. A suíte atual foi deliberadamente sem dependências externas para rodar em qualquer ambiente com PHP e Python.

## 7. Limpeza

A integração cria usuários, planos, registros, uploads e recomendações temporários e os remove ao final. Em caso de falha no meio do fluxo, a seção de limpeza defensiva tenta excluir os artefatos. Ainda assim, verifique periodicamente:

```sql
SELECT id, email FROM usuarios WHERE email LIKE '%@agenda.test';
SELECT id, nome_original FROM uploads;
```

Não execute a suíte de integração contra produção: ela cria e exclui dados reais.

## 8. Testes manuais recomendados

### Responsividade

- 360 px: menu colapsado, formulários em uma coluna, tabelas com scroll horizontal.
- 768 px: cards lado a lado quando fizer sentido.
- 1280 px: layout completo, sem linhas excessivamente longas.

### Acessibilidade

- Navegação completa por `Tab`/`Shift+Tab`.
- Foco visível em links, botões e campos.
- Labels associados; erros anunciados.
- Contraste de texto e botões.
- Uso sem mouse (agenda, modais e formulários).

### Fluxo funcional

1. Cadastrar, entrar, sair.
2. Criar planejamento e conferir a agenda.
3. Cancelar um dia e depois remover a exceção.
4. Registrar, editar e excluir uma noite.
5. Enviar, baixar e excluir um arquivo.
6. Exportar dados e excluir a conta.
7. Entrar como admin, criar recomendação, buscar usuário e excluir conta comum.
8. Confirmar que o usuário excluído perde a sessão.
