'use strict';
// Dedicated admin scope. No authenticated HTML, response or contact data is cached.
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
self.addEventListener('push',event=>{
  let data={};try{data=event.data?.json()||{};}catch(_){}
  const base=new URL('./',self.registration.scope);let url=new URL(data.url||'index.php',base);
  if(url.origin!==base.origin||!url.pathname.startsWith(base.pathname))url=new URL('index.php',base);
  event.waitUntil(self.registration.showNotification(data.title||'CAB-IT · Notificare nouă',{
    body:data.body||'Deschide panoul pentru detalii.',tag:'cabit-'+(data.id||'notice'),
    icon:new URL('../img/logo.png',base).href,badge:new URL('../img/logo.png',base).href,
    data:{url:url.href},renotify:false
  }));
});
self.addEventListener('notificationclick',event=>{
  event.notification.close();const base=new URL('./',self.registration.scope);let target=new URL(event.notification.data?.url||'index.php',base);
  if(target.origin!==base.origin||!target.pathname.startsWith(base.pathname))target=new URL('index.php',base);
  event.waitUntil(self.clients.matchAll({type:'window',includeUncontrolled:true}).then(async clients=>{
    for(const client of clients){if(client.url.startsWith(base.href)){await client.navigate(target.href);return client.focus();}}
    return self.clients.openWindow(target.href);
  }));
});
