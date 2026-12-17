<div class="space-y-4">
    <x-core::page-header :title="__('Pengaturan Sidulur')" :subtitle="__('Masa berlaku tiket, tautan dokumen, kontak, dan pesan notifikasi WhatsApp.')" />

    <form wire:submit="save" autocomplete="off" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Masa Berlaku') }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-core::input type="number" label="{{ __('Masa berlaku tiket (hari)') }}" wire:model="ticket_expiry_days" />
                    <x-core::input type="number" label="{{ __('Masa berlaku tautan dokumen (hari)') }}" wire:model="document_link_days" />
                </div>
                @error('ticket_expiry_days') <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                @error('document_link_days') <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Kontak') }}</h2>
                <div class="mt-4">
                    <x-core::input label="{{ __('Nomor WhatsApp pusat') }}" wire:model="whatsapp_center" x-mask="999999999999999" inputmode="numeric" autocomplete="off" placeholder="6281234567890" />
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Notifikasi WhatsApp') }}</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Pesan otomatis yang dikirim ke warga lewat perangkat WhatsApp tenant. Placeholder diganti saat pesan dikirim.') }}</p>

                <div class="mt-4">
                    <x-core::input
                        id="wa-test-phone"
                        label="{{ __('Nomor tujuan tes') }}"
                        type="tel"
                        inputmode="numeric"
                        autocomplete="off"
                        maxlength="20"
                        placeholder="6281234567890"
                        wire:model="wa_test_phone"
                        aria-describedby="wa-test-phone-help" />
                    <p id="wa-test-phone-help" class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Nomor ini hanya dipakai untuk kirim tes dan tidak disimpan.') }}
                        <span wire:loading wire:target="sendTest" class="font-medium text-gray-700 dark:text-gray-300">{{ __('Mengirim pesan tes...') }}</span>
                    </p>
                    @error('wa_test_phone') <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                @foreach ($templates as $key => $template)
                    <div
                        wire:key="wa-template-{{ $key }}"
                        class="mt-5 border-t border-gray-200 pt-5 dark:border-gray-700"
                        x-data="{
                            template: @js($wa_templates[$key] ?? ''),
                            sample: @js($template['sample']),
                            get preview() {
                                let text = this.template

                                Object.entries(this.sample).forEach(([name, value]) => {
                                    text = text.split('{' + name + '}').join(value)
                                })

                                return text
                            },
                        }">
                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <div>
                                <x-core::textarea
                                    id="wa-template-{{ $key }}"
                                    label="{{ __($template['label']) }}"
                                    rows="4"
                                    maxlength="1000"
                                    wire:model="wa_templates.{{ $key }}"
                                    x-on:input="template = $event.target.value"
                                    aria-describedby="wa-template-{{ $key }}-help"
                                    class="scrollbar-thin scrollbar-thumb-gray-400 dark:scrollbar-thumb-gray-600 scrollbar-track-gray-200 dark:scrollbar-track-gray-800 scrollbar-thumb-rounded-full" />
                                <p id="wa-template-{{ $key }}-help" class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                    {{ __($template['description']) }}
                                </p>
                                <p class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                                    <span>{{ __('Placeholder') }}:</span>
                                    @foreach ($template['placeholders'] as $placeholder)
                                        <code class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[11px] text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ $placeholder }}</code>
                                    @endforeach
                                </p>
                                @error('wa_templates.'.$key) <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <p id="wa-preview-{{ $key }}-label" class="mb-2 text-sm font-medium text-gray-900 dark:text-white">{{ __('Pratinjau') }}</p>
                                <div
                                    id="wa-preview-{{ $key }}"
                                    aria-labelledby="wa-preview-{{ $key }}-label"
                                    x-text="preview"
                                    class="max-h-60 min-h-[7.5rem] overflow-y-auto whitespace-pre-line rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700 scrollbar-thin scrollbar-thumb-gray-400 dark:scrollbar-thumb-gray-600 scrollbar-track-gray-200 dark:scrollbar-track-gray-800 scrollbar-thumb-rounded-full dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200">{{ $previews[$key] }}</div>
                            </div>
                        </div>

                        @can('sidulur.setting.update')
                            <div class="mt-3 flex justify-end">
                                <x-core::button
                                    type="button"
                                    variant="secondary"
                                    label="{{ __('Kirim tes') }}"
                                    aria-label="{{ __('Kirim tes') }} {{ $template['label'] }}"
                                    wire:click="sendTest('{{ $key }}')"
                                    wire:loading.attr="disabled"
                                    wire:target="sendTest" />
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Password Dashboard Eksekutif') }}</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Password diminta setiap kunjungan dan tidak disimpan dalam sesi.') }}</p>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-core::input
                        type="password"
                        id="dashboard-password"
                        name="dashboard_password_new"
                        label="{{ __('Password baru') }}"
                        wire:model="password"
                        autocomplete="new-password"
                        usePasswordField />
                    <x-core::input
                        type="password"
                        id="dashboard-password-confirmation"
                        name="dashboard_password_confirmation"
                        label="{{ __('Ulangi password') }}"
                        wire:model="password_confirmation"
                        autocomplete="new-password"
                        usePasswordField />
                </div>
                @error('password') <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                @can('sidulur.setting.update')
                    <x-core::button type="submit" label="{{ __('Simpan Pengaturan') }}" />
                @endcan
                <p class="mt-3 text-[11px] text-gray-400 dark:text-gray-500">{{ __('Kosongkan password bila tidak ingin mengubah.') }}</p>
            </div>
        </div>
    </form>
</div>
