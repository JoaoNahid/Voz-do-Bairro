# Data Model: RF05 - Relevância Pública e Quórum de 60%

**Feature**: `006-public-relevance-quorum`  
**Date**: 2026-11-22  
**Database**: PostgreSQL 16  

---

## 1. Alteração da Tabela: `community_reports`

Novas colunas para persistência e indexação de dados de quórum e promoção pública:

| Coluna | Tipo | Nulo | Default | Descrição |
|---|---|---|---|---|
| `is_promoted` | `BOOLEAN` | Não | `false` | Indica se o relato alcançou quórum de 60% e está promovido na Home |
| `promoted_at` | `TIMESTAMP` | Sim | `NULL` | Data e hora em que a promoção foi alcançada |
| `quorum_percentage` | `DECIMAL(5,1)` | Não | `0.0` | Percentual de quórum populacional atingido no bairro (0.0% a 100.0%) |

**Novos Índices**:
- `idx_community_reports_promotion`: `(is_promoted, status, quorum_percentage DESC)` para consultas imediatas da vitrine da Home.

---

## 2. Índices Otimizadores na Tabela: `addresses`

Para cálculo populacional instantâneo de munícipes por bairro:
- `idx_addresses_user_bairro`: `(addressable_type, bairro)` acelerando `User::whereHas('address', ...)` em sub-milissegundos.

---

## 3. Máquina de Estados de Promoção

```mermaid
stateDiagram-v2
    [*] --> AbertoRegular: Criação do Relato (is_promoted = false)
    
    AbertoRegular --> AbertoPromovido: local_score >= 60% && local_upvotes >= 3 (Promove)
    AbertoPromovido --> AbertoRegular: local_score < 60% (Despromove por contestação ou novos moradores)
    
    AbertoPromovido --> ResolvidoPromovido: Autor marca como resolvido (Conquista Comunitária)
    ResolvidoPromovido --> AbertoPromovido: Reabertura se aplicável
    
    AbertoRegular --> ResolvidoRegular: Autor resolve sem quórum
    AbertoRegular --> Cancelado: Cancelado pelo autor
    AbertoPromovido --> Cancelado: Cancelado pelo autor
```

### Regras de Transição:

1. **Promoção**:
   - Disparador: Submissão de voto favorável ou desfavorável por morador local no `CommunityReportVoteService`.
   - Condição: `quorum_percentage >= 60.0` E `local_upvotes_count >= 3` E `status == 'aberto'`.
   - Ação: `is_promoted = true`, `promoted_at = now()`.
2. **Despromoção**:
   - Disparador: Submissão de voto desfavorável local, remoção de voto favorável local ou novo cadastro de morador no mesmo bairro.
   - Condição: `quorum_percentage < 60.0` OU `local_upvotes_count < 3`.
   - Ação: `is_promoted = false`, `promoted_at = null`.
3. **Resolução de Demanda Promovida**:
   - Condição: Relato com `is_promoted == true` atualizado para `status == 'resolvido'`.
   - Exibição: Migra da aba "Urgências em Aberto" para a aba "Conquistas Atendidas" na vitrine da Home.
