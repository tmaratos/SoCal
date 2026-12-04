"use strict";
const SoCalDashboard=(()=>{
const dayKey=d=>Date.UTC(d.getFullYear(),d.getMonth(),d.getDate())/86400000;
const offset=(date,today)=>dayKey(date)-dayKey(today);
function monthDays(today,shift){const first=new Date(today.getFullYear(),today.getMonth()+shift,1),n=new Date(first.getFullYear(),first.getMonth()+1,0).getDate();return Array.from({length:Math.ceil((first.getDay()+n)/7)*7},(_,i)=>{const date=new Date(first.getFullYear(),first.getMonth(),i-first.getDay()+1);return {day:date.getDate(),offset:offset(date,today),inMonth:date.getMonth()===first.getMonth()}})}
const balance=i=>typeof SoCalShop!=="undefined"?SoCalShop.totals(i).balance:(i.status==="Paid"?0:i.status==="Deposit paid"?Number(i.amount)/2:Number(i.amount));
const initials=n=>String(n||"").trim().split(/\s+/).filter(Boolean).slice(0,2).map(x=>x[0].toUpperCase()).join("");
return {monthDays,offset,balance,initials};
})();
if(typeof module!=="undefined")module.exports=SoCalDashboard;
