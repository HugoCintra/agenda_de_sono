# Sequência — exclusão de usuário

Existem dois fluxos: exclusão pelo administrador e autoatendimento (LGPD). Ambos removem dados e arquivos.

## 1. Exclusão pelo administrador

```mermaid
sequenceDiagram
    autonumber
    actor A as Administrador
    participant B as Navegador (admin-users.js)
    participant API as api.js
    participant R as Router
    participant C as AdminController
    participant S as AdminService
    participant U as UserRepository
    participant UP as UploadRepository
    participant F as app/uploads
    participant X as Response

    A->>B: confirma exclusão de usuário comum
    B->>API: Api.del('/api/admin/users/{id}')
    API->>API: garante CSRF
    API->>R: DELETE + X-CSRF-Token
    R->>C: deleteUser(params)
    C->>C: CsrfMiddleware + AdminMiddleware
    C->>S: deleteUser(actorId, id)
    alt id inválido
        S-->>C: AppException 422
    else id == admin logado
        S-->>C: AppException 422 (própria conta)
    else outro admin ou inexistente
        S->>U: deleteCommon(id)
        U-->>S: 0 linhas
        S-->>C: AppException 404
    else usuário comum
        S->>UP: allForUser(id)
        UP-->>S: uploads
        loop cada upload
            S->>F: Upload::delete(nomeArquivo, id)
            F-->>S: arquivo removido
        end
        S->>U: deleteCommon(id)
        U-->>S: 1 linha
        S-->>C: ok
    end
    C->>C: auditoria admin.user.delete
    C->>X: success
    X-->>API: 200 JSON
    API-->>B: confirmação
    B-->>A: lista atualizada
```

## 2. Exclusão da própria conta (LGPD)

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuário
    participant B as Navegador (profile.js)
    participant API as api.js
    participant R as Router
    participant C as AuthController
    participant S as AuthService
    participant UD as UserRepository
    participant UP as UploadRepository
    participant F as app/uploads
    participant X as Response

    U->>B: informa senha e confirma irreversibilidade
    B->>API: Api.del('/api/auth/account', { password })
    API->>API: garante CSRF
    API->>R: DELETE + X-CSRF-Token
    R->>C: deleteAccount()
    C->>C: CsrfMiddleware + AuthMiddleware
    C->>S: deleteAccount(user, payload)
    S->>S: valida senha obrigatória
    alt conta admin
        S-->>C: AppException 422
    else senha incorreta
        S->>UD: findById(user.id)
        UD-->>S: usuário
        S->>S: password_verify()
        S-->>C: AppException 422
    else senha correta
        S->>UP: allForUser(user.id)
        UP-->>S: uploads
        loop cada upload
            S->>F: Upload::delete(...)
        end
        S->>UD: deleteById(user.id)
        UD-->>S: 1 linha
        S->>S: Auth::logout()
        S-->>C: ok
    end
    C->>C: auditoria auth.account.delete
    C->>X: success
    X-->>API: 200 JSON (sessão encerrada)
    API-->>B: redireciona para /login
```

## Garantias

- CSRF obrigatório nos dois fluxos.
- Exclusão em cascata no banco para planejamentos, dias, exceções, registros e metadados de upload.
- Arquivos físicos removidos pela aplicação antes do `DELETE`.
- Admin não exclui a si mesmo nem outro admin.
- Sessão do usuário excluído deixa de autenticar imediatamente (o `bootstrap.php` recarrega o usuário a cada requisição).
