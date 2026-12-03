@if(auth()->check() && auth()->user()->staff_role === 'super_admin' && auth()->user()->account_status === 'active')
<div x-data="{
    items: [], count: 0, open: false, busy: false, timer: null, seen: new Set(),
    async refresh() {
        if (this.busy) return;
        this.busy = true;
        try {
            const response = await fetch(@js(route('admin.quota-notifications.refresh')), {
                method:'POST', credentials:'same-origin', headers:{'Accept':'application/json','X-CSRF-TOKEN':@js(csrf_token())}
            });
            if (!response.ok) return;
            const data = await response.json(); this.items = data.data; this.count = data.unread;
            for (const item of this.items) {
                const key = 'nd-quota-seen-{{ auth()->id() }}-' + item.id;
                let known = this.seen.has(item.id);
                try { known ||= sessionStorage.getItem(key) === '1'; } catch (_) {}
                if (!known) {
                    this.seen.add(item.id);
                    try { sessionStorage.setItem(key, '1'); } catch (_) {}
                    if (window.FilamentNotification) new window.FilamentNotification().title(item.title).body(item.body).warning()
                        .actions([new window.FilamentNotificationAction('review').label('Tinjau Batas Permintaan').url(item.url)]).send();
                }
            }
        } catch (_) {} finally { this.busy = false; }
    },
    init() { this.refresh(); this.timer = setInterval(() => { if (!document.hidden) this.refresh(); }, 15000); },
    destroy() { clearInterval(this.timer); },
    async review(item) {
        try { await fetch('/admin/notifikasi-kuota/' + item.id + '/baca', {method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-CSRF-TOKEN':@js(csrf_token())}}); }
        finally { window.location.assign(item.url); }
    }
}" x-on:nd-quota-refresh.window="refresh()" x-on:click.outside="open = false"
     style="position:fixed;right:20px;bottom:76px;z-index:50;max-width:calc(100vw - 40px)" x-show="count > 0" x-cloak>
    <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open" aria-label="Notifikasi tinjauan batas permintaan"
        style="background:#fff3c4;color:#5b4700;border:1px solid #e8d58c;border-radius:14px;padding:10px 14px;font-weight:600;box-shadow:0 3px 14px #0001">
        🔔 Tinjau Batas Permintaan <span x-text="count"></span>
    </button>
    <div x-show="open" style="background:white;border:1px solid #ddd;border-radius:14px;padding:12px;margin-top:8px;width:340px;max-width:100%;max-height:50vh;overflow:auto">
        <template x-for="item in items" x-bind:key="item.id">
            <button type="button" x-on:click="review(item)" style="display:block;width:100%;text-align:left;border-bottom:1px solid #eee;padding:10px">
                <strong x-text="item.title"></strong><span style="display:block;font-size:13px" x-text="item.body"></span>
                <span style="color:#00668f;font-size:13px">Buka tinjauan pengajuan #<span x-text="item.request_id"></span></span>
            </button>
        </template>
    </div>
</div>
@endif