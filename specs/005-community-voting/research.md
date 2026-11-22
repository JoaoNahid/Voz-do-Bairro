# Research & Technical Decisions: RF04 - Votação Comunitária

**Feature**: `005-community-voting`  
**Status**: Completed  
**Date**: 2026-11-22  

---

## 1. Persistência de Votos, Concorrência e Histórico de Auditoria

### Contexto
O usuário necessita votar ("Favorável" / "Desfavorável"), alternar seu voto de forma atômica e remover seu voto ativo quando clicar novamente na mesma opção. Além disso, é exigido um histórico imutável para auditoria interna, sem vazamento da identidade pública dos munícipes.

### Decisão
Adotar uma arquitetura de duas tabelas relacionais no PostgreSQL:
1. **`community_report_votes` (Tabela de Estado Atual)**:
   - Mantém exatamente 1 registro ativo por par `(community_report_id, user_id)` através de restrição de índice único composto (`UNIQUE(community_report_id, user_id)`).
   - Armazena `vote_type` (`favorable` ou `unfavorable`) e `is_local_resident` (booleano).
   - Quando o munícipe remove seu voto (clique duplo na mesma opção), o registro é removido (`DELETE`) ou marcado como deletado, mantendo a tabela leve para consultas de alta frequência.
2. **`community_report_vote_histories` (Tabela de Auditoria Imutável)**:
   - Grava cada ação pontual de forma append-only: inserção de voto, alternância de tipo e cancelamento.
   - Colunas: `id`, `community_report_id`, `user_id`, `action` (`favorable`, `unfavorable`, `cancelled`), `previous_action`, `is_local_resident`, `ip_address`, `user_agent`, `created_at`.
3. **Contadores Desnormalizados em `community_reports`**:
   - `upvotes_count`, `downvotes_count`, `score` (`upvotes_count - downvotes_count`), `local_upvotes_count`, `local_downvotes_count`, `local_score`.
   - Atualizados estritamente dentro de uma transação de banco de dados (`DB::transaction`) com lock pessimista (`lockForUpdate()`) no relato alvo, prevenindo condições de corrida e garantindo atomicidade absoluta.

### Razoabilidade e Alternativas Rejeitadas
- *Alternativa rejeitada (Apenas tabela de eventos com GROUP BY)*: Calcular os totais sob demanda em tempo real causaria degradação severa em feeds paginados com centenas de relatos.
- *Alternativa rejeitada (Apenas tabela de estado sem histórico)*: Não atenderia ao requisito explícito de auditoria, rastreabilidade temporal e prevenção de manipulação de votos.

---

## 2. Rastreamento Territorial e Voto Híbrido Ponderado (`is_local_resident`)

### Contexto
Qualquer munícipe da cidade pode opinar (voto geral), mas apenas munícipes residentes no mesmo bairro do relato devem compor a métrica local (`local_score`) que alimenta o quórum de 60% de relevância pública local do RF05.

### Decisão
No momento da gravação do voto no `CommunityReportVoteService`:
1. O serviço recupera o bairro de residência do usuário autenticado (através de `$user->address->bairro`).
2. O serviço compara com o bairro registrado no relato (`$report->address->bairro`), aplicando normalização de string (ex.: `trim(mb_strtolower($str))`).
3. Se forem idênticos, `is_local_resident = true`; caso contrário, `false`.
4. Os contadores gerais (`upvotes_count`, `downvotes_count`) são sempre incrementados/ajustados; os contadores locais (`local_upvotes_count`, `local_downvotes_count`, `local_score`) são ajustados apenas quando `is_local_resident = true`.

### Razoabilidade e Alternativas Rejeitadas
- *Alternativa rejeitada (Bloquear votos de moradores de outros bairros)*: O usuário definiu explicitamente na clarificação a Opção C (Híbrida/Ponderada), permitindo manifestação cívica geral da cidade sem distorcer o cálculo de quórum local.

---

## 3. Contratos de API e Semântica REST

### Contexto
O frontend precisa de endpoints claros para:
- Registrar ou alternar voto.
- Remover voto.
- Obter os relatos com o indicador contextual do voto do usuário logado (`user_vote: 'favorable' | 'unfavorable' | null`).

### Decisão
1. **`POST /api/reports/{id}/votes`**:
   - Payload: `{ "type": "favorable" | "unfavorable" }`.
   - Comportamento:
     - Se o usuário não tinha voto: registra novo voto do tipo informado.
     - Se o usuário já tinha voto do mesmo tipo: interpreta como toggle e remove o voto (retornando status `200` com `user_vote: null`).
     - Se o usuário tinha voto do tipo oposto: alterna o voto atomicamente (retornando status `200` com o novo `user_vote`).
2. **`DELETE /api/reports/{id}/votes`**:
   - Endpoint explícito opcional para remoção direta do voto, garantindo total conformidade REST.
3. **Respostas da API**:
   - Retornam o DTO atualizado do relato contendo `upvotes_count`, `downvotes_count`, `score` e `user_vote` para que o frontend sincronize o estado do componente sem recarregar a lista.

---

## 4. Design de Interface no Frontend (Vue 3 + shadcn-vue)

### Contexto
Os botões de voto devem ser apresentados lado a lado nos cards (`ReportCard.vue`) e na visualização detalhada (`Show.vue`). Visitantes deslogados devem ser redirecionados ao diálogo de autenticação.

### Decisão
1. **Componentização**:
   - Criação do componente `ReportVoteButtons.vue` utilizando as primitivas do `shadcn-vue` (`Button`, `Badge`, `Tooltip`).
   - Botão Favorável (👍): estilizado em verde/primário quando ativo (`variant="default"` ou classe personalizada de destaque), exibindo `upvotes_count`.
   - Botão Desfavorável (👎): estilizado em vermelho/destrutivo sutil quando ativo, exibindo `downvotes_count`.
2. **Atualização Otimista (Optimistic UI)**:
   - Ao clicar, o frontend reflete instantaneamente a alteração numérica e visual (<100ms).
   - A requisição Axios é disparada em background.
   - Em caso de falha (ex.: 401 ou erro de rede), o estado é revertido automaticamente e o `AuthDialog` ou Toast de erro é disparado.
3. **Prevenção de Cliques Rápidos (Debounce / In-Flight Locking)**:
   - Desabilitar temporariamente a interação enquanto uma requisição de voto para o respectivo relato estiver em trânsito para evitar concorrência indesejada no cliente.
