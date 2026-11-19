# Technical Research: Criação e Gestão de Relatos Comunitários (community-reports)

**Feature**: `004-community-reports` | **Date**: 2026-11-19  

Este documento consolida as pesquisas técnicas, decisões arquiteturais e padrões de implementação adotados para a especificação do RF03 no projeto **Voz do Bairro**.

---

## 1. Persistência de Localização e Relacionamento Polimórfico

### Decisão
Utilizar o relacionamento polimórfico `MorphOne` no model `CommunityReport` apontando para a tabela existente `addresses`, onde `addressable_type = 'App\\Models\\CommunityReport'` e `addressable_id = report.id`.

### Racional
A tabela `addresses` foi arquitetada na Spec 003 (`2026_11_03_205600_create_addresses_table.php`) exatamente com essa finalidade polimórfica (`addressable_type`, `addressable_id`), unificando campos de CEP, logradouro, número, complemento, bairro, cidade e estado tanto para munícipes quanto para relatos. Isso evita duplicação de esquemas e viabiliza filtros eficientes por bairro (`neighborhood`) via subqueries ou joins diretos.

### Alternativas Consideradas
- **Tabela dedicada `report_addresses`**: Rejeitada porque duplicaria a estrutura de endereço e violaria a decisão polimórfica estabelecida na Constituição e na Spec 003.
- **Campos de endereço embutidos diretamente na tabela `community_reports`**: Rejeitada porque geraria desnormalização desnecessária e impediria o reuso de Services e DTOs de endereço existentes.

---

## 2. Categorização de Demandas Vinculadas às ODS da ONU

### Decisão
Implementar um enum/string restrito para a coluna `category` no PostgreSQL com valores canônicos:
- `ods_03`: Saúde e Bem-estar (lixo acumulado, esgoto a céu aberto, vetores)
- `ods_06`: Água Potável e Saneamento (vazamentos, abastecimento deficiente)
- `ods_09`: Indústria, Inovação e Infraestrutura (asfalto, pontes, calçadas intransitáveis)
- `ods_11`: Cidades e Comunidades Sustentáveis (iluminação pública, praças, áreas de risco)
- `other`: Outros problemas urbanos gerais

### Racional
Atende diretamente ao Princípio V da Constituição do projeto (Social Utility & ODS Alignment). No frontend, cada código ODS possui badge temático com ícone correspondente de `lucide-vue-next` e paleta de cores institucional da ONU.

### Alternativas Consideradas
- **Texto livre para categoria**: Rejeitada porque inviabilizaria a filtragem confiável, agregação estatística e geração de relatórios públicos de impacto social.

---

## 3. Autorização de Operações e Ciclo de Vida do Relato

### Decisão
Implementar uma Policy dedicada `CommunityReportPolicy` no Laravel com métodos:
- `viewAny(?User $user)`: Retorna `true` (listagem pública irrestrita).
- `view(?User $user, CommunityReport $report)`: Retorna `true` (detalhes públicos irrestritos).
- `create(User $user)`: Retorna `true` para qualquer munícipe autenticado.
- `update(User $user, CommunityReport $report)`: Retorna `true` exclusivamente se `$user->id === $report->user_id` e `$report->status === 'aberto'`.
- `resolve(User $user, CommunityReport $report)`: Retorna `true` exclusivamente se `$user->id === $report->user_id` e `$report->status === 'aberto'`.
- `delete(User $user, CommunityReport $report)`: Retorna `true` exclusivamente se `$user->id === $report->user_id` e `$report->status === 'aberto'`.

### Racional
Garante o cumprimento dos requisitos FR-008, FR-011 e SC-004 através de autorização nativa do framework (evitando lógica solta em controllers). Uma vez que um relato é marcado como "resolvido" ou "cancelado", edições textuais são desabilitadas para preservar a integridade histórica.

### Alternativas Consideradas
- **Validação de permissão dentro de Controllers ou Services**: Rejeitada pois viola os padrões de Clean Architecture do Laravel e dificulta a testabilidade isolada.

---

## 4. Estratégia de Rotas Públicas vs Autenticadas

### Decisão
Segregar claramente as rotas de API em `routes/api.php`:
- **Rotas Públicas (sem middleware de autenticação)**:
  - `GET /api/reports`: Listagem paginada com query params (`neighborhood`, `category`, `status`, `search`).
  - `GET /api/reports/{id}`: Detalhes do relato com endereço associado.
  - `GET /api/reports/neighborhoods`: Lista resumida de bairros que possuem relatos para alimentar os selects de filtro.
- **Rotas Protegidas (`auth:sanctum` ou middleware de sessão web)**:
  - `POST /api/reports`: Criação de novo relato (com endereço polimórfico em transação de banco de dados).
  - `GET /api/reports/my-reports`: Listagem paginada das demandas criadas pelo próprio usuário autenticado.
  - `PUT/PATCH /api/reports/{id}`: Edição de dados textuais e categoria.
  - `PATCH /api/reports/{id}/resolve`: Transição de status para `resolvido`.
  - `DELETE /api/reports/{id}`: Cancelamento do relato.

### Racional
Cumpre a clarificação Q3, permitindo acesso transparente para qualquer visitante ou munícipe não logado, enquanto protege de forma segura todas as ações mutativas.

---

## 5. UI/UX com Design System shadcn-vue

### Decisão
Utilizar o ecossistema existente de componentes baseados em Radix Vue e Tailwind CSS:
- Componentes: `Card`, `Badge`, `Button`, `Dialog`, `Input`, `Textarea`, `Select`, `Skeleton` (para loading states).
- Telas/Componentes Vue:
  - `resources/js/Pages/Reports/Index.vue`: Painel público de demandas com barra de filtros (bairro, ODS, status, busca por texto) e listagem em grade responsiva.
  - `resources/js/Pages/Reports/CreateReportDialog.vue` (ou modal/página dedicada): Formulário guiado com integração reativa ao serviço OpenCEP (`CepService`), contagem de caracteres e validações instantâneas.
  - `resources/js/Pages/Reports/Show.vue` (ou `ReportDetailDialog.vue`): Visualização rica dos detalhes da ocorrência com mapa/endereço e badge de status.
  - `resources/js/Pages/Reports/MyReports.vue`: Aba ou painel de gerenciamento das ocorrências do próprio munícipe, com botões para "Marcar como Resolvido", "Editar" ou "Cancelar".

### Racional
Mantém conformidade total com o Princípio IV da Constituição e preserva a identidade visual moderna e consistente estabelecida nas specs 002 e 003.
