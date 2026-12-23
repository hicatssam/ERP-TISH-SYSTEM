
/* TISH PREMIUM PAPER INVOICE V28.6 */

(function () {
    'use strict';

    const W = 900;

    const RED = '#a42117';
    const INK = '#30251c';
    const SOFT = '#705b46';
    const GREEN = '#246b36';

    const FONT = 'TishReceipt, Cairo, Arial, sans-serif';

    const ROOT = '/assets/tish-paper/';

    function loadImage(src) {

        return new Promise(resolve => {

            if (!src) return resolve(null);

            const image = new Image();

            let finished = false;

            const done = value => {
                if (finished) return;
                finished = true;
                clearTimeout(timer);
                resolve(value);
            };

            const timer = setTimeout(
                () => done(null), 5000
            );

            image.onload = () => done(image);
            image.onerror = () => done(null);

            // Use original same-origin artwork only.
            try {
                const url = new URL(src,location.href);

                if (url.origin !== location.origin) {
                    return done(null);
                }

                image.src = url.href;

            } catch (_) {
                done(null);
            }
        });
    }

    let fontPromise = null;

    function loadFonts() {

        if (fontPromise) return fontPromise;

        fontPromise = (async function () {

            if (!window.FontFace || !document.fonts) {
                return;
            }

            const fonts = [

                new FontFace(
                    'TishReceipt',
                    'url(/assets/fonts/Cairo-Regular.ttf)',
                    {weight:'400'}
                ),

                new FontFace(
                    'TishReceipt',
                    'url(/assets/fonts/Cairo-Bold.ttf)',
                    {weight:'700'}
                )
            ];

            await Promise.all(fonts.map(async face => {
                try {
                    await face.load();
                    document.fonts.add(face);
                } catch (_) {}
            }));

        })();

        return fontPromise;
    }

    function font(ctx,size,weight) {
        ctx.font = `${weight} ${size}px ${FONT}`;
    }

    function text(
        ctx,value,x,y,size=28,
        weight=700,color=INK,
        align='right',direction='rtl'
    ) {

        ctx.save();

        font(ctx,size,weight);

        ctx.fillStyle = color;
        ctx.textAlign = align;
        ctx.textBaseline = 'top';
        ctx.direction = direction;

        ctx.fillText(
            String(value ?? ''),
            x,y
        );

        ctx.restore();
    }

    // Wrap long product and customer names.
    // Canvas shapes Arabic text natively.

    function wrap(
        ctx,value,maxWidth,
        size=29,weight=700
    ) {

        ctx.save();
        font(ctx,size,weight);

        const result = [];

        for (const paragraph of String(
            value ?? ''
        ).split(/\r?\n/)) {

            let line = '';

            for (const word of paragraph.trim().split(/\s+/)) {

                const candidate =
                    line ? line + ' ' + word : word;

                if (
                    ctx.measureText(candidate).width <= maxWidth
                ) {

                    line = candidate;
                    continue;
                }

                if (line) {
                    result.push(line);
                    line = '';
                }

                if (
                    ctx.measureText(word).width <= maxWidth
                ) {

                    line = word;
                    continue;
                }

                // Break exceptionally long unspaced text.

                const units = typeof Intl.Segmenter === 'function'

                    ? Array.from(
                        new Intl.Segmenter(undefined,{
                            granularity:'grapheme'
                        }).segment(word),
                        part => part.segment
                    )

                    : Array.from(word);

                for (const unit of units) {

                    if (
                        line
                        && ctx.measureText(line + unit).width > maxWidth
                    ) {

                        result.push(line);
                        line = '';
                    }

                    line += unit;
                }
            }

            result.push(line);
        }

        ctx.restore();

        return result.length ? result : [''];
    }

    function block(
        ctx,lines,x,y,size,lineHeight,
        weight=700,color=INK,
        align='right',direction='rtl'
    ) {

        lines.forEach((line,i) => {

            text(
                ctx,line,x,y+i*lineHeight,
                size,weight,color,
                align,direction
            );
        });
    }

    function rule(ctx,y,color='#c4af93') {

        ctx.save();
        ctx.strokeStyle = color;
        ctx.lineWidth = 1.5;

        ctx.beginPath();
        ctx.moveTo(62,y);
        ctx.lineTo(W-62,y);
        ctx.stroke();

        ctx.restore();
    }

    function tornPath(ctx,x,y,w,h,depth=5) {

        ctx.beginPath();
        ctx.moveTo(x,y);

        const step = 16;

        for (let i=step;i<w;i+=step) {
            const d =
                Math.sin(i*.91)*depth*.45
                + Math.sin(i*.27)*depth*.55;
            ctx.lineTo(x+i,y+d);
        }

        ctx.lineTo(x+w,y);

        for (let i=step;i<h;i+=step) {
            ctx.lineTo(
                x+w+Math.sin(i*.29)*depth*.6,
                y+i
            );
        }

        ctx.lineTo(x+w,y+h);

        for (let i=w-step;i>0;i-=step) {
            ctx.lineTo(
                x+i,
                y+h+Math.sin(i*.42)*depth
            );
        }

        ctx.lineTo(x,y+h);

        for (let i=h-step;i>0;i-=step) {
            ctx.lineTo(
                x+Math.sin(i*.38)*depth*.6,
                y+i
            );
        }

        ctx.closePath();
    }

    function texture(ctx,image,x,y,w,h,tile=430) {

        if (!image) return;

        const th = tile
            * image.naturalHeight
            / image.naturalWidth;

        if (!th || !Number.isFinite(th)) return;

        ctx.save();

        ctx.beginPath();
        ctx.rect(x,y,w,h);
        ctx.clip();

        for (let yy=y;yy<y+h;yy+=th) {
            for (let xx=x;xx<x+w;xx+=tile) {
                ctx.drawImage(
                    image,xx,yy,tile,th
                );
            }
        }

        ctx.restore();
    }

    function paper(
        ctx,image,x,y,w,h,
        tint=null,shadow=true
    ) {

        ctx.save();

        tornPath(ctx,x,y,w,h,5);

        if (shadow) {
            ctx.shadowColor = '#67432645';
            ctx.shadowBlur = 9;
            ctx.shadowOffsetY = 5;
        }

        ctx.fillStyle = '#f3e4c9';
        ctx.fill();

        ctx.shadowColor = 'transparent';
        ctx.clip();

        texture(ctx,image,x-5,y-5,w+10,h+10);

        if (tint) {
            ctx.fillStyle = tint;
            ctx.fillRect(x-5,y-5,w+10,h+10);
        }

        ctx.restore();
    }

    function contain(ctx,image,x,y,w,h) {

        if (!image) return;

        const scale = Math.min(
            w/image.naturalWidth,
            h/image.naturalHeight
        );

        const iw = image.naturalWidth*scale;
        const ih = image.naturalHeight*scale;

        ctx.drawImage(
            image,
            x+(w-iw)/2,
            y+(h-ih)/2,
            iw,ih
        );
    }

    function nonzero(value) {

        const number = Number(
            String(value ?? '0').replace(/,/g,'')
        );

        return Number.isFinite(number)
            && number !== 0;
    }

    async function create(receipt,assets={}) {

        if (!receipt || !Array.isArray(receipt.items)) {
            throw new Error('Invalid invoice data');
        }

        await loadFonts();

        const [
            background,
            logo,
            redTop,
            halftone
        ] = await Promise.all([

            loadImage(
                assets.background
                || ROOT+'paper/background.webp'
            ),

            loadImage(
                assets.logoDisc
                || assets.logoFallback
                || ROOT+'brand/logo-disc.webp'
            ),

            loadImage(
                assets.redTop
                || ROOT+'decor/red-torn-top.svg'
            ),

            loadImage(
                assets.halftone
                || ROOT+'decor/halftone.svg'
            )
        ]);

        const en = receipt.english === true;
        const tr = (ar,english) => en ? english : ar;

        const direction = en ? 'ltr' : 'rtl';

        const lead = en ? 66 : W-66;
        const trail = en ? W-66 : 66;

        const leadAlign = en ? 'left' : 'right';
        const trailAlign = en ? 'right' : 'left';

        const money = value =>
            `${receipt.currency || '₪'} ${value ?? '0.00'}`;

        const probe = document
            .createElement('canvas')
            .getContext('2d');

        if (!probe) {
            throw new Error('Canvas unavailable');
        }

        // ==================================
        // Calculate layout before rendering.
        // ==================================

        const brandLines = wrap(
            probe,receipt.brand || 'TISH',
            580,38
        );

        const branchLines = wrap(
            probe,receipt.branch,
            580,25
        );

        const brandHeight = Math.max(
            136,
            brandLines.length*52
            + branchLines.length*36+8
        );

        const invoiceNumber = wrap(
            probe,receipt.number,
            730,36
        );

        const dateLines = wrap(
            probe,receipt.date || '—',
            720,24,400
        );

        const customerRows = [

            [
                tr('اسم العميل','Customer'),
                receipt.customer_name || '—',
                direction
            ],

            [
                tr('رقم الموبايل','Mobile number'),
                receipt.customer_phone || '—',
                'ltr'
            ],

            [
                tr('رقم الطلب','Order number'),
                receipt.order_number || '—',
                'ltr'
            ]
        ].map(([label,value,dir]) => {

            const lines = wrap(
                probe,value,430,25
            );

            return {
                label,lines,dir,
                height:Math.max(45,lines.length*36+8)
            };
        });

        const items = receipt.items.map(item => {

            const names = wrap(
                probe,item.name,410,29
            );

            const qty = String(
                item.quantity ?? '0'
            ).replace(/(\.\d*?[1-9])0+$|\.0+$/,'$1');

            return {
                names,
                qty,
                total:money(item.total),
                height:Math.max(78,names.length*41+27)
            };
        });

        const totals = [

            [
                tr('المجموع الفرعي','Subtotal'),
                money(receipt.subtotal)
            ]
        ];

        if (nonzero(receipt.discount)) {

            totals.push([
                tr('الخصم','Discount'),
                money(receipt.discount)
            ]);
        }

        if (nonzero(receipt.tax)) {

            totals.push([
                tr('الضريبة','Tax'),
                money(receipt.tax)
            ]);
        }

        if (nonzero(receipt.refund_amount)) {

            totals.push(

                [
                    tr('التحصيل قبل الاسترداد','Collected'),
                    money(receipt.refund_collected)
                ],

                [
                    tr('المبلغ المسترد','Refunded'),
                    '−'+money(receipt.refund_amount)
                ],

                [
                    tr('صافي المدفوع','Net paid'),
                    money(receipt.refund_net)
                ]
            );
        }

        const methodLines = wrap(
            probe,
            receipt.payment_method || '—',
            430,26
        );

        const paymentStates = {

            paid:[
                'مدفوع','Paid',GREEN
            ],

            payment_pending:[
                'في انتظار الدفع','Payment pending',SOFT
            ],

            partially_paid:[
                'مدفوع جزئيًا','Partially paid',SOFT
            ],

            pending_payment_verification:[
                'بانتظار التحقق','Under review',SOFT
            ],

            partially_refunded:[
                'مسترد جزئيًا','Partially refunded','#755580'
            ],

            refunded:[
                'مسترد بالكامل','Fully refunded','#755580'
            ]
        };

        const state =
            paymentStates[receipt.payment_status]

            || [
                'الحالة غير متاحة',
                'Status unavailable',
                SOFT
            ];

        const statusLines = wrap(
            probe,state[en?1:0],430,27
        );

        const statusHeight = Math.max(
            54,statusLines.length*39+10
        );

        const methodHeight = Math.max(
            49,methodLines.length*38+10
        );

        const height = Math.ceil(

            76 + brandHeight + 35

            + 80 + invoiceNumber.length*48
            + dateLines.length*35 + 35

            + customerRows.reduce(
                (sum,row)=>sum+row.height,0
            ) + 36

            + 64

            + Math.max(
                78,
                items.reduce(
                    (sum,item)=>sum+item.height,0
                )
            )

            + 30 + totals.length*48

            + methodHeight + statusHeight

            + (receipt.active === false ? 58 : 0)

            + 38 + 106 + 124
        );

        // High-resolution export with conservative
        // limits for mobile Canvas memory.

        const scale = Math.min(
            2,
            4096/height,
            4096/W,
            Math.sqrt(12000000/(W*height))
        );

        const canvas =
            document.createElement('canvas');

        canvas.width = Math.ceil(W*scale);
        canvas.height = Math.ceil(height*scale);

        const ctx = canvas.getContext('2d');

        if (!ctx) {
            throw new Error('Canvas allocation failed');
        }

        ctx.scale(scale,scale);

        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';

        // ==================================
        // Original paper background.
        // ==================================

        ctx.fillStyle = '#e5d2b4';

        ctx.fillRect(0,0,W,height);

        paper(
            ctx,background,
            23,23,W-46,height-46,
            '#fff6e418'
        );

        if (redTop) {

            ctx.drawImage(
                redTop,0,0,W,43
            );

        } else {

            ctx.fillStyle = RED;
            ctx.fillRect(0,0,W,29);
        }

        if (halftone) {

            ctx.save();
            ctx.globalAlpha = .6;

            contain(
                ctx,halftone,
                en ? W-160 : 30,
                60,125,125
            );

            ctx.restore();
        }

        // ==================================
        // Brand header.
        // ==================================

        let y = 76;

        const logoX = en ? 64 : W-196;

        contain(ctx,logo,logoX,y,132,132);

        const brandX = en ? 214 : W-214;

        block(
            ctx,brandLines,
            brandX,y+5,
            38,52,700,RED,
            leadAlign,direction
        );

        block(
            ctx,branchLines,
            brandX,y+10+brandLines.length*52,
            25,36,700,SOFT,
            leadAlign,direction
        );

        y += brandHeight+35;

        // Invoice identity on separate paper.

        const headingHeight =
            80+invoiceNumber.length*48;

        paper(
            ctx,background,
            62,y,W-124,headingHeight,
            '#fff8e858'
        );

        text(
            ctx,tr('فاتورة رقم','INVOICE NO.'),
            W/2,y+12,28,700,
            RED,'center',direction
        );

        block(
            ctx,invoiceNumber,
            W/2,y+51,
            36,48,700,INK,
            'center','ltr'
        );

        y += headingHeight+8;

        block(
            ctx,dateLines,
            W/2,y,
            24,35,400,SOFT,
            'center','ltr'
        );

        y += dateLines.length*35+27;

        rule(ctx,y-10);

        // ==================================
        // Customer information.
        // ==================================

        for (const row of customerRows) {

            text(
                ctx,row.label,
                lead,y,
                25,700,SOFT,
                leadAlign,direction
            );

            block(
                ctx,row.lines,
                trail,y,
                25,36,700,INK,
                trailAlign,row.dir
            );

            y += row.height;
        }

        y += 36;

        // ==================================
        // Correct item / qty / total columns.
        // ==================================

        const nameX = lead;

        const qtyX = en ? 530 : W-530;

        const amountX = trail;

        paper(
            ctx,background,
            50,y,W-100,54,
            '#b5946844',false
        );

        text(
            ctx,tr('الصنف','Item'),
            nameX,y+9,
            27,700,RED,
            leadAlign,direction
        );

        text(
            ctx,tr('الكمية','Qty'),
            qtyX,y+9,
            25,700,RED,
            'center',direction
        );

        text(
            ctx,tr('الإجمالي','Total'),
            amountX,y+9,
            27,700,RED,
            trailAlign,direction
        );

        y += 64;

        for (const item of items) {

            const middle = y+(item.height-37)/2;

            block(
                ctx,item.names,
                nameX,y+9,
                29,41,700,INK,
                leadAlign,direction
            );

            text(
                ctx,item.qty,
                qtyX,middle,
                27,700,INK,
                'center','ltr'
            );

            // Fit large monetary values within their column.

            let amountSize = 30;

            font(ctx,amountSize,700);

            while (
                ctx.measureText(item.total).width > 180
                && amountSize > 19
            ) {
                amountSize--;
                font(ctx,amountSize,700);
            }

            text(
                ctx,item.total,
                amountX,middle,
                amountSize,700,RED,
                trailAlign,'ltr'
            );

            rule(ctx,y+item.height-4);

            y += item.height;
        }

        if (!items.length) {

            text(
                ctx,tr(
                    'لا توجد أصناف في الفاتورة',
                    'No invoice items'
                ),
                W/2,y+13,
                25,400,SOFT,
                'center',direction
            );

            y += 78;
        }

        y += 30;

        // ==================================
        // Accounting values from server.
        // ==================================

        for (const [label,value] of totals) {

            text(
                ctx,label,
                lead,y,
                27,700,INK,
                leadAlign,direction
            );

            text(
                ctx,value,
                trail,y,
                29,700,INK,
                trailAlign,'ltr'
            );

            y += 48;
        }

        text(
            ctx,tr('طريقة الدفع','Payment method'),
            lead,y,
            27,700,INK,
            leadAlign,direction
        );

        block(
            ctx,methodLines,
            trail,y,
            26,38,700,INK,
            trailAlign,direction
        );

        y += methodHeight;

        text(
            ctx,tr('حالة الدفع','Payment status'),
            lead,y+5,
            27,700,INK,
            leadAlign,direction
        );

        block(
            ctx,statusLines,
            trail,y+5,
            27,39,700,state[2],
            trailAlign,direction
        );

        y += statusHeight;

        if (receipt.active === false) {

            paper(
                ctx,background,
                62,y,W-124,49,
                '#cb352b33',false
            );

            text(
                ctx,tr(
                    'الفاتورة ملغاة',
                    'Invoice cancelled'
                ),
                W/2,y+8,
                27,700,RED,
                'center',direction
            );

            y += 58;
        }

        y += 38;

        // ==================================
        // Torn red-paper grand total.
        // ==================================

        paper(
            ctx,background,
            51,y,W-102,98,
            '#ab1e15ed'
        );

        text(
            ctx,tr('الإجمالي','TOTAL'),
            lead+ (en ? 14 : -14),
            y+21,
            37,700,'#fff6e6',
            leadAlign,direction
        );

        const totalText = money(receipt.total);

        let totalSize = 43;

        font(ctx,totalSize,700);

        while (
            ctx.measureText(totalText).width > 380
            && totalSize > 25
        ) {
            totalSize--;
            font(ctx,totalSize,700);
        }

        text(
            ctx,totalText,
            trail+(en ? -14 : 14),
            y+18,
            totalSize,700,'#fff6e6',
            trailAlign,'ltr'
        );

        y += 122;

        // Footer.

        text(
            ctx,tr('بالعافية عليك!','ENJOY YOUR MEAL!'),
            W/2,y,
            28,700,RED,
            'center',direction
        );

        text(
            ctx,'THANK YOU FOR CHOOSING TISH',
            W/2,y+39,
            20,700,SOFT,
            'center','ltr'
        );

        // Export actual PNG image.

        return new Promise((resolve,reject) => {

            canvas.toBlob(blob => {

                if (blob && blob.size > 0) {
                    resolve(blob);
                } else {
                    reject(
                        new Error('Invoice PNG encoding failed')
                    );
                }

                canvas.width = 1;
                canvas.height = 1;

            },'image/png');
        });
    }

    function bindSaveControls(controls, receipt, assets, english, render) {
        const {prepare, download, open, share, feedback} = controls;
        if (!prepare || !download || !open || !share || !feedback) return;
        const say = (ar, en) => { feedback.textContent = english ? en : ar; };
        const reveal = element => {
            element.hidden = false;
            element.style.removeProperty('display');
        };
        // A function is a live receipt: read it again on every save, never reuse an old image.
        const live = typeof receipt === 'function';
        let filename = '';
        let imageUrl = null;
        let file = null;
        let busy = false;

        share.addEventListener('click', function () {
            if (!file || typeof navigator.share !== 'function') return;
            try {
                // Preserve transient user activation: call share synchronously.
                Promise.resolve(navigator.share({files: [file], title: filename})).catch(function (error) {
                    if (error.name !== 'AbortError') {
                        say('استخدم تنزيل الصورة أو افتحها للحفظ.', 'Use Download PNG or Open image instead.');
                    }
                });
            } catch (error) {
                say('استخدم تنزيل الصورة أو افتحها للحفظ.', 'Use Download PNG or Open image instead.');
            }
        });

        prepare.addEventListener('click', async function () {
            if (busy) return;
            if (imageUrl && !live) {
                download.click();
                return;
            }
            busy = true;
            prepare.disabled = true;
            const label = prepare.innerHTML;
            prepare.textContent = english ? 'Preparing invoice image…' : 'جارٍ تجهيز صورة الفاتورة...';
            let timeout;
            try {
                const blob = await Promise.race([
                    (async function () {
                        const data = live ? await receipt() : receipt;
                        filename = 'Tish-Invoice-' + String(data.number || 'receipt').replace(/[^a-zA-Z0-9_-]/g, '_') + '.png';
                        return (render || create)(data, assets);
                    })(),
                    new Promise(function (_, reject) {
                        timeout = setTimeout(function () { reject(new Error('Invoice image timed out')); }, 20000);
                    }),
                ]);
                if (!blob || !blob.size) throw new Error('Empty invoice image');
                if (imageUrl) URL.revokeObjectURL(imageUrl);
                file = null;
                share.hidden = true;
                imageUrl = URL.createObjectURL(blob);
                download.href = imageUrl;
                download.download = filename;
                open.href = imageUrl;
                reveal(download);
                reveal(open);
                try {
                    if (typeof File === 'function' && typeof navigator.share === 'function') {
                        file = new File([blob], filename, {type: 'image/png'});
                        if (typeof navigator.canShare !== 'function' || navigator.canShare({files: [file]})) reveal(share);
                    }
                } catch (error) { file = null; }
                say('الصورة جاهزة. إذا لم يبدأ التنزيل، اضغط تنزيل الصورة أو افتحها للحفظ.',
                    'Image ready. If download did not start, tap Download PNG or Open image.');
                // Desktop browsers usually permit this; the persistent links
                // remain available if mobile blocks an asynchronous download.
                try { download.click(); } catch (error) { /* Explicit link remains usable. */ }
            } catch (error) {
                console.error('Invoice image export failed:', error);
                say('تعذر تجهيز الصورة. أعد المحاولة أو افتح الفاتورة للطباعة.',
                    'Could not prepare the image. Retry or open the invoice to print.');
            } finally {
                clearTimeout(timeout);
                busy = false;
                prepare.disabled = false;
                prepare.innerHTML = label;
            }
        });
        window.addEventListener('pagehide', function (event) {
            if (!event.persisted && imageUrl) URL.revokeObjectURL(imageUrl);
        });
    }

    window.TishPaperInvoiceImage = {create:create, bindSaveControls:bindSaveControls};

})();
