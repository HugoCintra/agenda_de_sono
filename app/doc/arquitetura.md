# Arquitetura

## 1. Estilo arquitetural

O projeto é um monólito PHP em camadas, sem framework, com separação explícita entre entrada HTTP, regra de negócio, persistência e representação.

```
Navegador
   │  HTML/CSS/JS (jQuery + Bootstrap 5)
   │  fetch JSON em /api/*
   ▼
public/index.php ──► app/core/bootstrap.php
   │                     ├─ configuração (.env + config.php)
   │                     ├─ sessão, headers e tratamento global de erros
   │                     └─ autoload PSR-4 simplificado (App\ → app/)
   ▼
app/routes/api.php (Router)
   ▼
Controller ──► Service ──► Repository ──► PDO/MySQL
   │             │             │
   │             └─ Validator  └─ Models
   └─ Middleware (Auth, Admin, CSRF) + Response JSON + auditoria
```

### Responsabilidades

| Camada | Pasta | Responsabilidade |
|---|---|---|
| Front controller | `public/` | Roteia páginas e delega `/api` ao Router. |
| Rotas | `app/routes/` | Declara método, caminho e controller. |
| Controllers | `app/controllers/` | Lê a requisição, aplica middleware, chama o Service e devolve JSON. |
| Services | `app/services/` | Regras de negócio, validações de domínio e transições. |
| Repositories | `app/repositories/` | SQL com prepared statements e escopo por `usuario_id`. |
| Models | `app/models/` | Estruturas tipadas, conversão de datas/fusos e serialização. |
| Core | `app/core/` | Infraestrutura reutilizável (Router, Request, Response, Auth, Csrf, Upload, Logger...). |
| Middleware | `app/middleware/` | Autenticação, autorização de admin e validação de CSRF. |

Nenhum Controller monta SQL; nenhum Repository conhece HTTP. Essa fronteira mantém as regras testáveis e reduz o risco de IDOR e de vazamento de detalhes internos.

## 2. Ciclo de uma requisição de API

1. O Apache (ou `public/router.php`) encaminha a URL para `public/index.php`.
2. `bootstrap.php` carrega configuração, inicia a sessão, aplica headers de segurança e registra o handler global de exceções.
3. Se o caminho começa com `/api`, o `Router` procura a rota exata (método + regex de parâmetros).
4. O Controller correspondente valida CSRF (quando escrita), chama `AuthMiddleware`/`AdminMiddleware` e monta o Service.
5. O Service valida o payload com `Validator`, aplica as regras e chama Repositories.
6. O Repository executa SQL parametrizado e devolve Models/arrays.
7. O Controller registra auditoria quando aplicável e responde no envelope padrão.
8. Exceções `AppException` viram JSON com o status correto; erros inesperados são logados e respondem 500 genérico.

## 3. Decisões relevantes

### Sem framework

O objetivo didático é explicitar o fluxo. O custo é manter infraestrutura própria (Router, Validator, Response), o que foi feito em `app/core/` com APIs pequenas e previsíveis.

### Sessão em cookie, não JWT

A aplicação é same-origin e usa páginas estáticas servidas pelo mesmo host. Sessão em cookie `HttpOnly` evita expor tokens ao JavaScript e simplifica logout e revogação. O token CSRF é separado e enviado no header `X-CSRF-Token`.

### Datas em UTC, exibição no fuso do usuário

- `registros_sono.inicio_em` e `fim_em` são gravados em UTC (`to_utc()`).
- A coluna `usuarios.fuso_horario` define a conversão de entrada e saída (`iso_local()`, `user_timezone()`).
- Planejamentos usam `TIME` e `DATE` porque representam horários locais recorrentes, sem instante absoluto.
- O dashboard e a agenda calculam "hoje" no fuso do usuário, não no fuso do servidor.

### Escopo por usuário no Repository

Toda consulta de dados pessoais inclui `usuario_id = ?`. Nem o Controller nem o frontend decidem o proprietário: o ID vem da sessão. Isso neutraliza ataques de troca de ID (IDOR). A única exceção deliberada é o download de upload por administrador, previsto na especificação.

### Upload fora do webroot

Arquivos ficam em `app/uploads/` com nome aleatório. O download passa por rota autenticada que verifica proprietário/admin e envia `Content-Disposition: attachment`. O `.htaccess` da pasta nega acesso direto como defesa em profundidade.

### Erros e logs

`AppException` carrega status, mensagem e erros por campo. O handler global converte para o envelope JSON. Erros não previstos são registrados em `app/etc/logs/` com rota, usuário e mensagem, sem senhas ou tokens. O cliente recebe apenas "Erro interno do servidor.".

## 4. Frontend

As páginas são HTML puro em `public/views/` e são servidas pelo `public/index.php` somente após verificação de sessão/perfil. Nenhum PHP é embutido nas views ou nos assets.

O JavaScript é organizado por página (`auth.js`, `dashboard.js`, `agenda.js`, `record.js`, `history.js`, `admin.js`, `admin-users.js`, `profile.js`) sobre duas bases:

- `api.js`: cliente HTTP, CSRF automático, retry em 419, tratamento de 401/403/422/429/500.
- `ui.js`: inicialização da sessão, navegação, toasts, erros de formulário, escape e utilitários.

## 5. Diagramas

- [ER do banco](diagram/er.md)
- [Classes do backend](diagram/classes.md)
- [Casos de uso](diagram/casos-de-uso.md)
- [Componentes](diagram/componentes.md)
- [Sequência: login](diagram/sequencia-login.md)
- [Sequência: registro de sono](diagram/sequencia-registro.md)
- [Sequência: exceção de agenda](diagram/sequencia-excecao.md)
- [Sequência: exclusão de usuário](diagram/sequencia-exclusao.md)

## 6. Limites conhecidos

- Sem framework de testes PHP: a suíte usa um runner próprio e testes HTTP em Python.
- Sem fila/job assíncrono: limpeza de tentativas de login ocorre em logins bem-sucedidos.
- Sem re-encode de imagens (extensão GD ausente no ambiente atual); a validação usa MIME real via `finfo`.
- Sem envio de e-mail; não há recuperação de senha nesta versão.
