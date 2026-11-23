# Quickstart & Validation Guide: RF05 - Relevância Pública e Quórum de 60%

**Feature**: `006-public-relevance-quorum`  
**Date**: 2026-11-22  

Este documento descreve os cenários de teste automatizados e manuais para validar o cálculo de quórum de 60%, a promoção automática à Home page e a renderização da barra de progresso.

---

## 1. Ambiente e Testes Automatizados

```bash
# Executar as migrações mais recentes
php artisan migrate

# Executar a suíte de testes de Relevância Pública e Quórum (PHPUnit)
PHP_INI_SCAN_DIR=/etc/php/conf.d:/home/nahid/.config/php php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit tests/Feature/PublicRelevanceQuorumTest.php
```

---

## 2. Cenários de Validação Ponta a Ponta

### Cenário 1: Promoção Automática ao Bater 60% com Piso de 3 Votos
- **Contexto**: Bairro Recanto dos Fernandes com 5 moradores cadastrados.
- **Ação**:
  - Morador A cria um relato no Recanto dos Fernandes.
  - Moradores B, C e D votam "Favorável" (3 votos a favor = 60% de quórum populacional).
- **Resultado Esperado**:
  - `quorum_percentage` atualizado para `60.0%`.
  - `is_promoted` atualizado para `true` e `promoted_at` preenchido.
  - Relato aparece na resposta de `GET /api/reports/priority?status=aberto`.
  - Card na Home exibe badge especial "Demanda Prioritária (60%+)".

### Cenário 2: Despromoção Dinâmica por Contestação Local
- **Contexto**: O relato promovido no Cenário 1 com 3 votos locais (60%).
- **Ação**: Morador E (também do Recanto dos Fernandes) vota "Desfavorável" (👎).
- **Resultado Esperado**:
  - `local_score` cai de 3 para 2.
  - `quorum_percentage` cai de 60% para 40.0% (`2 / 5 * 100`).
  - `is_promoted` atualizado para `false` e `promoted_at` anulado (`null`).
  - Relato deixa de constar em `GET /api/reports/priority?status=aberto`.

### Cenário 3: Proteção de Piso Mínimo em Bairros Pequenos
- **Contexto**: Bairro com apenas 2 moradores cadastrados.
- **Ação**: Morador 2 vota favorável no relato do Morador 1 (1 / 2 = 50% ou 1 / 1 = 100%).
- **Resultado Esperado**:
  - Como `local_upvotes_count < 3`, `is_promoted` permanece `false`, impedindo falso consenso municipal.

### Cenário 4: Exibição na Página Inicial com Abas
- **Contexto**: Acessar `http://localhost:8000/`.
- **Ação**:
  - Navegar pela seção "Demandas Prioritárias da Comunidade".
  - Alternar entre as abas "Demandas em Aberto" e "Conquistas Atendidas".
- **Resultado Esperado**:
  - Cards renderizados com barra de progresso verde em 60%+ e link para detalhes.
