// Botão "Imprimir" dos documentos: a política de segurança de conteúdo não aceita onclick na página.
document.addEventListener('click', (event) => {
    const alvo = event.target;
    if (alvo instanceof Element && alvo.closest('[data-imprimir]')) {
        window.print();
    }
});
