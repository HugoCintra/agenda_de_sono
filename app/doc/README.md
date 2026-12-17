# Agenda de Sono

Sistema web para planejar horários de sono, registrar as noites dormidas e acompanhar a qualidade do descanso. O projeto é um monólito PHP orientado a objetos com API JSON e frontend estático (HTML, CSS, JavaScript, jQuery e Bootstrap 5).

## Visão geral

- **Backend:** PHP 8.1+ sem framework, PDO/MySQL, camadas Controller → Service → Repository → Model.
- **Frontend:** páginas HTML estáticas consumindo a API em `/api` com `fetch` encapsulado em `public/assets/js/api.js`.
- **Autenticação:** sessão PHP em cookie `HttpOnly` + `SameSite=Lax`, com token CSRF em todas as escritas.
- **Banco:** MySQL/MariaDB, schema versionado em `database/migrations/`.
- **Privacidade:** exportação dos dados do titular e exclusão da própria conta.

## Requisitos

- PHP 8.1 ou superior (recomendado 8.2+) com `pdo_mysql`, `json`, `session`, `fileinfo`.
- MySQL 8 ou MariaDB 10.6+.
- Apache com `mod_rewrite` (produção) ou o servidor embutido do PHP (desenvolvimento).
- Python 3.10+ apenas para executar a suíte de integração automatizada.

## Instalação rápida

```bash
cd /var/www/html/agenda_de_sono
cp app/etc/.env.example app/etc/.env   # ajuste se necessário
php database/migrate.php
php database/seed.php
php -S 127.0.0.1:8099 -t public public/router.php
```

Acesse `http://127.0.0.1:8099/login`.

Credenciais de desenvolvimento criadas pelo seed:

| Perfil | E-mail | Senha |
|---|---|---|
| Administrador | `admin@agenda.test` | `Admin@12345` |

> Troque a senha do admin e as credenciais de banco antes de qualquer implantação real.

## Configuração

As configurações ficam em `app/etc/config.php` e podem ser sobrescritas por variáveis de ambiente ou por `app/etc/.env`.

| Variável | Padrão | Descrição |
|---|---|---|
| `APP_ENV` | `development` | Ambiente da aplicação. |
| `APP_DEBUG` | `0` | Nunca habilite em produção. |
| `DB_HOST` | `127.0.0.1` | Host do MySQL. |
| `DB_NAME` | `agenda_sono` | Nome do banco. |
| `DB_USER` | `root` | Usuário do banco. |
| `DB_PASS` | `senha` | Senha do banco (apenas desenvolvimento). |
| `SESSION_NAME` | `agenda_sono_session` | Nome do cookie de sessão. |
| `CORS_ORIGIN` | vazio | Origem permitida quando o frontend é servido de outro domínio. |

## Estrutura

```
app/
  controllers/    # entrada HTTP, validação de sessão/CSRF e resposta JSON
  services/       # regras de negócio
  repositories/   # SQL com prepared statements
  models/         # representação tipada dos dados
  middleware/     # autenticação, autorização e CSRF
  core/           # bootstrap, router, request/response, validação, upload, etc.
  routes/         # contrato de rotas /api
  doc/            # documentação e diagramas
  etc/            # configuração, .env e logs
  uploads/        # arquivos privados (fora do webroot)
database/
  migrations/     # schema versionado
  migrate.php     # executor de migrations (CLI)
  seed.php        # dados iniciais (CLI)
public/
  index.php       # front controller (API + páginas)
  router.php      # roteador do servidor embutido
  views/          # HTML das páginas
  assets/         # CSS, JS, jQuery e Bootstrap locais
tests/
  unit.php        # testes unitários leves
  integration.py  # testes HTTP + geração do relatório
```

## Documentação

- [Arquitetura](arquitetura.md)
- [API](api.md)
- [Banco de dados](banco.md)
- [Segurança](seguranca.md)
- [Frontend](frontend.md)
- [Deploy](deploy.md)
- [Testes](testes.md)
- [Diagramas](diagram/)

## Testes

```bash
php tests/unit.php
python3 tests/integration.py
```

A suíte de integração sobe um servidor embutido em porta livre, executa os testes HTTP e grava um relatório em `app/doc/testes/relatorio-AAAA-MM-DD-HHmm.md`.

## Licença e uso

Projeto acadêmico/didático. Os dados de sono são pessoais: trate o ambiente, os backups e os logs com o mesmo cuidado dedicado a dados de saúde.
