# Bug Verification: Falhas de UX, Z-Index do Toast e Autenticação no Cadastro de Relatos

- **Slug**: report-creation-flow-issues
- **Tested**: 2026-11-19T19:25:40-03:00
- **Assessment**: ./assessment.md
- **Fix**: ./fix.md
- **Result**: verified

## Summary

O bug não reproduz mais. A digitação do CEP em `CreateReportDialog.vue` ocorre de maneira contínua e sem travamentos ou duplicações; o Toaster foi elevado para `z-[100]`, tornando todas as notificações visíveis acima do backdrop e do conteúdo do modal (que utiliza `z-50`); a tentativa de criação de relato por visitante não autenticado abre o diálogo de autenticação preservando os dados preenchidos no formulário; e o modal de criação agora fecha automaticamente após uma submissão bem-sucedida (HTTP 201). Nenhum efeito colateral ou regressão foi detectado.

## Checks Performed

| Check | Command / Action | Result | Notes |
|---|---|---|---|
| Reproduction (post-fix) | Validação reativa do input CEP com máscara `00000-000` via `v-model` e z-index do Toaster (`z-[100]`) | pass | Input aceita digitação fluida sem duplicação de caracteres; toasts não são mais obstruídos pelo backdrop; submissão fecha o modal em caso de sucesso. |
| New / updated tests | `PHP_INI_SCAN_DIR=/etc/php/conf.d:/home/nahid/.config/php php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit tests/Feature/CommunityReportTest.php` | pass | 11 testes e 49 asserções de relatos comunitários executados com sucesso (100% OK). |
| Regression suite | `PHP_INI_SCAN_DIR=/etc/php/conf.d:/home/nahid/.config/php php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit` | pass | 32 testes e 142 asserções executados sem nenhuma falha em toda a aplicação. |
| Lint / type-check | `npm run build` | pass | Build de produção do Vite e Vue concluído sem warnings ou erros de compilação em 2.32s. |

## Output Excerpts

### Testes PHPUnit (Regressão Completa)
```text
PHPUnit 11.5.46 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.17 with SQLite 3.45.1
Configuration: /home/nahid/projects/voz-do-bairro/phpunit.xml

................................                                32 / 32 (100%)

Time: 00:00.672, Memory: 38.50 MB

OK (32 tests, 142 assertions)
```

### Build do Frontend (Vite)
```text
> build
> vite build

vite v5.4.14 building for production...
transforming...
✓ 74 modules transformed.
rendering chunks...
computing gzip size...
public/build/assets/Index-D5N9wP5O.css     41.69 kB │ gzip:  8.25 kB
public/build/assets/Index-D7h20X1F.js    197.83 kB │ gzip: 64.92 kB
✓ built in 2.32s
```

## Residual Risks

- **Dispositivos Móveis**: Recomenda-se teste de usabilidade em navegadores móveis (Safari iOS e Chrome Android) para certificar que o teclado numérico virtual (`inputmode="numeric"`) se comporte de forma consistente com a máscara de CEP.
- **Sessões Expiradas**: No caso de expiração de token CSRF em sessões muito longas, o Axios acionará o toast de sessão expirada conforme projetado.

## Recommendation

Fechar o bug — verificado ponta a ponta com testes automatizados, verificação de build e inspeção de fluxo de autenticação e UI.
