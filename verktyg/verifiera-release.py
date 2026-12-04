#!/usr/bin/env python3
"""Verifiera att release-ZIP innehåller exakt commitens filer och skriv SHA-256-lista."""
import hashlib
import pathlib
import subprocess
import sys
import zipfile

if len(sys.argv) != 4:
    raise SystemExit('Användning: verifiera-release.py ZIP COMMIT FILMANIFEST')
arkiv, commit, manifest = sys.argv[1:]
if len(commit) != 40 or any(c not in '0123456789abcdef' for c in commit):
    raise SystemExit('Ogiltig commit')
trad = subprocess.check_output(['git', 'ls-tree', '-rz', '--full-tree', commit])
forvantade = {}
for post in trad.split(b'\0'):
    if not post:
        continue
    beskrivning, namn = post.split(b'\t', 1)
    mode, typ, oid = beskrivning.decode('ascii').split()
    path = namn.decode('utf-8')
    if (mode not in ('100644', '100755') or typ != 'blob' or path.startswith('storage/')
            or '\n' in path or '\r' in path or path.startswith('/')
            or any(part in ('', '.', '..') for part in path.split('/'))):
        raise SystemExit(f'Osäker eller oväntad versionshanterad fil: {path}')
    forvantade['Lager/' + path] = oid

with zipfile.ZipFile(arkiv) as z:
    filer = [info for info in z.infolist() if not info.is_dir()]
    namn = [info.filename for info in filer]
    if len(namn) != len(set(namn)) or set(namn) != set(forvantade):
        raise SystemExit('ZIP-innehåll skiljer sig från commitens fillista')
    rader = []
    for info in sorted(filer, key=lambda item: item.filename):
        data = z.read(info)
        blob = hashlib.sha1(b'blob ' + str(len(data)).encode('ascii') + b'\0' + data).hexdigest()
        if blob != forvantade[info.filename]:
            raise SystemExit('Filinnehållet skiljer sig från commit: ' + info.filename)
        rader.append(hashlib.sha256(data).hexdigest() + '  ' + info.filename)
    pathlib.Path(manifest).write_text('\n'.join(rader) + '\n', encoding='utf-8')
print(f'Verifierade {len(forvantade)} filer mot {commit}; inga storage-filer ingår.')
