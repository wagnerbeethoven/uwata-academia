// Evita envio duplicado: depois do primeiro envio de um formulário POST, os botões de envio ficam desativados.
// Cobrança, pagamento e matrícula repetidos por duplo clique são o caso real. Voltar pelo histórico reativa os botões.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || event.defaultPrevented) {
        return;
    }
    // Adia a desativação para depois do envio: botão desativado no meio do evento perde o seu name e value.
    window.setTimeout(() => {
        form.setAttribute('aria-busy', 'true');
        form.querySelectorAll('button[type="submit"], button:not([type])').forEach((botao) => {
            botao.disabled = true;
        });
    }, 0);
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }
    document.querySelectorAll('form[aria-busy="true"]').forEach((form) => {
        form.removeAttribute('aria-busy');
        form.querySelectorAll('button[disabled]').forEach((botao) => {
            botao.disabled = false;
        });
    });
});
