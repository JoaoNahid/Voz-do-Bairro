# Quickstart Guide: Validação de Relatos Comunitários (community-reports)

**Feature**: `004-community-reports` | **Date**: 2026-11-19  

Este guia detalha o passo a passo para validar ponta a ponta a funcionalidade de criação, listagem pública, filtragem e ciclo de vida de relatos comunitários de infraestrutura urbana na plataforma **Voz do Bairro**.

---

## 1. Pré-Requisitos

1. **Ambiente Local Ativo**:
   - PostgreSQL em execução via Docker Compose (`docker compose ps`).
   - Servidor backend Laravel rodando em `http://localhost:8000`.
   - Servidor frontend Vite rodando em `http://localhost:5173`.
2. **Banco de Dados Atualizado**:
   ```bash
   php artisan migrate
   ```
3. **Usuário Munícipe para Teste**:
   - Conta autenticada criada previamente ou gerada via endpoint `POST /api/auth/register`.

---

## 2. Cenários de Validação

### Cenário 1: Listagem Pública e Aberta (Sem Login)

**Objetivo**: Provar que qualquer munícipe ou visitante pode navegar pelos relatos e aplicar filtros por bairro e categoria sem autenticação prévia.

1. **Executar requisição de listagem**:
   ```bash
   curl -s -X GET "http://localhost:8000/api/reports?neighborhood=Recanto%20dos%20Fernandes&category=ods_09" \
     -H "Accept: application/json"
   ```
2. **Resultado Esperado**:
   - Código HTTP `200 OK`.
   - JSON com estrutura paginada (`data`, `current_page`, `total`).
   - Cada item contém os dados da ocorrência e o objeto `address` polimórfico associado.

---

### Cenário 2: Criação de Novo Relato por Munícipe Autenticado

**Objetivo**: Validar a criação do relato com persistência em transação atômica do relato e do endereço polimórfico na tabela `addresses`.

1. **Efetuar login para obter sessão/token**:
   ```bash
   curl -s -X POST http://localhost:8000/api/auth/login \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -c cookies.txt \
     -d '{"email":"joaonahiddev@gmail.com","password":"Password123!"}'
   ```
2. **Submeter criação de relato**:
   ```bash
   curl -s -X POST http://localhost:8000/api/reports \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -b cookies.txt \
     -d '{
       "title": "Buraco perigoso na esquina com a via principal",
       "description": "Buraco profundo na via causando risco de acidentes e danificando veículos.",
       "category": "ods_09",
       "address": {
         "cep": "37550000",
         "logradouro": "Rua Central",
         "numero": "150",
         "complemento": "Próximo à padaria",
         "bairro": "Recanto dos Fernandes",
         "cidade": "Pouso Alegre",
         "uf": "MG"
       }
     }'
   ```
3. **Resultado Esperado**:
   - Código HTTP `201 Created`.
   - O objeto retornado possui `status = "aberto"`, `votes_count = 0` e o endereço gravado na tabela `addresses` com `addressable_type = "App\\Models\\CommunityReport"`.

---

### Cenário 3: Proteção de Autorização (Tentativa de Modificação por Terceiros)

**Objetivo**: Provar que apenas o autor original pode editar, resolver ou cancelar seu relato.

1. **Tentar editar relato de outro usuário**:
   ```bash
   curl -s -X PUT http://localhost:8000/api/reports/1 \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -b cookies_outro_usuario.txt \
     -d '{"title":"Tentativa Não Autorizada","description":"Alterando dados alheios","category":"other"}'
   ```
2. **Resultado Esperado**:
   - Código HTTP `403 Forbidden` (`Esta ação não é autorizada para o seu usuário.`).

---

### Cenário 4: Transição de Status para 'Resolvido' pelo Autor

**Objetivo**: Validar a transição de ciclo de vida pelo cidadão autor.

1. **Acionar endpoint de resolução**:
   ```bash
   curl -s -X PATCH http://localhost:8000/api/reports/1/resolve \
     -H "Accept: application/json" \
     -b cookies.txt
   ```
2. **Resultado Esperado**:
   - Código HTTP `200 OK`.
   - `status` atualizado para `"resolvido"`.
   - Novas tentativas de edição de título/descrição via `PUT /api/reports/1` passam a ser recusadas com erro de validação/autorização, pois o relato já foi concluído.

---

## 3. Execução da Suíte de Testes Automatizados

Para validar todas as regras e regressões no backend:

```bash
PHP_INI_SCAN_DIR=/etc/php/conf.d:/home/nahid/.config/php php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit --filter CommunityReportTest
```

Para validar a integridade dos builds do frontend:

```bash
npm run build
```
