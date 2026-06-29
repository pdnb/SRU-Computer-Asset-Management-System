<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @php
        /** @var \App\Filament\Forms\Components\QrTemplateBuilder $field */
        $builderConfig = $field->getBuilderConfig();
        $statePath = $field->getStatePath(isAbsolute: false);
    @endphp

    @vite('resources/js/qr-template-builder.js')

    <div
        wire:ignore
        x-data="qrTemplateBuilder(@js([
            'scale' => $builderConfig['scale'],
            'fieldPalettes' => $builderConfig['fieldPalettes'],
            'samplePlaceholders' => $builderConfig['samplePlaceholders'],
            'templateType' => $field->getTemplateType('asset'),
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
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" x-model="sampleMode" class="rounded border-gray-300 text-primary-600">
                แสดง sample data
            </label>
        </div>

        <div class="grid gap-4 p-4 xl:grid-cols-12">
            {{-- Palette --}}
            <div class="space-y-4 xl:col-span-2">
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

            {{-- Canvas --}}
            <div class="xl:col-span-7">
                <div class="overflow-auto rounded-xl bg-gray-100 p-6 dark:bg-gray-950">
                    <div class="mx-auto inline-block">
                        <div
                            class="relative bg-white shadow-sm"
                            :style="{ width: displayWidth + 'px', height: displayHeight + 'px' }"
                        >
                            <template x-for="element in elements" :key="element.id">
                                <div>
                                    <div
                                        x-show="element.type === 'rect'"
                                        class="absolute cursor-move"
                                        :class="elementClasses(element)"
                                        :style="rectStyle(element)"
                                        @mousedown="startDrag($event, element)"
                                    >
                                        <div
                                            data-resize-handle
                                            class="absolute -bottom-1 -right-1 h-3 w-3 cursor-se-resize rounded-sm bg-primary-500"
                                            @mousedown="startResize($event, element)"
                                        ></div>
                                    </div>

                                    <div
                                        x-show="element.type === 'qr'"
                                        class="absolute flex cursor-move items-center justify-center overflow-hidden bg-white"
                                        :class="elementClasses(element)"
                                        :style="boxStyle(element)"
                                        @mousedown="startDrag($event, element)"
                                    >
                                        <div class="grid h-full w-full place-items-center bg-gray-50 text-[10px] font-semibold text-gray-500">
                                            QR
                                        </div>
                                        <div
                                            data-resize-handle
                                            class="absolute -bottom-1 -right-1 h-3 w-3 cursor-se-resize rounded-sm bg-primary-500"
                                            @mousedown="startResize($event, element)"
                                        ></div>
                                    </div>

                                    <div
                                        x-show="element.type === 'text'"
                                        class="absolute flex cursor-move items-center justify-center overflow-hidden px-1"
                                        :class="elementClasses(element)"
                                        :style="textStyle(element)"
                                        @mousedown="startDrag($event, element)"
                                    >
                                        <span class="w-full truncate" x-text="textContent(element)"></span>
                                        <div
                                            data-resize-handle
                                            class="absolute -bottom-1 -right-1 h-3 w-3 cursor-se-resize rounded-sm bg-primary-500"
                                            @mousedown="startResize($event, element)"
                                        ></div>
                                    </div>

                                    <div
                                        x-show="element.type === 'image'"
                                        class="absolute flex cursor-move items-center justify-center overflow-hidden bg-gray-100 text-[10px] text-gray-500"
                                        :class="elementClasses(element)"
                                        :style="boxStyle(element)"
                                        @mousedown="startDrag($event, element)"
                                    >
                                        <span x-text="element.path ? 'IMG' : 'รูปภาพ'"></span>
                                        <div
                                            data-resize-handle
                                            class="absolute -bottom-1 -right-1 h-3 w-3 cursor-se-resize rounded-sm bg-primary-500"
                                            @mousedown="startResize($event, element)"
                                        ></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <p class="mt-2 text-center text-xs text-gray-500" x-text="`${widthMm} × ${heightMm} mm`"></p>
                    </div>
                </div>
            </div>

            {{-- Properties --}}
            <div class="space-y-4 xl:col-span-3">
                <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Properties</p>

                    <template x-if="! selectedElement">
                        <p class="text-sm text-gray-500">เลือก element บน canvas</p>
                    </template>

                    <template x-if="selectedElement">
                        <div class="space-y-3">
                            <div class="grid grid-cols-2 gap-2">
                                <label class="space-y-1 text-xs">
                                    <span>X (mm)</span>
                                    <input type="number" step="0.1" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model.number="selectedElement.x" @change="sync()">
                                </label>
                                <label class="space-y-1 text-xs">
                                    <span>Y (mm)</span>
                                    <input type="number" step="0.1" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model.number="selectedElement.y" @change="sync()">
                                </label>
                                <label class="space-y-1 text-xs">
                                    <span>W (mm)</span>
                                    <input type="number" step="0.1" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model.number="selectedElement.width" @change="sync()">
                                </label>
                                <label class="space-y-1 text-xs">
                                    <span>H (mm)</span>
                                    <input type="number" step="0.1" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model.number="selectedElement.height" @change="sync()">
                                </label>
                            </div>

                            <template x-if="selectedElement.type === 'text' && selectedElement.mode === 'static'">
                                <label class="block space-y-1 text-xs">
                                    <span>ข้อความ</span>
                                    <input type="text" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model="selectedElement.content" @change="sync()">
                                </label>
                            </template>

                            <template x-if="selectedElement.type === 'text'">
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="space-y-1 text-xs">
                                        <span>Font size</span>
                                        <input type="number" min="4" max="48" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model.number="selectedElement.style.fontSize" @change="sync()">
                                    </label>
                                    <label class="space-y-1 text-xs">
                                        <span>สี</span>
                                        <input type="color" class="h-9 w-full rounded-lg border-gray-300 dark:border-gray-600" x-model="selectedElement.style.color" @change="sync()">
                                    </label>
                                    <label class="space-y-1 text-xs">
                                        <span>น้ำหนัก</span>
                                        <select class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model="selectedElement.style.fontWeight" @change="sync()">
                                            <option value="normal">Normal</option>
                                            <option value="bold">Bold</option>
                                        </select>
                                    </label>
                                    <label class="space-y-1 text-xs">
                                        <span>จัด</span>
                                        <select class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model="selectedElement.style.textAlign" @change="sync()">
                                            <option value="left">Left</option>
                                            <option value="center">Center</option>
                                            <option value="right">Right</option>
                                        </select>
                                    </label>
                                </div>
                            </template>

                            <template x-if="selectedElement.type === 'rect'">
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="space-y-1 text-xs">
                                        <span>เส้นขอบ</span>
                                        <input type="number" step="0.1" min="0" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model.number="selectedElement.style.borderWidth" @change="sync()">
                                    </label>
                                    <label class="space-y-1 text-xs">
                                        <span>มุมโค้ง</span>
                                        <input type="number" step="0.1" min="0" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model.number="selectedElement.style.borderRadius" @change="sync()">
                                    </label>
                                    <label class="space-y-1 text-xs">
                                        <span>สีขอบ</span>
                                        <input type="color" class="h-9 w-full rounded-lg border-gray-300 dark:border-gray-600" x-model="selectedElement.style.borderColor" @change="sync()">
                                    </label>
                                    <label class="space-y-1 text-xs col-span-2">
                                        <span>พื้นหลัง (CSS color / transparent)</span>
                                        <input type="text" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model="selectedElement.style.fill" @change="sync()">
                                    </label>
                                </div>
                            </template>

                            <template x-if="selectedElement.type === 'image'">
                                <label class="block space-y-1 text-xs">
                                    <span>Path / URL รูป</span>
                                    <input type="text" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" x-model="selectedElement.path" @change="sync()">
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
</x-dynamic-component>
