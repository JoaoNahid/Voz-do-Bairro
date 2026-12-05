# Tasks: Criação e Gestão de Relatos Comunitários (community-reports)

**Input**: Design documents from `specs/004-community-reports/` (`plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/community-reports-api.yaml`, `quickstart.md`)  
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/`  
**Constitution Alignment**: Testes automatizados implementados para validar regras de negócio e assegurar não-regressão (Princípio III), arquitetura limpa com Form Requests, Services e Policies (Princípio IV) e design system `shadcn-vue`.

---

## Format: `[ID] [P?] [Story] Description with file path`

- **[P]**: Tarefa paralelizada (arquivos independentes sem dependências incompletas)
- **[Story]**: Mapeamento para história de usuário (`[US1]`, `[US2]`, `[US3]`, `[US4]`)
- Todos os caminhos de arquivos são explícitos e canônicos

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Estruturação de banco de dados e rotas base para relatos de infraestrutura

- [X] T001 Criar arquivo de migração da tabela `community_reports` em `database/migrations/2026_11_19_000001_create_community_reports_table.php` contendo `id`, `user_id` (FK users com cascade), `title` (varchar 100), `description` (text), `category` (varchar 20: `ods_03`, `ods_06`, `ods_09`, `ods_11`, `other`), `status` (varchar 20, default `aberto`), `votes_count` (unsigned int, default 0), timestamps e índices em `(status, category)` e `(user_id, status)`
- [X] T002 Executar a migração da tabela `community_reports` no PostgreSQL via `php artisan migrate`

---

## Phase 2: Foundational (Model, Policy & Service Structure)

**Purpose**: Entidades fundamentais e regras de autorização que bloqueiam a implementação das histórias

- [X] T003 [P] Criar o modelo Eloquent `CommunityReport` em `app/Models/CommunityReport.php` com propriedades `$fillable`, relacionamento `user()` (`belongsTo(User::class)`), relacionamento polimórfico `address()` (`morphOne(Address::class, 'addressable')`) e scopes de consulta por bairro e categoria
- [X] T004 [P] Criar a política de autorização `CommunityReportPolicy` em `app/Policies/CommunityReportPolicy.php` implementando regras para `viewAny`, `view`, `create`, `update`, `resolve` e `delete` (restringindo mutações exclusivamente ao autor do relato enquanto status for `aberto`)
- [X] T005 [P] Registrar a relação polimórfica e mapeamento da policy em `app/Providers/AppServiceProvider.php`

**Checkpoint**: Camada de modelo e infraestrutura de permissões pronta; desenvolvimento das histórias de usuário desbloqueado.

---

## Phase 3: User Story 1 - Cadastro de Novo Relato pelo Munícipe (Priority: P1) 🎯 MVP

**Goal**: Munícipe autenticado pode registrar formalmente um problema de infraestrutura urbana vinculado ao endereço polimórfico com validação via CEP.  
**Independent Test**: Submeter `POST /api/reports` com payload válido autenticado e conferir persistência atômica nas tabelas `community_reports` e `addresses`, com status inicial `aberto`.

- [X] T006 [P] [US1] Criar o Form Request `StoreCommunityReportRequest` em `app/Http/Requests/StoreCommunityReportRequest.php` validando `title` (min:5, max:100), `description` (min:10, max:2000), `category` (`in:ods_03,ods_06,ods_09,ods_11,other`) e campos aninhados de `address` (`cep`, `logradouro`, `numero`, `complemento`, `bairro`, `cidade`, `uf`)
- [X] T007 [US1] Criar o serviço de domínio `CommunityReportService` em `app/Services/CommunityReportService.php` com método `createReport(User $user, array $data)` executando transação atômica (`DB::transaction`) para salvar relato e seu endereço polimórfico
- [X] T008 [US1] Criar o controller `CommunityReportController` em `app/Http/Controllers/CommunityReportController.php` implementando o método `store` que invoca `CommunityReportService` e retorna HTTP 201 com dados do relato
- [X] T009 [US1] Registrar a rota de criação `POST /api/reports` protegida por autenticação em `routes/api.php`
- [X] T010 [P] [US1] Implementar o componente de diálogo/modal de criação `CreateReportDialog.vue` em `resources/js/Pages/Reports/CreateReportDialog.vue` utilizando `shadcn-vue` (Dialog, Form, Input, Textarea, Select, Button) com busca automática OpenCEP e contador de caracteres
- [X] T011 [US1] Implementar o teste automatizado de Feature em `tests/Feature/CommunityReportCreationTest.php` validando criação bem-sucedida (HTTP 201), integridade do endereço na tabela `addresses`, bloqueio de usuários não autenticados (HTTP 401) e validações de campos obrigatórios (HTTP 422)

**Checkpoint**: User Story 1 completamente funcional e testável de forma independente (MVP da funcionalidade).

---

## Phase 4: User Story 2 - Listagem e Filtragem Pública de Demandas por Bairro (Priority: P1)

**Goal**: Qualquer cidadão ou visitante pode visualizar publicamente as demandas comunitárias com filtros reativos por bairro, categoria ODS e status.  
**Independent Test**: Acessar `GET /api/reports` sem credenciais de autenticação, aplicar filtros por bairro e categoria e validar resposta paginada e badges informativos.

- [X] T012 [P] [US2] Implementar os métodos `index` e `neighborhoods` em `app/Http/Controllers/CommunityReportController.php` suportando paginação, ordenação cronológica decrescente e filtros por `neighborhood`, `category`, `status` e `search`
- [X] T013 [US2] Registrar as rotas públicas de leitura `GET /api/reports` e `GET /api/reports/neighborhoods` (sem middleware de autenticação) em `routes/api.php`
- [X] T014 [P] [US2] Criar o componente de card de demanda `ReportCard.vue` em `resources/js/Components/Reports/ReportCard.vue` com badge temático de ODS, badge de status, bairro, data formatada e contagem de votos
- [X] T015 [P] [US2] Criar o componente de barra de filtros `ReportFilters.vue` em `resources/js/Components/Reports/ReportFilters.vue` com seletor de bairros, tabs/pills de categorias ODS, select de status e input de busca textual
- [X] T016 [US2] Implementar a página principal de relatos `Index.vue` em `resources/js/Pages/Reports/Index.vue` integrando filtros reativos, grade paginada de cards, estado vazio amigável e botão de abertura do `CreateReportDialog`
- [X] T017 [US2] Implementar o teste automatizado de Feature em `tests/Feature/CommunityReportPublicListingTest.php` validando acesso público sem login, filtros por bairro e categoria ODS, busca por palavra-chave e formato de paginação

**Checkpoint**: User Stories 1 e 2 operacionais, permitindo cadastrar e navegar publicamente pelas demandas dos bairros.

---

## Phase 5: User Story 3 - Visualização Pública Detalhada do Relato (Priority: P2)

**Goal**: Munícipes ou visitantes podem abrir os detalhes completos de uma ocorrência sem barreira de login para entender o contexto do problema.  
**Independent Test**: Acessar `GET /api/reports/{id}` e validar retorno de todos os dados do relato, nome do autor, categoria ODS e endereço completo.

- [X] T018 [US3] Implementar o método `show` em `app/Http/Controllers/CommunityReportController.php` carregando o relato com autor (`user:id,name`) e endereço polimórfico (`address`)
- [X] T019 [US3] Registrar a rota pública de detalhes `GET /api/reports/{id}` em `routes/api.php`
- [X] T020 [P] [US3] Criar o componente de visualização detalhada `Show.vue` em `resources/js/Pages/Reports/Show.vue` (ou dialog modal de detalhes) exibindo título, descrição completa, identificação da ODS, endereço com ponto de referência e status
- [X] T021 [US3] Implementar o teste automatizado de Feature em `tests/Feature/CommunityReportShowTest.php` validando visualização pública (HTTP 200) e tratamento de relato inexistente (HTTP 404)

**Checkpoint**: Visualização detalhada de ocorrências validada e integrada à listagem.

---

## Phase 6: User Story 4 - Gestão dos Próprios Relatos pelo Munícipe Autor (Priority: P3)

**Goal**: O munícipe autor pode gerenciar suas próprias ocorrências cadastradas, alterando dados enquanto aberto, marcando como resolvido quando o problema for sanado ou cancelando.  
**Independent Test**: Como autor, acionar `PUT /api/reports/{id}`, `PATCH /api/reports/{id}/resolve` e `DELETE /api/reports/{id}`; como usuário terceiro, validar que as mesmas rotas retornam HTTP 403 Forbidden.

- [X] T022 [P] [US4] Criar o Form Request `UpdateCommunityReportRequest` em `app/Http/Requests/UpdateCommunityReportRequest.php` validando atualização de título, descrição e categoria
- [X] T023 [US4] Implementar métodos `myReports`, `update`, `resolve` e `destroy` em `app/Http/Controllers/CommunityReportController.php` utilizando autorização via `CommunityReportPolicy` (`$this->authorize`)
- [X] T024 [US4] Registrar as rotas de gerenciamento `GET /api/reports/my-reports`, `PUT /api/reports/{id}`, `PATCH /api/reports/{id}/resolve` e `DELETE /api/reports/{id}` protegidas por autenticação em `routes/api.php`
- [X] T025 [P] [US4] Criar a página de gestão `MyReports.vue` em `resources/js/Pages/Reports/MyReports.vue` listando as ocorrências do autor com botões de ação ("Editar", "Marcar como Resolvido", "Cancelar") e badges de status
- [X] T026 [US4] Implementar o teste automatizado de Feature em `tests/Feature/CommunityReportManagementTest.php` cobrindo listagem das próprias demandas, edição por autor, bloqueio de terceiros com HTTP 403, transição para status `resolvido` e impedimento de edição em relatos já resolvidos

**Checkpoint**: Ciclo de vida completo do relato comunitário autogerido finalizado e protegido.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Integração visual de navegação, validação de build e garantia de não-regressão

- [X] T027 [P] Atualizar a barra de navegação global em `resources/js/Components/Navbar.vue` adicionando o link de acesso rápido para "Relatos do Bairro" (`/reports`)
- [X] T028 Executar a compilação de produção dos assets frontend via `npm run build` e validar ausência de erros de build ou tipos
- [X] T029 Executar a suíte completa de testes automatizados do PHPUnit via `vendor/bin/phpunit` garantindo 100% de sucesso e zero regressões
- [X] T030 Executar os cenários de validação manual do guia `specs/004-community-reports/quickstart.md` contra os servidores de desenvolvimento

---

## Dependencies & Execution Order

### Phase Dependencies
- **Setup (Phase 1)**: Sem dependências externas; inicia imediatamente.
- **Foundational (Phase 2)**: Depende da Phase 1 (migração executada). **Bloqueia** todas as histórias de usuário.
- **User Story 1 (Phase 3)**: Depende da Phase 2. MVP funcional principal.
- **User Story 2 (Phase 4)**: Depende da Phase 2 (consome modelos e dados gerados pelo US1).
- **User Story 3 (Phase 5)**: Depende da Phase 2 e consome rotas de detalhes.
- **User Story 4 (Phase 6)**: Depende da Phase 2 e da estrutura de controle de acesso (`CommunityReportPolicy`).
- **Polish (Phase 7)**: Depende de todas as histórias concluídas.

```mermaid
flowchart TD
    P1[Phase 1: Setup - Migração] --> P2[Phase 2: Foundational - Models & Policies]
    P2 --> US1[Phase 3: User Story 1 - Criação de Relato MVP]
    P2 --> US2[Phase 4: User Story 2 - Listagem Pública e Filtros]
    P2 --> US3[Phase 5: User Story 3 - Visualização Detalhada]
    P2 --> US4[Phase 6: User Story 4 - Gestão do Autor & Resolução]
    US1 --> Polish[Phase 7: Polish & Não-Regressão]
    US2 --> Polish
    US3 --> Polish
    US4 --> Polish
```

---

## Parallel Opportunities

- **Phase 2**: `CommunityReport` model (T003), `CommunityReportPolicy` (T004) e `AppServiceProvider` (T005) podem ser desenvolvidos em paralelo.
- **User Story 1**: Form Request (T006) e Componente Dialog de Frontend (T010) podem ser implementados em paralelo antes da integração do Controller.
- **User Story 2**: Componentes `ReportCard.vue` (T014) e `ReportFilters.vue` (T015) podem ser criados em paralelo.
- **User Stories 2, 3 e 4**: Podem ter seus componentes e endpoints desenvolvidos simultaneamente após a conclusão da Phase 2.

---

## Implementation Strategy (MVP First)

1. **Sprint 1 (Fundação + MVP)**: Completar Phase 1, Phase 2 e Phase 3 (US1). Validação: Munícipe autenticado consegue criar um relato com endereço polimórfico persistido no PostgreSQL.
2. **Sprint 2 (Transparência Pública)**: Completar Phase 4 (US2) e Phase 5 (US3). Validação: Qualquer morador ou visitante navega pelas demandas do bairro sem login.
3. **Sprint 3 (Governança Autogerida & Conclusão)**: Completar Phase 6 (US4) e Phase 7 (Polish). Validação: Autor resolve ou cancela sua demanda, suíte de testes 100% verde e build aprovado.
