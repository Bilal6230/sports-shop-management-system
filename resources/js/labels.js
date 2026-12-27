/**
 * Barcode labels: drawing the barcode and printing on a label roll or A4.
 *
 * On a roll every label is its own page, so the page must be exactly as big
 * as the label.
 */
export const LABEL_PAPERS = {
    'roll-50x25': { label: 'Label roll, 50 × 25 mm', page: '50mm 25mm', margin: '0' },
    'roll-40x30': { label: 'Label roll, 40 × 30 mm', page: '40mm 30mm', margin: '0' },
    a4: { label: 'A4 sheet, cut by hand', page: 'A4', margin: '8mm' },
};

function isEan13(code) {
    if (!/^\d{13}$/.test(code)) return false;
    const sum = [...code.slice(0, 12)].reduce((total, digit, i) => total + Number(digit) * (i % 2 ? 3 : 1), 0);
    return (10 - (sum % 10)) % 10 === Number(code[12]);
}

/** The barcode as SVG markup. The library only loads when labels are printed. */
export async function barcodeSvg(code) {
    const { default: JsBarcode } = await import('jsbarcode');
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    JsBarcode(svg, code, { format: isEan13(code) ? 'EAN13' : 'CODE128', flat: true, displayValue: false, margin: 0 });
    svg.setAttribute('preserveAspectRatio', 'none');
    svg.removeAttribute('width');
    svg.removeAttribute('height');
    return svg.outerHTML;
}

/** Print only #label-sheet, on the chosen paper. */
export function printLabels(paper) {
    const { page, margin } = LABEL_PAPERS[paper];
    const style = document.createElement('style');
    style.textContent = `@page { size: ${page}; margin: ${margin}; }`;
    document.head.append(style);
    document.body.classList.add('printing-labels');
    window.addEventListener(
        'afterprint',
        () => {
            style.remove();
            document.body.classList.remove('printing-labels');
        },
        { once: true },
    );
    window.print();
}
