# Advanced Login: converts the BBCode tutorial into the ACP help language file.
# Usage (from the extension folder):
#   python3 docs/build_help.py docs/tutorial_pt_br.txt language/pt_br/acp_help.php
#   python3 docs/build_help.py docs/tutorial_en.txt language/en/acp_help.php
import re, sys, html
SLUGS = {2: 'PROVIDER', 3: 'PANEL', 4: 'HTTPS', 5: 'EMAIL_LOGIN', 6: 'MAGIC', 7: 'OTP', 8: 'TOTP', 9: 'RECOVERY', 10: 'SECRETS', 11: 'GOOGLE', 12: 'GITHUB', 13: 'DISCORD', 14: 'LINKING', 15: 'SESSIONS', 16: 'DEVICES', 17: 'ALERTS', 18: 'AUDIT', 19: 'PASSKEYS', 20: 'TROUBLESHOOTING', 21: 'UPDATING', 22: 'SECURITY'}

def inline(t):
    t = re.sub(r'\[b\](.*?)\[/b\]', r'<strong>\1</strong>', t, flags=re.S)
    t = re.sub(r'\[i\](.*?)\[/i\]', r'<em>\1</em>', t, flags=re.S)
    t = re.sub(r'\[color=(#[0-9A-Fa-f]{6})\](.*?)\[/color\]', r'<span style="color:\1">\2</span>', t, flags=re.S)
    t = re.sub(r'\[url=(https?://[^\]]+)\](.*?)\[/url\]', r'<a href="\1" target="_blank" rel="noopener">\2</a>', t, flags=re.S)
    t = re.sub(r'\[/?size(=\d+)?\]', '', t)
    return t

def body(text):
    text = html.escape(text.strip(), quote=False)
    codes = []
    def keep(m):
        codes.append('<pre class="al-help-code">' + m.group(1).strip('\n') + '</pre>')
        return f'@@CODE{len(codes) - 1}@@'
    text = re.sub(r'\[code\](.*?)\[/code\]', keep, text, flags=re.S)
    out = []
    for block in re.split(r'\n\s*\n', text):
        block = block.strip()
        if not block: continue
        if re.fullmatch(r'@@CODE\d+@@', block): out.append(block); continue
        lm = re.fullmatch(r'\[list(=1)?\](.*?)\[/list\]', block, flags=re.S)
        if lm:
            tag = 'ol' if lm.group(1) else 'ul'
            items = [i.strip() for i in lm.group(2).split('[*]') if i.strip()]
            out.append(f'<{tag}>' + ''.join('<li>' + inline(i).replace('\n', ' ') + '</li>' for i in items) + f'</{tag}>')
            continue
        assert '[list' not in block and '[*]' not in block, block[:80]
        out.append('<p>' + inline(block).replace('\n', '<br>') + '</p>')
    result = '\n'.join(out)
    result = re.sub(r'@@CODE(\d+)@@', lambda m: codes[int(m.group(1))], result)
    return result

src = open(sys.argv[1], encoding='utf8').read()
src = src.split('[size=150][b]Advanced Login[/b][/size]')[0]  # drop the closing signature
parts = re.split(r'\[b\]\[size=150\](\d+)\. (.*?)\[/size\]\[/b\]', src)
entries = []
for i in range(1, len(parts), 3):
    num, title, content = int(parts[i]), parts[i + 1].strip(), parts[i + 2]
    if num in SLUGS: entries.append((SLUGS[num], title, body(content)))
assert len(entries) == len(SLUGS), len(entries)
q = lambda s: "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"
php = ["<?php", "/**", " * Advanced Login — ACP help. Generated from docs/tutorial_*.txt by docs/build_help.py; edit the tutorial and rebuild.", " */", "if (!defined('IN_PHPBB')) { exit; }", "if (empty($lang) || !is_array($lang)) { $lang = []; }", "", "$lang = array_merge($lang, ["]
php.append("\t'AL_HELP_SECTIONS' => " + q(','.join(e[0] for e in entries)) + ",")
for slug, title, b in entries:
    php.append(f"\t'AL_HELP_{slug}_TITLE' => {q(title)},")
    php.append(f"\t'AL_HELP_{slug}_BODY' => {q(b)},")
php.append("]);")
open(sys.argv[2], 'w', encoding='utf8').write('\n'.join(php) + '\n')
print(sys.argv[2], len(entries), 'sections')
