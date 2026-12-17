# Casos de uso

```mermaid
flowchart LR
    Visitante((Visitante))
    Usuario((Usuário))
    Admin((Administrador))

    subgraph Conta
        UC1[Cadastrar-se]
        UC2[Entrar]
        UC3[Sair]
        UC4[Alterar senha]
        UC5[Exportar dados]
        UC6[Excluir a própria conta]
    end

    subgraph Sono
        UC7[Ver dashboard]
        UC8[Consultar agenda semanal]
        UC9[Criar planejamento]
        UC10[Remover planejamento]
        UC11[Criar exceção de data]
        UC12[Remover exceção]
        UC13[Registrar sono]
        UC14[Editar registro]
        UC15[Excluir registro]
        UC16[Consultar histórico]
        UC17[Enviar arquivo]
        UC18[Baixar arquivo]
        UC19[Excluir arquivo]
    end

    subgraph Administração
        UC20[Ver estatísticas]
        UC21[Buscar usuários]
        UC22[Excluir usuário comum]
        UC23[Gerenciar recomendações]
    end

    Visitante --> UC1
    Visitante --> UC2
    Usuario --> UC3
    Usuario --> UC4
    Usuario --> UC5
    Usuario --> UC6
    Usuario --> UC7
    Usuario --> UC8
    Usuario --> UC9
    Usuario --> UC10
    Usuario --> UC11
    Usuario --> UC12
    Usuario --> UC13
    Usuario --> UC14
    Usuario --> UC15
    Usuario --> UC16
    Usuario --> UC17
    Usuario --> UC18
    Usuario --> UC19
    Admin --> UC20
    Admin --> UC21
    Admin --> UC22
    Admin --> UC23
    Admin --> UC7
```

## Regras transversais

- Visitante só acessa login, cadastro e CSRF.
- Usuário só enxerga e altera os próprios dados.
- Admin acessa o painel administrativo, mas **não** acessa registros/planejamentos de terceiros.
- Download de upload é permitido ao proprietário ou admin.
- Exclusão de conta pelo admin atinge apenas contas comuns.
