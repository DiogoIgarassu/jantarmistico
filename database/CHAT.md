# Sala comunitária

A rota `/chat` é uma sala pública entre visitantes, sem integração com o Tawk.to. As pessoas entram com apelido (não há contas); mensagens são guardadas no MySQL, atualizadas no navegador a cada poucos segundos e exibidas como texto simples. O servidor limita cada sessão a 12 mensagens por minuto e exige intervalo de 2 segundos. A comunidade pode sinalizar mensagens; três sessões diferentes sinalizando a mesma mensagem a ocultam da sala.

## Ativação

1. Preencha a conexão em `config.php` e associe o usuário ao banco no cPanel.
2. Em uma instalação nova, importe `database/schema.sql` (ele já inclui as tabelas do chat). Se já importou esse esquema antes, importe apenas `database/chat-schema.sql` para acrescentar as tabelas do chat.
3. No terminal, execute `php scripts/test-db.php` e `php scripts/test-chat.php`. Os dois comandos devem confirmar o banco e as tabelas antes de abrir o site.
4. Abra `/chat` em duas janelas ou dispositivos para verificar troca de mensagens.
5. Configure um cron diário com `php /caminho/do/site/scripts/cleanup-chat.php` para remover mensagens após 30 dias.

Até as tabelas serem importadas e o banco estar acessível, a página informa que a sala ainda não está pronta.

Apelidos não confirmam identidade e qualquer visitante pode ler a sala. A interface pede para não publicar dados pessoais. O projeto não oferece mensagens privadas, anexos, cadastro de contas ou moderação administrativa; sinalizações automáticas são a proteção de moderação incluída nesta primeira versão.
