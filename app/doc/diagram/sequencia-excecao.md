# Sequência — exceção de agenda

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuário
    participant B as Navegador (agenda.js)
    participant A as api.js
    participant R as Router
    participant C as AgendaController
    participant S as PlanService
    participant E as ExceptionRepository
    participant DB as excecoes_agenda
    participant X as Response

    U->>B: seleciona um dia e escolhe "cancelar" ou "novos horários"
    B->>A: Api.put('/api/exceptions/2026-12-03', payload)
    A->>A: garante CSRF
    A->>R: PUT /api/exceptions/{date} + X-CSRF-Token
    R->>C: saveException(params)
    C->>C: CsrfMiddleware + AuthMiddleware
    C->>S: saveException(sessão, data, payload)
    S->>S: valida formato e existência da data

    alt data inválida
        S-->>C: AppException 422
        C-->>A: erro no campo date
        A-->>B: ApiError
        B-->>U: mensagem
    else cancelar = true
        S->>S: bed = null, wake = null
        S->>E: save(usuario_id, data, cancelada=1, null, null)
        E->>DB: INSERT ... ON DUPLICATE KEY UPDATE
        DB-->>E: ok
    else cancelar = false
        S->>S: valida hora_dormir e hora_acordar
        S->>S: normalize_time()
        S->>E: save(usuario_id, data, cancelada=0, bed, wake)
        E->>DB: INSERT ... ON DUPLICATE KEY UPDATE
        DB-->>E: ok
    end

    S-->>C: exceção salva
    C->>C: auditoria exception.save
    C->>X: success(exceção)
    X-->>A: 200 JSON
    A-->>B: confirmação
    B->>A: GET /api/agenda?week=2026-12-03
    A->>R: GET /api/agenda
    R->>C: agenda()
    C->>S: agenda(sessão, week)
    S->>E: forDate(usuario_id, data)
    E->>DB: SELECT ...
    DB-->>E: exceção
    E-->>S: linha
    S->>S: aplica cancelamento ou horários
    S-->>C: dias da semana
    C->>X: success(agenda)
    X-->>A: 200 JSON
    A-->>B: agenda atualizada
    B-->>U: renderiza o dia com badge de exceção/cancelado
```

## Regras aplicadas

- Unicidade por `(usuario_id, data_inicio)`: salvar de novo atualiza a exceção.
- Cancelamento grava horários nulos; horários personalizados exigem ambos preenchidos.
- A exceção tem prioridade sobre o planejamento recorrente daquele dia.
- Remover a exceção (`DELETE /api/exceptions/{date}`) devolve o dia ao planejamento normal.
