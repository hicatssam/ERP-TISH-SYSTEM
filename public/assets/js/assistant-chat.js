/* The talk with the assistant: one for its page and its floating window. */
(() => {
    'use strict';

    const KEY = 'erp-assistant-chat';
    const KEEP_FOR = 8 * 60 * 60 * 1000;
    const KEEP = 30;

    /* The talk follows the user from page to page in this tab only. It holds figures of the
       business, so it goes with the user: another account starts an empty one, and the login page clears it. */
    function read(user) {
        try {
            const saved = JSON.parse(sessionStorage.getItem(KEY));
            if (saved && saved.user === user && Date.now() - saved.at < KEEP_FOR && Array.isArray(saved.entries)) return saved;
            sessionStorage.removeItem(KEY);
        } catch (_) { /* No storage: the talk lives as long as the page. */ }
        return { user, entries: [], next: [] };
    }

    function forget() {
        try { sessionStorage.removeItem(KEY); } catch (_) { /* Nothing was kept. */ }
    }

    function mount(root, { user, ask: address }) {
        const messages = root.querySelector('[data-assistant-messages]');
        const ready = root.querySelector('[data-assistant-ready]');
        const form = root.querySelector('[data-assistant-form]');
        const field = form.querySelector('textarea');
        const submit = form.querySelector('[type="submit"]');
        const greeting = messages.children.length;
        let talk = read(user);

        function save() {
            talk.at = Date.now();
            talk.entries = talk.entries.slice(-KEEP);
            try { sessionStorage.setItem(KEY, JSON.stringify(talk)); } catch (_) { /* It still shows here. */ }
        }

        function appendRows(block, rows) {
            if (!Array.isArray(rows) || !rows.length) return;
            const list = document.createElement('dl');
            list.className = 'assistant-rows';
            rows.forEach(row => {
                const line = document.createElement('div');
                const label = document.createElement('dt');
                const value = document.createElement('dd');
                label.textContent = row.label;
                value.textContent = row.value;
                line.append(label, value);
                list.appendChild(line);
            });
            block.appendChild(list);
        }

        function appendLinks(block, links) {
            if (!Array.isArray(links) || !links.length) return;
            const list = document.createElement('div');
            list.className = 'assistant-links';
            links.forEach(item => {
                try {
                    const target = new URL(item.url, window.location.origin);
                    if (target.origin !== window.location.origin || !['http:', 'https:'].includes(target.protocol)) return;
                    const link = document.createElement('a');
                    link.href = target.href;
                    link.className = 'assistant-link';
                    link.textContent = item.label;
                    if (item.meta) {
                        const meta = document.createElement('small');
                        meta.textContent = item.meta;
                        link.appendChild(meta);
                    }
                    list.appendChild(link);
                } catch (_) { /* Ignore malformed links. */ }
            });
            block.appendChild(list);
        }

        // Only the last answer offers questions, so the talk stays easy to read.
        function offerNext(questions) {
            messages.querySelector('.assistant-suggestions--next')?.remove();
            if (!Array.isArray(questions) || !questions.length) return;
            const list = document.createElement('div');
            list.className = 'assistant-suggestions assistant-suggestions--next';
            questions.forEach(question => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = question;
                button.addEventListener('click', () => ask(question));
                list.appendChild(button);
            });
            messages.appendChild(list);
            messages.scrollTop = messages.scrollHeight;
        }

        function append({ text, kind = 'bot', links = [], rows = [] }) {
            const block = document.createElement('div');
            block.className = `assistant-message assistant-message--${kind}`;
            block.textContent = text;
            appendRows(block, rows);
            appendLinks(block, links);
            messages.appendChild(block);
            messages.scrollTop = messages.scrollHeight;
            return block;
        }

        function draw() {
            while (messages.children.length > greeting) messages.lastElementChild.remove();
            talk.entries.forEach(append);
            ready.classList.toggle('is-used', talk.entries.length > 0);
            offerNext(talk.next);
        }

        async function ask(question) {
            if (question.length < 3 || submit.disabled) return;
            offerNext([]);
            ready.classList.add('is-used');
            const entry = { text: question, kind: 'user' };
            append(entry);
            const current = talk;
            current.entries.push(entry);
            current.next = [];
            field.value = '';
            submit.disabled = true;
            const pending = append({ text: 'أراجع البيانات المتاحة لك…' });
            let answer;
            let next = [];
            try {
                const response = await fetch(address, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value },
                    body: JSON.stringify({ question }),
                    credentials: 'same-origin',
                });
                const data = await response.json();
                if (response.ok) {
                    answer = { text: data.message, kind: 'bot', links: data.items, rows: data.rows };
                    next = Array.isArray(data.suggestions) ? data.suggestions : [];
                } else {
                    answer = { kind: 'error', text: {
                        403: 'لا تملك صلاحية الاطلاع على هذه البيانات.',
                        401: 'انتهت جلستك. حدّث الصفحة وسجّل الدخول من جديد.',
                        419: 'انتهت جلستك. حدّث الصفحة وسجّل الدخول من جديد.',
                        429: 'أسئلة كثيرة خلال دقيقة. انتظر قليلًا ثم أعد السؤال.',
                    }[response.status] || data.message || 'تعذر الحصول على الرد.' };
                }
            } catch (_) {
                answer = { kind: 'error', text: 'تعذر الاتصال بالنظام. حاول مرة أخرى.' };
            }
            submit.disabled = false;
            pending.remove();
            // A new talk was started while this answer was on its way.
            if (current !== talk) return;
            const block = append(answer);
            talk.entries.push(answer);
            talk.next = next;
            save();
            offerNext(next);
            // The start of a long answer comes into view, on a phone by moving the page itself.
            if (block.offsetHeight > messages.clientHeight) messages.scrollTop = block.offsetTop - messages.offsetTop;
            block.scrollIntoView({ block: 'nearest' });
            // On a phone the keyboard would hide the answer.
            if (window.matchMedia('(pointer: fine)').matches) field.focus({ preventScroll: true });
        }

        ready.addEventListener('click', event => {
            const button = event.target.closest('[data-suggestion]');
            if (button) ask(button.dataset.suggestion);
        });
        form.addEventListener('submit', event => {
            event.preventDefault();
            ask(field.value.trim());
        });
        field.addEventListener('keydown', event => {
            if (event.key !== 'Enter' || event.shiftKey || event.isComposing) return;
            event.preventDefault();
            ask(field.value.trim());
        });

        draw();

        return {
            suggest(questions) {
                ready.replaceChildren(...questions.map(question => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.suggestion = question;
                    button.textContent = question;
                    return button;
                }));
                ready.hidden = !questions.length;
            },
            restart() {
                talk = { user, entries: [], next: [] };
                forget();
                submit.disabled = false;
                draw();
            },
            focus() {
                messages.scrollTop = messages.scrollHeight;
                if (window.matchMedia('(pointer: fine)').matches) field.focus({ preventScroll: true });
            },
        };
    }

    window.ErpAssistant = { mount };
})();
