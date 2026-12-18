# Sala efêmera do Jantar Místico

A rota /chat mantém a caixa inspirada nos chats xat incorporados em blogs, sem usar a marca ou o logo xat. A arte própria mostra uma clareira de floresta escura, lua entre galhos retorcidos, neblina, vaga-lumes, caminho de pedras e mesa de jantar à luz de velas. As mensagens continuam legíveis sobre a cena.

## Identidade e emoticons

- Cada visitante e membro usa um dos dez rostos desenhados para o projeto: Saci, Lobisomem, Iara, Curupira, Caipora, Mula sem cabeça, Boitatá, Cuca, Boto cor-de-rosa e Fantasma.
- Ao entrar como visitante, escolha um rosto na fileira ou deixe sem seleção para receber um aleatório. Visitantes sem nome recebem Guest mais quatro dígitos.
- O moderador aparece com o ícone de bruxa; o dono, com o rei elfo animado em GIF. Os peões coloridos continuam indicando visitante, membro, moderador e dono.
- Contas podem escolher um rosto ao se cadastrar ou ao fazer login. Sem uma nova seleção no login, o rosto salvo na conta é mantido.
- Os GIFs animados originais são gerados por scripts/generate-chat-gifs.py; os retratos SVG próprios são gerados por scripts/generate-chat-avatars.py. Ambos os scripts usam desenhos do projeto, sem baixar imagens.
- A barra inclui emoticons clássicos, símbolos místicos e GIFs. Códigos disponíveis: [moon-gif], [star-gif], [candle-gif], [ghost-gif], [potion-gif] e [crystal-gif].

## Cadastro e login de conta comum

1. Abra /chat e clique em “Criar conta e reservar meu nome”.
2. Escolha um nome único de 3 a 24 caracteres, usando letras, números, ponto, hífen ou sublinhado.
3. Cadastre uma senha de no mínimo 8 caracteres e repita-a. A senha é guardada somente como hash.
4. Escolha um dos dez rostos ou deixe sem seleção para receber um rosto aleatório. O cadastro entra na sala automaticamente.
5. Nas próximas visitas, preencha o mesmo nome e a senha no formulário de entrada. A conta fica autenticada como membro e o nome não pode ser usado por outra conta nem por visitante sem senha.
6. No login, escolha outro rosto se quiser atualizá-lo. Sem seleção, o rosto já salvo permanece.

Cinco logins incorretos em uma janela de cinco minutos bloqueiam novas tentativas durante os cinco minutos seguintes. O limite é o mesmo para contas comuns e moderadores. Um visitante ainda pode escolher um nome livre sem senha; nomes de contas e moderadores são recusados e exigem autenticação.

## Criar uma conta de moderador

O cadastro de moderador é local, pelo CLI. A página pública nunca permite que alguém escolha esse cargo.

1. No PowerShell, abra C:\xampp\htdocs\jantarmistico.
2. Garanta as tabelas executando php database/migrate-chat.php.
3. Digite o nome e crie a senha (mínimo de 8 caracteres) com o comando abaixo. Ele solicita a senha sem exibi-la e a envia pelo stdin, fora dos argumentos e do histórico do terminal:

    $secure = Read-Host "Senha do moderador" -AsSecureString
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try {
      $plain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
      $plain | php scripts/create-chat-moderator.php SEU_USUARIO
    }
    finally {
      [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
      $plain = $null
    }

O nome aceita letras ASCII, números, ponto, hífen e sublinhado (3–24 caracteres). Repetir o comando para um moderador já cadastrado troca a senha e reativa a conta, desde que o nome não pertença a uma conta comum nem de dono.

4. Abra /chat e informe o nome e senha de moderador no formulário de entrada. A sala valida o hash e mostra o rosto de bruxa e o peão de moderador.
5. Para conferir visitante e membro, use uma janela privada sem senha e depois uma conta comum cadastrada.
6. Para revogar um moderador, execute no MySQL: UPDATE chat_moderators SET active=0 WHERE username='SEU_USUARIO';. Para desativar uma conta comum: UPDATE chat_accounts SET active=0 WHERE username='NOME_DA_CONTA';.

## Banco e conversa temporária

- Instalação nova: importe database/schema.sql.
- Instalação existente: execute php database/migrate-chat.php. A migração cria as tabelas chat_accounts, chat_moderators e chat_owners, adiciona a cópia do rosto à tabela de mensagens e mantém as tabelas atuais.
- O carregamento de /chat apaga as mensagens da sala. Atualizar a página não recupera o histórico. A presença expira após 60 segundos sem atividade.

## Presença e aviso por e-mail

- O chat envia um e-mail quando uma nova presença entra na sala, incluindo visitantes, membros, moderadores e dono. Atualizações periódicas e a troca de visitante para conta autenticada não geram avisos duplicados.
- O aviso é enviado para diogoigarassu@gmail.com e inclui o nome que aparece na sala, o perfil e o link https://meulocal.org/jantarmistico/chat.
- O envio usa SMTP com STARTTLS na porta 587. Configure host, usuário, senha, remetente e nome do remetente no arquivo local config.php. Esse arquivo já é ignorado pelo Git e bloqueado pelo .htaccess; não coloque a senha no config.example.php.
- O prazo padrão de presença é 60 segundos. Para aumentar ou reduzir, altere chat.presence_ttl_seconds em config.php. O valor é limitado entre 30 e 3600 segundos.
- Falhas no SMTP são gravadas no log do PHP, mas não impedem a entrada na sala.

## Conversas privadas e expulsão

- Clique em um usuário e escolha Conversa privada. A mensagem é gravada com o identificador do destinatário e a API só a entrega ao remetente e ao destinatário; os demais usuários não recebem o conteúdo.
- Dono e moderador podem escolher Expulsar no cartão de visitante, membro ou moderador. O dono da sala é protegido contra expulsão. A ação remove a presença, bloqueia a sessão por cinco minutos e publica um aviso vermelho para todos. Contas de membro e moderador também ficam bloqueadas por cinco minutos em outros navegadores.
- Um visitante anônimo que abre uma nova janela anônima ganha uma sessão nova e não pode ser reconhecido com segurança sem usar IP ou identificação invasiva do navegador. O bloqueio vale para a sessão expulsa; não é uma garantia contra essa troca de sessão.
- A autorização de expulsão é conferida no servidor com o cargo atual da presença; esconder o botão na interface não é a única proteção.

A lista Visitors/Friends e o cartão do usuário seguem o layout clássico. A aba Friends é visual; amizade persistente e bloqueio ainda não fazem parte da sala.

## Acessar como dono da sala

O cargo de dono não pode ser escolhido na página. Ele é criado localmente no servidor, e a senha é armazenada apenas como hash.

1. No PowerShell, abra C:\xampp\htdocs\jantarmistico.
2. Garanta que as tabelas do chat estejam atualizadas: php database/migrate-chat.php. Isso cria também a tabela chat_owners.
3. Crie ou atualize a conta do dono. Use um nome de 3 a 24 caracteres (letras ASCII, números, ponto, hífen ou sublinhado) e senha de 8 a 128 caracteres. O comando lê a senha pelo stdin sem colocá-la nos argumentos ou no histórico do terminal:

    $secure = Read-Host "Senha do dono" -AsSecureString
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try {
      $plain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
      $plain | php scripts/create-chat-owner.php SEU_USUARIO
    }
    finally {
      [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
      $plain = $null
    }

4. Abra /chat e entre pelo formulário normal usando esse nome e a senha do dono. O cargo aparece como Dono, com peão dourado e o GIF do rei elfo.
5. Para revogar o acesso, execute no MySQL: UPDATE chat_owners SET active=0 WHERE username='SEU_USUARIO';.

Use um nome que não esteja cadastrado como membro ou moderador. Se a conta existente do dono estiver conectada, saia da sala antes de trocar sua senha.
