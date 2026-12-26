<div x-data="{
    show: false,
    message: '',
    type: 'success',
    timer: null,
    colors: {
        success: 'bg-ink',
        error: 'bg-danger',
        warning: 'bg-streak',
        info: 'bg-ink'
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
    role="status" class="on-ink pointer-events-none fixed inset-x-4 bottom-20 z-[110] sm:left-auto sm:w-96 md:bottom-4">
    <div x-show="show" :class="colors[type]"
        class="pointer-events-auto flex items-center gap-3 rounded-xl py-2 pr-2 pl-4 text-white shadow-lg"
        x-transition.opacity.duration.150ms style="display: none;">
        <span class="icon" aria-hidden="true" x-text="icons[type]"></span>
        <p class="flex-1 text-base font-bold" x-text="message"></p>
        <button type="button" x-on:click="show = false" aria-label="Fechar aviso"
            class="btn btn-icon hover:bg-white/20">
            <span class="icon" aria-hidden="true">close</span>
        </button>
    </div>
</div>
