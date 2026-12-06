// Leitor de carteirinha: leitor USB digita o código e dá Enter (o formulário já resolve); a câmera usa o BarcodeDetector do navegador.
const form = document.querySelector('[data-leitor]');

if (form instanceof HTMLFormElement) {
    const campo = form.querySelector('[data-leitor-codigo]');
    const botao = form.querySelector('[data-leitor-camera]');
    const video = form.querySelector('[data-leitor-video]');

    if ('BarcodeDetector' in window && navigator.mediaDevices?.getUserMedia && botao instanceof HTMLElement && video instanceof HTMLVideoElement && campo instanceof HTMLInputElement) {
        botao.hidden = false;
        botao.addEventListener('click', async () => {
            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            const fluxo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = fluxo;
            video.hidden = false;
            await video.play();

            const ler = async () => {
                const achados = await detector.detect(video).catch(() => []);
                if (achados.length > 0) {
                    fluxo.getTracks().forEach((faixa) => faixa.stop());
                    campo.value = achados[0].rawValue;
                    form.requestSubmit();

                    return;
                }
                requestAnimationFrame(ler);
            };
            ler();
        });
    }
}
