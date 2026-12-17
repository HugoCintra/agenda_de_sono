# Frontend

## 1. Princípios

- HTML, CSS e JavaScript puros. **Nenhum PHP** nas views e nos assets.
- jQuery 3.7.1 e Bootstrap 5.3.3 servidos localmente em `public/assets/vendor/`.
- Toda comunicação com o backend passa por `public/assets/js/api.js`.
- Layout mobile-first, com a identidade visual do projeto de referência: teal `#176b68`, cartões claros, tipografia system-ui e espaçamento generoso.
- Estados de carregamento, vazio e erro em todas as telas.
- Dados vindos do usuário são escapados antes de entrar em HTML.

## 2. Páginas

Todas ficam em `public/views/` e são entregues pelo `public/index.php`, que verifica sessão e perfil antes de ler o arquivo.

| Rota | Arquivo | Acesso | Conteúdo |
|---|---|---|---|
| `/login` | `login.html` | Público (redireciona logado) | Login. |
| `/register` | `register.html` | Público (redireciona logado) | Cadastro + aviso de privacidade. |
| `/dashboard` | `dashboard.html` | Autenticado | Resumo do dia, média, último registro e recomendações. |
| `/agenda` | `agenda.html` | Autenticado | Semana, planejamentos e exceções por data. |
| `/record` | `record.html` | Autenticado | Formulário de registro de sono. |
| `/history` | `history.html` | Autenticado | Histórico paginado, filtros e edição. |
| `/profile` | `profile.html` | Autenticado | Dados da conta, senha, uploads, exportação e exclusão. |
| `/admin` | `admin.html` | Admin | Estatísticas e CRUD de recomendações. |
| `/admin/users` | `admin-users.html` | Admin | Busca e exclusão de usuários. |

Acesso direto a `/views/*.html` é bloqueado (404) tanto no Apache quanto no roteador de desenvolvimento. Usuário não autenticado em página interna é redirecionado para `/login`; não-admin em página administrativa vai para `/dashboard`; usuário logado em `/login` ou `/register` vai para `/dashboard`.

## 3. Assets

```
public/assets/
  css/app.css                  # tema teal sobre Bootstrap
  js/api.js                    # cliente HTTP + CSRF + erros
  js/components.js             # escape, toasts, datas, navegação, sessão
  js/validation.js             # erros de formulário e validações utilitárias
  js/ui.js                     # fachada que combina Components + Validation em `UI`
  js/auth.js                   # login e cadastro
  js/dashboard.js              # dashboard
  js/agenda.js                 # agenda semanal e planejamentos
  js/record.js                 # criação/edição de registro
  js/history.js                # histórico, filtros e exclusão
  js/admin.js                  # estatísticas e recomendações
  js/admin-users.js            # busca e exclusão de usuários
  js/profile.js                # perfil, senha, uploads, exportação e exclusão
  vendor/jquery/jquery.min.js
  vendor/bootstrap/bootstrap.min.css
  vendor/bootstrap/bootstrap.bundle.min.js
```

`ui.js` existe para manter uma única API `window.UI` nas páginas. Internamente, `components.js` expõe `window.Components` e `validation.js` expõe `window.Validation`; a fachada apenas mescla os dois. A ordem de carregamento é sempre: jQuery → Bootstrap → `api.js` → `components.js` → `validation.js` → `ui.js` → script da página.

## 4. Cliente HTTP (`api.js`)

- `Api.get/post/put/del/upload` retornam o envelope JSON.
- Antes de escritas, busca `GET /api/auth/csrf` e envia `X-CSRF-Token`.
- Em `419`, descarta o token, busca outro e repete a requisição uma vez.
- Em `401`, redireciona para `/login` (exceto quando `skipAuthRedirect` é usado para descobrir a sessão).
- Lança `ApiError` com `status`, `message` e `errors` por campo.
- `credentials: 'same-origin'` garante o cookie de sessão.

## 5. Componentes e validação

`components.js` oferece:

- `UI.escape()` para interpolação segura.
- `UI.toast()` com Bootstrap.
- `UI.formatDate/formatDateTime/formatDuration/formatHours`.
- `UI.renderNav()` e `UI.ready()` (carrega `/api/auth/me`, monta a navegação e protege a página).
- `UI.redirectIfAuthenticated()` e `UI.guardAdmin()`.
- Constantes `WEEKDAYS` e `QUALITY_LABELS`.

`validation.js` oferece:

- `UI.clearErrors(form)`, `UI.feedback()`, `UI.applyErrors(form, errors)` e `UI.showError(error, form)`.
- `UI.isEmail()`, `UI.isTime()`, `UI.isDate()` e `UI.passwordStrength()`.

As validações críticas são repetidas no backend. O frontend melhora a experiência, mas nunca é a única barreira.

## 6. Fluxos principais

### Login/cadastro (`auth.js`)

- `UI.redirectIfAuthenticated()` evita exibir o formulário para quem já está logado.
- Cadastro valida confirmação de senha, e-mail e força mínima antes do `POST /api/auth/register`.
- Após cadastro bem-sucedido, o usuário é levado ao login.
- Login bem-sucedido guarda o novo CSRF e vai para `/dashboard`.

### Dashboard (`dashboard.js`)

- `GET /api/dashboard`.
- Exibe planejamento de hoje, status de cancelamento, último registro, média (quando há 3+ registros) e recomendações.
- Atalhos para registrar sono e abrir a agenda.

### Agenda (`agenda.js`)

- Navegação por semana com `addDays()` baseado em UTC para evitar saltos de fuso.
- Cria planejamentos com dias da semana e período de vigência.
- Aplica exceção de cancelamento ou de horários em uma data.
- Remove exceção e planejamentos.

### Registro (`record.js`)

- Formulário aceita `datetime-local` no fuso do usuário.
- Calcula prévia da duração e envia `POST/PUT /api/records`.
- Histórico (`history.js`) lista com filtros de data, paginação e ações de editar/excluir.

### Perfil (`profile.js`)

- Exibe nome, e-mail, perfil e fuso.
- Troca de senha com confirmação.
- Upload/lista/download/exclusão de arquivos.
- Exportação JSON dos dados pessoais.
- Exclusão da própria conta com senha + confirmação; admins não veem esse formulário.

### Administração (`admin.js`, `admin-users.js`)

- Estatísticas gerais.
- CRUD de recomendações.
- Busca paginada de usuários e exclusão de contas comuns.
- `UI.guardAdmin()` protege a página mesmo que alguém tente acessá-la diretamente.

## 7. Design e responsividade

- Tema em `app.css`: variáveis de cor, navbar teal, cartões, botões, tabelas e formulários.
- Grid do Bootstrap com colunas que empilham em telas pequenas.
- Alvos de toque confortáveis, foco visível e contraste adequado.
- Tabelas usam `table-responsive` quando necessário.
- Layout testado por inspeção em 360 px, 768 px e 1280 px (ver riscos em `testes.md`).

## 8. Acessibilidade

- Todo campo tem `<label for>`.
- Navegação por teclado preservada (links, botões e formulários nativos).
- `aria-label` em botões de ícone (fechar toast, abrir menu).
- Mensagens de erro usam `role="alert"` e texto associado ao campo.
- Não há dependência de cor isolada para indicar estado; textos acompanham os badges.

## 9. Segurança no frontend

- Nenhum token, senha ou dado sensível é gravado em `localStorage`.
- O cookie de sessão é `HttpOnly`; o JS não o lê.
- Interpolação de dados do usuário passa por `UI.escape()` ou `textContent`.
- Não há `eval`, `innerHTML` com conteúdo não confiável, nem scripts de terceiros.
- Downloads usam a rota autenticada; não há URL pública de upload.

## 10. Como adicionar uma página

1. Crie o HTML em `public/views/` com o mesmo cabeçalho, navbar (`<div id="app-nav">`), scripts base e `data-page`.
2. Registre a rota no array `$pages` de `public/index.php` e defina se é pública/admin.
3. Crie o script em `public/assets/js/` e inclua após `ui.js`.
4. Use `UI.ready()` para carregar a sessão e `Api` para as chamadas.
5. Adicione o link na navegação (`components.js`) se for uma área principal.
