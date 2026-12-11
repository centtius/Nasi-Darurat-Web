const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const template = fs.readFileSync(path.join(__dirname, '../../resources/views/firebase-realtime.blade.php'), 'utf8');

async function boot(permission, incomingMessage = true) {
  const state = {toasts: [], registered: 0, devices: 0, navigations: [], events: []};
  const nodes = Object.fromEntries(['nd-push-status','nd-enable-push','nd-chat-unread','nd-chat-open'].map(id => [id, {
    hidden: id !== 'nd-chat-open', href: '/admin/pesan',
    addEventListener(name, callback) { state.click = callback; },
  }]));
  class Toast {
    title(value) { this.heading = value; return this; }
    body(value) { this.content = value; return this; }
    success() { return this; }
    send() { state.toasts.push(this); }
  }
  let registered;
  const modules = [
    {initializeApp: () => ({})},
    {getAuth: () => ({}), setPersistence: async () => {}, signInWithCustomToken: async () => {}},
    {getFirestore: () => ({}), doc: () => ({}), onSnapshot: (_, __, callback) => {
      callback({metadata: {fromCache: false}, data: () => ({revision: '1'})}); return () => {};
    }},
    {getMessaging: () => ({}), isSupported: async () => true,
      onRegistered: (_, cb) => { registered = cb; },
      onMessage: (_, cb) => { state.receive = cb; },
      register: async () => { state.registered++; await registered('test-device'); }, unregister: async () => {}},
  ];
  const context = {
    firebaseModules: modules,
    CustomEvent: class { constructor(type) { this.type = type; } },
    document: {getElementById: id => nodes[id], querySelectorAll: () => []},
    window: {addEventListener() {}, dispatchEvent: event => state.events.push(event.type), Livewire: {dispatch: name => state.events.push(name)}, FilamentNotification: Toast,
      location: {assign: destination => state.navigations.push(destination)}},
    Notification: {permission, requestPermission: async () => 'granted'},
    navigator: {serviceWorker: {register: async () => ({})}},
    fetch: async url => ({ok: true, json: async () => {
      if (url.endsWith('/session')) return {data: {config: {}, uid: 'account-1', token: 'test', vapid_key: 'test'}};
      if (url.endsWith('/device')) { state.devices++; return {}; }
      return {unread: 2, preferences: {incoming_message: incomingMessage}};
    }}),
  };
  let script = template.match(/<script type="module">([\s\S]*?)<\/script>/)[1];
  script = script.replace(/const owner=.*?;/, "const owner='1';").replace(/const csrf=.*?;/, "const csrf='test';")
    .replace(/await Promise\.all\(\[[\s\S]*?\]\)/, 'await Promise.resolve(globalThis.firebaseModules)');
  await vm.runInNewContext(`(async () => {${script}})()`, context);
  await new Promise(setImmediate);
  return state;
}

test('bell shortcut keeps an accessible name and hides connection status and notification button', () => {
  assert.match(template, /id="nd-enable-push" hidden/);
  assert.match(template, /id="nd-push-status" hidden/);
  assert.match(template, /id="nd-chat-open"[^>]*aria-label="Buka pesan dan notifikasi"/);
  assert.match(template, /<svg[^>]*aria-hidden="true"/);
  assert.doesNotMatch(template, /id="nd-chat-open"[^>]*>Pesan /);
});

test('existing permission auto-registers and own-account foreground messages still notify', async () => {
  const state = await boot('granted');
  assert.equal(state.registered, 1);
  assert.equal(state.devices, 1);
  await state.receive({data: {account_id: 'other'}});
  assert.equal(state.toasts.length, 0);
  await state.receive({data: {account_id: '1'}});
  assert.equal(state.toasts.length, 1);
  assert.equal(state.toasts[0].heading, 'Pesan baru');
  assert.ok(state.events.includes('chat-updated'));
});

test('first-time permission can still be granted through Pesan before navigation', async () => {
  const state = await boot('default');
  assert.equal(state.registered, 0);
  let prevented = false;
  state.click({preventDefault() { prevented = true; }, currentTarget: {href: '/admin/pesan'}});
  await new Promise(setImmediate);
  assert.equal(prevented, true);
  assert.equal(state.registered, 1);
  assert.deepEqual(state.navigations, ['/admin/pesan']);
});
test('quota push refreshes quota alerts instead of showing a chat notification', async () => {
  const state = await boot('granted');
  await state.receive({data: {account_id: '1', kind: 'quota_review'}});
  assert.ok(state.events.includes('nd-quota-refresh'));
  assert.equal(state.toasts.length, 0);
});

test('browser push click opens review URL and rejects foreign destinations', async () => {
  const source = fs.readFileSync(path.join(__dirname, '../../public/firebase-messaging-sw.js'), 'utf8');
  const opened = [];
  let click;
  vm.runInNewContext(source, {
    importScripts() {}, firebase: {initializeApp() {}, messaging() {}}, URL,
    self: {location: {origin: 'https://server.test'}, addEventListener: (_, cb) => { click = cb; }},
    clients: {openWindow: async url => opened.push(url)},
  });
  async function tap(data) {
    let finished;
    click({notification: {data, close() {}}, stopImmediatePropagation() {}, waitUntil: promise => { finished = promise; }});
    await finished;
  }
  await tap({FCM_MSG: {data: {url: 'https://server.test/admin/tinjau-batas-permintaan?user=1'}}});
  await tap({url: 'https://foreign.test/admin/tinjau-batas-permintaan?user=1'});
  await tap({});
  assert.deepEqual(opened, ['https://server.test/admin/tinjau-batas-permintaan?user=1', '/admin/pesan', '/admin/pesan']);
});

test('quota widget refreshes persistent alerts and shows each toast once', async () => {
  const source = fs.readFileSync(path.join(__dirname, '../../resources/views/admin-quota-notifications.blade.php'), 'utf8');
  let expression = source.match(/x-data="([\s\S]*?)" x-on:nd-quota-refresh/)[1]
    .replaceAll("@js(route('admin.quota-notifications.refresh'))", "'/admin/notifikasi-kuota/periksa'")
    .replaceAll('@js(csrf_token())', "'test-csrf'")
    .replaceAll('{{ auth()->id() }}', '2');
  const seen = new Map();
  const toasts = [];
  let payload = {unread: 1, data: [{id: 9, title: 'Kuota', body: 'Perlu ditinjau', url: '/admin/tinjau-batas-permintaan?user=1'}]};
  class Toast {
    title(value) { this.heading = value; return this; }
    body() { return this; } warning() { return this; } actions() { return this; }
    send() { toasts.push(this.heading); }
  }
  class Action { label() { return this; } url() { return this; } }
  const widget = vm.runInNewContext(`(${expression})`, {
    window: {FilamentNotification: Toast, FilamentNotificationAction: Action},
    sessionStorage: {getItem: key => seen.get(key), setItem: (key, value) => seen.set(key, value)},
    fetch: async () => ({ok: true, json: async () => payload}),
  });
  await widget.refresh();
  await widget.refresh();
  assert.equal(widget.count, 1);
  assert.deepEqual(toasts, ['Kuota']);
  payload = {unread: 0, data: []};
  await widget.refresh();
  assert.equal(widget.count, 0);
});
test('disabled message preference suppresses toast while realtime refresh remains active', async () => {
  const state = await boot('granted', false);
  await state.receive({data: {account_id: '1'}});
  assert.equal(state.toasts.length, 0);
  assert.ok(state.events.includes('chat-updated'));
});