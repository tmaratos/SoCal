"use strict";
const assert=require("node:assert/strict"),p=require("./payments-core.js");
const shop={totals:i=>({total:i.total,paid:i.paid||0,review:i.review||"OK"})};
const db={invoices:[{id:"I",customer:"C",total:1000,paid:200,status:"Deposit paid"}]};
p.init(db,shop);p.init(db,shop);assert.equal(db.payments.length,1);assert.equal(p.summary(db,"I",shop).balance,800);
const start=(id,amount,method="GoDaddy terminal",reference="")=>p.start(db,shop,{id,invoiceId:"I",amount,method,reference,requestId:"R-"+id,stamp:"2026-12-04T12:00:00Z"});
const q=start("P1",300);assert.equal(q.status,"Pending");assert.equal(p.summary(db,"I",shop).balance,800);assert.throws(()=>start("P2",500),/pending/);p.resolve(db,shop,"P1","timeout","t");assert.equal(q.status,"Pending");assert.throws(()=>start("P2",500),/pending/);p.resolve(db,shop,"P1","approve","t");p.resolve(db,shop,"P1","approve","t");assert.equal(p.summary(db,"I",shop).balance,500);assert.equal(db.invoices[0].paid,500);assert.equal(db.invoices[0].status,"Deposit paid");assert.throws(()=>start("P2",501),/balance/);start("P3",100);p.resolve(db,shop,"P3","decline","t");assert.equal(p.summary(db,"I",shop).balance,500);assert.throws(()=>start("P4",100,"Check"),/reference/);start("P5",500,"Cash");assert.equal(db.invoices[0].status,"Paid");assert.equal(p.summary(db,"I",shop).balance,0);assert.throws(()=>start("P6",1),/balance/);
console.log("Payment regression checks passed.");
