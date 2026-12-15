import runpy
import tempfile
import unittest
from pathlib import Path

check = runpy.run_path(str(Path(__file__).with_name('preview-rsync.py')))['checked_args']


class Preview(unittest.TestCase):
    def test_strict(self):
        with tempfile.TemporaryDirectory() as tmp:
            d = Path(tmp)
            src = d/'verified'
            src.mkdir()
            f = src/'pagespeed-cli-check.txt'
            f.write_bytes(b'PageSpeed CLI connectivity check\n')
            args = ['--archive','--recursive','--verbose','--progress','--exclude=typo3temp',
                    '--dry-run','--rsh','ignored',str(src)+'/',
                    'ssh-uj28et@a-w11wuc@ssh.isenstedt.project.host:/home/p-btsd26/html/staging-2-kopie/shop-staging/']
            result = check(d,args)
            self.assertIn('--dry-run',result)
            self.assertIn('StrictHostKeyChecking=yes',result[7])
            for bad in (args[:5]+args[6:],args+['--extra'],args[:-1]+[args[-1]+'other/'],
                        args[:-2]+[str(src),args[-1]]):
                self.assertRaises(ValueError,check,d,bad)
            f.write_bytes(b'changed')
            self.assertRaises(ValueError,check,d,args)
            f.write_bytes(b'PageSpeed CLI connectivity check\n')
            (src/'extra').touch()
            self.assertRaises(ValueError,check,d,args)


if __name__ == '__main__':
    unittest.main()
