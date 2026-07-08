import QRCode from 'qrcode';

const cache = new Map();

/**
 * @param {string} url
 * @param {number} pixelSize
 * @returns {Promise<string>}
 */
export async function getQrDataUrl(url, pixelSize) {
    const size = Math.max(64, Math.round(pixelSize));
    const key = `${url}:${size}`;

    if (cache.has(key)) {
        return cache.get(key);
    }

    const dataUrl = await QRCode.toDataURL(url, {
        margin: 1,
        errorCorrectionLevel: 'M',
        width: size,
    });

    cache.set(key, dataUrl);

    return dataUrl;
}

export function clearQrCache() {
    cache.clear();
}
