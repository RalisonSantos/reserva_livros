import { SlideNav } from "./modules/slide.js";
import Navbar from "./modules/navbar.js";

// Menu responsivo
const navbar = new Navbar(".btn", ".menu");
navbar.init();

// Carrossel de livros
const livros = new SlideNav(
  ".wrapper:not(#wrapper-review)",
  ".slide:not(#slide-review)",
);

livros.init();
livros.addArrow(".prev", ".next");

// Carrossel de avaliações
const avaliacoes = new SlideNav("#wrapper-review", "#slide-review");

avaliacoes.init();
avaliacoes.addArrow("#prev-review", "#next-review");
