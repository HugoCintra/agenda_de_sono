# Diagrama de classes do backend

```mermaid
classDiagram
    direction LR

    namespace Core {
        class Router {
            +get(path, handler)
            +post(path, handler)
            +put(path, handler)
            +delete(path, handler)
            +dispatch(method, path)
        }
        class Request {
            +method() string
            +path() string
            +input(key) mixed
            +query(key) mixed
            +file(key) array
            +header(name) ?string
        }
        class Response {
            +json(success, message, data, errors, status)
            +success(message, data, status)
            +error(message, errors, status)
            +noContent()
        }
        class Auth {
            +check() bool
            +user() ?array
            +id() ?int
            +isAdmin() bool
            +login(user)
            +logout()
            +requireAuth() array
            +requireAdmin() array
        }
        class Csrf {
            +token() string
            +rotate()
            +validate()
        }
        class Validator {
            +make(data) Validator
            +validate(rules) array
        }
        class Upload {
            +store(file, userId) array
            +send(upload)
            +delete(nomeArquivo, userId)
        }
        class Logger {
            +error(message, context)
            +info(message, context)
        }
        class Database {
            +connection() PDO
        }
    }

    namespace Middleware {
        class AuthMiddleware {
            +handle() array
        }
        class AdminMiddleware {
            +handle() array
        }
        class CsrfMiddleware {
            +handle()
        }
    }

    namespace Controllers {
        class AuthController
        class DashboardController
        class AgendaController
        class RecordController
        class AdminController
        class UploadController
    }

    namespace Services {
        class AuthService
        class DashboardService
        class PlanService
        class RecordService
        class AdminService
        class UploadService
    }

    namespace Repositories {
        class UserRepository
        class PlanRepository
        class ExceptionRepository
        class RecordRepository
        class RecommendationRepository
        class UploadRepository
        class LoginAttemptRepository
        class AdminRepository
    }

    namespace Models {
        class User
        class Plan
        class SleepRecord
        class Recommendation
        class UploadModel
    }

    Router --> Controllers : despacha
    Controllers --> Middleware : usa
    Controllers --> Services : chama
    Controllers --> Response : responde
    Services --> Repositories : consulta
    Services --> Validator : valida
    Services --> Models : retorna
    Repositories --> Database : PDO
    Services --> Upload : arquivos
    Middleware --> Auth : sessão
    Middleware --> Csrf : escrita
    AuthController --> AuthService
    DashboardController --> DashboardService
    AgendaController --> PlanService
    RecordController --> RecordService
    AdminController --> AdminService
    UploadController --> UploadService
    AuthService --> UserRepository
    AuthService --> LoginAttemptRepository
    AuthService --> PlanRepository
    AuthService --> RecordRepository
    AuthService --> UploadRepository
    DashboardService --> PlanRepository
    DashboardService --> ExceptionRepository
    DashboardService --> RecordRepository
    DashboardService --> RecommendationRepository
    PlanService --> PlanRepository
    PlanService --> ExceptionRepository
    RecordService --> RecordRepository
    AdminService --> AdminRepository
    AdminService --> UserRepository
    AdminService --> RecommendationRepository
    AdminService --> UploadRepository
    UploadService --> UploadRepository
```

## Leitura

- Controllers não acessam PDO diretamente.
- Services concentram regras e validações de domínio.
- Repositories são a única camada com SQL.
- Models traduzem linhas do banco em estruturas tipadas e serializáveis.
- `AppException` (omitida) atravessa as camadas e é convertida em JSON pelo handler global.
