<div>
    <div class="max-w-3xl" x-data="pushNotifications('{{ $vapidPublicKey }}', {{ $isConfigured ? 'true' : 'false' }})">
        <h1 class="page-title">Teste de notificação</h1>
        <ol class="mt-3 list-decimal space-y-1 pl-5 text-muted">
            <li>Inscreva este navegador e permita as notificações.</li>
            <li>Envie o teste.</li>
            <li>O aviso chega neste aparelho.</li>
        </ol>

        <div class="card mt-6 p-5 sm:p-8">
            <dl class="divide-y divide-line">
                <div class="flex justify-between gap-4 pb-3">
                    <dt class="text-muted">Chaves VAPID do servidor</dt>
                    <dd class="font-bold" x-text="configured ? 'Configuradas' : 'Não configuradas'"></dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-muted">Este navegador</dt>
                    <dd class="font-bold"
                        x-text="{ subscribed: 'Inscrito', denied: 'Bloqueado', 'not-subscribed': 'Não inscrito' }[subStatus] ?? 'Verificando...'"></dd>
                </div>
            </dl>

            <div x-show="subStatus !== 'denied'" class="mt-5 flex flex-col gap-3 sm:flex-row">
                <button type="button" class="btn btn-primary" x-on:click="subscribe()"
                    :disabled="isSubscribing || !configured"
                    x-text="isSubscribing ? 'Processando...' : (subStatus === 'subscribed' ? 'Inscrever de novo' : 'Inscrever')">Inscrever</button>
                <button type="button" class="btn btn-secondary" x-show="subStatus === 'subscribed'" x-on:click="sendTest()"
                    :disabled="sending" x-text="sending ? 'Enviando...' : 'Enviar teste'">Enviar teste</button>
            </div>

            <p x-show="message" x-text="message" role="status" class="mt-5 rounded-xl p-4 font-bold"
                :class="msgType === 'error' ? 'bg-danger-soft text-danger' : 'bg-primary-soft text-primary-ink'"></p>
        </div>
    </div>

    <script>
        function pushNotifications(vapidKey, configured) {
            return {
                configured,
                vapidKey,
                subStatus: 'unknown',
                isSubscribing: false,
                sending: false,
                message: '',
                msgType: 'error',

                init() {
                    this.checkSubscription();
                },

                async checkSubscription() {
                    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                        this.subStatus = 'denied';
                        this.message = 'Seu navegador não suporta notificações push.';
                        return;
                    }
                    if (Notification.permission === 'denied') {
                        this.subStatus = 'denied';
                        this.message = 'Notificações bloqueadas pelo navegador.';
                        return;
                    }
                    try {
                        const reg = await navigator.serviceWorker.getRegistration();
                        const sub = await reg?.pushManager.getSubscription();
                        this.subStatus = sub ? 'subscribed' : 'not-subscribed';
                    } catch {
                        this.subStatus = 'not-subscribed';
                    }
                },

                urlBase64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - base64String.length % 4) % 4);
                    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                    const rawData = window.atob(base64);
                    const out = new Uint8Array(rawData.length);
                    for (let i = 0; i < rawData.length; ++i) out[i] = rawData.charCodeAt(i);
                    return out;
                },

                async subscribe() {
                    if (!this.vapidKey) {
                        this.message = 'VAPID não configurado.';
                        return;
                    }
                    this.isSubscribing = true;
                    this.message = '';
                    try {
                        const reg = await navigator.serviceWorker.register('/sw.js');
                        await navigator.serviceWorker.ready;
                        const perm = await Notification.requestPermission();
                        if (perm !== 'granted') {
                            this.subStatus = 'denied';
                            this.message = 'Permissão negada.';
                            return;
                        }
                        const sub = await reg.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: this.urlBase64ToUint8Array(this.vapidKey)
                        });
                        const toB64 = (buf) => {
                            let b = '';
                            const u = new Uint8Array(buf);
                            for (let i = 0; i < u.byteLength; i++) b += String.fromCharCode(u[i]);
                            return btoa(b);
                        };
                        const resp = await fetch('{{ route('push.subscribe') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: JSON.stringify({
                                endpoint: sub.endpoint,
                                keys: {
                                    p256dh: toB64(sub.getKey('p256dh')),
                                    auth: toB64(sub.getKey('auth'))
                                }
                            })
                        });
                        if (resp.ok) {
                            this.subStatus = 'subscribed';
                            this.message = 'Inscrito com sucesso!';
                            this.msgType = 'success';
                        } else {
                            this.message = 'Erro ao salvar a inscrição.';
                            this.msgType = 'error';
                        }
                    } catch (e) {
                        this.message = 'Erro: ' + e.message;
                        this.msgType = 'error';
                    } finally {
                        this.isSubscribing = false;
                    }
                },

                async sendTest() {
                    this.sending = true;
                    this.message = '';
                    try {
                        const resp = await fetch('{{ route('admin.notifications.test') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            }
                        });
                        const data = await resp.json();
                        this.msgType = data.success ? 'success' : 'error';
                        this.message = data.message;
                    } catch (e) {
                        this.msgType = 'error';
                        this.message = 'Erro: ' + e.message;
                    } finally {
                        this.sending = false;
                    }
                }
            }
        }
    </script>
</div>
