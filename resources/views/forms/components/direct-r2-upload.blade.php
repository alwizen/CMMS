<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$getStatePath()}')") }},
            uploading: false,
            dragging: false,
            progress: 0,
            error: null,
            fileName: null,
            maxBytes: @js($getMaxSizeBytes()),
            maxMb: @js($getMaxSizeMb()),
            endpoint: @js($getUploadUrl()),
            existingUrl: @js($getExistingFileUrl()),
            accept: @js($getAccept()),
            get hasFile() {
                return !! this.state
            },
            get showExistingLink() {
                return ! this.uploading && ! this.fileName && !! this.existingUrl
            },
            get displayName() {
                if (this.fileName) return this.fileName

                return this.state ? this.state.split('/').pop() : null
            },
            get dropzoneClasses() {
                return {
                    'border-primary-500 bg-primary-50 dark:bg-primary-950/30': this.dragging,
                    'border-gray-300 dark:border-gray-600': ! this.dragging,
                    'pointer-events-none opacity-60': this.uploading,
                }
            },
            chooseFile() {
                this.$refs.input.click()
            },
            onFile(event) {
                this.handleFile(event.target.files?.[0])
            },
            onDrop(event) {
                this.dragging = false
                this.handleFile(event.dataTransfer?.files?.[0])
            },
            handleFile(file) {
                if (! file) return

                this.error = null

                if (file.size > this.maxBytes) {
                    this.error = 'Ukuran file melebihi batas ' + this.maxMb + ' MB.'

                    if (this.$refs.input) {
                        this.$refs.input.value = ''
                    }

                    return
                }

                this.upload(file)
            },
            async upload(file) {
                this.uploading = true
                this.progress = 0
                this.error = null
                this.fileName = file.name

                try {
                    const response = await fetch(this.endpoint, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '',
                        },
                        body: JSON.stringify({ filename: file.name, size: file.size }),
                    })

                    const data = await response.json().catch(() => ({}))

                    if (! response.ok) {
                        throw new Error(data.message || 'Gagal menyiapkan unggahan.')
                    }

                    await this.putToR2(data, file)

                    this.state = data.key
                    this.progress = 100
                } catch (exception) {
                    this.error = exception.message || 'Unggahan gagal.'
                    this.fileName = null
                    this.state = null
                } finally {
                    this.uploading = false
                }
            },
            putToR2(data, file) {
                return new Promise((resolve, reject) => {
                    const xhr = new XMLHttpRequest()

                    xhr.open('PUT', data.url)

                    Object.entries(data.headers || {}).forEach(([key, value]) => {
                        if (key.toLowerCase() !== 'host') {
                            xhr.setRequestHeader(key, value)
                        }
                    })

                    xhr.setRequestHeader('Content-Type', file.type || 'application/octet-stream')

                    xhr.upload.onprogress = (event) => {
                        if (event.lengthComputable) {
                            this.progress = Math.round((event.loaded / event.total) * 100)
                        }
                    }

                    xhr.onload = () => {
                        if (xhr.status >= 200 && xhr.status < 300) {
                            resolve()
                        } else {
                            reject(new Error('Unggah ke penyimpanan gagal (HTTP ' + xhr.status + ').'))
                        }
                    }

                    xhr.onerror = () => reject(new Error('Unggah ke penyimpanan gagal (jaringan/CORS).'))

                    xhr.send(file)
                })
            },
            remove() {
                this.state = null
                this.fileName = null
                this.progress = 0
                this.error = null

                if (this.$refs.input) {
                    this.$refs.input.value = ''
                }
            },
        }"
        class="space-y-3"
        wire:ignore
    >
        <input
            x-ref="input"
            type="file"
            class="hidden"
            x-bind:accept="accept"
            x-on:change="onFile($event)"
        />

        <div
            x-show="! uploading && ! hasFile"
            x-on:click="chooseFile()"
            x-on:dragover.prevent="dragging = true"
            x-on:dragleave.prevent="if (! $event.relatedTarget || ! $event.currentTarget.contains($event.relatedTarget)) dragging = false"
            x-on:drop.prevent="onDrop($event)"
            x-bind:class="dropzoneClasses"
            class="group flex cursor-pointer flex-col items-center justify-center gap-3 rounded-xl border-2 border-dashed px-6 py-10 text-center transition-colors"
        >
            <span
                x-bind:class="dragging
                    ? 'bg-primary-100 text-primary-600 dark:bg-primary-500/20 dark:text-primary-400'
                    : 'bg-gray-100 text-gray-400 group-hover:bg-primary-50 group-hover:text-primary-500 dark:bg-white/5 dark:text-gray-500 dark:group-hover:bg-primary-500/10 dark:group-hover:text-primary-400'"
                class="flex h-12 w-12 items-center justify-center rounded-full transition-colors"
            >
                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                </svg>
            </span>

            <div class="space-y-1">
                <p class="text-sm font-semibold text-gray-950 dark:text-white">
                    <span x-show="! dragging">Klik untuk memilih file</span>
                    <span x-show="dragging" x-cloak>Lepaskan file di sini</span>
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    atau tarik &amp; lepas ke area ini
                </p>
            </div>

            <p class="text-xs text-gray-400 dark:text-gray-500">
                {{ implode(', ', array_map('strtoupper', $getExtensions())) }} &middot; Maks. {{ $getMaxSizeMb() }} MB
            </p>
        </div>

        <div
            x-show="uploading"
            x-cloak
            class="flex flex-col gap-2 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 dark:border-white/10 dark:bg-white/5"
        >
            <div class="flex items-center justify-between gap-3 text-sm">
                <span class="truncate font-medium text-gray-700 dark:text-gray-200" x-text="fileName"></span>
                <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400" x-text="progress + '%'"></span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                <div
                    class="h-2 rounded-full bg-primary-600 transition-all"
                    x-bind:style="'width: ' + progress + '%'"
                ></div>
            </div>
        </div>

        <div
            x-show="! uploading && hasFile"
            x-cloak
            class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 dark:border-white/10 dark:bg-white/5"
        >
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                </span>
                <span class="truncate text-sm font-medium text-gray-700 dark:text-gray-200" x-text="displayName"></span>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <a
                    x-show="showExistingLink"
                    x-bind:href="existingUrl"
                    target="_blank"
                    class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-primary-600 transition hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-500/10"
                    x-cloak
                >
                    Buka
                </a>
                <button
                    type="button"
                    x-on:click="chooseFile()"
                    class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-medium text-gray-600 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10"
                >
                    Ganti
                </button>
                <button
                    type="button"
                    x-on:click="remove()"
                    class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-medium text-danger-600 transition hover:bg-danger-50 dark:text-danger-400 dark:hover:bg-danger-500/10"
                >
                    Hapus
                </button>
            </div>
        </div>

        <p
            x-show="error"
            x-text="error"
            class="text-sm text-danger-600 dark:text-danger-400"
            x-cloak
        ></p>

        <p class="fi-fo-field-wrp-helper-text text-xs text-gray-500 dark:text-gray-400">
            File diunggah langsung ke penyimpanan privat.
        </p>
    </div>
</x-dynamic-component>
