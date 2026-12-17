#!/usr/bin/env python3
"""Testes de integração da Agenda de Sono.

Sobe um servidor PHP embutido, executa os testes unitários e uma suíte HTTP
completa e grava o relatório obrigatório em app/doc/testes/.

Uso:
    python3 tests/integration.py
    python3 tests/integration.py --base-url http://127.0.0.1:8099

Variáveis opcionais:
    SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD
"""

from __future__ import annotations

import base64
import json
import os
import socket
import subprocess
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from dataclasses import dataclass, field
from datetime import datetime, timedelta
from email.message import Message
from http.cookiejar import CookieJar
from pathlib import Path
from typing import Any, Callable
from zoneinfo import ZoneInfo

ROOT = Path(__file__).resolve().parent.parent
DOCS_TESTES = ROOT / "app" / "doc" / "testes"
ADMIN_EMAIL = os.environ.get("SEED_ADMIN_EMAIL", "admin@agenda.test")
ADMIN_PASSWORD = os.environ.get("SEED_ADMIN_PASSWORD", "Admin@12345")
TZ = ZoneInfo("America/Sao_Paulo")
WRITE_METHODS = {"POST", "PUT", "PATCH", "DELETE"}

PNG_1X1 = base64.b64decode(
    "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=="
)


class TestFailure(AssertionError):
    def __init__(self, message: str, expected: str = "", obtained: str = ""):
        super().__init__(message)
        self.expected = expected
        self.obtained = obtained


@dataclass
class HttpResponse:
    status: int
    body: bytes
    headers: Message
    final_url: str = ""

    def json(self) -> dict[str, Any]:
        try:
            return json.loads(self.body.decode("utf-8"))
        except (ValueError, UnicodeDecodeError) as error:
            raise TestFailure("Resposta não é JSON válido.", "JSON", self.body[:200].decode("utf-8", "replace")) from error

    def text(self) -> str:
        return self.body.decode("utf-8", "replace")


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):  # noqa: ANN001
        return None


class Client:
    def __init__(self, base_url: str):
        self.base_url = base_url.rstrip("/")
        self.jar = CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
        self.no_redirect_opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(self.jar),
            NoRedirect(),
        )
        self.csrf_token: str | None = None

    def csrf(self) -> str:
        if self.csrf_token:
            return self.csrf_token
        response = self.request("GET", "/api/auth/csrf", csrf=False)
        token = response.json().get("data", {}).get("csrf_token")
        if response.status != 200 or not isinstance(token, str) or len(token) < 32:
            raise TestFailure("Não foi possível obter o token CSRF.", "200 + token", f"{response.status}")
        self.csrf_token = token
        return token

    def request(
        self,
        method: str,
        path: str,
        json_body: Any = None,
        form: dict[str, str] | None = None,
        files: dict[str, tuple[str, bytes, str]] | None = None,
        csrf: bool = True,
        raw_body: bytes | None = None,
        raw_content_type: str | None = None,
        retry_csrf: bool = True,
        allow_redirects: bool = True,
    ) -> HttpResponse:
        headers = {
            "Accept": "application/json",
            "X-Requested-With": "XMLHttpRequest",
            "User-Agent": "AgendaSono-TestRunner/1.0",
        }
        payload: bytes | None = raw_body

        if json_body is not None:
            payload = json.dumps(json_body, ensure_ascii=False).encode("utf-8")
            headers["Content-Type"] = "application/json; charset=utf-8"
        elif form is not None:
            payload = urllib.parse.urlencode(form).encode("utf-8")
            headers["Content-Type"] = "application/x-www-form-urlencoded"
        elif files is not None:
            boundary = f"----AgendaSono{int(time.time() * 1000)}"
            chunks: list[bytes] = []
            for name, (filename, content, content_type) in files.items():
                chunks.append(f"--{boundary}\r\n".encode())
                chunks.append(
                    f'Content-Disposition: form-data; name="{name}"; filename="{filename}"\r\n'.encode()
                )
                chunks.append(f"Content-Type: {content_type}\r\n\r\n".encode())
                chunks.append(content)
                chunks.append(b"\r\n")
            chunks.append(f"--{boundary}--\r\n".encode())
            payload = b"".join(chunks)
            headers["Content-Type"] = f"multipart/form-data; boundary={boundary}"
        elif raw_content_type is not None:
            headers["Content-Type"] = raw_content_type

        if csrf and method.upper() in WRITE_METHODS:
            headers["X-CSRF-Token"] = self.csrf()

        request = urllib.request.Request(
            self.base_url + path,
            data=payload,
            headers=headers,
            method=method.upper(),
        )

        try:
            opener = self.opener if allow_redirects else self.no_redirect_opener
            with opener.open(request, timeout=15) as response:
                status = response.status
                body = response.read()
                response_headers = response.headers
                final_url = response.geturl()
        except urllib.error.HTTPError as error:
            status = error.code
            body = error.read()
            response_headers = error.headers
            final_url = error.geturl()

        result = HttpResponse(status, body, response_headers, final_url)

        if status == 419 and retry_csrf:
            self.csrf_token = None
            return self.request(
                method,
                path,
                json_body=json_body,
                form=form,
                files=files,
                csrf=csrf,
                raw_body=raw_body,
                raw_content_type=raw_content_type,
                retry_csrf=False,
                allow_redirects=allow_redirects,
            )

        if status < 500:
            try:
                parsed = result.json()
                token = parsed.get("data", {}).get("csrf_token") if isinstance(parsed.get("data"), dict) else None
                if isinstance(token, str) and len(token) >= 32:
                    self.csrf_token = token
            except TestFailure:
                pass

        return result

    def get(self, path: str, **kwargs: Any) -> HttpResponse:
        return self.request("GET", path, **kwargs)

    def post(self, path: str, json_body: Any = None, **kwargs: Any) -> HttpResponse:
        return self.request("POST", path, json_body=json_body, **kwargs)

    def put(self, path: str, json_body: Any = None, **kwargs: Any) -> HttpResponse:
        return self.request("PUT", path, json_body=json_body, **kwargs)

    def delete(self, path: str, **kwargs: Any) -> HttpResponse:
        return self.request("DELETE", path, **kwargs)


@dataclass
class CaseResult:
    suite: str
    name: str
    status: str
    message: str = ""
    expected: str = ""
    obtained: str = ""
    steps: str = ""


@dataclass
class Runner:
    cases: list[CaseResult] = field(default_factory=list)

    def check(self, suite: str, name: str, callback: Callable[[], None], steps: str = "") -> None:
        try:
            callback()
            self.cases.append(CaseResult(suite, name, "pass"))
        except TestFailure as failure:
            self.cases.append(
                CaseResult(
                    suite,
                    name,
                    "fail",
                    str(failure),
                    failure.expected,
                    failure.obtained,
                    steps or "Reproduzir pela suíte de integração.",
                )
            )
        except Exception as error:  # noqa: BLE001 - o runner precisa registrar qualquer falha.
            self.cases.append(
                CaseResult(
                    suite,
                    name,
                    "fail",
                    f"{type(error).__name__}: {error}",
                    "Execução sem exceção",
                    type(error).__name__,
                    steps or "Reproduzir pela suíte de integração.",
                )
            )


def expect_status(response: HttpResponse, expected: int, label: str) -> dict[str, Any]:
    if response.status != expected:
        try:
            message = response.json().get("message", "")
        except TestFailure:
            message = response.text()[:160]
        raise TestFailure(
            f"{label}: esperado HTTP {expected}, obtido HTTP {response.status} ({message}).",
            f"HTTP {expected}",
            f"HTTP {response.status}",
        )
    try:
        return response.json()
    except TestFailure:
        return {}


def expect(condition: bool, message: str, expected: str = "condição verdadeira", obtained: str = "falsa") -> None:
    if not condition:
        raise TestFailure(message, expected, obtained)


def free_port() -> int:
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as sock:
        sock.bind(("127.0.0.1", 0))
        return int(sock.getsockname()[1])


def wait_for_server(base_url: str, timeout: float = 8.0) -> bool:
    deadline = time.time() + timeout
    while time.time() < deadline:
        try:
            with urllib.request.urlopen(base_url + "/login", timeout=1) as response:
                if response.status in (200, 302):
                    return True
        except Exception:  # noqa: BLE001
            time.sleep(0.15)
    return False


def run_unit_tests() -> tuple[dict[str, Any] | None, str]:
    try:
        result = subprocess.run(
            ["php", "tests/unit.php", "--json"],
            cwd=ROOT,
            capture_output=True,
            text=True,
            timeout=60,
        )
    except Exception as error:  # noqa: BLE001
        return None, f"Falha ao executar testes unitários: {error}"

    output = (result.stdout or "").strip().splitlines()
    if not output:
        return None, f"Testes unitários sem saída. stderr: {(result.stderr or '').strip()[:300]}"
    try:
        parsed = json.loads(output[-1])
    except ValueError:
        return None, f"Saída inválida dos testes unitários: {output[-1][:300]}"
    return parsed, ""


def build_report(
    runner: Runner,
    unit: dict[str, Any] | None,
    unit_error: str,
    environment: dict[str, str],
    started_at: datetime,
    finished_at: datetime,
    notes: list[str],
) -> str:
    unit_total = int(unit.get("total", 0)) if unit else 0
    unit_passed = int(unit.get("passed", 0)) if unit else 0
    unit_failed = int(unit.get("failed", 0)) if unit else 1
    integration_total = len(runner.cases)
    integration_passed = sum(1 for case in runner.cases if case.status == "pass")
    integration_failed = integration_total - integration_passed
    total = unit_total + integration_total
    passed = unit_passed + integration_passed
    failed = unit_failed + integration_failed
    success_rate = (passed / total * 100) if total else 0.0

    suites: dict[str, list[CaseResult]] = {}
    for case in runner.cases:
        suites.setdefault(case.suite, []).append(case)

    lines: list[str] = []
    lines.append(f"# Relatório de Testes — {started_at.strftime('%Y-%m-%d %H:%M')}")
    lines.append("")
    lines.append("## 1. Identificação")
    lines.append("")
    lines.append(f"- **Data e hora:** {started_at.strftime('%Y-%m-%d %H:%M:%S')} ({started_at.tzname() or 'local'})")
    lines.append(f"- **Ambiente:** local (servidor embutido do PHP)")
    lines.append("- **Versão/commit:** não versionado (diretório de trabalho)")
    lines.append("- **Responsável:** execução automatizada (`tests/integration.py`)")
    lines.append(f"- **Banco de dados utilizado:** `{environment.get('database', 'agenda_sono')}` em `{environment.get('db_host', '127.0.0.1')}`")
    lines.append("")
    lines.append("## 2. Escopo executado")
    lines.append("")
    lines.append("- **Unidade:** Validator, helpers de data/hora, Models, hash de senha e configuração de upload.")
    lines.append("- **Integração HTTP:** autenticação, CSRF, rate limiting, planejamento/agenda, exceções, registros de sono, uploads, administração, paginação, headers e páginas.")
    lines.append("- **Privacidade:** exportação dos dados do titular e exclusão da própria conta com confirmação de senha.")
    lines.append("- **Fora do escopo:** testes de navegador real (responsividade visual), envio de e-mail, recuperação de senha, testes de carga e varredura de acessibilidade automatizada.")
    lines.append("")
    lines.append("## 3. Resumo")
    lines.append("")
    lines.append("| Métrica | Valor |")
    lines.append("|---|---|")
    lines.append(f"| Total | {total} |")
    lines.append(f"| Sucesso | {passed} |")
    lines.append(f"| Falha | {failed} |")
    lines.append("| Ignorado | 0 |")
    lines.append(f"| Taxa de sucesso | {success_rate:.1f}% |")
    lines.append("")
    lines.append("## 4. Resultados por suíte")
    lines.append("")
    lines.append("| Suíte | Casos | Sucesso | Falha | Ignorado | Situação |")
    lines.append("|---|---:|---:|---:|---:|---|")
    lines.append(
        f"| Unitários (PHP) | {unit_total} | {unit_passed} | {unit_failed} | 0 | {'OK' if unit_failed == 0 else 'FALHA'} |"
    )
    for suite_name, cases in suites.items():
        suite_passed = sum(1 for case in cases if case.status == "pass")
        suite_failed = len(cases) - suite_passed
        lines.append(
            f"| {suite_name} | {len(cases)} | {suite_passed} | {suite_failed} | 0 | {'OK' if suite_failed == 0 else 'FALHA'} |"
        )
    lines.append("")
    lines.append("### Casos executados")
    lines.append("")
    if unit:
        for case in unit.get("cases", []):
            status = "PASS" if case.get("status") == "pass" else "FAIL"
            lines.append(f"- [{status}] Unitários (PHP) :: {case.get('suite')} :: {case.get('name')}")
    else:
        lines.append(f"- [FAIL] Unitários (PHP) :: execução :: {unit_error or 'sem resultado'}")
    for case in runner.cases:
        lines.append(f"- [{'PASS' if case.status == 'pass' else 'FAIL'}] {case.suite} :: {case.name}")
    lines.append("")
    lines.append("## 5. Falhas e evidências")
    lines.append("")
    failures: list[str] = []
    if unit_failed:
        failures.append(f"- **Testes unitários:** {unit_error or 'consulte o JSON de saída de tests/unit.php.'}")
    for case in runner.cases:
        if case.status == "fail":
            failures.append(
                "\n".join(
                    [
                        f"### {case.suite} :: {case.name}",
                        f"- **Esperado:** {case.expected or 'ver mensagem'}",
                        f"- **Obtido:** {case.obtained or case.message}",
                        f"- **Passos para reproduzir:** {case.steps}",
                        f"- **Mensagem:** {case.message}",
                    ]
                )
            )
    lines.extend(failures if failures else ["Nenhuma falha registrada."])
    lines.append("")
    lines.append("## 6. Cobertura")
    lines.append("")
    lines.append("- **Cobertura de linhas:** não medida (sem ferramenta de coverage instalada).")
    lines.append("- **Cobertura de branches:** não medida.")
    lines.append("- **Ferramenta utilizada:** runner próprio (`tests/unit.php` e `tests/integration.py`).")
    lines.append("")
    lines.append("## 7. Checklist de segurança validado")
    lines.append("")

    def has_pass(suite_fragment: str) -> bool:
        return any(case.status == "pass" and suite_fragment in case.name for case in runner.cases)

    checks = [
        ("CSRF", has_pass("CSRF ausente")),
        ("Autenticação e autorização", has_pass("rotas protegidas sem sessão") and has_pass("usuário comum recebe 403")),
        ("IDOR", has_pass("escopo por usuário") and has_pass("outro usuário")),
        ("Rate limiting", has_pass("rate limit")),
        ("Uploads", has_pass("upload PNG") and has_pass("arquivo inválido")),
        ("Headers de segurança", has_pass("headers")),
        ("Exposição de erros", has_pass("JSON inválido") and has_pass("rota 404")),
        ("LGPD (exportação/exclusão)", has_pass("exportar dados") and has_pass("exclusão da própria conta")),
    ]
    for label, ok in checks:
        lines.append(f"- [{'x' if ok else ' '}] {label}")
    lines.append("")
    lines.append("## 8. Riscos e pendências")
    lines.append("")
    lines.append("- **Ambiente:** PHP 8.1.2; a especificação pede PHP 8.2+. Os recursos usados são compatíveis, mas o ambiente de produção deve ser 8.2+.")
    lines.append("- **mbstring ausente:** helpers `str_len()` e `str_lower()` têm fallback; em produção recomenda-se instalar a extensão.")
    lines.append("- **GD ausente:** imagens não são reencodadas; a validação usa MIME real via `finfo`.")
    lines.append("- **LGPD:** exportação e exclusão da própria conta estão implementadas; o consentimento explícito ainda não é registrado em coluna própria (apenas ciência na interface).")
    lines.append("- **Limpeza de tentativas de login:** registros antigos são removidos em logins bem-sucedidos; pode ser necessário um job periódico.")
    lines.append("- **Testes de navegador:** responsividade e acessibilidade foram verificadas apenas por inspeção de código e layout responsivo do Bootstrap.")
    for note in notes:
        lines.append(f"- {note}")
    lines.append("")
    lines.append("## 9. Conclusão")
    lines.append("")
    status = "Aprovado" if failed == 0 and unit_failed == 0 else "Reprovado"
    if status == "Aprovado":
        status = "Aprovado com ressalvas"
    lines.append(f"- **Situação:** {status}")
    if status == "Aprovado com ressalvas":
        lines.append("- **Justificativa:** todos os casos executados passaram; as ressalvas são ambientais e de escopo (PHP 8.1.2, ausência de mbstring/GD, consentimento sem tabela versionada e testes de navegador não automatizados).")
        lines.append("- **Próximos passos:** subir PHP 8.2+ com mbstring/GD, automatizar testes de navegador/acessibilidade e, se necessário, versionar consentimentos em tabela própria.")
    else:
        lines.append("- **Justificativa:** houve falhas nos testes; consulte a seção 5.")
        lines.append("- **Próximos passos:** corrigir as falhas, repetir a suíte e gerar novo relatório.")
    lines.append("")
    lines.append(f"**Execução:** {started_at.strftime('%Y-%m-%d %H:%M:%S')} até {finished_at.strftime('%H:%M:%S')}.")
    lines.append("")
    lines.append("> Relatório gerado automaticamente. Não contém senhas, tokens, cookies ou dados sensíveis.")
    lines.append("")
    return "\n".join(lines)


def main() -> int:
    started_at = datetime.now().astimezone()
    notes: list[str] = []
    server: subprocess.Popen[bytes] | None = None
    base_url = ""

    args = sys.argv[1:]
    if "--base-url" in args:
        base_url = args[args.index("--base-url") + 1]
    else:
        port = free_port()
        base_url = f"http://127.0.0.1:{port}"
        server = subprocess.Popen(
            ["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/router.php"],
            cwd=ROOT,
            stdout=subprocess.DEVNULL,
            stderr=subprocess.DEVNULL,
        )
        if not wait_for_server(base_url):
            notes.append("Não foi possível iniciar o servidor embutido do PHP.")

    unit, unit_error = run_unit_tests()
    runner = Runner()

    admin = Client(base_url)
    user = Client(base_url)
    anon = Client(base_url)
    rate = Client(base_url)
    ctx: dict[str, Any] = {}

    email = f"teste.{int(time.time())}.{os.getpid()}@agenda.test"
    password = "TesteSeguro123"
    ctx["email"] = email

    # ------------------------------------------------------------------
    # Autenticação
    # ------------------------------------------------------------------
    def auth_csrf() -> None:
        response = anon.get("/api/auth/csrf", csrf=False)
        data = expect_status(response, 200, "CSRF")
        token = data.get("data", {}).get("csrf_token", "")
        expect(isinstance(token, str) and len(token) >= 32, "Token CSRF ausente/curto.", "token com 64 hex", str(token)[:12])

    def auth_anonymous_protected() -> None:
        for path in ["/api/dashboard", "/api/plans", "/api/records", "/api/uploads", "/api/admin/stats"]:
            response = anon.get(path)
            expect_status(response, 401, f"Proteção anônima {path}")

    def auth_register_weak() -> None:
        response = anon.post("/api/auth/register", {
            "nome": "Teste Fraco",
            "email": email + ".fraco",
            "password": "123",
            "fuso_horario": "America/Sao_Paulo",
        })
        data = expect_status(response, 422, "Cadastro com senha fraca")
        expect("password" in data.get("errors", {}), "Erro de senha não retornado.", "errors.password", str(data.get("errors")))

    def auth_register_invalid_email() -> None:
        response = anon.post("/api/auth/register", {
            "nome": "Teste Inválido",
            "email": "invalido",
            "password": password,
            "fuso_horario": "America/Sao_Paulo",
        })
        data = expect_status(response, 422, "Cadastro com e-mail inválido")
        expect("email" in data.get("errors", {}), "Erro de e-mail não retornado.", "errors.email", str(data.get("errors")))

    def auth_register_valid() -> None:
        response = user.post("/api/auth/register", {
            "nome": "Usuária de Teste",
            "email": email,
            "password": password,
            "fuso_horario": "America/Sao_Paulo",
        })
        data = expect_status(response, 201, "Cadastro válido")
        ctx["user_id"] = data["data"]["user"]["id"]
        expect(data["data"]["user"]["perfil"] == "user", "Perfil inicial deveria ser user.")

    def auth_register_duplicate() -> None:
        response = anon.post("/api/auth/register", {
            "nome": "Duplicada",
            "email": email.upper(),
            "password": password,
            "fuso_horario": "America/Sao_Paulo",
        })
        expect_status(response, 409, "E-mail duplicado")

    def auth_login_wrong() -> None:
        response = user.post("/api/auth/login", {"email": email, "password": "SenhaErrada123"})
        expect_status(response, 401, "Login com senha errada")

    def auth_login_user() -> None:
        response = user.post("/api/auth/login", {"email": email, "password": password})
        data = expect_status(response, 200, "Login da usuária")
        expect(data["data"]["user"]["email"] == email, "Usuário logado incorreto.")

    def auth_me_user() -> None:
        response = user.get("/api/auth/me")
        data = expect_status(response, 200, "GET /api/auth/me")
        expect(data["data"]["user"]["id"] == ctx["user_id"], "ID da sessão divergente.")

    def auth_login_admin() -> None:
        response = admin.post("/api/auth/login", {"email": ADMIN_EMAIL, "password": ADMIN_PASSWORD})
        data = expect_status(response, 200, "Login do administrador")
        expect(data["data"]["user"]["perfil"] == "admin", "Conta de seed não é admin.")

    runner.check("Autenticação", "GET /api/auth/csrf", auth_csrf)
    runner.check("Autenticação", "rotas protegidas sem sessão", auth_anonymous_protected)
    runner.check("Autenticação", "cadastro com senha fraca", auth_register_weak)
    runner.check("Autenticação", "cadastro com e-mail inválido", auth_register_invalid_email)
    runner.check("Autenticação", "cadastro válido", auth_register_valid)
    runner.check("Autenticação", "e-mail duplicado", auth_register_duplicate)
    runner.check("Autenticação", "login com senha errada", auth_login_wrong)
    runner.check("Autenticação", "login da usuária", auth_login_user)
    runner.check("Autenticação", "sessão da usuária", auth_me_user)
    runner.check("Autenticação", "login do administrador", auth_login_admin)

    # ------------------------------------------------------------------
    # CSRF, headers, rotas e páginas
    # ------------------------------------------------------------------
    def security_csrf_missing() -> None:
        response = anon.post("/api/auth/login", {"email": email, "password": password}, csrf=False)
        expect_status(response, 419, "CSRF ausente")

    def security_invalid_json() -> None:
        response = anon.request(
            "POST",
            "/api/auth/login",
            raw_body=b"{invalido",
            raw_content_type="application/json",
        )
        data = expect_status(response, 400, "JSON inválido")
        expect("trace" not in json.dumps(data).lower(), "Resposta expõe stack trace.", "sem trace", "trace encontrado")

    def security_404() -> None:
        response = anon.get("/api/rota-inexistente")
        expect_status(response, 404, "Rota inexistente")

    def security_405() -> None:
        response = anon.post("/api/dashboard", {})
        expect_status(response, 405, "Método não permitido")

    def security_headers() -> None:
        response = anon.get("/login")
        expect_status(response, 200, "Página de login")
        expect(response.headers.get("X-Frame-Options") == "DENY", "X-Frame-Options ausente.", "DENY", str(response.headers.get("X-Frame-Options")))
        expect("default-src 'self'" in (response.headers.get("Content-Security-Policy") or ""), "CSP ausente.", "CSP com default-src", str(response.headers.get("Content-Security-Policy")))
        expect(response.headers.get("X-Content-Type-Options") == "nosniff", "X-Content-Type-Options ausente.")

    def security_static_and_views() -> None:
        css = anon.get("/assets/css/app.css")
        expect_status(css, 200, "CSS estático")
        view = anon.get("/views/login.html")
        expect_status(view, 404, "Acesso direto a views bloqueado")

    def security_page_redirects() -> None:
        dashboard = anon.get("/dashboard", csrf=False, allow_redirects=False)
        expect_status(dashboard, 302, "Página protegida sem sessão")
        expect("/login" in (dashboard.headers.get("Location") or ""), "Redirecionamento para login ausente.", "Location /login", str(dashboard.headers.get("Location")))
        login = admin.get("/login", csrf=False, allow_redirects=False)
        expect_status(login, 302, "Login com sessão ativa")
        expect("/dashboard" in (login.headers.get("Location") or ""), "Redirecionamento para dashboard ausente.")

    def security_rate_limit() -> None:
        fake = f"rate.{int(time.time())}@agenda.test"
        last_status = 0
        for _ in range(6):
            response = rate.post("/api/auth/login", {"email": fake, "password": "Errada123456"})
            last_status = response.status
        expect(last_status == 429, "Rate limit não bloqueou após 5 falhas.", "429", str(last_status))

    runner.check("CSRF e segurança", "CSRF ausente em escrita", security_csrf_missing)
    runner.check("CSRF e segurança", "JSON inválido sem stack trace", security_invalid_json)
    runner.check("CSRF e segurança", "rota 404", security_404)
    runner.check("CSRF e segurança", "método 405", security_405)
    runner.check("CSRF e segurança", "headers de segurança", security_headers)
    runner.check("CSRF e segurança", "assets e bloqueio de views", security_static_and_views)
    runner.check("CSRF e segurança", "redirecionamentos de páginas", security_page_redirects)
    runner.check("CSRF e segurança", "rate limit no login", security_rate_limit)

    # ------------------------------------------------------------------
    # Planejamento e agenda
    # ------------------------------------------------------------------
    def plan_today() -> None:
        response = user.get("/api/dashboard")
        data = expect_status(response, 200, "Dashboard para obter data")
        ctx["today"] = data["data"]["hoje"]

    def plan_create() -> None:
        today = datetime.strptime(ctx["today"], "%Y-%m-%d").date()
        ctx["today_date"] = today
        ctx["plan_from"] = (today - timedelta(days=7)).isoformat()
        response = user.post("/api/plans", {
            "hora_dormir": "23:00",
            "hora_acordar": "07:00",
            "dias": [1, 2, 3, 4, 5, 6, 7],
            "valido_desde": ctx["plan_from"],
            "valido_ate": None,
        })
        data = expect_status(response, 201, "Criação de planejamento")
        ctx["plan_id"] = data["data"]["id"]
        expect(data["data"]["hora_dormir"] == "23:00", "Horário de dormir incorreto.")

    def plan_invalid_period() -> None:
        response = user.post("/api/plans", {
            "hora_dormir": "22:00",
            "hora_acordar": "06:00",
            "dias": [1],
            "valido_desde": ctx["today"],
            "valido_ate": "2020-01-01",
        })
        expect_status(response, 422, "Período inválido")

    def plan_list() -> None:
        response = user.get("/api/plans")
        data = expect_status(response, 200, "Listagem de planejamentos")
        ids = [item["id"] for item in data["data"]["items"]]
        expect(ctx["plan_id"] in ids, "Planejamento criado não aparece na listagem.", str(ctx["plan_id"]), str(ids))

    def plan_agenda() -> None:
        response = user.get(f"/api/agenda?week={ctx['today']}")
        data = expect_status(response, 200, "Agenda semanal")
        days = data["data"]["dias"]
        expect(len(days) == 7, "Agenda deveria ter 7 dias.")
        planned = [day for day in days if day["planejado"] is not None]
        expect(len(planned) >= 5, "Planejamento não apareceu na agenda.", ">= 5 dias", str(len(planned)))

    def plan_exception_cancel() -> None:
        date = ctx["today"]
        response = user.put(f"/api/exceptions/{date}", {"cancelar": True})
        expect_status(response, 200, "Exceção de cancelamento")
        agenda = user.get(f"/api/agenda?week={date}")
        day = next(item for item in agenda.json()["data"]["dias"] if item["data"] == date)
        expect(day["cancelado"] is True and day["planejado"] is None, "Cancelamento não refletido na agenda.")

    def plan_exception_delete() -> None:
        date = ctx["today"]
        response = user.delete(f"/api/exceptions/{date}")
        expect_status(response, 200, "Remoção de exceção")
        agenda = user.get(f"/api/agenda?week={date}")
        day = next(item for item in agenda.json()["data"]["dias"] if item["data"] == date)
        expect(day["excecao"] is False, "Exceção não foi removida.")

    def plan_exception_custom() -> None:
        date = ctx["today"]
        response = user.put(f"/api/exceptions/{date}", {
            "cancelar": False,
            "hora_dormir": "00:30",
            "hora_acordar": "08:30",
        })
        expect_status(response, 200, "Exceção com horários")
        agenda = user.get(f"/api/agenda?week={date}")
        day = next(item for item in agenda.json()["data"]["dias"] if item["data"] == date)
        expect(day["excecao"] is True and day["planejado"]["hora_dormir"] == "00:30", "Horário da exceção não aplicado.")
        user.delete(f"/api/exceptions/{date}")

    runner.check("Planejamento e agenda", "obter data de hoje", plan_today)
    runner.check("Planejamento e agenda", "criar planejamento", plan_create)
    runner.check("Planejamento e agenda", "rejeitar período inválido", plan_invalid_period)
    runner.check("Planejamento e agenda", "listar planejamentos", plan_list)
    runner.check("Planejamento e agenda", "agenda semanal", plan_agenda)
    runner.check("Planejamento e agenda", "cancelar dia (exceção)", plan_exception_cancel)
    runner.check("Planejamento e agenda", "remover exceção", plan_exception_delete)
    runner.check("Planejamento e agenda", "exceção com horários", plan_exception_custom)

    # ------------------------------------------------------------------
    # Registros de sono
    # ------------------------------------------------------------------
    def record_create() -> None:
        today = ctx["today_date"]
        start = datetime.combine(today - timedelta(days=1), datetime.min.time()).replace(hour=23, minute=0)
        end = datetime.combine(today, datetime.min.time()).replace(hour=7, minute=0)
        response = user.post("/api/records", {
            "inicio_em": start.strftime("%Y-%m-%dT%H:%M"),
            "fim_em": end.strftime("%Y-%m-%dT%H:%M"),
            "qualidade": 4,
            "observacao": "Noite de teste.",
        })
        data = expect_status(response, 201, "Criação de registro")
        ctx["record_id"] = data["data"]["id"]
        expect(data["data"]["duracao_minutos"] == 480, "Duração deveria ser 480 minutos.", "480", str(data["data"]["duracao_minutos"]))

    def record_list() -> None:
        today = ctx["today_date"]
        response = user.get(f"/api/records?from={(today - timedelta(days=7)).isoformat()}&to={today.isoformat()}")
        data = expect_status(response, 200, "Listagem de registros")
        ids = [item["id"] for item in data["data"]["items"]]
        expect(ctx["record_id"] in ids, "Registro não aparece no histórico.", str(ctx["record_id"]), str(ids))

    def record_update() -> None:
        today = ctx["today_date"]
        start = datetime.combine(today - timedelta(days=1), datetime.min.time()).replace(hour=22, minute=30)
        end = datetime.combine(today, datetime.min.time()).replace(hour=6, minute=30)
        response = user.put(f"/api/records/{ctx['record_id']}", {
            "inicio_em": start.strftime("%Y-%m-%dT%H:%M"),
            "fim_em": end.strftime("%Y-%m-%dT%H:%M"),
            "qualidade": 5,
            "observacao": "Atualizado.",
        })
        data = expect_status(response, 200, "Atualização de registro")
        expect(data["data"]["qualidade"] == 5, "Qualidade não foi atualizada.")

    def record_too_long() -> None:
        today = ctx["today_date"]
        start = datetime.combine(today, datetime.min.time()).replace(hour=8, minute=0)
        end = start + timedelta(hours=25)
        response = user.post("/api/records", {
            "inicio_em": start.strftime("%Y-%m-%dT%H:%M"),
            "fim_em": end.strftime("%Y-%m-%dT%H:%M"),
        })
        expect_status(response, 422, "Duração acima de 24 horas")

    def record_admin_scope() -> None:
        response = admin.get("/api/records")
        data = expect_status(response, 200, "Registros do admin")
        ids = [item["id"] for item in data["data"]["items"]]
        expect(ctx["record_id"] not in ids, "Admin enxergou registro de outro usuário (IDOR).", "lista sem o registro", str(ids))
        delete = admin.delete(f"/api/records/{ctx['record_id']}")
        expect_status(delete, 404, "Admin excluindo registro de outro usuário")

    runner.check("Registros de sono", "criar registro", record_create)
    runner.check("Registros de sono", "listar histórico", record_list)
    runner.check("Registros de sono", "atualizar registro", record_update)
    runner.check("Registros de sono", "rejeitar duração > 24h", record_too_long)
    runner.check("Registros de sono", "escopo por usuário (admin)", record_admin_scope)

    # ------------------------------------------------------------------
    # Uploads
    # ------------------------------------------------------------------
    def upload_valid() -> None:
        response = user.request(
            "POST",
            "/api/uploads",
            files={"file": ("noite.png", PNG_1X1, "image/png")},
        )
        data = expect_status(response, 201, "Upload PNG")
        ctx["upload_id"] = data["data"]["id"]
        expect(data["data"]["mime"] == "image/png", "MIME do upload incorreto.")

    def upload_download() -> None:
        response = user.get(f"/api/uploads/{ctx['upload_id']}")
        expect_status(response, 200, "Download do upload")
        expect(response.body == PNG_1X1, "Conteúdo baixado difere do enviado.")
        expect("attachment" in (response.headers.get("Content-Disposition") or ""), "Content-Disposition deveria ser attachment.")

    def upload_other_user() -> None:
        other = Client(base_url)
        other_email = f"outro.{int(time.time())}.{os.getpid()}@agenda.test"
        registered = other.post("/api/auth/register", {
            "nome": "Outra Pessoa",
            "email": other_email,
            "password": password,
            "fuso_horario": "America/Sao_Paulo",
        })
        data = expect_status(registered, 201, "Cadastro do segundo usuário")
        ctx["other_user_id"] = data["data"]["user"]["id"]
        ctx["other_email"] = other_email
        ctx["other_client"] = other
        expect_status(other.post("/api/auth/login", {"email": other_email, "password": password}), 200, "Login do segundo usuário")
        response = other.get(f"/api/uploads/{ctx['upload_id']}")
        expect_status(response, 403, "Outro usuário comum baixando upload")

    def upload_invalid() -> None:
        response = user.request(
            "POST",
            "/api/uploads",
            files={"file": ("script.txt", b"<script>alert(1)</script>", "text/plain")},
        )
        expect_status(response, 415, "Upload de tipo inválido")

    def upload_delete() -> None:
        response = user.delete(f"/api/uploads/{ctx['upload_id']}")
        expect_status(response, 200, "Exclusão de upload")
        after = user.get(f"/api/uploads/{ctx['upload_id']}")
        expect_status(after, 404, "Upload excluído não deve existir")

    runner.check("Uploads", "upload PNG válido", upload_valid)
    runner.check("Uploads", "download autenticado", upload_download)
    runner.check("Uploads", "outro usuário não baixa", upload_other_user)
    runner.check("Uploads", "arquivo inválido rejeitado", upload_invalid)
    runner.check("Uploads", "exclusão de upload", upload_delete)

    # ------------------------------------------------------------------
    # Privacidade e LGPD
    # ------------------------------------------------------------------
    def lgpd_export() -> None:
        response = user.get("/api/auth/export")
        data = expect_status(response, 200, "Exportação de dados")
        export = data["data"]
        expect(export["usuario"]["email"] == email, "Exportação com usuário incorreto.")
        expect(len(export["planejamentos"]) >= 1, "Exportação sem planejamentos.", ">= 1", str(len(export["planejamentos"])))
        expect(len(export["registros_sono"]) >= 1, "Exportação sem registros.", ">= 1", str(len(export["registros_sono"])))

    def lgpd_delete_wrong_password() -> None:
        other = ctx.get("other_client")
        expect(other is not None, "Segundo usuário não foi criado na suíte de uploads.")
        response = other.delete("/api/auth/account", json_body={"password": "SenhaErrada123"})
        expect_status(response, 422, "Exclusão de conta com senha errada")

    def lgpd_delete_account() -> None:
        other = ctx.get("other_client")
        expect(other is not None, "Segundo usuário não foi criado na suíte de uploads.")
        response = other.delete("/api/auth/account", json_body={"password": password})
        expect_status(response, 200, "Exclusão da própria conta")
        expect_status(other.get("/api/auth/me"), 401, "Sessão após exclusão da conta")
        query = urllib.parse.urlencode({"q": ctx.get("other_email", "")})
        search = admin.get(f"/api/admin/users?{query}")
        data = expect_status(search, 200, "Busca após exclusão LGPD")
        expect(data["data"]["meta"]["total"] == 0, "Conta excluída ainda aparece.", "0", str(data["data"]["meta"]["total"]))
        ctx.pop("other_user_id", None)

    runner.check("Privacidade (LGPD)", "exportar dados do titular", lgpd_export)
    runner.check("Privacidade (LGPD)", "exclusão com senha errada", lgpd_delete_wrong_password)
    runner.check("Privacidade (LGPD)", "exclusão da própria conta", lgpd_delete_account)

    # ------------------------------------------------------------------
    # Administração
    # ------------------------------------------------------------------
    def admin_stats() -> None:
        response = admin.get("/api/admin/stats")
        data = expect_status(response, 200, "Estatísticas administrativas")
        expect(data["data"]["usuarios"] >= 1, "Total de usuários deveria ser >= 1.")

    def admin_users_search() -> None:
        query = urllib.parse.urlencode({"q": email})
        response = admin.get(f"/api/admin/users?{query}")
        data = expect_status(response, 200, "Busca de usuários")
        ids = [item["id"] for item in data["data"]["items"]]
        expect(ctx["user_id"] in ids, "Usuária de teste não encontrada na busca.", str(ctx["user_id"]), str(ids))

    def admin_recommendation_crud() -> None:
        created = admin.post("/api/admin/recommendations", {
            "titulo": "Recomendação de teste",
            "conteudo": "Conteúdo temporário.",
        })
        data = expect_status(created, 201, "Criação de recomendação")
        ctx["recommendation_id"] = data["data"]["id"]
        updated = admin.put(f"/api/admin/recommendations/{ctx['recommendation_id']}", {
            "titulo": "Recomendação atualizada",
            "conteudo": "Conteúdo atualizado.",
        })
        expect_status(updated, 200, "Atualização de recomendação")
        deleted = admin.delete(f"/api/admin/recommendations/{ctx['recommendation_id']}")
        expect_status(deleted, 200, "Exclusão de recomendação")
        ctx.pop("recommendation_id", None)

    def admin_common_forbidden() -> None:
        response = user.get("/api/admin/stats")
        expect_status(response, 403, "Usuário comum no painel admin")

    def admin_delete_self() -> None:
        response = admin.delete(f"/api/admin/users/{admin_id}")
        expect_status(response, 422, "Admin excluindo a própria conta")

    def admin_delete_user() -> None:
        response = admin.delete(f"/api/admin/users/{ctx['user_id']}")
        expect_status(response, 200, "Exclusão da usuária de teste")
        query = urllib.parse.urlencode({"q": email})
        search = admin.get(f"/api/admin/users?{query}")
        data = expect_status(search, 200, "Busca após exclusão")
        expect(data["data"]["meta"]["total"] == 0, "Usuária ainda aparece após exclusão.", "0", str(data["data"]["meta"]["total"]))
        ctx.pop("user_id", None)

    def admin_deleted_user_session() -> None:
        response = user.get("/api/auth/me")
        expect_status(response, 401, "Sessão de usuário excluído")

    admin_id = 1
    try:
        me = admin.get("/api/auth/me")
        admin_id = int(me.json()["data"]["user"]["id"])
    except Exception:  # noqa: BLE001
        notes.append("Não foi possível obter o ID do admin para o teste de autoexclusão.")

    runner.check("Administração", "estatísticas", admin_stats)
    runner.check("Administração", "busca de usuários", admin_users_search)
    runner.check("Administração", "CRUD de recomendações", admin_recommendation_crud)
    runner.check("Administração", "usuário comum recebe 403", admin_common_forbidden)
    runner.check("Administração", "admin não exclui a si mesmo", admin_delete_self)
    runner.check("Administração", "excluir usuária de teste", admin_delete_user)
    runner.check("Administração", "sessão do usuário excluído", admin_deleted_user_session)

    # ------------------------------------------------------------------
    # Limpeza defensiva
    # ------------------------------------------------------------------
    if ctx.get("user_id"):
        admin.delete(f"/api/admin/users/{ctx['user_id']}")
    if ctx.get("other_user_id"):
        admin.delete(f"/api/admin/users/{ctx['other_user_id']}")
    if ctx.get("recommendation_id"):
        admin.delete(f"/api/admin/recommendations/{ctx['recommendation_id']}")
    if ctx.get("upload_id"):
        user.delete(f"/api/uploads/{ctx['upload_id']}")

    finished_at = datetime.now().astimezone()

    environment = {
        "database": os.environ.get("DB_NAME", "agenda_sono"),
        "db_host": os.environ.get("DB_HOST", "127.0.0.1"),
        "php": subprocess.run(["php", "-r", "echo PHP_VERSION;"], capture_output=True, text=True).stdout.strip(),
        "base_url": base_url,
    }

    report = build_report(runner, unit, unit_error, environment, started_at, finished_at, notes)
    DOCS_TESTES.mkdir(parents=True, exist_ok=True)
    base_name = f"relatorio-{finished_at.strftime('%Y-%m-%d-%H%M')}.md"
    target = DOCS_TESTES / base_name
    suffix = 1
    while target.exists():
        target = DOCS_TESTES / f"relatorio-{finished_at.strftime('%Y-%m-%d-%H%M')}-{suffix}.md"
        suffix += 1
    target.write_text(report, encoding="utf-8")

    if server is not None:
        server.terminate()
        try:
            server.wait(timeout=5)
        except subprocess.TimeoutExpired:
            server.kill()

    total = (int(unit.get("total", 0)) if unit else 0) + len(runner.cases)
    passed = (int(unit.get("passed", 0)) if unit else 0) + sum(1 for case in runner.cases if case.status == "pass")
    failed = total - passed

    print(f"Relatório: {target}")
    print(f"Total: {total} | Sucesso: {passed} | Falha: {failed}")
    if failed:
        for case in runner.cases:
            if case.status == "fail":
                print(f"- FALHA: {case.suite} :: {case.name} — {case.message}")
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
