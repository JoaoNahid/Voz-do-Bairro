# Feature Specification: Criação e Gestão de Relatos Comunitários de Infraestrutura (community-reports)

**Feature Branch**: `feature/004-community-reports`  
**Created**: 2026-11-19  
**Status**: Ready for Planning  
**Input**: User description: "RF03: Criação de Reports - Munícipes autenticados podem relatar problemas de infraestrutura local para o seu respectivo bairro, com título, descrição, categoria vinculada às ODS da ONU, endereço polimórfico e visualização detalhada das demandas."

## Clarifications

### Session 2026-11-19

- **Q1: Escopo Territorial do Relato (Localização)**: O munícipe pode registrar relatos exclusivamente dentro do seu próprio bairro cadastrado no perfil, ou pode registrar relatos em qualquer bairro de Pouso Alegre?
  - **A1 (Opção B)**: Qualquer bairro do município. O munícipe autenticado pode registrar ocorrências em qualquer bairro atendido pelo município (Pouso Alegre/MG), vinculando o relato ao bairro específico onde o problema ocorreu, mesmo que divirja do seu bairro residencial de cadastro.
- **Q2: Inclusão de Fotos/Evidências no MVP v1**: O envio de fotos/anexos comprobatórios (até 3 fotos) deve ser incluído já nesta versão inicial do relato, ou o MVP v1 deve focar nos dados textuais e endereço, postergando o upload de imagens?
  - **A2 (Opção B)**: Apenas texto e endereço no MVP v1. O escopo da primeira versão do RF03 foca na entrega ágil e sólida de título, descrição, categoria ODS e endereço polimórfico estruturado. O upload e exibição de fotos comprobatórias fica postergado para uma iteração posterior.
- **Q3: Acesso Público de Leitura aos Relatos**: Visitantes não autenticados podem visualizar a listagem e os detalhes dos relatos dos bairros, ou o sistema deve exigir login prévio até mesmo para leitura?
  - **A3 (Opção A)**: Visualização pública aberta. Qualquer visitante (mesmo sem cadastro ou sem sessão ativa) pode navegar livremente pela listagem de relatos, filtrar por bairro e categoria e abrir a visualização detalhada de cada ocorrência. A autenticação é obrigatória exclusivamente para registrar novas ocorrências, gerenciar os próprios relatos e interagir nas futuras votações comunitárias.
- **Q4: Transição de Estado para 'Resolvido'**: Quem possui permissão para alterar a situação de um relato para "resolvido" (`resolvido`) na plataforma?
  - **A4 (Opção A)**: Apenas o próprio munícipe autor. No modelo comunitário autogerido, o munícipe autor que cadastrou a demanda é quem tem a autonomia para alterar a situação do relato para "resolvido" quando o problema for sanado, além de poder marcá-lo como "cancelado". Usuários terceiros não podem alterar o status do relato de outro morador.

---

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Cadastro de Novo Relato de Infraestrutura pelo Munícipe (Priority: P1)

Como um munícipe autenticado, desejo relatar um problema de infraestrutura urbana ocorrido no município informando título, descrição, categoria temática (ODS) e o endereço da ocorrência, para que a demanda seja registrada formalmente e possa receber o apoio e visibilidade da comunidade do bairro afetado.

**Why this priority**: A criação de relatos é o núcleo funcional (core business) do Voz do Bairro. Sem o registro de ocorrências, os fluxos subsequentes de votação comunitária e quórum público não podem existir.

**Independent Test**: Pode ser testado de forma independente por um munícipe autenticado preenchendo o formulário de novo relato com dados válidos, endereço com CEP validado e submetendo a requisição, verificando se o relato é persistido com status inicial "aberto" e associado ao endereço polimórfico correto.

**Acceptance Scenarios**:

1. **Given** um munícipe autenticado no formulário de novo relato, **When** ele preenche o título, seleciona a categoria/ODS correspondente, insere uma descrição detalhada e informa o endereço do problema (com busca automática via CEP ou reaproveitando o endereço residencial), **Then** o sistema valida os dados e cria o relato com status "aberto".
2. **Given** um visitante não autenticado tentando acessar o formulário ou rota de criação de relatos, **When** tentar submeter ou carregar a página de criação, **Then** o sistema bloqueia o acesso e redireciona para a tela de login.
3. **Given** um munícipe enviando o formulário com campos obrigatórios vazios ou inválidos (ex.: título com menos de 5 caracteres ou sem categoria), **Then** o sistema recusa a persistência e exibe mensagens de validação amigáveis no formulário.
4. **Given** um munícipe preenchendo a localização da demanda, **When** informa o CEP da ocorrência em qualquer bairro atendido, **Then** o sistema consulta o serviço de CEP, preenche automaticamente logradouro, bairro, cidade e estado, permitindo informar número e ponto de referência.

---

### User Story 2 - Listagem e Filtragem Pública de Demandas por Bairro (Priority: P1)

Como um munícipe autenticado ou cidadão visitante, desejo visualizar publicamente a lista de todos os relatos cadastrados em um determinado bairro com opções de filtro por categoria (ODS) e status, para que eu possa acompanhar quais problemas já foram reportados e evitar relatos duplicados.

**Why this priority**: A visibilidade pública e transparente das demandas existentes é crucial para a conscientização comunitária e para que moradores e cidadãos identifiquem problemas comuns antes de cadastrar novos.

**Independent Test**: Pode ser testado de forma independente acessando a tela pública de listagem de relatos sem estar autenticado, selecionando um bairro, conferindo a exibição paginada dos cards com título, bairro, categoria, data e status, aplicando filtros por categoria e status e verificando a atualização reativa da lista.

**Acceptance Scenarios**:

1. **Given** um visitante não autenticado ou munícipe logado no painel público de relatos, **When** o usuário acessa o painel, **Then** o sistema exibe os relatos disponíveis ordenados pelos mais recentes e apresentando badges com a categoria ODS, status atual e data de publicação, sem exigir login prévio.
2. **Given** a listagem de relatos, **When** o usuário seleciona um filtro por categoria específica (ex: ODS 06 - Água Potável e Saneamento), **Then** a lista exibe exclusivamente os relatos pertencentes à categoria selecionada.
3. **Given** a listagem de relatos, **When** o usuário busca por palavra-chave no título ou descrição, **Then** o sistema filtra em tempo real as ocorrências correspondentes.
4. **Given** um bairro recém-cadastrado sem nenhum relato cadastrado, **When** o usuário acessa a listagem daquele bairro, **Then** o sistema exibe um estado vazio (empty state) amigável convidando o munícipe a registrar a primeira demanda (com botão que solicita login se o usuário for visitante).

---

### User Story 3 - Visualização Pública Detalhada do Relato (Priority: P2)

Como um munícipe ou visitante, desejo abrir e visualizar os detalhes completos de um relato específico sem barreira de login, para compreender em profundidade a gravidade do problema, sua localização exata, histórico e status atual.

**Why this priority**: Permite que vizinhos, lideranças comunitárias e visitantes conheçam a fundo o contexto do relato para fundamentar o debate público.

**Independent Test**: Pode ser testado clicando em um card de relato na listagem (mesmo em modo anônimo) e validando que a tela ou modal de detalhes renderiza todas as informações completas: título, autor (nome do munícipe), endereço completo, descrição textual, categoria ODS com ícone e cores temáticas e status.

**Acceptance Scenarios**:

1. **Given** qualquer usuário (visitante anônimo ou munícipe logado) visualizando a lista de relatos, **When** ele clica em um relato específico, **Then** o sistema carrega a visualização detalhada com todos os dados da demanda e seu endereço associado sem exigir login.
2. **Given** um identificador de relato inexistente ou removido, **When** acessado diretamente pela URL, **Then** o sistema exibe uma mensagem 404 amigável com opção clara de retorno à listagem pública.

---

### User Story 4 - Gestão dos Próprios Relatos pelo Munícipe Autor (Edição, Resolução e Cancelamento) (Priority: P3)

Como munícipe autor de um relato, desejo poder visualizar a lista das minhas próprias demandas cadastradas, editá-las enquanto o relato estiver aberto, marcá-las como "resolvido" quando o problema for sanado ou cancelá-las se necessário, para manter a comunidade atualizada com a realidade do bairro.

**Why this priority**: Garante autonomia ao cidadão para gerenciar o ciclo de vida da demanda que ele próprio submeteu à plataforma, consolidando o modelo comunitário autogerido.

**Independent Test**: Pode ser testado criando um relato pelo usuário A, acessando a aba "Meus Relatos", acionando a edição de campos enquanto aberto, marcando como "resolvido" e verificando a mudança imediata de status no banco de dados e nos cards públicos.

**Acceptance Scenarios**:

1. **Given** um munícipe autor de um relato com status "aberto", **When** ele acessa o relato e escolhe editar, **Then** o sistema permite alterar título, descrição e categoria, persistindo os novos dados.
2. **Given** um munícipe autor de um relato aberto, **When** ele clica na ação de marcar como resolvido com confirmação, **Then** o sistema atualiza o status para "resolvido" e exibe o badge correspondente de demanda concluída.
3. **Given** um munícipe autor de um relato aberto, **When** ele solicita o cancelamento do relato com confirmação, **Then** o status é alterado para "cancelado" ou o registro é excluído logicamente.
4. **Given** um usuário que NÃO é o autor do relato, **When** tentar acionar a rota de edição, resolução ou cancelamento do relato, **Then** o sistema bloqueia a ação retornando erro de autorização (HTTP 403 Forbidden).

---

### Edge Cases

- **Queda de conectividade na consulta de CEP do endereço da ocorrência**: Se a API de CEP falhar ou demorar, o munícipe deve poder preencher manualmente os campos de logradouro, bairro e cidade sem ser bloqueado.
- **Relato com descrição muito longa**: O sistema deve impor um limite seguro de até 2.000 caracteres com contador visual de caracteres no formulário.
- **Tentativa de criação simultânea/duplicada**: Prevenção de múltiplos envios por cliques seguidos no botão de submeter (desativação temporária do botão durante o envio com spinner de carregamento).
- **Tentativa de edição de relato já resolvido ou cancelado**: Se o relato já estiver como "resolvido" ou "cancelado", o sistema bloqueia novas edições textuais, mantendo o histórico inalterado.
- **Relato com endereço fora do município piloto**: Se o CEP apontar para município fora da área de abrangência, o sistema alerta o munícipe mantendo a flexibilidade da fase piloto.

---

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O sistema DEVE permitir que apenas usuários autenticados cadastrem novos relatos de infraestrutura.
- **FR-002**: O sistema DEVE exigir no cadastro do relato: título (mínimo 5, máximo 100 caracteres), descrição detalhada (mínimo 10, máximo 2.000 caracteres), categoria temática vinculada às ODS da ONU e endereço da ocorrência.
- **FR-003**: O sistema DEVE persistir o endereço do relato utilizando a tabela polimórfica `addresses` (`addressable_type` e `addressable_id`), preenchida com CEP, logradouro, número, complemento, bairro, cidade e estado.
- **FR-004**: O sistema DEVE categorizar os relatos com base nas ODS da ONU:
  - ODS 03: Saúde e Bem-estar (ex: lixo acumulado, esgoto a céu aberto, vetores)
  - ODS 06: Água Potável e Saneamento (ex: vazamento de água na via pública, falta d'água crônica)
  - ODS 09: Indústria, Inovação e Infraestrutura (ex: buracos no asfalto, calçadas intransitáveis, pontes danificadas)
  - ODS 11: Cidades e Comunidades Sustentáveis (ex: iluminação pública queimada, áreas de risco, praças degradadas)
  - Outros / Infraestrutura Geral
- **FR-005**: O sistema DEVE atribuir automaticamente o status inicial "aberto" para novos relatos criados.
- **FR-006**: O sistema DEVE disponibilizar listagem paginada dos relatos, com ordenação padrão pelos mais recentes e filtros por bairro, categoria ODS e status.
- **FR-007**: O sistema DEVE disponibilizar endpoint e visualização dos detalhes de cada relato, exibindo autor, data de publicação, status, categoria ODS com identidade visual correspondente e endereço completo da ocorrência.
- **FR-008**: O sistema DEVE garantir que apenas o munícipe autor do relato possa editar suas informações enquanto o status for "aberto", bem como transicionar seu status para "resolvido" (quando o problema for sanado) ou "cancelado". Terceiros não possuem permissão para alterar dados ou status de relatos alheios.
- **FR-009**: O sistema DEVE permitir que o munícipe registre relatos em qualquer bairro do município atendido (Pouso Alegre / MG), associando o relato ao endereço e bairro específico da ocorrência, independentemente do bairro residencial cadastrado no perfil do munícipe.
- **FR-010**: O sistema DEVE focar no MVP v1 exclusivamente nos dados textuais e endereço polimórfico estruturado do relato, postergando o upload e armazenamento de fotos/mídias comprobatórias para uma iteração posterior.
- **FR-011**: O sistema DEVE disponibilizar as rotas de listagem (`GET /api/reports`) e detalhes de relatos (`GET /api/reports/{id}`) como rotas públicas e abertas (sem exigência de autenticação para leitura), protegendo com autenticação via middleware as operações de escrita (`POST /api/reports`), atualização (`PUT/PATCH /api/reports/{id}`), transição de status/cancelamento (`PATCH/DELETE /api/reports/{id}`) e listagem das próprias ocorrências cadastradas pelo munícipe (`GET /api/reports/my-reports`).

---

### Key Entities *(include if feature involves data)*

- **CommunityReport (Relato Comunitário)**:
  - `id`: Identificador único (bigint increment ou UUID).
  - `user_id`: Chave estrangeira referenciando o munícipe autor (`users.id`).
  - `title`: Título conciso da ocorrência (string, até 100 caracteres).
  - `description`: Descrição detalhada do problema (text).
  - `category`: Categoria temática alinhada às ODS (string enum: `ods_03`, `ods_06`, `ods_09`, `ods_11`, `other`).
  - `status`: Situação do relato (`aberto`, `resolvido`, `cancelado`).
  - `votes_count`: Contador de votos da comunidade (integer, default 0, base para RF04/RF05).
  - `created_at` / `updated_at`: Timestamps de auditoria.
- **Address (Endereço Polimórfico - já existente)**:
  - `addressable_type`: `App\Models\CommunityReport`
  - `addressable_id`: ID do relato associado
  - `zip_code`, `street`, `number`, `complement`, `neighborhood`, `city`, `state`

---

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Munícipes autenticados conseguem preencher e submeter um novo relato de infraestrutura em menos de 2 minutos utilizando o preenchimento automático de endereço via CEP.
- **SC-002**: A tela de listagem de relatos carrega as demandas do bairro com paginação em menos de 1 segundo para um volume de até 500 relatos.
- **SC-003**: 100% dos relatos criados possuem endereço polimórfico devidamente validado e associado na tabela `addresses`.
- **SC-004**: Munícipes não conseguem editar, resolver ou cancelar relatos criados por outros usuários, assegurado por autorização rigorosa com políticas (Policies) do Laravel.
- **SC-005**: 100% das categorias de relatos estão mapeadas para os Objetivos de Desenvolvimento Sustentável (ODS) correspondentes, mantendo conformidade com o propósito extensionista do projeto.
- **SC-006**: Qualquer visitante anônimo consegue acessar a listagem e os detalhes de qualquer relato sem ser bloqueado ou redirecionado para a tela de autenticação.

---

## Assumptions

- Munícipes que criam relatos já possuem cadastro completo e autenticado na plataforma (conforme implementado na spec `003-user-auth-profile`).
- O serviço de busca de CEP (OpenCEP) já integrado na spec anterior será reutilizado para preenchimento de endereço da ocorrência, mantendo fallback de digitação manual.
- A contagem de votos (`votes_count`) é inicializada em 0 para garantir compatibilidade imediata com a futura especificação de votação comunitária e quórum de 60% (RF04 e RF05).
- A interface de usuário adotará rigorosamente a biblioteca de componentes `shadcn-vue` (Button, Card, Input, Textarea, Select, Badge, Dialog) e Tailwind CSS, conforme a Constituição do projeto.
- O suporte a fotos/anexos de mídia será introduzido em uma spec incremental posterior sem impacto na estrutura base criada no MVP v1.
