"""Read-only freshness/coverage check for the local GitNexus workspace index."""
import hashlib
import json
from pathlib import Path
import subprocess

root = Path(__file__).resolve().parents[1]
metadata = json.loads((root / '.gitnexus/meta.json').read_text(encoding='utf-8'))
if Path(metadata['repoPath']).resolve() != root:
    raise SystemExit('GitNexus index belongs to another project.')
tracked = subprocess.check_output(
    ['git', 'ls-files', '-z', 'wp-content/themes/educadotheme', 'wp-content/mu-plugins'], cwd=root
).decode('utf-8').split('\0')
expected = [path for path in tracked if path.endswith(('.php', '.js'))
            and '/node_modules/' not in path and '/assets/' not in path and not path.endswith('.min.js')]
hashes = metadata['fileHashes']
missing = [path for path in expected if path not in hashes]
stale = []
for path, digest in hashes.items():
    source = (root / path).resolve()
    if not source.is_relative_to(root):
        raise SystemExit('Index contains a source outside this project.')
    if not source.is_file() or hashlib.sha256(source.read_bytes()).hexdigest() != digest:
        stale.append(path)
head = subprocess.check_output(['git', 'rev-parse', 'HEAD'], cwd=root).decode().strip()
result = {'indexed_files': len(hashes), 'authored_php_js_checked': len(expected),
          'missing': missing, 'stale': stale, 'head_matches': metadata['lastCommit'] == head,
          'stats': metadata['stats']}
print(json.dumps(result, ensure_ascii=False))
if missing or stale or not result['head_matches']:
    raise SystemExit(1)
