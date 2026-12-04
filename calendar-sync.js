"use strict";
const SoCalCalendar=(function createCore(){
 const snapshot=x=>({title:String(x.title||""),day:Number(x.day),time:String(x.time||"09:00"),duration:Number(x.duration||60),cancelled:!!x.cancelled});
 const equal=(a,b)=>JSON.stringify(snapshot(a))===JSON.stringify(snapshot(b));
 function init(){return {enabled:true,remote:[{id:"outlook-demo-block-1",title:"Shop team meeting (demo)",day:1,time:"08:00",duration:45,cancelled:false},{id:"outlook-demo-block-2",title:"Reserved service bay (demo)",day:2,time:"13:00",duration:120,cancelled:false}],holds:[],links:{},conflicts:[],lastSync:null}}
 function state(db){if(!db.outlookDemo||!Array.isArray(db.outlookDemo.remote)||!Array.isArray(db.outlookDemo.holds)||!db.outlookDemo.links)db.outlookDemo=init();return db.outlookDemo}
 function rows(db){const s=state(db);return [...db.jobs.filter(j=>Number.isFinite(j.day)).map(j=>({key:"job:"+j.id,source:j,value:snapshot({title:j.calendarTitle||j.service+" · "+(db.customers.find(c=>c.id===j.customer)?.name||"Demo client"),day:j.day,time:j.time,duration:j.duration,cancelled:j.calendarCancelled})})),...s.holds.filter(h=>h.origin!=="Google").map(h=>({key:"hold:"+h.id,source:h,value:snapshot(h)}))]}
 function apply(row,v){v=snapshot(v);if(row.key.startsWith("job:"))Object.assign(row.source,{calendarTitle:v.title,day:v.day,time:v.time,duration:v.duration,calendarCancelled:v.cancelled});else Object.assign(row.source,v)}
 function reconcile(db,stamp){const s=state(db);if(!s.enabled)return s;const local=rows(db);const used=new Set(Object.values(s.links).map(l=>l.remoteId));s.conflicts=[];
 for(const r of local){let link=s.links[r.key];if(!link){const id="outlook-local-"+r.key;let remote=s.remote.find(e=>e.id===id);if(!remote){remote={id,...snapshot(r.value)};s.remote.push(remote)}link=s.links[r.key]={remoteId:id,base:snapshot(r.value)};used.add(id)}
 const remote=s.remote.find(e=>e.id===link.remoteId);
 if(!remote){s.conflicts.push({key:r.key,reason:"Remote event missing; review before retrying."});continue}
 const lChanged=!equal(r.value,link.base),rChanged=!equal(remote,link.base);
 if(lChanged&&rChanged&&!equal(r.value,remote)){s.conflicts.push({key:r.key,local:snapshot(r.value),remote:snapshot(remote),reason:"Both sides changed"});continue}
 if(rChanged&&!lChanged)apply(r,remote);else if(lChanged&&!rChanged)Object.assign(remote,snapshot(r.value));
 link.base=snapshot(remote);
 }
 for(const remote of s.remote){if(used.has(remote.id)||remote.cancelled)continue;const h={id:"import-"+remote.id,...snapshot(remote),origin:"Outlook"};s.holds.push(h);s.links["hold:"+h.id]={remoteId:remote.id,base:snapshot(remote)};used.add(remote.id)}
 s.lastSync=stamp;return s}
 function resolve(db,key,choice,stamp){const s=state(db),r=rows(db).find(x=>x.key===key),link=s.links[key],remote=s.remote.find(e=>e.id===link?.remoteId);if(!r||!remote||!s.conflicts.some(c=>c.key===key)||!["site","outlook"].includes(choice))return false;if(choice==="site")Object.assign(remote,snapshot(r.value));else apply(r,remote);link.base=snapshot(remote);reconcile(db,stamp);return true}
 function overlapsHold(db,x){const s=state(db);const minutes=t=>{const [h,m]=String(t).split(":").map(Number);return h*60+m};return s.holds.filter(h=>!h.cancelled&&Number(h.day)===Number(x.day)&&minutes(x.time)<minutes(h.time)+Number(h.duration||60)&&minutes(h.time)<minutes(x.time)+Number(x.duration||60))}
 return {state,rows,reconcile,resolve,overlapsHold};
})();
if(typeof module!=="undefined")module.exports=SoCalCalendar;
