# Sequência — registro de sono

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuário
    participant B as Navegador (record.js)
    participant A as api.js
    participant R as Router
    participant C as RecordController
    participant S as RecordService
    participant V as Validator
    participant P as RecordRepository
    participant DB as registros_sono
    participant X as Response

    U->>B: preenche início, fim, qualidade e observação
    B->>B: valida campos e prévia da duração
    B->>A: Api.post('/api/records', payload)
    A->>A: garante CSRF
    A->>R: POST /api/records + X-CSRF-Token
    R->>C: create()
    C->>C: CsrfMiddleware + AuthMiddleware
    C->>S: create(sessão, payload)
    S->>V: validate(inicio_em, fim_em, qualidade, observacao)
    V-->>S: dados válidos
    S->>S: parse_local_datetime(fuso do usuário)
    alt data inválida
        S-->>C: AppException 422
        C-->>A: erros por campo
        A-->>B: ApiError
        B-->>U: destaca campos
    else fim <= início ou duração > 24h
        S-->>C: AppException 422
        C-->>A: erros por campo
        A-->>B: ApiError
        B-->>U: mensagem de regra
    else válido
        S->>S: to_utc(início) e to_utc(fim)
        S->>P: create(usuario_id, inicio_utc, fim_utc, qualidade, observacao)
        P->>DB: INSERT parametrizado
        DB-->>P: id
        P-->>S: id
        S->>P: find(usuario_id, id)
        P->>DB: SELECT ... WHERE id = ? AND usuario_id = ?
        DB-->>P: linha
        P-->>S: SleepRecord
        S->>S: toArray(fuso do usuário)
        S-->>C: registro
        C->>C: auditoria record.create
        C->>X: success(registro, 201)
        X-->>A: 201 JSON
        A-->>B: registro criado
        B-->>U: toast + atualização da tela
    end
```

## Regras aplicadas

- Entrada interpretada no fuso do usuário; persistência em UTC.
- `fim_em` obrigatoriamente posterior a `inicio_em`.
- Duração máxima de 24 horas.
- Qualidade opcional entre 1 e 5.
- Observação até 2000 caracteres.
- Escopo por `usuario_id` na leitura de confirmação e em toda consulta.
