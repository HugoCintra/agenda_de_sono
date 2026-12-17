# Deploy

## 1. Requisitos do servidor

- PHP 8.1+ (recomendado 8.2+) com extensões: `pdo_mysql`, `json`, `session`, `fileinfo`, `openssl`.
- MySQL 8+ ou MariaDB 10.6+.
- Apache 2.4 com `mod_rewrite` e, preferencialmente, `mod_headers`.
- HTTPS válido (Let's Encrypt ou certificado corporativo).
- `upload_max_filesize` e `post_max_size` iguais ou maiores que 6 MB (o limite da aplicação é 5 MB).

Extensões opcionais recomendadas: `mbstring` (contagem/caixa de texto Unicode) e `gd`/`imagick` (re-encode de imagens).

## 2. Layout de implantação

Duas opções seguras:

### Opção A (recomendada): document root em `public/`

```
/var/www/agenda_de_sono/
├── app/            # fora do document root
├── database/       # fora do document root
├── public/         # DocumentRoot
└── tests/
```

O Apache enxerga apenas `public/`. `app/` e `database/` ficam inacessíveis por HTTP.

### Opção B: document root na raiz do projeto

O `.htaccess` raiz bloqueia `app/`, `database/` e `tests/`, nega dotfiles e reescreve o restante para `public/`. Funciona, mas a Opção A reduz a superfície de erro.

## 3. Apache (Opção A)

```apache
<VirtualHost *:443>
    ServerName agenda.exemplo.com
    DocumentRoot /var/www/agenda_de_sono/public

    SSLEngine on
    SSLCertificateFile      /etc/letsencrypt/live/agenda.exemplo.com/fullchain.pem
    SSLCertificateKeyFile   /etc/letsencrypt/live/agenda.exemplo.com/privkey.pem

    <Directory /var/www/agenda_de_sono/public>
        Options -Indexes
        AllowOverride All
        Require all granted
    </Directory>

    # Defesa em profundidade: nega acesso a pastas internas caso o DocumentRoot mude.
    <DirectoryMatch "/var/www/agenda_de_sono/(app|database|tests)">
        Require all denied
    </DirectoryMatch>

    ErrorLog  ${APACHE_LOG_DIR}/agenda-error.log
    CustomLog ${APACHE_LOG_DIR}/agenda-access.log combined
</VirtualHost>

<VirtualHost *:80>
    ServerName agenda.exemplo.com
    Redirect permanent / https://agenda.exemplo.com/
</VirtualHost>
```

Habilite os módulos:

```bash
sudo a2enmod rewrite headers ssl
sudo systemctl reload apache2
```

O `public/.htaccess` já:

- bloqueia `/views/*`;
- serve arquivos existentes (CSS/JS/vendor);
- encaminha o restante para `index.php`;
- nega dotfiles;
- adiciona headers básicos (os principais também são enviados pelo PHP).

## 4. Permissões

```bash
sudo chown -R www-data:www-data /var/www/agenda_de_sono/app/uploads
sudo chown -R www-data:www-data /var/www/agenda_de_sono/app/etc/logs
sudo find /var/www/agenda_de_sono/app/uploads -type d -exec chmod 750 {} \;
sudo find /var/www/agenda_de_sono/app/uploads -type f -exec chmod 640 {} \;
sudo chmod 640 /var/www/agenda_de_sono/app/etc/.env
```

- `app/uploads/` precisa ser gravável pelo usuário do PHP.
- `app/etc/logs/` precisa ser gravável.
- Código (`app/`, `public/`, `database/`) deve ser somente leitura para o servidor web.
- Nunca deixe `.env`, logs ou uploads com permissão `777`.

## 5. Configuração de produção

Crie `app/etc/.env` (não versione):

```dotenv
APP_NAME="Agenda de Sono"
APP_ENV=production
APP_DEBUG=0

DB_HOST=127.0.0.1
DB_NAME=agenda_sono
DB_USER=agenda_app
DB_PASS=uma-senha-longa-e-unica

SESSION_NAME=agenda_sono_session
CORS_ORIGIN=
```

Checklist:

- [ ] `APP_DEBUG=0` e `APP_ENV=production`.
- [ ] Usuário MySQL dedicado, sem `GRANT ALL` e sem acesso remoto.
- [ ] Senha do admin trocada após o primeiro login.
- [ ] `SESSION_NAME` exclusivo do domínio.
- [ ] `CORS_ORIGIN` vazio para same-origin.
- [ ] HTTPS obrigatório e HSTS ativo.
- [ ] Backups automáticos do banco e de `app/uploads/`.

## 6. Banco de dados

```bash
cd /var/www/agenda_de_sono
php database/migrate.php
php database/seed.php   # apenas na primeira instalação
```

- Execute como o usuário do deploy, não como `root` do sistema.
- Migrations nunca são executadas pelo navegador.
- Em produção, rode migrations em janela de manutenção e com backup recente.
- O seed é idempotente para admin e recomendações, mas não deve ser usado para recriar dados em produção sem revisão.

### Backup

```bash
mysqldump --single-transaction --routines --triggers \
  -h 127.0.0.1 -u agenda_app -p agenda_sono \
  | gzip > /backups/agenda_sono-$(date +%F-%H%M).sql.gz

tar -czf /backups/agenda_uploads-$(date +%F).tar.gz -C /var/www/agenda_de_sono/app uploads
```

Guarde backups criptografados e teste a restauração periodicamente. Dados de sono são dados pessoais sensíveis: defina retenção e descarte.

## 7. Desenvolvimento local

Com o servidor embutido:

```bash
php -S 127.0.0.1:8099 -t public public/router.php
```

- `public/router.php` bloqueia `/views/*` e delega o restante ao front controller.
- Não use o servidor embutido em produção: ele não aplica `.htaccess` nem lida com cargas reais.

## 8. Operação

- Monitore `app/etc/logs/app-AAAA-MM-DD.log` e o log do Apache.
- Configure rotação de logs (`logrotate`).
- Monitore espaço em `app/uploads/`.
- Acompanhe `logs_auditoria` para ações administrativas.
- Após atualizar código: `composer` não é usado; basta publicar os arquivos, limpar cache de opcode (se houver) e rodar migrations pendentes.
- Faça deploy atômico (release + symlink) quando possível, mantendo `app/uploads/` e `app/etc/` fora do diretório versionado.

## 9. Rollback

1. Reaponte o symlink para a release anterior.
2. Restaure o backup do banco se a migration for incompatível.
3. Verifique logs e faça um smoke test: `/login`, login, `/dashboard`, criar registro, upload e download.

## 10. Pós-deploy (smoke test)

```bash
curl -I https://agenda.exemplo.com/login
curl -s https://agenda.exemplo.com/api/auth/csrf
```

- [ ] `/login` responde 200 e exibe o formulário.
- [ ] Login do admin funciona.
- [ ] Dashboard carrega dados no fuso correto.
- [ ] Criar/editar/excluir registro funciona.
- [ ] Upload/download/exclusão funciona.
- [ ] CSRF ausente em escrita retorna 419.
- [ ] Rota `/api/inexistente` retorna 404 JSON.
- [ ] `/views/login.html` retorna 404.
- [ ] Cabeçalhos de segurança presentes.
- [ ] `app/etc/.env` e `app/uploads/` inacessíveis por HTTP.
