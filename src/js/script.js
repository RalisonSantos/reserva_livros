document.addEventListener("DOMContentLoaded", () => {

    /* =====================================================
       ELEMENTOS
       ===================================================== */

    const sections = document.querySelectorAll("main > section");
    const hero = sections[0];

    // O SVG da primeira seção será tratado como a imagem do hero
    const svgHero = document.querySelector(".img-hero");


    /* =====================================================
       1. MENU
       ===================================================== */

    const menu = document.querySelector(".menu");
    const menuButton = document.querySelector(".btn");

    if (menu && menuButton) {

        menuButton.addEventListener("click", () => {

            menu.classList.toggle("active");
            menuButton.classList.toggle("active");

        });

    }


    /* =====================================================
       2. ANIMAÇÃO DE ENTRADA
       =====================================================

       IntersectionObserver é nativo do JavaScript.
       Não utiliza GSAP.
    */

    const elementosAnimados = document.querySelectorAll(
        ".content-hero, .img-hero, .content-cards, " +
        ".content-main, .location, .review, .content-footer"
    );


    elementosAnimados.forEach((elemento) => {

        elemento.classList.add("js-animacao");

    });


    const observer = new IntersectionObserver((entradas) => {

        entradas.forEach((entrada) => {

            if (entrada.isIntersecting) {

                entrada.target.classList.add("visivel");

            }

        });

    }, {

        threshold: 0.15

    });


    elementosAnimados.forEach((elemento) => {

        observer.observe(elemento);

    });


    /* =====================================================
       3. CADA SECTION É UMA ETAPA DA ANIMAÇÃO
       ===================================================== */

    const sectionObserver = new IntersectionObserver((entradas) => {

        entradas.forEach((entrada) => {

            if (entrada.isIntersecting) {

                entrada.target.classList.add(
                    "section-visivel"
                );

            }

        });

    }, {

        threshold: 0.2

    });


    sections.forEach((section) => {

        section.classList.add("section-animada");

        sectionObserver.observe(section);

    });


    /* =====================================================
       4. SCROLL SUAVE + PARALLAX
       ===================================================== */

    let scrollAlvo = window.scrollY;

    let scrollSuave = window.scrollY;

    /*
        Quanto menor esse número,
        mais suave fica o movimento.
    */

    const suavidade = 0.08;


    window.addEventListener("scroll", () => {

        scrollAlvo = window.scrollY;

    }, {

        passive: true

    });


    function animarScroll() {

        /*
            Faz o scroll visual chegar
            suavemente até o scroll real.
        */

        scrollSuave +=
            (scrollAlvo - scrollSuave) *
            suavidade;


        /* =================================================
           HERO
           ================================================= */

        if (hero) {

            const top =
                hero.offsetTop;

            const altura =
                hero.offsetHeight;


            /*
                Calcula o progresso dentro
                da primeira section.

                0 = começo
                1 = final
            */

            let progresso =
                (scrollSuave - top) /
                altura;


            progresso = Math.max(
                0,
                Math.min(1, progresso)
            );


            /* =============================================
               SVG HERO

               .svg-hero é o elemento principal
               da animação.
            ============================================= */

            if (svgHero) {

                /*
                    Faz o SVG subir.
                */

                const movimento =
                    progresso * -90;


                /*
                    Faz um pequeno zoom.
                */

                const escala =
                    1 + progresso * 0.08;


                svgHero.style.transform =
                    `translate3d(0, ${movimento}px, 0) scale(${escala})`;

            }


            /* =============================================
               IMAGEM DO HERO
            ============================================= */

            const imagemHero =
                document.querySelector(".img-hero");


            if (imagemHero) {

                const movimento =
                    progresso * 50;


                imagemHero.style.transform =
                    `translate3d(0, ${movimento}px, 0)`;

            }


            /* =============================================
               TEXTO DO HERO
            ============================================= */

            const textoHero =
                document.querySelector(".content-hero");


            if (textoHero) {

                const movimento =
                    progresso * -25;


                textoHero.style.transform =
                    `translate3d(0, ${movimento}px, 0)`;

            }

        }


        /*
            Continua executando a animação.
        */

        requestAnimationFrame(animarScroll);

    }


    /*
        Inicia a animação.
    */

    animarScroll();


    /* =====================================================
       5. CARROSSEL DE LIVROS
       =====================================================

       Substitui o SlideNav que estava
       no seu JavaScript original.
    */

    function criarSlider(wrapperSelector, slideSelector) {

        const wrapper =
            document.querySelector(wrapperSelector);


        const slide =
            document.querySelector(slideSelector);


        /*
            Se os elementos não existirem,
            não faz nada.
        */

        if (!wrapper || !slide) {

            return;

        }


        const itens =
            Array.from(slide.children);


        if (itens.length === 0) {

            return;

        }


        let indice = 0;


        /* =============================================
           ATUALIZA O SLIDER
        ============================================= */

        function atualizarSlider() {

            const largura =
                wrapper.clientWidth;


            slide.style.transform =
                `translate3d(${-indice * largura}px, 0, 0)`;

        }


        /* =============================================
           BOTÕES
        ============================================= */

        const areaBotoes =
            wrapper.parentElement;


        const anterior =
            areaBotoes.querySelector(".prev");


        const proximo =
            areaBotoes.querySelector(".next");


        /* =============================================
           PRÓXIMO
        ============================================= */

        if (proximo) {

            proximo.addEventListener("click", () => {

                if (indice < itens.length - 1) {

                    indice++;

                } else {

                    indice = 0;

                }

                atualizarSlider();

            });

        }


        /* =============================================
           ANTERIOR
        ============================================= */

        if (anterior) {

            anterior.addEventListener("click", () => {

                if (indice > 0) {

                    indice--;

                } else {

                    indice = itens.length - 1;

                }

                atualizarSlider();

            });

        }


        /*
            Atualiza quando a janela muda de tamanho.
        */

        window.addEventListener(
            "resize",
            atualizarSlider
        );


        atualizarSlider();

    }


    /* =====================================================
       SLIDER DOS LIVROS RECENTES
       ===================================================== */

    criarSlider(
        ".wrapper:not(#wrapper-review)",
        ".slide:not(#slide-review)"
    );


    /* =====================================================
       SLIDER DOS REVIEWS
       ===================================================== */

    criarSlider(
        "#wrapper-review",
        "#slide-review"
    );


    /* =====================================================
       6. LINKS COM #
       ===================================================== */

    document
        .querySelectorAll('a[href="#"]')
        .forEach((link) => {

            link.addEventListener("click", (event) => {

                event.preventDefault();

            });

        });


    /* =====================================================
       7. OTIMIZAÇÃO
       ===================================================== */

    if (svgHero) {

        svgHero.style.willChange =
            "transform";

    }


    const imagemHero =
        document.querySelector(".img-hero");


    if (imagemHero) {

        imagemHero.style.willChange =
            "transform";

    }


    const textoHero =
        document.querySelector(".content-hero");


    if (textoHero) {

        textoHero.style.willChange =
            "transform";

    }

});