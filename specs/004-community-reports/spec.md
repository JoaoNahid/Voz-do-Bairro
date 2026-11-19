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

### User Story 2 - Listagem e Filtragem de Demandas por Bairro (Priority: P1)

Como um munícipe autenticado ou cidadão, desejo visualizar a lista de todos os relatos cadastrados em um determinado bairro com opções de filtro por categoria (ODS) e status, para que eu possa acompanhar quais problemas já foram reportados e evitar relatos duplicados.

**Why this priority**: A visibilidade das demandas existentes é crucial para a conscientização comunitária e para que moradores identifiquem problemas comuns antes de cadastrar novos.

**Independent Test**: Pode ser testado de forma independente acessando a tela de listagem de relatos, selecionando um bairro, conferindo a exibição paginada dos cards com título, bairro, categoria, data e status, aplicando filtros por categoria e status e verificando a atualização reativa da lista.

**Acceptance Scenarios**:

1. **Given** uma lista de relatos cadastrados, **When** o usuário acessa o painel de relatos, **Then** o sistema exibe por padrão os relatos do bairro do usuário (com seletor para consultar outros bairros), ordenados pelos mais recentes e apresentando badges com a categoria ODS, status atual e data de publicação.
2. **Given** a listagem de relatos, **When** o usuário seleciona um filtro por categoria específica (ex: ODS 06 - Água Potável e Saneamento), **Then** a lista exibe exclusivamente os relatos pertencentes à categoria selecionada.
3. **Given** a listagem de relatos, **When** o usuário busca por palavra-chave no título ou descrição, **Then** o sistema filtra em tempo real as ocorrências correspondentes.
4. **Given** um bairro recém-cadastrado sem nenhum relato cadastrado, **When** o usuário acessa a listagem daquele bairro, **Then** o sistema exibe um estado vazio (empty state) amigável convidando o munícipe a registrar a primeira demanda.

---

### User Story 3 - Visualização Detalhada do Relato (Priority: P2)

Como um munícipe, desejo abrir e visualizar os detalhes completos de um relato específico, para compreender em profundidade a gravidade do problema, sua localização exata, histórico e status atual.

**Why this priority**: Permite que vizinhos e lideranças locais conheçam a fundo o contexto do relato para fundamentar o debate e sua futura votação de relevância comunitária.

**Independent Test**: Pode ser testado clicando em um card de relato na listagem e validando que a tela ou modal de detalhes renderiza todas as informações completas: título, autor (nome do munícipe), endereço completo, descrição textual, categoria ODS com ícone e cores temáticas e status.

**Acceptance Scenarios**:

1. **Given** um munícipe visualizando a lista de relatos, **When** ele clica em um relato específico, **Then** o sistema carrega a visualização detalhada com todos os dados da demanda e seu endereço associado.
2. **Given** um identificador de relato inexistente ou removido, **When** acessado diretamente pela URL, **Then** o sistema exibe uma mensagem 404 amigável com opção clara de retorno à listagem.

---

### User Story 4 - Gestão dos Próprios Relatos pelo Munícipe Autor (Priority: P3)

Como munícipe autor de um relato, desejo poder visualizar a lista das minhas próprias demandas cadastradas e editá-las ou cancelá-las enquanto o relato estiver aberto, para corrigir informações incorretas ou sinalizar que a situação já foi sanada.

**Why this priority**: Garante autonomia ao cidadão para manter a integridade das informações que ele próprio submeteu à plataforma.

**Independent Test**: Pode ser testado criando um relato pelo usuário A, acessando a aba "Meus Relatos", acionando a edição de título/descrição e salvando as alterações, confirmando a atualização no banco de dados e na interface.

**Acceptance Scenarios**:

1. **Given** um munícipe autor de um relato com status "aberto", **When** ele acessa o relato e escolhe editar, **Then** o sistema permite alterar título, descrição e categoria, persistindo os novos dados.
2. **Given** um usuário que NÃO é o autor do relato, **When** tentar acionar a rota de edição ou exclusão do relato, **Then** o sistema bloqueia a ação retornando erro de autorização (HTTP 403 Forbidden).
3. **Given** o autor de um relato aberto, **When** ele solicita o cancelamento do relato com confirmação, **Then** o status é alterado para "cancelado" ou o registro é excluído logicamente.

---

### Edge Cases

- **Queda de conectividade na consulta de CEP do endereço da ocorrência**: Se a API de CEP falhar ou demorar, o munícipe deve poder preencher manualmente os campos de logradouro, bairro e cidade sem ser bloqueado.
- **Relato com descrição muito longa**: O sistema deve impor um limite seguro de até 2.000 caracteres com contador visual de caracteres no formulário.
- **Tentativa de criação simultânea/duplicada**: Prevenção de múltiplos envios por cliques seguidos no botão de submeter (desativação temporária do botão durante o envio com spinner de carregamento).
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
- **FR-008**: O sistema DEVE garantir que apenas o munícipe autor do relato possa editar ou cancelar seu próprio relato enquanto o status for "aberto".
- **FR-009**: O sistema DEVE permitir que o munícipe registre relatos em qualquer bairro do município atendido (Pouso Alegre / MG), associando o relato ao endereço e bairro específico da ocorrência, independentemente do bairro residencial cadastrado no perfil do munícipe.
- **FR-010**: O sistema DEVE focar no MVP v1 exclusivamente nos dados textuais e endereço polimórfico estruturado do relato, postergando o upload e armazenamento de fotos/mídias comprobatórias para uma iteração posterior.

---

### Key Entities *(include if feature involves data)*

- **CommunityReport (Relato Comunitário)**:
  - `id`: Identificador único (bigint increment ou UUID).
  - `user_id`: Chave estrangeira referenciando o munícipe autor (`users.id`).
  - `title`: Título conciso da ocorrência (string, até 100 caracteres).
  - `description`: Descrição detalhada do problema (text).
  - `category`: Categoria temática alinhada às ODS (string enum: `ods_03`, `ods_06`, `ods_09`, `ods_11`, `other`).
  - `status`: Situação do relato (`aberto`, `em_analise`, `resolvido`, `cancelado`).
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
- **SC-004**: Munícipes não conseguem editar ou excluir relatos criados por outros usuários, assegurado por autorização rigorosa com políticas (Policies) do Laravel.
- **SC-005**: 100% das categorias de relatos estão mapeadas para os Objetivos de Desenvolvimento Sustentável (ODS) correspondentes, mantendo conformidade com o propósito extensionista do projeto.

---

## Assumptions

- Munícipes que criam relatos já possuem cadastro completo e autenticado na plataforma (conforme implementado na spec `003-user-auth-profile`).
- O serviço de busca de CEP (OpenCEP) já integrado na spec anterior será reutilizado para preenchimento de endereço da ocorrência, mantendo fallback de digitação manual.
- A contagem de votos (`votes_count`) é inicializada em 0 para garantir compatibilidade imediata com a futura especificação de votação comunitária e quórum de 60% (RF04 e RF05).
- A interface de usuário adotará rigorosamente a biblioteca de componentes `shadcn-vue` (Button, Card, Input, Textarea, Select, Badge, Dialog) e Tailwind CSS, conforme a Constituição do projeto.
- O suporte a fotos/anexos de mídia será introduzido em uma spec incremental posterior sem impacto na estrutura base criada no MVP v1.
