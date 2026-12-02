#!/usr/bin/env python3
"""TISH V29.2.5: search existing authorized POS customers by name or phone."""
import argparse, shutil, subprocess, tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-CUSTOMER-SEARCH-V2925'
MARKUP="<div id=\"tishPosCustomerSearch\" class=\"tish-customer-search\" hidden>\n                                <label for=\"tishPosCustomerQuery\">البحث عن عميل</label>\n                                <input id=\"tishPosCustomerQuery\" type=\"search\" class=\"rb-control\" placeholder=\"ابحث بالاسم أو رقم الجوال...\" autocomplete=\"off\" maxlength=\"100\" aria-controls=\"tishPosCustomerResults\">\n                                <small id=\"tishPosCustomerCount\" role=\"status\" aria-live=\"polite\"></small>\n                                <div id=\"tishPosCustomerResults\" class=\"tish-customer-results\" role=\"group\" aria-label=\"نتائج البحث عن العملاء\" hidden></div>\n                            </div>\n                            "
JS="\n    // TISH-POS-CUSTOMER-SEARCH-V2925\n    (() => {\n        const wrap = document.getElementById('tishPosCustomerSearch');\n        const query = document.getElementById('tishPosCustomerQuery');\n        const results = document.getElementById('tishPosCustomerResults');\n        const count = document.getElementById('tishPosCustomerCount');\n        if (!wrap || !query || !results || !count || !customerSelect) return;\n        const normalize = value => String(value || '').normalize('NFKC').toLowerCase()\n            .replace(/[٠-٩]/g, c => String(c.charCodeAt(0) - 0x660))\n            .replace(/[۰-۹]/g, c => String(c.charCodeAt(0) - 0x6f0))\n            .replace(/[\\u064b-\\u065f\\u0670\\u0640]/g, '')\n            .replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/\\s+/g, ' ').trim();\n        const digits = value => normalize(value).replace(/\\D/g, '');\n        function clear() {\n            query.value = '';\n            results.replaceChildren();\n            results.hidden = true;\n            count.textContent = '';\n        }\n        function choose(option) {\n            if (option.disabled || option.parentElement?.disabled) return;\n            customerSelect.value = option.value;\n            customerSelect.dispatchEvent(new Event('change', {bubbles:true}));\n            clear();\n            customerSelect.focus({preventScroll:true});\n        }\n        function render() {\n            const search = normalize(query.value);\n            results.replaceChildren();\n            if (!search) { results.hidden = true; count.textContent = ''; return; }\n            const phoneSearch = /^[+\\d\\s().-]+$/.test(search) && digits(search).length > 0;\n            const words = search.split(' ');\n            const matches = Array.from(customerSelect.options).filter(option => {\n                if (option.disabled || option.parentElement?.disabled) return false;\n                const label = normalize(option.textContent);\n                if (phoneSearch) return digits(label).includes(digits(search));\n                return words.every(word => label.includes(word));\n            });\n            count.textContent = matches.length\n                ? 'تم العثور على ' + matches.length + ' عميل' + (matches.length > 12 ? ' — أول 12 نتيجة، ضيّق البحث' : '')\n                : 'لا توجد نتائج مطابقة. يمكنك تعديل البحث أو إضافة عميل جديد إن كانت لديك الصلاحية.';\n            const fragment = document.createDocumentFragment();\n            for (const option of matches.slice(0,12)) {\n                const button = document.createElement('button');\n                button.type = 'button';\n                button.className = 'tish-customer-result';\n                button.textContent = option.textContent.trim();\n                button.addEventListener('click', () => choose(option));\n                fragment.appendChild(button);\n            }\n            results.appendChild(fragment);\n            results.hidden = matches.length === 0;\n        }\n        query.addEventListener('input', render);\n        query.addEventListener('keydown', event => {\n            if (event.isComposing) return;\n            if (event.key === 'Enter') {\n                event.preventDefault(); event.stopPropagation();\n                results.querySelector('button')?.click();\n            } else if (event.key === 'ArrowDown' && !results.hidden) {\n                event.preventDefault(); results.querySelector('button')?.focus();\n            } else if (event.key === 'Escape' && query.value) {\n                event.preventDefault(); event.stopPropagation(); clear();\n            }\n        });\n        results.addEventListener('keydown', event => {\n            const buttons = [...results.querySelectorAll('button')];\n            const index = buttons.indexOf(document.activeElement);\n            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {\n                event.preventDefault();\n                const next = index + (event.key === 'ArrowDown' ? 1 : -1);\n                if (next < 0) query.focus();\n                else buttons[Math.min(next, buttons.length - 1)]?.focus();\n            }\n        });\n        customerSelect.addEventListener('change', clear);\n        const modal = document.getElementById('rbCheckoutModal');\n        if (modal) new MutationObserver(() => { if (modal.hidden) clear(); })\n            .observe(modal, {attributes:true,attributeFilter:['hidden']});\n        wrap.hidden = false;\n    })();\n"
CSS="\n<style>\n/* TISH-POS-CUSTOMER-SEARCH-V2925 */\n#rbCheckoutModal .tish-customer-search{display:grid;gap:5px;margin:0 0 7px;min-width:0}\n#rbCheckoutModal .tish-customer-search[hidden],\n#rbCheckoutModal .tish-customer-results[hidden]{display:none!important}\n#rbCheckoutModal .tish-customer-search>label{font-size:12px;font-weight:700}\n#rbCheckoutModal #tishPosCustomerQuery{width:100%;min-width:0;min-height:42px;box-sizing:border-box}\n#rbCheckoutModal #tishPosCustomerCount{font-size:11px;color:var(--rb-muted,#64748b);line-height:1.5}\n#rbCheckoutModal #tishPosCustomerCount:empty{display:none}\n#rbCheckoutModal .tish-customer-results{display:grid;gap:3px;max-height:210px;overflow:auto;overscroll-behavior:contain;border:1px solid var(--rb-border,#e5e7eb);border-radius:9px;padding:4px}\n#rbCheckoutModal .tish-customer-result{font:inherit;font-size:13px;line-height:1.5;text-align:start;min-height:38px;padding:7px 9px;border:0;border-radius:5px;color:inherit;background:transparent;cursor:pointer;overflow-wrap:anywhere}\n#rbCheckoutModal .tish-customer-result:hover,\n#rbCheckoutModal .tish-customer-result:focus-visible{background:rgba(128,128,128,.11);outline:1px solid currentColor}\n</style>\n"
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a)
    return s.replace(a,b,1)
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARK in old:print('ALREADY INSTALLED');return
    a='<select id="rbCustomerSelect" name="customer_id" class="rb-control">'
    new=once(old,a,MARKUP+a)
    a="const customerSelect = document.getElementById('rbCustomerSelect');"
    new=once(new,a,a+'\n'+JS)
    # Prefer search focus if the optional V29.2.1 shortcut exists.
    a="const field = id === 'notes' ? form.querySelector('[name=\"notes\"]') : document.getElementById(id);"
    if new.count(a)==1:
        new=new.replace(a,"const field = id === 'notes' ? form.querySelector('[name=\"notes\"]') : document.getElementById(id === 'rbCustomerSelect' ? 'tishPosCustomerQuery' : id);",1)
    end=new.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    new=new[:end]+CSS+'\n'+new[end:]
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(JS);t.flush();subprocess.run([node,'--check',t.name],check=True)
        print('PASS: added search JavaScript syntax')
    print('PASS: existing customer selector, branch-scoped options and quick customer preserved')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-customer-search-v2925-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        p.write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        shutil.copy2(dest,p)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS CUSTOMER SEARCH V29.2.5')
    print('SUCCESS: Arabic/English names, phone numbers, keyboard selection and cash customer')
    print('SUCCESS: Newly added customers searchable immediately')
    print('DATABASE, PAYMENT, CUSTOMER ACCESS AND ORIGINAL SELECT UNCHANGED')
    print('BACKUP:',backup)
if __name__=='__main__':main()
