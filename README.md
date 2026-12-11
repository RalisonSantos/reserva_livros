# Reserva Livros

**Integrantes:** Ralison Ruan, Matheus Moura e Henrique Fonseca.

## Proposta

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

## Estrutura do projeto

A organização principal do projeto é:

```text
reserva_livros/
├── config/
├── documentacao/
│   └── bd/
├── public/
│   ├── css/
│   ├── js/
│   ├── uploads/
│   └── index.php
├── src/
│   └── app/
│       ├── Controllers/
│       ├── Core/
│       ├── Models/
│       └── Views/
├── vendor/
├── composer.json
└── README.md
```

## Requisitos para execução

- Windows.
- PHP 8.2 ou superior.
- MySQL.
- Apache.
- XAMPP.
- Composer.

## Instalação

### 1. Baixar o projeto

1. Acesse o repositório: https://github.com/RalisonSantos/reserva_livros/.
2. Baixe o projeto em formato ZIP.
3. Extraia o arquivo baixado.
4. Se necessário, renomeie a pasta extraída para `reserva_livros`.
5. Coloque a pasta diretamente em `C:\xampp\htdocs\`.

Ao final, o caminho do projeto deverá ser:

`C:\xampp\htdocs\reserva_livros`

#### Alternativa: baixar utilizando Git

Caso prefira clonar o repositório, abra o terminal dentro da pasta `htdocs` do XAMPP e execute:

```bash
git clone https://github.com/RalisonSantos/reserva_livros
```

O Git criará automaticamente a pasta `reserva_livros`.

### 2. Instalar o XAMPP

Caso ainda não tenha o XAMPP instalado, baixe pelo site oficial:

https://www.apachefriends.org/pt_br/index.html

Instale o programa e, se possível, mantenha o caminho padrão:

`C:\xampp`

### 3. Baixar e instalar o Composer

Acesse o site oficial do Composer:

https://getcomposer.org/download/

Na seção Windows, baixe o instalador `Composer-Setup.exe`.

Durante a instalação:

1. Execute o instalador.
2. Quando solicitado o caminho do PHP, selecione:

   `C:\xampp\php\php.exe`

3. Continue a instalação até finalizar.
4. Feche e abra novamente o terminal.
5. Verifique se o Composer foi instalado corretamente:

```powershell
composer --version
```

Se aparecer a versão do Composer, a instalação foi concluída.

### 4. Entrar na pasta do projeto

No terminal, acesse a pasta do projeto:

```powershell
cd C:\xampp\htdocs\reserva_livros
```

### 5. Habilitar ZIP e instalar as dependências

O projeto utiliza o Composer para instalar suas dependências. Antes de executar a instalação, verifique se a extensão ZIP do PHP está habilitada:

```powershell
php -m | findstr /i zip
```

Se o comando retornar `zip`, a extensão já está habilitada e você pode seguir para `composer install`.

Se a extensão não estiver habilitada, abra o PowerShell como administrador e execute o bloco abaixo dentro da pasta principal do projeto, onde está localizado o arquivo `composer.json`.

O comando cria uma cópia de segurança do `php.ini`, habilita a extensão ZIP no PHP do XAMPP e instala as dependências do projeto.

```powershell
$php = "C:\xampp\php"
$ini = "$php\php.ini"

if (!(Test-Path $ini)) {
    Write-Host "ERRO: php.ini não encontrado." -ForegroundColor Red
    exit
}

Copy-Item $ini "$ini.backup" -Force

$conteudo = [System.IO.File]::ReadAllText($ini)

if ($conteudo -match '(?m)^\s*;+\s*extension\s*=\s*zip\s*$') {
    $conteudo = [regex]::Replace(
        $conteudo,
        '(?m)^\s*;+\s*extension\s*=\s*zip\s*$',
        'extension=zip'
    )
}
elseif ($conteudo -notmatch '(?m)^\s*extension\s*=\s*zip\s*$') {
    $conteudo += "`r`nextension=zip`r`n"
}

[System.IO.File]::WriteAllText(
    $ini,
    $conteudo,
    [System.Text.UTF8Encoding]::new($false)
)

$env:Path = "$php;$env:Path"

Write-Host "`nVerificando PHP e extensão ZIP..."

$modulos = & "$php\php.exe" -m

if ($LASTEXITCODE -ne 0 -or $modulos -notcontains "zip") {
    Write-Host "ERRO: não foi possível habilitar a extensão ZIP." -ForegroundColor Red
    Write-Host "Verifique se php_zip.dll existe em C:\xampp\php\ext."
    exit
}

if (!(Get-Command composer -ErrorAction SilentlyContinue)) {
    Write-Host "ERRO: Composer não encontrado. Instale o Composer primeiro." -ForegroundColor Red
    exit
}

if (!(Test-Path "composer.json")) {
    Write-Host "ERRO: execute o comando na pasta principal do projeto." -ForegroundColor Red
    exit
}

Write-Host "`nInstalando dependências do projeto..."

composer install

if ($LASTEXITCODE -eq 0) {
    Write-Host "`nDependências instaladas com sucesso!" -ForegroundColor Green
}
else {
    Write-Host "`nERRO durante a instalação das dependências." -ForegroundColor Red
}
```

**Observação:** se a extensão ZIP já estiver habilitada, não é necessário executar o bloco de configuração do `php.ini`. Nesse caso, basta executar `composer install`. Se houver erro ao habilitar a extensão, verifique se o arquivo `php_zip.dll` existe em `C:\xampp\php\ext`.

## Configuração do banco de dados

1. Inicie o Apache e o MySQL pelo XAMPP.
2. Acesse o phpMyAdmin:

   http://localhost/phpmyadmin

3. Importe o arquivo `biblioteca_digital.sql`, localizado na pasta `documentacao/bd`. Ele criará o banco de dados e suas tabelas.
4. Acesse o sistema e realize o cadastro do primeiro bibliotecário pela tela inicial.
5. Após cadastrar o bibliotecário, importe o arquivo `dados_iniciais.sql`, localizado na mesma pasta, para inserir os dados iniciais de autores, categorias e livros.
6. Confira as configurações de conexão com o banco de dados no arquivo `config/conexao.php`.

**Importante:** mantenha a ordem indicada. O arquivo `dados_iniciais.sql` depende da existência de pelo menos um bibliotecário ativo para cadastrar os livros de demonstração. O primeiro bibliotecário é cadastrado pelo próprio sistema; os demais são cadastrados por um bibliotecário autenticado.

### Configuração padrão utilizada

- **Host:** `127.0.0.1`
- **Porta:** `3306`
- **Banco:** `biblioteca_digital`
- **Usuário:** `root`
- **Senha:** vazia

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
- Interface responsiva para computadores, tablets e celulares.

## Banco de dados

Os scripts SQL para criação e população do banco de dados estão disponíveis na pasta `documentacao/bd`:

- `biblioteca_digital.sql`: cria o banco de dados e suas tabelas.
- `dados_iniciais.sql`: insere autores, categorias e livros para demonstração.

## Projeto acadêmico

Desenvolvido para a disciplina de Desenvolvimento Web do curso de Análise e Desenvolvimento de Sistemas.
