<?php

use App\Core\Router;
use App\Core\Auth;
use App\Models\Bibliotecario;
use App\Models\Autor;
use App\Models\Categoria;
use App\Models\Livro;
use App\Controllers\BibliotecarioController;
use App\Controllers\PainelController;
use App\Controllers\AutorController;
use App\Controllers\CategoriaController;
use App\Controllers\LivroController;
use App\Controllers\InicioController;
use App\Models\Usuario;
use App\Controllers\UsuarioController;
use App\Core\AuthUsuario;
use App\Models\Reserva;
use App\Controllers\ReservaController;
use App\Models\Emprestimo;
use App\Controllers\EmprestimoController;
use App\Models\Avaliacao;
use App\Controllers\AvaliacaoController;

require_once __DIR__ . "/router.php";

$router = new Router();

// Conexão com o banco
$pdo = require dirname(__DIR__, 3) . "/config/conexao.php";

// Models
$bibliotecario = new Bibliotecario($pdo);
$autor = new Autor($pdo);
$categoria = new Categoria($pdo);
$livro = new Livro($pdo);
$usuario = new Usuario($pdo);
$reserva = new Reserva($pdo);
$avaliacao = new Avaliacao($pdo);

// Controllers
$inicioController = new InicioController($livro, $avaliacao, $twig);
$bibliotecarioController = new BibliotecarioController($bibliotecario);
$painelController = new PainelController();
$autorController = new AutorController($autor);
$categoriaController = new CategoriaController($categoria);
$livroController = new LivroController($livro, $autor, $categoria);
$usuarioController = new UsuarioController($usuario);
$reservaController = new ReservaController($reserva);
$emprestimo = new Emprestimo($pdo);
$emprestimoController = new EmprestimoController($emprestimo, $reserva);
$avaliacaoController = new AvaliacaoController($avaliacao, $emprestimo);

// Página inicial
$router->get("/", function () use ($inicioController) {
    $inicioController->index();
});

// Bibliotecários
$router->get("/bibliotecarios/cadastrar", function () use ($bibliotecarioController) {
    $bibliotecarioController->formularioCadastro();
});

$router->post("/bibliotecarios/cadastrar", function () use ($bibliotecarioController) {
    $bibliotecarioController->cadastrar();
});

$router->get("/bibliotecarios/login", function () use ($bibliotecarioController) {
    $bibliotecarioController->formularioLogin();
});

$router->post("/bibliotecarios/login", function () use ($bibliotecarioController) {
    $bibliotecarioController->login();
});

$router->post("/bibliotecarios/logout", function () use ($bibliotecarioController) {
    $bibliotecarioController->logout();
});

// Perfil do bibliotecário

$router->get("/bibliotecarios/perfil", function () use ($bibliotecarioController) {
    Auth::verificar();
    $bibliotecarioController->formularioPerfil();
});

$router->post("/bibliotecarios/perfil", function () use ($bibliotecarioController) {
    Auth::verificar();
    $bibliotecarioController->atualizarPerfil();
});

$router->post("/bibliotecarios/excluir-conta", function () use ($bibliotecarioController) {
    Auth::verificar();
    $bibliotecarioController->excluirConta();
});

// Painel
$router->get("/painel", function () use ($painelController) {
    Auth::verificar();
    $painelController->index();
});

// Autores
$router->get("/autores", function () use ($autorController) {
    Auth::verificar();
    $autorController->listar();
});

$router->get("/autores/cadastrar", function () use ($autorController) {
    Auth::verificar();
    $autorController->formularioCadastro();
});

$router->post("/autores/cadastrar", function () use ($autorController) {
    Auth::verificar();
    $autorController->cadastrar();
});

$router->get("/autores/editar", function () use ($autorController) {
    Auth::verificar();
    $autorController->formularioEdicao();
});

$router->post("/autores/editar", function () use ($autorController) {
    Auth::verificar();
    $autorController->editar();
});

$router->post("/autores/excluir", function () use ($autorController) {
    Auth::verificar();
    $autorController->excluir();
});

// Categorias

$router->get("/categorias/consultar", function () use ($categoriaController) {
    $categoriaController->consultar();
});

$router->get("/categorias", function () use ($categoriaController) {
    Auth::verificar();
    $categoriaController->listar();
});

$router->get("/categorias/cadastrar", function () use ($categoriaController) {
    Auth::verificar();
    $categoriaController->formularioCadastro();
});

$router->post("/categorias/cadastrar", function () use ($categoriaController) {
    Auth::verificar();
    $categoriaController->cadastrar();
});

$router->get("/categorias/editar", function () use ($categoriaController) {
    Auth::verificar();
    $categoriaController->formularioEdicao();
});

$router->post("/categorias/editar", function () use ($categoriaController) {
    Auth::verificar();
    $categoriaController->editar();
});

$router->post("/categorias/excluir", function () use ($categoriaController) {
    Auth::verificar();
    $categoriaController->excluir();
});

// Livros

$router->get("/livros/consultar", function () use ($livroController) {
    $livroController->consultar();
});

$router->get("/livros", function () use ($livroController) {
    Auth::verificar();
    $livroController->listar();
});

$router->get("/livros/cadastrar", function () use ($livroController) {
    Auth::verificar();
    $livroController->formularioCadastro();
});

$router->post("/livros/cadastrar", function () use ($livroController) {
    Auth::verificar();
    $livroController->cadastrar();
});

$router->get("/livros/editar", function () use ($livroController) {
    Auth::verificar();
    $livroController->formularioEdicao();
});

$router->post("/livros/editar", function () use ($livroController) {
    Auth::verificar();
    $livroController->editar();
});

$router->post("/livros/excluir", function () use ($livroController) {
    Auth::verificar();
    $livroController->excluir();
});

// Alunos

$router->get("/usuarios/cadastrar", function () use ($usuarioController) {
    $usuarioController->formularioCadastro();
});

$router->post("/usuarios/cadastrar", function () use ($usuarioController) {
    $usuarioController->cadastrar();
});

$router->get("/usuarios/login", function () use ($usuarioController) {
    $usuarioController->formularioLogin();
});

$router->post("/usuarios/login", function () use ($usuarioController) {
    $usuarioController->login();
});

$router->get("/usuarios/painel", function () use ($usuarioController) {
    AuthUsuario::verificar();
    $usuarioController->painel();
});

$router->post("/usuarios/logout", function () use ($usuarioController) {
    $usuarioController->logout();
});


$router->get("/usuarios/perfil", function () use ($usuarioController) {
    AuthUsuario::verificar();
    $usuarioController->formularioPerfil();
});

$router->post("/usuarios/perfil", function () use ($usuarioController) {
    AuthUsuario::verificar();
    $usuarioController->atualizarPerfil();
});

$router->post("/usuarios/excluir-conta", function () use ($usuarioController) {
    AuthUsuario::verificar();
    $usuarioController->excluirConta();
});


// Reservas dos alunos

$router->get("/reservas/minhas", function () use ($reservaController) {
    AuthUsuario::verificar();
    $reservaController->minhasReservas();
});

$router->post("/reservas/solicitar", function () use ($reservaController) {
    AuthUsuario::verificar();
    $reservaController->solicitar();
});

// Gerenciamento de reservas pelo bibliotecário

$router->get("/reservas/gerenciar", function () use ($reservaController) {
    Auth::verificar();
    $reservaController->listarTodas();
});

$router->post("/reservas/aprovar", function () use ($reservaController) {
    Auth::verificar();
    $reservaController->aprovar();
});

$router->post("/reservas/recusar", function () use ($reservaController) {
    Auth::verificar();
    $reservaController->recusar();
});

$router->post("/reservas/cancelar", function () use ($reservaController) {
    Auth::verificar();
    $reservaController->cancelar();
});

// Gerenciamento de empréstimos pelo bibliotecário

$router->get("/emprestimos/gerenciar", function () use ($emprestimoController) {
    Auth::verificar();
    $emprestimoController->listar();
});

$router->post("/emprestimos/retirar", function () use ($emprestimoController) {
    Auth::verificar();
    $emprestimoController->retirar();
});

$router->post("/emprestimos/devolver", function () use ($emprestimoController) {
    Auth::verificar();
    $emprestimoController->devolver();
});

// Avaliações dos alunos

$router->get("/usuarios/avaliacoes/minhas", function () use ($avaliacaoController) {
    AuthUsuario::verificar();
    $avaliacaoController->listar();
});

$router->post("/usuarios/avaliacoes/cadastrar", function () use ($avaliacaoController) {
    AuthUsuario::verificar();
    $avaliacaoController->cadastrar();
});

$router->post("/usuarios/avaliacoes/excluir", function () use ($avaliacaoController) {
    AuthUsuario::verificar();
    $avaliacaoController->excluir();
});
return $router;
?>