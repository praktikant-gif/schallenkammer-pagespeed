'use strict';
const fs = require('node:fs');
const {spawnSync} = require('node:child_process');
async function run() {
  const {DefaultArtifactClient} = await import('/opt/pagespeed/runner/artifact.mjs');
  const root = fs.mkdtempSync(process.env.RUNNER_TEMP + '/ps-results-');
  const path = root + '/report.json';
  const env = {};
  for (const k of ['RELEASE_MODE','PATH','GH_READ','MW_HOST','MW_USER','MW_PROJECT','MW_APP','MW_PATH',
      'SHOP_URL','SSH_KEY','SSH_HOSTS','SIGN_SEED','SHOP_AUTH','GITHUB_SHA','GITHUB_REPOSITORY',
      'GITHUB_REF','GITHUB_RUN_ID','GITHUB_RUN_ATTEMPT']) env[k] = process.env[k] || '';
  const result = spawnSync('/usr/bin/python3', ['-I','/opt/pagespeed/runner/release.py',path],
    {env, cwd:root, stdio:['ignore','inherit','ignore']});
  if (!fs.existsSync(path)) fs.writeFileSync(path,JSON.stringify({status:'runner-error',sha:env.GITHUB_SHA}));
  const report = JSON.parse(fs.readFileSync(path));
  if(report.status==='passed') {
    const metrics = report.measurements.map(({type,device,median,above91})=>({type,device,median,above91}));
    if (metrics.length===6 && metrics.some(m=>!m.above91))
      fs.appendFileSync(process.env.GITHUB_OUTPUT,'metrics='+JSON.stringify(metrics)+'\n');
  }
  fs.appendFileSync(process.env.GITHUB_STEP_SUMMARY,
    '## PageSpeed staging\n\n```json\n'+JSON.stringify(report,null,2)+'\n```\n');
  await new DefaultArtifactClient().uploadArtifact(
    'pagespeed-'+env.GITHUB_SHA+'-'+env.GITHUB_RUN_ID+'-'+env.GITHUB_RUN_ATTEMPT,
    [path], root, {retentionDays:14});
  if (result.status !== 0 || !['passed','checked','unchanged','no-shop-diff'].includes(report.status)) process.exitCode = 1;
}
run().catch(()=>{console.error('Release action or artifact upload failed');process.exitCode=1;});
