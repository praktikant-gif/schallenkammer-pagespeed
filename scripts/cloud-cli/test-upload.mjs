// Local only. No CLI upload invocation, SSH process or server filesystem.
import assert from 'node:assert/strict'
import {mkdtempSync, mkdirSync, writeFileSync, readFileSync, readdirSync, rmSync, symlinkSync, lstatSync} from 'node:fs'
import {tmpdir} from 'node:os'
import {join, dirname} from 'node:path'
import {execFileSync} from 'node:child_process'
const lib='/workspace/work/cloud-cli/lib/node_modules/@mittwald/cli/dist/lib/resources'
const sync=await import(lib+'/app/sync.js')
const {getSSHConnectionForAppInstallation}=await import(lib+'/ssh/appinstall.js')
const client={
  app:{getAppinstallation:async ({appInstallationId})=>{
    assert.equal(appInstallationId,'a-w11wuc')
    return {status:200,data:{shortId:appInstallationId,projectId:'p-btsd26',installationPath:'staging-2-kopie/shop-staging'}}
  }},
  project:{getProject:async ({projectId})=>{
    assert.equal(projectId,'p-btsd26')
    return {status:200,data:{clusterID:'isenstedt',clusterDomain:'project.host',directories:{Web:'/home/p-btsd26/html'}}}
  }}
}
const conn=await getSSHConnectionForAppInstallation(client,'a-w11wuc','ssh-uj28et')
const target='ssh-uj28et@a-w11wuc@ssh.isenstedt.project.host:/home/p-btsd26/html/staging-2-kopie/shop-staging/'
assert.equal(sync.buildRsyncConnectionString(conn,{}),target)
assert.notEqual(sync.buildRsyncConnectionString({...conn,directory:'/wrong'},{}),target)
const root=mkdtempSync(join(tmpdir(),'mw-synthetic-'))
try {
  const src=join(root,'verified'), dst=join(root,'mock')
  const file='app/design/frontend/Demo/Test/web/css/sample.css'
  const put=(base,p,s)=>{mkdirSync(dirname(join(base,p)),{recursive:true});writeFileSync(join(base,p),s)}
  put(src,file,'body{color:blue}')
  put(dst,'app/etc/env.php','synthetic')
  put(dst,'only-on-server','keep')
  const valid=()=> {
    const files=[]
    function walk(dir){
      for(const name of readdirSync(join(src,dir))){
        const p=join(dir,name), st=lstatSync(join(src,p))
        if(st.isDirectory()) walk(p)
        else {
          assert(st.isFile() && st.nlink===1)
          files.push(p)
        }
      }
    }
    walk('')
    assert.deepEqual(files,[file])
    assert.equal(readFileSync(join(src,file),'utf8'),'body{color:blue}')
  }
  for(const name of ['app/etc/env.php','app/etc/config.php','.mw-rsync-filter','.env','pub/media/sample.jpg']){
    put(src,name,'blocked')
    assert.throws(valid)
    rmSync(join(src,name))
  }
  symlinkSync(join(dst,'only-on-server'),join(src,'link'))
  assert.throws(valid)
  rmSync(join(src,'link'))
  // Rebuild clean fixture so no unapproved empty directories remain.
  rmSync(src,{recursive:true})
  put(src,file,'body{color:blue}')
  valid()
  assert.deepEqual(await sync.filterFileToRsyncFlagsIfPresent(src),[])
  const opts=sync.appInstallationSyncFlagsToRsyncFlags({'dry-run':true,exclude:[]},root)
  assert(opts.includes('--dry-run') && !opts.some(x=>x.startsWith('--delete')))
  const i=opts.indexOf('--rsh')
  assert(i>=0)
  opts.splice(i,2)
  function local(suffix){
    return execFileSync('rsync',[...opts,'--itemize-changes',src+suffix,dst+'/'],{encoding:'utf8',env:{PATH:process.env.PATH}})
  }
  assert(local('').includes('verified/'+file))
  const output=local('/')
  assert(output.includes(file) && !output.includes('verified/'))
  assert.deepEqual(readdirSync(dst).sort(),['app','only-on-server'])
  assert.deepEqual(readdirSync(join(dst,'app')),['etc'])
  assert.equal(readFileSync(join(dst,'app/etc/env.php'),'utf8'),'synthetic')
  assert.equal(readFileSync(join(dst,'only-on-server'),'utf8'),'keep')
  console.log('OK: synthetic target, six rejected entries, two local rsync previews, unchanged destination')
} finally {rmSync(root,{recursive:true,force:true})}
