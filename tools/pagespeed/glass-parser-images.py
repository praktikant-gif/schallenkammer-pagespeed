from collections import Counter
from html.parser import HTMLParser
import base64
import json
import os
import re
from urllib.request import build_opener, HTTPRedirectHandler, Request

origin = 'https://pagespeed.schallenkammer.de'
paths = [('/whiteboards/glassboards/', 'de'), ('/en/whiteboards/glassboards/', 'en'), ('/magnetfolien/', 'de-control')]
void_elements = {'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'}

class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None

class PageParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.ancestors = []
        self.rows = []
        self.pictures = Counter()

    def handle_starttag(self, name, values):
        attrs = dict(values)
        if name == 'img':
            src = attrs.get('src') or ''
            if src.startswith(origin):
                src = src[len(origin):]
            if src.startswith('/media/catalog/category/') or src == '/media/wysiwyg/schallenkammer_kontakt_2.png':
                self.rows.append({'path':src, 'loading':attrs.get('loading'),
                    'line':self.getpos()[0],
                    'parents':self.ancestors[-8:],
                    'class':attrs.get('class'),
                    'srcset':bool(attrs.get('srcset'))})
            self.pictures[tuple(part[0] for part in self.ancestors[-3:])] += 1
        if name not in void_elements:
            classes = re.findall(r'[\w-]{1,60}', attrs.get('class') or '')[:5]
            self.ancestors.append([name, classes, bool('hidden' in attrs), attrs.get('style') == 'display:none'])

    def handle_endtag(self, name):
        for index in range(len(self.ancestors)-1, -1, -1):
            if self.ancestors[index][0] == name:
                del self.ancestors[index:]
                break

credentials = base64.b64encode((os.environ['U'] + ':' + os.environ['P']).encode()).decode()
opener = build_opener(NoRedirect())
for route, store in paths:
    with opener.open(Request(origin + route, headers={'Authorization':'Basic ' + credentials}),timeout=30) as f:
        assert f.status == 200 and 'text/html' in f.headers['Content-Type']
        parser = PageParser()
        parser.feed(f.read().decode('utf-8'))
    print('::notice::PageSpeed Glassboards raw image tags '+json.dumps({'store':store,'rows':parser.rows[:14],
        'total':len(parser.rows)},ensure_ascii=True))
