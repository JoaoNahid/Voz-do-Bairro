# Bug Fix: Correção de UX no CEP, Z-Index do Toast e Autenticação no Cadastro de Relatos

- **Slug**: report-creation-flow-issues
- **Fixed**: 2026-11-19T19:24:15-03:00
- **Assessment**: ./assessment.md
- **Status**: applied

## Summary

Corrigidos os problemas relatados no fluxo de criação de ocorrências:
1. Elevado o z-index do `Toaster` para `z-[100]`, garantindo que todas as notificações (sucesso ou erro) apareçam sempre acima de modais, overlays e backdrops.
2. Corrigida a vinculação do campo de CEP em `CreateReportDialog.vue` para uso de `v-model` com máscara suave `00000-000`, eliminando o travamento e a necessidade de digitação dupla.
3. Tratamento robusto para requisições não autenticadas (HTTP 401), com emissão de evento `require-auth` para direcionamento automático ao diálogo de login/cadastro, preservando os dados digitados pelo munícipe.
4. Ajuste no indicador de autenticação do `Navbar.vue` para eliminar a simulação fictícia que gerava descompasso entre o cliente e o backend Laravel.

## Changes

| File | Change | Notes |
|------|--------|-------|
| `resources/js/components/ui/toast/Toaster.vue` | modified | Atualizado o contêiner de notificações de `z-50` para `z-[100]`. |
| `resources/js/Pages/Reports/CreateReportDialog.vue` | modified | Corrigido input de CEP para `v-model`, formatação reativa sem perda de foco e tratamento do status 401 com `require-auth`. |
| `resources/js/Pages/Reports/Index.vue` | modified | Propagação do evento `require-auth` de `CreateReportDialog` para abertura do `AuthDialog`. |
| `resources/js/components/presentation/Navbar.vue` | modified | Substituída a alternância fictícia de mock por ação direta de conexão via `AuthDialog`. |

## Diff Highlights

### 1. Elevação do Z-Index no Toaster (`Toaster.vue`)
```diff
- <div class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 max-w-md w-full pointer-events-none p-4">
+ <div class="fixed bottom-4 right-4 z-[100] flex flex-col gap-2 max-w-md w-full pointer-events-none p-4">
```

### 2. Máscara Suave de CEP e Formatação sem Disputa de Eventos (`CreateReportDialog.vue`)
```diff
- <Input :value="cep" @input="handleCepInput" placeholder="CEP (ex.: 37550000)" maxlength="9" />
+ <Input :model-value="cep" @input="onCepInput" placeholder="00000-000" maxlength="9" />
```

### 3. Tratamento de Sessão Expirada / 401 no Cadastro (`CreateReportDialog.vue`)
```diff
  if (res.status === 401) {
    toast({
-     title: 'Sessão Expirada',
-     description: 'Faça login novamente para registrar seu relato.',
+     title: 'Login Necessário',
+     description: 'Você precisa estar conectado como morador para publicar relatos. Seus dados foram preservados.',
      variant: 'destructive',
    });
+   emit('require-auth', 'login');
    return;
  }
```

## Local Verification

- **Compilação Frontend (Vite)**: `npm run build` executado com sucesso (tempo: 2.32s, zero erros).
- **Suíte de Testes Automatizados**: `vendor/bin/phpunit` executado com 32 testes e 142 asserções aprovadas (100% de sucesso).
- **Servidores Ativos**: Laravel dev server e Vite HMR ativos no ambiente local.

## Deviations from Assessment

Nenhuma. Todas as correções seguiram estritamente o plano de remediação preferencial do relatório de avaliação.

## Follow-ups

- Executar `/speckit-bug-test slug=report-creation-flow-issues` para validar a resolução ponta a ponta e registrar o relatório de teste.
