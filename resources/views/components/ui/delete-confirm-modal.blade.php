<div x-data="{
        open: false,
        isSubmitting: false,
        title: 'Konfirmasi Hapus',
        message: 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.',
        item: '',
        targetForm: null,
        onConfirmCallback: null,
        openModal(detail = {}) {
            this.title = detail.title || 'Konfirmasi Hapus';
            this.message = detail.message || 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.';
            this.item = detail.item || '';
            this.targetForm = detail.form || null;
            this.onConfirmCallback = typeof detail.onConfirm === 'function' ? detail.onConfirm : null;
            this.isSubmitting = false;
            this.open = true;
        },
        close() {
            if (this.isSubmitting) return;
            this.open = false;
            this.targetForm = null;
            this.onConfirmCallback = null;
        },
        confirmDelete() {
            if (this.isSubmitting) return;
            if (this.targetForm) {
                this.isSubmitting = true;
                this.targetForm.dataset.confirmed = 'true';
                HTMLFormElement.prototype.submit.call(this.targetForm);
                return;
            }
            if (this.onConfirmCallback) {
                const cb = this.onConfirmCallback;
                this.open = false;
                this.onConfirmCallback = null;
                cb();
            }
        }
    }"
    x-effect="document.body.style.overflow = open ? 'hidden' : ''"
    @open-delete-confirm.window="openModal($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-labelledby="delete-confirm-title"
    class="fixed inset-0 z-[99999] flex items-center justify-center p-4">

    <!-- Backdrop -->
    <div x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="close()"
        class="fixed inset-0 bg-gray-900/55 backdrop-blur-sm">
    </div>

    <!-- Modal Panel -->
    <div x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        @click.stop
        class="relative w-full max-w-md overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">

        <div class="p-6">
            <div class="flex items-start gap-4">
                <!-- Warning / Trash Icon -->
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600 ring-4 ring-rose-50/60 dark:bg-rose-950/50 dark:text-rose-400 dark:ring-rose-950/30">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                    </svg>
                </div>

                <!-- Content -->
                <div class="flex-1 min-w-0">
                    <h3 id="delete-confirm-title" class="text-base font-bold text-gray-900 dark:text-white" x-text="title"></h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600 dark:text-gray-300" x-text="message"></p>

                    <div x-show="item" x-cloak
                        class="mt-3 rounded-xl border border-rose-200/70 bg-rose-50/70 px-3 py-2 text-xs font-semibold text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300 break-words"
                        x-text="item">
                    </div>

                    <p class="mt-2 text-xs text-gray-400 dark:text-gray-500">
                        Data yang sudah dihapus tidak dapat dikembalikan.
                    </p>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 bg-gray-50/70 px-6 py-3.5 dark:border-gray-800 dark:bg-gray-800/40">
            <button type="button"
                @click="close()"
                :disabled="isSubmitting"
                class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-xs transition hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                Batal
            </button>
            <button type="button"
                @click="confirmDelete()"
                :disabled="isSubmitting"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus:ring-offset-gray-900">
                <svg x-show="isSubmitting" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span x-text="isSubmitting ? 'Menghapus...' : 'Ya, Hapus'"></span>
            </button>
        </div>
    </div>
</div>

@once
<script>
    if (!window.__deleteConfirmModalInitialized) {
        window.__deleteConfirmModalInitialized = true;

        window.openDeleteConfirm = function (options = {}) {
            window.dispatchEvent(new CustomEvent('open-delete-confirm', { detail: options }));
        };

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (!form.hasAttribute('data-confirm-delete')) return;

            if (form.dataset.confirmed === 'true') {
                delete form.dataset.confirmed;
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            window.openDeleteConfirm({
                form: form,
                title: form.getAttribute('data-confirm-title') || 'Konfirmasi Hapus',
                message: form.getAttribute('data-confirm-delete') || 'Apakah Anda yakin ingin menghapus data ini?',
                item: form.getAttribute('data-confirm-item') || '',
            });
        }, true);
    }
</script>
@endonce
