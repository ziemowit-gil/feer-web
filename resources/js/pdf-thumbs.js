import * as pdfjsLib from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;

/**
 * Render the first page of each PDF into its canvas. On any failure the canvas
 * is left untouched (transparent), so the icon behind it stays visible as a
 * graceful fallback.
 */
export async function renderPdfThumbs(canvases) {
    for (const canvas of canvases) {
        const url = canvas.dataset.pdfThumb;
        const wrap = canvas.closest('[data-thumb-wrap]');

        if (!url) {
            continue;
        }

        try {
            const pdf = await pdfjsLib.getDocument(url).promise;
            const page = await pdf.getPage(1);

            const base = page.getViewport({ scale: 1 });
            const targetWidth = (canvas.clientWidth || 400) * (window.devicePixelRatio || 1);
            const viewport = page.getViewport({ scale: targetWidth / base.width });

            canvas.width = viewport.width;
            canvas.height = viewport.height;

            await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;

            wrap?.classList.add('pdf-thumb-loaded');
        } catch (error) {
            wrap?.classList.add('pdf-thumb-failed');
        }
    }
}

/**
 * Pierwsza strona PDF (plik z formularza albo adres) jako data URL JPEG — zapasowa miniaturka
 * wysyłana z panelu, gdy serwer nie umie sam wyrenderować PDF.
 */
export async function pdfFirstPageDataUrl(source, width = 800) {
    const data = source instanceof Blob ? { data: new Uint8Array(await source.arrayBuffer()) } : source;
    const pdf = await pdfjsLib.getDocument(data).promise;
    const page = await pdf.getPage(1);
    const base = page.getViewport({ scale: 1 });
    const viewport = page.getViewport({ scale: width / base.width });
    const canvas = document.createElement('canvas');
    canvas.width = viewport.width;
    canvas.height = viewport.height;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    await page.render({ canvasContext: ctx, viewport }).promise;

    return canvas.toDataURL('image/jpeg', 0.82);
}

/** Panel materiałów: po wybraniu pliku lub zaznaczeniu „Odśwież miniaturkę” wypełnia ukryte pole obrazem. */
export function bindPdfThumbInput(input) {
    const fileInput = document.querySelector(input.dataset.pdfThumbFile);
    const refresh = document.querySelector(input.dataset.pdfThumbRefresh);

    const fill = async (source) => {
        input.value = '';
        if (!source) return;
        try {
            input.value = await pdfFirstPageDataUrl(source);
        } catch (error) {
            input.value = '';
        }
    };

    fileInput?.addEventListener('change', () => fill(fileInput.files?.[0] ?? null));
    refresh?.addEventListener('change', () => {
        if (fileInput?.files?.length) return;
        fill(refresh.checked ? input.dataset.pdfThumbCurrent : null);
    });
}
