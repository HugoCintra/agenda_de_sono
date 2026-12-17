# Arquivos privados

Esta pasta guarda os uploads dos usuários, fora do webroot.

- Nunca acesse diretamente pelo navegador.
- O download passa por `GET /api/uploads/{id}`, com autenticação e verificação de proprietário.
- O `.htaccess` abaixo bloqueia qualquer acesso HTTP caso o servidor seja configurado incorretamente.

```apache
Require all denied
```
