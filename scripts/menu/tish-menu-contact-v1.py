#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import subprocess, shutil, sys, re
if not Path('artisan').is_file():sys.exit('Run inside TISH project')
ctrl=Path('app/Http/Controllers/Admin/SettingsController.php')
home=Path('resources/views/customer-menu/show.blade.php')
top=Path('resources/views/customer-menu/partials/topbar.blade.php')
partial=Path('resources/views/customer-menu/partials/tish-contact-v1.blade.php')
support=Path('app/Support/TishMenuContact.php')
include="@include('customer-menu.partials.tish-contact-v1')"
files=[ctrl,home,top,partial,support]
for p in [ctrl,home,top]:
    if not p.is_file():sys.exit('Missing '+str(p))
def once(s,a,b):
    if s.count(a)!=1:raise RuntimeError('Compatibility guard: '+a[:100])
    return s.replace(a,b,1)
old={p:p.read_text() if p.exists() else None for p in files}
new=dict(old)
s=old[ctrl]
if "'customer_menu_contact_instagram'," not in s:
    a="'customer_menu_use_client_colors','customer_menu_header_height','customer_menu_header_overlay',"
    s=once(s,a,"'customer_menu_contact_instagram','customer_menu_contact_whatsapp','customer_menu_contact_phone',\n        "+a)
if "'customer_menu_contact_instagram' =>" not in s:
    a="'customer_menu_show_footer' => ['nullable', 'boolean'],"
    s=once(s,a,"'customer_menu_contact_instagram' => ['nullable', 'string', 'max:100', 'regex:'.\\App\\Support\\TishMenuContact::INSTAGRAM_PATTERN],\n            'customer_menu_contact_whatsapp' => ['nullable', 'string', 'max:16', 'regex:'.\\App\\Support\\TishMenuContact::PHONE_PATTERN],\n            'customer_menu_contact_phone' => ['nullable', 'string', 'max:16', 'regex:'.\\App\\Support\\TishMenuContact::PHONE_PATTERN],\n            "+a)
if "'customer_menu_contact_instagram.regex'" not in s:
    a="'regex' =>\n                'يجب أن تكون قيمة اللون بصيغة HEX مثل #0A2948.',"
    s=once(s,a,"'customer_menu_contact_instagram.regex' => 'أدخل اسم حساب إنستغرام أو رابط الحساب الصحيح.',\n            'customer_menu_contact_whatsapp.regex' => 'أدخل رقم واتساب دولياً دون مسافات أو صفر محلي.',\n            'customer_menu_contact_phone.regex' => 'أدخل رقم الاتصال دولياً دون مسافات أو صفر محلي.',\n            "+a)
new[ctrl]=s
if include not in old[home]:
    # Insert immediately after the home greeting (preserve live layout).
    pat=r'(?m)^([ \t]*<div class="reference-home-copy"[^\n]*</div>[ \t]*)$'
    matches=list(re.finditer(pat,old[home]))
    if len(matches)!=1:sys.exit('Live home greeting compatibility guard; no changes')
    m=matches[0]
    new[home]=old[home][:m.end()]+'\n  '+include+old[home][m.end():]
if include not in old[top]:
    a="@include('customer-menu.partials.unified-header', ['backUrl' => $backUrl])"
    new[top]=once(old[top],a,a+"\n @if(request()->routeIs('customer-menu.products', 'customer-menu.product.show'))\n  "+include+"\n @endif")
new[partial]="{{-- TISH-CONTACT-V1: only explicitly configured public contacts --}}\n@php\n    $tcEnglish = \\App\\Support\\CustomerMenuLanguage::isEnglish();\n    $tcInstagram = \\App\\Support\\TishMenuContact::instagram(\\App\\Models\\SystemSetting::get('customer_menu_contact_instagram'));\n    $tcWhatsapp = \\App\\Support\\TishMenuContact::phone(\\App\\Models\\SystemSetting::get('customer_menu_contact_whatsapp'));\n    $tcPhone = \\App\\Support\\TishMenuContact::phone(\\App\\Models\\SystemSetting::get('customer_menu_contact_phone'));\n@endphp\n@if($tcInstagram || $tcWhatsapp || $tcPhone)\n<style>\nbody.tish-paper .tish-contact-v1{box-sizing:border-box;display:flex;align-items:center;justify-content:space-between;gap:8px 14px;flex-wrap:wrap;margin:10px 0 14px;padding:9px 12px;color:#482b20;background:#f5e8d0;border:1px solid #d7bd94;border-radius:12px;box-shadow:0 2px 6px #69451c12;isolation:isolate}\nbody.tish-paper .tish-contact-v1 .tc-copy{display:flex;flex-direction:column;gap:0;min-width:0}\nbody.tish-paper .tish-contact-v1 .tc-copy strong{font-size:.92rem;line-height:1.45;font-weight:800;color:#86150f}\nbody.tish-paper .tish-contact-v1 .tc-copy small{font-size:.72rem;color:#705b45;line-height:1.45}\nbody.tish-paper .tish-contact-v1 .tc-links{display:flex;align-items:center;gap:6px;flex-wrap:wrap}\nbody.tish-paper .tish-contact-v1 .tc-link{box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:44px;padding:6px 10px;border:1px solid #d5b78c;border-radius:9px;color:#86150f;background:#fff5e4;text-decoration:none;font:inherit;font-size:.76rem;font-weight:750;line-height:1.25;white-space:nowrap}\nbody.tish-paper .tish-contact-v1 .tc-link svg{width:19px;height:19px;flex:none;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}\nbody.tish-paper .tish-contact-v1 .tc-link:focus-visible{outline:2px solid #86150f;outline-offset:2px}\n@media(hover:hover){body.tish-paper .tish-contact-v1 .tc-link:hover{background:#86150f;color:#fff8e8;border-color:#86150f}}\n@media(max-width:430px){body.tish-paper .tish-contact-v1{gap:6px;padding:8px;margin:7px 0 10px}body.tish-paper .tish-contact-v1 .tc-copy small{display:none}body.tish-paper .tish-contact-v1 .tc-link{padding:6px 8px;min-width:44px}body.tish-paper .tish-contact-v1 .tc-links{gap:4px}body.tish-paper .tish-contact-v1 .tc-copy strong{font-size:.8rem}body.tish-paper .tish-contact-v1 .tc-link span{font-size:.7rem}}\n@media(max-width:350px){body.tish-paper .tish-contact-v1 .tc-links{width:100%}body.tish-paper .tish-contact-v1 .tc-link{flex:1 1 auto}}\n</style>\n<aside class=\"tish-contact-v1\" aria-label=\"{{ $tcEnglish ? 'Contact TISH' : 'تواصل مع تيش' }}\">\n <div class=\"tc-copy\"><strong>{{ $tcEnglish ? 'Get in touch' : 'تواصل معنا' }}</strong><small>{{ $tcEnglish ? 'Questions? We are here for you.' : 'استفسار أو ملاحظة؟ احكِ معنا' }}</small></div>\n <div class=\"tc-links\">\n @if($tcInstagram)\n  <a class=\"tc-link\" href=\"https://www.instagram.com/{{ $tcInstagram }}/\" target=\"_blank\" rel=\"noopener noreferrer\" aria-label=\"{{ $tcEnglish ? 'TISH Instagram (new tab)' : 'إنستغرام تيش (نافذة جديدة)' }}\">\n   <svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><rect x=\"3\" y=\"3\" width=\"18\" height=\"18\" rx=\"5\"/><circle cx=\"12\" cy=\"12\" r=\"4\"/><path d=\"M17.5 6.5h.01\" stroke-width=\"3\"/></svg><span>{{ $tcEnglish?'Instagram':'إنستغرام' }}</span>\n  </a>\n @endif\n @if($tcWhatsapp)\n  <a class=\"tc-link\" href=\"https://wa.me/{{ ltrim($tcWhatsapp,'+') }}\" target=\"_blank\" rel=\"noopener noreferrer\" aria-label=\"{{ $tcEnglish ? 'Chat on WhatsApp (new tab)' : 'راسلنا على واتساب (نافذة جديدة)' }}\">\n   <svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><path d=\"M20.5 11.5a8.5 8.5 0 0 1-12.9 7.3L3 20l1.2-4.5a8.5 8.5 0 1 1 16.3-4Z\"/><path d=\"m9 7.7-1 .7c-.7.5.1 3.1 2.2 5.1s4.5 2.9 5.1 2.2l.7-1-2.6-1.5-1 1c-1.4-.6-2.4-1.6-3-3l1-1Z\"/></svg><span>{{ $tcEnglish?'WhatsApp':'واتساب' }}</span>\n  </a>\n @endif\n @if($tcPhone)\n  <a class=\"tc-link\" href=\"tel:{{ $tcPhone }}\" aria-label=\"{{ $tcEnglish ? 'Call TISH' : 'اتصل بتيش' }}\">\n   <svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><path d=\"M7 3H4.5A1.5 1.5 0 0 0 3 4.6C3.8 13 11 20.2 19.4 21a1.5 1.5 0 0 0 1.6-1.5V17l-5-2-1.5 2a15 15 0 0 1-7.5-7.5L9 8Z\"/></svg><span>{{ $tcEnglish?'Call':'اتصال' }}</span>\n  </a>\n @endif\n </div>\n</aside>\n@endif\n"
new[support]="<?php\nnamespace App\\Support;\n\nfinal class TishMenuContact\n{\n    public const INSTAGRAM_PATTERN = '~\\A(?:@|https://(?:www\\.)?instagram\\.com/)?([A-Za-z0-9_][A-Za-z0-9_.]{0,29})/?\\z~iD';\n    public const PHONE_PATTERN = '~\\A\\+?[1-9][0-9]{7,14}\\z~D';\n\n    public static function instagram(mixed $value): ?string\n    {\n        if (!is_string($value) || !preg_match(self::INSTAGRAM_PATTERN, trim($value), $m)) return null;\n        return $m[1];\n    }\n\n    public static function phone(mixed $value): ?string\n    {\n        if (!is_string($value) || !preg_match(self::PHONE_PATTERN, trim($value))) return null;\n        return '+'.ltrim(trim($value), '+');\n    }\n}\n"
for p in [partial,support]:
    if old[p] is not None and old[p]!=new[p]:sys.exit('Existing custom file collision: '+str(p))
backup=Path('/root/tish-menu-backups')/('contact-v1-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
backup.mkdir(parents=True)
for p in files:
    if p.exists():
        q=backup/p;q.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,q)
try:
    for p in files:
        if old[p]!=new[p]:
            p.parent.mkdir(parents=True,exist_ok=True);p.write_text(new[p])
            if old[p] is None: p.chmod(0o644)
    for p in [ctrl,support]:subprocess.run(['php','-l',str(p)],check=True)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    for p in [home,top,partial]:
        compiled=[c for c in Path('storage/framework/views').glob('*.php') if str(p.resolve()) in c.read_text(errors='ignore')]
        if not compiled:raise RuntimeError('Compiled view missing: '+str(p))
        for c in compiled:subprocess.run(['php','-l',str(c)],check=True)
    subprocess.run(['sudo','-u','user','php','-r',"require getcwd().'/vendor/autoload.php';\n$app=require getcwd().'/bootstrap/app.php';\n$app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();\nuse App\\Models\\SystemSetting as S;\nuse App\\Support\\TishMenuContact as C;\nif(C::instagram('@tish.example')!=='tish.example'||C::instagram('https://www.instagram.com/tish.example/')!=='tish.example'||C::instagram('https://instagram.com.evil.invalid/x')!==null||C::phone('+970599123456')!=='+970599123456'||C::phone('0599123456')!==null||C::phone('javascript:alert(1)')!==null)throw new RuntimeException('Contact normalization smoke test failed');\n$rows=[\n'customer_menu_contact_instagram'=>['إنستغرام المطعم','اسم الحساب مثل @yourname أو رابط https://www.instagram.com/yourname/؛ اتركه فارغاً للإخفاء.'],\n'customer_menu_contact_whatsapp'=>['رقم واتساب للتواصل','رقم دولي مع رمز الدولة دون مسافات أو صفر محلي، مثال +9705XXXXXXXX؛ اتركه فارغاً للإخفاء.'],\n'customer_menu_contact_phone'=>['رقم الاتصال بالزبائن','رقم دولي مع رمز الدولة، دون مسافات؛ اتركه فارغاً للإخفاء.']\n];\n\\Illuminate\\Support\\Facades\\DB::transaction(function()use($rows){\n foreach($rows as $key=>[$label,$desc]){\n  S::firstOrCreate(['key'=>$key],['value'=>'','type'=>'string','group'=>'customer_menu','label'=>$label,'description'=>$desc]);\n  \\Illuminate\\Support\\Facades\\Cache::forget('setting:'.$key);\n }\n});\necho 'PASS: contact URL validation; three editable settings initialized (existing values preserved)'.PHP_EOL;\n"],check=True)
except Exception:
    for p in files:
        if old[p] is None:p.unlink(missing_ok=True)
        else:shutil.copy2(backup/p,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
print('SUCCESS: TISH CUSTOMER MENU CONTACT V1')
print('BACKUP: '+str(backup))
print('SETTINGS: QR menu settings; Instagram, WhatsApp and call. Empty values hide links. No cart or checkout changes.')
