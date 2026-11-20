# Feature Specification: RF04 - Votação Comunitária de Relatos (Apoio, Contestação e Histórico)

**Feature Branch**: `feature/005-community-voting`

**Created**: 2026-11-20

**Status**: Draft

**Input**: User description: "RF04: Votação Comunitária: Usuários podem votar em relatórios criados por outros vizinhos para expressar concordância e prioridade. O sistema deve suportar votos favoráveis (apoio) e desfavoráveis (contestação), com alternância de voto (ao mudar de favorável para desfavorável, desconta do favorável e soma no desfavorável), remoção/cancelamento de voto e histórico completo de votações para auditoria via tabela relacional."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Votar Favorável em um Relato Comunitário (Priority: P1)

Como munícipe autenticado, desejo votar como "Favorável" (apoiar) em um relato criado por outro vizinho no meu bairro, expressando concordância com a demanda para aumentar sua prioridade e relevância pública.

**Why this priority**: É a forma primordial de validação coletiva de um problema urbano, sinalizando ao poder público quais demandas afetam positivamente a comunidade.

**Independent Test**: Usuário autenticado clica no botão "Favorável" (apoio): o contador de votos favoráveis incrementa em +1, o botão assume o estado ativo e o saldo geral é atualizado.

**Acceptance Scenarios**:

1. **Given** um munícipe autenticado visualizando um relato ativo no qual ainda não votou, **When** ele clica no botão de voto "Favorável", **Then** o sistema registra o voto favorável, incrementa `upvotes_count` em 1, atualiza o saldo líquido e ativa visualmente o indicador favorável.
2. **Given** a confirmação do voto favorável, **When** a interface atualiza, **Then** um toast confirma o apoio registrado.

---

### User Story 2 - Votar Desfavorável em um Relato Comunitário (Priority: P1)

Como munícipe autenticado, desejo votar como "Desfavorável" (contestar) em um relato quando identificar que a demanda não reflete a realidade do bairro, é improcedente ou prejudica a vizinhança, expressando minha discordância de forma transparente.

**Why this priority**: Permite que a comunidade autorregule os relatos, evitando falsas priorizações ou demandas que não representem o consenso da vizinhança.

**Independent Test**: Usuário autenticado clica no botão "Desfavorável" (contestação): o contador de votos desfavoráveis incrementa em +1, o botão desfavorável fica em destaque e o saldo geral é recalculado.

**Acceptance Scenarios**:

1. **Given** um munícipe autenticado visualizando um relato ativo no qual ainda não votou, **When** ele clica no botão de voto "Desfavorável", **Then** o sistema registra o voto desfavorável, incrementa `downvotes_count` em 1, atualiza o saldo líquido e ativa visualmente o indicador desfavorável.
2. **Given** a confirmação do voto desfavorável, **When** a interface atualiza, **Then** um toast confirma a contestação registrada.

---

### User Story 3 - Alternar Entre Voto Favorável e Desfavorável (Priority: P1)

Como munícipe autenticado que já votou previamente em um relato, desejo poder mudar meu voto (de favorável para desfavorável ou vice-versa) caso eu mude de opinião após acompanhar o desenrolar da discussão comunitária.

**Why this priority**: Garante consistência de dados em tempo real, sem necessidade de excluir manualmente antes de registrar nova opção.

**Independent Test**: Usuário com voto "Favorável" ativo clica em "Desfavorável": o contador de favoráveis decrementa em -1, o de desfavoráveis incrementa em +1, o estado ativo migra para desfavorável e o histórico registra a transição.

**Acceptance Scenarios**:

1. **Given** um munícipe autenticado que possui voto "Favorável" ativo em um relato, **When** ele clica na opção "Desfavorável", **Then** o sistema decrementa `upvotes_count` em 1, incrementa `downvotes_count` em 1, altera o estado do voto ativo do usuário para `unfavorable` e registra a mudança no histórico de votos.
2. **Given** um munícipe autenticado que possui voto "Desfavorável" ativo em um relato, **When** ele clica na opção "Favorável", **Then** o sistema decrementa `downvotes_count` em 1, incrementa `upvotes_count` em 1, altera o estado do voto ativo para `favorable` e registra a mudança no histórico de votos.

---

### User Story 4 - Remover / Desfazer o Voto Ativo (Priority: P1)

Como munícipe autenticado que já votou (favorável ou desfavorável), desejo retirar meu voto clicando novamente sobre a mesma opção ativa, retornando ao estado neutro de abstenção.

**Why this priority**: Liberdade do munícipe de revogar seu posicionamento a qualquer momento enquanto o relato estiver aberto.

**Independent Test**: Usuário clica sobre a opção atualmente ativa (ex: clica em "Favorável" quando já estava favorável): o sistema anula o voto, decrementa a contagem correspondente em -1, retorna o estado visual para neutro e grava o cancelamento no histórico.

**Acceptance Scenarios**:

1. **Given** um munícipe autenticado com voto ativo ("Favorável" ou "Desfavorável"), **When** ele clica novamente sobre a opção já selecionada, **Then** o sistema remove o voto ativo, decrementa a respectiva contagem, atualiza o saldo e registra o evento de cancelamento no histórico.

---

### User Story 5 - Histórico e Rastreabilidade de Votos (Priority: P2)

Como administrador ou sistema de governança do Voz do Bairro, desejo que toda ação de votação (criação, alternância e cancelamento) seja registrada em um histórico com timestamp e identificação do usuário, para fins de auditoria, métricas de engajamento e prevenção de fraudes.

**Why this priority**: Evita manipulações, fornece base estatística para a evolução dos relatos e assegura transparência auditável em conformidade com o princípio de Governança Comunitária.

**Independent Test**: Registrar, alterar e remover votos em um relato e verificar se a tabela de histórico armazena cada uma das operações em ordem cronológica com dados de usuário, relato, tipo de evento e timestamp.

**Acceptance Scenarios**:

1. **Given** uma ação de voto realizada por um munícipe autenticado, **When** a operação é efetivada no banco de dados, **Then** um registro de auditoria é inserido na tabela de histórico contendo `user_id`, `community_report_id`, tipo de voto/ação (`favorable`, `unfavorable`, `cancelled`) e a data/hora exata do evento.

---

### User Story 6 - Visualização Pública de Votos e Restrição a Visitantes (Priority: P2)

Como visitante deslogado, desejo ver a quantidade de votos favoráveis, desfavoráveis e o saldo de cada relato no feed e nos detalhes, mas ser impedido de votar diretamente até me autenticar.

**Why this priority**: Transparência comunitária para qualquer cidadão aliada à segurança de que somente cidadãos autenticados participam da votação.

**Independent Test**: Como visitante deslogado, abrir a listagem de relatos, conferir os números de votos e clicar em votar; o sistema deve interceptar a ação com HTTP 401 e exibir a janela de login/cadastro.

**Acceptance Scenarios**:

1. **Given** um visitante deslogado, **When** ele navega pelos relatos, **Then** ele visualiza os contadores de votos favoráveis e desfavoráveis.
2. **Given** um visitante deslogado, **When** ele clica no botão de voto favorável ou desfavorável, **Then** a requisição é bloqueada, o modal de autenticação é exibido e nenhum voto é registrado.

---

### Edge Cases

- **Tentativa de Votar no Próprio Relato**: O criador do relato não pode votar (nem a favor nem contra) no relato de sua própria autoria. A interface desabilita os botões de ação para o autor e o backend rejeita com status 403 / mensagem: *"Você é o autor deste relato e não pode votar nele."*
- **Concorrência e Duplicação**: Duas requisições simultâneas do mesmo usuário são tratadas com integridade transacional e restrição única no banco (`community_report_id`, `user_id`), garantindo que apenas uma seja aplicada e o histórico reflita o estado consistente.
- **Relato Fechado/Resolvido**: Relatos com status `resolved` ou `archived` não aceitam novos votos, alternâncias ou remoções; a contagem permanece em modo somente leitura.
- **Voto por Munícipe de Bairro Diferente**: Se restrito territorialmente, moradores de outros bairros recebem mensagem informativa amigável explicando que a votação é restrita a moradores do bairro do relato.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O sistema DEVE permitir que munícipes autenticados registrem voto **favorável** (apoio) ou **desfavorável** (contestação) em qualquer relato comunitário ativo criado por outros munícipes no seu bairro.
- **FR-002**: Cada munícipe DEVE possuir no máximo 1 (um) voto ativo por relato a qualquer momento, sendo esse voto do tipo `favorable` ou `unfavorable`.
- **FR-003**: Ao votar na opção contrária ao voto ativo atual (ex: de favorável para desfavorável), o sistema DEVE atômica e simultaneamente descontar 1 da contagem anterior e somar 1 na nova contagem escolhida, atualizando o saldo do relato.
- **FR-004**: Ao clicar na mesma opção de voto que já está ativa, o sistema DEVE desconsiderar/remover o voto ativo, decrementando a contagem correspondente e retornando o status do usuário no relato para neutro (`null`).
- **FR-005**: O sistema DEVE impedir estritamente que o autor de um relato registre qualquer voto (favorável ou desfavorável) no seu próprio relato.
- **FR-006**: O sistema DEVE registrar um histórico cronológico e imutável de todas as ações de votação (voto favorável, voto desfavorável, alternância e cancelamento), armazenando referências ao munícipe, ao relato, à ação realizada e à data/hora.
- **FR-007**: O sistema DEVE manter contadores consolidados na entidade do relato: `upvotes_count` (votos favoráveis), `downvotes_count` (votos desfavoráveis) e `score` (saldo: upvotes - downvotes).
- **FR-008**: As consultas de relatos para o usuário autenticado DEVEM retornar o estado corrente do seu voto no relato: `user_vote: 'favorable' | 'unfavorable' | null`.
- **FR-009**: Visitantes não autenticados DEVEM conseguir visualizar os contadores de votos favoráveis, desfavoráveis e o saldo, mas DEVEM ser impedidos de votar, sendo direcionados ao diálogo de login/cadastro.
- **FR-010**: O feed de relatos DEVE disponibilizar opções de ordenação por "Mais Apoiados" (maior saldo ou maior volume de votos favoráveis).

### Key Entities *(include if feature involves data)*

- **CommunityReportVote (Estado Atual do Voto)**:
  - Tabela relacional que conecta o munícipe ao relato, mantendo o voto atualmente ativo.
  - Atributos: `id`, `community_report_id` (chave estrangeira), `user_id` (chave estrangeira), `vote_type` (`favorable` ou `unfavorable`), `created_at`, `updated_at`.
  - Restrição: Chave única composta em `(community_report_id, user_id)`.
- **CommunityReportVoteHistory (Histórico e Auditoria de Votações)**:
  - Tabela relacional imutável de log de eventos para auditoria, transparência e métricas temporais.
  - Atributos: `id`, `community_report_id` (chave estrangeira), `user_id` (chave estrangeira), `action` (`favorable`, `unfavorable`, `cancelled`), `previous_action` (opcional: voto anterior para auditoria de transição), `ip_address` (para auditoria de segurança), `created_at`.
- **CommunityReport (Agregação)**:
  - Atributos atualizados: `upvotes_count` (total de votos favoráveis ativos), `downvotes_count` (total de votos desfavoráveis ativos), `score` (saldo líquido calculado ou mantido: `upvotes_count - downvotes_count`).
  - Atributo contextual na API: `user_vote` (`'favorable' | 'unfavorable' | null`).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: O processamento de voto, alternância ou cancelamento ocorre em menos de 500ms, com feedback visual imediato nos cards e detalhes do relato.
- **SC-002**: 100% de precisão matemática e atomicidade nas contagens: a soma de `upvotes_count` e `downvotes_count` corresponde exatamente à quantidade de registros ativos na tabela de votos.
- **SC-003**: 100% das transições de voto (criação, alternância e cancelamento) são auditadas e persistidas na tabela de histórico com integridade referencial.
- **SC-004**: Zero votos duplicados: nenhuma colisão de concorrência é permitida pela restrição de unicidade por usuário e relato.
- **SC-005**: Visitantes não autenticados têm taxa de 100% de bloqueio com direcionamento para autenticação amigável.

## Assumptions

- O cidadão possui endereço e bairro cadastrados conforme o módulo de autenticação (`003-user-auth-profile`).
- O modelo e tabela de relatos implementados em `004-community-reports` serão estendidos com os contadores de votos e o relacionamento com as tabelas de votos e histórico.
- Os componentes visuais utilizarão a biblioteca `shadcn-vue` (Botões de Upvote/Downvote com ícones intuitivos como ArrowUp / ArrowDown ou ThumbsUp / ThumbsDown, Badges de contagem e Tooltip explicativo) respeitando o princípio de acessibilidade e design system da Constituição.
- O cálculo do quórum de 60% (RF05) utilizará a contagem de votos favoráveis (`upvotes_count`) em relação aos moradores do bairro.
