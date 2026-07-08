import { Line } from 'fabric';
import { mmToPx } from './utils.js';

/**
 * @param {import('fabric').Canvas} canvas
 * @param {number} widthMm
 * @param {number} heightMm
 * @param {number} scale
 * @param {number} gridMm
 * @returns {import('fabric').Line[]}
 */
export function createGridLines(widthMm, heightMm, scale, gridMm = 1) {
    const lines = [];
    const widthPx = mmToPx(widthMm, scale);
    const heightPx = mmToPx(heightMm, scale);
    const stepPx = mmToPx(gridMm, scale);

    for (let x = 0; x <= widthPx; x += stepPx) {
        lines.push(new Line([x, 0, x, heightPx], {
            stroke: '#e5e7eb',
            strokeWidth: x === 0 || x === widthPx ? 1 : 0.5,
            selectable: false,
            evented: false,
            data: { isGrid: true },
        }));
    }

    for (let y = 0; y <= heightPx; y += stepPx) {
        lines.push(new Line([0, y, widthPx, y], {
            stroke: '#e5e7eb',
            strokeWidth: y === 0 || y === heightPx ? 1 : 0.5,
            selectable: false,
            evented: false,
            data: { isGrid: true },
        }));
    }

    return lines;
}

/**
 * @param {import('fabric').Canvas} canvas
 */
export function removeGridLines(canvas) {
    const gridObjects = canvas.getObjects().filter((object) => object.data?.isGrid === true);

    gridObjects.forEach((object) => canvas.remove(object));
}

/**
 * @param {import('fabric').Canvas} canvas
 * @param {boolean} enabled
 * @param {number} widthMm
 * @param {number} heightMm
 * @param {number} scale
 */
export function setGridVisible(canvas, enabled, widthMm, heightMm, scale) {
    removeGridLines(canvas);

    if (! enabled) {
        canvas.requestRenderAll();

        return;
    }

    const lines = createGridLines(widthMm, heightMm, scale);

    lines.forEach((line) => canvas.add(line));

    lines.forEach((line) => canvas.sendObjectToBack(line));

    canvas.requestRenderAll();
}
