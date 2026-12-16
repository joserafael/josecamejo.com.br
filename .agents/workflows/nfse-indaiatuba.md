---
description: Implementar módulo privado de NFS-e nacional (Indaiatuba/SP)
---

Implemente um módulo privado de emissão de **NFS-e no padrão nacional** (Indaiatuba/SP — IBGE `3520509`, CNPJ próprio) dentro deste monorepo (`blog_api/` em CodeIgniter 4 + PHP 8 + MySQL 8 e `blog_frontend/` em Vue 3 + Vite).

Antes de escrever código, leia `GEMINI.md`, `.agents/skills`, `docker-compose.yml`, `Dockerfile.php` e os padrões existentes de controllers, filters, migrations e rotas em `blog_api/`.

### Contexto do repositório
* Backend em `blog_api/` (`/api/v1`) com autenticação via `TokenAuthFilter` + `AdminFilter`.
* Frontend em `blog_frontend/` com painel `/admin`.
* Docker Compose com serviços `app` (PHP-FPM), Nginx, MySQL 8 e Redis.

### Escopo funcional
1. **Persistência (`blog_api/app/Database/Migrations/`)**:
   * Criar tabela `nfse_emissoes` com `id`, `serie`, `numero_dps`, `dps_id` (45 chars, único), `ambiente` (`homologacao` | `producao`), `status` (`reservada` | `enviada` | `autorizada` | `rejeitada` | `cancelada` | `erro_transporte`), `tomador_documento`, `tomador_nome`, `servico_codigo_trib_nac`, `servico_descricao`, `valor_servico` (`DECIMAL(15,2)`), `chave_acesso`, `dps_xml` (`LONGTEXT`), `nfse_xml` (`LONGTEXT`), `ultimo_retorno_json` (`LONGTEXT`), `created_at`, `updated_at`.
   * Criar índice `UNIQUE(ambiente, serie, numero_dps)`.
2. **Bibliotecas/Serviços em `blog_api/app/Libraries/Nfse/`**:
   * `DpsBuilder`: monta o XML `<DPS>` com `DOMDocument` (`preserveWhiteSpace = false`, `formatOutput = false`), `cLocEmi = 3520509`, `dhEmi` em `-03:00` e `Id` de 45 caracteres (`DPS` + IBGE + `2` + CNPJ 14 dígitos + série 5 dígitos + número 15 dígitos).
   * `XmlSigner`: assina `<infDPS>` com XMLDSig `enveloped` + `EXC_C14N` + `RSA-SHA256` usando `robrichards/xmlseclibs`.
   * `SefinClient`: envia `POST /nfse` com `{"dpsXmlGZipB64": base64_encode(gzencode($xml, 9))}` via cURL com mTLS (`CURLOPT_SSLCERT` e `CURLOPT_SSLKEY`), além de consulta de parâmetros municipais (`3520509`) e registro de evento de cancelamento em `/nfse/{chaveAcesso}/eventos`.
   * `NfseService`: reserva `(ambiente, serie, numero_dps)` no MySQL antes de assinar; se houver timeout ou HTTP 5xx, mantém o mesmo `dps_id` para reenvio idempotente sem queimar numeração.
3. **Configuração e Docker**:
   * Ler `NFSE_ENV` (`homologacao` default), `NFSE_CERT_PEM_PATH`, `NFSE_KEY_PEM_PATH`, `NFSE_CNPJ`, `NFSE_IM`, `NFSE_SERIE`, `NFSE_OP_SIMP_NAC`, `NFSE_REG_ESP_TRIB`.
   * Garantir extensões PHP necessárias (`dom`, `curl`, `zlib`, `openssl`) em `Dockerfile.php` / `Dockerfile.php.prod`.
   * Montar certificados fora de `public/`, sem commitar `.pfx` ou `.pem` (atualizar `.gitignore` e `.env.example`).
4. **Endpoints REST (`/api/v1/admin/nfse`)**:
   * Proteger 100% das rotas com `TokenAuthFilter` + `AdminFilter`.
   * `GET /api/v1/admin/nfse` (listagem paginada + filtro por status/ambiente)
   * `GET /api/v1/admin/nfse/:id`
   * `POST /api/v1/admin/nfse` (emite nova DPS)
   * `POST /api/v1/admin/nfse/:id/reenviar` (reenvio idempotente da mesma DPS)
   * `POST /api/v1/admin/nfse/:id/cancelar` (evento de cancelamento)
   * `GET /api/v1/admin/nfse/parametros/:cTribNac` (consulta parametrização de Indaiatuba)
5. **Painel Admin (`blog_frontend/`)**:
   * Criar tela em `/admin/nfse` seguindo o visual editorial minimalista, suporte a PT/EN/ES e dark/light mode já usados no projeto.
   * Incluir formulário de emissão, tabela de notas com status, ação de reenvio idempotente, cancelamento com confirmação e visualização do XML retornado.

### Regras e restrições
* Não invente credenciais, CNPJ, IM ou certificados reais; use placeholders e validação explícita quando faltar env var.
* Não reformatar o XML após assinar.
* Verifique no Swagger oficial da Sefin Nacional / ADN (v1.01 vs v1.02) o namespace exato, URLs de Produção Restrita/Produção e eventuais grupos IBS/CBS antes de travar o schema.
* Não implemente gerador de PDF neste passo; deixe um hook limpo (`NfseDanfseRendererInterface`) para plugar `dompdf`/`mpdf` depois.

### Critérios de aceite e entrega
* Instalar `robrichards/xmlseclibs` via Composer em `blog_api/`.
* Adicionar testes unitários (PHPUnit) cobrindo: geração do `dps_id` (45 chars), assinatura + verificação do digest sem mutação de whitespace, e idempotência no reenvio.
* Atualizar `blog_api/docs/blog_api.postman_collection.json` com os novos endpoints admin.
* Rodar `docker compose exec app php spark migrate --all` e os testes, e resumir arquivos alterados, env vars necessárias e pendências fiscais para virar de homologação para produção.
