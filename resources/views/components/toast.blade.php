<div x-data="{
    show: false,
    message: '',
    type: 'success',
    timer: null,
    colors: {
        success: 'bg-green-700',
        error: 'bg-red-700',
        warning: 'bg-orange-700',
        info: 'bg-blue-700'
    },
    icons: {
        success: 'check_circle',
        error: 'error',
        warning: 'warning',
        info: 'info'
    },
    notify(toast) {
        this.message = toast.message;
        this.type = this.colors[toast.type] ? toast.type : 'success';
        this.show = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.show = false, 5000);
    },
    {{-- Apaga o atributo para o aviso não voltar quando o navegador volta a página. --}}
    notifyFromSession() {
        if (!this.$el.dataset.toast) return;
        this.notify(JSON.parse(this.$el.dataset.toast));
        delete this.$el.dataset.toast;
    }
}" x-init="notifyFromSession()" x-on:toast.window="notify($event.detail)"
    @if (session('toast')) data-toast="{{ json_encode(session('toast'), JSON_THROW_ON_ERROR) }}" @endif
    role="status" class="fixed bottom-4 inset-x-4 sm:left-auto sm:w-96 z-[110] pointer-events-none">
    <div x-show="show" :class="colors[type]"
        class="pointer-events-auto rounded-xl shadow-lg pl-4 pr-2 py-2 flex items-center gap-3 text-white"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-2 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
        <span class="material-symbols-outlined" aria-hidden="true" x-text="icons[type]"></span>
        <p class="flex-1 font-bold text-sm" x-text="message"></p>
        <button type="button" x-on:click="show = false" aria-label="Fechar aviso"
            class="size-11 shrink-0 flex items-center justify-center hover:bg-white/20 rounded-full transition-colors">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
    </div>
</div>
