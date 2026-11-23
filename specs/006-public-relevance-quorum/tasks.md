# Tasks: RF05 - Relevância Pública e Quórum de 60% por Bairro

**Input**: Design documents from `specs/006-public-relevance-quorum/`  
**Prerequisites**: [plan.md](./plan.md), [spec.md](./spec.md), [research.md](./research.md), [data-model.md](./data-model.md), [contracts/public-relevance-api.yaml](./contracts/public-relevance-api.yaml)  
**Tests**: Testes automatizados de Feature no Laravel cobrindo cálculo de quórum, promoção, despromoção e vitrine de prioridades conforme o Princípio III da Constituição.  
**Organization**: Tarefas agrupadas por User Story para viabilizar implementação e testes independentes de cada incremento.  

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Tarefa paralelizada (arquivos distintos, sem dependências de tarefas incompletas).
- **[Story]**: Identificador da história de usuário correspondente ([US1], [US2], etc.).

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Estrutura de banco de dados e migrações para suporte a quórum e promoção

- [ ] T001 [P] Criar migração para adicionar colunas `is_promoted`, `promoted_at` e `quorum_percentage` à tabela `community_reports` em `database/migrations/2026_11_22_000004_add_quorum_and_promotion_to_community_reports_table.php`
- [ ] T002 Executar migrações do banco de dados com `php artisan migrate`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Modelos Eloquent, escopos, rotas e esqueleto de métodos

**⚠️ CRITICAL**: Nenhuma implementação de User Story pode iniciar sem a conclusão desta fase.

- [ ] T003 [P] Atualizar modelo `CommunityReport` em `app/Models/CommunityReport.php` com casts de `is_promoted`, `promoted_at`, `quorum_percentage` e scope `scopePromoted`
- [ ] T004 Adicionar método auxiliar `getNeighborhoodResidentCount` no `CommunityReportVoteService` em `app/Services/CommunityReportVoteService.php` para calcular o divisor de moradores cadastrados no bairro
- [ ] T005 [P] Registrar rota pública `GET /api/reports/priority` em `routes/api.php`
- [ ] T006 Criar esqueleto do método `priority` no `CommunityReportController` em `app/Http/Controllers/CommunityReportController.php`

**Checkpoint**: Camada fundacional pronta — a implementação das User Stories pode iniciar.

---

## Phase 3: User Story 1 - Cálculo Dinâmico do Quórum e Promoção Automática (Priority: P1) 🎯 MVP

**Goal**: O sistema calcula o quórum de moradores locais a cada voto e promove o relato a Demanda Prioritária (`is_promoted = true`) ao atingir 60% com piso de 3 votos.

**Independent Test**: Criar bairro com 5 moradores e registrar 3 votos favoráveis de moradores locais; verificar que `quorum_percentage = 60.0%`, `is_promoted = true` e `promoted_at` é preenchido.

### Tests for User Story 1
- [ ] T007 [P] [US1] Escrever testes de feature para cálculo de quórum de 60%, promoção automática e piso de 3 votos em `tests/Feature/PublicRelevanceQuorumTest.php`

### Implementation for User Story 1
- [ ] T008 [US1] Implementar cálculo dinâmico de quórum e gatilho de promoção atômica dentro de `castVote` e `syncScores` em `app/Services/CommunityReportVoteService.php`
- [ ] T009 [US1] Atualizar `CommunityReportController.php` para incluir `is_promoted`, `promoted_at`, `quorum_percentage` e contagem de moradores do bairro nas respostas JSON em `app/Http/Controllers/CommunityReportController.php`

**Checkpoint**: MVP do RF05 funcional! Relatos que atingem 60% são promovidos atomicamente no banco de dados.

---

## Phase 4: User Story 2 - Vitrine de Demandas Prioritárias na Página Inicial (Priority: P1)

**Goal**: Exibir as demandas comunitárias promovidas em destaque na página inicial (Home / Landing), permitindo visualizar urgências abertas e conquistas atendidas.

**Independent Test**: Consultar `GET /api/reports/priority` e acessar a Home (`/`), verificando a renderização dos cards das demandas prioritárias promovidas.

### Tests for User Story 2
- [ ] T010 [P] [US2] Escrever testes de feature para o endpoint `GET /api/reports/priority` validando ordenação por maior quórum e filtro por status em `tests/Feature/PublicRelevanceQuorumTest.php`

### Implementation for User Story 2
- [ ] T011 [US2] Implementar método `priority` no `CommunityReportController.php` retornando até 6 relatos promovidos com dados de quórum e endereço em `app/Http/Controllers/CommunityReportController.php`
- [ ] T012 [P] [US2] Criar componente `PriorityReportsSection.vue` com abas ("Demandas em Aberto" e "Conquistas Atendidas") e cards de destaque em `resources/js/Components/Reports/PriorityReportsSection.vue`
- [ ] T013 [US2] Integrar `PriorityReportsSection.vue` na Home page `Landing.vue` em `resources/js/Pages/Landing.vue`

**Checkpoint**: Vitrine de Relevância Pública ativa na Home page!

---

## Phase 5: User Story 3 - Barra de Progresso de Quórum e Meta Comunitária (Priority: P2)

**Goal**: Exibir barra de progresso visual de quórum nos cards e na visualização detalhada, informando quantos apoios locais faltam para a promoção.

**Independent Test**: Renderizar card de relato com 40% de quórum e verificar a barra de progresso indicando o percentual e a contagem de apoios restantes.

### Implementation for User Story 3
- [ ] T014 [P] [US3] Criar componente visual `QuorumProgressBar.vue` utilizando `shadcn-vue` (Progress, Tooltip, Badge) em `resources/js/Components/Reports/QuorumProgressBar.vue`
- [ ] T015 [US3] Integrar `QuorumProgressBar.vue` e selo de destaque de quórum no corpo dos cards de relato em `resources/js/Components/Reports/ReportCard.vue`
- [ ] T016 [US3] Integrar `QuorumProgressBar.vue` no banner de relevância do modal de detalhes em `resources/js/Pages/Reports/Show.vue`

**Checkpoint**: Munícipes visualizam claramente o progresso de quórum e quantos apoios faltam para a promoção.

---

## Phase 6: User Story 4 - Despromoção Dinâmica e Celebração de Resolução (Priority: P3)

**Goal**: Despromover relato caso contestação local derrube o quórum para menos de 60%, e celebrar relatos promovidos resolvidos na aba de conquistas da Home.

**Independent Test**: Relato com 60% recebe voto desfavorável local caindo para 40%; verificar `is_promoted = false` e remoção da vitrine da Home.

### Tests for User Story 4
- [ ] T017 [P] [US4] Escrever testes de feature para despromoção automática por contestação local e comemoração de resolução em `tests/Feature/PublicRelevanceQuorumTest.php`

### Implementation for User Story 4
- [ ] T018 [US4] Implementar lógica de despromoção automática em `removeVoteInsideTransaction` e `castVote` em `app/Services/CommunityReportVoteService.php`
- [ ] T019 [US4] Adicionar selo comemorativo "Prioridade Atendida" para demandas promovidas com status resolvido em `resources/js/Components/Reports/ReportCard.vue` e `PriorityReportsSection.vue`

**Checkpoint**: Ciclo de vida completo do quórum de relevância pública validado e robusto.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Verificação completa de build, regressão e testes ponta a ponta

- [ ] T020 [P] Executar build de produção do frontend com `npm run build` e verificar compatibilidade de estilos e componentes shadcn-vue
- [ ] T021 Executar suíte completa de testes de regressão do backend com `PHP_INI_SCAN_DIR=/etc/php/conf.d:/home/nahid/.config/php php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit` garantindo 100% de sucesso
- [ ] T022 Executar roteiro de validação manual descrito em `specs/006-public-relevance-quorum/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies
- **Phase 1 (Setup)**: Inicia imediatamente.
- **Phase 2 (Foundational)**: Depende da Phase 1; **bloqueia** todas as User Stories.
- **Phase 3 (User Story 1 - MVP)**: Núcleo do cálculo de quórum e promoção atômica.
- **Phase 4 (User Story 2)**: Vitrine da Home; depende da Phase 3.
- **Phase 5 (User Story 3)**: Barra de progresso visual de quórum; depende da Phase 3.
- **Phase 6 (User Story 4)**: Despromoção e conquistas atendidas.
- **Phase 7 (Polish)**: Executada ao final de todas as tarefas.

### Implementation Strategy
1. **MVP Scope (Fases 1, 2 e 3)**: Cálculo dinâmico do quórum populacional de 60% e promoção automática.
2. **Vitrine da Home (Fase 4)**: Seção de Demandas Prioritárias em `Landing.vue`.
3. **Engajamento Visual (Fase 5)**: Barra de progresso nos cards e detalhes.
4. **Ciclo de Vida Completo (Fases 6 e 7)**: Despromoção, conquistas atendidas e validação de regressão 100% verde.
