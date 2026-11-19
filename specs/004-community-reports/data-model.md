# Data Model: Criação e Gestão de Relatos Comunitários (community-reports)

**Feature**: `004-community-reports` | **Date**: 2026-11-19  

Este documento define o modelo de dados, relacionamentos, regras de integridade e ciclo de vida da funcionalidade de relatos comunitários (RF03) na plataforma **Voz do Bairro**.

---

## 1. Diagrama Entidade-Relacionamento (ERD)

```mermaid
erDiagram
    users ||--o{ community_reports : "autor de"
    users ||--o| addresses : "reside em"
    community_reports ||--|| addresses : "localizado em"

    users {
        bigint id PK
        string name
        string email
        string password
        timestamp created_at
        timestamp updated_at
    }

    community_reports {
        bigint id PK
        bigint user_id FK "users.id"
        string title "max 100"
        text description "max 2000"
        string category "ods_03, ods_06, ods_09, ods_11, other"
        string status "aberto, resolvido, cancelado"
        integer votes_count "default 0"
        timestamp created_at
        timestamp updated_at
    }

    addresses {
        bigint id PK
        string addressable_type "App\\Models\\CommunityReport ou App\\Models\\User"
        bigint addressable_id
        string cep "8 chars"
        string logradouro
        string numero "max 20"
        string complemento "nullable"
        string bairro "max 100"
        string cidade "max 100"
        string uf "2 chars"
        timestamp created_at
        timestamp updated_at
    }
```

---

## 2. Especificação das Tabelas e Atributos

### Tabela: `community_reports`

Armazena as ocorrências e demandas de infraestrutura registradas pelos munícipes.

| Coluna | Tipo | Nulo | Padrão | Descrição |
|---|---|:---:|---|---|
| `id` | `bigint unsigned` | Não | Auto-incremento | Identificador único do relato |
| `user_id` | `bigint unsigned` | Não | - | Chave estrangeira referenciando `users.id` (ON DELETE CASCADE) |
| `title` | `varchar(100)` | Não | - | Título resumido da ocorrência (5 a 100 caracteres) |
| `description` | `text` | Não | - | Descrição detalhada do problema (10 a 2000 caracteres) |
| `category` | `varchar(20)` | Não | - | Código ODS correspondente (`ods_03`, `ods_06`, `ods_09`, `ods_11`, `other`) |
| `status` | `varchar(20)` | Não | `'aberto'` | Situação do relato (`aberto`, `resolvido`, `cancelado`) |
| `votes_count` | `integer unsigned` | Não | `0` | Total de votos comunitários (base para RF04 e RF05) |
| `created_at` | `timestamp` | Sim | `CURRENT_TIMESTAMP` | Data/hora de publicação |
| `updated_at` | `timestamp` | Sim | `CURRENT_TIMESTAMP` | Data/hora da última alteração |

#### Índices e Otimizações
- `PRIMARY KEY (id)`
- `INDEX (user_id, status)`: Otimiza listagem das demandas do próprio autor ("Meus Relatos").
- `INDEX (status, category)`: Otimiza consultas filtradas no painel público.
- `INDEX (created_at)`: Otimiza ordenação padrão cronológica decrescente.

---

### Tabela: `addresses` (Já Existente - Uso Polimórfico)

Armazena o endereço físico exato da ocorrência através da relação polimórfica `MorphOne`.

| Coluna | Tipo / Restrição | Papel no Relato |
|---|---|---|
| `addressable_type` | `varchar(255)` | Preenchido com `'App\Models\CommunityReport'` |
| `addressable_id` | `bigint unsigned` | ID do relato correspondente |
| `cep` | `varchar(8)` | CEP dos 8 dígitos do local da ocorrência |
| `logradouro` | `varchar(255)` | Rua, avenida ou via pública do problema |
| `numero` | `varchar(20)` | Número predial ou marco aproximado (ex: "S/N") |
| `complemento` | `varchar(100)` (nullable) | Ponto de referência (ex: "Em frente ao poste 12") |
| `bairro` | `varchar(100)` | Bairro da ocorrência (chave essencial para filtros comunitários) |
| `cidade` | `varchar(100)` | Município da ocorrência |
| `uf` | `varchar(2)` | Estado federativo |

---

## 3. Ciclo de Vida e Transições de Estado

```mermaid
stateDiagram-v2
    [*] --> aberto: Munícipe cria relato (POST /api/reports)
    
    aberto --> aberto: Autor edita texto/categoria (PUT /api/reports/{id})
    aberto --> resolvido: Autor sinaliza problema sanado (PATCH /api/reports/{id}/resolve)
    aberto --> cancelado: Autor cancela ocorrência (DELETE /api/reports/{id})

    resolvido --> [*]: Estado final (imutável para edição)
    cancelado --> [*]: Estado final (oculto ou arquivado)
```

### Regras de Transição:
1. **Criação**: Todo relato nasce obrigatoriamente com `status = 'aberto'` e `votes_count = 0`.
2. **Edição**: Só é permitida enquanto `status === 'aberto'`. Relatos já resolvidos ou cancelados são imutáveis.
3. **Resolução**: Apenas o munícipe autor pode invocar a ação de resolução. Uma vez resolvido, o relato exibe visualmente a conquista comunitária.
4. **Cancelamento**: O autor pode cancelar o relato enquanto aberto, removendo-o da listagem ativa ou marcando como `cancelado`.

---

## 4. Validações e Regras de Negócio (Form Requests)

### `StoreCommunityReportRequest`
- `title`: `required|string|min:5|max:100`
- `description`: `required|string|min:10|max:2000`
- `category`: `required|string|in:ods_03,ods_06,ods_09,ods_11,other`
- `address.cep`: `required|string|size:8`
- `address.logradouro`: `required|string|max:255`
- `address.numero`: `required|string|max:20`
- `address.complemento`: `nullable|string|max:100`
- `address.bairro`: `required|string|max:100`
- `address.cidade`: `required|string|max:100`
- `address.uf`: `required|string|size:2`

### `UpdateCommunityReportRequest`
- `title`: `required|string|min:5|max:100`
- `description`: `required|string|min:10|max:2000`
- `category`: `required|string|in:ods_03,ods_06,ods_09,ods_11,other`
- `address`: Opcional para atualização se o autor mantiver o mesmo local, ou validado com as mesmas regras acima se fornecido.
