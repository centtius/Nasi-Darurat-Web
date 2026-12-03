const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const template = fs.readFileSync(path.join(__dirname, '../../resources/views/firebase-realtime.blade.php'), 'utf8');

async function boot(permission) {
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
    document: {getElementById: id => nodes[id], querySelectorAll: () => []},
    window: {Livewire: {dispatch: name => state.events.push(name)}, FilamentNotification: Toast,
      location: {assign: destination => state.navigations.push(destination)}},
    Notification: {permission, requestPermission: async () => 'granted'},
    navigator: {serviceWorker: {register: async () => ({})}},
    fetch: async url => ({ok: true, json: async () => {
      if (url.endsWith('/session')) return {data: {config: {}, uid: 'account-1', token: 'test', vapid_key: 'test'}};
      if (url.endsWith('/device')) { state.devices++; return {}; }
      return {unread: 2};
    }}),
  };
  let script = template.match(/<script type="module">([\s\S]*?)<\/script>/)[1];
  script = script.replace(/const owner=.*?;/, "const owner='1';").replace(/const csrf=.*?;/, "const csrf='test';")
    .replace(/await Promise\.all\(\[[\s\S]*?\]\)/, 'await Promise.resolve(globalThis.firebaseModules)');
  await vm.runInNewContext(`(async () => {${script}})()`, context);
  await new Promise(setImmediate);
  return state;
}

test('compact shortcut hides connection status and notification button', () => {
  assert.match(template, /id="nd-enable-push" hidden/);
  assert.match(template, /id="nd-push-status" hidden/);
  assert.match(template, /id="nd-chat-open"[^>]*>Pesan /);
});

test('existing permission auto-registers and own-account foreground messages still notify', async () => {
  const state = await boot('granted');
  assert.equal(state.registered, 1);
  assert.equal(state.devices, 1);
  state.receive({data: {account_id: 'other'}});
  assert.equal(state.toasts.length, 0);
  state.receive({data: {account_id: '1'}});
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