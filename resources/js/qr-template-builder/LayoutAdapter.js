import { FabricImage, Rect, Text, Textbox } from 'fabric';
import { getQrDataUrl } from './qrImage.js';
import {
    defaultTextStyle,
    generateElementId,
    mmToPx,
    normalizeElement,
    ptToPx,
    pxToMm,
    roundMm,
} from './utils.js';

/**
 * @typedef {object} AdapterContext
 * @property {number} scale
 * @property {string} sampleQrUrl
 * @property {Record<string, string>} samplePlaceholders
 * @property {boolean} sampleMode
 */

/**
 * @param {Record<string, unknown>} element
 * @param {AdapterContext} context
 * @returns {Promise<import('fabric').FabricObject|null>}
 */
export async function elementToFabricObject(element, context) {
    const normalized = normalizeElement(element);
    const { scale, sampleQrUrl, samplePlaceholders, sampleMode } = context;

    switch (normalized.type) {
        case 'rect':
            return createRectObject(normalized, scale);
        case 'qr':
            return await createQrObject(normalized, scale, sampleQrUrl);
        case 'text':
            return createTextObject(normalized, scale, samplePlaceholders, sampleMode);
        case 'image':
            return await createImageObject(normalized, scale);
        default:
            return null;
    }
}

/**
 * @param {Record<string, unknown>} element
 * @param {number} scale
 */
function createRectObject(element, scale) {
    const style = /** @type {Record<string, unknown>} */ (element.style ?? {});

    return new Rect({
        left: mmToPx(/** @type {number} */ (element.x), scale),
        top: mmToPx(/** @type {number} */ (element.y), scale),
        width: mmToPx(/** @type {number} */ (element.width), scale),
        height: mmToPx(/** @type {number} */ (element.height), scale),
        fill: style.fill ?? 'transparent',
        stroke: style.borderColor ?? '#002ecb',
        strokeWidth: style.borderWidth ?? 1.5,
        rx: mmToPx(/** @type {number} */ (style.borderRadius ?? 0), scale),
        ry: mmToPx(/** @type {number} */ (style.borderRadius ?? 0), scale),
        strokeUniform: true,
        objectCaching: false,
        data: {
            elementId: element.id,
            elementType: 'rect',
            schema: element,
        },
    });
}

/**
 * @param {Record<string, unknown>} element
 * @param {number} scale
 * @param {string} sampleQrUrl
 */
async function createQrObject(element, scale, sampleQrUrl) {
    const widthPx = mmToPx(/** @type {number} */ (element.width), scale);
    const heightPx = mmToPx(/** @type {number} */ (element.height), scale);
    const pixelSize = Math.max(widthPx, heightPx);
    const dataUrl = await getQrDataUrl(sampleQrUrl, pixelSize);

    const image = await FabricImage.fromURL(dataUrl, { crossOrigin: 'anonymous' });

    image.set({
        left: mmToPx(/** @type {number} */ (element.x), scale),
        top: mmToPx(/** @type {number} */ (element.y), scale),
        scaleX: widthPx / image.width,
        scaleY: heightPx / image.height,
        objectCaching: false,
        data: {
            elementId: element.id,
            elementType: 'qr',
            schema: element,
        },
    });

    return image;
}

/**
 * @param {Record<string, unknown>} element
 * @param {number} scale
 * @param {Record<string, string>} samplePlaceholders
 * @param {boolean} sampleMode
 */
function createTextObject(element, scale, samplePlaceholders, sampleMode) {
    const style = /** @type {Record<string, unknown>} */ ({ ...defaultTextStyle(), ...(element.style ?? {}) });
    const mode = element.mode ?? 'static';
    const text = resolveTextContent(element, samplePlaceholders, sampleMode);
    const baseOptions = {
        left: mmToPx(/** @type {number} */ (element.x), scale),
        top: mmToPx(/** @type {number} */ (element.y), scale),
        width: mmToPx(/** @type {number} */ (element.width), scale),
        fontSize: ptToPx(/** @type {number} */ (style.fontSize ?? 8)),
        fontWeight: style.fontWeight ?? 'normal',
        fill: style.color ?? '#111827',
        textAlign: style.textAlign ?? 'center',
        objectCaching: false,
        data: {
            elementId: element.id,
            elementType: 'text',
            textMode: mode,
            schema: element,
        },
    };

    if (mode === 'static') {
        return new Textbox(text, {
            ...baseOptions,
            height: mmToPx(/** @type {number} */ (element.height), scale),
            splitByGrapheme: true,
        });
    }

    return new Text(text, {
        ...baseOptions,
        width: mmToPx(/** @type {number} */ (element.width), scale),
        editable: false,
        selectable: true,
    });
}

/**
 * @param {Record<string, unknown>} element
 * @param {Record<string, string>} samplePlaceholders
 * @param {boolean} sampleMode
 */
function resolveTextContent(element, samplePlaceholders, sampleMode) {
    if (element.mode === 'static') {
        return String(element.content ?? '');
    }

    const field = String(element.field ?? 'field');

    if (! sampleMode) {
        return `{${field}}`;
    }

    return samplePlaceholders[field] ?? `{${field}}`;
}

/**
 * @param {Record<string, unknown>} element
 * @param {number} scale
 */
async function createImageObject(element, scale) {
    const path = String(element.path ?? '').trim();
    const widthPx = mmToPx(/** @type {number} */ (element.width), scale);
    const heightPx = mmToPx(/** @type {number} */ (element.height), scale);
    const left = mmToPx(/** @type {number} */ (element.x), scale);
    const top = mmToPx(/** @type {number} */ (element.y), scale);

    if (! path) {
        return new Rect({
            left,
            top,
            width: widthPx,
            height: heightPx,
            fill: '#f3f4f6',
            stroke: '#d1d5db',
            strokeWidth: 1,
            strokeDashArray: [4, 4],
            data: {
                elementId: element.id,
                elementType: 'image',
                schema: element,
                isPlaceholder: true,
            },
        });
    }

    try {
        const image = await FabricImage.fromURL(path, { crossOrigin: 'anonymous' });

        image.set({
            left,
            top,
            scaleX: widthPx / image.width,
            scaleY: heightPx / image.height,
            objectCaching: false,
            data: {
                elementId: element.id,
                elementType: 'image',
                schema: element,
            },
        });

        return image;
    } catch {
        return new Rect({
            left,
            top,
            width: widthPx,
            height: heightPx,
            fill: '#fef2f2',
            stroke: '#fca5a5',
            strokeWidth: 1,
            data: {
                elementId: element.id,
                elementType: 'image',
                schema: element,
                loadFailed: true,
            },
        });
    }
}

/**
 * @param {import('fabric').FabricObject} object
 * @param {number} scale
 * @returns {Record<string, unknown>|null}
 */
export function fabricObjectToElement(object, scale) {
    if (object.data?.isGrid) {
        return null;
    }

    const elementType = object.data?.elementType;
    const elementId = object.data?.elementId ?? generateElementId();
    const x = pxToMm(object.left, scale);
    const y = pxToMm(object.top, scale);
    const width = pxToMm(object.getScaledWidth(), scale);
    const height = pxToMm(object.getScaledHeight(), scale);

    if (elementType === 'qr') {
        return {
            id: elementId,
            type: 'qr',
            x,
            y,
            width,
            height,
        };
    }

    if (elementType === 'rect') {
        const schema = /** @type {Record<string, unknown>} */ (object.data?.schema ?? {});

        return {
            id: elementId,
            type: 'rect',
            x,
            y,
            width,
            height,
            style: {
                borderWidth: object.strokeWidth ?? 1.5,
                borderColor: object.stroke ?? '#002ecb',
                borderRadius: pxToMm(object.rx ?? 0, scale),
                fill: object.fill ?? 'transparent',
                ...(schema.style ?? {}),
            },
        };
    }

    if (elementType === 'text') {
        const schema = /** @type {Record<string, unknown>} */ (object.data?.schema ?? {});
        const mode = object.data?.textMode ?? schema.mode ?? 'static';
        const style = {
            ...defaultTextStyle(),
            ...(schema.style ?? {}),
            fontWeight: object.fontWeight ?? 'normal',
            color: object.fill ?? '#111827',
            textAlign: object.textAlign ?? 'center',
        };

        if (mode === 'field') {
            return {
                id: elementId,
                type: 'text',
                mode: 'field',
                field: schema.field,
                x,
                y,
                width,
                height,
                style,
            };
        }

        return {
            id: elementId,
            type: 'text',
            mode: 'static',
            content: object.text ?? '',
            x,
            y,
            width,
            height,
            style,
        };
    }

    if (elementType === 'image') {
        const schema = /** @type {Record<string, unknown>} */ (object.data?.schema ?? {});

        return {
            id: elementId,
            type: 'image',
            path: schema.path ?? '',
            x,
            y,
            width,
            height,
        };
    }

    return null;
}

/**
 * @param {import('fabric').Canvas} canvas
 * @param {number} scale
 * @returns {Record<string, unknown>[]}
 */
export function exportElementsFromCanvas(canvas, scale) {
    return canvas
        .getObjects()
        .map((object) => fabricObjectToElement(object, scale))
        .filter((element) => element !== null);
}

/**
 * @param {Record<string, unknown>[]} elements
 * @param {AdapterContext} context
 * @returns {Promise<import('fabric').FabricObject[]>}
 */
export async function elementsToFabricObjects(elements, context) {
    const objects = [];

    for (const element of elements.map(normalizeElement)) {
        const object = await elementToFabricObject(element, context);

        if (object) {
            objects.push(object);
        }
    }

    return objects;
}

/**
 * @param {import('fabric').FabricObject} object
 * @param {Record<string, string>} samplePlaceholders
 * @param {boolean} sampleMode
 */
export function updateFieldTextDisplay(object, samplePlaceholders, sampleMode) {
    if (object.data?.elementType !== 'text' || object.data?.textMode !== 'field') {
        return;
    }

    const schema = /** @type {Record<string, unknown>} */ (object.data?.schema ?? {});
    const field = String(schema.field ?? 'field');
    const text = sampleMode
        ? (samplePlaceholders[field] ?? `{${field}}`)
        : `{${field}}`;

    object.set('text', text);
}
