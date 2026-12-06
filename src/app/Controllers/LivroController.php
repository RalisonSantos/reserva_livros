<?php

namespace App\Controllers;

use App\Models\Livro;
use App\Models\Autor;
use App\Models\Categoria;

class LivroController
{
    private Livro $livro;
    private Autor $autor;
    private Categoria $categoria;

    public function __construct(
        Livro $livro,
        Autor $autor,
        Categoria $categoria
    ) {
        $this->livro = $livro;
        $this->autor = $autor;
        $this->categoria = $categoria;
    }

    private function gerarToken(): void
    {
        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
    }

    private function validarToken(): void
    {
        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }
    }



    private function salvarArquivo(?array $arquivo): string
    {
        if (
            $arquivo === null ||
            !isset($arquivo["error"]) ||
            $arquivo["error"] === UPLOAD_ERR_NO_FILE
        ) {
            throw new \InvalidArgumentException("Selecione a foto da capa do livro.");
        }

        if ($arquivo["error"] !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException("Erro ao enviar a imagem.");
        }

        if (!is_uploaded_file($arquivo["tmp_name"])) {
            throw new \InvalidArgumentException("Arquivo enviado inválido.");
        }

        // Limite de 5 MB
        if ($arquivo["size"] > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException("A imagem deve ter no máximo 5 MB.");
        }

        // Verifica o conteúdo real do arquivo
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $tipo = $finfo->file($arquivo["tmp_name"]);

        // Somente estes formatos são permitidos
        $tiposPermitidos = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!isset($tiposPermitidos[$tipo])) {
            throw new \InvalidArgumentException(
                "Formato não permitido. Envie somente JPEG, PNG ou WEBP."
            );
        }

        // Confirma que o arquivo é realmente uma imagem
        $imagem = getimagesize($arquivo["tmp_name"]);

        if ($imagem === false || $imagem["mime"] !== $tipo) {
            throw new \InvalidArgumentException("O arquivo enviado não é uma imagem válida.");
        }

        // Pasta de armazenamento
        $diretorio = dirname(__DIR__, 3) . "/public/uploads/livros";

        if (!is_dir($diretorio)) {
            if (!mkdir($diretorio, 0755, true)) {
                throw new \InvalidArgumentException("Não foi possível criar a pasta de imagens.");
            }
        }

        // Nome aleatório, sem utilizar o nome original
        $nomeArquivo = bin2hex(random_bytes(16)) . "." . $tiposPermitidos[$tipo];

        if (
            !move_uploaded_file(
                $arquivo["tmp_name"],
                $diretorio . "/" . $nomeArquivo
            )
        ) {
            throw new \InvalidArgumentException("Não foi possível salvar a imagem.");
        }

        return "uploads/livros/" . $nomeArquivo;
    }


    private function dadosFormulario(): array
    {
        return [
            "autores" => $this->autor->listar(),
            "categorias" => $this->categoria->listar(),
            "csrf_token" => $_SESSION["csrf_token"]
        ];
    }

    public function listar(): void
    {
        global $twig;

        $this->gerarToken();

        $livros = $this->livro->listar();

        echo $twig->render("livros/index.twig", [
            "livros" => $livros,
            "csrf_token" => $_SESSION["csrf_token"]
        ]);
    }

    public function formularioCadastro(): void
    {
        global $twig;

        $this->gerarToken();

        echo $twig->render(
            "livros/cadastrar.twig",
            $this->dadosFormulario()
        );
    }


    public function cadastrar(): void
    {
        global $twig;

        $this->validarToken();

        $titulo = trim($_POST["titulo"] ?? "");
        $autorId = (int) ($_POST["autor_id"] ?? 0);
        $categoriaId = (int) ($_POST["categoria_id"] ?? 0);
        $bibliotecarioId = (int) ($_SESSION["bibliotecario_id"] ?? 0);

        $isbn = trim($_POST["isbn"] ?? "");
        $ano = trim($_POST["ano_publicacao"] ?? "");
        $descricao = trim($_POST["descricao"] ?? "");

        $anoPublicacao = $ano !== "" ? (int) $ano : null;

        try {
            // Valida e salva a imagem
            $arquivo = $this->salvarArquivo($_FILES["arquivo"] ?? null);

            $this->livro->cadastrar(
                $titulo,
                $autorId,
                $categoriaId,
                $bibliotecarioId,
                $isbn !== "" ? $isbn : null,
                $anoPublicacao,
                $descricao !== "" ? $descricao : null,
                $arquivo
            );

            header("Location: " . BASE_URL . "/livros");
            exit;

        } catch (\InvalidArgumentException $erro) {

            $this->gerarToken();

            echo $twig->render("livros/cadastrar.twig", array_merge(
                $this->dadosFormulario(),
                ["erro" => $erro->getMessage()]
            ));
        }
    }


    public function formularioEdicao(): void
    {
        global $twig;

        $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

        if (!$id || !$livro = $this->livro->buscar($id)) {
            http_response_code(404);
            exit("Livro não encontrado.");
        }

        $this->gerarToken();

        echo $twig->render("livros/editar.twig", array_merge(
            $this->dadosFormulario(),
            ["livro" => $livro]
        ));
    }


    public function editar(): void
    {
        $this->validarToken();

        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

        if (!$id) {
            http_response_code(422);
            exit("ID do livro inválido.");
        }

        $livroAtual = $this->livro->buscar($id);

        if (!$livroAtual) {
            http_response_code(404);
            exit("Livro não encontrado.");
        }

        $titulo = trim($_POST["titulo"] ?? "");
        $autorId = (int) ($_POST["autor_id"] ?? 0);
        $categoriaId = (int) ($_POST["categoria_id"] ?? 0);

        $isbn = trim($_POST["isbn"] ?? "");
        $ano = trim($_POST["ano_publicacao"] ?? "");
        $descricao = trim($_POST["descricao"] ?? "");

        $anoPublicacao = $ano !== "" ? (int) $ano : null;

        $arquivoAtual = $livroAtual["arquivo"];
        $novoArquivo = null;

        try {
            // Verifica se uma nova imagem foi enviada
            if (
                isset($_FILES["arquivo"]) &&
                $_FILES["arquivo"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {
                $novoArquivo = $this->salvarArquivo($_FILES["arquivo"]);
                $arquivoAtual = $novoArquivo;
            }

            $this->livro->editar(
                $id,
                $titulo,
                $autorId,
                $categoriaId,
                $isbn !== "" ? $isbn : null,
                $anoPublicacao,
                $descricao !== "" ? $descricao : null,
                $arquivoAtual
            );

            // Remove a capa anterior somente após atualizar o banco
            if ($novoArquivo !== null && !empty($livroAtual["arquivo"])) {
                $caminhoAntigo = dirname(__DIR__, 3)
                    . "/public/" . $livroAtual["arquivo"];

                if (is_file($caminhoAntigo)) {
                    unlink($caminhoAntigo);
                }
            }

            header("Location: " . BASE_URL . "/livros");
            exit;

        } catch (\InvalidArgumentException $erro) {
            // Remove a nova imagem caso a validação falhe
            if ($novoArquivo !== null) {
                $caminhoNovo = dirname(__DIR__, 3)
                    . "/public/" . $novoArquivo;

                if (is_file($caminhoNovo)) {
                    unlink($caminhoNovo);
                }
            }

            http_response_code(422);
            exit($erro->getMessage());
        }
    }



    public function excluir(): void
    {
        $this->validarToken();

        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

        if (!$id) {
            http_response_code(422);
            exit("ID do livro inválido.");
        }

        try {
            // Busca o livro antes de excluí-lo
            $livro = $this->livro->buscar($id);

            if (!$livro) {
                http_response_code(404);
                exit("Livro não encontrado.");
            }

            // Exclui o registro do banco
            $this->livro->excluir($id);

            // Remove a imagem da capa
            if (!empty($livro["arquivo"])) {
                $caminhoArquivo = dirname(__DIR__, 3)
                    . "/public/" . $livro["arquivo"];

                if (is_file($caminhoArquivo)) {
                    unlink($caminhoArquivo);
                }
            }

            header("Location: " . BASE_URL . "/livros");
            exit;

        } catch (\PDOException $erro) {
            http_response_code(409);
            exit("Não foi possível excluir este livro.");
        }
    }


    public function consultar(): void
    {
        global $twig;

        $livros = $this->livro->listar();

        $livrosPorCategoria = [];

        foreach ($livros as $livro) {
            $categoria = $livro["nome_categoria"];

            $livrosPorCategoria[$categoria][] = $livro;
        }

        ksort($livrosPorCategoria);

        if (isset($_SESSION["usuario_id"]) && empty($_SESSION["csrf_reserva_token"])) {
            $_SESSION["csrf_reserva_token"] = bin2hex(random_bytes(32));
        }

        echo $twig->render("livros/consultar.twig", [
            "livrosPorCategoria" => $livrosPorCategoria,
            "usuario_autenticado" => isset($_SESSION["usuario_id"]),
            "csrf_reserva_token" => $_SESSION["csrf_reserva_token"] ?? null
        ]);
    }


}
?>