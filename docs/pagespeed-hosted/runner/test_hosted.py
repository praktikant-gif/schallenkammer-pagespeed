import os
import json
from unittest import TestCase
from unittest.mock import patch
import followup as f

class HostedTests(TestCase):
    def test_closed_vocabulary(self):
        text="a {\n font-display: auto;\n}"
        self.assertIn("swap", f.edit(text,dict(index=0,value="swap")))
        for value in ["auto", "url(//invalid)", "swap; color:red"]:
            with self.assertRaises(ValueError):
                f.edit(text,dict(index=0,value=value))

    def test_comments_excluded(self):
        self.assertFalse(f.candidates("/*\n font-display: swap;\n*/"))

    def test_no_external_action_when_disabled(self):
        with patch.dict(os.environ, GITHUB_REPOSITORY=f.REPO,GITHUB_REF='refs/heads/'+f.BRANCH,MODE='check'), patch.object(f,'request') as net:
            with self.assertRaises(ValueError):
                f.main()
            net.assert_not_called()

    def test_sanitized_metrics(self):
        keys=['score','largest-contentful-paint','first-contentful-paint','cumulative-layout-shift',
                  'total-blocking-time','speed-index','server-response-time']
        row=dict(type='cms-whiteboards',device='mobile',median={k:10 for k in keys},raw='synthetic confidential')
        self.assertNotIn('confidential',str(f.metrics(json.dumps([row]*6))))
        row['median']['score']='bad'
        with self.assertRaises(ValueError):
            f.metrics(json.dumps([row]*6))

    def test_three_cycle_limit(self):
        base=dict(GITHUB_REPOSITORY=f.REPO,GITHUB_REF='refs/heads/'+f.BRANCH,MODE='active',
                  CODEX_ON='true', GITHUB_SHA='4'*40, START_SHA='1'*40, GH_READ='fixture',
                  CSS_PATH=f.ROOT+'demo.css',CODEX_MODEL='fixture-codex')
        def fake(url, token):
            self.assertTrue(url.startswith(f.API))
            if '/git/ref/' in url:
                return {'object':{'sha':'4'*40}}
            if '/git/commits/' in url:
                i=int(url[-1])
                return {'message':f.MARK+str(i-1),'parents':[{'sha':str(i-1)*40}]}
            return {'sha':'f'*40}
        with patch.dict(os.environ,base), patch.object(f,'request',fake):
            f.main()
