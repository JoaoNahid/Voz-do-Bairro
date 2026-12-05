# Feature Specification: RF05 - Relevância Pública e Quórum de 60% por Bairro

**Feature Branch**: `feature/006-public-relevance-quorum`

**Created**: 2026-11-22

**Status**: Ready for Planning

**Input**: User description: "RF05: Relevância Pública (Quórum de 60%): O sistema calcula dinamicamente o quórum de votos considerando o total de moradores cadastrados no bairro. Quando um relato alcança mais de 60% de votos (saldo local de moradores do bairro), ele é promovido à página principal do sistema como demanda prioritária pública com destaque, selo oficial e barra de progresso de quórum."

## Clarifications

### Session 2026-11-22

- Q: Como o sistema deve determinar o total de moradores do bairro para servir de divisor no cálculo do quórum de 60%? → A: Opção A (Cidadãos Cadastrados no Bairro): O divisor é obtido dinamicamente pela contagem de munícipes cadastrados na plataforma com endereço vinculado ao bairro do relato (`User` com `address.bairro`). Se o bairro possuir menos de 3 moradores cadastrados, o quórum exige no mínimo 3 votos favoráveis locais como piso de consenso participativo.
- Q: Como a seção de "Demandas Prioritárias da Comunidade" deve ser apresentada na página inicial (Home/Landing)? → A: Opção A (Vitrine em Grid/Carrossel Top 6): A seção na página principal (`Landing.vue`) exibe até 6 relatos prioritários em destaque (ordenados pelo maior percentual de quórum e data de promoção recente), renderizados com selo comemorativo de 60%+, barra de progresso e botão de ação direcionando para o feed comunitário.
- Q: Quando uma demanda comunitária que atingiu o quórum de 60% for marcada como "Resolvida", ela deve continuar visível na vitrine da Home? → A: Opção A (Abertas com Aba de Conquistas): A vitrine da Home exibe prioritariamente demandas prioritárias abertas, disponibilizando uma alternância de abas ("Demandas em Aberto" e "Conquistas Atendidas") para demonstrar a efetividade da participação cidadã e o impacto do projeto.
- Q: Como o recálculo do quórum de 60% e a verificação de promoção à página inicial devem ser processados no sistema? → A: Opção A (Síncrono em Tempo Real): O cálculo do percentual de quórum e a verificação do gatilho de promoção ou despromoção são executados de maneira síncrona dentro da transação atômica no `CommunityReportVoteService`, garantindo atualização imediata nos cards e resposta da API sem latência de fila.
- Q: Como o progresso rumo ao quórum de 60% deve ser apresentado visualmente nos cards de relato da comunidade? → A: Opção A (Barra de Progresso com Contagem Restante): No corpo dos cards de relato (`ReportCard.vue`) e na visualização detalhada (`Show.vue`), é exibida uma barra de progresso visual fluida (`QuorumProgressBar.vue`) acompanhada de texto descritivo informando o percentual de quórum atingido e a quantidade exata de apoios locais restantes ("Ex: 40% de 60% alcançados • Faltam 2 apoios do bairro"), que se transforma em selo verde comemorativo com badge oficial quando a meta de 60% é alcançada.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Cálculo Dinâmico do Quórum e Promoção Automática (Priority: P1) 🎯 MVP

Como plataforma comunitária e morador do bairro, desejo que o sistema calcule dinamicamente o percentual de relevância de cada relato com base no saldo de votos de moradores locais (`local_score`) em relação ao total de cidadãos cadastrados no mesmo bairro, promovendo automaticamente o relato a "Demanda Prioritária Pública" assim que o quórum de 60% for atingido.

**Why this priority**: É a regra mestra do RF05 e o principal diferencial extensionista do Voz do Bairro. Transforma relatos pontuais em mandatos coletivos legítimos com respaldo numérico auditável da vizinhança.

**Independent Test**: Criar um bairro com 10 moradores cadastrados e um relato nesse bairro. Ao registrar 6 votos favoráveis de moradores locais (atingindo 60%), verificar que o relato é promovido automaticamente (`is_promoted: true`), recebendo o timestamp de promoção e selo de relevância pública.

**Acceptance Scenarios**:

1. **Given** um relato ativo em um bairro com N moradores cadastrados, **When** o saldo de votos locais (`local_score = local_upvotes - local_downvotes`) dividido pelo total de moradores do bairro atingir 60% (com o piso mínimo de participação satisfeito), **Then** o sistema marca o relato como promovido (`is_promoted: true`), registra a data de promoção (`promoted_at`) e emite sinalização de conquista comunitária.
2. **Given** um relato que alcançou a promoção, **When** qualquer usuário visualiza o card ou detalhes do relato, **Then** um selo de destaque ("Demanda Prioritária - Quórum de 60% Atingido") é renderizado com distinção visual.

---

### User Story 2 - Vitrine de Demandas Prioritárias na Página Inicial (Priority: P1)

Como visitante, morador ou autoridade pública navegando pela página inicial do sistema (Landing/Home), desejo visualizar uma seção de destaque exclusiva com as "Demandas Prioritárias da Comunidade", para identificar instantaneamente quais problemas de infraestrutura possuem consenso e mobilização expressiva dos bairros.

**Why this priority**: Garante visibilidade máxima às demandas mais urgentes da cidade, canalizando a atenção pública e dos órgãos de gestão para as prioridades reais do povo.

**Independent Test**: Acessar a home page (`/`) e verificar se a seção de Demandas Prioritárias é renderizada com os relatos que possuem `is_promoted: true`, exibindo o bairro, a categoria ODS, a porcentagem de quórum atingida e botão direto para visualizar os detalhes.

**Acceptance Scenarios**:

1. **Given** a existência de relatos que atingiram mais de 60% de quórum comunitário no município, **When** qualquer usuário acessa a página inicial (`/`), **Then** a seção "Demandas Prioritárias dos Bairros" é exibida com cards em destaque ordenados pelo maior índice de mobilização comunitária.
2. **Given** que nenhum relato atingiu 60% de quórum ainda, **When** o usuário acessa a página inicial, **Then** a seção exibe um convite encorajador à mobilização ("Nenhuma demanda atingiu o quórum de 60% ainda. Apoie os problemas do seu bairro para promovê-los aqui!").

---

### User Story 3 - Barra de Progresso de Quórum e Meta Comunitária (Priority: P2)

Como morador acompanhando um problema no bairro, desejo visualizar nos cards e na tela de detalhes uma barra de progresso e um indicador numérico mostrando o quórum atual e quanto falta para atingir os 60%, para que eu e meus vizinhos saibamos o quanto precisamos nos engajar para colocar a demanda na página principal.

**Why this priority**: Gera gamificação cívica saudável e senso de urgência comunitária, incentivando o compartilhamento e a adesão de novos vizinhos à plataforma.

**Independent Test**: Visualizar um relato com 3 votos locais em um bairro de 10 pessoas (30% alcançado) e verificar a barra de progresso em 50% do caminho até a meta de 60%, com o texto: "30% de 60% alcançado (faltam 3 apoios locais)".

**Acceptance Scenarios**:

1. **Given** um relato aberto na listagem ou na tela de detalhes, **When** renderizado na interface, **Then** o sistema exibe uma barra de progresso visual indicando o percentual de quórum atual e a quantidade restante de apoios necessários para a promoção.
2. **Given** um relato que já alcançou 60% ou mais, **When** renderizado, **Then** a barra de progresso aparece preenchida em tom verde comemorativo com badge "Meta de 60% Superada!".

---

### User Story 4 - Despromoção Dinâmica e Celebração de Resolução (Priority: P3)

Como sistema de governança democrática, desejo que caso um relato promovido receba contestações legítimas locais suficientes para derrubar o saldo abaixo de 60% (ou caso o número de novos moradores no bairro aumente substancialmente a base de cálculo), o relato seja despromovido dinamicamente da vitrine principal; e caso um relato promovido seja marcado como "Resolvido", ele seja celebrado na home como "Conquista Comunitária Concluída".

**Why this priority**: Preserva a fidelidade matemática contínua e dá transparência aos resultados práticos da mobilização extensionista.

**Independent Test**: Testar relato com 60% que recebe voto desfavorável local, caindo para 55%, verificando que `is_promoted` retorna a `false` e sai da vitrine da home; e testar relato promovido resolvido pelo autor, exibindo selo de vitória comunitária.

**Acceptance Scenarios**:

1. **Given** um relato promovido cujo saldo local caia abaixo de 60% após uma contestação local, **When** o recálculo ocorre, **Then** o sistema remove o status de promoção (`is_promoted: false`) e remove o relato da vitrine principal da Home.
2. **Given** um relato promovido que foi marcado como `resolvido`, **When** exibido na vitrine da Home, **Then** ele recebe o selo comemorativo "Demanda Prioritária Atendida / Resolvida".

---

### Edge Cases

- **Bairros com População Muito Reduzida (Piso Mínimo de Participação)**: Se um bairro tiver apenas 1 ou 2 munícipes cadastrados, 1 voto representaria 100% ou 50%, o que poderia promover demandas sem real consenso coletivo. O sistema DEVE exigir um piso mínimo de pelo menos 3 (três) votos favoráveis de moradores locais para que a regra percentual dos 60% entre em vigor.
- **Divisão por Zero**: Se um relato estiver cadastrado em um bairro onde nenhum morador possui endereço salvo (situação anômala de seed/teste), o quórum é computado como 0% de forma segura sem lançar exceções.
- **Chegada de Novos Moradores no Bairro**: Quando novos munícipes se cadastram e informam seu bairro, a população total do bairro aumenta, o que recalcula naturalmente a base do quórum de todos os relatos daquele bairro.
- **Múltiplos Relatos Promovidos na Home**: Se muitos relatos atingirem 60%, a vitrine da Home exibe os mais relevantes ordenados por percentual de quórum decrescente e data de promoção recente, com carrossel ou paginação responsiva.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O sistema DEVE calcular dinamicamente o quórum de representatividade comunitária de cada relato como: `quorum_percentage = (local_score / total_residents_in_bairro) * 100`, onde `local_score = local_upvotes_count - local_downvotes_count`.
- **FR-002**: O sistema DEVE promover automaticamente o relato à categoria de **Demanda Prioritária Pública** (`is_promoted = true` e `promoted_at = now()`) quando `quorum_percentage >= 60.0%` E `local_upvotes_count >= 3` (piso mínimo de participação).
- **FR-003**: O sistema DEVE despromover automaticamente o relato (`is_promoted = false`) caso o `quorum_percentage` caia abaixo de 60.0% devido a contestações locais ou aumento da população cadastrada do bairro.
- **FR-004**: A página inicial (Home / Landing) DEVE apresentar uma seção de destaque dedicada intitulada **"Demandas Prioritárias da Comunidade"**, exibindo os relatos promovidos com quórum de 60%+.
- **FR-005**: O endpoint da API `GET /api/reports/priority` DEVE retornar a lista pública dos relatos prioritários promovidos, ordenados pelo maior percentual de quórum e data de promoção.
- **FR-006**: Os cards de relato no feed, na home e no modal de detalhes DEVEM exibir o selo de destaque de quórum de 60% quando o relato estiver promovido.
- **FR-007**: Os cards de relato e a tela de detalhes DEVEM exibir uma barra de progresso visual de quórum (`QuorumProgressBar`) indicando a porcentagem atingida em relação à meta de 60% e o número de votos restantes para a promoção.
- **FR-008**: O recálculo de quórum e verificação de promoção DEVEM ser executados de forma atômica no `CommunityReportVoteService` após cada ação de voto (favorável, desfavorável, alternância ou cancelamento).
- **FR-009**: O cadastro de um novo munícipe com endereço em determinado bairro DEVE disparar a atualização da contagem populacional daquele bairro para fins de quórum.
- **FR-010**: Quando uma demanda promovida for marcada como resolvida pelo seu autor, a vitrine da Home DEVE destacar a conquista comunitária com selo especial de "Prioridade Atendida".

### Key Entities *(include if feature involves data)*

- **CommunityReport (Atributos Atualizados de Quórum)**:
  - `is_promoted`: Booleano (default `false`, indexado) indicando se o relato atingiu os 60% e está promovido na página inicial.
  - `promoted_at`: Timestamp (nulo por padrão) registrando a data e hora em que a promoção foi alcançada.
  - `quorum_percentage`: Float/Decimal (calculado ou desnormalizado) indicando o percentual atual de quórum do bairro.
- **NeighborhoodPopulation (Cálculo Populacional por Bairro)**:
  - Total de munícipes cadastrados com endereço no bairro correspondente (`users.address.bairro`).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Promoção ou despromoção atômica em menos de 100ms após a submissão de um voto qualificado.
- **SC-002**: Seção de Demandas Prioritárias na Home carrega e renderiza em menos de 300ms com responsividade total em desktop e mobile.
- **SC-003**: 100% de consistência matemática: nenhum relato com menos de 60% de quórum de moradores locais ou com menos de 3 votos locais é promovido indevidamente.
- **SC-004**: 100% dos munícipes conseguem visualizar claramente o progresso de quórum e quantos apoios locais faltam para a promoção.

## Assumptions

- A contagem de moradores locais utiliza a tabela polimórfica de endereços (`addresses`) associada aos usuários (`User`), filtrando pelo nome do bairro normalizado.
- Os componentes visuais utilizarão a biblioteca `shadcn-vue` (Progress Bar, Badge de destaque com ícone Sparkles/Award, Card estilizado e Carrossel responsivo).
- As demandas prioritárias promovidas na Home possuem link direto para visualização detalhada no modal `Show.vue`.
