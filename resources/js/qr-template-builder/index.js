import { FabricEditor } from './FabricEditor.js';
import { normalizeElement } from './utils.js';

document.addEventListener('alpine:init', () => {
    Alpine.data('qrTemplateBuilder', (config) => ({
        scale: config.scale ?? 3.5,
        fieldPalettes: config.fieldPalettes ?? {},
        samplePlaceholders: config.samplePlaceholders ?? {},
        templateType: config.templateType ?? 'asset',
        widthMm: config.widthMm ?? 66,
        heightMm: config.heightMm ?? 92,
        statePath: config.statePath ?? 'layout_json',
        sampleQrUrl: config.sampleQrUrl ?? '',

        editor: null,
        selectedElement: null,
        layers: [],
        sidebarTab: 'elements',
        sampleMode: true,
        gridEnabled: true,
        zoomPercent: 100,
        syncing: false,

        init() {
            this.$nextTick(() => {
                const canvas = this.$refs.fabricCanvas;

                if (! canvas) {
                    return;
                }

                this.editor = new FabricEditor(canvas, {
                    scale: this.scale,
                    sampleQrUrl: this.resolveSampleQrUrl(),
                    samplePlaceholders: this.samplePlaceholders,
                    templateType: this.templateType,
                    widthMm: this.widthMm,
                    heightMm: this.heightMm,
                    onChange: () => this.sync(),
                    onSelectionChange: (element) => {
                        this.selectedElement = element;
                        this.refreshLayers();

                        if (element) {
                            this.sidebarTab = 'properties';
                        }
                    },
                });

                this.editor.setSampleMode(this.sampleMode);
                this.editor.setGridEnabled(this.gridEnabled);
                this.loadFromWire();
                this.refreshLayers();
            });

            this.$watch('$wire.data.layout_json', () => {
                if (this.syncing || ! this.editor) {
                    return;
                }

                this.loadFromWire();
            });

            this.$watch('$wire.data.label_width_mm', (value) => {
                this.widthMm = Number(value) || this.widthMm;

                if (this.editor) {
                    this.editor.setLabelSize(this.widthMm, this.heightMm);
                }
            });

            this.$watch('$wire.data.label_height_mm', (value) => {
                this.heightMm = Number(value) || this.heightMm;

                if (this.editor) {
                    this.editor.setLabelSize(this.widthMm, this.heightMm);
                }
            });

            this.$watch('$wire.data.type', (value) => {
                this.templateType = value || this.templateType;

                if (this.editor) {
                    this.editor.sampleQrUrl = this.resolveSampleQrUrl();
                    this.editor.setTemplateType(this.templateType);
                }
            });

            this.$watch('sampleMode', (value) => {
                this.editor?.setSampleMode(value);
            });

            this.$watch('gridEnabled', (value) => {
                this.editor?.setGridEnabled(value);
            });
        },

        resolveSampleQrUrl() {
            const samples = this.samplePlaceholders[this.templateType] ?? {};

            return samples.url ?? this.sampleQrUrl ?? '';
        },

        wirePath() {
            return `data.${this.statePath}`;
        },

        get fieldsForType() {
            return this.fieldPalettes[this.templateType] ?? {};
        },

        get zoomLabel() {
            return `${this.zoomPercent}%`;
        },

        loadFromWire() {
            if (! this.editor) {
                return;
            }

            const raw = this.$wire.get(this.wirePath()) ?? '{}';

            try {
                const parsed = typeof raw === 'string' ? JSON.parse(raw) : raw;
                const elements = Array.isArray(parsed?.elements)
                    ? parsed.elements.map(normalizeElement)
                    : [];

                this.editor.loadElements(elements);
                this.refreshLayers();
            } catch {
                this.editor.loadElements([]);
                this.refreshLayers();
            }
        },

        sync() {
            if (! this.editor) {
                return;
            }

            this.syncing = true;

            const elements = this.editor.exportElements();
            const payload = JSON.stringify({ elements }, null, 2);

            this.$wire.set(this.wirePath(), payload, false);
            this.refreshLayers();

            this.$nextTick(() => {
                this.syncing = false;
            });
        },

        refreshLayers() {
            this.layers = this.editor?.getLayers() ?? [];
        },

        setSidebarTab(tab) {
            this.sidebarTab = tab;
        },

        addQr() {
            this.editor?.addQr();
        },

        addStaticText() {
            this.editor?.addStaticText();
        },

        addFieldText(field) {
            this.editor?.addFieldText(field);
        },

        addRect() {
            this.editor?.addRect();
        },

        addImage() {
            this.editor?.addImage();
        },

        selectLayer(id) {
            this.editor?.selectById(id);
        },

        moveSelected(direction) {
            this.editor?.moveSelected(direction);
        },

        deleteSelected() {
            this.editor?.deleteSelected();
        },

        zoomIn() {
            if (! this.editor) {
                return;
            }

            this.editor.zoomIn();
            this.zoomPercent = Math.round(this.editor.zoom * 100);
        },

        zoomOut() {
            if (! this.editor) {
                return;
            }

            this.editor.zoomOut();
            this.zoomPercent = Math.round(this.editor.zoom * 100);
        },

        zoomFit() {
            if (! this.editor) {
                return;
            }

            this.editor.zoomFit();
            this.zoomPercent = Math.round(this.editor.zoom * 100);
        },

        updateSelected(property, value) {
            if (! this.selectedElement || ! this.editor) {
                return;
            }

            const patch = { [property]: value };
            this.editor.updateSelectedElement(patch);
            this.selectedElement = this.editor.getSelectedElement();
        },

        updateSelectedStyle(key, value) {
            if (! this.selectedElement || ! this.editor) {
                return;
            }

            this.editor.updateSelectedElement({
                style: {
                    ...(this.selectedElement.style ?? {}),
                    [key]: value,
                },
            });
            this.selectedElement = this.editor.getSelectedElement();
        },
    }));
});
