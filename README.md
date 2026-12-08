# Jantar MÃ­stico Igarassu

Site PHP em portuguÃªs com home responsiva, catÃ¡logo de 235 personagens, pÃ¡gina de ingressos demonstrativa, mural, localizaÃ§Ã£o, FAQs e jogo da memÃ³ria. Feito em PHP, CSS e JavaScript sem bibliotecas de runtime. O diretÃ³rio `media/` aceita as imagens conforme `Prompts_Visuais_Jantar_Mistico.md`; atÃ© a mÃ­dia final, a arte da capa usa gradientes de reserva.

## Executar localmente

Requisitos: PHP 8.2+ com `session`, PDO e `pdo_mysql` para a futura persistÃªncia; Apache com `mod_rewrite` ou PHP embutido. Confira com `php -v` e `php -m`. Para visualizar pÃ¡ginas sem banco: `php -S 127.0.0.1:8000 router.php` e abra `http://127.0.0.1:8000/`. As rotas diretas funcionam no servidor embutido pelo fallback? Se nÃ£o, abra `index.php?` ou use Apache com regras ativadas.

## HostGator em `/jantarmistico`

1. Confirme PHP 8.2+, extensÃµes PDO MySQL e OpenSSL, certificado HTTPS ativo e cron disponÃ­vel no painel da hospedagem.
2. Envie o projeto para `public_html/jantarmistico/`; mantenha `config.php`, logs, dumps e backups fora de `public_html` sempre que possÃ­vel. Copie `config.example.php` para `config.php` e ajuste URL, caminho privado e credenciais. Nunca publique segredos no Git.
3. Crie banco MariaDB/MySQL com InnoDB e `utf8mb4`; importe `database/schema.sql`. Os instantes de exemplo sÃ£o UTC e as exibiÃ§Ãµes devem usar `America/Recife`.
4. Ative `mod_rewrite` e revise `RewriteBase /jantarmistico/` no `.htaccess`. Se nÃ£o houver reescrita, use `index.php?page=...` apÃ³s adaptar o roteador ou mantenha pÃ¡ginas PHP diretas; nÃ£o desligue a proteÃ§Ã£o de diretÃ³rios.
5. HTTPS Ã© obrigatÃ³rio antes de cookies seguros, checkout e webhooks. Configure cron a cada 5 minutos para `php /caminho/jantarmistico/scripts/cron.php` apÃ³s implementar os processadores de reserva, conciliaÃ§Ã£o e fila de e-mail.

## Estado desta entrega

O site pÃºblico e minigame sÃ£o utilizÃ¡veis sem credenciais. O formulÃ¡rio de ingressos Ã© uma demonstraÃ§Ã£o: nÃ£o cobra, reserva estoque, envia QR ou cria um pedido financeiro vÃ¡lido. O painel tambÃ©m informa que requer ativaÃ§Ã£o. Mercado Pago e SMTP ficam desligados. NÃ£o use o checkout demonstrativo para vendas reais.

O esquema SQL documenta entidades e lotes iniciais (20 Ã— R$39,90; 20 Ã— R$49,90; 20 Ã— R$59,90). A camada transacional de pedidos, webhooks Mercado Pago, envio SMTP/QR, autenticaÃ§Ã£o e autorizaÃ§Ã£o do painel, portaria, reembolsos e lista de espera precisa ser conectada antes da operaÃ§Ã£o real.

## Itens para a organizaÃ§Ã£o configurar

- HorÃ¡rio oficial de abertura do primeiro lote (o padrÃ£o inicial Ã© 00h de 9/1/2027 em Recife).
- Coordenadas verificadas da entrada; nÃ£o publicar ponto estimado.
- Credenciais Mercado Pago, chave de assinatura de webhook e credenciais SMTP; URLs pÃºblicas HTTPS.
- Textos finais de privacidade, regras e polÃ­tica de desistÃªncia, revisados para preservar direitos aplicÃ¡veis.
- MÃ­dias aprovadas: capa desktop/celular, imagens editoriais, retratos, vÃ­deo de 8 s e marca.
- ConfirmaÃ§Ãµes de acessibilidade, restriÃ§Ãµes alimentares, equipe de suporte e processo de moderaÃ§Ã£o.

## Datas e conteÃºdo

Evento: sÃ¡bado, 6/3/2027, 20h atÃ© domingo, 7/3, 5h. Local: AssociaÃ§Ã£o Cultural Azerutan, de frente ao gramado do SÃ­tio HistÃ³rico de Igarassu. CardÃ¡pio previsto para 5/3/2027, vÃ©spera da data original. A desistÃªncia estÃ¡ interpretada inicialmente como solicitaÃ§Ã£o atÃ© 3/3/2027 Ã s 23h59 Recife, configurÃ¡vel apÃ³s validaÃ§Ã£o da organizaÃ§Ã£o. RemarcaÃ§Ã£o por previsÃ£o de chuva Ã© decisÃ£o administrativa, com opÃ§Ã£o de reembolso.



