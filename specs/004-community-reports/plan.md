# Implementation Plan: Criação e Gestão de Relatos Comunitários (community-reports)

**Branch**: `feature/004-community-reports` | **Date**: 2026-11-19 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/004-community-reports/spec.md`

---

## Summary

Esta funcionalidade implementa o núcleo operacional do **Voz do Bairro** (RF03), permitindo que munícipes relatem formalmente problemas de infraestrutura urbana em qualquer bairro de Pouso Alegre/MG e acompanhem publicamente as demandas comunitárias existentes.

A arquitetura abrange:
1. **Modelagem Relacional e Polimórfica**: Criação da entidade `CommunityReport` integrada à tabela existente `addresses` via polimorfismo (`MorphOne`), assegurando validação de CEP e geolocalização por bairro.
2. **Alinhamento com as ODS da ONU**: Categorização estruturada (`ods_03`, `ods_06`, `ods_09`, `ods_11`, `other`) com identificação visual temática.
3. **Acesso Público Aberto & Transparência Cívica**: Listagem e detalhes de relatos disponíveis publicamente para visitantes e munícipes sem necessidade de autenticação para leitura.
4. **Governança Autogerida & Autorização Rigorosa**: Política dedicada (`CommunityReportPolicy`) garantindo que apenas o autor original possa editar, resolver ou cancelar seu relato enquanto aberto.
5. **Interface Moderna com `shadcn-vue`**: Painel reativo com filtros dinâmicos, cards informativos de demanda e formulário guiado com busca de CEP.

---

## Technical Context

**Language/Version**: PHP 8.2+ (PHP 8.5.6 ativo no ambiente) e TypeScript 5+ / JavaScript (Node.js 24.14+)  
**Primary Dependencies**: Laravel Framework 11.x, Vue.js 3.5+, Radix Vue, Tailwind CSS 3.4+, Lucide Icons (`lucide-vue-next`), Guzzle/Laravel HTTP Client  
**Storage**: PostgreSQL 16 (ambiente de produção e container de desenvolvimento local via Docker) com migrações incrementais auditáveis via Eloquent  
**Testing**: PHPUnit com testes de Feature cobrindo criação de relatos, persistência polimórfica de endereço, filtros públicos e autorização de ciclo de vida  
**Target Platform**: Aplicação Web responsiva para navegadores modernos em desktop e mobile  
**Project Type**: Monólito Web Fullstack (Laravel API/Web Routing + Vue 3 SPA/Components via Vite)  
**Performance Goals**: Listagem paginada de relatos p95 < 150ms; criação atômica de relato e endereço < 200ms  
**Constraints**: 
- Aderência estrita à tipagem forte do PHP (`declare(strict_types=1);`)
- Validações de entrada estritamente encapsuladas em Form Requests dedicados (`StoreCommunityReportRequest`, `UpdateCommunityReportRequest`)
- Uso obrigatório de componentes do design system `shadcn-vue` (Button, Card, Badge, Dialog, Input, Textarea, Select)
- Não-regressão nas funcionalidades existentes de autenticação e landing page  
**Scale/Scope**: Catálogo de ocorrências cobrindo todos os bairros de Pouso Alegre (área piloto); 5 endpoints principais de API e 3 views/componentes principais de interface.

---

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Princípio Constitucional | Status | Justificativa / Validação |
|---|:---:|---|
| **I. Spec-Driven Development & Token Economy** | **PASS** | Todas as decisões técnicas, modelos e contratos de API estão formalizados em `spec.md`, `research.md`, `data-model.md`, `contracts/` e `quickstart.md` antes da geração de código. |
| **II. Additive Evolution & Zero Regression** | **PASS** | A nova entidade `CommunityReport` se acopla de forma aditiva à tabela polimórfica `addresses` sem modificar a estrutura de usuários (`User`) ou quebrar a autenticação existente. |
| **III. Automated Verification** | **PASS** | Testes automatizados de Feature do Laravel validarão criação, listagem pública, filtros por ODS/bairro e restrições de permissão do autor. |
| **IV. Clean Architecture & shadcn-vue** | **PASS** | Regras isoladas em Actions/Services e Policies; interface construída com primitivas acessíveis do Radix Vue e Tailwind CSS (`shadcn-vue`). |
| **V. Social Utility & ODS Alignment** | **PASS** | Relatos categorizados estritamente pelas ODS 3, 6, 9 e 11 da ONU, promovendo engajamento comunitário transparente e sem privilégios indevidos entre cidadãos. |

---

## Project Structure

### Documentation (this feature)

```text
specs/004-community-reports/
├── spec.md              # Especificação de requisitos funcionais e clarificações
├── checklists/          # Checklist de qualidade de requisitos
│   └── requirements.md
├── plan.md              # Este plano de implementação
├── research.md          # Fase 0: Consolidação de decisões arquiteturais
├── data-model.md        # Fase 1: Modelagem relacional e polimórfica (CommunityReport + Address)
├── contracts/           # Fase 1: Especificação OpenAPI dos endpoints
│   └── community-reports-api.yaml
├── quickstart.md        # Fase 1: Guia prático de execução e validação
└── tasks.md             # Fase 2: Gerado pelo comando /speckit-tasks
```

### Source Code (repository root)

```text
app/
├── Http/
│   ├── Controllers/
│   │   └── CommunityReportController.php   # Index (público), Show (público), Store, Update, Resolve, Destroy, MyReports, Neighborhoods
│   └── Requests/
│       ├── StoreCommunityReportRequest.php # Validação de criação e endereço polimórfico
│       └── UpdateCommunityReportRequest.php # Validação de atualização de relato
├── Models/
│   └── CommunityReport.php                 # Model com casts, morphOne(Address), belongsTo(User)
├── Policies/
│   └── CommunityReportPolicy.php           # Permissões do autor para update, resolve e delete
└── Services/
    └── CommunityReportService.php          # Lógica transacional de criação e atualização de endereço

database/
└── migrations/
    └── 2026_11_19_000001_create_community_reports_table.php

resources/
└── js/
    ├── Components/
    │   └── Reports/
    │       ├── ReportCard.vue              # Card individual com badges ODS, status e autor
    │       └── ReportFilters.vue           # Barra de filtros reativos (bairro, ODS, status, busca)
    └── Pages/
        └── Reports/
            ├── Index.vue                   # Painel público de demandas comunitárias
            ├── CreateReportDialog.vue      # Dialog/modal de cadastro com OpenCEP
            ├── Show.vue                    # Visualização detalhada da demanda
            └── MyReports.vue               # Gestão das próprias ocorrências pelo munícipe

routes/
└── api.php                                 # Rotas públicas e protegidas de relatos
```

**Structure Decision**: Monólito Web padrão Laravel + Vue 3 seguindo a convenção oficial do projeto, adicionando o domínio de `CommunityReport` sem alterar estruturas pré-existentes.

---

## Complexity Tracking

*Nenhuma violação identificada. Todas as soluções propostas utilizam recursos nativos e enxutos do Laravel e Vue 3 sem sobre-engenharia.*
