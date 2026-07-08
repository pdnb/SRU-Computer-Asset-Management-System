export function generateElementId() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    if (typeof crypto !== 'undefined' && typeof crypto.getRandomValues === 'function') {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[018]/g, (character) => {
            const random = crypto.getRandomValues(new Uint8Array(1))[0];

            return (Number(character) ^ (random & (15 >> (Number(character) / 4)))).toString(16);
        });
    }

    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
        const random = (Math.random() * 16) | 0;
        const value = character === 'x' ? random : (random & 0x3) | 0x8;

        return value.toString(16);
    });
}

export function roundMm(value) {
    return Math.round(value * 10) / 10;
}

export function pxToMm(px, scale) {
    return roundMm(px / scale);
}

export function mmToPx(mm, scale) {
    return mm * scale;
}

export function ptToPx(pt) {
    return pt * (96 / 72);
}

export function defaultTextStyle() {
    return {
        fontSize: 8,
        fontWeight: 'normal',
        color: '#111827',
        textAlign: 'center',
        textTransform: 'none',
    };
}

export function normalizeElement(element) {
    const normalized = {
        ...element,
        id: element.id ?? generateElementId(),
    };

    if (normalized.type === 'text' && ! normalized.style) {
        normalized.style = defaultTextStyle();
    }

    if (normalized.type === 'rect' && ! normalized.style) {
        normalized.style = {
            borderWidth: 1.5,
            borderColor: '#002ecb',
            borderRadius: 2,
            fill: 'transparent',
        };
    }

    return normalized;
}
