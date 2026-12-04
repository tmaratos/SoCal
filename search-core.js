"use strict";
const SoCalSearch=(function makeSearch(){
 const norm=x=>String(x??"").normalize("NFKD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim().replace(/\s+/g," ");
 const compact=x=>norm(x).replace(/ /g,"");
 const digits=x=>String(x??"").replace(/\D/g,"").replace(/^1(?=\d{10}$)/,"");
 function close(a,b){if(Math.abs(a.length-b.length)>1)return false;if(a===b)return true;if(a.length===b.length){const d=[];for(let i=0;i<a.length;i++)if(a[i]!==b[i])d.push(i);return d.length===1||d.length===2&&d[1]===d[0]+1&&a[d[0]]===b[d[1]]&&a[d[1]]===b[d[0]]}if(a.length>b.length)[a,b]=[b,a];let i=0,j=0,e=0;while(i<a.length&&j<b.length){if(a[i]===b[j]){i++;j++}else{j++;if(++e>1)return false}}return true}
 function flatten(obj,label,fields,path="",weight=8){for(const [k,v] of Object.entries(obj||{})){if(v===null||v===undefined||k==="customer")continue;const key=path?path+" "+k:k;if(typeof v==="object"){flatten(v,label,fields,key,weight);continue}const pretty=key.replace(/([a-z])([A-Z])/g,"$1 $2").replace(/[_-]/g," ");let words=pretty+" "+v;if(/plate/i.test(key))words+=" license registration tag";if(/tint/i.test(key))words+=" tint window film darkness vlt";if(/amount|price|total|cost|balance/i.test(key))words+=" price quote estimate amount cost dollars "+(typeof v==="number"?v.toLocaleString("en-US"):"");if(/vin/i.test(key))words+=" vehicle identification number";if(key==="smsConsent")words+=" sms consent "+(v?"yes":"no");fields.push({value:String(v),key,words,label:label+" · "+pretty,weight:label==="Client"&&k==="name"?25:weight});}}
 function search(db,raw){raw=String(raw??"").trim();if(!raw)return db.customers.map(client=>({client,score:0,reason:""}));
 const normalized=norm(raw),clean=compact(raw);if(!normalized)return [];
 const quoteMatch=raw.match(/\$\s*([0-9,]+(?:\.\d+)?)/)||raw.match(/(?:quote|price|estimate|cost|amount)\s*(?:of|for|is|:)?\s*([0-9,]+(?:\.\d+)?)/i);
 const tintMatch=raw.match(/(\d{1,3})\s*%/)||raw.match(/(?:tint|vlt)\s*(\d{1,3})(?:\b|%)/i);
 const dollar=quoteMatch?Number(quoteMatch[1].replace(/,/g,"")):null, tint=tintMatch?Number(tintMatch[1]):null;
 let tokens=normalized.split(" ").filter(Boolean);if(quoteMatch)tokens=norm(raw.replace(quoteMatch[0],"")).split(" ").filter(Boolean);if(tintMatch)tokens=norm((quoteMatch?raw.replace(quoteMatch[0],""):raw).replace(tintMatch[0],"")).split(" ").filter(Boolean);
 const result=[];
 for(const client of db.customers){
 const fields=[];flatten(client,"Client",fields,"",14);
 for(const [kind,rows] of Object.entries(db)){if(kind==="customers"||!Array.isArray(rows))continue;for(const row of rows){if(row&&row.customer===client.id)flatten(row,({vehicles:"Vehicle",jobs:"Work order",invoices:"Invoice",leads:"Quote",documents:"Document",messages:"Communication",warranties:"Warranty",payments:"Payment"})[kind]||kind,fields)}}
 if(dollar!==null&&!fields.some(f=>/amount|price|total|cost|balance/i.test(f.key)&&Number(f.value)===dollar))continue;
 if(tint!==null&&!fields.some(f=>/tintPercent/i.test(f.key)&&Number(f.value)===tint))continue;
 let score=0,reason="",best=0;
 const rank=(f,t)=>{const n=norm(f.value),c=compact(f.value),w=norm(f.words);if(n===t)return f.weight+25;if(n.startsWith(t))return f.weight+12;if(n.includes(t))return f.weight+6;if(t.length>=3&&c.includes(t.replace(/ /g,"")))return f.weight+4;if(w.split(" ").includes(t))return 5;if(w.includes(t)&&t.length>=3)return 3;if(f.key==="name"&&t.length>=4&&n.split(" ").some(x=>x.length>=4&&close(x,t)))return 4;return 0};
 const record=(n,f)=>{if(n>best){best=n;reason=f.label}};
 if(/^[+\d().\s-]+$/.test(raw)&&digits(raw).length>=3&&digits(client.phone).includes(digits(raw))){score+=60;reason="Client · phone";best=60}
 for(const f of fields){const n=rank(f,normalized);if(n){score+=n;record(n,f)}}
 let all=true,tokenScore=0;for(const t of tokens){let high=0,match=null;for(const f of fields){const n=rank(f,t);if(n>high){high=n;match=f}}if(!high){all=false;break}tokenScore+=high;if(match)record(high,match)}
 if(all&&tokens.length)score+=tokenScore;
 if(dollar!==null||tint!==null){if(!all&&tokens.length)continue;score+=50;if(dollar!==null&&tint!==null)reason="Quote price & vehicle tint";else reason=dollar!==null?"Quoted / recorded price":"Vehicle · tint percentage";}
 if(score>0&&(all||fields.some(f=>rank(f,normalized))||best===60))result.push({client,score,reason});
 }
 return result.sort((a,b)=>b.score-a.score||a.client.name.localeCompare(b.client.name));
 }
 function duplicates(customers,x,id){return customers.filter(c=>c.id!==id&&((digits(x.phone).length===10&&digits(x.phone)===digits(c.phone))||(x.email&&String(x.email).trim().toLowerCase()===String(c.email).trim().toLowerCase())))}
 function overlaps(jobs,x,id){const mins=t=>{const [h,m]=String(t).split(":").map(Number);return h*60+m};return jobs.filter(j=>j.id!==id&&j.status!=="Completed"&&Number.isFinite(j.day)&&Number.isFinite(x.day)&&Number(j.day)===Number(x.day)&&(norm(j.tech)===norm(x.tech)||j.vehicle&&j.vehicle===x.vehicle)&&mins(x.time)<mins(j.time)+Number(j.duration||60)&&mins(j.time)<mins(x.time)+Number(x.duration||60))}
 function segments(text){const basic="@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà",extended="^{}\\[~]|€\f";let gsm=true,units=0;for(const c of String(text)){if(basic.includes(c))units++;else if(extended.includes(c))units+=2;else{gsm=false;break}}if(!gsm)units=String(text).length;return {encoding:gsm?"GSM-7":"Unicode",units,count:!units?0:units<=(gsm?160:70)?1:Math.ceil(units/(gsm?153:67))}}
 function smsBreakdown(text){const value=String(text??""),s=segments(value),unicode=s.encoding==="Unicode",first=unicode?70:160,multi=unicode?67:153,characters=Array.from(value).length,capacity=s.count>1?s.count*multi:first,baseRate=0.0083,carrierEstimate=0.0042;return {...s,characters,first,multi,capacity,remaining:Math.max(0,capacity-s.units),baseRate,carrierEstimate,baseCost:s.count*baseRate,carrierCost:s.count*carrierEstimate,totalCost:s.count*(baseRate+carrierEstimate),unicode,tooLong:s.units>(unicode?700:1600)}}
 return {norm,compact,digits,search,duplicates,overlaps,segments,smsBreakdown};
})();
if(typeof module!=="undefined")module.exports=SoCalSearch;
