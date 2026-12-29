{{-- A picture of the customer's invoice: copy it, or open the customer's WhatsApp chat to paste it there.
     The picture is drawn here, in the browser, from the same page that is printed. --}}
<style>
.tish-share{position:fixed;inset-inline-end:16px;bottom:16px;z-index:2147483000;width:min(340px,calc(100vw - 32px));padding:14px;background:#fff;color:var(--rb-text,#231418);border:1px solid var(--rb-border,#e3d3d8);border-radius:14px;box-shadow:0 12px 34px rgba(40,10,20,.24)}
.tish-share[hidden]{display:none}
.tish-share header{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px}
.tish-share header strong{display:block;font-size:14px}
.tish-share header small{display:block;margin-top:2px;font-size:12px;overflow-wrap:anywhere}
.tish-share-close{flex:none;width:40px;height:40px;border:0;background:none;color:inherit;font-size:22px;cursor:pointer}
.tish-share-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.tish-share-actions button{min-height:46px;padding:6px 10px;border:1px solid var(--rb-border,#e3d3d8);border-radius:10px;background:var(--rb-soft,#faf3f5);color:var(--rb-orange,#98143c);font:inherit;font-size:13px;font-weight:800;cursor:pointer}
.tish-share-actions .is-whatsapp{background:#137a43;border-color:#137a43;color:#fff}
.tish-share-actions button:disabled{opacity:.6;cursor:progress}
.tish-share label{display:block;margin-bottom:10px;font-size:12px;font-weight:700}
.tish-share input{width:100%;min-height:42px;margin-top:4px;padding:6px 10px;border:1px solid var(--rb-border,#cdb9bf);border-radius:9px;font:inherit;font-size:16px;text-align:left}
.tish-share-note{margin:9px 0 0;font-size:12px;line-height:1.6}
.tish-share-note:empty{display:none}
.tish-share-note a{color:#137a43;font-weight:800}
</style>
<section class="tish-share" id="tishInvoiceShare" aria-label="صورة الفاتورة" hidden>
    <header>
        <div><strong>صورة الفاتورة <bdi id="tishShareNumber"></bdi></strong><small id="tishShareCustomer"></small></div>
        <button type="button" class="tish-share-close" id="tishShareClose" aria-label="إغلاق">×</button>
    </header>
    <label id="tishSharePhoneField">رقم واتساب الزبون
        <input id="tishSharePhone" type="tel" inputmode="tel" dir="ltr" maxlength="20" autocomplete="off" placeholder="05">
    </label>
    <div class="tish-share-actions">
        <button type="button" id="tishShareCopy">نسخ الصورة</button>
        <button type="button" class="is-whatsapp" id="tishShareWhatsapp">واتساب الزبون</button>
    </div>
    <p class="tish-share-note" id="tishShareNote" role="status"></p>
</section>
<script>
(() => {
    'use strict';
    const $ = id => document.getElementById(id);
    const box = $('tishInvoiceShare'), note = $('tishShareNote'), phone = $('tishSharePhone');
    const memory = 'tish-invoice-share', KEEP = 60 * 1000;
    const files = new Map();
    let current = null, hideTimer = 0;

    function invoiceUrl(value) {
        try {
            const url = new URL(value, location.href);
            const match = url.pathname.match(/^\/restaurant\/pos\/orders\/(\d+)\/invoice-print\/?$/);
            if (url.origin !== location.origin || !match) return null;
            return location.origin + url.pathname.replace(/\/$/, '') + '?format=thermal&width=80&preview=1';
        } catch (_) { return null; }
    }

    const asData = async url => {
        if (!files.has(url)) files.set(url, (async () => {
            const response = await fetch(url, {credentials: 'same-origin'});
            if (!response.ok) throw new Error('file ' + response.status);
            const blob = await response.blob();
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = reject;
                reader.readAsDataURL(blob);
            });
        })());
        try { return await files.get(url); } catch (error) { files.delete(url); throw error; }
    };

    /** The invoice in a hidden page whose scripts never run, so opening it cannot print. */
    async function openInvoice(url) {
        const response = await fetch(url, {credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'text/html'}});
        const html = response.ok ? await response.text() : '';
        const frame = document.createElement('iframe');
        frame.setAttribute('sandbox', 'allow-same-origin');
        frame.setAttribute('aria-hidden', 'true');
        frame.tabIndex = -1;
        frame.style.cssText = 'position:fixed;left:-10000px;top:0;width:420px;height:1000px;border:0;pointer-events:none';
        const loaded = new Promise(resolve => frame.addEventListener('load', resolve, {once: true}));
        frame.srcdoc = html;
        document.body.append(frame);
        await loaded;
        const receipt = frame.contentDocument.querySelector('.receipt.customer-copy');
        if (!receipt) { frame.remove(); throw new Error('invoice ' + response.status); }
        return {frame, receipt};
    }

    async function draw(job) {
        const {frame, receipt} = await openInvoice(job.url);
        try {
            const page = frame.contentDocument;
            await Promise.race([
                Promise.allSettled([page.fonts.ready, ...[...page.images].map(image => image.decode())]),
                new Promise(resolve => setTimeout(resolve, 4000)),
            ]);
            read(job, receipt);
            receipt.style.margin = '0';
            const size = receipt.getBoundingClientRect(), edge = 12, scale = 3;
            const width = Math.ceil(size.width) + edge * 2, height = Math.ceil(size.height) + edge * 2;

            const copy = receipt.cloneNode(true);
            copy.style.width = size.width + 'px';
            copy.style.maxWidth = 'none';
            for (const image of copy.querySelectorAll('img')) {
                // A logo kept on another site cannot always be read: the invoice is still sent without it.
                try { image.src = await asData(image.src); } catch (_) { image.remove(); }
            }
            let css = [...page.querySelectorAll('style')].map(style => style.textContent).join('\n');
            for (const [whole, file] of new Map([...css.matchAll(/url\(\s*['"]?((?:https?:)?\/[^'")]+)['"]?\s*\)/g)].map(found => [found[0], found[1]]))) {
                css = css.split(whole).join(`url("${await asData(new URL(file, location.href).href)}")`);
            }

            const drawing = document.implementation.createHTMLDocument('');
            drawing.documentElement.dir = 'rtl';
            drawing.body.dataset.mode = 'all';
            const style = drawing.createElement('style');
            style.textContent = css + `\nbody{margin:0!important;padding:${edge}px!important;background:#fff!important}`;
            drawing.body.append(style, copy);
            drawing.body.setAttribute('dir', 'rtl');
            const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><foreignObject width="100%" height="100%">`
                + new XMLSerializer().serializeToString(drawing.body) + '</foreignObject></svg>';

            const picture = new Image();
            picture.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
            await picture.decode();
            const canvas = document.createElement('canvas');
            canvas.width = width * scale;
            canvas.height = height * scale;
            const pen = canvas.getContext('2d');
            pen.fillStyle = '#fff';
            pen.fillRect(0, 0, canvas.width, canvas.height);
            pen.drawImage(picture, 0, 0, canvas.width, canvas.height);
            return await new Promise((resolve, reject) => canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error('empty picture')), 'image/png'));
        } finally {
            frame.remove();
        }
    }

    function read(job, receipt) {
        if (job.known) return;
        job.known = true;
        Object.assign(job, {number: receipt.dataset.number || '', customer: receipt.dataset.customer || '', phone: receipt.dataset.phone || ''});
        if (job === current) paint();
    }

    /** The picture is drawn once for each time the card opens; a failed try may be repeated. */
    function picture(job) {
        job.picture ??= draw(job).catch(error => { job.picture = null; throw error; });
        return job.picture;
    }

    function paint() {
        $('tishShareNumber').textContent = current.number || '';
        $('tishShareCustomer').textContent = current.customer || '';
        if (document.activeElement !== phone) phone.value = current.phone || '';
    }

    function close() {
        box.hidden = true;
        current = null;
        clearTimeout(hideTimer);
        try { sessionStorage.removeItem(memory); } catch (_) {}
    }

    function open(value, since = Date.now()) {
        const url = invoiceUrl(value);
        if (!url || Date.now() - since > KEEP) return false;
        // Two copies on paper are still one invoice.
        if (current?.url === url && since - current.since < 5000) return true;
        current = {url, since, number: '', customer: '', phone: ''};
        phone.value = '';
        paint();
        note.textContent = '';
        box.hidden = false;
        try { sessionStorage.setItem(memory, JSON.stringify({url, since})); } catch (_) {}
        clearTimeout(hideTimer);
        hideTimer = setTimeout(close, KEEP - (Date.now() - since));
        // Ready before the cashier asks, but after the printer got its page.
        const job = current;
        setTimeout(() => { if (job === current) picture(job).catch(() => {}); }, 2500);
        return true;
    }

    /** 0599… and 0569… become 970…; a number that already names its country stays. */
    function international(value) {
        let digits = value.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/\D/g, '');
        if (digits.startsWith('00')) digits = digits.slice(2);
        else if (/^0?5\d{8}$/.test(digits)) digits = '970' + digits.replace(/^0/, '');
        return /^[1-9]\d{9,14}$/.test(digits) ? digits : '';
    }

    function save(blob, job) {
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `invoice-${job.number || 'tish'}.png`;
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 30000);
    }

    /** True when the picture is on the clipboard, false when it was saved as a file instead. */
    async function copy(job) {
        const ready = picture(job);
        if (window.ClipboardItem && navigator.clipboard?.write) {
            try {
                await navigator.clipboard.write([new ClipboardItem({'image/png': ready})]);
                return true;
            } catch (_) { /* Not allowed here: the file below. */ }
        }
        save(await ready, job);
        return false;
    }

    async function run(action) {
        const job = current;
        if (!job) return;
        const buttons = box.querySelectorAll('.tish-share-actions button');
        buttons.forEach(button => { button.disabled = true; });
        note.textContent = 'نجهّز الصورة…';
        try { note.replaceChildren(await action(job)); }
        catch (error) {
            console.warn('Invoice picture:', error);
            note.textContent = 'تعذر تجهيز صورة الفاتورة. تأكد من الاتصال وجرّب مرة ثانية.';
        } finally {
            buttons.forEach(button => { button.disabled = false; });
        }
    }

    $('tishShareCopy').addEventListener('click', () => run(async job => await copy(job)
        ? 'تم نسخ الصورة. الصقها في أي محادثة.' : 'المتصفح لا يسمح بالنسخ، فحفظنا الصورة في التنزيلات.'));

    $('tishShareWhatsapp').addEventListener('click', () => {
        const number = international(phone.value);
        if (!number) {
            note.textContent = 'اكتب رقم جوال الزبون أولًا.';
            phone.focus();
            return;
        }
        run(async job => {
            const copied = await copy(job);
            const chat = 'https://wa.me/' + number;
            const how = copied ? 'الصورة منسوخة: الصقها في المحادثة (Ctrl+V) ثم أرسلها.' : 'الصورة في التنزيلات: أرفقها في المحادثة.';
            // Without "noopener" in the call a blocked window can be told apart from an opened one.
            const opened = window.open(chat, 'tish-whatsapp');
            if (opened) { try { opened.opener = null; } catch (_) {} return how; }
            const link = document.createElement('a');
            Object.assign(link, {href: chat, target: '_blank', rel: 'noopener', textContent: 'افتح المحادثة'});
            const text = document.createElement('span');
            text.append(how + ' ', link);
            return text;
        });
    });

    phone.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        $('tishShareWhatsapp').click();
    });
    $('tishShareClose').addEventListener('click', close);
    // In use: it stays until the cashier closes it or the next invoice comes out.
    for (const type of ['pointerdown', 'focusin']) box.addEventListener(type, () => clearTimeout(hideTimer));

    // Called when an invoice goes to the printer. Printing never depends on it.
    window.tishOfferInvoicePicture = url => { try { open(url); } catch (error) { console.warn('Invoice picture:', error); } };
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-invoice-share]');
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();
        open(button.dataset.invoiceShare);
        $('tishShareCopy').focus();
    }, true);

    // Some sales load the page again: the card comes back for its invoice.
    try {
        const last = JSON.parse(sessionStorage.getItem(memory) || 'null');
        if (last) open(last.url, Number(last.since));
    } catch (_) {}
})();
</script>
