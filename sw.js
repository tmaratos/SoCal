"use strict";
// Public synthetic demo assets only. Do not register this worker for the private local server.
const CACHE="socal-public-demo-v17";
const ASSETS=["./","./index.html","./theme.js","./styles.css","./visual.css","./premium.css?v=17","./demo-data.js","./search-core.js?v=17","./shop-tools.js?v=17","./dashboard.js?v=8","./calendar-sync.js?v=17","./operations-core.js?v=17","./local-demo.js?v=12","./payments-core.js?v=14","./app.js?v=17","./hero-approved.webp","./hero-automotive.svg","./verse.html","./templates/SoCal_Master_Workbook.xlsx"];
const urls=new Set(ASSETS.map(x=>new URL(x,self.registration.scope).href));
self.addEventListener("install",e=>e.waitUntil(caches.open(CACHE).then(c=>c.addAll(ASSETS)).then(()=>self.skipWaiting())));
self.addEventListener("activate",e=>e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith("socal-public-demo-")&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener("fetch",e=>{if(e.request.method!=="GET"||!urls.has(e.request.url))return;e.respondWith(caches.open(CACHE).then(async c=>{if(e.request.mode==="navigate"){try{return await fetch(e.request)}catch{return (await c.match(e.request))||(await c.match("./index.html"))}}return (await c.match(e.request))||fetch(e.request)}))});
