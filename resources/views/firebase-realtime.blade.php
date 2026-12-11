@if(auth()->check() && config('firebase.enabled') && auth()->user()->account_status === 'active')
<div id="nd-firebase-notifications" style="position:fixed;right:20px;bottom:18px;z-index:50;background:white;border:1px solid #ddd;border-radius:50%;padding:0;box-shadow:0 3px 14px #0001;font-size:13px">
    <a id="nd-chat-open" href="{{ url('/admin/pesan') }}" aria-label="Buka pesan dan notifikasi" title="Pesan dan notifikasi" style="display:flex;align-items:center;justify-content:center;width:48px;height:48px;border-radius:50%;color:#00668f">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
            <path d="M10 21h4" />
        </svg>
        <span id="nd-chat-unread" hidden></span>
    </a>
    <button id="nd-enable-push" hidden type="button" style="margin-left:12px;color:#00668f">Aktifkan notifikasi</button>
    <span id="nd-push-status" hidden role="status"></span>
</div>
<style>#nd-chat-open:focus-visible{outline:3px solid #00668f;outline-offset:3px}</style>
<script type="module">
const owner=@json((string) auth()->id());
const status=document.getElementById('nd-push-status'), button=document.getElementById('nd-enable-push');
const csrf=@json(csrf_token());
let incomingMessageEnabled = true;
window.addEventListener('nd-notification-preferences', event => { incomingMessageEnabled = event.detail.incoming_message !== false; });
async function api(path,body={}) {
  const r=await fetch('/admin/firebase/'+path,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(body)});
  if(!r.ok) throw new Error('Server belum dapat menyambungkan Firebase.');
  return r.json();
}
async function unread() {
  const r=await fetch('/admin/firebase/inbox',{headers:{Accept:'application/json'},credentials:'same-origin'});
  if(!r.ok) return;
  const v=await r.json(); document.getElementById('nd-chat-unread').textContent=v.unread ? `(${v.unread} baru)` : '';
  return v;
}
try {
  status.textContent='Menghubungkan...';
  const [{initializeApp},{getAuth,signInWithCustomToken,inMemoryPersistence,setPersistence},{getFirestore,doc,onSnapshot},{getMessaging,isSupported,register,onRegistered,onMessage,unregister}]=await Promise.all([
    import('https://www.gstatic.com/firebasejs/13.3.0/firebase-app.js'),
    import('https://www.gstatic.com/firebasejs/13.3.0/firebase-auth.js'),
    import('https://www.gstatic.com/firebasejs/13.3.0/firebase-firestore.js'),
    import('https://www.gstatic.com/firebasejs/13.3.0/firebase-messaging.js')
  ]);
  const {data}=await api('session');
  incomingMessageEnabled = data.preferences?.incoming_message !== false;
  const app=initializeApp(data.config,'nasi-darurat-admin');
  const auth=getAuth(app); await setPersistence(auth,inMemoryPersistence);
  await signInWithCustomToken(auth,data.token);
  let lastRevision;
  const stop=onSnapshot(doc(getFirestore(app),'signals',data.uid),{includeMetadataChanges:true},snapshot=>{
    if(!snapshot.metadata.fromCache)status.textContent='Chat langsung terhubung.';
    const revision=snapshot.data()?.revision;
    if(revision && revision!==lastRevision){
      lastRevision=revision; unread().catch(()=>{});
      window.Livewire?.dispatch('chat-updated');
    }
  },()=>{status.textContent='Pembaruan langsung belum terhubung.';});
  await unread();
  let messaging, target;
  if(await isSupported()) {
    messaging=getMessaging(app);
    onRegistered(messaging,async value=>{
      try{await api('device',{target:value,platform:'web'});target=value;button.textContent='Notifikasi aktif';}
      catch{status.textContent='Perangkat belum terdaftar. Coba aktifkan lagi.';}
    });
    onMessage(messaging,async payload=>{
      if(payload.data?.account_id!==owner)return;
      if(payload.data?.kind==='quota_review'){window.dispatchEvent(new CustomEvent('nd-quota-refresh'));return;}
      window.Livewire?.dispatch('chat-updated');
      const current = await unread().catch(()=>null);
      if((current?.preferences?.incoming_message ?? incomingMessageEnabled) === false)return;
      status.textContent='Ada pesan baru.';
      if(window.FilamentNotification)new window.FilamentNotification().title('Pesan baru').body('Ada pesan baru di Nasi Darurat. Buka menu Pesan untuk membacanya.').success().send();
    });
    async function enable() {
      if(!data.vapid_key)throw new Error('Konfigurasi notifikasi browser belum lengkap.');
      const permission=await Notification.requestPermission();
      if(permission!=='granted')throw new Error('Notifikasi belum diizinkan di browser.');
      const sw=await navigator.serviceWorker.register('/firebase-messaging-sw.js',{scope:'/firebase-cloud-messaging-push-scope/'});
      await register(messaging,{vapidKey:data.vapid_key,serviceWorkerRegistration:sw});
    }
    button.onclick=()=>enable().catch(e=>{status.textContent=e.message;});
    // Preserve notification permission setup through the visible bell shortcut.
    document.getElementById('nd-chat-open').addEventListener('click',event=>{
      if(Notification.permission!=='default' || !data.vapid_key)return;
      event.preventDefault();
      const destination=event.currentTarget.href;
      enable().catch(e=>{status.textContent=e.message;}).finally(()=>{window.location.assign(destination);});
    });
    if(Notification.permission==='granted')enable().catch(e=>{status.textContent=e.message;});
  } else {button.hidden=true;status.textContent='Notifikasi HP tetap tersedia di Android.';}
  // Remove this browser from the server before the existing logout form submits.
  for(const form of document.querySelectorAll('form[action$="/logout"]'))form.addEventListener('submit',async event=>{
    if(form.dataset.firebaseStopped)return;event.preventDefault();button.disabled=true;
    try{if(target)await api('device',{target,platform:'web',remove:true});if(messaging)await unregister(messaging);}catch{}
    stop();form.dataset.firebaseStopped='true';form.submit();
  });
} catch(e) {status.textContent='Pembaruan langsung belum terhubung.';button.hidden=true;}
</script>
@endif
