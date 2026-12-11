import test from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, mkdirSync, readFileSync, writeFileSync, realpathSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, sep } from 'node:path';
import { randomUUID } from 'node:crypto';
import { chargingSimulator } from './charging.mjs';
const catalog = JSON.parse(readFileSync(new URL('./catalog.json', import.meta.url)));
function harness(t) {
  const root=realpathSync(mkdtempSync(join(tmpdir(),'fyp-target-stop-')));
  mkdirSync(join(root,'.local'));mkdirSync(join(root,'tools','ocpi-partner'),{recursive:true});
  writeFileSync(join(root,'tools','ocpi-partner','catalog.json'),JSON.stringify(catalog));
  let now=Date.parse('2026-12-06T12:00:00Z');
  const simulator=chargingSimulator(root+sep,()=> 'http://127.0.0.1:8000',async()=>{},()=>now);
  t.after(()=>{simulator.close();const resolved=realpathSync(root);assert.ok(resolved.startsWith(realpathSync(tmpdir())+sep));rmSync(resolved,{recursive:true,force:true});});
  const call=async(path,body)=>{let result;const req={method:body?'POST':'GET',url:path,async *[Symbol.asyncIterator](){yield JSON.stringify(body);}};
    await simulator.handle(req,(http,data)=>{result={http,data};},path,'http://127.0.0.1:9000');return result;};
  return {call,decorate:simulator.decorate,advance:ms=>{now+=ms;}};
}
for(const [name,energy] of [['selected target 80%',12],['full battery 100%',20]]) {
  test(`provider automatically stops at ${name} and freezes energy, end time and the bill`,async t=>{
    const h=harness(t),reference=randomUUID();
    assert.equal((await h.call('/simulation/charging-targets',{authorization_reference:reference,energy_kwh:energy})).data.configured,true);
    const started=await h.call('/ocpi/2.2.1/commands/START_SESSION',{response_url:`http://127.0.0.1:8000/ocpi/2.2.1/commands/${randomUUID()}`,
      location_id:catalog.locations[0].id,evse_uid:'Bay-1',connector_id:'1',authorization_reference:reference,
      token:{country_code:'MY',party_id:'FYP',uid:'target-test',type:'APP_USER',contract_id:'MY-FYP-target',valid:true,whitelist:'NEVER'}});
    assert.equal(started.data.result,'ACCEPTED');h.advance(1200);
    assert.equal((await h.call('/simulation/charging-targets',{authorization_reference:reference,energy_kwh:energy+1})).http,409);
    assert.equal((await h.call('/ocpi/2.2.1/sessions')).data[0].status,'ACTIVE');
    h.advance(energy/50*3600000-1);
    assert.equal((await h.call('/ocpi/2.2.1/sessions')).data[0].status,'ACTIVE');
    h.advance(2);
    const done=(await h.call('/ocpi/2.2.1/sessions')).data[0];
    assert.equal(done.status,'COMPLETED');assert.equal(done.kwh,energy);
    const cdr=(await h.call('/ocpi/2.2.1/cdrs')).data[0];assert.equal(cdr.total_energy,energy);
    h.advance(3600000);
    assert.equal((await h.call('/ocpi/2.2.1/sessions')).data[0].end_date_time,done.end_date_time);
    assert.deepEqual((await h.call('/ocpi/2.2.1/cdrs')).data[0].total_cost,cdr.total_cost);
    const decorated=h.decorate(structuredClone(catalog));assert.equal(decorated.locations[0].evses[0].status,'AVAILABLE');
  });
}
// No Stop command is issued in these tests: provider completion is driven by the target timer.
test('invalid simulation limits cannot be configured',async t=>{
  const h=harness(t);
  for(const energy of [0,-1,10001,'12'])assert.equal((await h.call('/simulation/charging-targets',{authorization_reference:randomUUID(),energy_kwh:energy})).http,400);
  assert.equal((await h.call('/simulation/charging-targets',{authorization_reference:'invalid',energy_kwh:12})).http,400);
});
