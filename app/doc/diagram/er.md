# Diagrama ER

```mermaid
erDiagram
    usuarios ||--o{ planejamentos_sono : "possui"
    usuarios ||--o{ excecoes_agenda : "define"
    usuarios ||--o{ registros_sono : "registra"
    usuarios ||--o{ uploads : "envia"
    usuarios ||--o{ logs_auditoria : "gera"
    planejamentos_sono ||--o{ planejamentos_dias : "ocorre_em"

    usuarios {
        bigint id PK
        varchar nome
        varchar email UK
        varchar senha_hash
        enum perfil
        tinyint ativo
        varchar fuso_horario
        timestamp criado_em
        timestamp atualizado_em
    }

    planejamentos_sono {
        bigint id PK
        bigint usuario_id FK
        time hora_dormir
        time hora_acordar
        date valido_desde
        date valido_ate
        tinyint ativo
        timestamp criado_em
    }

    planejamentos_dias {
        bigint id PK
        bigint planejamento_id FK
        tinyint dia_semana
    }

    excecoes_agenda {
        bigint id PK
        bigint usuario_id FK
        date data_inicio
        tinyint cancelada
        time hora_dormir
        time hora_acordar
        timestamp criado_em
        timestamp atualizado_em
    }

    registros_sono {
        bigint id PK
        bigint usuario_id FK
        datetime inicio_em
        datetime fim_em
        tinyint qualidade
        varchar observacao
        timestamp criado_em
        timestamp atualizado_em
    }

    recomendacoes {
        bigint id PK
        varchar titulo
        text conteudo
        timestamp criado_em
        timestamp atualizado_em
    }

    uploads {
        bigint id PK
        bigint usuario_id FK
        varchar nome_original
        varchar nome_arquivo UK
        varchar mime
        bigint tamanho
        timestamp criado_em
    }

    logs_auditoria {
        bigint id PK
        bigint usuario_id
        varchar acao
        varchar entidade
        bigint entidade_id
        text detalhes
        varchar ip
        varchar user_agent
        timestamp criado_em
    }

    tentativas_login {
        bigint id PK
        varchar email
        varchar ip
        tinyint sucesso
        timestamp criado_em
    }
```

## Observações

- `planejamentos_dias.dia_semana`: 1 = segunda, 7 = domingo.
- `registros_sono.inicio_em`/`fim_em` são UTC.
- `excecoes_agenda` tem unicidade por `(usuario_id, data_inicio)`.
- `logs_auditoria.usuario_id` e `tentativas_login` não têm FK para preservar histórico/rate limit mesmo após exclusão de conta.
- `migracoes` é uma tabela técnica do executor e foi omitida por clareza.
