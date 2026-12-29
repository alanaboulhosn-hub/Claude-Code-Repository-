#!/usr/bin/env python3
"""Builds fika-gift-cards.php (the Code Snippets snippet) from wordpress/snippets/gift-cards/: the PHP
(fika-gift-cards.src.php), the page's styles and script (page.css, page.js) and the Fika word-mark (logo.svg).
Pictures: wordpress/gift-cards/ (made by art/), in the media library as fika-gift-card-*."""
import hashlib, pathlib, re
d = pathlib.Path(__file__).parent
g = d / 'gift-cards'
KEY = '9d3f61b2ae'     # /gift-cards/?fika_gc_preview=<key>
UPLOADS = '2026/12'    # where the media library keeps fika-gift-card-*
css = re.sub(r'\n\s*', '\n', re.sub(r'/\*.*?\*/', '', (g / 'page.css').read_text(), flags=re.S)).strip()
js = (g / 'page.js').read_text().strip()
logo = (g / 'logo.svg').read_text().strip()
assert '</style' not in css and '</script' not in js and "'" not in logo and '\\' not in logo
php = (g / 'fika-gift-cards.src.php').read_text().rstrip() + '\n'
for k, v in {'%KEY%': KEY, '%UPLOADS%': UPLOADS, '%LOGO%': logo}.items():
    assert php.count(k) == 1, k
    php = php.replace(k, v)
assert not re.search(r'^\s*FIKA_GC_(CSS|JS)\b', css + '\n' + js, re.M)
ver = hashlib.sha1((php + css + js).encode()).hexdigest()[:10]
for k, v in {'%VERSION%': ver, '%CSS%': css, '%JS%': js}.items():
    assert php.count(k) == 1, k
    php = php.replace(k, v)
(d / 'fika-gift-cards.php').write_text(php)
print('fika-gift-cards.php', len(php) // 1024, 'KB', ver)
