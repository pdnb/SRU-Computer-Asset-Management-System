function generateElementId() {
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

document.addEventListener('alpine:init', () => {
    Alpine.data('qrTemplateBuilder', (config) => ({
        scale: config.scale ?? 3.5,
        fieldPalettes: config.fieldPalettes ?? {},
        samplePlaceholders: config.samplePlaceholders ?? {},
        templateType: config.templateType ?? 'asset',
        widthMm: config.widthMm ?? 66,
        heightMm: config.heightMm ?? 92,
        statePath: config.statePath ?? 'layout_json',
        elements: [],
        selectedId: null,
        sampleMode: true,
        syncing: false,
        drag: null,
        onDrag: null,
        endDrag: null,

        init() {
            this.onDrag = (event) => {
                if (! this.drag) {
                    return;
                }

                const element = this.elements.find((item) => item.id === this.drag.elementId);

                if (! element) {
                    return;
                }

                const deltaX = (event.clientX - this.drag.startX) / this.scale;
                const deltaY = (event.clientY - this.drag.startY) / this.scale;

                element.x = Math.max(0, Math.round((this.drag.originX + deltaX) * 10) / 10);
                element.y = Math.max(0, Math.round((this.drag.originY + deltaY) * 10) / 10);
            };

            this.endDrag = () => {
                window.removeEventListener('mousemove', this.onDrag);
                window.removeEventListener('mouseup', this.endDrag);
                this.drag = null;
                this.sync();
            };

            this.loadFromWire();

            this.$watch('$wire.data.layout_json', () => {
                if (this.syncing) {
                    return;
                }

                this.loadFromWire();
            });

            this.$watch('$wire.data.label_width_mm', (value) => {
                this.widthMm = Number(value) || this.widthMm;
                this.syncBorderRect();
            });

            this.$watch('$wire.data.label_height_mm', (value) => {
                this.heightMm = Number(value) || this.heightMm;
                this.syncBorderRect();
            });

            this.$watch('$wire.data.type', (value) => {
                this.templateType = value || this.templateType;
            });
        },

        wirePath() {
            return `data.${this.statePath}`;
        },

        get displayWidth() {
            return Math.round(this.widthMm * this.scale);
        },

        get displayHeight() {
            return Math.round(this.heightMm * this.scale);
        },

        get selectedElement() {
            return this.elements.find((element) => element.id === this.selectedId) ?? null;
        },

        get fieldsForType() {
            return this.fieldPalettes[this.templateType] ?? {};
        },

        get samplesForType() {
            return this.samplePlaceholders[this.templateType] ?? {};
        },

        loadFromWire() {
            const raw = this.$wire.get(this.wirePath()) ?? '{}';

            try {
                const parsed = typeof raw === 'string' ? JSON.parse(raw) : raw;
                this.elements = Array.isArray(parsed?.elements)
                    ? structuredClone(parsed.elements).map((element) => this.normalizeElement(element))
                    : [];
            } catch {
                this.elements = [];
            }

            if (this.selectedId && ! this.elements.some((element) => element.id === this.selectedId)) {
                this.selectedId = null;
            }
        },

        normalizeElement(element) {
            if (element.type === 'text' && ! element.style) {
                element.style = this.defaultTextStyle();
            }

            if (element.type === 'rect' && ! element.style) {
                element.style = {
                    borderWidth: 1.5,
                    borderColor: '#002ecb',
                    borderRadius: 2,
                    fill: 'transparent',
                };
            }

            return element;
        },

        sync() {
            this.syncing = true;

            const payload = JSON.stringify({ elements: this.elements }, null, 2);
            this.$wire.set(this.wirePath(), payload, false);

            this.$nextTick(() => {
                this.syncing = false;
            });
        },

        syncBorderRect() {
            const border = this.elements.find(
                (element) => element.type === 'rect' && element.x === 0 && element.y === 0,
            );

            if (! border) {
                return;
            }

            border.width = this.widthMm;
            border.height = this.heightMm;
            this.sync();
        },

        addQr() {
            if (this.elements.some((element) => element.type === 'qr')) {
                window.alert('template ต้องมี QR Code 1 อันเท่านั้น');

                return;
            }

            this.pushElement({
                type: 'qr',
                x: (this.widthMm - 50) / 2,
                y: 9,
                width: 50,
                height: 50,
            });
        },

        addStaticText() {
            this.pushElement({
                type: 'text',
                mode: 'static',
                content: 'ข้อความ',
                style: this.defaultTextStyle(),
                x: 3,
                y: 3,
                width: this.widthMm - 6,
                height: 5,
            });
        },

        addFieldText(field) {
            this.pushElement({
                type: 'text',
                mode: 'field',
                field,
                style: this.defaultTextStyle(),
                x: 3,
                y: 10,
                width: this.widthMm - 6,
                height: 5,
            });
        },

        addRect() {
            this.pushElement({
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
        },

        addImage() {
            this.pushElement({
                type: 'image',
                path: '',
                x: 3,
                y: 3,
                width: 20,
                height: 10,
            });
        },

        pushElement(blueprint) {
            const element = {
                id: generateElementId(),
                ...blueprint,
            };

            this.elements.push(element);
            this.selectedId = element.id;
            this.sync();
        },

        defaultTextStyle() {
            return {
                fontSize: 8,
                fontWeight: 'normal',
                color: '#111827',
                textAlign: 'center',
                textTransform: 'none',
            };
        },

        selectElement(id) {
            this.selectedId = id;
        },

        deleteSelected() {
            const element = this.selectedElement;

            if (! element) {
                return;
            }

            if (element.type === 'qr') {
                window.alert('ไม่สามารถลบ QR Code ได้ — template ต้องมี QR 1 อัน');

                return;
            }

            this.elements = this.elements.filter((item) => item.id !== element.id);
            this.selectedId = null;
            this.sync();
        },

        moveSelected(direction) {
            const index = this.elements.findIndex((element) => element.id === this.selectedId);

            if (index === -1) {
                return;
            }

            const target = direction === 'up' ? index - 1 : index + 1;

            if (target < 0 || target >= this.elements.length) {
                return;
            }

            const clone = [...this.elements];
            [clone[index], clone[target]] = [clone[target], clone[index]];
            this.elements = clone;
            this.sync();
        },

        elementClasses(element) {
            return this.selectedId === element.id
                ? 'ring-2 ring-primary-500 ring-offset-1'
                : 'ring-1 ring-gray-200';
        },

        rectStyle(element) {
            const style = element.style ?? {};

            return {
                left: `${element.x * this.scale}px`,
                top: `${element.y * this.scale}px`,
                width: `${element.width * this.scale}px`,
                height: `${element.height * this.scale}px`,
                border: `${style.borderWidth ?? 1}px solid ${style.borderColor ?? '#002ecb'}`,
                borderRadius: `${style.borderRadius ?? 0}px`,
                background: style.fill ?? 'transparent',
            };
        },

        textStyle(element) {
            const style = element.style ?? {};

            return {
                left: `${element.x * this.scale}px`,
                top: `${element.y * this.scale}px`,
                width: `${element.width * this.scale}px`,
                height: `${element.height * this.scale}px`,
                fontSize: `${style.fontSize ?? 8}pt`,
                fontWeight: style.fontWeight ?? 'normal',
                color: style.color ?? '#111827',
                textAlign: style.textAlign ?? 'center',
                textTransform: style.textTransform ?? 'none',
            };
        },

        boxStyle(element) {
            return {
                left: `${element.x * this.scale}px`,
                top: `${element.y * this.scale}px`,
                width: `${element.width * this.scale}px`,
                height: `${element.height * this.scale}px`,
            };
        },

        textContent(element) {
            if (element.mode === 'static') {
                return element.content ?? '';
            }

            if (! this.sampleMode) {
                return `{${element.field ?? 'field'}}`;
            }

            return this.samplesForType[element.field] ?? `{${element.field}}`;
        },

        startDrag(event, element) {
            if (event.target.closest('[data-resize-handle]')) {
                return;
            }

            event.preventDefault();
            this.selectedId = element.id;

            this.drag = {
                elementId: element.id,
                startX: event.clientX,
                startY: event.clientY,
                originX: element.x,
                originY: element.y,
            };

            window.addEventListener('mousemove', this.onDrag);
            window.addEventListener('mouseup', this.endDrag);
        },

        startResize(event, element) {
            event.preventDefault();
            event.stopPropagation();
            this.selectedId = element.id;

            const resize = {
                elementId: element.id,
                startX: event.clientX,
                startY: event.clientY,
                originWidth: element.width,
                originHeight: element.height,
            };

            const onResize = (moveEvent) => {
                const target = this.elements.find((item) => item.id === resize.elementId);

                if (! target) {
                    return;
                }

                const deltaX = (moveEvent.clientX - resize.startX) / this.scale;
                const deltaY = (moveEvent.clientY - resize.startY) / this.scale;

                target.width = Math.max(2, Math.round((resize.originWidth + deltaX) * 10) / 10);
                target.height = Math.max(2, Math.round((resize.originHeight + deltaY) * 10) / 10);
            };

            const endResize = () => {
                window.removeEventListener('mousemove', onResize);
                window.removeEventListener('mouseup', endResize);
                this.sync();
            };

            window.addEventListener('mousemove', onResize);
            window.addEventListener('mouseup', endResize);
        },

        ensureStyle(element) {
            if (! element.style) {
                element.style = this.defaultTextStyle();
            }
        },

        updateSelectedStyle(key, value) {
            const element = this.selectedElement;

            if (! element) {
                return;
            }

            if (element.type === 'text' || element.type === 'rect') {
                this.ensureStyle(element);
                element.style[key] = value;
                this.sync();
            }
        },

        updateSelected(property, value) {
            const element = this.selectedElement;

            if (! element) {
                return;
            }

            element[property] = value;
            this.sync();
        },
    }));
});
