# Componentes da arquitetura

```mermaid
flowchart TB
    subgraph Cliente
        B[Navegador]
        HTML[Views HTML]
        JS[Assets JS<br/>api.js, components.js,<br/>validation.js, scripts de página]
        CSS[CSS + Bootstrap + jQuery]
    end

    subgraph Web
        IDX[public/index.php<br/>front controller]
        ROUTER[app/core/Router]
        MID[Middleware<br/>Auth, Admin, CSRF]
        CTRL[Controllers]
        SVC[Services]
        REPO[Repositories]
        MODEL[Models]
        CORE[Core<br/>Request, Response,<br/>Validator, Upload, Logger]
    end

    subgraph Dados
        DB[(MySQL<br/>agenda_sono)]
        FILES[(app/uploads<br/>fora do webroot)]
        LOGS[(app/etc/logs)]
    end

    B --> HTML
    HTML --> JS
    HTML --> CSS
    JS -->|fetch JSON /api| IDX
    IDX --> ROUTER
    ROUTER --> MID
    MID --> CTRL
    CTRL --> SVC
    SVC --> REPO
    REPO --> DB
    SVC --> MODEL
    CTRL --> CORE
    SVC --> CORE
    CORE --> FILES
    CORE --> LOGS
    IDX -->|páginas protegidas| HTML
```

## Componentes e responsabilidades

| Componente | Responsabilidade |
|---|---|
| `public/index.php` | Distingue API e páginas, aplica proteção de sessão/perfil e serve HTML. |
| `Router` | Casa método + caminho, extrai parâmetros e responde 404/405. |
| Middleware | Garante autenticação, autorização de admin e CSRF. |
| Controllers | Orquestram entrada/saída HTTP e auditoria. |
| Services | Regras de negócio, validações e conversões de fuso. |
| Repositories | SQL parametrizado e escopo por usuário. |
| Models | Tipos, cálculos e serialização. |
| Core | Infraestrutura compartilhada (Request, Response, Validator, Upload, Logger, Auth, Csrf). |
| MySQL | Persistência relacional. |
| `app/uploads/` | Arquivos privados, servidos apenas pela rota autenticada. |
| Logs | Diagnóstico sem dados sensíveis. |
| Frontend | UI responsiva e consumo exclusivo da API. |
