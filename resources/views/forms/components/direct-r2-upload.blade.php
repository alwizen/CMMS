<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$getStatePath()}')") }},
            uploading: false,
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
            chooseFile() {
                this.$refs.input.click()
            },
            onFile(event) {
                const file = event.target.files?.[0]

                if (! file) return

                this.error = null

                if (file.size > this.maxBytes) {
                    this.error = 'Ukuran file melebihi batas ' + this.maxMb + ' MB.'
                    event.target.value = ''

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

        <div class="flex flex-wrap items-center gap-3">
            <x-filament::button
                type="button"
                color="gray"
                size="sm"
                x-on:click="chooseFile()"
                x-bind:disabled="uploading"
            >
                <span x-text="hasFile ? 'Ganti File' : 'Pilih File'"></span>
            </x-filament::button>

            <a
                x-show="showExistingLink"
                x-bind:href="existingUrl"
                target="_blank"
                class="text-sm font-medium text-primary-600 underline dark:text-primary-400"
                x-cloak
            >
                Buka file saat ini
            </a>

            <span
                x-show="displayName"
                x-text="displayName"
                class="text-sm text-gray-700 dark:text-gray-200"
                x-cloak
            ></span>

            <button
                type="button"
                x-show="hasFile && ! uploading"
                x-on:click="remove()"
                class="text-sm font-medium text-danger-600 hover:underline dark:text-danger-400"
                x-cloak
            >
                Hapus file
            </button>
        </div>

        <div x-show="uploading" x-cloak>
            <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                <div
                    class="h-2 rounded-full bg-primary-600 transition-all"
                    x-bind:style="'width: ' + progress + '%'"
                ></div>
            </div>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-text="progress + '% diunggah'"></p>
        </div>

        <p
            x-show="error"
            x-text="error"
            class="text-sm text-danger-600 dark:text-danger-400"
            x-cloak
        ></p>

        <p class="fi-fo-field-wrp-helper-text text-xs text-gray-500 dark:text-gray-400">
            Maksimal {{ $getMaxSizeMb() }} MB. Tipe diizinkan: {{ implode(', ', $getExtensions()) }}.
            File diunggah langsung ke penyimpanan privat.
        </p>
    </div>
</x-dynamic-component>
