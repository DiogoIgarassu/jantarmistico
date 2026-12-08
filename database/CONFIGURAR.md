# Configuração MySQL da HostGator

Edite `config.php` na pasta principal do projeto e preencha a seção `database` com os dados mostrados em **cPanel → Bancos de dados MySQL**:

- `host`: hostname MySQL mostrado pela hospedagem (frequentemente `localhost`).
- `port`: normalmente `3306`, salvo indicação diferente no cPanel.
- `name`: nome completo do banco, incluindo o prefixo da conta cPanel.
- `user`: nome completo do usuário MySQL, também com o prefixo.
- `password`: senha desse usuário.

No cPanel, confira também se o usuário foi associado ao banco e recebeu as permissões necessárias. O `config.php` é ignorado pelo Git e bloqueado para acesso direto pelo Apache. Mantenha-o fora de `public_html` quando a estrutura da hospedagem permitir.

Com PHP e `pdo_mysql` ativos, teste pelo terminal, na pasta do projeto:

```sh
php scripts/test-db.php
```

O teste mostra o nome do banco e a versão MySQL, nunca a senha. A aplicação ainda precisa integrar as páginas e operações ao PDO antes de usar o banco para pedidos.
