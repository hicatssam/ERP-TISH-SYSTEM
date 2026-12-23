(function () {
    'use strict';

    const form = document.getElementById('opening-stock-form');
    if (!form) return;

    const body = document.getElementById('rows-body');
    const endpoint = form.dataset.draftEndpoint;
    const csrf = form.querySelector('[name="_token"]').value;

    let token = crypto.randomUUID();
    let revision = 0;
    let busy = false;
    let dirty = false;
    let restoring = false;
    let conflict = false;
    let timer = null;
    let generation = 0;

    const panel = document.createElement('div');

    panel.dir = 'rtl';

    panel.style.cssText = `
        background:#fff;
        border:1px solid #e2e8f0;
        border-radius:12px;
        padding:16px;
        margin-bottom:16px;
    `;

    panel.innerHTML = `
        <div style="display:flex;align-items:center;
                    justify-content:space-between;
                    flex-wrap:wrap;gap:10px">

            <div>
                <strong style="color:#881337">
                    المخزون الافتتاحي — إدارة المسودات
                </strong>

                <div data-status
                     style="font-size:13px;color:#64748b;margin-top:6px">
                    مسودة جديدة
                </div>
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap">

                <button type="button"
                        class="btn btn-success"
                        data-save>
                    حفظ كمسودة
                </button>

                <button type="button"
                        class="btn btn-secondary"
                        data-list>
                    المسودات المحفوظة
                </button>

                <button type="button"
                        class="btn btn-secondary"
                        data-new>
                    + مسودة جديدة
                </button>
            </div>
        </div>

        <div data-list-body style="margin-top:12px"></div>

        <div style="background:#fffbeb;color:#92400e;
                    border-radius:8px;padding:10px;margin-top:12px">
            حفظ المسودة لا يؤثر على المخزون.
            يمكنك استكمال التكاليف والصلاحيات لاحقاً.
        </div>
    `;

    form.prepend(panel);

    const status = panel.querySelector('[data-status]');
    const list = panel.querySelector('[data-list-body]');

    function message(text, color = '#64748b') {
        status.textContent = text;
        status.style.color = color;
    }

    function collect() {
        const items = [...body.querySelectorAll('tr')].map(tr => {
            const row = {};

            tr.querySelectorAll('[name]').forEach(el => {
                const match = el.name.match(/\[([^\]]+)\]$/);

                if (match) {
                    row[match[1]] = el.value || null;
                }
            });

            row.label =
                tr.querySelector('.os-product-combo')?.value || '';

            return row;
        });

        return {
            location_id: form.elements.location_id.value || null,
            opening_date: form.elements.opening_date.value || null,
            note: form.elements.note.value || null,
            items
        };
    }

    async function request(url, method = 'GET', data = null) {
        const options = {
            method,
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (data !== null) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(url, options);

        let result;

        try {
            result = await response.json();
        } catch (_) {
            throw new Error('استجابة غير متوقعة من السيرفر');
        }

        if (!response.ok) {
            const error = new Error(
                result.message || 'تعذر تنفيذ العملية'
            );

            error.status = response.status;
            throw error;
        }

        return result;
    }

    function schedule() {
        clearTimeout(timer);

        if (!conflict) {
            timer = setTimeout(save, 2000);
        }
    }

    function changed() {
        if (restoring) return;

        generation++;
        dirty = true;

        if (!conflict) {
            message('تغييرات غير محفوظة...', '#92400e');
            schedule();
        }
    }

    async function save() {
        if (busy || restoring || conflict) return;

        clearTimeout(timer);

        busy = true;

        const currentGeneration = generation;
        let succeeded = false;

        message('جاري حفظ المسودة...');

        try {
            const result = await request(endpoint, 'POST', {
                token,
                revision,
                payload: collect()
            });

            if (result.ok !== true) {
                throw new Error('لم يؤكد السيرفر الحفظ');
            }

            revision = result.revision;
            dirty = generation !== currentGeneration;
            succeeded = true;

            if (dirty) {
                message('جاري حفظ التعديلات الجديدة...');
            } else {
                message(
                    'تم حفظ المسودة — ' +
                    new Date().toLocaleTimeString('ar'),
                    '#15803d'
                );
            }

        } catch (error) {
            dirty = true;

            if (error.status === 409) {
                conflict = true;
            }

            message(
                'لم يتم الحفظ: ' + error.message,
                '#b91c1c'
            );

        } finally {
            busy = false;

            if (succeeded && dirty && !conflict) {
                schedule();
            }
        }
    }

    function restore(payload) {
        restoring = true;

        try {
            form.elements.location_id.value =
                payload.location_id || '';

            form.elements.opening_date.value =
                payload.opening_date || '';

            form.elements.note.value = payload.note || '';

            body.replaceChildren();

            for (const item of payload.items || []) {
                document.getElementById('add-row-btn').click();

                const tr = body.lastElementChild;

                if (!tr) {
                    throw new Error('تعذر استعادة المادة');
                }

                const combo = tr.querySelector('.os-product-combo');

                if (combo) {
                    combo.value = item.label || '';

                    combo.dispatchEvent(
                        new Event('input', {bubbles:true})
                    );

                    combo.dispatchEvent(
                        new Event('change', {bubbles:true})
                    );
                }

                for (const [key, value] of Object.entries(item)) {
                    if (key === 'label' || key === 'product_id') {
                        continue;
                    }

                    const field = [...tr.querySelectorAll('[name]')]
                        .find(el =>
                            el.name.endsWith('[' + key + ']')
                        );

                    if (!field) continue;

                    field.value = value ?? '';

                    field.dispatchEvent(
                        new Event('input', {bubbles:true})
                    );

                    field.dispatchEvent(
                        new Event('change', {bubbles:true})
                    );
                }

                const productId = tr.querySelector('.os-product-id');

                if (productId &&
                    String(productId.value || '') !==
                    String(item.product_id || '')) {

                    productId.value = '';

                    if (combo) {
                        combo.style.borderColor = '#dc2626';
                    }
                }
            }

            if (!body.children.length) {
                document.getElementById('add-row-btn').click();
            }

            body.querySelectorAll('.qty-input').forEach(el => {
                el.dispatchEvent(
                    new Event('input', {bubbles:true})
                );
            });

        } finally {
            restoring = false;
        }
    }

    function newDraft() {
        if (busy) return;

        if (dirty && !confirm(
            'هناك تغييرات غير محفوظة. هل تريد تركها؟'
        )) return;

        clearTimeout(timer);

        token = crypto.randomUUID();
        revision = 0;
        conflict = false;

        restore({
            location_id: form.elements.location_id.value,
            opening_date: new Date().toLocaleDateString('en-CA'),
            note: '',
            items: []
        });

        dirty = false;

        list.replaceChildren();

        message('مسودة جديدة');
    }

    async function showDrafts() {
        list.textContent = 'جاري تحميل المسودات...';

        try {
            const result = await request(endpoint);

            list.replaceChildren();

            if (!result.drafts.length) {
                list.textContent = 'لا توجد مسودات محفوظة.';
                return;
            }

            for (const draft of result.drafts) {
                const row = document.createElement('div');

                row.style.cssText = `
                    display:flex;
                    align-items:center;
                    justify-content:space-between;
                    gap:10px;
                    flex-wrap:wrap;
                    padding:12px;
                    margin-bottom:6px;
                    background:#f8fafc;
                    border:1px solid #e2e8f0;
                    border-radius:8px;
                `;

                const info = document.createElement('div');
                const title = document.createElement('strong');
                const details = document.createElement('div');

                title.textContent =
                    draft.location_name || 'الموقع غير محدد';

                details.style.cssText =
                    'font-size:12px;color:#64748b;margin-top:5px';

                details.textContent =
                    draft.items_count + ' صنف — ' +
                    (draft.opening_date || 'بدون تاريخ') +
                    ' — آخر تعديل: ' + draft.updated_at;

                info.append(title, details);

                const actions = document.createElement('div');
                actions.style.cssText = 'display:flex;gap:8px';

                const open = document.createElement('button');
                open.type = 'button';
                open.className = 'btn btn-primary';
                open.textContent = 'استكمال';

                open.onclick = async () => {
                    if (busy) return;

                    if (dirty && !confirm(
                        'هل تريد ترك التغييرات غير المحفوظة؟'
                    )) return;

                    clearTimeout(timer);

                    busy = true;

                    try {
                        const result = await request(
                            endpoint + '/' + draft.token
                        );

                        restore(result.payload);

                        token = result.token;
                        revision = result.revision;
                        dirty = false;
                        conflict = false;

                        message('تم استكمال المسودة', '#15803d');

                        list.replaceChildren();

                    } catch (error) {
                        message(error.message, '#b91c1c');

                    } finally {
                        busy = false;
                    }
                };

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-secondary';
                remove.textContent = 'إلغاء';

                remove.onclick = async () => {
                    if (busy) return;

                    if (!confirm(
                        'هل تريد إلغاء المسودة نهائياً من القائمة؟'
                    )) return;

                    busy = true;

                    clearTimeout(timer);

                    try {
                        await request(
                            endpoint + '/' + draft.token,
                            'DELETE',
                            {revision: draft.revision}
                        );

                        if (token === draft.token) {
                            token = crypto.randomUUID();
                            revision = 0;
                            dirty = false;
                            conflict = false;

                            restore({
                                location_id: '',
                                opening_date: '',
                                note: '',
                                items: []
                            });

                            message('تم إلغاء المسودة');
                        }

                        await showDrafts();

                    } catch (error) {
                        message(error.message, '#b91c1c');

                    } finally {
                        busy = false;

                        if (dirty && !conflict) {
                            schedule();
                        }
                    }
                };

                actions.append(open, remove);
                row.append(info, actions);
                list.appendChild(row);
            }

        } catch (error) {
            list.textContent = error.message;
        }
    }

    panel.querySelector('[data-save]')
        .addEventListener('click', save);

    panel.querySelector('[data-list]')
        .addEventListener('click', showDrafts);

    panel.querySelector('[data-new]')
        .addEventListener('click', newDraft);

    form.addEventListener('input', changed);
    form.addEventListener('change', changed);

    const observer = new MutationObserver(() => {
        if (!restoring && !busy) changed();
    });

    observer.observe(body, {childList:true});

    form.addEventListener('submit', event => {
        event.preventDefault();
        event.stopImmediatePropagation();
        save();
    }, true);

    window.addEventListener('beforeunload', event => {
        if (dirty || busy) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

})();
