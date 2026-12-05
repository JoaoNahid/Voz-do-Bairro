# Implementation Plan: RF04 - Votação Comunitária de Relatos

**Branch**: `feature/005-community-voting` | **Date**: 2026-11-22 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `specs/005-community-voting/spec.md`

## Summary

Implementar o sistema de votação comunitária em relatos de infraestrutura urbana (RF04), permitindo que munícipes autenticados manifestem apoio ("Favorável") ou contestação ("Desfavorável") em relatos do seu ou de outros bairros com atualização atômica e em tempo real. A solução adota votação híbrida/ponderada com rastreamento territorial (`is_local_resident`), prevenindo duplicidade de votos, permitindo alternância e cancelamento de votos, e mantendo uma tabela relacional de histórico e auditoria imutável, além de componentes reativos no frontend utilizando `shadcn-vue`.

## Technical Context

**Language/Version**: PHP 8.3 (Laravel 11.x) com `declare(strict_types=1);` e TypeScript / JavaScript (Vue.js 3.5 com Composition API).

**Primary Dependencies**:
- Backend: Laravel Framework 11.x, Eloquent ORM.
- Frontend: Vue 3, Inertia.js, Vite, Tailwind CSS, Radix Vue, `shadcn-vue`, Lucide Vue Next, Axios.

**Storage**: PostgreSQL 16 (com SQLite para testes automatizados in-memory).

**Testing**: PHPUnit 11.x (Feature Tests e Unit Tests) e Vitest/Vue Test Utils.

**Target Platform**: Servidor web Linux / Aplicação Web responsiva (desktop e mobile).

**Project Type**: Aplicação Web Full-Stack Monolítica Moderna (Laravel + Inertia/Vue 3).

**Performance Goals**: Processamento de voto e feedback visual em < 500ms; suporte a concorrência sem race conditions em contadores de relatos.

**Constraints**:
- Transações atômicas de banco de dados (`DB::transaction`) com lock pessimista para evitar dessincronização de contadores.
- Restrição estrita de unicidade `(community_report_id, user_id)` na tabela `community_report_votes`.
- Não expor identidade pública dos votantes na API pública (privacidade comunitária).
- Usar design system do `shadcn-vue` para botões e contadores interativos.

**Scale/Scope**: Mapeamento de múltiplos bairros, milhares de munícipes e votos concorrentes com agregação eficiente.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **Princípio I (SDD & Token Economy)**: ✅ Passou. Especificação (`spec.md`), pesquisa (`research.md`), modelo de dados (`data-model.md`), contratos (`contracts/`) e guia rápido (`quickstart.md`) criados e auditados antes do código de produção.
- **Princípio II (Additive Evolution & Zero Regression)**: ✅ Passou. Novas tabelas `community_report_votes` e `community_report_vote_histories` adicionadas sem quebrar migrações anteriores de `community_reports`. Endpoints anteriores mantidos e estendidos aditivamente.
- **Princípio III (Automated Verification & Non-Regression Testing)**: ✅ Passou. Testes automatizados cobrindo votos favoráveis, desfavoráveis, alternância, cancelamento, bloqueio do autor, restrição de visitantes e ponderação territorial planejados.
- **Princípio IV (Clean Architecture & Design Patterns & shadcn-vue)**: ✅ Passou. Lógica de votação isolada em `CommunityReportVoteService` e `CommunityReportVotePolicy`; validação com Form Requests dedicados; componentes visuais baseados no ecossistema `shadcn-vue`.
- **Princípio V (Social Utility & UN 2030 Agenda)**: ✅ Passou. Fortalecimento da democracia participativa e governança comunitária nos bairros, com privacidade e proteção a retaliações entre vizinhos.

## Project Structure

### Documentation (this feature)

```text
specs/005-community-voting/
├── plan.md              # Este arquivo de planejamento
├── research.md          # Pesquisa técnica e decisões de arquitetura
├── data-model.md        # Modelagem de dados, ERD e máquinas de estado
├── quickstart.md        # Guia de validação ponta a ponta executável
├── contracts/
│   └── community-voting-api.yaml # Especificação OpenAPI 3.0 dos endpoints
└── checklists/
    └── requirements.md  # Checklist de conformidade e qualidade
```

### Source Code (repository root)

```text
app/
├── Http/
│   ├── Controllers/
│   │   └── CommunityReportVoteController.php # Controller REST para votos
│   └── Requests/
│       └── StoreCommunityReportVoteRequest.php # Validação de payload
├── Models/
│   ├── CommunityReport.php                    # Relacionamentos com votos e contadores
│   ├── CommunityReportVote.php                # Modelo do estado atual do voto
│   └── CommunityReportVoteHistory.php         # Modelo do log imutável de histórico
├── Policies/
│   └── CommunityReportVotePolicy.php          # Autorização (bloqueio do autor, visitante)
└── Services/
    └── CommunityReportVoteService.php         # Lógica de negócio e transações de contagem

database/
└── migrations/
    ├── 2026_11_22_000001_add_vote_counters_to_community_reports_table.php
    ├── 2026_11_22_000002_create_community_report_votes_table.php
    └── 2026_11_22_000003_create_community_report_vote_histories_table.php

resources/js/
├── Components/
│   └── Reports/
│       ├── ReportCard.vue                     # Integração dos botões de voto 👍 / 👎
│       └── ReportVoteButtons.vue              # Componente reutilizável de botões shadcn
└── Pages/
    ├── Reports/
    │   ├── Index.vue                          # Feed de relatos com ordenação e reatividade
    │   └── Show.vue                           # Visualização detalhada do relato e votação

tests/Feature/
└── CommunityReportVotingTest.php              # Suíte completa de testes de votação
```

**Structure Decision**: Monolito modular Laravel + Inertia/Vue 3 com Services dedicados para lógica transacional pesada, mantendo o padrão já estabelecido nas features 003 e 004.

## Complexity Tracking

> Nenhuma violação constitucional identificada. O uso de duas tabelas relacionais dedicadas (uma para o estado atual único e outra para histórico append-only) atende diretamente aos requisitos de performance de consulta e integridade de auditoria.
