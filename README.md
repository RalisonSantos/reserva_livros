# reserva_livros
Alunos: Ralison Ruan, Matheus Moura e Henrique Fonseca

Proposta:
O Sistema de Biblioteca Online do IFTO tem como proposta facilitar o acesso dos alunos e servidores aos recursos da biblioteca de forma digital. O sistema permite consultar livros, verificar disponibilidade, realizar reservas e acompanhar empréstimos e devoluções, tornando o processo mais rápido, organizado e acessível.

## Tecnologias utilizadas

- PHP
- MySQL
- PDO
- Twig
- HTML
- CSS
- JavaScript
- Composer

## Arquitetura

O sistema utiliza o padrão arquitetural MVC (Model-View-Controller), organizando o código em:

- **Models:** acesso e manipulação dos dados.
- **Views:** apresentação das páginas utilizando Twig.
- **Controllers:** processamento das requisições e comunicação entre Models e Views.
- **Core:** gerenciamento das rotas e funcionalidades centrais.

## Requisitos para execução

- PHP 8.2 ou superior.
- MySQL.
- Apache.
- XAMPP.
- Composer.

## Instalação

1. Abra o terminal dentro da pasta `htdocs` do XAMPP e clone o repositório:

   ```bash
   git clone https://github.com/RalisonSantos/reserva_livros
   ```

2. Coloque o projeto na pasta `htdocs` do XAMPP.

3. Entre na pasta do projeto pelo terminal:

   ```bash
   cd reserva_livros
   ```

4. Instale as dependências:

   ```bash
   composer install
   ```

## Configuração do banco de dados

1. Inicie o Apache e o MySQL pelo XAMPP.
2. Acesse o phpMyAdmin:

   http://localhost/phpmyadmin

3. Importe o arquivo `biblioteca_digital.sql`, localizado na pasta `documentacao/bd`. Ele criará o banco de dados e suas tabelas.
4. Acesse o sistema e realize o cadastro do primeiro bibliotecário.
5. Após cadastrar o bibliotecário, importe o arquivo `dados_iniciais.sql`, localizado na mesma pasta, para inserir os dados iniciais de autores, categorias e livros.
6. Confira as configurações de conexão com o banco de dados no arquivo `config/conexao.php`.

Configuração padrão utilizada:

- Host: `127.0.0.1`
- Porta: `3306`
- Banco: `biblioteca_digital`
- Usuário: `root`
- Senha: vazia

Caso sua instalação do MySQL utilize outras configurações, atualize os dados no arquivo `config/conexao.php`.

## Executando o sistema

Após configurar o banco de dados e instalar as dependências, acesse:

http://localhost/reserva_livros/public/

## Funcionalidades

- Cadastro e autenticação de usuários.
- Login com senhas criptografadas.
- Gerenciamento de livros.
- Gerenciamento de autores.
- Gerenciamento de categorias.
- Cadastro e gerenciamento de bibliotecários.
- Sistema de reservas de livros.
- Gerenciamento de empréstimos.
- Registro de retirada e devolução.
- Avaliação de livros.

## Banco de dados

Os scripts SQL para criação e população do banco de dados estão disponíveis na pasta `documentacao/bd`.

## Projeto acadêmico

Desenvolvido para a disciplina de desenvolvimento web do curso de Análise e Desenvolvimento de Sistemas.

