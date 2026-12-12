"""Read-only UK HTML comparison against the exact Educado production host."""
import argparse
import concurrent.futures
import difflib
from html.parser import HTMLParser
import json
from pathlib import Path
import re
from urllib.parse import urlsplit
from urllib.request import Request, urlopen


def normalize(value):
    value = value.replace('https://educado-school.loc', 'https://educado.school')
    value = value.replace('http://educado-school.loc', 'https://educado.school')
    return ' '.join(value.split())


class Page(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.main = 0
        self.body = False
        self.body_copy = []
        self.ignored = []
        self.copy = []
        self.attributes = []
        self.seo = {}
        self.in_title = False
        self.title = []
        self.robots = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'title':
            self.in_title = True
        if tag == 'meta':
            key = a.get('name', a.get('property', ''))
            if key == 'robots':
                self.robots.append(a.get('content', ''))
            if key in ['description', 'og:title', 'og:description', 'twitter:title', 'twitter:description']:
                self.seo[key] = normalize(a.get('content', ''))
        if tag == 'link' and a.get('rel') == 'canonical':
            self.seo['canonical'] = normalize(a.get('href', ''))
        if tag == 'main':
            self.main += 1
        if tag == 'body':
            self.body = True
        if tag in ['script', 'style', 'svg', 'noscript']:
            self.ignored.append(tag)
        if tag == 'nav' and 'ed-language-switcher' in a.get('class', ''):
            self.ignored.append(tag)
        if self.main and not self.ignored:
            for name in ['href', 'src', 'alt', 'title', 'placeholder']:
                if name in a:
                    self.attributes.append((tag, name, normalize(a[name] or '')))

    def handle_endtag(self, tag):
        if tag == 'title':
            self.in_title = False
        if self.ignored and tag == self.ignored[-1]:
            self.ignored.pop()
        if tag == 'main':
            self.main = max(0, self.main - 1)
        if tag == 'body':
            self.body = False

    def handle_data(self, value):
        if self.in_title:
            self.title.append(value)
        if self.main and not self.ignored and value.strip():
            self.copy.append(normalize(value))
        if self.body and not self.ignored and value.strip():
            self.body_copy.append(normalize(value))


def load(url):
    if urlsplit(url).hostname not in ['educado-school.loc', 'educado.school']:
        raise ValueError('Host outside the explicit comparison scope.')
    with urlopen(Request(url, headers={'User-Agent': 'EducadoLocalParity/1.0'}), timeout=45) as response:
        html = response.read().decode('utf-8')
        status = response.status
        final_url = response.url
    page = Page()
    page.feed(html)
    page.seo['title'] = normalize(''.join(page.title))
    return status, final_url, html, page


def main():
    args = argparse.ArgumentParser(description=__doc__)
    args.add_argument('routes', type=Path)
    args.add_argument('report', type=Path)
    args.add_argument('--cache', type=Path, required=True)
    args.add_argument('--production-cache', action='store_true', help='Reuse this audit\'s previously captured production HTML.')
    options = args.parse_args()
    options.cache.mkdir(parents=True, exist_ok=True)
    routes = json.loads(options.routes.read_text(encoding='utf-8-sig'))

    def check(route):
        path = re.sub(r'^/(?:uk|en|ru)(?=/|$)', '', urlsplit(route['url']).path) or '/'
        try:
            pages = {}
            for label, host in [('production', 'educado.school'), ('local', 'educado-school.loc')]:
                cached = options.cache / (label + '_' + str(route['id']) + '.html')
                if label == 'production' and options.production_cache and cached.exists():
                    html = cached.read_text(encoding='utf-8')
                    page = Page()
                    page.feed(html)
                    page.seo['title'] = normalize(''.join(page.title))
                    pages[label] = (200, 'https://' + host + path, html, page)
                else:
                    pages[label] = load('https://' + host + path)
                (options.cache / (label + '_' + str(route['id']) + '.html')).write_text(pages[label][2], encoding='utf-8')
            prod, local = pages['production'][3], pages['local'][3]
            differences = {}
            environment_differences = {}
            prod_seo, local_seo = dict(prod.seo), dict(local.seo)
            if prod_seo.get('canonical') and not local_seo.get('canonical') and any('noindex' in value for value in local.robots):
                environment_differences['canonical'] = 'Local noindex guard suppresses the Yoast canonical presenter.'
                prod_seo.pop('canonical', None)
            for key, a, b in [('main_copy', ' '.join(prod.copy), ' '.join(local.copy)),
                              ('body_copy', ' '.join(prod.body_copy), ' '.join(local.body_copy)),
                              ('main_attributes', prod.attributes, local.attributes), ('seo', prod_seo, local_seo)]:
                if a != b:
                    differences[key] = {'production': a, 'local': b}
            errors = re.findall(r'<b>(?:Warning|Fatal error|Notice|Deprecated)</b>.*?(?:<br\s*/?>|$)', pages['local'][2], re.S)
            return dict(route, path=path, production_status=pages['production'][0], local_status=pages['local'][0],
                        differences=differences, environment_differences=environment_differences, php_errors=errors,
                        main_text_diff=list(difflib.unified_diff(prod.copy, local.copy, n=1)) if 'main_copy' in differences else [])
        except Exception as error:
            return dict(route, path=path, error=str(error))

    # Two sequential production/local pairs at a time: bounded load on shared hosting.
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        results = list(pool.map(check, routes))
    options.report.write_text(json.dumps(results, ensure_ascii=False, indent=2), encoding='utf-8')
    print(json.dumps({'routes': len(results), 'request_errors': sum('error' in r for r in results),
                      'copy_differences': sum('main_copy' in r.get('differences', {}) for r in results),
                      'body_copy_differences': sum('body_copy' in r.get('differences', {}) for r in results),
                      'attribute_differences': sum('main_attributes' in r.get('differences', {}) for r in results),
                      'seo_differences': sum('seo' in r.get('differences', {}) for r in results),
                      'php_error_routes': sum(bool(r.get('php_errors')) for r in results)}))


if __name__ == '__main__':
    main()
