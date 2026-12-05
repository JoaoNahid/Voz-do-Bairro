# Implementation Plan: RF05 - Relevância Pública e Quórum de 60% por Bairro

**Branch**: `feature/006-public-relevance-quorum` | **Date**: 2026-11-22 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `specs/006-public-relevance-quorum/spec.md`

## Summary

Implementar a promoção dinâmica de relatos comunitários para a vitrine principal da plataforma com base no alcance do quórum de 60% de apoio dos moradores cadastrados no bairro (RF05). A solução calcula em tempo real o saldo de votos locais em relação à população registrada do bairro, acionando a promoção com selo oficial e piso de 3 votos locais, além de disponibilizar uma vitrine com abas na Home page (`Landing.vue`), endpoint `GET /api/reports/priority` e a barra de progresso visual de quórum (`QuorumProgressBar.vue`).

## Technical Context

**Language/Version**: PHP 8.3 (Laravel 11.x) com tipagem estrita e TypeScript / JavaScript (Vue 3 com Composition API).

**Primary Dependencies**:
- Backend: Laravel 11.x, Eloquent ORM.
- Frontend: Vue 3, Inertia.js, Vite, Tailwind CSS, Radix Vue, `shadcn-vue`, Lucide Vue Next.

**Storage**: PostgreSQL 16 (com SQLite para testes automatizados in-memory).

**Testing**: PHPUnit 11.x (Feature Tests e Unit Tests) e Vitest.

**Target Platform**: Servidor web Linux / Aplicação Web responsiva (desktop e mobile).

**Project Type**: Aplicação Web Full-Stack (Laravel + Inertia/Vue 3).

**Performance Goals**: Recálculo atômico de quórum em < 50ms na transação de voto; carregamento da vitrine prioritária na Home em < 200ms.

**Constraints**:
- Divisor dinâmico baseado na contagem de moradores cadastrados no respectivo bairro.
- Piso de pelo menos 3 votos locais favoráveis para evitar distorções em bairros com pouquíssimos cadastros.
- Usar componentes do `shadcn-vue` para barra de progresso, abas e cards.

**Scale/Scope**: Suporte a dezenas de bairros e milhares de munícipes com indexação estratégica.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **Princípio I (SDD & Token Economy)**: ✅ Passou. Especificação (`spec.md`), pesquisa (`research.md`), modelo de dados (`data-model.md`), contratos (`contracts/`) e guia rápido (`quickstart.md`) criados e auditados.
- **Princípio II (Additive Evolution & Zero Regression)**: ✅ Passou. Novas colunas `is_promoted`, `promoted_at` e `quorum_percentage` adicionadas de forma estritamente aditiva na tabela `community_reports`. Nenhuma quebra de APIs anteriores.
- **Princípio III (Automated Verification & Non-Regression Testing)**: ✅ Passou. Testes de Feature específicos cobrindo promoção aos 60%, piso de 3 votos, despromoção e vitrine na Home planejados em `PublicRelevanceQuorumTest.php`.
- **Princípio IV (Clean Architecture & Design Patterns & shadcn-vue)**: ✅ Passou. Lógica desacoplada no `CommunityReportVoteService`, novo endpoint dedicado `GET /api/reports/priority` e uso de componentes acessíveis do `shadcn-vue`.
- **Princípio V (Social Utility & UN 2030 Agenda)**: ✅ Passou. Concretização da participação cidadã democrática onde a mobilização hiperlocal do bairro ganha voz pública prioritária.

## Project Structure

### Documentation (this feature)

```text
specs/006-public-relevance-quorum/
├── plan.md              # Este arquivo de planejamento
├── research.md          # Pesquisa técnica e decisões de arquitetura
├── data-model.md        # Modelagem de dados, colunas e máquinas de estado
├── quickstart.md        # Guia de validação ponta a ponta executável
├── contracts/
│   └── public-relevance-api.yaml # Especificação OpenAPI 3.0 do endpoint prioritário
└── checklists/
    └── requirements.md  # Checklist de conformidade e qualidade
```

### Source Code (repository root)

```text
app/
├── Http/
│   └── Controllers/
│       └── CommunityReportController.php      # Novo método priority()
├── Models/
│   └── CommunityReport.php                    # Casts de is_promoted, quorum_percentage e scope promoted
└── Services/
    └── CommunityReportVoteService.php         # Recálculo de quórum e gatilho de promoção

database/
└── migrations/
    └── 2026_11_22_000004_add_quorum_and_promotion_to_community_reports_table.php

resources/js/
├── Components/
│   └── Reports/
│       ├── ReportCard.vue                     # Integração de QuorumProgressBar e badge 60%+
│       └── QuorumProgressBar.vue              # Componente de barra de progresso de quórum
└── Pages/
    ├── Landing.vue                            # Vitrine de Demandas Prioritárias da Comunidade
    ├── Reports/
    │   ├── Index.vue                          # Badges nos cards do feed
    │   └── Show.vue                           # Barra de progresso destacada no modal

tests/Feature/
└── PublicRelevanceQuorumTest.php              # Testes completos do RF05
```

**Structure Decision**: Extensão limpa da camada de relatórios existente sem criação de subsistemas desnecessários (princípio YAGNI).

## Complexity Tracking

> Nenhuma violação constitucional identificada. A abordagem utiliza colunas indexadas existentes e adiciona campos leves de estado de promoção e quórum para máxima velocidade de consulta.
