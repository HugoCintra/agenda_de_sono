<!--
Template de Relatório de Testes — Agenda de Sono

Como usar:
1. Copie este arquivo para app/doc/testes/relatorio-YYYY-MM-DD-HHmm.md
2. Substitua todos os campos {{...}} pelos valores reais.
3. Remova as linhas de exemplo que não se aplicarem.
4. Não inclua senhas, tokens, cookies ou dados sensíveis.
5. Anexe a saída bruta do runner (JUnit, log ou captura) em "Anexos".
6. Atualize o relatório mais recente em app/doc/testes.md.

Este template segue a seção 14.1 do SKILL.md.
-->

# Relatório de Testes — {{DATA}} {{HORA}}

## 1. Identificação

| Campo | Valor |
|---|---|
| Data e hora | {{DATA_HORA}} |
| Ambiente | {{AMBIENTE}} (local / homologação / produção) |
| Versão / commit | {{VERSAO_COMMIT}} |
| Responsável | {{RESPONSAVEL}} |
| Banco de dados | {{BANCO}} |
| Sistema operacional | {{SISTEMA_OPERACIONAL}} |
| PHP | {{VERSAO_PHP}} |
| Navegador(es) | {{NAVEGADORES}} (apenas testes de frontend) |
| Ferramenta de testes | {{FERRAMENTA}} |

## 2. Escopo executado

**Suítes e áreas testadas:**
- {{SUITE_1}}
- {{SUITE_2}}
- {{SUITE_3}}

**Fora do escopo:**
- {{FORA_DO_ESCOPO_1}}
- {{FORA_DO_ESCOPO_2}}

## 3. Resumo

| Métrica | Valor |
|---|---|
| Total de casos | {{TOTAL}} |
| Sucesso | {{SUCESSO}} |
| Falha | {{FALHA}} |
| Ignorado | {{IGNORADO}} |
| Taxa de sucesso | {{TAXA_SUCESSO}}% |
| Duração total | {{DURACAO}} |

**Situação geral:** {{SITUACAO_GERAL}} (Aprovado / Aprovado com ressalvas / Reprovado)

## 4. Resultados por suíte

| Suíte | Casos | Sucesso | Falha | Ignorado | Situação |
|---|---:|---:|---:|---:|---|
| {{SUITE_1}} | {{CASOS}} | {{SUCESSO}} | {{FALHA}} | {{IGNORADO}} | {{SITUACAO}} |
| {{SUITE_2}} | {{CASOS}} | {{SUCESSO}} | {{FALHA}} | {{IGNORADO}} | {{SITUACAO}} |
| {{SUITE_3}} | {{CASOS}} | {{SUCESSO}} | {{FALHA}} | {{IGNORADO}} | {{SITUACAO}} |

**Legenda:** ✅ Sucesso · ❌ Falha · ⚠️ Ignorado · ⏭️ Não executado

## 5. Falhas e evidências

> Repita o bloco abaixo para cada falha encontrada.

### Falha {{NUMERO}} — {{TITULO_CURTO}}

| Campo | Valor |
|---|---|
| Caso de teste | {{CASO_DE_TESTE}} |
| Suíte | {{SUITE}} |
| Severidade | {{SEVERIDADE}} (crítica / alta / média / baixa) |
| Esperado | {{RESULTADO_ESPERADO}} |
| Obtido | {{RESULTADO_OBTIDO}} |
| Arquivo / linha | {{ARQUIVO_LINHA}} |
| Endpoint | {{METODO}} {{ENDPOINT}} |
| Evidência | {{LOG_OU_CAPTURA}} |

**Passos para reproduzir:**
1. {{PASSO_1}}
2. {{PASSO_2}}
3. {{PASSO_3}}

**Causa provável:** {{CAUSA_PROVAVEL}}

**Correção sugerida:** {{CORRECAO_SUGERIDA}}

## 6. Cobertura (quando aplicável)

| Métrica | Valor |
|---|---|
| Cobertura de linhas | {{COBERTURA_LINHAS}}% |
| Cobertura de branches | {{COBERTURA_BRANCHES}}% |
| Ferramenta utilizada | {{FERRAMENTA_COBERTURA}} |

## 7. Checklist de segurança validado

| Item | Situação | Evidência |
|---|---|---|
| CSRF em métodos de escrita | {{STATUS}} | {{EVIDENCIA}} |
| Autenticação | {{STATUS}} | {{EVIDENCIA}} |
| Autorização / perfis | {{STATUS}} | {{EVIDENCIA}} |
| IDOR (escopo por usuário) | {{STATUS}} | {{EVIDENCIA}} |
| Rate limiting no login | {{STATUS}} | {{EVIDENCIA}} |
| Uploads protegidos | {{STATUS}} | {{EVIDENCIA}} |
| Headers de segurança | {{STATUS}} | {{EVIDENCIA}} |
| Exposição de erros | {{STATUS}} | {{EVIDENCIA}} |
| SQL injection (prepared statements) | {{STATUS}} | {{EVIDENCIA}} |
| XSS (escape de saída) | {{STATUS}} | {{EVIDENCIA}} |

**Legenda:** ✅ Validado · ❌ Falhou · ⚠️ Parcial · ⏭️ Não testado

## 8. Riscos e pendências

**Itens não testados:**
- {{ITEM_NAO_TESTADO_1}}
- {{ITEM_NAO_TESTADO_2}}

**Riscos identificados:**
- {{RISCO_1}}
- {{RISCO_2}}

**Correções necessárias:**
- {{CORRECAO_1}}
- {{CORRECAO_2}}

## 9. Conclusão

- **Situação:** {{APROVADO / APROVADO_COM_RESSALVAS / REPROVADO}}
- **Justificativa:** {{JUSTIFICATIVA}}
- **Próximos passos:** {{PROXIMOS_PASSOS}}

## 10. Anexos (opcional)

- Saída bruta do runner: {{CAMINHO_JUNIT_OU_LOG}}
- Capturas de tela: {{CAMINHOS_CAPTURAS}}
- Logs relevantes: {{CAMINHOS_LOGS}}
