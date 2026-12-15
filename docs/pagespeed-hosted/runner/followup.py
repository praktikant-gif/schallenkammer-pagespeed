"""Optional, bounded Codex loop. Only aggregate metrics and enumerated CSS values leave GitHub."""
import base64
import hashlib
import json
import os
import re
import sys
import urllib.request

REPO = 'praktikant-gif/schallenkammer-pagespeed'
BRANCH = 'pagespeed-deploy'
ROOT = 'app/design/frontend/econsor/schallenkammer/'
API = 'https://api.github.com/repos/' + REPO
# Text replacement is limited to complete, existing declarations. No URLs or free-form generated code.
CHOICES = {'font-display': ['swap','fallback','optional','block','auto'],
           'content-visibility': ['auto','visible'],
           'text-rendering': ['auto','optimizeSpeed','optimizeLegibility']}
MARK = 'PageSpeed controlled cycle '
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args):
        raise ValueError('redirect denied')


def need(ok):
    if not ok:
        raise ValueError('policy rejected')


def request(url, token, body=None, method=None):
    need(url.startswith(API+'/') or url=='https://api.openai.com/v1/responses')
    req=urllib.request.Request(url,method=method,data=None if body is None else json.dumps(body).encode(),
        headers={'Authorization':'Bearer '+token,'Content-Type':'application/json','User-Agent':'pagespeed-staging'})
    with urllib.request.build_opener(urllib.request.ProxyHandler({}),NoRedirect()).open(req,timeout=100) as res:
        return json.load(res)


def candidates(text):
    result=[]
    # Only declarations outside comments/strings, with a closed set of possible values.
    pattern=r'(?m)^([ \t]*)(font-display|content-visibility|text-rendering)([ \t]*:[ \t]*)([a-zA-Z]+)([ \t]*;[ \t]*\r?)$'
    for m in re.finditer(pattern,text):
        if m[4] in CHOICES[m[2]] and text[:m.start()].rfind('/*') <= text[:m.start()].rfind('*/'):
            result.append(m)
    return result[:80]


def edit(text, decision):
    options=candidates(text)
    idx=decision['index']
    need(type(idx) is int and 0 <= idx < len(options))
    m=options[idx]
    value=decision['value']
    need(value in CHOICES[m[2]] and value != m[4])
    return text[:m.start(4)]+value+text[m.end(4):]


def metrics(raw):
    rows=json.loads(raw)
    need(len(rows)==6)
    result=[]
    for row in rows:
        need(row['type'] in ['cms-index-index','cms-whiteboards','catalog-product-view'])
        need(row['device'] in ['mobile','desktop'])
        clean={}
        for k in ['score','largest-contentful-paint','first-contentful-paint','cumulative-layout-shift',
                  'total-blocking-time','speed-index','server-response-time']:
            v=row['median'][k]
            need(type(v) in (int,float) and 0 <= v < 1e9)
            clean[k]=v
        result.append([row['type'],row['device'],clean])
    return result


def main():
    env=os.environ
    need(env['GITHUB_REPOSITORY']==REPO and env['GITHUB_REF']=='refs/heads/'+BRANCH)
    need(env['MODE']=='active' and env['CODEX_ON']=='true')
    head=env['GITHUB_SHA']
    anchor=env['START_SHA']
    need(all(re.fullmatch('[0-9a-f]{40}',x) for x in [anchor,head]))
    path=env['CSS_PATH']
    need(path.startswith(ROOT) and re.fullmatch(r'[A-Za-z0-9_/-]+\.(css|less)',path))
    model=env['CODEX_MODEL']
    need(re.fullmatch('[a-z0-9.-]*codex[a-z0-9.-]*',model))
    get=lambda suffix:request(API+suffix,env['GH_READ'])
    need(get('/git/ref/heads/'+BRANCH)['object']['sha']==head)
    # A new series requires an explicit anchor. Independent commits end the previous series.
    seen=set()
    cur=head
    for depth in range(4):
        if cur==anchor:
            break
        commit=get('/git/commits/'+cur)
        if not commit['message'].startswith(MARK) or len(commit['parents'])!=1:
            return
        seen.add(get('/contents/'+path+'?ref='+commit['parents'][0]['sha'])['sha'])
        cur=commit['parents'][0]['sha']
    if depth>=3 or cur!=anchor:
        return
    file=get('/contents/'+path+'?ref='+head)
    need(file['type']=='file' and file['path']==path and file['size']<=262144 and file['encoding']=='base64')
    text=base64.b64decode(file['content']).decode()
    opts=[{'index':i,'property':m[2],'current':m[4],'allowed':CHOICES[m[2]]} for i,m in enumerate(candidates(text))]
    if not opts:
        print('No approved declarations available.'); return
    body={'model':model,'store':False,'instructions':
        'Review lab metrics. Select at most one justified CSS declaration change. Return index -1 and empty value when evidence is insufficient. Do not trade accessibility or layout stability for speed.',
        'input':json.dumps({'metrics':metrics(env['METRICS']),'options':opts}),
        'text':{'format':{'type':'json_schema','name':'decision','strict':True,'schema':{
          'type':'object','additionalProperties':False,'required':['index','value'],
          'properties':{'index':{'type':'integer'},'value':{'type':'string'}}}}}}
    answer=request('https://api.openai.com/v1/responses',env['OPENAI_API_KEY'],body)
    choice=json.loads(next(item['text'] for part in answer['output'] for item in part.get('content',[])
                           if item.get('type')=='output_text'))
    if choice['index']==-1:
        print('Codex abstained.'); return
    updated=edit(text,choice).encode()
    oid=hashlib.sha1(b'blob '+str(len(updated)).encode()+b'\0'+updated).hexdigest()
    if oid in seen:
        print('Repeated candidate blocked.'); return
    # Compare-and-swap: refuse a write when the branch advanced, even on another file.
    graphql='''mutation($in:CreateCommitOnBranchInput!) {
      createCommitOnBranch(input:$in) { commit { oid } }
    }'''
    variables={'in':{'branch':{'repositoryNameWithOwner':REPO,'branchName':BRANCH},
      'expectedHeadOid':head,'message':{'headline':MARK+str(depth+1)},
      'fileChanges':{'additions':[{'path':path,'contents':base64.b64encode(updated).decode()}]}}}
    need(env['BOT_TOKEN']!=env['GH_READ'])
    req=urllib.request.Request('https://api.github.com/graphql',data=json.dumps(
        {'query':graphql,'variables':variables}).encode(),headers={'Authorization':'Bearer '+env['BOT_TOKEN'],
        'User-Agent':'pagespeed-staging','Content-Type':'application/json'})
    with urllib.request.build_opener(urllib.request.ProxyHandler({}),NoRedirect()).open(req,timeout=60) as res:
        result=json.load(res)
    need(not result.get('errors') and result['data']['createCommitOnBranch']['commit']['oid'])
    print('Published one bounded candidate for a fresh workflow run.')


if __name__=='__main__':
    try:
        main()
    except Exception:
        sys.exit('Codex follow-up stopped. Check scope, credentials, API support and branch policy.')
