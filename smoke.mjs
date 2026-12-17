import assert from 'node:assert/strict'
import {setTimeout as sleep} from 'node:timers/promises'
import {createHmac} from 'node:crypto'

let token
async function call(path,body,status=200,extra={}){
 const res=await fetch('http://web/api/'+path,{
  method:body===undefined?'GET':'POST',
  headers:{'Content-Type':'application/json','Accept':'application/json',Authorization:'Bearer '+token,...extra},
  body: JSON.stringify(body)
 })
 const text=await res.text()
 assert.equal(res.status,status,path+' '+text.slice(0,160))
 return text?JSON.parse(text):null
}
async function session(){
 const result=await call('session',{})
 token=result.token
 assert.ok(token)
}
for(let i=0;;i++){
 try{await session();break}catch(e){if(i>=12)throw e;await sleep(1000)}
}
const order={action:'pay',id:'T1',price:210,coupon:30,points:100,day:5}
await Promise.all(Array.from({length:4},()=>call('orders',order)))
const state=await call('wallet')
assert.deepEqual(state.orders.T1.used,{A:60,B:40})
assert.equal(state.lots.find(l=>l.id==='B').qty,80)
await call('orders',{...order,id:'T2'},409)
await call('orders',{...order,points:10},409)
const refund={action:'refund',day:10,id:'T1'}
await call('orders',refund)
assert.equal((await call('orders',refund)).orders.T1.refund.restored,40)
await session()
assert.equal(Object.keys((await call('wallet')).orders).length,0)
console.log('PASS: MySQL debit, duplicate, rollback, expiry, isolation')
