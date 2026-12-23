/* PNG export for public TISH invoices: paper-collage art, with live invoice data.
 * No screenshot library, remote image API, or persisted copy is required.
 */
(function () {
    'use strict';

    // TISH-INVOICE-IMAGE-V4
    // TISH-INVOICE-PAPER-V7
    // TISH-INVOICE-PAPER-V8
    const WIDTH = 1060;
    const INK = '#241f1b';
    const RED = '#a91c13';
    const SOFT = '#756052';
    const FAMILY = 'Cairo, Tajawal, Arial, sans-serif';

    function fetchArt(url) {
        if (!url || typeof url !== 'string') return Promise.resolve(null);
        return new Promise(function (resolve) {
            const image = new Image();
            image.crossOrigin = 'anonymous';
            // Artwork is optional; a slow or blocked asset must not stall saving.
            let settled = false;
            const finish = function (value) {
                if (settled) return;
                settled = true;
                clearTimeout(timeout);
                image.onload = image.onerror = null;
                resolve(value);
            };
            const timeout = setTimeout(function () { finish(null); }, 4000);
            image.onload = function () { finish(image); };
            image.onerror = function () { finish(null); };
            image.src = url;
        });
    }

    function drawText(ctx, value, x, y, size, weight, color, align, direction) {
        ctx.save();
        ctx.direction = direction || 'rtl';
        ctx.textAlign = align || 'right';
        ctx.textBaseline = 'alphabetic';
        ctx.font = String(weight || 700) + ' ' + size + 'px ' + FAMILY;
        ctx.fillStyle = color || INK;
        ctx.fillText(String(value == null ? '' : value), x, y);
        ctx.restore();
    }

    function words(ctx, text, maxWidth, fontSize, weight) {
        const raw = String(text || '').trim();
        if (!raw) return [''];
        ctx.font = String(weight || 800) + ' ' + fontSize + 'px ' + FAMILY;
        const lines = [];
        let line = '';
        for (const word of raw.split(/\s+/u)) {
            const candidate = line ? line + ' ' + word : word;
            if (line && ctx.measureText(candidate).width > maxWidth) {
                lines.push(line);
                line = word;
            } else {
                line = candidate;
            }
        }
        if (line) lines.push(line);
        return lines;
    }

    function paperPath(ctx, left, top, right, bottom) {
        ctx.beginPath();
        ctx.moveTo(left + 16, top + 6);
        for (let x = left + 16, n = 0; x < right - 14; x += 26, n++) {
            ctx.lineTo(Math.min(right - 14, x), top + (n % 3 === 0 ? 11 : (n % 3 === 1 ? 4 : 8)));
        }
        ctx.lineTo(right - 5, top + 12);
        for (let y = top + 12, n = 0; y < bottom - 15; y += 31, n++) {
            ctx.lineTo(right - (n % 2 ? 3 : 10), y);
        }
        ctx.lineTo(right - 15, bottom - 8);
        for (let x = right - 14, n = 0; x > left + 13; x -= 27, n++) {
            ctx.lineTo(x, bottom - (n % 3 === 0 ? 3 : (n % 3 === 1 ? 12 : 6)));
        }
        ctx.lineTo(left + 7, bottom - 9);
        for (let y = bottom - 12, n = 0; y > top + 13; y -= 29, n++) {
            ctx.lineTo(left + (n % 2 ? 3 : 11), y);
        }
        ctx.closePath();
    }

    function texturePattern(ctx, image) {
        if (!image) return null;
        const tile = document.createElement('canvas');
        tile.width = 560;
        tile.height = 560;
        const inner = tile.getContext('2d');
        if (!inner) return null;
        inner.drawImage(image, 0, 0, tile.width, tile.height);
        return ctx.createPattern(tile, 'repeat');
    }

    function ticket(ctx, image, x, y, w, h) {
        if (image) {
            ctx.save();
            ctx.shadowColor = '#5b301d55';
            ctx.shadowBlur = 13;
            ctx.shadowOffsetY = 6;
            ctx.drawImage(image, x, y, w, h);
            ctx.restore();
        } else {
            ctx.fillStyle = RED;
            ctx.fillRect(x + 8, y + 6, w - 16, h - 12);
        }
    }

    function normalizeQuantity(value) {
        const n = Number(value || 0);
        return Number.isFinite(n) ? String(n) : String(value || '0');
    }

    function safeMoney(value) {
        // Values arrive pre-formatted by Laravel. Do not recompute invoice totals.
        return String(value == null ? '0.00' : value);
    }


    // The server already sends the issue time in Asia/Gaza; never convert it
    // through the visitor's timezone or use the current time.
    function issueDate(value, english) {
        const original = String(value || '');
        const match = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})$/.exec(original);
        if (!match) return [original, ''];
        const [, year, month, day, hh, mm] = match;
        const date = new Date(Date.UTC(+year, +month - 1, +day));
        if (date.getUTCFullYear() !== +year || date.getUTCMonth() !== +month - 1 ||
            date.getUTCDate() !== +day || +hh > 23 || +mm > 59) return [original, ''];
        const days = english
            ? ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday']
            : ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
        const months = english
            ? ['January','February','March','April','May','June','July','August','September','October','November','December']
            : ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
        const period = +hh < 12 ? (english ? 'AM' : 'صباحًا') : (english ? 'PM' : 'مساءً');
        return [
            days[date.getUTCDay()] + (english ? ', ' : '، ') + Number(day) + ' ' + months[+month - 1] + ' ' + year,
            (english ? '' : 'الساعة ') + ((+hh % 12) || 12) + ':' + mm + ' ' + period
        ];
    }

    async function create(receipt, assets) {
        if (!receipt || !Array.isArray(receipt.items)) throw new Error('Invoice items missing');
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        if (!ctx) throw new Error('Canvas 2D unavailable');

        if (document.fonts && document.fonts.ready) {
            // Do not wait forever for a font on a weak connection.
            await new Promise(function (resolve) {
                const timeout = setTimeout(resolve, 2500);
                Promise.resolve(document.fonts.ready).then(function () {
                    clearTimeout(timeout);
                    resolve();
                }, function () {
                    clearTimeout(timeout);
                    resolve();
                });
            });
        }

        const rows = receipt.items.map(function (item) {
            const lines = words(ctx, item.name, 400, 32, 900);
            return { item: item, lines: lines, height: Math.max(150, lines.length * 44 + 106) };
        });
        const rowsHeight = rows.reduce(function (sum, row) { return sum + row.height; }, 0);
        const customerLines = words(
            ctx, receipt.customer_name || '—',
            540, 28, 800
        );
        const tableTop = 600 + customerLines.length * 38;
        const rowsTop = tableTop + 95;
        const summaryTop = rowsTop + rowsHeight + 29;
        const paymentMethodLines = words(
            ctx, receipt.payment_method || '—',
            490, 26, 700
        );
        const height = Math.max(
            1005,
            summaryTop + 490 + paymentMethodLines.length * 38
        );
        // Respect mobile canvas memory limits on long receipts.
        const scale = Math.min(2, 4096 / height, Math.sqrt(8000000 / (WIDTH * height)));

        canvas.width = Math.max(1, Math.floor(WIDTH * scale));
        canvas.height = Math.max(1, Math.floor(height * scale));
        ctx.scale(scale, scale);

        const art = await Promise.all([
            fetchArt(assets.background),
            fetchArt(assets.paper),
            fetchArt(assets.redTop),
            fetchArt(assets.redPrice),
            fetchArt(assets.lightning),
            fetchArt(assets.halftone),
            fetchArt(assets.logo),
            fetchArt(assets.logoFallback),
            fetchArt(assets.logoDisc),
            // Optional local artwork; a blocked texture must not stall export.
            new Promise(function (resolve) {
                const timer = setTimeout(function () { resolve(null); }, 2500);
                fetchArt('/assets/tish-paper/paper/availability-green.webp').then(function (image) {
                    clearTimeout(timer);
                    resolve(image);
                }, function () {
                    clearTimeout(timer);
                    resolve(null);
                });
            }),
        ]);
        const paperTexture = texturePattern(ctx, art[0]);

        // Torn red backing with a softly shadowed parchment sheet.
        ctx.fillStyle = '#9d1711';
        ctx.fillRect(0, 0, WIDTH, height);
        ctx.fillStyle = '#f1d7bc';
        ctx.fillRect(0, 59, WIDTH, height - 59);
        ctx.save();
        ctx.shadowColor = '#50301f50';
        ctx.shadowBlur = 22;
        ctx.shadowOffsetY = 10;
        paperPath(ctx, 18, 29, WIDTH - 18, height - 22);
        ctx.fillStyle = '#f6e2ca';
        ctx.fill();
        ctx.restore();

        ctx.save();
        paperPath(ctx, 18, 29, WIDTH - 18, height - 22);
        ctx.clip();
        if (paperTexture) {
            ctx.globalAlpha = .7;
            ctx.fillStyle = paperTexture;
            ctx.fillRect(12, 20, WIDTH - 24, height);
            ctx.globalAlpha = 1;
        }
        const glaze = ctx.createLinearGradient(0, 0, WIDTH, 0);
        glaze.addColorStop(0, '#fff2dd22');
        glaze.addColorStop(.5, '#fff3e516');
        glaze.addColorStop(1, '#b9885d12');
        ctx.fillStyle = glaze;
        ctx.fillRect(18, 29, WIDTH - 36, height - 51);
        ctx.restore();

        if (art[2]) ctx.drawImage(art[2], 0, 0, WIDTH, 61);
        if (art[5]) ctx.drawImage(art[5], 21, 80, 150, 180);

        // Use the original branded torn-paper emblem. It already contains
        // the TISH artwork and irregular paper edge, so no white square or
        // synthetic circle should ever appear in the exported invoice.
        // The previously configured logo remains a fallback if this asset
        // cannot be loaded.
        const logoDisc = art[8];
        const logo = logoDisc || art[7] || art[6];
        if (logo) {
            const badgeX = WIDTH - 221;
            const badgeY = 72;
            const badgeSize = 166;
            ctx.save();
            ctx.shadowColor = '#34241b55';
            ctx.shadowBlur = 10;
            ctx.shadowOffsetY = 6;
            ctx.drawImage(logo, badgeX, badgeY, badgeSize, badgeSize);
            ctx.restore();
        }
        drawText(ctx, receipt.brand || 'Tish', WIDTH - 244, 129, 42, 900, RED, 'right', 'rtl');
        drawText(ctx, receipt.branch || '', WIDTH - 244, 178, 30, 800, INK, 'right', 'rtl');

        // Invoice number on its own irregular strip.
        if (art[1]) ctx.drawImage(art[1], 210, 245, 710, 88);
        const english = receipt.english === true;
        const dir = english ? 'ltr' : 'rtl';
        const invoiceLabel = english ? 'Invoice No. ' : 'فاتورة رقم ';
        drawText(ctx, invoiceLabel + '\u2066' + String(receipt.number || '') + '\u2069',
            WIDTH / 2 + 10, 300, 34, 900, INK, 'center', dir);
        if (art[4]) ctx.drawImage(art[4], 151, 242, 72, 75);
        const dates = issueDate(receipt.date, english);
        drawText(ctx, dates[0], WIDTH / 2, 365, 27, 700, '#5d5147', 'center', dir);
        drawText(ctx, dates[1], WIDTH / 2, 400, 25, 700, '#5d5147', 'center', dir);

        ctx.strokeStyle = '#b7a38e';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(91, 421);
        ctx.lineTo(WIDTH - 91, 421);
        ctx.stroke();

        let customerY = 469;

        drawText(ctx, 'اسم العميل:', WIDTH - 110, customerY,
            28, 900, INK, 'right', 'rtl');

        customerLines.forEach((line, index) => {
            drawText(ctx, line, 110,
                customerY + index * 38, 28, 800,
                INK, 'left', 'rtl');
        });

        customerY += customerLines.length * 38 + 12;

        drawText(ctx, 'رقم الموبايل:', WIDTH - 110,
            customerY, 28, 900, INK, 'right', 'rtl');

        drawText(ctx, receipt.customer_phone || '—',
            110, customerY, 28, 800, INK, 'left', 'ltr');

        customerY += 48;

        drawText(ctx, 'رقم الطلب:', WIDTH - 110,
            customerY, 28, 900, INK, 'right', 'rtl');

        drawText(ctx, receipt.order_number || '—',
            110, customerY, 26, 800, INK, 'left', 'ltr');

        ctx.fillStyle = '#e0c9a8';
        ctx.fillRect(91, tableTop, WIDTH - 182, 60);

        drawText(ctx, 'الصنف', WIDTH - 110,
            tableTop + 40, 29, 900, RED, 'right', 'rtl');

        drawText(ctx, 'الإجمالي', 405,
            tableTop + 40, 27, 900, RED, 'center', 'rtl');

        drawText(ctx, 'الكمية', 170,
            tableTop + 40, 27, 900, RED, 'center', 'rtl');

        let y = rowsTop;

        for (const row of rows) {
            const cardTop = y - 55;
            const cardHeight = row.height - 12;

            ctx.save();

            ctx.shadowColor = '#684a3033';
            ctx.shadowBlur = 12;
            ctx.shadowOffsetY = 5;

            if (art[1]) {
                ctx.drawImage(
                    art[1],
                    82, cardTop,
                    WIDTH - 164, cardHeight
                );
            } else {
                paperPath(
                    ctx, 82, cardTop,
                    WIDTH - 82,
                    cardTop + cardHeight
                );
                ctx.fillStyle = '#e7d4b7';
                ctx.fill();
            }

            ctx.restore();

            for (let index = 0;
                 index < row.lines.length;
                 index++) {

                drawText(
                    ctx, row.lines[index],
                    WIDTH - 112,
                    y + index * 44,
                    32, 900, INK,
                    'right', 'rtl'
                );
            }

            const unitLabel =
                'سعر الوحدة: ' +
                safeMoney(row.item.unit_price) +
                ' ' + (receipt.currency || '₪');

            drawText(
                ctx, unitLabel,
                WIDTH - 112,
                y + row.lines.length * 44 + 3,
                23, 700, RED,
                'right', 'rtl'
            );

            drawText(
                ctx,
                String(receipt.currency || '₪') +
                    ' ' + safeMoney(row.item.total),
                405, y + 6,
                32, 900, RED,
                'center', 'ltr'
            );

            drawText(
                ctx,
                normalizeQuantity(row.item.quantity),
                170, y + 6,
                30, 800, INK,
                'center', 'ltr'
            );

            y += row.height;
        }

        const money = function (v) {
            return String(receipt.currency || '₪') + ' ' + safeMoney(v);
        };
        const summaryRows = [
            ['المجموع الفرعي:', receipt.subtotal],
            ['الخصم:', receipt.discount],
            ['الضريبة:', receipt.tax],
        ];
        y = summaryTop;
        for (const entry of summaryRows) {
            drawText(ctx, entry[0], WIDTH - 116, y, 32, 900, INK, 'right', 'rtl');
            drawText(ctx, money(entry[1]), 580, y, 29, 700, INK, 'right', 'ltr');
            y += 56;
        }

        // Grand total printed on a torn red paper ticket.
        const paymentLabels = {
            payment_pending: 'في انتظار الدفع',
            partially_paid: 'مدفوع جزئياً',
            paid: 'مدفوع',
            pending_payment_verification: 'بانتظار التحقق',
            partially_refunded: 'مستردة جزئياً',
            refunded: 'مستردة بالكامل'
        };

        drawText(ctx, 'طريقة الدفع:', WIDTH - 116,
            y, 28, 900, INK, 'right', 'rtl');

        paymentMethodLines.forEach((line, index) => {
            drawText(ctx, line, 580, y + index * 38,
                26, 700, INK, 'right', 'rtl');
        });

        y += paymentMethodLines.length * 38 + 20;

        const paymentLabel = receipt.active === false
            ? 'الفاتورة ملغاة'
            : (paymentLabels[receipt.payment_status]
                || 'غير متاحة');

        drawText(ctx, 'حالة الدفع:', WIDTH - 116,
            y, 28, 900, INK, 'right', 'rtl');

        if (receipt.active !== false && receipt.payment_status === 'paid') {
            // TISH-INVOICE-PAID-PAPER-V9
            const badgeX = 350, badgeY = y - 39, badgeW = 230, badgeH = 54;
            ctx.save();
            paperPath(ctx, badgeX, badgeY, badgeX + badgeW, badgeY + badgeH);
            ctx.shadowColor = '#25432b45';
            ctx.shadowBlur = 5;
            ctx.shadowOffsetY = 3;
            ctx.fillStyle = '#257d35';
            ctx.fill();
            ctx.shadowBlur = 0;
            ctx.shadowOffsetY = 0;
            ctx.clip();
            if (art[9]) {
                ctx.globalAlpha = .65;
                ctx.drawImage(art[9], badgeX, badgeY, badgeW, badgeH);
                ctx.globalAlpha = 1;
                ctx.fillStyle = 'rgba(14,77,28,.30)';
                ctx.fillRect(badgeX, badgeY, badgeW, badgeH);
            }
            ctx.restore();
            ctx.save();
            ctx.direction = 'rtl';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.font = '900 26px ' + FAMILY;
            ctx.fillStyle = '#ffffff';
            ctx.fillText(paymentLabel, badgeX + badgeW / 2, badgeY + badgeH / 2);
            ctx.restore();
        } else {
            drawText(ctx, paymentLabel, 580, y, 27, 800, RED, 'right', 'rtl');
        }

        y += 64;

        const grandY = y + 13;
        ticket(ctx, art[3], 85, grandY - 47, WIDTH - 170, 112);
        drawText(ctx, 'الإجمالي:', WIDTH - 170, grandY + 18, 36, 900, '#fff5e5', 'right', 'rtl');
        drawText(ctx, money(receipt.total), 175, grandY + 18, 38, 900, '#fff5e5', 'left', 'ltr');

        const footY = Math.min(height - 66, grandY + 128);
        drawText(ctx, 'بالعافية عليك!',
            WIDTH / 2, footY - 15,
            26, 900, RED, 'center', 'rtl');

        drawText(ctx,
            'THANK YOU FOR CHOOSING TISH',
            WIDTH / 2, footY + 18,
            19, 700, SOFT, 'center', 'ltr');

        return new Promise(function (resolve, reject) {
            try {
                if (typeof canvas.toBlob === 'function') {
                    canvas.toBlob(function (blob) {
                        if (blob && blob.size) resolve(blob);
                        else reject(new Error('Could not encode TISH invoice PNG'));
                    }, 'image/png');
                } else {
                    const binary = atob(canvas.toDataURL('image/png').split(',')[1]);
                    const bytes = Uint8Array.from(binary, function (char) { return char.charCodeAt(0); });
                    resolve(new Blob([bytes], {type: 'image/png'}));
                }
            } catch (error) { reject(error); }
        });
    }

    // Keep a real download link alive for a fresh user gesture on mobile/PWA.
    // Share is invoked directly in its own click handler, never after rendering.
    function bindSaveControls(controls, receipt, assets, english, render) {
        const {prepare, download, open, share, feedback} = controls;
        if (!prepare || !download || !open || !share || !feedback) return;
        const say = (ar, en) => { feedback.textContent = english ? en : ar; };
        const reveal = element => {
            element.hidden = false;
            element.style.removeProperty('display');
        };
        const filename = 'Tish-Invoice-' + String(receipt.number || 'receipt').replace(/[^a-zA-Z0-9_-]/g, '_') + '.png';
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
            if (imageUrl) {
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
                    (render || create)(receipt, assets),
                    new Promise(function (_, reject) {
                        timeout = setTimeout(function () { reject(new Error('Invoice image timed out')); }, 20000);
                    }),
                ]);
                if (!blob || !blob.size) throw new Error('Empty invoice image');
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

    window.TishPaperInvoiceImage = { create: create, bindSaveControls: bindSaveControls };
})();
