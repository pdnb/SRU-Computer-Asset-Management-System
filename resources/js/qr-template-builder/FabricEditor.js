import { Canvas } from 'fabric';
import {
    elementToFabricObject,
    exportElementsFromCanvas,
    fabricObjectToElement,
    updateFieldTextDisplay,
} from './LayoutAdapter.js';
import { setGridVisible } from './grid.js';
import { getQrDataUrl } from './qrImage.js';
import {
    defaultTextStyle,
    generateElementId,
    mmToPx,
    normalizeElement,
    pxToMm,
    roundMm,
} from './utils.js';

export class FabricEditor {
    /**
     * @param {HTMLCanvasElement} canvasElement
     * @param {object} options
     * @param {number} options.scale
     * @param {string} options.sampleQrUrl
     * @param {Record<string, Record<string, string>>} options.samplePlaceholders
     * @param {string} options.templateType
     * @param {number} options.widthMm
     * @param {number} options.heightMm
     * @param {() => void} [options.onChange]
     * @param {(element: Record<string, unknown>|null) => void} [options.onSelectionChange]
     */
    constructor(canvasElement, options) {
        this.scale = options.scale ?? 3.5;
        this.sampleQrUrl = options.sampleQrUrl ?? '';
        this.samplePlaceholders = options.samplePlaceholders ?? {};
        this.templateType = options.templateType ?? 'asset';
        this.widthMm = options.widthMm ?? 66;
        this.heightMm = options.heightMm ?? 92;
        this.onChange = options.onChange ?? (() => {});
        this.onSelectionChange = options.onSelectionChange ?? (() => {});

        this.sampleMode = true;
        this.gridEnabled = true;
        this.zoom = 1;
        this.loading = false;
        this.qrRegenTimer = null;

        this.canvas = new Canvas(canvasElement, {
            width: mmToPx(this.widthMm, this.scale),
            height: mmToPx(this.heightMm, this.scale),
            backgroundColor: '#ffffff',
            selection: true,
            preserveObjectStacking: true,
        });

        this.bindCanvasEvents();
        this.bindKeyboard();
        setGridVisible(this.canvas, this.gridEnabled, this.widthMm, this.heightMm, this.scale);
    }

    get samplesForType() {
        return this.samplePlaceholders[this.templateType] ?? {};
    }

    get adapterContext() {
        return {
            scale: this.scale,
            sampleQrUrl: this.sampleQrUrl,
            samplePlaceholders: this.samplesForType,
            sampleMode: this.sampleMode,
        };
    }

    bindCanvasEvents() {
        const events = ['object:modified', 'object:added', 'object:removed', 'text:changed'];

        events.forEach((eventName) => {
            this.canvas.on(eventName, () => {
                if (this.loading) {
                    return;
                }

                if (eventName === 'object:modified') {
                    this.normalizeObjectScales();
                    this.scheduleQrRegen();
                }

                this.emitChange();
            });
        });

        this.canvas.on('selection:created', () => this.emitSelection());
        this.canvas.on('selection:updated', () => this.emitSelection());
        this.canvas.on('selection:cleared', () => this.emitSelection());

        this.canvas.on('object:moving', (event) => {
            if (! this.gridEnabled || ! event.target) {
                return;
            }

            const target = event.target;

            target.set({
                left: this.snapPx(target.left),
                top: this.snapPx(target.top),
            });
        });

        this.canvas.on('object:scaling', (event) => {
            if (! event.target) {
                return;
            }

            const target = event.target;
            const minPx = mmToPx(2, this.scale);

            if (target.getScaledWidth() < minPx) {
                target.scaleX = minPx / target.width;
            }

            if (target.getScaledHeight() < minPx) {
                target.scaleY = minPx / target.height;
            }
        });
    }

    bindKeyboard() {
        this.keyHandler = (event) => {
            if (! this.isFocused()) {
                return;
            }

            const target = event.target;
            const isInput = target instanceof HTMLInputElement
                || target instanceof HTMLTextAreaElement
                || target instanceof HTMLSelectElement;

            if (isInput) {
                return;
            }

            if (event.key === 'Escape') {
                this.canvas.discardActiveObject();
                this.canvas.requestRenderAll();
                this.emitSelection();

                return;
            }

            if (event.key === 'Delete' || event.key === 'Backspace') {
                event.preventDefault();
                this.deleteSelected();

                return;
            }

            const selected = this.getSelectedObject();

            if (! selected || ! this.canvas.getActiveObject()) {
                return;
            }

            const step = event.shiftKey ? 0.1 : 1;
            const delta = mmToPx(step, this.scale);
            let handled = true;

            switch (event.key) {
                case 'ArrowLeft':
                    selected.set('left', (selected.left ?? 0) - delta);
                    break;
                case 'ArrowRight':
                    selected.set('left', (selected.left ?? 0) + delta);
                    break;
                case 'ArrowUp':
                    selected.set('top', (selected.top ?? 0) - delta);
                    break;
                case 'ArrowDown':
                    selected.set('top', (selected.top ?? 0) + delta);
                    break;
                default:
                    handled = false;
            }

            if (handled) {
                event.preventDefault();
                selected.setCoords();
                this.canvas.requestRenderAll();
                this.emitChange();
                this.emitSelection();
            }
        };

        window.addEventListener('keydown', this.keyHandler);
    }

    isFocused() {
        return this.canvas.upperCanvasEl?.closest('.fi-qr-template-builder') !== null;
    }

    snapPx(value) {
        const mm = pxToMm(value, this.scale);

        return mmToPx(roundMm(Math.round(mm)), this.scale);
    }

    normalizeObjectScales() {
        this.canvas.getObjects().forEach((object) => {
            if (object.data?.isGrid) {
                return;
            }

            if ((object.scaleX ?? 1) === 1 && (object.scaleY ?? 1) === 1) {
                return;
            }

            const width = object.getScaledWidth();
            const height = object.getScaledHeight();

            object.set({
                width,
                height,
                scaleX: 1,
                scaleY: 1,
            });

            object.setCoords();
        });
    }

    scheduleQrRegen() {
        if (this.qrRegenTimer) {
            clearTimeout(this.qrRegenTimer);
        }

        this.qrRegenTimer = setTimeout(() => {
            this.regenerateQrImages();
        }, 100);
    }

    async regenerateQrImages() {
        const qrObjects = this.canvas.getObjects().filter((object) => object.data?.elementType === 'qr');

        for (const object of qrObjects) {
            const widthPx = object.getScaledWidth();
            const heightPx = object.getScaledHeight();
            const pixelSize = Math.max(widthPx, heightPx);
            const dataUrl = await getQrDataUrl(this.sampleQrUrl, pixelSize);

            await object.setSrc(dataUrl);
            object.set({
                scaleX: widthPx / object.width,
                scaleY: heightPx / object.height,
            });
            object.setCoords();
        }

        this.canvas.requestRenderAll();
    }

    async loadElements(elements) {
        this.loading = true;
        this.canvas.discardActiveObject();
        this.canvas.clear();
        this.canvas.backgroundColor = '#ffffff';

        const normalized = (elements ?? []).map(normalizeElement);

        for (const element of normalized) {
            const object = await elementToFabricObject(element, this.adapterContext);

            if (object) {
                this.canvas.add(object);
            }
        }

        setGridVisible(this.canvas, this.gridEnabled, this.widthMm, this.heightMm, this.scale);
        this.applyZoom();
        this.loading = false;
        this.canvas.requestRenderAll();
        this.emitSelection();
    }

    exportElements() {
        return exportElementsFromCanvas(this.canvas, this.scale);
    }

    getSelectedObject() {
        return this.canvas.getActiveObject() ?? null;
    }

    getSelectedElement() {
        const object = this.getSelectedObject();

        if (! object || object.data?.isGrid) {
            return null;
        }

        return fabricObjectToElement(object, this.scale);
    }

    getLayers() {
        return this.canvas
            .getObjects()
            .filter((object) => ! object.data?.isGrid)
            .map((object) => {
                const element = fabricObjectToElement(object, this.scale);

                return {
                    id: object.data?.elementId,
                    label: this.layerLabel(element),
                    elementType: object.data?.elementType,
                };
            });
    }

    layerLabel(element) {
        if (! element) {
            return 'Element';
        }

        if (element.type === 'qr') {
            return 'QR Code';
        }

        if (element.type === 'rect') {
            return 'กรอบ';
        }

        if (element.type === 'image') {
            return 'รูปภาพ';
        }

        if (element.type === 'text' && element.mode === 'field') {
            return `Field: ${element.field}`;
        }

        if (element.type === 'text') {
            return `ข้อความ: ${String(element.content ?? '').slice(0, 24)}`;
        }

        return 'Element';
    }

    emitChange() {
        this.onChange();
    }

    emitSelection() {
        this.onSelectionChange(this.getSelectedElement());
    }

    setSampleMode(enabled) {
        this.sampleMode = enabled;

        this.canvas.getObjects().forEach((object) => {
            updateFieldTextDisplay(object, this.samplesForType, this.sampleMode);
        });

        this.canvas.requestRenderAll();
        this.emitChange();
    }

    setGridEnabled(enabled) {
        this.gridEnabled = enabled;
        setGridVisible(this.canvas, this.gridEnabled, this.widthMm, this.heightMm, this.scale);
    }

    setTemplateType(type) {
        this.templateType = type;

        this.canvas.getObjects().forEach((object) => {
            updateFieldTextDisplay(object, this.samplesForType, this.sampleMode);
        });

        this.canvas.requestRenderAll();
        this.emitChange();
    }

    setLabelSize(widthMm, heightMm) {
        this.widthMm = widthMm;
        this.heightMm = heightMm;
        this.syncBorderRect();
        this.applyZoom();
        setGridVisible(this.canvas, this.gridEnabled, this.widthMm, this.heightMm, this.scale);
    }

    syncBorderRect() {
        const border = this.canvas.getObjects().find((object) => {
            if (object.data?.elementType !== 'rect') {
                return false;
            }

            const element = fabricObjectToElement(object, this.scale);

            return element
                && element.x === 0
                && element.y === 0;
        });

        if (! border) {
            this.emitChange();

            return;
        }

        border.set({
            left: 0,
            top: 0,
            width: mmToPx(this.widthMm, this.scale),
            height: mmToPx(this.heightMm, this.scale),
            scaleX: 1,
            scaleY: 1,
        });
        border.setCoords();
        this.canvas.requestRenderAll();
        this.emitChange();
    }

    setZoom(zoom) {
        this.zoom = Math.min(2, Math.max(0.25, zoom));
        this.applyZoom();
    }

    zoomIn() {
        this.setZoom(this.zoom + 0.1);
    }

    zoomOut() {
        this.setZoom(this.zoom - 0.1);
    }

    zoomFit() {
        this.setZoom(1);
    }

    applyZoom() {
        const baseWidth = mmToPx(this.widthMm, this.scale);
        const baseHeight = mmToPx(this.heightMm, this.scale);

        this.canvas.setDimensions({ width: baseWidth, height: baseHeight });
        this.canvas.setZoom(this.zoom);
        this.canvas.requestRenderAll();
    }

    selectById(elementId) {
        const object = this.canvas.getObjects().find((item) => item.data?.elementId === elementId);

        if (! object) {
            return;
        }

        this.canvas.setActiveObject(object);
        this.canvas.requestRenderAll();
        this.emitSelection();
    }

    async addQr() {
        if (this.canvas.getObjects().some((object) => object.data?.elementType === 'qr')) {
            window.alert('template ต้องมี QR Code 1 อันเท่านั้น');

            return;
        }

        await this.addElement({
            type: 'qr',
            x: roundMm((this.widthMm - 50) / 2),
            y: 9,
            width: 50,
            height: 50,
        });
    }

    async addStaticText() {
        await this.addElement({
            type: 'text',
            mode: 'static',
            content: 'ข้อความ',
            style: defaultTextStyle(),
            x: 3,
            y: 3,
            width: this.widthMm - 6,
            height: 5,
        });
    }

    async addFieldText(field) {
        await this.addElement({
            type: 'text',
            mode: 'field',
            field,
            style: defaultTextStyle(),
            x: 3,
            y: 10,
            width: this.widthMm - 6,
            height: 5,
        });
    }

    async addRect() {
        await this.addElement({
            type: 'rect',
            x: 0,
            y: 0,
            width: this.widthMm,
            height: this.heightMm,
            style: {
                borderWidth: 1.5,
                borderColor: '#002ecb',
                borderRadius: 2,
                fill: 'transparent',
            },
        });
    }

    async addImage() {
        await this.addElement({
            type: 'image',
            path: '',
            x: 3,
            y: 3,
            width: 20,
            height: 10,
        });
    }

    async addElement(blueprint) {
        const element = normalizeElement({
            id: generateElementId(),
            ...blueprint,
        });

        const object = await elementToFabricObject(element, this.adapterContext);

        if (! object) {
            return;
        }

        this.canvas.add(object);
        this.canvas.setActiveObject(object);
        this.canvas.requestRenderAll();
        this.emitChange();
        this.emitSelection();
    }

    deleteSelected() {
        const object = this.getSelectedObject();

        if (! object || object.data?.isGrid) {
            return;
        }

        if (object.data?.elementType === 'qr') {
            window.alert('ไม่สามารถลบ QR Code ได้ — template ต้องมี QR 1 อัน');

            return;
        }

        this.canvas.remove(object);
        this.canvas.discardActiveObject();
        this.canvas.requestRenderAll();
        this.emitChange();
        this.emitSelection();
    }

    moveSelected(direction) {
        const object = this.getSelectedObject();

        if (! object) {
            return;
        }

        const objects = this.canvas.getObjects().filter((item) => ! item.data?.isGrid);
        const index = objects.indexOf(object);
        const target = direction === 'up' ? index - 1 : index + 1;

        if (target < 0 || target >= objects.length) {
            return;
        }

        const swap = objects[target];
        const allObjects = this.canvas.getObjects();
        const indexA = allObjects.indexOf(object);
        const indexB = allObjects.indexOf(swap);

        this.canvas.moveObjectTo(object, indexB);
        this.canvas.moveObjectTo(swap, indexA);
        this.canvas.requestRenderAll();
        this.emitChange();
    }

    updateSelectedElement(patch) {
        const object = this.getSelectedObject();

        if (! object || object.data?.isGrid) {
            return;
        }

        const scale = this.scale;
        const elementType = object.data?.elementType;

        if (patch.x !== undefined) {
            object.set('left', mmToPx(patch.x, scale));
        }

        if (patch.y !== undefined) {
            object.set('top', mmToPx(patch.y, scale));
        }

        if (patch.width !== undefined) {
            object.set({
                width: mmToPx(patch.width, scale),
                scaleX: 1,
            });
        }

        if (patch.height !== undefined) {
            object.set({
                height: mmToPx(patch.height, scale),
                scaleY: 1,
            });
        }

        if (elementType === 'text' && patch.content !== undefined && object.data?.textMode === 'static') {
            object.set('text', patch.content);
            object.data.schema = { ...object.data.schema, content: patch.content };
        }

        if (elementType === 'text' && patch.style) {
            const style = patch.style;
            object.data.schema = { ...object.data.schema, style: { ...(object.data.schema?.style ?? {}), ...style } };

            if (style.fontSize !== undefined) {
                object.set('fontSize', ptToPx(style.fontSize));
            }

            if (style.fontWeight !== undefined) {
                object.set('fontWeight', style.fontWeight);
            }

            if (style.color !== undefined) {
                object.set('fill', style.color);
            }

            if (style.textAlign !== undefined) {
                object.set('textAlign', style.textAlign);
            }
        }

        if (elementType === 'rect' && patch.style) {
            const style = patch.style;
            object.data.schema = { ...object.data.schema, style: { ...(object.data.schema?.style ?? {}), ...style } };

            if (style.borderWidth !== undefined) {
                object.set('strokeWidth', style.borderWidth);
            }

            if (style.borderColor !== undefined) {
                object.set('stroke', style.borderColor);
            }

            if (style.borderRadius !== undefined) {
                const radius = mmToPx(style.borderRadius, scale);
                object.set({ rx: radius, ry: radius });
            }

            if (style.fill !== undefined) {
                object.set('fill', style.fill);
            }
        }

        if (elementType === 'image' && patch.path !== undefined) {
            object.data.schema = { ...object.data.schema, path: patch.path };
            this.reloadImageObject(object, patch.path);
        }

        object.setCoords();
        this.canvas.requestRenderAll();
        this.scheduleQrRegen();
        this.emitChange();
        this.emitSelection();
    }

    async reloadImageObject(object, path) {
        const scale = this.scale;
        const widthPx = object.getScaledWidth();
        const heightPx = object.getScaledHeight();
        const left = object.left;
        const top = object.top;
        const elementId = object.data?.elementId;

        if (! path?.trim()) {
            return;
        }

        try {
            const image = await elementToFabricObject(
                normalizeElement({
                    id: elementId,
                    type: 'image',
                    path,
                    x: pxToMm(left, scale),
                    y: pxToMm(top, scale),
                    width: pxToMm(widthPx, scale),
                    height: pxToMm(heightPx, scale),
                }),
                this.adapterContext,
            );

            if (! image) {
                return;
            }

            this.canvas.remove(object);
            this.canvas.add(image);
            this.canvas.setActiveObject(image);
            this.canvas.requestRenderAll();
            this.emitChange();
            this.emitSelection();
        } catch {
            // Keep existing placeholder on failure.
        }
    }

    destroy() {
        if (this.qrRegenTimer) {
            clearTimeout(this.qrRegenTimer);
        }

        window.removeEventListener('keydown', this.keyHandler);
        this.canvas.dispose();
    }
}

function ptToPx(pt) {
    return pt * (96 / 72);
}
