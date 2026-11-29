# Portal SWORD-BH

Portal oficial da **SWORD-BH (Associação Municipal de Jogadores de RPG de Belo Horizonte)** desenvolvido com **Kore Framework (KKF)** — API REST em PHP 8.3 (`kore-api/`) + SPA MVC em Bootstrap 5 e jQuery (`kore-front/`).

Licença do projeto: **MIT** ([LICENSE](LICENSE)).

## Funcionalidades Principais

- **Eventos e Calendário Mensal**: agenda em grade uniforme com navegação mensal, página completa de evento, flyer oficial e contagem de vagas por mesa em tempo real.
- **Fluxo Oficial em Duas Etapas**:
  1. **Inscrição de Mestres**: formulário com 7 campos (Nome, ZAP, Jogo/categoria, Público específico, Sinopse, Imagem via link ou upload e Vagas numéricas).
  2. **Curadoria Administrativa**: preservação da `original_synopsis` enviada pelo mestre e edição da `final_synopsis` divulgada aos jogadores, ordenação numérica e aprovação.
  3. **Inscrição de Jogadores**: catálogo gerado automaticamente, 1ª opção obrigatória (bloqueando mesas lotadas) e 2ª opção opcional para lista de reserva. Todas as inscrições entram como **Pendente**.
- **Painel Direto do Mestre (Magic Link)**: acesso exclusivo via token único para o mestre aprovar titulares, mover para reserva, recusar ou cancelar inscrições.
- **Notificações WhatsApp (API KZAP)**: disparo automatizado para jogador e mestre no envio da inscrição e nas decisões de aprovação/reserva/recusa, com monitoramento, QR Code e logs no painel administrativo.
- **Crônicas (Blog) e Galerias**: publicações por categoria com contador de visualizações, galerias de eventos/independentes e envio comunitário de fotos com moderação em lote.

## Execução Local

1. Configure `kore-api/.env` a partir de `kore-api/.env.example` (nunca versione `.env` ou senhas no Git).
2. Execute diagnóstico, migrations e seeder inicial:

```bash
php kore-api/kore.php doctor
php kore-api/kore.php migrate
php kore-api/kore.php seed
```

3. Inicie o ambiente de desenvolvimento (`:8000` backend + `:3000` frontend):

```bash
php kore-api/kore.php dev
```

Ou manualmente em dois terminais:

```bash
php -S 127.0.0.1:8000 -t kore-api
php -S 127.0.0.1:3000 -t kore-front
```

## Variáveis de Ambiente (`kore-api/.env`)

- `APP_TIMEZONE=America/Sao_Paulo`
- `APP_PUBLIC_URL`: URL pública do portal (usada nos Magic Links enviados aos mestres via WhatsApp)
- `DB_DRIVER=mysql`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
- `KZAP_ENABLED`: `true` para disparos reais ou `false` para apenas registrar logs em `whatsapp_notifications`
- `KZAP_API_URL`, `KZAP_API_KEY`, `KZAP_INSTANCE`

## Deploy na DreamHost (Produção)

- Publique `kore-front/` na raiz web do domínio (e opcionalmente `kore-api/` em subdomínio `api.seudominio` ou subpasta `/api`, ajustando `API_URL` no `.env` do frontend ou `kore-front/.env`).
- Verifique se o `.htaccess` da `kore-api/` está ativo com repasse de `HTTP_AUTHORIZATION` para PHP-CGI/FastCGI e garanta permissões de escrita em `kore-api/uploads/`.
- Defina `KZAP_ENABLED=true` e `APP_PUBLIC_URL=https://seudominio` no `.env` de produção e pareie o WhatsApp pela aba **WhatsApp (KZAP)** no painel administrativo.
