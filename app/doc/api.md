# API

Base: `/api` (sem versionamento na URL).

Todas as respostas são JSON, exceto o download de upload, que devolve o binário do arquivo. O envelope é sempre:

```json
{
  "success": true,
  "message": "OK",
  "data": {},
  "errors": {}
}
```

- `data` é `{}` quando não há conteúdo.
- `errors` é `{}` em sucesso e um objeto campo → mensagem em falhas de validação.
- Datas e horários de registros trafegam em ISO 8601 com offset do fuso do usuário (`2026-12-02T23:00:00-03:00`).
- Horários de planejamento usam `HH:MM`. Datas usam `AAAA-MM-DD`.

## Autenticação e CSRF

1. `GET /api/auth/csrf` devolve `data.csrf_token`.
2. Envie o token no header `X-CSRF-Token` em todo `POST`, `PUT` e `DELETE`.
3. A sessão é mantida pelo cookie `agenda_sono_session` (`HttpOnly`, `SameSite=Lax`).
4. Respostas `401` indicam sessão ausente/expirada. Respostas `419` indicam CSRF inválido/ausente.

O cliente `public/assets/js/api.js` busca o token automaticamente e repete a requisição uma vez em caso de `419`.

### Códigos HTTP

| Código | Uso |
|---|---|
| `200` | Leitura ou atualização concluída. |
| `201` | Recurso criado. |
| `204` | Preflight CORS. |
| `400` | JSON malformado ou requisição inválida. |
| `401` | Não autenticado ou credenciais inválidas. |
| `403` | Autenticado sem permissão. |
| `404` | Recurso inexistente ou fora do escopo do usuário. |
| `405` | Método não permitido para a rota. |
| `409` | Conflito (e-mail já cadastrado). |
| `415` | Tipo de upload não permitido. |
| `419` | CSRF ausente/inválido. |
| `422` | Validação/regra de negócio. |
| `429` | Rate limit de login. |
| `500` | Erro interno (mensagem genérica). |

## Autenticação

### `GET /api/auth/csrf`

Público. Gera/retorna o token CSRF da sessão.

```json
{ "success": true, "message": "Token gerado.", "data": { "csrf_token": "…" }, "errors": {} }
```

### `POST /api/auth/register`

Público. Cria usuário comum e **não** autentica automaticamente.

```json
{
  "nome": "Maria Souza",
  "email": "maria@example.com",
  "password": "SenhaForte123",
  "fuso_horario": "America/Sao_Paulo"
}
```

Regras: nome 2–120, e-mail válido/único (case-insensitive), senha 10–200, fuso IANA válido. Retorna `201` com `data.user`.

### `POST /api/auth/login`

Público. Rate limit: 5 falhas por e-mail+IP em 15 minutos.

```json
{ "email": "maria@example.com", "password": "SenhaForte123" }
```

Retorna `200` com `data.user` e `data.csrf_token` novo. Falha: `401` genérico. Excesso: `429` com header `Retry-After`.

### `POST /api/auth/logout`

Autenticado. Encerra a sessão e devolve `200`.

### `GET /api/auth/me`

Autenticado. Retorna `data.user` da sessão.

### `PUT /api/auth/password`

Autenticado. Troca a senha e regenera a sessão/CSRF.

```json
{ "senha_atual": "SenhaForte123", "nova_senha": "OutraSenha456" }
```

Retorna `data.csrf_token` novo.

### `GET /api/auth/export`

Autenticado. Exporta os dados do titular (LGPD).

```json
{
  "success": true,
  "data": {
    "exportado_em": "2026-12-03 17:00:00",
    "usuario": { "id": 2, "nome": "Maria Souza", "email": "…", "perfil": "user", "ativo": true, "fuso_horario": "America/Sao_Paulo" },
    "planejamentos": [],
    "registros_sono": [],
    "uploads": []
  }
}
```

### `DELETE /api/auth/account`

Autenticado, somente perfil `user`. Exige a senha atual. Remove registros, planejamentos, exceções, uploads (inclusive arquivos) e a conta. Encerra a sessão.

```json
{ "password": "SenhaForte123" }
```

Admins recebem `422`; senha incorreta recebe `422`.

## Dashboard

### `GET /api/dashboard`

Autenticado. Monta o resumo do dia no fuso do usuário.

```json
{
  "hoje": "2026-12-03",
  "planejamento": { "hora_dormir": "23:00", "hora_acordar": "07:00", "excecao": false },
  "cancelado": false,
  "ultimo_registro": { "id": 10, "inicio_local": "…", "fim_local": "…", "duracao_minutos": 480, "qualidade": 4, "observacao": "…" },
  "media": { "quantidade": 5, "minutos": 472, "exibir": true },
  "recomendacoes": [ { "id": 1, "titulo": "…", "conteudo": "…" } ]
}
```

`planejamento` pode ser `null`; `media.exibir` só é `true` com pelo menos 3 registros nos últimos 30 dias.

## Agenda e planejamentos

### `GET /api/agenda?week=AAAA-MM-DD`

Autenticado. Retorna a semana (segunda a domingo) que contém a data informada; sem `week`, usa hoje.

```json
{
  "semana_inicio": "2026-12-01",
  "semana_fim": "2026-12-07",
  "dias": [
    { "data": "2026-12-01", "dia_semana": 1, "planejado": { "hora_dormir": "23:00", "hora_acordar": "07:00" }, "cancelado": false, "excecao": false }
  ],
  "planejamentos": [ { "id": 1, "hora_dormir": "23:00", "hora_acordar": "07:00", "dias": [1,2,3,4,5], "valido_desde": "2026-12-01", "valido_ate": null, "ativo": true } ]
}
```

Uma exceção cancelada aparece com `planejado: null` e `cancelado: true`. Uma exceção com horários aparece com `excecao: true` e o horário substituído.

### `GET /api/plans`

Autenticado. Lista os planejamentos do usuário em `data.items` (sem paginação).

### `POST /api/plans`

```json
{
  "hora_dormir": "23:00",
  "hora_acordar": "07:00",
  "dias": [1, 2, 3, 4, 5],
  "valido_desde": "2026-12-01",
  "valido_ate": null
}
```

- `dias`: inteiros de 1 (segunda) a 7 (domingo), sem duplicatas.
- `valido_desde` vazio usa hoje no fuso do usuário.
- `valido_ate` deve ser `>= valido_desde`.
- Retorna `201` com o planejamento criado.

### `DELETE /api/plans/{id}`

Autenticado. Remove um planejamento do próprio usuário. `404` se não existir/for de outro usuário.

### `PUT /api/exceptions/{date}`

Cria/atualiza a exceção de uma data (`AAAA-MM-DD`).

Cancelar o dia:

```json
{ "cancelar": true }
```

Substituir horários:

```json
{ "cancelar": false, "hora_dormir": "00:30", "hora_acordar": "08:30" }
```

### `DELETE /api/exceptions/{date}`

Remove a exceção da data. `404` se não existir.

## Registros de sono

### `GET /api/records?from=AAAA-MM-DD&to=AAAA-MM-DD&page=1&per_page=20`

Autenticado. Filtra por data local (inclusiva). Sem filtros, usa os últimos 30 dias. `per_page` é limitado a 1–100.

```json
{
  "items": [
    {
      "id": 10,
      "inicio_local": "2026-12-02T23:00:00-03:00",
      "fim_local": "2026-12-03T07:00:00-03:00",
      "inicio_em": "2026-12-03 02:00:00",
      "fim_em": "2026-12-03 10:00:00",
      "duracao_minutos": 480,
      "qualidade": 4,
      "observacao": "Noite tranquila.",
      "criado_em": "2026-12-03 10:05:00"
    }
  ],
  "meta": { "page": 1, "per_page": 20, "total": 1, "total_pages": 1, "from": "2026-11-04", "to": "2026-12-03" }
}
```

### `POST /api/records`

```json
{
  "inicio_em": "2026-12-02T23:00",
  "fim_em": "2026-12-03T07:00",
  "qualidade": 4,
  "observacao": "Noite tranquila."
}
```

- Datas são interpretadas no fuso do usuário (aceita `AAAA-MM-DDTHH:MM` ou `AAAA-MM-DD HH:MM[:SS]`).
- `fim_em` deve ser posterior a `inicio_em`; duração máxima de 24 horas.
- `qualidade` é opcional, inteiro 1–5; `observacao` até 2000 caracteres.
- Retorna `201`.

### `PUT /api/records/{id}`

Mesmo payload de criação. Só o proprietário pode alterar. `404` para registro de outro usuário.

### `DELETE /api/records/{id}`

Só o proprietário. `404` se não existir/for de outro usuário.

## Uploads

### `GET /api/uploads`

Autenticado. Lista os uploads do próprio usuário.

```json
{ "items": [ { "id": 3, "nome_original": "exame.pdf", "mime": "application/pdf", "tamanho": 12345, "download_url": "/api/uploads/3" } ] }
```

### `POST /api/uploads`

Autenticado. `multipart/form-data` com o campo `file`.

- Tipos: `image/jpeg`, `image/png`, `image/webp`, `application/pdf`.
- Tamanho máximo: 5 MB.
- O MIME é validado pelo conteúdo real (`finfo`), não pela extensão.
- Retorna `201` com os metadados; erros: `422` (ausente), `413`/`415` (tamanho/tipo).

### `GET /api/uploads/{id}`

Autenticado. Proprietário ou admin. Responde o binário com `Content-Type` correto e `Content-Disposition: attachment; filename="…"`. Não usa o envelope JSON.

### `DELETE /api/uploads/{id}`

Proprietário ou admin. Remove o registro e o arquivo físico.

## Administração

Todas exigem perfil `admin`; usuário comum recebe `403`.

### `GET /api/admin/stats`

```json
{ "usuarios": 12, "registros": 340, "media_horas": 7.6 }
```

### `GET /api/admin/users?q=termo&page=1`

Busca por nome/e-mail, 20 por página.

```json
{
  "items": [ { "id": 2, "nome": "Maria", "email": "maria@example.com", "perfil": "user", "ativo": true, "criado_em": "2026-12-01 10:00:00" } ],
  "meta": { "page": 1, "per_page": 20, "total": 1, "total_pages": 1, "q": "maria" }
}
```

### `DELETE /api/admin/users/{id}`

Exclui uma conta comum e seus arquivos. Não é possível excluir a própria conta (`422`) nem outro administrador (`404`).

### `GET /api/admin/recommendations`

Lista recomendações em `data.items`.

### `POST /api/admin/recommendations`

```json
{ "titulo": "Mantenha um horário regular", "conteudo": "Deite e acorde…" }
```

Título 2–160, conteúdo 2–5000. Retorna `201`.

### `PUT /api/admin/recommendations/{id}`

Mesmo payload. `404` se não existir.

### `DELETE /api/admin/recommendations/{id}`

Remove a recomendação. `404` se não existir.

## Erros de validação

```json
{
  "success": false,
  "message": "Dados inválidos.",
  "data": {},
  "errors": {
    "email": "Informe um e-mail válido.",
    "password": "A senha deve ter ao menos 10 caracteres."
  }
}
```

O frontend usa `errors` para destacar campos (`UI.showError`) e `message` para o toast/alerta.
