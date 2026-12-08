# Prompt para o Codex — Jantar Místico Igarassu

Implemente um site completo, em português do Brasil, para o **Jantar Místico Igarassu**. A direção é dark fantasy cinematográfica, com a sensação de um banquete à meia-noite numa floresta encantada. O objetivo principal é vender ingressos pelo celular. O público também precisa encontrar as regras de fantasia, conhecer os personagens confirmados, descobrir como chegar e jogar um minigame rápido.

## 1. Base técnica e publicação

- Use PHP puro organizado por responsabilidade, MySQL ou MariaDB com InnoDB e utf8mb4, PDO, HTML semântico, CSS e JavaScript puro. Adote PHP 8.2 ou superior como alvo inicial e documente como conferir versão, extensões, HTTPS e cron no plano HostGator. Use Composer para bibliotecas PHP pontuais, como SMTP e QR Code, com versões compatíveis com o ambiente. A publicação deve funcionar com dependências instaladas localmente e enviadas com o projeto.
- A instalação será em `https://meulocal.org/jantarmistico/`. Centralize URL e caminho base para links, recursos, cookies, redirecionamentos, URLs de retorno e webhook. Ofereça rotas compatíveis com Apache em subpasta. Documente alternativa com arquivos PHP caso regras de reescrita estejam desabilitadas.
- Separe páginas públicas, templates compartilhados, domínio de ingressos e pagamentos, administração, serviços externos, assets e scripts CLI. Mantenha configuração privada, logs, migrações e segredos fora da raiz web quando possível. Proteja explicitamente esses caminhos no Apache se o layout da hospedagem exigir. Entregue exemplo de configuração, esquema SQL, seed inicial, procedimento para criar administrador, cron e README de instalação e testes. Use UTC no armazenamento de instantes e America/Recife na exibição e nas regras de calendário. Armazene valores em centavos e use BRL.
- Faça uma instalação local utilizável mesmo sem mídia final ou credenciais. Implemente um provedor fictício para testes locais, com bloqueio explícito em produção. Deixe pagamentos reais desativados até configurar credenciais, SMTP e webhook. Preserve o funcionamento das páginas públicas nesse estado.

## 2. Conteúdo oficial e navegação

- Nome **Jantar Místico Igarassu**. Data **sábado, 6 de março de 2027**, das **20h às 5h de domingo, 7 de março**. Local **Associação Cultural Azerutan, Sítio Histórico de Igarassu, de frente ao gramado, Igarassu-PE**. Classificação **18 anos completos com comprovação na entrada**. Fantasia de criatura ou personagem permitido é obrigatória.
- Headline do convite **“A maior experiência imersiva mística da sua vida”**. Na primeira tela, mostre nome do evento, convite, data, local resumido, botão **Comprar ingresso** e ação **Assistir ao teaser** quando o vídeo estiver disponível. No celular, use um botão de compra fixo na parte inferior durante a navegação pelas páginas públicas principais, respeitando safe areas, foco e espaço de leitura. Adapte o texto do botão ao estado das vendas.
- O ingresso inclui jantar, **open bar de suco-game até 00h**, balada com DJ, apresentações, contações de histórias, karaokê e show de talentos. Mostre as atrações sem inventar horários individuais. Cadastre a programação com edição administrativa. O cardápio será publicado na véspera, **5 de março de 2027**, considerando a data original. Até a publicação, mostre **“Cardápio divulgado na véspera do evento”**. Vincule a indicação à data do evento para acomodar remarcação. Publique informações sobre restrições alimentares e acessibilidade quando confirmadas e direcione dúvidas para o suporte.
- Estruture a home com capa, experiência, atrações, chamada para fantasias, chamada para mural, ingressos, localização, perguntas frequentes e contato. Faça páginas próprias para **Fantasias**, **Mural**, **Jogo da memória**, **Ingressos** com etapas de checkout, **Consulta do pedido** por link privado e **Administração**. Cabeçalho e rodapé devem permitir encontrar as principais áreas no celular.
- Em **Localização**, informe que os carros podem estacionar ao longo da **Avenida 27 de Setembro, de frente ao gramado do Sítio Histórico de Igarassu**. O endereço e o ponto de referência são públicos. Dê opção de abrir o Google Maps e carregue o mapa incorporado sob demanda. Configure latitude e longitude no painel. Enquanto não houver coordenadas verificadas, use busca textual pelo endereço e preserve o ponto de referência. Evite publicar coordenadas estimadas.
- Contatos públicos **WhatsApp (81) 99122-6260**, URL `https://wa.me/5581991226260`, **Instagram @jantarmistico.igarassu** e **jantarmistico.igarassu@gmail.com**. Crie CTA de WhatsApp com mensagem pronta para pedir aprovação de fantasia fora da lista.

## 3. Identidade visual e mídia

- Base em preto esverdeado `#0B100D`, verde-musgo `#293B2B`, marrom-terra `#39291F`, dourado envelhecido `#C49A57` e marfim `#F1E8D5`. Use dourado e marfim onde houver contraste suficiente. Aplique títulos em Cormorant Garamond e interface em DM Sans, com fontes locais e fallbacks. Use o nome do evento em HTML na capa e uma pequena marca gráfica de galhos, folhas e vela.
- Capa com fotografia de fantasia, mata densa, mesa longa à luz de velas e elfos, fadas, bruxas, druidas e lobisomens como convidados. Preserve uma área escura de leitura. Use molduras discretas, texturas naturais e ilustrações pontuais. A experiência visual pode ser densa na home. Checkout e painel precisam ser mais limpos, legíveis e rápidos.
- Use poucos vaga-lumes CSS, névoa sutil e entradas suaves apenas em elementos selecionados. Suspenda efeitos fora da área visível e respeite `prefers-reduced-motion`. Na tela pequena, use o pôster vertical e um CTA legível acima da dobra. Garanta navegação por teclado, foco visível, textos alternativos, controles acessíveis, contraste e estados de erro compreensíveis.
- Prepare o teaser de **8 a 10 segundos**, com reprodução acionada pelo visitante, controles acessíveis, áudio sob controle do usuário e pôster estático. O vídeo pode ser local ou configurado por URL do YouTube/Vimeo. Use carregamento sob demanda. Faça a home abrir bem mesmo sem vídeo. Sirva imagens responsivas otimizadas em WebP/AVIF com fallback conforme necessário. Priorize a imagem principal. Carregue as ilustrações abaixo da dobra sob demanda. Use os nomes e proporções do arquivo de prompts visuais.

## 4. Catálogo de fantasias e mural

- Importe **todos** os nomes da seção “Criar uma página para exibir todos os personagem permitidos” deste prompt para o seed, com suas categorias e subcategorias. Preserve os nomes e acentos, com correção ortográfica em “salamandra de fogo”. Crie um registro por opção, inclusive as variações. Disponibilize busca que ignore acentos e caixa, filtros por categoria e links para o suporte. Adote artes por família e para destaques, mantendo o catálogo completo consultável por texto.
- No checkout, cada ingresso exige nome completo do participante para conferência interna, nome ou apelido público opcional, personagem selecionado no catálogo e confirmação de 18+. Permita título criativo opcional, como “O Rei dos Elfos”, associado a uma categoria da lista. Uma exceção pode ser aprovada pela organização no painel e tornada selecionável para a inscrição.
- Crie mural de presenças confirmadas com arte de espécie, personagem e, se autorizado, nome de exibição, como “Diogo, o Rei dos Elfos” ou “Maria, a Bruxa Verde”. Use esses exemplos somente em dados de demonstração. Publique apenas entradas de ingressos pagos e válidos. Colete autorização opcional e individual para exibir dados públicos. Sem autorização, conte o participante somente em totais agregados. Ofereça moderação, remoção e ocultação de ingressos cancelados ou reembolsados. Preserve e-mail, nome civil, códigos de ingresso e dados de pagamento nas áreas privadas.

## 5. Lotes, estoque e compra

| Lote | Capacidade | Preço individual |
|---|---:|---:|
| 1º | 20 | R$ 39,90 |
| 2º | 20 | R$ 49,90 |
| 3º | 20 | R$ 59,90 |

- Abertura do primeiro lote em **9 de janeiro de 2027**, com hora configurável em America/Recife. Use **00h00** como valor inicial sujeito a ajuste. Libere os lotes em sequência conforme o anterior esgotar. Mostre o preço vigente, o total antes de pagar e os estados de pré-venda, venda aberta, estoque temporariamente reservado, esgotado e vendas pausadas. Limite total de **60 ingressos** com o seed inicial.
- Venda individual por ingresso com possibilidade de vários ingressos por pedido. O limite funcional é o estoque disponível. Permita completar uma compra com mais de um lote sequencial, mostrando a composição e cada preço antes de cobrar. Se o estoque mudar, solicite revisão do carrinho. A quantidade de participantes deve coincidir com a quantidade de ingressos.
- Compra como visitante. Colete nome e e-mail do comprador e apresente resumo, preço, política e dados de participantes antes de confirmar. Exija aceitação dos termos do evento e aceite de privacidade quando aplicável. Verifique a idade na portaria com documento. Colete apenas dados necessários à operação.
- Calcule valores no servidor com snapshot dos preços. Reserve as vagas em transação que bloqueie os lotes afetados em ordem consistente. Use prazo de reserva configurável, alinhado ao vencimento efetivo do meio de pagamento. Expire reservas com rotina de cron e verificações em pontos necessários do fluxo. Resolva respostas tardias do provedor com conciliação e revisão administrativa ou estorno, preservando o estoque. Uma reserva anterior de lote mais barato pode expirar e liberar vagas sem alterar o preço de pedidos já confirmados.
- Implemente lista de espera quando os 60 ingressos estiverem vendidos, com nome, e-mail, quantidade desejada e consentimento de contato. Trate cadastros duplicados, permita consulta e exportação no painel, e sinalize vagas reabertas para contato pela organização. Cadastro de reserva não cria pedido nem garante vaga.

## 6. Integração de pagamento, ingresso e reembolso

- Integre **Mercado Pago Checkout Pro** como primeira opção, com Pix e cartão quando habilitados na conta, usando a API de preferências. Fixe uma abordagem compatível com a documentação consultada de preferências, pagamentos e notificações. Crie a preferência no servidor com valores reais e referência única do pedido. Redirecione ao checkout hospedado para o pagamento. Configure retornos de aprovado, pendente e falha e endpoint HTTPS de webhook. Documentação oficial: https://www.mercadopago.com.br/developers/pt/reference/online-payments/checkout-pro-preferences/overview e https://www.mercadopago.com.br/developers/pt/docs/checkout-pro.
- Em retornos do navegador mostre a situação consultada no servidor. Confirme pagamento mediante webhook autenticado e consulta à API do provedor, validando referência, recebedor, moeda, valor e status. Trate eventos duplicados, fora de ordem, falhas parciais e pagamentos concorrentes usando chaves únicas e transações. Preserve registro da conciliação e separe claramente pedido pendente, aprovado, recusado, expirado, cancelado e reembolsado. Faça conciliação periódica pelo cron.
- Após confirmação, emita um ingresso por participante, com código seguro único, e envie **comprovante de compra e todos os QR Codes ao e-mail do comprador**. Cada QR identifica um ingresso e evita incluir dados pessoais no conteúdo. Inclua nome do participante, fantasia, data, local e contato no comprovante ou página privada. Permita código manual como alternativa ao QR. Use SMTP e uma fila persistente com tentativas e reenvio pelo administrador, registrando o envio separadamente do estado do pagamento.
- Regra informada para desistência **solicitação até três dias antes do evento**, com atendimento pelo suporte. Use inicialmente **3 de março de 2027 às 23h59** como interpretação configurável para a data original e documente a decisão. Apresente a regra do evento preservando direitos aplicáveis. Prepare solicitações de reembolso por pedido ou ingresso, com revisão da organização, consulta ao provedor e ação auditada. Só finalize o status financeiro após confirmação, invalide o ingresso correspondente e libere vaga conforme configuração.
- Informe que **se a previsão indicar chuva para o dia do evento, a organização remarcará a data e oferecerá reembolso a quem preferir**. A decisão é administrativa. Permita editar a data, pausar venda, publicar aviso, comunicar compradores ativos por e-mail e manter ingressos válidos na nova data enquanto não houver reembolso. A remarcação precisa aparecer no site e na consulta privada do pedido.

## 7. Painel, portaria e segurança

- Dashboard com vendidos, disponíveis e reservados por lote, arrecadação confirmada, reembolsos, lista de espera, e-mails com falha e check-ins. Inclua filtros por status, lote e período, com exportação CSV de vendas e participantes para perfis autorizados.
- Perfis **administrador** e **portaria**. A portaria precisa de interface móvel com leitura de QR após permissão de câmera, entrada manual por código e retorno claro para ingresso válido, já utilizado, inválido ou cancelado. Exiba apenas os dados necessários à conferência e registre operador e horário. O check-in é uma operação autenticada, explícita e atômica. Abrir o link ou escanear o QR por si só não consome o ingresso.
- Administração para evento, configuração do horário de vendas, programação, cardápio, mapa, mídia, lotes, catálogo, autorizações, mural, pedidos, reembolsos, reenvio de e-mails, lista de espera e usuários internos. Registre ações operacionais e financeiras relevantes, com filtros e data.
- Use consultas parametrizadas, escape contextual, proteção CSRF nas ações autenticadas, senha com `password_hash`, regeneração de sessão, cookies HttpOnly/Secure/SameSite, validação de dados no servidor e limitação de tentativas nas rotas sensíveis. Proteja tokens e chaves, só sirva dados privados mediante autorização e evite colocar dados pessoais e segredos em logs. Use política de privacidade e regras do evento adequadas aos dados coletados.

## 8. Jogo da memória e critérios de aceite

- Jogo público de memória com **seis pares**, usando elfo, fada, bruxa, druida, lobisomem e duende. Cartas embaralhadas a cada partida, controles por toque e teclado, ocultação das cartas que não combinam, contador de jogadas e opção **Jogar de novo**. Ao finalizar, mostre o resultado da própria partida. O jogo é local e recreativo. Use grade responsiva, botões com estado acessível e imagens otimizadas.
- Verifique o site em celular e desktop, sem rolagem horizontal e com compra acessível pelo menu e pela home. Teste abertura programada, virada do primeiro lote, pedido de vários participantes e a disputa pelo último ingresso. Simule expiração, pagamento recusado, webhook duplicado, pagamento tardio, falha de e-mail, reembolso e duas tentativas simultâneas de check-in. Confira que cada QR é independente, que o mural respeita as autorizações e que o mapa funciona enquanto as coordenadas aguardam confirmação.
- Entregue o código funcional, seed completo, passos para subir na HostGator em `/jantarmistico/` e resumo do que foi verificado. Identifique os dados que a organização ainda precisa configurar, incluindo hora oficial de abertura, coordenadas exatas, credenciais, textos finais das políticas e mídia aprovada.

## Anexo para o seed do catálogo
Criar uma página para exibir todos os personagem permitidos:

## Povos da floresta e do reino feérico

- **Fadas:** fada da floresta, fada das flores, fada dos cogumelos, fada da lua, fada das estrelas, fada das águas, fada do gelo, fada sombria, fada madrinha, rainha das fadas, rei das fadas.
- **Elfos:** elfo da floresta, elfo lunar, elfo solar, elfo arqueiro, elfo curandeiro, elfo ferreiro, elfo da neve, elfo sombrio, príncipe elfo, rainha elfa.
- **Duendes, gnomos e anões:** duende travesso, duende do musgo, duende da sorte, duende sapateiro, leprechaun, gnomo jardineiro, gnomo dos cogumelos, gnomo das cavernas, gnomo alquimista, anão ferreiro, anão minerador, anão guardião da montanha.
- **Criaturas gigantes e das cavernas:** troll da ponte, troll de pedra, troll do pântano, ogro, ogresa, goblin, hobgoblin, orc, ciclope, gigante da floresta, gigante de gelo.
- **Espíritos da natureza:** dríade, hamadríade, ninfa da floresta, náiade, nereida, fauno, sátiro, guardião das árvores, pastor de árvores, espírito do carvalho, espírito do musgo, espírito da neblina, espírito do vento, salamandra de fogo, sílfide, ondina.

## Bruxas, magos e seres elementais

- **Bruxas e feiticeiras:** bruxa da floresta, bruxa das ervas, bruxa da lua, bruxa do brejo, bruxa dos corvos, bruxa do gelo, bruxa das velas, bruxa das estrelas, feiticeira da névoa, feiticeira do tempo.
- **Magos e outros personagens mágicos:** mago das runas, mago das estrelas, mago do fogo, mago do gelo, mago das sombras, druida, druidesa, alquimista, oráculo, necromante, encantador de serpentes, guardiã dos portais.
- **Criaturas feitas de elementos:** golem de pedra, golem de barro, golem de madeira, elemental de fogo, elemental de água, elemental de terra, elemental de ar, elemental de cristal, elemental de gelo, elemental de relâmpago.

## Animais encantados e criaturas híbridas

- **Criaturas aladas:** dragão, dragão-flor, dragão de cristal, fada-dragão, fênix, grifo, hipogrifo, pégaso, harpia, pássaro de fogo.
- **Híbridos e monstros mitológicos:** centauro, minotauro, esfinge, quimera, mantícora, basilisco, hidra, Cérbero, górgona, Medusa, homem-cervo, mulher-corvo.
- **Animais da floresta:** unicórnio, raposa de nove caudas, kitsune, coruja oracular, cervo lunar, lobo espectral, gato encantado, coelho lunar, borboleta feérica, mariposa da noite, corvo de três olhos.
- **Seres das águas:** sereia, tritão, sereia do mangue, sereia sombria, selkie, kraken, serpente marinha, hipocampo mitológico, cavalo-d’água, dragão do rio.

## Criaturas da noite e dos contos sombrios

- Vampiro, vampira, lobisomem, gárgula, fantasma vitoriano, cavaleiro fantasma, noiva fantasma, dama de branco, espectro da floresta, sombra viva, fogo-fátuo, banshee, cavaleiro sem cabeça, múmia, esqueleto encantado, espantalho vivo, boneco de porcelana encantado, boneca de madeira viva, guardião da cripta.

## Folclore brasileiro e personagens de Pernambuco

- **Folclore brasileiro:** Saci-Pererê, Curupira, Caipora, Iara, Boto-cor-de-rosa, Boitatá, Cuca, Mula sem Cabeça, Corpo-Seco, Pisadeira, Mapinguari, Matinta Pereira, Comadre Fulozinha, Papa-Figo, Bicho-Papão, Mãe-do-Ouro, Cobra Grande, Vitória-Régia.
- **Lendas urbanas do Recife:** Perna Cabeluda, Galega de Santo Amaro e Emparedada da Rua Nova. São opções para quem quer ir pelo lado das assombrações pernambucanas.

## Personagens de contos e mitologias

- **Contos e lendas europeias:** Merlin, Morgana, Dama do Lago, Baba Yaga, Rainha da Neve, Flautista de Hamelin, Rumpelstiltskin, Fera, Fada Azul, Raposa Reynard.
- **Mitologia grega:** Circe, Hécate, Pã, Perséfone, Ártemis, Nyx, Selene, Eos, Hermes, Poseidon, Hades.
- **Outras tradições:** valquíria, Loki, Freya, Jörmungandr, Anúbis, Bastet, Ísis, Hórus, tengu, kappa, oni, yuki-onna, tanuki, djinn, dragão chinês.

## Personagens originais para o jantar em Igarassu

- **Do bosque:** Rei dos Cogumelos, Rainha dos Espinhos, Guardião do Cajueiro, Noiva do Jatobá, Duende das Sementes, Gnomo do Tronco Oco, Elfa das Orquídeas, Tropeiro Encantado, Fada dos Vaga-lumes, Fauno das Folhas Secas.
- **Do mangue e das águas:** Bruxa do Mangue, Rei dos Caranguejos, Dama da Maré, Sereia da Lua Cheia, Guardião das Raízes, Garça Encantada, Espírito da Maré Baixa.
- **Da mesa encantada:** Mestre dos Caldeirões, Guardiã das Receitas Perdidas, Cozinheiro dos Gigantes, Bruxa do Chá de Lua, Fada do Mel Silvestre, Mordomo Espectral, Confeiteira dos Cogumelos, Duende Ladrão de Sobremesas.
