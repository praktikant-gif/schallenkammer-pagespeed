"""Offline checks for the operator-facing setup. Requires PyYAML."""
import runpy
import unittest
from pathlib import Path
import yaml

root = Path(__file__).resolve().parent
cfg = runpy.run_path(str(root/'check-environment.py'))


class Setup(unittest.TestCase):
    def test_exact(self):
        rows = [dict(name=k,value=v) for k,v in cfg['EXPECTED'].items()]
        self.assertEqual(cfg['compare']('variables',rows),[])
        for row in rows:
            original = row['value']
            row['value'] = 'mismatch'
            self.assertEqual(cfg['compare']('variables',rows),[row['name']])
            row['value'] = original

    def test_names_only(self):
        rows = [dict(name=k) for k in cfg['SECRETS']]
        self.assertEqual(cfg['compare']('secrets',rows),[])
        self.assertEqual(cfg['compare']('secrets',rows[1:]),[rows[0]['name']])

    def test_workflow(self):
        w = yaml.safe_load((root/'pagespeed-check.yml').read_text())
        self.assertEqual(w['on'],{'push':{'branches':['pagespeed-deploy']}})
        self.assertEqual(w['permissions'],{'contents':'read'})
        self.assertEqual(list(w['jobs']),['staging'])
        job = w['jobs']['staging']
        self.assertEqual(job['environment'],'pagespeed-staging')
        self.assertEqual(job['runs-on'],'ubuntu-24.04')
        step = job['steps'][-1]
        self.assertEqual(step['uses'],'./.kit/runner')
        self.assertEqual(step['env']['RELEASE_MODE'],'check')
        for k in cfg['SECRETS']:
            self.assertIn('${{ secrets.'+k+' }}',step['env'].values())
        for k in list(cfg['EXPECTED'])[:6]:
            self.assertIn('${{ vars.'+k+' }}',step['env'].values())


if __name__ == '__main__':
    unittest.main()
