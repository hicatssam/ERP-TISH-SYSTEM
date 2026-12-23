{{--
    One in-page question for the cashier screen. Browser confirm/alert/prompt
    windows are blocked on kiosk tablets and freeze the whole screen.
--}}
<style>
.tish-pos-ask{width:min(440px,calc(100vw - 24px));max-height:calc(100dvh - 24px);overflow:auto;padding:18px;border:0;border-radius:14px;background:#fff;color:#17382a;font:inherit}
.tish-pos-ask::backdrop{background:rgba(15,23,42,.45)}
.tish-pos-ask h3{margin:0 0 10px;font-size:17px;line-height:1.6}
.tish-pos-ask textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid #86b89b;border-radius:8px;font:inherit;font-size:16px}
.tish-pos-ask p{margin:6px 0 12px;font-size:12px}
.tish-pos-ask p.is-error{color:#b42318}
.tish-pos-ask-actions{display:flex;gap:8px;margin-top:12px}
.tish-pos-ask-actions button{flex:1;min-height:44px;border:1px solid #86b89b;border-radius:8px;background:#fff;color:#166534;font:inherit;font-weight:800;cursor:pointer}
.tish-pos-ask-actions button[type="submit"]{border-color:#166534;background:#166534;color:#fff}
</style>
<script>
(() => {
    function open({title, accept, cancel, reason}) {
        return new Promise(resolve => {
            const dialog = document.createElement('dialog');
            const form = document.createElement('form');
            const heading = document.createElement('h3');
            const actions = document.createElement('div');
            const submit = document.createElement('button');
            let input = null;
            let hint = null;
            let result = null;

            dialog.className = 'tish-pos-ask';
            dialog.dir = 'rtl';
            dialog.setAttribute('aria-labelledby', 'tishPosAskTitle');
            heading.id = 'tishPosAskTitle';
            // Text only: messages may contain order or table names.
            heading.textContent = title;
            form.append(heading);

            if (reason) {
                input = document.createElement('textarea');
                input.name = 'reason';
                input.rows = 3;
                input.maxLength = reason.max;
                input.setAttribute('aria-labelledby', 'tishPosAskTitle');
                hint = document.createElement('p');
                hint.setAttribute('role', 'status');
                hint.textContent = reason.min + ' أحرف على الأقل، ويُحفظ في سجل العمليات.';
                form.append(input, hint);
            }

            actions.className = 'tish-pos-ask-actions';
            submit.type = 'submit';
            submit.textContent = accept;
            actions.append(submit);

            if (cancel) {
                const back = document.createElement('button');
                back.type = 'button';
                back.dataset.askCancel = '';
                back.textContent = cancel;
                back.addEventListener('click', () => dialog.close());
                actions.append(back);
            }

            form.append(actions);
            dialog.append(form);

            form.addEventListener('submit', event => {
                event.preventDefault();
                const value = input ? input.value.trim() : true;

                if (input && value.length < reason.min) {
                    hint.textContent = 'اكتب سببًا واضحًا من ' + reason.min + ' أحرف على الأقل.';
                    hint.classList.add('is-error');
                    input.focus();
                    return;
                }

                result = value;
                dialog.close();
            });
            // Keep cashier shortcuts and scanners away from the open question.
            dialog.addEventListener('keydown', event => event.stopPropagation());
            dialog.addEventListener('close', () => {
                dialog.remove();
                resolve(result);
            });

            document.body.append(dialog);
            dialog.showModal();
            (input || actions.lastElementChild).focus();
        });
    }

    window.tishPosAsk = async message =>
        await open({title: message, accept: 'نعم، متابعة', cancel: 'رجوع'}) === true;
    window.tishPosNotice = message => { void open({title: message, accept: 'حسنًا'}); };
    window.tishPosAskReason = ({title, accept, min, max}) =>
        open({title, accept, cancel: 'رجوع', reason: {min, max}});
})();
</script>
