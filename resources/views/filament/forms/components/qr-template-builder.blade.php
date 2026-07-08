<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @php
        /** @var \App\Filament\Forms\Components\QrTemplateBuilder $field */
        $builderConfig = $field->getBuilderConfig();
        $statePath = $field->getStatePath(isAbsolute: false);
        $templateType = $field->getTemplateType('asset');
        $samplePlaceholders = $builderConfig['samplePlaceholders'];
        $sampleQrUrl = $samplePlaceholders[$templateType]['url'] ?? '';
    @endphp

    @vite('resources/js/qr-template-builder/index.js')

    <div
        wire:ignore
        x-data="qrTemplateBuilder(@js([
            'scale' => $builderConfig['scale'],
            'fieldPalettes' => $builderConfig['fieldPalettes'],
            'samplePlaceholders' => $samplePlaceholders,
            'sampleQrUrl' => $sampleQrUrl,
            'templateType' => $templateType,
            'widthMm' => $field->getLabelWidthMm(),
            'heightMm' => $field->getLabelHeightMm(),
            'statePath' => $statePath,
        ]))"
        class="fi-qr-template-builder rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
            <div>
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Visual Builder</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">ลาก element บน canvas · คลิกเพื่อเลือกและแก้ค่า</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-sm text-gray-700 dark:text-gray-300">
                <label class="flex items-center gap-2">
                    <input type="checkbox" x-model="sampleMode" class="rounded border-gray-300 text-primary-600">
                    แสดง sample data
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" x-model="gridEnabled" class="rounded border-gray-300 text-primary-600">
                    Grid 1mm
                </label>
                <div class="flex items-center gap-1 rounded-lg border border-gray-200 dark:border-gray-700">
                    <button type="button" @click="zoomOut()" class="px-2 py-1 text-xs hover:bg-gray-50 dark:hover:bg-gray-800" title="Zoom out">−</button>
                    <span class="min-w-12 text-center text-xs" x-text="zoomLabel"></span>
                    <button type="button" @click="zoomIn()" class="px-2 py-1 text-xs hover:bg-gray-50 dark:hover:bg-gray-800" title="Zoom in">+</button>
                    <button type="button" @click="zoomFit()" class="border-l border-gray-200 px-2 py-1 text-xs hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800" title="Fit">Fit</button>
                </div>
            </div>
        </div>

        <div class="grid gap-4 p-4 lg:grid-cols-12">
            {{-- Canvas --}}
            <div class="lg:col-span-8">
                <div class="overflow-auto rounded-xl bg-gray-100 p-6 dark:bg-gray-950">
                    <div class="mx-auto inline-block">
                        <div class="rounded-sm bg-white shadow-sm ring-1 ring-gray-200">
                            <canvas x-ref="fabricCanvas"></canvas>
                        </div>
                        <p class="mt-2 text-center text-xs text-gray-500" x-text="`${widthMm} × ${heightMm} mm`"></p>
                    </div>
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-3 lg:col-span-4">
                <div class="flex gap-1 rounded-lg border border-gray-200 p-1 dark:border-gray-700">
                    <button
                        type="button"
                        @click="setSidebarTab('elements')"
                        class="flex-1 rounded-md px-3 py-1.5 text-xs font-medium"
                        :class="sidebarTab === 'elements' ? 'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-800'"
                    >
                        Elements
                    </button>
                    <button
                        type="button"
                        @click="setSidebarTab('layers')"
                        class="flex-1 rounded-md px-3 py-1.5 text-xs font-medium"
                        :class="sidebarTab === 'layers' ? 'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-800'"
                    >
                        Layers
                    </button>
                    <button
                        type="button"
                        @click="setSidebarTab('properties')"
                        class="flex-1 rounded-md px-3 py-1.5 text-xs font-medium"
                        :class="sidebarTab === 'properties' ? 'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-800'"
                    >
                        Properties
                    </button>
                </div>

                <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    {{-- Elements tab --}}
                    <div x-show="sidebarTab === 'elements'" class="space-y-4">
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Elements</p>
                            <div class="space-y-2">
                                <button type="button" @click="addQr()" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-left text-sm hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">+ QR Code</button>
                                <button type="button" @click="addStaticText()" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-left text-sm hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">+ ข้อความคงที่</button>
                                <button type="button" @click="addRect()" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-left text-sm hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">+ กรอบ</button>
                                <button type="button" @click="addImage()" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-left text-sm hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">+ รูปภาพ</button>
                            </div>
                        </div>

                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Dynamic Fields</p>
                            <div class="space-y-2">
                                <template x-for="(label, field) in fieldsForType" :key="field">
                                    <button
                                        type="button"
                                        @click="addFieldText(field)"
                                        class="w-full rounded-lg border border-dashed border-gray-300 px-3 py-2 text-left text-sm hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-800"
                                        x-text="`+ ${label}`"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Layers tab --}}
                    <div x-show="sidebarTab === 'layers'" class="space-y-2">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Layers</p>
                        <template x-if="layers.length === 0">
                            <p class="text-sm text-gray-500">ยังไม่มี element</p>
                        </template>
                        <template x-for="layer in [...layers].reverse()" :key="layer.id">
                            <button
                                type="button"
                                @click="selectLayer(layer.id)"
                                class="flex w-full items-center justify-between rounded-lg border px-3 py-2 text-left text-sm hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800"
                                :class="selectedElement?.id === layer.id ? 'border-primary-300 bg-primary-50 dark:border-primary-700 dark:bg-primary-950' : 'border-gray-200'"
                            >
                                <span x-text="layer.label"></span>
                                <span class="text-xs uppercase text-gray-400" x-text="layer.elementType"></span>
                            </button>
                        </template>
                        <div class="flex flex-wrap gap-2 pt-2" x-show="selectedElement">
                            <button type="button" @click="moveSelected('up')" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">↑ ชั้นบน</button>
                            <button type="button" @click="moveSelected('down')" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">↓ ชั้นล่าง</button>
                            <button type="button" @click="deleteSelected()" class="rounded-lg border border-danger-300 px-3 py-1.5 text-xs text-danger-600 hover:bg-danger-50 dark:border-danger-700 dark:hover:bg-danger-950">ลบ</button>
                        </div>
                    </div>

                    {{-- Properties tab --}}
                    <div x-show="sidebarTab === 'properties'">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Properties</p>

                        <template x-if="! selectedElement">
                            <p class="text-sm text-gray-500">เลือก element บน canvas</p>
                        </template>

                        <template x-if="selectedElement">
                            <div class="space-y-3">
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="space-y-1 text-xs">
                                        <span>X (mm)</span>
                                        <input type="number" step="0.1" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.x" @change="updateSelected('x', Number($event.target.value))">
                                    </label>
                                    <label class="space-y-1 text-xs">
                                        <span>Y (mm)</span>
                                        <input type="number" step="0.1" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.y" @change="updateSelected('y', Number($event.target.value))">
                                    </label>
                                    <label class="space-y-1 text-xs">
                                        <span>W (mm)</span>
                                        <input type="number" step="0.1" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.width" @change="updateSelected('width', Number($event.target.value))">
                                    </label>
                                    <label class="space-y-1 text-xs">
                                        <span>H (mm)</span>
                                        <input type="number" step="0.1" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.height" @change="updateSelected('height', Number($event.target.value))">
                                    </label>
                                </div>

                                <template x-if="selectedElement.type === 'text' && selectedElement.mode === 'static'">
                                    <label class="block space-y-1 text-xs">
                                        <span>ข้อความ</span>
                                        <input type="text" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.content" @change="updateSelected('content', $event.target.value)">
                                    </label>
                                </template>

                                <template x-if="selectedElement.type === 'text'">
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="space-y-1 text-xs">
                                            <span>Font size</span>
                                            <input type="number" min="4" max="48" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.style?.fontSize" @change="updateSelectedStyle('fontSize', Number($event.target.value))">
                                        </label>
                                        <label class="space-y-1 text-xs">
                                            <span>สี</span>
                                            <input type="color" class="h-9 w-full rounded-lg border-gray-300 dark:border-gray-600" :value="selectedElement.style?.color" @change="updateSelectedStyle('color', $event.target.value)">
                                        </label>
                                        <label class="space-y-1 text-xs">
                                            <span>น้ำหนัก</span>
                                            <select class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.style?.fontWeight" @change="updateSelectedStyle('fontWeight', $event.target.value)">
                                                <option value="normal">Normal</option>
                                                <option value="bold">Bold</option>
                                            </select>
                                        </label>
                                        <label class="space-y-1 text-xs">
                                            <span>จัด</span>
                                            <select class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.style?.textAlign" @change="updateSelectedStyle('textAlign', $event.target.value)">
                                                <option value="left">Left</option>
                                                <option value="center">Center</option>
                                                <option value="right">Right</option>
                                            </select>
                                        </label>
                                        <label class="space-y-1 text-xs col-span-2">
                                            <span>Transform</span>
                                            <select class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.style?.textTransform ?? 'none'" @change="updateSelectedStyle('textTransform', $event.target.value)">
                                                <option value="none">None</option>
                                                <option value="uppercase">Uppercase</option>
                                                <option value="lowercase">Lowercase</option>
                                                <option value="capitalize">Capitalize</option>
                                            </select>
                                        </label>
                                    </div>
                                </template>

                                <template x-if="selectedElement.type === 'rect'">
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="space-y-1 text-xs">
                                            <span>เส้นขอบ</span>
                                            <input type="number" step="0.1" min="0" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.style?.borderWidth" @change="updateSelectedStyle('borderWidth', Number($event.target.value))">
                                        </label>
                                        <label class="space-y-1 text-xs">
                                            <span>มุมโค้ง</span>
                                            <input type="number" step="0.1" min="0" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.style?.borderRadius" @change="updateSelectedStyle('borderRadius', Number($event.target.value))">
                                        </label>
                                        <label class="space-y-1 text-xs">
                                            <span>สีขอบ</span>
                                            <input type="color" class="h-9 w-full rounded-lg border-gray-300 dark:border-gray-600" :value="selectedElement.style?.borderColor" @change="updateSelectedStyle('borderColor', $event.target.value)">
                                        </label>
                                        <label class="space-y-1 text-xs col-span-2">
                                            <span>พื้นหลัง (CSS color / transparent)</span>
                                            <input type="text" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.style?.fill" @change="updateSelectedStyle('fill', $event.target.value)">
                                        </label>
                                    </div>
                                </template>

                                <template x-if="selectedElement.type === 'image'">
                                    <label class="block space-y-1 text-xs">
                                        <span>Path / URL รูป</span>
                                        <input type="text" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" :value="selectedElement.path" @change="updateSelected('path', $event.target.value)">
                                    </label>
                                </template>

                                <div class="flex flex-wrap gap-2 pt-2">
                                    <button type="button" @click="moveSelected('up')" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">↑ ชั้นบน</button>
                                    <button type="button" @click="moveSelected('down')" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">↓ ชั้นล่าง</button>
                                    <button type="button" @click="deleteSelected()" class="rounded-lg border border-danger-300 px-3 py-1.5 text-xs text-danger-600 hover:bg-danger-50 dark:border-danger-700 dark:hover:bg-danger-950">ลบ</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-dynamic-component>
