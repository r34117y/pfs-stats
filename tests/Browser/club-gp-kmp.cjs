// Mutates only an explicitly selected disposable instance. Restore its DB before repeating.
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{
 const baseURL=process.env.BASE_URL||process.env.CLUB_IMPORT_BASE_URL;if(!baseURL)throw Error('Explicit disposable BASE_URL is required');
 const org=Number(process.env.CLUB_IMPORT_ORGANIZATION_ID||4),auth=JSON.parse(fs.readFileSync(process.env.CLUB_IMPORT_AUTH_FILE,'utf8'));
 const browser=await chromium.launch({executablePath:process.env.CHROME_PATH||'/usr/bin/google-chrome',headless:true,args:['--no-sandbox']});
 const dir='24112026_Blubry566_GP3_Halacha',folder=path.resolve('tests/Fixtures/club_gp',dir),hh=path.join(folder,dir+'HH.txt'),final=path.join(folder,dir+'.txt');
 const context=await browser.newContext({baseURL});const page=await context.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 const get=async url=>{const r=await context.request.get(url);assert.equal(r.status(),200,await r.text());return r;};
 const report={checks:[],baseURL};const checked=s=>report.checks.push(s);
 try{
  await page.goto(`/clubs/${org}/gp`);await page.getByRole('heading',{name:'Grand Prix klubu',exact:true}).waitFor();await page.locator('tbody tr').first().waitFor();
  const primed=await get(`/api/clubs/${org}/gp`);assert.equal((await primed.json()).tournaments.length,2);assert.match(primed.headers()['cache-control'],/must-revalidate/);checked('public GP with primed cache');
  await page.goto('/login');await page.locator('#input-email').fill(auth.email);await page.locator('#input-password').fill(auth.password);await Promise.all([page.waitForURL(u=>!u.pathname.endsWith('/login')),page.locator('button[type=submit]').click()]);
  await page.goto('/user/tournament-results/add');await page.locator('select[x-model=selectedOrganizationId]').selectOption(String(org));await page.locator('input[x-model=sourceDirectoryName]').fill(dir);
  const input=page.locator('input[x-ref=resultsInput]'),previewURL='/api/user/tournament-results/preprocess-club-results';
  const upload=async files=>{const response=page.waitForResponse(r=>r.url().endsWith(previewURL));await input.setInputFiles(files);const r=await response;assert.equal(r.status(),200,await r.text());await page.locator('.modal.is-active').waitFor();};
  // Real source files, reversed selection order; default regex and fresh preview after a manual override.
  await upload([final,hh]);assert.equal(await page.locator('#is-gp-preview').isChecked(),true);
  let response=page.waitForResponse(r=>r.url().endsWith(previewURL));await page.locator('#is-gp-preview').uncheck();assert.equal((await response).status(),200);await page.locator('.modal.is-active [data-gp-preview=false]').waitFor();
  response=page.waitForResponse(r=>r.url().endsWith(previewURL));await page.locator('#is-gp-preview').check();assert.equal((await response).status(),200);await page.locator('.modal.is-active [data-gp-preview=true]').waitFor();checked('checkbox suggestion and refreshed preview after manual changes');
  await page.locator('.modal.is-active button[data-preview-action=cancel]').first().click();assert.equal((await (await get(`/api/clubs/${org}/gp`)).json()).tournaments.length,2);checked('cancel has no persistence');
  for(const [name,want] of [['x_GP12_H',true],['x_GP_H',false],['x_gp3_H',false],['plain',false]]){
   await upload([{name:name+'.txt',mimeType:'text/plain',buffer:fs.readFileSync(final)},{name:name+'HH.txt',mimeType:'text/plain',buffer:fs.readFileSync(hh)}]);assert.equal(await page.locator('#is-gp-preview').isChecked(),want,name);await page.locator('.modal.is-active button[data-preview-action=cancel]').first().click();
  }checked('positive and negative filename pattern cases');
  await upload([hh,final]);const importResponse=page.waitForResponse(r=>r.url().endsWith('/api/user/tournament-results/import-club-results'));
  await page.locator('.modal.is-active [data-preview-action=confirm]').click();const imported=await importResponse;assert.equal(imported.status(),200,await imported.text());const saved=await imported.json();assert.equal(saved.isGp,true);assert.equal(saved.persisted,true);checked('real Halacha HTTP import');
  const gp=await(await get(`/api/clubs/${org}/gp`)).json();assert.equal(gp.tournaments.length,3);assert.equal(gp.rows.length,23);assert.equal(gp.rows[0].totalPoints,34);
  const expected=JSON.parse(fs.readFileSync('tests/Fixtures/club_gp/expected-2627.json','utf8'));const name=n=>n==='Bartek Bartczak'?'Bartosz Bartczak':n;const byName=Object.fromEntries(gp.rows.map(r=>[name(r.name),r]));for(const e of expected){assert.equal(byName[e.name].totalPoints,e.total,e.name);assert.equal(byName[e.name].place,e.place,e.name);assert.deepEqual(byName[e.name].results.map(v=>v.points),e.points);}
  fs.mkdirSync('var/club-gp-validation',{recursive:true});fs.writeFileSync('var/club-gp-validation/http-result.json',JSON.stringify(gp,null,2));checked('all 23 totals/places and 18 GP3 results; warmed cache refreshed');
  const configuration=await(await get(`/api/user/clubs/${org}/kmp/configuration`)).json(),csrf=configuration.csrfToken;
  const body={name:'Browser KMP '+Date.now(),gpFrom:'2025-09-01',gpTo:'2026-11-30',pfsFrom:'2025-01-01',pfsTo:'2025-12-31',clubGamesFrom:'2026-01-01',clubGamesTo:'2026-11-30',minClubGames:24,teamSizes:[5,5]};
  let r=await context.request.post(`/api/user/clubs/${org}/kmp`,{data:body});assert.equal(r.status(),403);checked('missing CSRF rejected');
  r=await context.request.post(`/api/user/clubs/${org}/kmp`,{data:body,headers:{'X-CSRF-Token':csrf}});assert.equal(r.status(),201,await r.text());const q=await r.json();assert.match(r.headers()['cache-control'],/no-store/);
  const result=await(await get(`/api/clubs/${org}/kmp/${q.qualificationId}`)).json();assert.equal(result.qualification.teamSizes.length,2);assert.equal(result.completeness.status,'incomplete');assert.ok(!JSON.stringify(result).includes('csrfToken'));assert.ok(!JSON.stringify(result).includes('actor_user_id'));checked('qualification creation, safe incomplete source status, private admin response');
  const player=result.rows.find(v=>v.clubGames>=24)?.playerId||result.rows[0].playerId;
  r=await context.request.patch(`/api/user/clubs/${org}/kmp/${q.qualificationId}/availability/${player}`,{data:{unavailable:true,expectedRevision:q.revision},headers:{'X-CSRF-Token':csrf}});assert.equal(r.status(),200,await r.text());
  r=await context.request.patch(`/api/user/clubs/${org}/kmp/${q.qualificationId}`,{data:{...body,expectedRevision:q.revision},headers:{'X-CSRF-Token':csrf}});assert.equal(r.status(),409);checked('availability change and stale revision conflict');
  await page.goto(`/user/clubs/${org}/kmp`);await page.locator('#kmp-edition').selectOption(String(q.qualificationId));await page.locator('tbody tr').first().waitFor();await page.locator('#kmp-name').fill(body.name+' edited');const save=page.waitForResponse(r=>r.url().endsWith(`/api/user/clubs/${org}/kmp/${q.qualificationId}`)&&r.request().method()==='PATCH');await page.getByRole('button',{name:'Zapisz ustawienia'}).click();assert.equal((await save).status(),200);checked('admin configuration UI');
  for(const viewport of [{width:1365,height:900},{width:390,height:844}]){await page.setViewportSize(viewport);await page.goto(`/clubs/${org}/gp`);await page.locator('tbody tr').first().waitFor();assert.equal(await page.locator('tbody tr').count(),23);assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));await page.screenshot({path:`var/club-gp-validation/gp-${viewport.width}.png`,fullPage:true});await page.goto(`/clubs/${org}/kmp/${q.qualificationId}`);await page.getByRole('heading',{name:body.name+' edited'}).waitFor();await page.locator('tbody tr').first().waitFor();assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));}checked('GP and KMP desktop/mobile layouts');
  assert.deepEqual(errors,[]);const anonymous=await browser.newContext({baseURL});r=await anonymous.request.get(`/api/user/clubs/${org}/kmp/configuration`);assert.equal(r.status(),401);await anonymous.close();checked('anonymous admin API denied');
  fs.writeFileSync('var/club-gp-validation/browser-report.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
