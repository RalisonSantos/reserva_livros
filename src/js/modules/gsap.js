/*
===========================================================
 ANIMAÇÃO DE SCROLL SUAVE - JAVASCRIPT PURO

 Substitui:
 - GSAP
 - ScrollTrigger
 - ScrollSmoother

 Não utiliza framework ou biblioteca externa.
===========================================================
*/


/* =========================================================
   ELEMENTOS
   ========================================================= */

const wrapper = document.querySelector("#smooth-wrapper");
const content = document.querySelector("#smooth-content");

const imagem = document.querySelector(".divFather img");
const titulo = document.querySelector(".divFather h1");


/* =========================================================
   CONFIGURAÇÕES
   ========================================================= */

/*
    Quanto maior o valor, mais rápido o scroll
    acompanha a posição real.

    0.08 = movimento suave.
*/
const suavidade = 0.08;


/*
    O mesmo valor usado no HTML:

        data-speed="0.3"

    Quanto menor o valor, mais devagar a imagem
    se movimenta em relação ao scroll.
*/
const velocidadeParallax =
    Number(imagem.dataset.speed) || 0.3;


/* =========================================================
   VARIÁVEIS
   ========================================================= */

let scrollAlvo = 0;
let scrollAtual = 0;


/* =========================================================
   CRIA O ESPAÇO REAL DA PÁGINA
   =========================================================

   Como o conteúdo ficará em position: fixed,
   precisamos criar uma altura no body para que
   a barra de rolagem continue funcionando.
*/

function atualizarAltura() {

    document.body.style.height =
        `${content.scrollHeight}px`;
}


/* =========================================================
   ATUALIZA A ALTURA AO CARREGAR
   ========================================================= */

window.addEventListener("load", atualizarAltura);


/* =========================================================
   ATUALIZA A ALTURA SE A JANELA MUDAR
   ========================================================= */

window.addEventListener("resize", atualizarAltura);


/* =========================================================
   PEGA A POSIÇÃO DO SCROLL
   ========================================================= */

window.addEventListener(
    "scroll",
    () => {

        scrollAlvo = window.scrollY;

    },
    { passive: true }
);


/* =========================================================
   FUNÇÃO PRINCIPAL DA ANIMAÇÃO
   ========================================================= */

function animar() {

    /*
        Suaviza o movimento.

        Exemplo:

        scrollAlvo = 500
        scrollAtual = 0

        O scrollAtual vai se aproximando
        de 500 aos poucos.
    */

    scrollAtual +=
        (scrollAlvo - scrollAtual) * suavidade;


    /*
    =======================================================
    1. MOVE O CONTEÚDO

    Isso cria o efeito de "smooth scroll".
    =======================================================
    */

    content.style.transform =
        `translate3d(0, ${-scrollAtual}px, 0)`;


    /*
    =======================================================
    2. PARALLAX DA IMAGEM

    A imagem não acompanha exatamente o scroll.

    Se o scroll for 500px e a velocidade for 0.3:

        500 * 0.3 = 150px

    Portanto a imagem se move de forma diferente
    do conteúdo.
    =======================================================
    */

    const movimentoImagem =
        scrollAtual * velocidadeParallax;


    imagem.style.transform =
        `translate3d(0, ${movimentoImagem}px, 0)`;


    /*
    =======================================================
    3. MOVIMENTO LEVE DO TEXTO

    Esse trecho é opcional, mas deixa o título
    com uma diferença de movimento semelhante
    ao efeito de profundidade.
    =======================================================
    */

    const movimentoTitulo =
        scrollAtual * 0.08;


    titulo.style.transform =
        `translate3d(0, ${movimentoTitulo}px, 0)`;


    /*
    =======================================================
    4. CONTINUA O LOOP

    requestAnimationFrame é a API nativa do navegador
    usada para criar animações suaves.
    =======================================================
    */

    requestAnimationFrame(animar);
}


/* =========================================================
   INICIA A ANIMAÇÃO
   ========================================================= */

atualizarAltura();
animar();
