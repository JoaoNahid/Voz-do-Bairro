# Tasks: RF04 - Votação Comunitária de Relatos

**Input**: Design documents from `specs/005-community-voting/`  
**Prerequisites**: [plan.md](./plan.md), [spec.md](./spec.md), [research.md](./research.md), [data-model.md](./data-model.md), [contracts/community-voting-api.yaml](./contracts/community-voting-api.yaml)  
**Tests**: Testes automatizados de Feature no Laravel cobrindo cada regra de negócio conforme o Princípio III da Constituição.  
**Organization**: Tarefas agrupadas por User Story para viabilizar implementação e testes independentes de cada incremento.  

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Tarefa paralelizada (arquivos distintos, sem dependências de tarefas incompletas).
- **[Story]**: Identificador da história de usuário correspondente ([US1], [US2], etc.).

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Estrutura de banco de dados e migrações para suporte a votos e contadores

- [ ] T001 [P] Criar migração para adicionar colunas de contadores e scores (`upvotes_count`, `downvotes_count`, `score`, `local_upvotes_count`, `local_downvotes_count`, `local_score`) à tabela `community_reports` em `database/migrations/2026_11_22_000001_add_vote_counters_to_community_reports_table.php`
- [ ] T002 [P] Criar migração da tabela de estado atual `community_report_votes` com constraint UNIQUE composta `(community_report_id, user_id)` em `database/migrations/2026_11_22_000002_create_community_report_votes_table.php`
- [ ] T003 [P] Criar migração da tabela imutável de histórico `community_report_vote_histories` em `database/migrations/2026_11_22_000003_create_community_report_vote_histories_table.php`
- [ ] T004 Executar migrações do banco de dados com `php artisan migrate`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Modelos Eloquent, relacionamentos, Form Requests e esqueleto dos serviços

**⚠️ CRITICAL**: Nenhuma implementação de User Story pode iniciar sem a conclusão desta fase.

- [ ] T005 [P] Criar modelo Eloquent `CommunityReportVote` com fillable, casts e relacionamentos `belongsTo` em `app/Models/CommunityReportVote.php`
- [ ] T006 [P] Criar modelo Eloquent `CommunityReportVoteHistory` com fillable e relacionamentos `belongsTo` em `app/Models/CommunityReportVoteHistory.php`
- [ ] T007 Atualizar modelo `CommunityReport` em `app/Models/CommunityReport.php` com relacionamentos `votes()`, `voteHistories()` e casts dos contadores inteiros
- [ ] T008 [P] Criar Form Request `StoreCommunityReportVoteRequest` validando `type` obrigatório com valores permitidos `favorable,unfavorable` em `app/Http/Requests/StoreCommunityReportVoteRequest.php`
- [ ] T009 Criar `CommunityReportVotePolicy` em `app/Policies/CommunityReportVotePolicy.php` para validar se o usuário pode votar (bloqueia o próprio autor e relatos arquivados/resolvidos)
- [ ] T010 Criar estrutura do serviço `CommunityReportVoteService` em `app/Services/CommunityReportVoteService.php` com injeção de dependências
- [ ] T011 Registrar rotas de API `POST /api/reports/{id}/votes` e `DELETE /api/reports/{id}/votes` protegidas por middleware `auth:sanctum` em `routes/api.php`
- [ ] T012 Criar esqueleto do `CommunityReportVoteController` em `app/Http/Controllers/CommunityReportVoteController.php`

**Checkpoint**: Camada fundacional pronta — a implementação das User Stories pode iniciar.

---

## Phase 3: User Story 1 - Votar Favorável em um Relato Comunitário (Priority: P1) 🎯 MVP

**Goal**: Munícipe autenticado vota como "Favorável" (👍) em um relato ativo de outro morador, incrementando o contador e ativando o indicador visual.

**Independent Test**: Autenticar usuário A, votar favorável no relato do usuário B e verificar incremento em `upvotes_count`, `score` e persistência em `community_report_votes`.

### Tests for User Story 1
- [ ] T013 [P] [US1] Escrever testes de feature para voto favorável, atualização de contadores atômicos e bloqueio de voto no próprio relato em `tests/Feature/CommunityReportVotingTest.php`

### Implementation for User Story 1
- [ ] T014 [US1] Implementar método de voto favorável com transação e lock pessimista (`lockForUpdate`) no `CommunityReportVoteService` em `app/Services/CommunityReportVoteService.php`
- [ ] T015 [US1] Implementar método `store` no `CommunityReportVoteController` em `app/Http/Controllers/CommunityReportVoteController.php` retornando DTO atualizado do relato
- [ ] T016 [P] [US1] Criar componente de botões de votação `ReportVoteButtons.vue` utilizando `shadcn-vue` (Button, Badge, Tooltip) em `resources/js/Components/Reports/ReportVoteButtons.vue`
- [ ] T017 [US1] Integrar `ReportVoteButtons.vue` aos cards de relato em `resources/js/Components/Reports/ReportCard.vue`
- [ ] T018 [US1] Integrar `ReportVoteButtons.vue` à página de detalhes do relato em `resources/js/Pages/Reports/Show.vue`

**Checkpoint**: MVP funcional! Usuários autenticados conseguem apoiar relatos com feedback visual imediato.

---

## Phase 4: User Story 2 - Votar Desfavorável em um Relato Comunitário (Priority: P1)

**Goal**: Munícipe autenticado vota como "Desfavorável" (👎) em um relato para contestar a demanda com clique direto simétrico (1-click).

**Independent Test**: Autenticar usuário A, clicar em "Desfavorável" no relato e verificar incremento em `downvotes_count` e decremento em `score`.

### Tests for User Story 2
- [ ] T019 [P] [US2] Escrever testes de feature para voto desfavorável direto com cálculo de contadores em `tests/Feature/CommunityReportVotingTest.php`

### Implementation for User Story 2
- [ ] T020 [US2] Adicionar suporte ao voto desfavorável no método `castVote` de `CommunityReportVoteService.php` ajustando `downvotes_count` e `score`
- [ ] T021 [US2] Conectar a ação de voto desfavorável (👎) no componente `ReportVoteButtons.vue` em `resources/js/Components/Reports/ReportVoteButtons.vue`

**Checkpoint**: Sistema suporta votos favoráveis e desfavoráveis de forma simétrica.

---

## Phase 5: User Story 3 - Alternar Entre Voto Favorável e Desfavorável (Priority: P1)

**Goal**: Munícipe que já votou favorável clica em desfavorável (ou vice-versa), e o sistema desconta 1 da opção anterior e soma 1 na nova opção atomicamente.

**Independent Test**: Usuário com voto favorável clica em desfavorável; verificar que `upvotes_count` decrementa em 1, `downvotes_count` incrementa em 1 e `score` diminui em 2 pontos.

### Tests for User Story 3
- [ ] T022 [P] [US3] Escrever testes de feature para alternância atômica de voto entre favorável e desfavorável em `tests/Feature/CommunityReportVotingTest.php`

### Implementation for User Story 3
- [ ] T023 [US3] Implementar lógica de alternância no `CommunityReportVoteService.php` recalculando contadores e atualizando o registro existente em `community_report_votes`
- [ ] T024 [US3] Atualizar estado reativo no cliente em `ReportVoteButtons.vue` com transição visual otimista instantânea em `resources/js/Components/Reports/ReportVoteButtons.vue`

**Checkpoint**: Alternância atômica entre apoiar e contestar operando sem inconsistência de contadores.

---

## Phase 6: User Story 4 - Remover / Desfazer o Voto Ativo (Priority: P1)

**Goal**: Munícipe clica na mesma opção que já está ativa (ou endpoint DELETE) e o voto é removido, retornando ao estado neutro.

**Independent Test**: Usuário clica novamente na opção já selecionada; verificar exclusão em `community_report_votes`, decremento do contador correspondente e retorno de `user_vote: null`.

### Tests for User Story 4
- [ ] T025 [P] [US4] Escrever testes de feature para cancelamento de voto por clique repetido e por endpoint DELETE em `tests/Feature/CommunityReportVotingTest.php`

### Implementation for User Story 4
- [ ] T026 [US4] Implementar método `removeVote` e lógica de toggle no `CommunityReportVoteService.php`
- [ ] T027 [US4] Implementar método `destroy` no `CommunityReportVoteController.php` em `app/Http/Controllers/CommunityReportVoteController.php`
- [ ] T028 [US4] Ajustar `ReportVoteButtons.vue` para desativar visualmente o botão e zerar a seleção do usuário ao remover o voto em `resources/js/Components/Reports/ReportVoteButtons.vue`

**Checkpoint**: Todas as 4 User Stories P1 concluídas! Ciclo completo de voto, alternância e remoção testado e funcional.

---

## Phase 7: User Story 5 - Histórico e Auditoria de Votações (Priority: P2)

**Goal**: Toda operação de voto (criação, alternância e cancelamento) é persistida em `community_report_vote_histories` com dados de auditoria, preservando a privacidade pública dos cidadãos.

**Independent Test**: Realizar votações consecutivas e inspecionar a tabela `community_report_vote_histories`, confirmando que a API pública não lista os nomes dos votantes.

### Tests for User Story 5
- [ ] T029 [P] [US5] Escrever testes de feature para persistência de logs de auditoria imutáveis com IP e user-agent em `tests/Feature/CommunityReportVotingTest.php`
- [ ] T030 [P] [US5] Escrever testes assegurando que a resposta da API pública não expõe a lista nominal de munícipes votantes em `tests/Feature/CommunityReportVotingTest.php`

### Implementation for User Story 5
- [ ] T031 [US5] Implementar gravação append-only em `CommunityReportVoteHistory` dentro da transação em `app/Services/CommunityReportVoteService.php`
- [ ] T032 [US5] Integrar captura de IP e User-Agent da requisição no `CommunityReportVoteController.php` repassando ao serviço em `app/Http/Controllers/CommunityReportVoteController.php`

**Checkpoint**: Histórico imutável de governança auditável implementado com privacidade comunitária assegurada.

---

## Phase 8: User Story 6 - Visualização Pública de Votos e Restrição a Visitantes (Priority: P2)

**Goal**: Visitantes deslogados visualizam contadores de votos em todos os relatos, mas ao tentar votar recebem HTTP 401 e a interface abre o `AuthDialog`.

**Independent Test**: Fazer requisição não autenticada para `POST /api/reports/{id}/votes` esperando 401; no frontend deslogado, clicar em votar e verificar abertura do modal de login.

### Tests for User Story 6
- [ ] T033 [P] [US6] Escrever testes de feature garantindo bloqueio 401 para requisições de voto não autenticadas e retorno de contadores no feed público em `tests/Feature/CommunityReportVotingTest.php`

### Implementation for User Story 6
- [ ] T034 [US6] Atualizar queries de listagem em `CommunityReportService.php` para carregar `user_vote` contextual quando o usuário estiver autenticado em `app/Services/CommunityReportService.php`
- [ ] T035 [US6] Tratar interceptação de 401 no `ReportVoteButtons.vue` disparando o evento `require-auth` para abrir `AuthDialog` em `resources/js/Pages/Reports/Index.vue` e `resources/js/Pages/Reports/Show.vue`

**Checkpoint**: Visitantes navegam com transparência e são direcionados para login sem quebra de estado.

---

## Phase 9: User Story 7 - Ordenação por Mais Apoiados no Feed (Priority: P3)

**Goal**: Permitir ordenar o feed de relatos pelos "Mais Apoiados" (maior saldo ou maior volume de votos favoráveis).

**Independent Test**: Filtrar listagem com `sort_by=most_supported` e verificar que relatos com maior `score` aparecem primeiro.

### Tests for User Story 7
- [ ] T036 [P] [US7] Escrever testes de feature para ordenação por `sort_by=most_supported` em `tests/Feature/CommunityReportVotingTest.php`

### Implementation for User Story 7
- [ ] T037 [US7] Implementar ordenação por `score DESC, created_at DESC` no método `listReports` em `app/Services/CommunityReportService.php`
- [ ] T038 [US7] Adicionar a opção "Mais Apoiados" no seletor de ordenação de `ReportFilters.vue` em `resources/js/Components/Reports/ReportFilters.vue`

**Checkpoint**: Feed comunitário conta com ordenação por relevância e apoio popular.

---

## Phase 10: Ponderação Territorial & Quórum do RF05 (Cross-Cutting Concern)

**Goal**: Rastrear `is_local_resident` para separar votos de munícipes do próprio bairro e atualizar `local_score` para o quórum de 60%.

- [ ] T039 [P] Escrever testes de feature validando que munícipe de outro bairro tem voto registrado como geral (`is_local_resident: false`) sem alterar `local_score` em `tests/Feature/CommunityReportVotingTest.php`
- [ ] T040 Implementar verificação territorial entre o endereço do munícipe e o endereço do relato no `CommunityReportVoteService.php` para atualizar `local_upvotes_count`, `local_downvotes_count` e `local_score`

---

## Phase 11: Polish & Cross-Cutting Concerns

**Purpose**: Verificação completa de build, regressão e testes ponta a ponta

- [ ] T041 [P] Executar build de produção do frontend com `npm run build` e verificar compatibilidade de estilos e componentes shadcn-vue
- [ ] T042 Executar suíte completa de testes de regressão do backend com `PHP_INI_SCAN_DIR=/etc/php/conf.d:/home/nahid/.config/php php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit` garantindo 100% de sucesso
- [ ] T043 Executar roteiro de validação manual descrito em `specs/005-community-voting/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies
- **Phase 1 (Setup)**: Inicia imediatamente.
- **Phase 2 (Foundational)**: Depende da Phase 1; **bloqueia** todas as User Stories.
- **Phases 3 a 6 (User Stories P1)**: Podem ser executadas em sequência lógica (US1 → US2 → US3 → US4).
- **Phases 7 e 8 (User Stories P2)**: Dependem da conclusão das histórias P1.
- **Phase 9 (User Story P3)**: Depende das fases anteriores.
- **Phase 10 (Ponderação Territorial)**: Integrada ao serviço antes da validação final.
- **Phase 11 (Polish)**: Executada ao final de todas as tarefas.

### Implementation Strategy
1. **MVP Scope (Fases 1, 2 e 3)**: Entrega inicial com voto favorável (apoio) funcional e testável.
2. **Incremento P1 (Fases 4, 5 e 6)**: Entrega de voto desfavorável, alternância e cancelamento.
3. **Incremento P2 (Fases 7 e 8)**: Histórico auditável e integração de visitantes com `AuthDialog`.
4. **Incremento Final (Fases 9, 10 e 11)**: Ordenação por relevância, ponderação territorial e suíte de testes completa.
