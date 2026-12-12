"""Find Cyrillic text still rendered in English on this local WordPress site.

Export routes with export-local-translation-urls.php first. Findings require
contextual review: foreign-language teaching examples may intentionally remain.
Only the exact local hostname is accepted; production is never requested.
"""
import argparse
import concurrent.futures
from html.parser import HTMLParser
import json
from pathlib import Path
import re
import ssl
from urllib.parse import urlsplit, urlunsplit
from urllib.request import urlopen

CYRILLIC = re.compile(r"[А-Яа-яІіЇїЄєҐґ]")


class CopyParser(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.ignored = []
        self.body = False
        self.findings = set()
        self.form_stack = []
        self.lead_locales = []

    def handle_starttag(self, tag, attrs):
        attributes = dict(attrs)
        if tag == 'form':
            self.form_stack.append({})
        if tag == 'input' and self.form_stack:
            name = attributes.get('name')
            if name in ('action', 'vacancies_form_action', 'site_locale'):
                self.form_stack[-1].setdefault(name, []).append(attributes.get('value', ''))
        if tag == 'body':
            self.body = True
        native_language_names = tag == 'nav' and any(
            name == 'class' and 'ed-language-switcher' in (value or '').split() for name, value in attrs)
        if tag in ('script', 'style', 'svg', 'noscript') or native_language_names:
            self.ignored.append(tag)
        if self.body and not self.ignored:
            for name, value in attrs:
                if name in ('alt', 'title', 'placeholder', 'aria-label') and value and CYRILLIC.search(value):
                    self.findings.add((name, ' '.join(value.split())))

    def handle_endtag(self, tag):
        if tag == 'form' and self.form_stack:
            fields = self.form_stack.pop()
            if fields.get('action') == ['ed_callback'] or fields.get('vacancies_form_action') == ['submit']:
                self.lead_locales.append(fields.get('site_locale', []))
        if self.ignored and tag == self.ignored[-1]:
            self.ignored.pop()
        if tag == 'body':
            self.body = False

    def handle_data(self, value):
        value = ' '.join(value.split())
        if self.body and not self.ignored and CYRILLIC.search(value):
            self.findings.add(('text', value))


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('routes', type=Path)
    parser.add_argument('report', type=Path)
    parser.add_argument('--languages', nargs='+', choices=['uk', 'en'], default=['en'])
    args = parser.parse_args()
    routes = json.loads(args.routes.read_text(encoding='utf-8-sig'))
    jobs = []
    for route in routes:
        url = urlsplit(route['url'])
        if url.hostname != 'educado-school.loc':
            raise ValueError('Only educado-school.loc routes are permitted.')
        path = re.sub(r'^/(?:uk|en|ru)(?=/|$)', '', url.path)
        for language in args.languages:
            prefix = '/en/' if language == 'en' else '/'
            jobs.append(dict(route, language=language, url=urlunsplit(('https', url.netloc, prefix + path.lstrip('/'), '', ''))))

    # OSPanel uses a local certificate. This context is scoped to the hostname
    # allowlist above and is never used against a production endpoint.
    context = ssl._create_unverified_context()

    def check(route):
        try:
            with urlopen(route['url'], context=context, timeout=40) as response:
                html = response.read().decode('utf-8')
                status = response.status
            copy = CopyParser()
            copy.feed(html)
            expected_locale = 'en_US' if route['language'] == 'en' else 'uk'
            return dict(route, status=status, findings=[{'kind': k, 'text': t} for k, t in sorted(copy.findings)],
                        php_errors=re.findall(r'<b>(?:Warning|Fatal error|Notice|Deprecated)</b>.*?(?:<br\s*/?>|$)', html, re.S),
                        raw_language_markers=len(re.findall(r'\[:(?:uk|ru|en)\]', html)),
                        lead_forms=len(copy.lead_locales),
                        lead_locale_errors=[{'form': i, 'received': value, 'expected': expected_locale}
                                            for i, value in enumerate(copy.lead_locales) if value != [expected_locale]])
        except Exception as error:
            return dict(route, error=str(error))

    with concurrent.futures.ThreadPoolExecutor(max_workers=4) as pool:
        results = list(pool.map(check, jobs))
    args.report.write_text(json.dumps(results, ensure_ascii=False, indent=2), encoding='utf-8')
    print(json.dumps({'routes': len(results), 'routes_with_cyrillic': sum(bool(r.get('findings')) for r in results),
                      'findings': sum(len(r.get('findings', [])) for r in results),
                      'request_errors': sum('error' in r or r.get('status') != 200 for r in results),
                      'php_error_routes': sum(bool(r.get('php_errors')) for r in results),
                      'raw_marker_routes': sum(bool(r.get('raw_language_markers')) for r in results),
                      'lead_forms': sum(r.get('lead_forms', 0) for r in results),
                      'lead_locale_error_routes': sum(bool(r.get('lead_locale_errors')) for r in results)}))


if __name__ == '__main__':
    main()
