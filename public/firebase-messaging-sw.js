importScripts('https://www.gstatic.com/firebasejs/13.3.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/13.3.0/firebase-messaging-compat.js');
firebase.initializeApp({apiKey:'AIzaSyALP8sy7UV1VQZoVlLNGYZ6WckpTPbuyoI',authDomain:'nasi-darurat-25479.firebaseapp.com',projectId:'nasi-darurat-25479',storageBucket:'nasi-darurat-25479.firebasestorage.app',messagingSenderId:'883492808124',appId:'1:883492808124:web:3a2376ad8021e969fdb7b9'});
self.addEventListener('notificationclick',event=>{
  event.notification.close();event.stopImmediatePropagation();
  const data = event.notification.data?.FCM_MSG?.data || event.notification.data || {};
  const target = new URL(data.url || '/admin/pesan', self.location.origin);
  const destination = target.origin === self.location.origin && target.pathname === '/admin/tinjau-batas-permintaan' ? target.href : '/admin/pesan';
  event.waitUntil(clients.openWindow(destination));
});
firebase.messaging();
