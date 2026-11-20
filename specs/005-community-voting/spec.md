# Feature Specification: RF04 - Votação Comunitária de Relatos

**Feature Branch**: `feature/005-community-voting`

**Created**: 2026-11-20

**Status**: Ready for Planning

**Input**: User description: "RF04: Votação Comunitária: Usuários podem votar em relatórios criados por outros vizinhos para expressar concordância e prioridade."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Apoiar um Relato Comunitário (Priority: P1)

Como munícipe autenticado, desejo votar em um relato de problema de infraestrutura registrado por outro vizinho no meu bairro, para que eu possa manifestar concordância, demonstrar que o problema também me afeta e aumentar a relevância da demanda perante a comunidade e o poder público.

**Why this priority**: É o cerne do RF04 e da participação cidadã na plataforma. Sem o mecanismo de apoio/voto, os relatos permanecem como manifestações individuais sem termômetro de priorização coletiva.

**Independent Test**: Pode ser testado autenticando um usuário A, navegando até um relato criado pelo usuário B, acionando o botão de apoio e confirmando que o contador incrementa em +1 e o botão assume o estado visual de "Apoiado".

**Acceptance Scenarios**:

1. **Given** um munícipe autenticado visualizando a listagem ou detalhes de um relato ativo criado por outro morador do seu bairro no qual ainda não votou, **When** ele clica no botão "Apoiar", **Then** o sistema registra o voto, incrementa o contador de votos em 1 e exibe o botão com destaque de apoio ativo.
2. **Given** um munícipe autenticado visualizando um relato, **When** o voto é computado com sucesso, **Then** o sistema exibe uma notificação visual (Toast) confirmando que o apoio foi registrado.

---

### User Story 2 - Remover Apoio / Desfazer Voto (Priority: P1)

Como munícipe autenticado que já apoiou um relato, desejo ter a opção de retirar meu voto caso o problema tenha sido resolvido por meios próprios ou caso eu tenha votado por engano, mantendo os dados da comunidade fidedignos.

**Why this priority**: A reversibilidade da ação garante integridade aos dados e proporciona flexibilidade de controle ao cidadão.

**Independent Test**: Pode ser testado acionando o botão de apoio em um relato já votado pelo usuário atual, verificando se o contador decrementa em -1 e o botão retorna ao estado neutro inicial.

**Acceptance Scenarios**:

1. **Given** um munícipe autenticado visualizando um relato que já apoiou previamente, **When** ele clica novamente no botão de apoio ("Apoiado"), **Then** o sistema remove o voto, decrementa o contador em 1 e atualiza o estado visual do botão para o estado neutro.
2. **Given** a remoção bem-sucedida do apoio, **When** a interface atualiza, **Then** uma mensagem suave informa que o apoio foi removido.

---

### User Story 3 - Tentativa de Voto por Visitante Não Autenticado (Priority: P2)

Como visitante não autenticado (visitante/anônimo), desejo visualizar a quantidade de apoios dos relatos da comunidade e, ao tentar votar, ser orientado de forma clara a me cadastrar ou entrar no sistema.

**Why this priority**: Garante a transparência pública dos dados de prioridade e orienta a conversão de novos munícipes sem quebrar a usabilidade.

**Independent Test**: Pode ser testado como visitante deslogado clicando no botão de apoio em qualquer relato e confirmando a abertura da janela de autenticação/login sem registro indevido de voto.

**Acceptance Scenarios**:

1. **Given** um visitante não autenticado na plataforma, **When** ele visualiza os cards de relato, **Then** ele enxerga o número atualizado de apoios em cada relato.
2. **Given** um visitante não autenticado, **When** ele clica no botão de apoiar um relato, **Then** o sistema impede a ação no backend (401), exibe o diálogo de autenticação/login e preserva a visualização da página.

---

### User Story 4 - Ordenação por Mais Apoiados na Comunidade (Priority: P3)

Como munícipe navegando pelo feed de problemas do bairro, desejo ordenar ou filtrar os relatos pelos "Mais Apoiados", para identificar rapidamente quais são as demandas mais urgentes e prioritárias apontadas pela vizinhança.

**Why this priority**: Facilita a visualização consolidada das demandas públicas de maior impacto coletivo.

**Independent Test**: Pode ser testado selecionando a opção de ordenação "Mais Apoiados" nos filtros do feed e verificando que a listagem é reordenada de forma decrescente pelo número de votos.

**Acceptance Scenarios**:

1. **Given** a tela de listagem de relatos comunitários com múltiplos relatos contendo diferentes contagens de votos, **When** o usuário escolhe a ordenação por "Mais Apoiados", **Then** a lista exibe primeiro os relatos com maior contagem de votos.

---

### Edge Cases

- **Tentativa de Votar no Próprio Relato**: O criador do relato já possui seu interesse manifestado na criação. Se tentar votar no próprio relato, o sistema rejeita a operação com mensagem amigável: *"Você é o autor deste relato e já manifestou seu apoio ao criá-lo."*
- **Voto Concorrente / Duplicado**: Se o mesmo usuário submeter requisições paralelas de voto para o mesmo relato, o sistema e o banco de dados garantem restrição de unicidade (`user_id` + `community_report_id`), impedindo votos duplicados e mantendo o contador integro.
- **Relato Inativo ou Resolvido**: Se um relato estiver com status `resolved` ou `archived`, o botão de votação deve permanecer visível apenas para leitura histórica, desabilitando novas votações ou remoções de votos.
- **Votação Interbairros**: O munícipe deve pertencer ao mesmo bairro do relato para registrar seu voto como morador local, reforçando o caráter hiperlocal da representatividade comunitária e a base de cálculo de quórum.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O sistema DEVE permitir que qualquer munícipe autenticado registre 1 (um) voto de apoio a qualquer relato ativo criado no seu bairro por outro morador.
- **FR-002**: O sistema DEVE garantir que um usuário NUNCA consiga votar mais de uma vez no mesmo relato (chave única de voto por usuário e relato).
- **FR-003**: O sistema DEVE permitir que o usuário desfaça (remova) o seu voto de apoio previamente concedido a qualquer momento enquanto o relato estiver aberto.
- **FR-004**: O sistema DEVE impedir que o autor de um relato vote no próprio relato, retornando feedback claro na interface e validação estrita no backend.
- **FR-005**: O sistema DEVE manter atualizado o contador consolidado de votos de cada relato (`votes_count`), refletindo adições e remoções de votos de forma atômica.
- **FR-006**: A API e a interface DEVEM indicar de forma reativa para o usuário autenticado se ele já apoiou cada relato (`has_voted: boolean`).
- **FR-007**: Visitantes não autenticados DEVEM conseguir visualizar o total de votos de cada relato, mas DEVEM ser impedidos de votar, sendo convidados a fazer login através do diálogo de autenticação.
- **FR-008**: O sistema DEVE disponibilizar opção de ordenação no feed de relatos para classificar por maior número de apoios ("Mais Apoiados").

### Key Entities *(include if feature involves data)*

- **CommunityReportVote**: Representa o voto/apoio unitário registrado por um cidadão a um relato.
  - Atributos: `id`, `community_report_id` (relacionamento com o relato), `user_id` (relacionamento com o cidadão votante), `created_at`, `updated_at`.
  - Restrições: Índice único composto em `(community_report_id, user_id)` para impedir duplicidade no nível de banco de dados.
- **CommunityReport (Agregação)**:
  - Atributo atualizado: `votes_count` (inteiro positivo mantido sincronizado).
  - Propriedade contextual calculada: `has_voted` (verdadeiro se o usuário requisitante autenticado possui voto ativo neste relato).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Ação de votar ou remover voto reflete na interface em menos de 500ms, com feedback visual imediato e sem recarregar a página.
- **SC-002**: Zero duplicidade de votos: 100% das tentativas de votos repetidos pelo mesmo usuário são rejeitadas e auditadas sem corrupção de contagem.
- **SC-003**: 100% de precisão na contagem exibida no card da listagem e na página de detalhes do relato.
- **SC-004**: Usuários não autenticados são devidamente redirecionados para a tela/modal de login em 100% das tentativas de votação direta.

## Assumptions

- O usuário já possui cadastro e endereço com bairro definido conforme implementado na especificação `003-user-auth-profile`.
- A estrutura de relatos comunitários implementada na especificação `004-community-reports` serve como base direta para a vinculação dos votos.
- O cálculo do quórum de 60% para destaque na home page (RF05) utilizará a contagem e os registros desta entidade de votos como fonte de dados primordial.
- Componentes visuais do botão de apoio e badges de votação utilizarão o ecossistema `shadcn-vue` (Button, Badge, Tooltip) conforme a Constituição do Projeto.
