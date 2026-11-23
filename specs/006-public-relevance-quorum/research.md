# Research & Technical Decisions: RF05 - Relevância Pública (Quórum de 60%)

**Feature**: `006-public-relevance-quorum`  
**Status**: Completed  
**Date**: 2026-11-22  

---

## 1. Algoritmo de Cálculo Dinâmico de Quórum e Promoção Atômica

### Contexto
O requisito fundamental do RF05 estipula que quando um relato alcança mais de 60% de quórum de votos considerando o total de moradores cadastrados no bairro, ele é promovido automaticamente à página principal como demanda prioritária pública.

### Decisão
No `CommunityReportVoteService`:
1. **Recuperação da População do Bairro**:
   ```php
   $totalResidents = Address::where('addressable_type', User::class)
       ->whereRaw('LOWER(TRIM(bairro)) = ?', [trim(mb_strtolower($reportBairro))])
       ->count();
   ```
2. **Cálculo da Porcentagem de Quórum**:
   - Se `$totalResidents === 0`: `quorum_percentage = 0.0`.
   - Caso contrário:
     `$quorumPercentage = round(($lockedReport->local_score / $totalResidents) * 100, 1);`
   - O valor de `$quorumPercentage` é persistido na coluna `quorum_percentage` de `community_reports`.
3. **Critério de Promoção**:
   - `$shouldPromote = ($quorumPercentage >= 60.0 && $lockedReport->local_upvotes_count >= 3);`
   - Se `$shouldPromote` e não estava promovido:
     - `$lockedReport->is_promoted = true;`
     - `$lockedReport->promoted_at = now();`
   - Se não deve promover e estava promovido (despromoção por contestação ou aumento populacional):
     - `$lockedReport->is_promoted = false;`
     - `$lockedReport->promoted_at = null;`

### Racionalidade e Alternativas Rejeitadas
- *Alternativa rejeitada (Cálculo apenas via Cron de 10 minutos)*: Causaria atraso na percepção de valor do usuário; o munícipe que dá o 60º voto quer ver o relato promovido e a comemoração imediata na tela.
- *Alternativa rejeitada (Sem piso de 3 votos)*: Em bairros recém-cadastrados com apenas 1 morador, esse único morador votando nele mesmo ou em um vizinho atingiria 100%, promovendo relatos sem representatividade coletiva mínima.

---

## 2. API de Demandas Prioritárias (`GET /api/reports/priority`)

### Contexto
A página inicial (`Landing.vue`) precisa carregar de forma ultrarrápida os relatos prioritários promovidos, tanto para a aba de "Urgências em Aberto" quanto para a aba de "Conquistas Atendidas".

### Decisão
Criar o endpoint público `GET /api/reports/priority` no `CommunityReportController`:
- Parâmetros aceitos:
  - `status`: `'aberto'` (padrão) ou `'resolvido'`.
  - `limit`: inteiro (padrão 6, máximo 12).
- Ordenação:
  - Para `status=aberto`: `ORDER BY quorum_percentage DESC, promoted_at DESC`.
  - Para `status=resolvido`: `ORDER BY updated_at DESC`.
- Resposta serializada trazendo dados do relato, endereço, categoria ODS, contagens de votos e porcentagem de quórum.

---

## 3. Componentização Visual no Frontend (Vue 3 + shadcn-vue)

### Contexto
Exibir a barra de progresso nos cards de relato (`ReportCard.vue`), nos detalhes (`Show.vue`) e na vitrine da Home (`Landing.vue`).

### Decisão
1. **Componente `QuorumProgressBar.vue`**:
   - Utiliza a primitiva de barra de progresso com estilo Tailwind e transição CSS suave.
   - Exibe a porcentagem atual e a legenda:
     - Se `< 60%`: barra em tom âmbar/azul com texto *"X% de 60% da vizinhança • Faltam Y apoios locais para a página principal"*.
     - Se `>= 60%`: barra em verde esmeralda com badge brilhante *"Meta de 60% Atingida • Demanda Prioritária Oficial"*.
2. **Seção de Demandas Prioritárias em `Landing.vue`**:
   - Seção colocada logo abaixo do banner Hero inicial com título chamativo *"📢 Demandas Prioritárias da Comunidade (Quórum de 60%)"*.
   - Abas responsivas:
     - Aba 1: *"Urgências Abertas"* (relatos abertos promovidos).
     - Aba 2: *"Conquistas Atendidas"* (relatos promovidos que foram resolvidos).
   - Renderização em Grid de cards ou Carrossel responsivo.
   - Caso não haja relatos promovidos ainda, exibe um estado vazio motivacional convidando a comunidade a votar.
