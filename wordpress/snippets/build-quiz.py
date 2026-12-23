#!/usr/bin/env python3
"""Builds fika-quiz.php (the Code Snippets snippet) from wordpress/snippets/quiz/: the PHP (fika-quiz.src.php), the
button (button.css, button.js) and the quiz (palate.js, mix.js, next.js, app.js and quiz.css), joined into one script."""
import base64, hashlib, io, pathlib, re
from PIL import Image
d = pathlib.Path(__file__).parent
q = d / 'quiz'
read = lambda f: (q / f).read_text().strip()
KEY = '4b9e07c6a2'          # ?fika_quiz_preview=<key>
UPLOADS = '2026/12'         # where the media library keeps fika-quiz-*.webp

# the modules, one after the other inside one function: window.fikaQuizBoot(data) -> { open }
def plain(t):
    t = re.sub(r'^(import [^;]*|export \{[^}]*\});\n', '', t, flags=re.M)
    return re.sub(r'^export (?=const|function)', '', t, flags=re.M)
css = re.sub(r'/\*.*?\*/', '', read('quiz.css'), flags=re.S)
css = re.sub(r'\n\s*', '\n', css).strip()
assert not set('`\\') & set(css.replace('\\', '')) and '${' not in css
body = '\n'.join(plain(read(f)) for f in ('palate.js', 'mix.js', 'next.js', 'app.js'))
assert 'import ' not in body.split('\n')[0] and not re.search(r'^(import|export) ', body, re.M)
js = """window.fikaQuizBoot=function(SITE){
'use strict';
const esc=t=>String(t).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const catalog=SITE.candies.map(p=>({...p,shop:p.name,name:esc(p.name),img:esc(p.img)}));
SITE.css=`""" + css + "`;\n" + body + "\nreturn {open};\n};"

# every candy the quiz knows about, and its flavours
ids = sorted({int(i) for l in re.findall(r'export const (?:flavors|textures)=\{(.*?)\};', read('palate.js'), re.S) for i in re.findall(r'\b\d{2,}\b', l)}
             | {int(i) for i in re.findall(r'\d+', re.search(r'export const sweets=\[([\d,]+)\]', read('mix.js'))[1])})
ids += [94, 95, 96]
flav = re.findall(r"(?:^|\],)'?([A-Z][A-Za-z ]+?)'?:", re.search(r'export const flavors=\{(.*?)\};', read('palate.js'), re.S)[1])
assert len(flav) == 14, flav
for i in ids[:-3]:
    assert (d.parent / 'quiz-pictures' / f'{i}.webp').exists(), i

icon = Image.open(d.parent / 'quiz-pictures' / 'mix-sweet.webp').convert('RGB')
w = icon.width
buf = io.BytesIO(); icon.crop((int(w * .16), int(w * .16), int(w * .84), int(w * .84))).resize((92, 92), Image.LANCZOS).save(buf, 'WEBP', quality=80)

php = read('fika-quiz.src.php') + '\n'
parts = {'%KEY%': KEY, '%UPLOADS%': UPLOADS, '%IDS%': ', '.join(map(str, ids)), '%FLAVOURS%': ', '.join(f"'{f}'" for f in flav),
         '%ICON%': base64.b64encode(buf.getvalue()).decode(), '%BUTTON_CSS%': read('button.css'), '%BUTTON_JS%': (q / 'button.js').read_text().rstrip()}
for k, v in parts.items():
    assert php.count(k) == 1, k
    php = php.replace(k, v)
assert 'FIKA_QUIZ_JS' not in js and '</script' not in parts['%BUTTON_JS%'] and '</style' not in parts['%BUTTON_CSS%']
php = php.replace('%VERSION%', hashlib.sha1((php + js).encode()).hexdigest()[:10]).replace('%APP_JS%', js)
(d / 'fika-quiz.php').write_text(php)
print('fika-quiz.php', len(php) // 1024, 'KB; script', len(js) // 1024, 'KB;', len(ids), 'candies;', re.search(r"FIKA_QUIZ_VERSION', '(\w+)", php)[1])
