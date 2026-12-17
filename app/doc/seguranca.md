# Segurança

Este documento descreve as decisões e onde cada controle está implementado. A referência é o checklist obrigatório da especificação (`SKILL.md`, seção 8).

## 1. Checklist

| Controle | Situação | Implementação |
|---|---|---|
| Prepared statements em todas as consultas | ✅ | `app/repositories/*` usa `PDO::prepare()`/`execute()`; `emulate prepares` desligado em `app/core/Database.php`. |
| `password_hash()` / `password_verify()` | ✅ | `AuthService::register/login/changePassword/deleteAccount`. |
| `session_regenerate_id(true)` no login e logout | ✅ | `Auth::login()` e `Auth::logout()`. |
| Cookies `HttpOnly`, `Secure` em HTTPS, `SameSite` | ✅ | `bootstrap.php` (`session_set_cookie_params`). `Secure` é automático quando HTTPS é detectado. |
| CSRF em métodos de escrita | ✅ | `CsrfMiddleware` + `Csrf::validate()`; header `X-CSRF-Token`. |
| Rate limiting no login (5/15 min) | ✅ | `AuthService::login()` + `tentativas_login`; resposta `429` com `Retry-After`. |
| Bloqueio temporário após excesso | ✅ | Janela deslizante de 15 minutos por e-mail+IP. |
| Escopo por `usuario_id` | ✅ | Todos os Repositories pessoais recebem o ID da sessão. |
| Validação e limite de tamanho | ✅ | `Validator` + regras `max` em Services. |
| Escape de saída no frontend | ✅ | `UI.escape()` e uso predominante de `textContent`/atributos seguros. |
| Headers de segurança | ✅ | `bootstrap.php`: CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`; HSTS quando HTTPS. |
| `.htaccess` bloqueando `app/`, dotfiles, listagem e uploads | ✅ | `.htaccess` raiz, `public/.htaccess` e `app/uploads/.htaccess`. |
| Erros genéricos para o cliente | ✅ | `bootstrap.php` registra detalhes no log e responde 500 genérico. |
| HTTPS obrigatório em produção | ⚠️ | Fora do código; deve ser configurado no proxy/Apache. HSTS é enviado quando HTTPS é detectado. |
| Credenciais fora do código | ✅ | `app/etc/config.php` + `.env`; padrão de desenvolvimento é explícito. |
| LGPD: consentimento, exportação e exclusão | ✅ | Aviso de consentimento no cadastro; `GET /api/auth/export`; `DELETE /api/auth/account`. |

## 2. Autenticação e sessão

- Nome do cookie: `agenda_sono_session` (configurável).
- `HttpOnly` sempre; `SameSite=Lax`; `Secure` quando a requisição é HTTPS (inclui `X-Forwarded-Proto`).
- Login bem-sucedido regenera o ID da sessão e rotaciona o CSRF.
- Logout limpa a sessão, expira o cookie e regenera o ID.
- A cada requisição, `bootstrap.php` recarrega o usuário do banco. Conta removida ou inativada perde a sessão imediatamente.
- Senhas têm mínimo de 10 caracteres. A senha nunca é registrada em log ou auditoria.

## 3. CSRF

- Token de 32 bytes aleatórios em hexadecimal, guardado na sessão.
- Obrigatório em `POST`, `PUT` e `DELETE`.
- Aceito no header `X-CSRF-Token` (preferencial) ou no corpo `_csrf`.
- Comparação com `hash_equals()`.
- `419` é devolvido quando ausente/inválido. O cliente `api.js` renova o token e repete a requisição uma vez.

## 4. Autorização e IDOR

- `AuthMiddleware` exige sessão para todas as rotas pessoais.
- `AdminMiddleware` exige `perfil = admin`.
- O ID do usuário vem **sempre** da sessão; nunca do payload.
- Consultas de planos, exceções, registros e uploads incluem `usuario_id`.
- Registro de outro usuário responde `404` (não revela existência).
- Upload pode ser baixado pelo proprietário ou por admin, conforme a especificação. Outro usuário comum recebe `403`.
- Exclusão de usuário pelo admin só atinge contas `user`; a própria conta e outros admins são protegidos.

## 5. Rate limiting

- Chave: e-mail normalizado + IP.
- Limite: 5 falhas em 15 minutos (configurável em `security.login_max_attempts` e `login_window_minutes`).
- Ao atingir o limite, o login responde `429` antes mesmo de verificar a senha.
- Login bem-sucedido limpa as falhas daquela chave e remove registros com mais de 7 dias.
- O IP considerado é `REMOTE_ADDR`. Atrás de proxy confiável, configure o proxy para reescrever o IP ou adapte `client_ip()` com cautela (não confie cegamente em `X-Forwarded-For`).

## 6. Uploads

- Pasta `app/uploads/{usuario_id}/` fora do webroot.
- Nome aleatório (`bin2hex(random_bytes())` + extensão derivada do MIME).
- Validação de tamanho (5 MB) e MIME real via `finfo`.
- Tipos permitidos: JPEG, PNG, WEBP e PDF.
- Metadados no banco; arquivo físico removido junto com o registro/usuário.
- Download autenticado com `Content-Disposition: attachment` e `X-Content-Type-Options: nosniff`.
- `.htaccess` da pasta nega acesso direto (defesa em profundidade).
- O ambiente atual não possui GD; por isso não há re-encode de imagens. Se GD/Imagick estiver disponível em produção, re-encodar é recomendado.

## 7. Headers e CSP

Aplicados em `app/core/bootstrap.php`:

```
Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline';
  img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none';
  base-uri 'self'; form-action 'self'
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: no-referrer
Permissions-Policy: camera=(), microphone=(), geolocation=()
Strict-Transport-Security: max-age=31536000; includeSubDomains   # somente HTTPS
```

O `'unsafe-inline'` em `style-src` é necessário porque o Bootstrap e a página usam estilos inline pontuais. Não há scripts inline: todo JS é carregado de `/assets/js/`.

## 8. Erros, logs e auditoria

- `AppException` define status, mensagem e erros por campo.
- Exceções inesperadas: detalhes em `app/etc/logs/app-AAAA-MM-DD.log`; cliente recebe 500 genérico.
- O log não recebe senhas, tokens CSRF, cookies nem conteúdo de upload.
- A tabela `logs_auditoria` registra: cadastro, login, logout, troca de senha, exclusão de conta, CRUD de planos/exceções/registros, uploads e ações administrativas.

## 9. LGPD

- **Consentimento:** o cadastro exibe aviso expresso de tratamento dos dados para as finalidades do sistema. O aceite é manifestado ao criar a conta.
- **Exportação:** `GET /api/auth/export` devolve usuário, planejamentos, registros e metadados de uploads em JSON. A página Perfil baixa o arquivo.
- **Exclusão:** `DELETE /api/auth/account` exige a senha atual, remove arquivos e dados pessoais (cascata) e encerra a sessão.
- **Minimização:** só são coletados nome, e-mail, fuso, planejamentos, registros e arquivos enviados voluntariamente.
- **Transparência:** a página Perfil concentra exportação e exclusão.

> O consentimento não é versionado em tabela própria nesta versão. Se o sistema evoluir para múltiplas finalidades ou bases legais, registre versão do termo, data/hora e IP em uma tabela de consentimentos.

## 10. Implantação segura

1. Sirva somente por HTTPS e redirecione HTTP → HTTPS no Apache/proxy.
2. Troque a senha do admin e use um usuário MySQL dedicado, com privilégios mínimos.
3. Mantenha `APP_DEBUG=0` e `APP_ENV=production`.
4. Garanta que `app/` e `database/` não sejam alcançáveis pelo document root (use `public/` como root ou o `.htaccess` raiz).
5. Restrinja permissões de `app/etc/` e `app/uploads/` ao usuário do PHP.
6. Faça backups criptografados e teste a restauração.
7. Monitore `app/etc/logs/` e falhas de login.
8. Atualize PHP, MySQL/MariaDB e dependências locais (jQuery/Bootstrap) periodicamente.

## 11. Riscos residuais

- Sem MFA.
- Sem recuperação de senha por e-mail.
- Sem bloqueio permanente de conta (apenas janela de rate limit).
- Ausência de `mbstring` no ambiente atual: há fallback, mas instalar a extensão é recomendado.
- Sem re-encode de imagens por ausência de GD.
- Testes de segurança automatizados cobrem os fluxos principais, não substituem pentest.
