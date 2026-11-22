# Data Model: RF04 - Votação Comunitária de Relatos

**Feature**: `005-community-voting`  
**Date**: 2026-11-22  
**Database**: PostgreSQL 16  

---

## 1. Diagrama de Relacionamento de Entidades (ERD)

```mermaid
erDiagram
    users ||--o{ community_report_votes : "casts"
    users ||--o{ community_report_vote_histories : "audited_in"
    community_reports ||--o{ community_report_votes : "receives"
    community_reports ||--o{ community_report_vote_histories : "tracks"

    community_reports {
        bigint id PK
        bigint user_id FK
        string title
        text description
        string category
        string status
        integer upvotes_count "default 0"
        integer downvotes_count "default 0"
        integer score "default 0"
        integer local_upvotes_count "default 0"
        integer local_downvotes_count "default 0"
        integer local_score "default 0"
        timestamp created_at
        timestamp updated_at
    }

    community_report_votes {
        bigint id PK
        bigint community_report_id FK
        bigint user_id FK
        string vote_type "favorable | unfavorable"
        boolean is_local_resident "default false"
        timestamp created_at
        timestamp updated_at
    }

    community_report_vote_histories {
        bigint id PK
        bigint community_report_id FK
        bigint user_id FK
        string action "favorable | unfavorable | cancelled"
        string previous_action "nullable"
        boolean is_local_resident "default false"
        string ip_address "nullable"
        string user_agent "nullable"
        timestamp created_at
    }
```

---

## 2. Especificação das Tabelas

### 2.1. Alteração da Tabela: `community_reports`
Adição de colunas numéricas para desnormalização de contadores atômicos e performance em feeds:

| Coluna | Tipo | Nulo | Default | Descrição |
|---|---|---|---|---|
| `upvotes_count` | `INTEGER` | Não | `0` | Total de votos favoráveis ativos gerais |
| `downvotes_count` | `INTEGER` | Não | `0` | Total de votos desfavoráveis ativos gerais |
| `score` | `INTEGER` | Não | `0` | Saldo líquido geral (`upvotes_count - downvotes_count`) |
| `local_upvotes_count` | `INTEGER` | Não | `0` | Total de votos favoráveis de moradores locais do bairro |
| `local_downvotes_count` | `INTEGER` | Não | `0` | Total de votos desfavoráveis de moradores locais do bairro |
| `local_score` | `INTEGER` | Não | `0` | Saldo líquido de moradores locais (`local_upvotes - local_downvotes`) |

**Índices**:
- `idx_community_reports_score`: `score DESC` (para ordenação rápida por mais populares/apoiados).
- `idx_community_reports_local_score`: `local_score DESC` (para cálculo do quórum de 60% do RF05).

---

### 2.2. Nova Tabela: `community_report_votes` (Estado Atual do Voto)
Armazena exclusivamente o voto atualmente ativo de cada munícipe em cada relato.

| Coluna | Tipo | Nulo | Default | Descrição |
|---|---|---|---|---|
| `id` | `BIGSERIAL` | Não | Auto | Chave primária |
| `community_report_id` | `BIGINT` | Não | - | Chave estrangeira para `community_reports.id` (`ON DELETE CASCADE`) |
| `user_id` | `BIGINT` | Não | - | Chave estrangeira para `users.id` (`ON DELETE CASCADE`) |
| `vote_type` | `VARCHAR(20)` | Não | - | Tipo do voto ativo: `'favorable'` ou `'unfavorable'` |
| `is_local_resident` | `BOOLEAN` | Não | `false` | Indica se o votante reside no mesmo bairro do relato |
| `created_at` | `TIMESTAMP` | Sim | `CURRENT_TIMESTAMP` | Data/hora do primeiro registro do voto |
| `updated_at` | `TIMESTAMP` | Sim | `CURRENT_TIMESTAMP` | Data/hora da última alteração de tipo |

**Restrições e Índices**:
- `UNIQUE(community_report_id, user_id)`: **Mandatório**. Impede em nível de banco qualquer duplicidade de votos do mesmo usuário no mesmo relato.
- `idx_cr_votes_report_type`: `(community_report_id, vote_type)` para somas rápidas de auditoria.

---

### 2.3. Nova Tabela: `community_report_vote_histories` (Histórico de Auditoria Imutável)
Registra todas as transições de votos de maneira imutável (append-only) para fins de auditoria, governança e métricas de participação.

| Coluna | Tipo | Nulo | Default | Descrição |
|---|---|---|---|---|
| `id` | `BIGSERIAL` | Não | Auto | Chave primária |
| `community_report_id` | `BIGINT` | Não | - | Chave estrangeira para `community_reports.id` (`ON DELETE CASCADE`) |
| `user_id` | `BIGINT` | Não | - | Chave estrangeira para `users.id` (`ON DELETE CASCADE`) |
| `action` | `VARCHAR(20)` | Não | - | Ação executada: `'favorable'`, `'unfavorable'` ou `'cancelled'` |
| `previous_action` | `VARCHAR(20)` | Sim | `NULL` | Voto anterior em caso de alternância ou cancelamento |
| `is_local_resident` | `BOOLEAN` | Não | `false` | Se o munícipe residia no mesmo bairro na data do voto |
| `ip_address` | `VARCHAR(45)` | Sim | `NULL` | Endereço IP do votante (IPv4/IPv6 para auditoria) |
| `user_agent` | `TEXT` | Sim | `NULL` | User Agent do cliente para auditoria |
| `created_at` | `TIMESTAMP` | Não | `CURRENT_TIMESTAMP` | Timestamp imutável da ocorrência |

**Índices**:
- `idx_cr_vote_history_report`: `(community_report_id, created_at)`
- `idx_cr_vote_history_user`: `(user_id, created_at)`

---

## 3. Máquina de Estados e Transições de Voto

Um usuário em relação a um relato pode estar em um dos 3 estados possíveis:
- **`NONE` (Sem voto / Neutro)**: Nenhum registro em `community_report_votes`.
- **`FAVORABLE` (Apoio ativo)**: Registro com `vote_type = 'favorable'`.
- **`UNFAVORABLE` (Contestação ativa)**: Registro com `vote_type = 'unfavorable'`.

```mermaid
stateDiagram-v2
    [*] --> NONE
    NONE --> FAVORABLE : Clique em Favorável (Cria voto)
    NONE --> UNFAVORABLE : Clique em Desfavorável (Cria voto)
    
    FAVORABLE --> NONE : Clique em Favorável (Remove voto ativo)
    FAVORABLE --> UNFAVORABLE : Clique em Desfavorável (Alterna voto)
    
    UNFAVORABLE --> NONE : Clique em Desfavorável (Remove voto ativo)
    UNFAVORABLE --> FAVORABLE : Clique em Favorável (Alterna voto)
```

### Regras de Transição e Impacto nos Contadores:

| Estado Anterior | Ação do Usuário | Novo Estado | `upvotes_count` | `downvotes_count` | `score` | Ação no Histórico |
|---|---|---|:---:|:---:|:---:|---|
| `NONE` | Clica em Favorável | `FAVORABLE` | `+1` | `0` | `+1` | `favorable` |
| `NONE` | Clica em Desfavorável | `UNFAVORABLE` | `0` | `+1` | `-1` | `unfavorable` |
| `FAVORABLE` | Clica em Favorável | `NONE` | `-1` | `0` | `-1` | `cancelled` |
| `FAVORABLE` | Clica em Desfavorável | `UNFAVORABLE` | `-1` | `+1` | `-2` | `unfavorable` (prev: `favorable`) |
| `UNFAVORABLE` | Clica em Desfavorável | `NONE` | `0` | `-1` | `+1` | `cancelled` |
| `UNFAVORABLE` | Clica em Favorável | `FAVORABLE` | `+1` | `-1` | `+2` | `favorable` (prev: `unfavorable`) |

*(Nota: Os contadores locais `local_upvotes_count`, `local_downvotes_count` e `local_score` sofrem a mesma variação estritamente se `is_local_resident == true`).*
