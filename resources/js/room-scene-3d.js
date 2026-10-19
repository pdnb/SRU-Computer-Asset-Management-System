import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

/**
 * <room-scene-3d data-scene="{...}"> — ภาพจำลองห้องคอมพิวเตอร์ 3 มิติ
 * ข้อมูลมาจาก App\Services\RoomScene3dBuilder และอัปเดตผ่าน Livewire event "room-scene-updated"
 */

const STATUS_COLORS = {
    green: 0x10b981,
    yellow: 0xfbbf24,
    red: 0xef4444,
    gray: 0xcbd5e1,
};

const STATUS_LABELS = {
    green: 'พร้อมใช้',
    yellow: 'มีปัญหา',
    red: 'วิกฤต',
    gray: 'ไม่มีครุภัณฑ์',
};

const DESK = { width: 1.2, depth: 0.6, height: 0.75 };
const COLUMN_SPACING = 1.35;
const AISLE_WIDTH = 1.0;
const ROW_SPACING = 1.7;
const FIRST_ROW_Z = 1.2;
const INSTRUCTOR_Z = -1.6;
const WHITEBOARD_Z = -3.4;

function statusColor(color) {
    return STATUS_COLORS[color] ?? STATUS_COLORS.gray;
}

function deskPosition(desk, columns) {
    if (desk.isInstructor) {
        return new THREE.Vector3(0, 0, INSTRUCTOR_Z);
    }

    const half = columns / 2;
    const side = desk.col < half ? -1 : 1;
    const x = (desk.col - (columns - 1) / 2) * COLUMN_SPACING + side * (AISLE_WIDTH / 2);

    return new THREE.Vector3(x, 0, FIRST_ROW_Z + (desk.row - 1) * ROW_SPACING);
}

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) {
        node.className = className;
    }
    if (text !== undefined && text !== null) {
        node.textContent = String(text);
    }
    return node;
}

class RoomScene3d extends HTMLElement {
    connectedCallback() {
        if (this.renderer) {
            return;
        }

        this.desks = new Map();
        this.disposables = [];
        this.selectedId = null;
        this.needsRender = true;

        let scene;
        try {
            scene = JSON.parse(this.dataset.scene || '{}');
        } catch {
            scene = { columns: 6, desks: [] };
        }

        try {
            this.renderer = new THREE.WebGLRenderer({ antialias: true });
        } catch {
            this.showFallback('เบราว์เซอร์นี้ไม่รองรับ WebGL — กรุณาใช้ผัง 2D');
            return;
        }

        this.querySelector('[data-scene-fallback]')?.remove();
        this.setupRenderer();
        this.setupScene();
        this.setupPanel();
        this.setupEvents();
        this.applyScene(scene);
        this.frameCamera();
        this.loop();
    }

    disconnectedCallback() {
        cancelAnimationFrame(this.frame);
        this.resizeObserver?.disconnect();
        this.cleanups?.forEach((cleanup) => cleanup());
        this.controls?.dispose();

        this.scene?.traverse((object) => {
            object.geometry?.dispose();
            const materials = Array.isArray(object.material) ? object.material : [object.material];
            materials.filter(Boolean).forEach((material) => {
                material.map?.dispose();
                material.dispose();
            });
        });
        this.disposables?.forEach((item) => item.dispose());
        this.renderer?.dispose();
        this.renderer?.domElement.remove();
        this.renderer = null;
    }

    showFallback(message) {
        const fallback = this.querySelector('[data-scene-fallback]');
        if (fallback) {
            fallback.textContent = message;
        }
    }

    setupRenderer() {
        const renderer = this.renderer;
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.domElement.className = 'block h-full w-full touch-none';
        this.prepend(renderer.domElement);

        this.camera = new THREE.PerspectiveCamera(45, 1, 0.1, 200);
        this.controls = new OrbitControls(this.camera, renderer.domElement);
        this.controls.enableDamping = true;
        this.controls.maxPolarAngle = Math.PI / 2 - 0.08;
        this.controls.minDistance = 3;
        this.controls.maxDistance = 40;
        this.controls.addEventListener('change', () => (this.needsRender = true));

        this.resizeObserver = new ResizeObserver(() => this.resize());
        this.resizeObserver.observe(this);
        this.resize();
    }

    resize() {
        const width = this.clientWidth || 1;
        const height = this.clientHeight || 1;
        this.renderer.setSize(width, height, false);
        this.camera.aspect = width / height;
        this.camera.updateProjectionMatrix();
        this.needsRender = true;
    }

    setupScene() {
        this.scene = new THREE.Scene();
        this.scene.background = new THREE.Color(0xf1f5f9);

        this.scene.add(new THREE.HemisphereLight(0xffffff, 0xcbd5e1, 1.6));

        const sun = new THREE.DirectionalLight(0xffffff, 1.4);
        sun.position.set(6, 14, 8);
        sun.castShadow = true;
        sun.shadow.mapSize.set(2048, 2048);
        sun.shadow.camera.left = -20;
        sun.shadow.camera.right = 20;
        sun.shadow.camera.top = 20;
        sun.shadow.camera.bottom = -20;
        sun.shadow.bias = -0.0005;
        this.scene.add(sun);
        this.sun = sun;

        this.roomGroup = new THREE.Group();
        this.deskGroup = new THREE.Group();
        this.scene.add(this.roomGroup, this.deskGroup);

        this.geometries = {
            top: new THREE.BoxGeometry(DESK.width, 0.04, DESK.depth),
            leg: new THREE.BoxGeometry(0.04, DESK.height - 0.04, 0.04),
            pad: new THREE.PlaneGeometry(DESK.width + 0.2, DESK.depth + 0.9),
            strip: new THREE.BoxGeometry(DESK.width, 0.035, 0.03),
            caseBox: new THREE.BoxGeometry(0.2, 0.42, 0.44),
            bezel: new THREE.BoxGeometry(0.56, 0.34, 0.03),
            screen: new THREE.PlaneGeometry(0.52, 0.3),
            stand: new THREE.BoxGeometry(0.05, 0.14, 0.05),
            base: new THREE.BoxGeometry(0.22, 0.015, 0.16),
            seat: new THREE.BoxGeometry(0.42, 0.05, 0.42),
            back: new THREE.BoxGeometry(0.42, 0.4, 0.04),
            chairLeg: new THREE.CylinderGeometry(0.025, 0.025, 0.44, 8),
            outline: new THREE.EdgesGeometry(new THREE.BoxGeometry(DESK.width + 0.12, 1.3, DESK.depth + 0.9)),
        };
        Object.values(this.geometries).forEach((geometry) => this.disposables.push(geometry));

        this.sharedMaterials = {
            wood: new THREE.MeshStandardMaterial({ color: 0xe7d3b5, roughness: 0.8 }),
            metal: new THREE.MeshStandardMaterial({ color: 0x64748b, roughness: 0.5, metalness: 0.4 }),
            bezel: new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.6 }),
            chair: new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.7 }),
            outline: new THREE.LineBasicMaterial({ color: 0x2563eb }),
        };
        Object.values(this.sharedMaterials).forEach((material) => this.disposables.push(material));
    }

    buildRoom(columns, rowCount) {
        this.roomGroup.traverse((object) => {
            object.geometry?.dispose();
            object.material?.map?.dispose();
            object.material?.dispose();
        });
        this.roomGroup.clear();

        const halfWidth = (columns / 2) * COLUMN_SPACING + AISLE_WIDTH / 2 + 1.6;
        const backZ = FIRST_ROW_Z + Math.max(rowCount - 1, 0) * ROW_SPACING + 2.2;
        const frontZ = WHITEBOARD_Z - 0.4;
        const depth = backZ - frontZ;
        const centerZ = (backZ + frontZ) / 2;

        const floor = new THREE.Mesh(
            new THREE.PlaneGeometry(halfWidth * 2, depth),
            new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.95 }),
        );
        floor.rotation.x = -Math.PI / 2;
        floor.position.z = centerZ;
        floor.receiveShadow = true;
        this.roomGroup.add(floor);

        const wallMaterial = new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.9 });
        const wallHeight = 1.2;
        const walls = [
            { size: [halfWidth * 2, wallHeight, 0.1], position: [0, wallHeight / 2, frontZ] },
            { size: [0.1, wallHeight, depth], position: [-halfWidth, wallHeight / 2, centerZ] },
            { size: [0.1, wallHeight, depth], position: [halfWidth, wallHeight / 2, centerZ] },
        ];
        walls.forEach(({ size, position }) => {
            const wall = new THREE.Mesh(new THREE.BoxGeometry(...size), wallMaterial);
            wall.position.set(...position);
            wall.receiveShadow = true;
            this.roomGroup.add(wall);
        });

        const whiteboard = new THREE.Mesh(
            new THREE.BoxGeometry(Math.min(halfWidth * 1.2, 6), 0.9, 0.04),
            new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.3 }),
        );
        whiteboard.position.set(0, 1.6, frontZ + 0.08);
        this.roomGroup.add(whiteboard);

        const frame = new THREE.LineSegments(
            new THREE.EdgesGeometry(whiteboard.geometry),
            new THREE.LineBasicMaterial({ color: 0x94a3b8 }),
        );
        frame.position.copy(whiteboard.position);
        this.roomGroup.add(frame);

        const boardLabel = this.makeLabel('กระดาน / หน้าห้อง', { width: 512, fontSize: 40 });
        boardLabel.position.set(0, 2.25, frontZ + 0.1);
        boardLabel.scale.set(1.6, 0.4, 1);
        this.roomGroup.add(boardLabel);

        this.bounds = { halfWidth, frontZ, backZ, centerZ };
    }

    makeLabel(text, { width = 256, fontSize = 64, background = 'rgba(255,255,255,0.92)', color = '#0f172a' } = {}) {
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = 128;
        const context = canvas.getContext('2d');
        context.fillStyle = background;
        context.beginPath();
        context.roundRect(4, 4, canvas.width - 8, canvas.height - 8, 28);
        context.fill();
        context.fillStyle = color;
        context.font = `700 ${fontSize}px Anuphan, "Noto Sans Thai", sans-serif`;
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillText(text, canvas.width / 2, canvas.height / 2 + 4);

        const texture = new THREE.CanvasTexture(canvas);
        texture.colorSpace = THREE.SRGBColorSpace;
        texture.anisotropy = 4;
        const sprite = new THREE.Sprite(new THREE.SpriteMaterial({ map: texture, depthTest: false }));
        sprite.renderOrder = 10;
        sprite.scale.set(0.64, 0.32, 1);
        return sprite;
    }

    buildDesk(desk, columns) {
        const g = this.geometries;
        const shared = this.sharedMaterials;
        const group = new THREE.Group();
        group.position.copy(deskPosition(desk, columns));
        // ผู้เรียนนั่งด้าน +z หันหน้าเข้ากระดาน ส่วนโต๊ะผู้สอนหันหน้าเข้าหาผู้เรียน
        group.rotation.y = desk.isInstructor ? Math.PI : 0;
        group.userData.deskId = desk.id;

        const cast = (mesh) => {
            mesh.castShadow = true;
            mesh.receiveShadow = true;
            return mesh;
        };

        const padMaterial = new THREE.MeshBasicMaterial({ transparent: true, opacity: 0.28, depthWrite: false });
        const pad = new THREE.Mesh(g.pad, padMaterial);
        pad.rotation.x = -Math.PI / 2;
        pad.position.set(0, 0.004, 0.3);
        group.add(pad);

        const top = cast(new THREE.Mesh(g.top, shared.wood));
        top.position.y = DESK.height - 0.02;
        group.add(top);

        for (const [x, z] of [[-0.56, -0.26], [0.56, -0.26], [-0.56, 0.26], [0.56, 0.26]]) {
            const leg = cast(new THREE.Mesh(g.leg, shared.metal));
            leg.position.set(x, (DESK.height - 0.04) / 2, z);
            group.add(leg);
        }

        const stripMaterial = new THREE.MeshStandardMaterial({ roughness: 0.4 });
        const strip = new THREE.Mesh(g.strip, stripMaterial);
        strip.position.set(0, DESK.height - 0.02, DESK.depth / 2 + 0.015);
        group.add(strip);

        const caseMaterial = new THREE.MeshStandardMaterial({ roughness: 0.55 });
        const caseMesh = cast(new THREE.Mesh(g.caseBox, caseMaterial));
        caseMesh.position.set(0.42, 0.21, -0.02);
        group.add(caseMesh);

        const monitor = new THREE.Group();
        monitor.position.set(0, DESK.height, -0.12);
        const base = cast(new THREE.Mesh(g.base, new THREE.MeshStandardMaterial({ roughness: 0.5 })));
        base.position.y = 0.0075;
        const stand = cast(new THREE.Mesh(g.stand, shared.bezel));
        stand.position.y = 0.08;
        const bezel = cast(new THREE.Mesh(g.bezel, shared.bezel));
        bezel.position.y = 0.3;
        const screenMaterial = new THREE.MeshStandardMaterial({ roughness: 0.2 });
        const screen = new THREE.Mesh(g.screen, screenMaterial);
        screen.position.set(0, 0.3, 0.016);
        monitor.add(base, stand, bezel, screen);
        group.add(monitor);

        const chair = new THREE.Group();
        chair.position.set(0, 0, 0.75);
        const seat = cast(new THREE.Mesh(g.seat, shared.chair));
        seat.position.y = 0.46;
        const back = cast(new THREE.Mesh(g.back, shared.chair));
        back.position.set(0, 0.7, 0.2);
        const chairLeg = cast(new THREE.Mesh(g.chairLeg, shared.metal));
        chairLeg.position.y = 0.22;
        chair.add(seat, back, chairLeg);
        group.add(chair);

        const outline = new THREE.LineSegments(g.outline, shared.outline);
        outline.position.set(0, 0.65, 0.3);
        outline.visible = false;
        group.add(outline);

        const label = this.makeLabel(desk.isInstructor ? 'ผู้สอน' : String(desk.number));
        label.position.set(0, 1.55, 0);
        // label อยู่ใน group ที่หมุน ต้องคงตำแหน่งกลางโต๊ะไว้
        group.add(label);

        this.deskGroup.add(group);

        const entry = {
            group,
            outline,
            caseMesh,
            monitor,
            materials: { pad: padMaterial, strip: stripMaterial, case: caseMaterial, base: base.material, screen: screenMaterial },
            data: desk,
        };
        this.desks.set(desk.id, entry);
        this.updateDesk(entry, desk);
    }

    updateDesk(entry, desk) {
        entry.data = desk;
        const { materials } = entry;
        const deskColor = statusColor(desk.color);

        materials.pad.color.setHex(deskColor);
        materials.strip.color.setHex(deskColor);
        materials.strip.emissive.setHex(deskColor);
        materials.strip.emissiveIntensity = 0.35;

        entry.caseMesh.visible = Boolean(desk.case);
        if (desk.case) {
            materials.case.color.setHex(statusColor(desk.case.color)).lerp(new THREE.Color(0x334155), 0.35);
        }

        entry.monitor.visible = Boolean(desk.monitor);
        if (desk.monitor) {
            materials.base.color.setHex(statusColor(desk.monitor.color));
        }

        if (desk.online === true) {
            materials.screen.color.setHex(0x7dd3fc);
            materials.screen.emissive.setHex(0x38bdf8);
            materials.screen.emissiveIntensity = 1.4;
        } else if (desk.online === false) {
            materials.screen.color.setHex(0x0f172a);
            materials.screen.emissive.setHex(0x000000);
            materials.screen.emissiveIntensity = 0;
        } else {
            materials.screen.color.setHex(0x475569);
            materials.screen.emissive.setHex(0x000000);
            materials.screen.emissiveIntensity = 0;
        }

        this.needsRender = true;
    }

    removeDesks() {
        this.desks.forEach(({ group }) => {
            group.traverse((object) => {
                if (object.isSprite) {
                    object.material.map?.dispose();
                    object.material.dispose();
                }
            });
            Object.values(this.desks.get(group.userData.deskId).materials).forEach((material) => material.dispose());
            this.deskGroup.remove(group);
        });
        this.desks.clear();
    }

    applyScene(scene) {
        const desks = Array.isArray(scene?.desks) ? scene.desks : [];
        const columns = scene?.columns || 6;
        const sameLayout =
            desks.length === this.desks.size &&
            desks.every((desk) => {
                const entry = this.desks.get(desk.id);
                return entry && entry.data.row === desk.row && entry.data.col === desk.col;
            });

        if (sameLayout && this.desks.size > 0) {
            desks.forEach((desk) => this.updateDesk(this.desks.get(desk.id), desk));
        } else {
            this.removeDesks();
            const rowCount = desks.reduce((max, desk) => Math.max(max, desk.row), 0);
            this.buildRoom(columns, rowCount);
            desks.forEach((desk) => this.buildDesk(desk, columns));
        }

        if (this.selectedId !== null) {
            this.desks.has(this.selectedId) ? this.renderPanel(this.desks.get(this.selectedId).data) : this.select(null);
        }

        this.empty.hidden = desks.length > 0;
        this.needsRender = true;
    }

    frameCamera() {
        const { centerZ, backZ, frontZ, halfWidth } = this.bounds;
        const radius = Math.hypot(halfWidth, (backZ - frontZ) / 2);
        const distance = (radius / Math.sin(THREE.MathUtils.degToRad(this.camera.fov / 2))) * 0.62;
        const direction = new THREE.Vector3(0, 0.78, 0.62).normalize();
        this.controls.target.set(0, 0.4, centerZ);
        this.camera.position.copy(direction.multiplyScalar(distance)).add(this.controls.target);
        this.controls.maxDistance = distance * 1.6;
        this.controls.update();
        this.sun.target.position.set(0, 0, centerZ);
        this.sun.target.updateMatrixWorld();
        this.needsRender = true;
    }

    setupPanel() {
        this.panel = el(
            'div',
            'absolute right-3 top-3 w-72 max-w-[calc(100%-1.5rem)] rounded-2xl bg-white/95 p-4 text-sm shadow-lg ring-1 ring-slate-200 backdrop-blur',
        );
        this.panel.hidden = true;
        this.panel.setAttribute('role', 'dialog');
        this.panel.setAttribute('aria-live', 'polite');
        this.append(this.panel);

        this.empty = el('div', 'pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-slate-400', 'ยังไม่มีโต๊ะในห้องนี้');
        this.empty.hidden = true;
        this.append(this.empty);
    }

    renderPanel(desk) {
        const panel = this.panel;
        panel.replaceChildren();

        const header = el('div', 'mb-3 flex items-start justify-between gap-2 border-b border-slate-100 pb-3');
        const title = el('div', 'min-w-0');
        title.append(el('p', 'truncate font-bold text-slate-900', desk.label));
        const badge = el('span', 'mt-1 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600');
        const dot = el('span', 'h-1.5 w-1.5 rounded-full');
        dot.style.background = `#${statusColor(desk.color).toString(16).padStart(6, '0')}`;
        badge.append(dot, document.createTextNode(STATUS_LABELS[desk.color] ?? STATUS_LABELS.gray));
        title.append(badge);

        const close = el('button', 'cursor-pointer rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600', '✕');
        close.type = 'button';
        close.setAttribute('aria-label', 'ปิด');
        close.addEventListener('click', () => this.select(null));
        header.append(title, close);
        panel.append(header);

        const rows = el('dl', 'space-y-1.5');
        const addRow = (term, value, valueClass = 'text-slate-800') => {
            const row = el('div', 'flex justify-between gap-3');
            row.append(el('dt', 'shrink-0 text-slate-500', term), el('dd', `truncate text-right font-medium ${valueClass}`, value ?? '—'));
            rows.append(row);
        };

        addRow('เคส', desk.case ? `${desk.case.assetCode} · ${desk.case.statusLabel}` : 'ไม่มีอุปกรณ์', desk.case ? 'text-slate-800' : 'text-slate-400');
        addRow('หน้าจอ', desk.monitor ? `${desk.monitor.assetCode} · ${desk.monitor.statusLabel}` : 'ไม่มีอุปกรณ์', desk.monitor ? 'text-slate-800' : 'text-slate-400');
        addRow(
            'เครื่อง',
            desk.online === true ? 'ออนไลน์' : desk.online === false ? 'ออฟไลน์' : 'ไม่มี Agent',
            desk.online === true ? 'text-sky-600' : 'text-slate-500',
        );

        if (desk.device) {
            addRow('Hostname', desk.device.hostname);
            addRow('IP', desk.device.ip);
            addRow('ผู้ใช้', desk.device.loggedInUser);
            addRow('ติดต่อล่าสุด', desk.device.lastSeenHuman);
        }
        panel.append(rows);

        const link = el('a', 'mt-3 block rounded-xl bg-blue-600 px-3 py-2 text-center text-xs font-semibold text-white hover:bg-blue-700', 'เปิดหน้าโต๊ะ');
        link.href = desk.url;
        panel.append(link);
        panel.hidden = false;
    }

    select(deskId) {
        if (this.selectedId !== null) {
            const previous = this.desks.get(this.selectedId);
            if (previous) {
                previous.outline.visible = false;
            }
        }

        this.selectedId = deskId;
        const entry = deskId !== null ? this.desks.get(deskId) : null;

        if (entry) {
            entry.outline.visible = true;
            this.renderPanel(entry.data);
        } else {
            this.selectedId = null;
            this.panel.hidden = true;
        }

        this.needsRender = true;
    }

    deskAt(event) {
        const rect = this.renderer.domElement.getBoundingClientRect();
        const pointer = new THREE.Vector2(
            ((event.clientX - rect.left) / rect.width) * 2 - 1,
            -((event.clientY - rect.top) / rect.height) * 2 + 1,
        );
        this.raycaster ??= new THREE.Raycaster();
        this.raycaster.setFromCamera(pointer, this.camera);

        const hit = this.raycaster
            .intersectObjects(this.deskGroup.children, true)
            .find(({ object }) => object.visible && !object.isLineSegments && !object.isSprite);

        let object = hit?.object;
        while (object && object.userData.deskId === undefined) {
            object = object.parent;
        }

        return object ? object.userData.deskId : null;
    }

    setupEvents() {
        const canvas = this.renderer.domElement;
        let downAt = null;

        const onPointerDown = (event) => (downAt = { x: event.clientX, y: event.clientY });
        const onPointerUp = (event) => {
            if (!downAt || Math.hypot(event.clientX - downAt.x, event.clientY - downAt.y) > 5) {
                return;
            }
            this.select(this.deskAt(event));
        };
        const onPointerMove = (event) => {
            if (event.buttons !== 0) {
                return;
            }
            canvas.style.cursor = this.deskAt(event) !== null ? 'pointer' : 'grab';
        };
        const onKeyDown = (event) => {
            if (event.key === 'Escape') {
                this.select(null);
            }
        };
        const onSceneUpdated = (event) => {
            const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
            if (detail?.scene) {
                this.applyScene(detail.scene);
            }
        };

        canvas.addEventListener('pointerdown', onPointerDown);
        canvas.addEventListener('pointerup', onPointerUp);
        canvas.addEventListener('pointermove', onPointerMove);
        window.addEventListener('keydown', onKeyDown);
        window.addEventListener('room-scene-updated', onSceneUpdated);

        this.cleanups = [
            () => canvas.removeEventListener('pointerdown', onPointerDown),
            () => canvas.removeEventListener('pointerup', onPointerUp),
            () => canvas.removeEventListener('pointermove', onPointerMove),
            () => window.removeEventListener('keydown', onKeyDown),
            () => window.removeEventListener('room-scene-updated', onSceneUpdated),
        ];
    }

    loop() {
        this.frame = requestAnimationFrame(() => this.loop());
        const moved = this.controls.update();
        if (moved || this.needsRender) {
            this.needsRender = false;
            this.renderer.render(this.scene, this.camera);
        }
    }
}

if (!customElements.get('room-scene-3d')) {
    customElements.define('room-scene-3d', RoomScene3d);
}
