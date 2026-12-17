# Banco de dados

## 1. Visão geral

- SGBD: MySQL 8 ou MariaDB 10.6+.
- Banco padrão: `agenda_sono`.
- Engine: `InnoDB`.
- Charset/collation: `utf8mb4` / `utf8mb4_unicode_ci`.
- Schema versionado em `database/migrations/001_schema.sql`.
- Execução de migrations e seed **somente por CLI**.

```bash
php database/migrate.php
php database/seed.php
```

O executor `database/migrate.php` cria a tabela `migracoes`, aplica em ordem alfabética os arquivos ainda não registrados e grava o nome executado. O `database/seed.php` cria o admin (`admin@agenda.test` / `Admin@12345`) e três recomendações, sem duplicar dados em execuções repetidas.

## 2. Diagrama ER

O diagrama Mermaid está em [diagram/er.md](diagram/er.md). Resumo dos relacionamentos:

```
usuarios 1 ── N planejamentos_sono 1 ── N planejamentos_dias
usuarios 1 ── N excecoes_agenda
usuarios 1 ── N registros_sono
usuarios 1 ── N uploads
usuarios 1 ── N logs_auditoria (opcional)
```

`recomendacoes` e `tentativas_login` são independentes.

## 3. Tabelas

### `usuarios`

Conta e preferências do usuário.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Auto incremento. |
| `nome` | VARCHAR(120) | Obrigatório. |
| `email` | VARCHAR(190) | Único; armazenado em minúsculas. |
| `senha_hash` | VARCHAR(255) | `password_hash()` com `PASSWORD_DEFAULT`. |
| `perfil` | ENUM('user','admin') | Padrão `user`. |
| `ativo` | TINYINT(1) | Padrão 1. Conta inativa não autentica. |
| `fuso_horario` | VARCHAR(64) | Fuso IANA; padrão `America/Sao_Paulo`. |
| `criado_em` | TIMESTAMP | Padrão `CURRENT_TIMESTAMP`. |
| `atualizado_em` | TIMESTAMP | Atualizado automaticamente. |

Índices: `uq_usuarios_email` (único), `idx_usuarios_perfil (perfil, ativo)`.

### `planejamentos_sono`

Janela de sono recorrente por dias da semana.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `usuario_id` | BIGINT UNSIGNED FK | `ON DELETE CASCADE`. |
| `hora_dormir` | TIME | Horário local. |
| `hora_acordar` | TIME | Horário local. |
| `valido_desde` | DATE | Início da vigência. |
| `valido_ate` | DATE NULL | Fim opcional. |
| `ativo` | TINYINT(1) | Padrão 1. |
| `criado_em` | TIMESTAMP | |

Restrições: `chk_plan_periodo` garante `valido_ate >= valido_desde`. Índice `idx_plan_usuario_ativo (usuario_id, ativo, valido_desde)`.

### `planejamentos_dias`

Dias da semana em que um planejamento se aplica.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `planejamento_id` | BIGINT UNSIGNED FK | `ON DELETE CASCADE`. |
| `dia_semana` | TINYINT UNSIGNED | 1 = segunda … 7 = domingo. |

Restrições: `chk_dia_semana BETWEEN 1 AND 7`, `uq_plan_dia (planejamento_id, dia_semana)`.

### `excecoes_agenda`

Substituição ou cancelamento pontual de um dia.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `usuario_id` | BIGINT UNSIGNED FK | `ON DELETE CASCADE`. |
| `data_inicio` | DATE | Data local da exceção. |
| `cancelada` | TINYINT(1) | 1 = dia cancelado. |
| `hora_dormir` | TIME NULL | Obrigatório quando não cancelada. |
| `hora_acordar` | TIME NULL | Obrigatório quando não cancelada. |
| `criado_em` / `atualizado_em` | TIMESTAMP | |

Restrições:

- `uq_excecao_data (usuario_id, data_inicio)` — uma exceção por dia/usuário.
- `chk_excecao_horarios` — cancelada exige horários nulos; não cancelada exige ambos preenchidos.

### `registros_sono`

Noites efetivamente dormidas.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `usuario_id` | BIGINT UNSIGNED FK | `ON DELETE CASCADE`. |
| `inicio_em` | DATETIME | UTC. |
| `fim_em` | DATETIME | UTC. |
| `qualidade` | TINYINT UNSIGNED NULL | 1–5. |
| `observacao` | VARCHAR(2000) NULL | Texto livre. |
| `criado_em` / `atualizado_em` | TIMESTAMP | |

Restrições: `chk_registro_intervalo (fim_em > inicio_em)`, `chk_registro_qualidade`. Índice `idx_reg_usuario_inicio (usuario_id, inicio_em)`.

### `recomendacoes`

Conteúdo educativo exibido no dashboard.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `titulo` | VARCHAR(160) | |
| `conteudo` | TEXT | |
| `criado_em` / `atualizado_em` | TIMESTAMP | |

### `uploads`

Metadados dos arquivos privados.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `usuario_id` | BIGINT UNSIGNED FK | `ON DELETE CASCADE`. |
| `nome_original` | VARCHAR(255) | Nome exibido ao usuário. |
| `nome_arquivo` | VARCHAR(255) | Nome aleatório no disco; único. |
| `mime` | VARCHAR(120) | MIME real detectado. |
| `tamanho` | BIGINT UNSIGNED | Bytes. |
| `criado_em` | TIMESTAMP | |

O arquivo físico fica em `app/uploads/{usuario_id}/`, fora do webroot. A subpasta por usuário reduz colisões e facilita a limpeza.

### `logs_auditoria`

Trilha de ações relevantes.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `usuario_id` | BIGINT UNSIGNED NULL | Sem FK para preservar histórico. |
| `acao` | VARCHAR(80) | Ex.: `auth.login`, `plan.create`. |
| `entidade` | VARCHAR(80) NULL | Ex.: `usuario`, `registro`. |
| `entidade_id` | BIGINT UNSIGNED NULL | |
| `detalhes` | TEXT NULL | JSON com contexto não sensível. |
| `ip` | VARCHAR(45) NULL | IPv4/IPv6. |
| `user_agent` | VARCHAR(255) NULL | |
| `criado_em` | TIMESTAMP | |

Índices: `idx_logs_usuario (usuario_id, criado_em)`, `idx_logs_acao (acao, criado_em)`.

### `tentativas_login`

Base do rate limiting.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `email` | VARCHAR(190) | Normalizado em minúsculas. |
| `ip` | VARCHAR(45) | |
| `sucesso` | TINYINT(1) | 0/1. |
| `criado_em` | TIMESTAMP | |

Índice `idx_tentativas_email_ip (email, ip, criado_em)`. O login conta falhas dos últimos 15 minutos e remove registros com mais de 7 dias após um login bem-sucedido.

### `migracoes`

Controle interno do executor.

| Coluna | Tipo |
|---|---|
| `id` | BIGINT UNSIGNED PK |
| `arquivo` | VARCHAR(255) UNIQUE |
| `executado_em` | TIMESTAMP |

## 4. Regras de integridade

- Exclusão de usuário remove em cascata planejamentos, dias, exceções, registros e metadados de upload.
- Arquivos físicos de upload são removidos pela aplicação antes da exclusão do usuário (admin) ou da própria conta.
- `planejamentos_dias` não existe sem `planejamentos_sono`.
- `excecoes_agenda` e `registros_sono` são sempre filtrados por `usuario_id` nas consultas.
- Datas de registros são armazenadas em UTC; a conversão para o fuso do usuário ocorre nos Models/Services.

## 5. Boas práticas ao evoluir o schema

1. Crie um novo arquivo `database/migrations/00N_descricao.sql`; nunca edite uma migration já aplicada em produção.
2. Use `IF NOT EXISTS` em criação de tabelas e índices quando possível.
3. Rode `php database/migrate.php` em homologação antes da produção.
4. Faça backup antes de migrations destrutivas.
5. Mantenha as `CHECK` constraints alinhadas às validações da aplicação (defesa em profundidade).
