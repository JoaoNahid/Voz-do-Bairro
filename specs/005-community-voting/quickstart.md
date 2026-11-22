# Quickstart & Validation Guide: RF04 - Votação Comunitária

**Feature**: `005-community-voting`  
**Date**: 2026-11-22  

Este guia detalha o roteiro de validação executável da funcionalidade de votação comunitária ponta a ponta, cobrindo cenários com munícipes do mesmo bairro, de bairros diferentes e visitantes deslogados.

---

## 1. Pré-requisitos & Ambiente de Testes

1. Servidor PostgreSQL rodando na porta 5432 (ou SQLite para testes rápidos em memória).
2. Servidor backend ativo (`php artisan serve --port=8000`).
3. Servidor frontend ativo (`npm run dev`).

```bash
# Executar as migrações mais recentes no banco de dados
php artisan migrate

# Executar a suíte de testes de votação (Feature tests)
PHP_INI_SCAN_DIR=/etc/php/conf.d:/home/nahid/.config/php php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit tests/Feature/CommunityReportVotingTest.php
```

---

## 2. Cenários de Validação Executáveis

### Cenário 1: Voto Favorável por Morador Local
- **Ação**: Munícipe A (Recanto dos Fernandes) autenticado clica em "Favorável" (👍) em um relato do Recanto dos Fernandes criado pelo Munícipe B.
- **Chamada de API**: `POST /api/reports/{id}/votes` com `{ "type": "favorable" }`.
- **Resultado Esperado**:
  - Resposta HTTP 200 com `user_vote: "favorable"`.
  - `upvotes_count` incrementado em 1.
  - `local_upvotes_count` incrementado em 1 (`is_local_resident: true`).
  - `score` incrementado em 1.
  - Tabela `community_report_votes` contém registro com `vote_type: 'favorable'`.
  - Tabela `community_report_vote_histories` contém registro com `action: 'favorable'`.

### Cenário 2: Alternância de Voto (Favorável → Desfavorável)
- **Ação**: O mesmo Munícipe A clica em "Desfavorável" (👎) no mesmo relato.
- **Chamada de API**: `POST /api/reports/{id}/votes` com `{ "type": "unfavorable" }`.
- **Resultado Esperado**:
  - Resposta HTTP 200 com `user_vote: "unfavorable"`.
  - `upvotes_count` decrementado em 1.
  - `downvotes_count` incrementado em 1.
  - `score` reduzido em 2 pontos (variação líquida).
  - Tabela `community_report_votes` atualiza `vote_type` para `'unfavorable'`.
  - Tabela `community_report_vote_histories` insere novo registro com `action: 'unfavorable'` e `previous_action: 'favorable'`.

### Cenário 3: Remoção / Cancelamento de Voto Ativo
- **Ação**: O Munícipe A clica novamente em "Desfavorável" (👎).
- **Chamada de API**: `POST /api/reports/{id}/votes` com `{ "type": "unfavorable" }` (ou `DELETE /api/reports/{id}/votes`).
- **Resultado Esperado**:
  - Resposta HTTP 200 com `user_vote: null`.
  - `downvotes_count` decrementado em 1.
  - `score` incrementado em 1 (retorno ao neutro).
  - Registro de voto ativo excluído de `community_report_votes`.
  - Tabela `community_report_vote_histories` insere registro com `action: 'cancelled'`.

### Cenário 4: Voto por Morador de Bairro Diferente (Ponderação Híbrida)
- **Ação**: Munícipe C (Centro) autenticado vota "Favorável" em um relato do Recanto dos Fernandes.
- **Resultado Esperado**:
  - Resposta HTTP 200 com `user_vote: "favorable"` e `is_local_resident: false`.
  - `upvotes_count` incrementado em 1 e `score` incrementado em 1 (métrica geral pública).
  - `local_upvotes_count` e `local_score` permanecem inalterados (preserva o quórum de 60% do bairro).

### Cenário 5: Tentativa de Votar no Próprio Relato (Bloqueio)
- **Ação**: O Munícipe B tenta votar em seu próprio relato.
- **Resultado Esperado**:
  - Resposta HTTP 403 com mensagem: *"Você é o autor deste relato e não pode votar nele."*
  - Nenhum registro inserido e contadores inalterados.

### Cenário 6: Tentativa de Voto por Visitante Deslogado
- **Ação**: Usuário não autenticado clica em votar nos cards da home ou feed.
- **Resultado Esperado**:
  - Interceptação com HTTP 401.
  - Frontend abre automaticamente o modal `AuthDialog` sem perder a posição de navegação.

---

## 3. Comandos Úteis para Depuração

```bash
# Inspecionar registros no banco via Tinker
php artisan tinker --execute="App\Models\CommunityReport::withCount('votes')->get();"

# Verificar integridade entre contadores e tabela de histórico
php artisan tinker --execute="App\Models\CommunityReportVoteHistory::latest()->take(5)->get();"
```
