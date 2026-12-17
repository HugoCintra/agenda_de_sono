# Sequência — login

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuário
    participant B as Navegador (auth.js)
    participant A as api.js
    participant I as index.php
    participant R as Router
    participant C as AuthController
    participant S as AuthService
    participant T as tentativas_login
    participant DB as usuarios
    participant X as Response

    U->>B: informa e-mail e senha
    B->>A: Api.post('/api/auth/login', {...})
    A->>I: GET /api/auth/csrf (se ainda não tem token)
    I->>X: token CSRF
    X-->>A: { csrf_token }
    A->>I: POST /api/auth/login + X-CSRF-Token
    I->>R: dispatch('POST', '/api/auth/login')
    R->>C: login()
    C->>C: CsrfMiddleware::handle()
    C->>C: valida email/password
    C->>S: login(email, password)
    S->>T: countFailures(email, ip, janela 15 min)
    alt 5+ falhas
        S-->>C: AppException 429 + Retry-After
        C-->>A: 429
        A-->>B: ApiError
        B-->>U: aviso para aguardar
    else dentro do limite
        S->>DB: findByEmail(email)
        DB-->>S: usuário + senha_hash
        S->>S: password_verify()
        alt credenciais inválidas
            S->>T: record(falha)
            S-->>C: AppException 401
            C-->>A: 401 genérico
            A-->>B: ApiError
            B-->>U: "E-mail ou senha inválidos."
        else credenciais válidas
            S->>T: clear() + record(sucesso) + prune(7 dias)
            S->>S: Auth::login()
            Note right of S: session_regenerate_id(true)<br/>rotaciona CSRF
            S-->>C: User
            C->>C: auditoria auth.login
            C->>X: success(user, csrf_token)
            X-->>A: 200 JSON
            A-->>B: data.user + csrf_token
            B-->>U: redireciona para /dashboard
        end
    end
```

## Pontos de segurança

- A senha nunca é logada.
- A mensagem de erro não revela se o e-mail existe.
- O rate limit é verificado antes da consulta de senha.
- O cookie de sessão é `HttpOnly`; o token CSRF é separado.
- Login bem-sucedido regenera a sessão e o token.
