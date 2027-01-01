{{-- TISH-VISUAL-TABLE-PICKER-V29127332 --}}

<style>
#tishTablePicker{
    width:min(740px,94vw);
    max-height:90dvh;
    padding:0;
    border:1px solid var(--rb-border,#e6dce0);
    border-radius:16px;
    background:var(--rb-surface,#fff);
    color:var(--rb-text,#281820);
    direction:rtl;
    box-shadow:0 24px 70px #0004;
    font-family:inherit;
}
#tishTablePicker::backdrop{
    background:#24101988;
    backdrop-filter:blur(3px);
}
#tishTablePicker *{box-sizing:border-box}
.ttp-header{
    background:linear-gradient(110deg,#791128,#d91746);
    color:white;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:16px 20px;
}
.ttp-header strong{font-size:18px}
.ttp-header small{
    display:block;
    opacity:.8;
    margin-top:5px;
}
.ttp-close{
    border:0;
    border-radius:8px;
    background:#ffffff22;
    color:white;
    width:34px;
    height:34px;
    font-size:24px;
    cursor:pointer;
}
.ttp-content{padding:18px}
.ttp-summary{
    display:flex;
    gap:10px;
    margin-bottom:16px;
    flex-wrap:wrap;
}
.ttp-stat{
    flex:1;
    padding:10px;
    border:1px solid var(--rb-border,#e4dce0);
    border-radius:10px;
    font-size:12px;
}
.ttp-stat b{
    display:block;
    font-size:22px;
}
.ttp-grid{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:12px;
}
.ttp-table{
    border:1px solid #badac5;
    background:#f1faf4;
    color:#27623d;
    border-radius:13px;
    padding:12px 8px;
    min-width:0;
    font:inherit;
    cursor:pointer;
    text-align:center;
}
.ttp-table.occupied{
    border-color:#e7c48f;
    background:#fff4e4;
    color:#985b14;
}
.ttp-table.selected{
    outline:2px solid #d91746;
    outline-offset:2px;
}
.ttp-table:hover{
    box-shadow:0 4px 15px #0001;
}
.ttp-table svg{
    display:block;
    width:100%;
    max-width:95px;
    height:75px;
    margin:auto auto 8px;
}
.ttp-name{
    display:block;
    font-size:14px;
    font-weight:800;
    overflow-wrap:anywhere;
}
.ttp-status{
    display:block;
    font-size:11px;
    font-weight:700;
    margin-top:6px;
}
.ttp-capacity{
    display:block;
    font-size:11px;
    opacity:.8;
    margin-top:4px;
}
.ttp-footer{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    border-top:1px solid var(--rb-border,#e4dce0);
    padding:15px 18px;
}
.ttp-confirm{
    border:0;
    border-radius:9px;
    padding:11px 20px;
    color:white;
    background:#dc1645;
    font:inherit;
    font-weight:800;
    cursor:pointer;
}
.ttp-confirm:disabled{
    opacity:.4;
    cursor:not-allowed;
}
.ttp-hint{
    font-size:11px;
    opacity:.7;
    margin:14px 0 0;
}
@media(max-width:600px){
    .ttp-grid{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
    .ttp-content{padding:12px}
    .ttp-footer{flex-wrap:wrap}
    .ttp-confirm{width:100%}
}

/* TISH-TABLE-PICKER-POLISH-V29127333 */

#tishTablePicker[open] {
    position: fixed !important;
    inset: 0 !important;
    margin: auto !important;
    width: min(780px, 94vw) !important;
    height: fit-content;
    max-height: 88dvh;
    overflow-y: auto;
}

#tishTablePicker .ttp-grid {
    gap: 12px;
}

#tishTablePicker .ttp-table {
    min-height: 158px;
    padding: 12px 8px;
    transition: transform .15s, box-shadow .15s;
}

#tishTablePicker .ttp-table:hover {
    transform: translateY(-2px);
}

#tishTablePicker .ttp-table.selected {
    background: #fff0f4;
    border-color: #dc1645;
    outline-color: #dc1645;
}

#tishTablePicker .ttp-stat {
    text-align: center;
}

#tishTablePicker .ttp-stat:nth-child(2) b {
    color: #168344;
}

#tishTablePicker .ttp-stat:nth-child(3) b {
    color: #ad6819;
}

@media (prefers-reduced-motion: reduce) {
    #tishTablePicker .ttp-table {
        transition: none;
    }
}


#tishTablePicker .ttp-modes {
    display:flex;
    gap:6px;
    margin-bottom:14px;
    background:#8888880d;
    border-radius:10px;
    padding:4px;
}
#tishTablePicker .ttp-modes button {
    flex:1;
    padding:10px;
    border:1px solid transparent;
    border-radius:8px;
    background:transparent;
    color:inherit;
    font:inherit;
    font-weight:700;
    cursor:pointer;
}
#tishTablePicker .ttp-modes button.active {
    background:#dc1645;
    color:#fff;
}
#tishTablePicker .ttp-group-fields {
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    justify-content:space-between;
    gap:8px;
    padding:8px 12px;
    border:1px solid #dc164540;
    border-radius:10px;
    margin-bottom:12px;
}
#tishTablePicker .ttp-group-fields input {
    width:80px;
    padding:6px;
    border:1px solid var(--rb-border,#ddd);
    border-radius:8px;
    background:transparent;
    color:inherit;
    font:inherit;
}
#tishTablePicker .ttp-group-notice:not(:empty) {
    margin-bottom:10px;
    font-size:14px;
    line-height:1.6;
}
#tishTablePicker .ttp-group-account {
    display:block;
    padding:8px 0;
    color:#dc1645;
    font-weight:700;
}
#tishTablePicker .ttp-table:disabled {
    opacity:.45;
    cursor:not-allowed;
}
#tishTablePicker [hidden] {
    display:none !important;
}


#tishTablePicker .ttp-management{
    margin-top:15px;
    padding:13px;
    border:1px solid var(--rb-border,#ddd);
    border-radius:12px;
}
#tishTablePicker .ttp-account-totals{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:8px;
    margin:12px 0;
}
#tishTablePicker .ttp-account-totals div{
    padding:9px;
    background:#8888880d;
    border-radius:8px;
    text-align:center;
    font-size:12px;
}
#tishTablePicker .ttp-account-totals strong{
    display:block;
    margin-top:5px;
    font-size:17px;
}
#tishTablePicker .ttp-management-actions{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:8px;
}
#tishTablePicker .ttp-management-actions a,
#tishTablePicker .ttp-management-actions button{
    padding:10px;
    border:1px solid var(--rb-border,#ddd);
    border-radius:9px;
    text-align:center;
    font:inherit;
    font-weight:700;
    cursor:pointer;
    text-decoration:none;
    background:transparent;
    color:inherit;
}
#tishTablePicker .ttp-management-actions button:disabled{
    opacity:.4;
    cursor:not-allowed;
}
#tishTablePicker .ttp-refresh-status{
    cursor:pointer;
    background:transparent;
    border:0;
    color:inherit;
    font:inherit;
    text-decoration:underline;
}


/* TISH-TABLE-ACCOUNT-PRINT-V29127342 */

#tishTablePicker[open]{
    display:flex !important;
    flex-direction:column;
    overflow:hidden !important;
    max-height:88dvh;
}
#tishTablePicker .ttp-header,
#tishTablePicker .ttp-footer{
    flex:0 0 auto;
}
#tishTablePicker .ttp-content{
    overflow-y:auto;
    min-height:0;
    overscroll-behavior:contain;
}
#tishTablePicker .ttp-management-actions{
    grid-template-columns:repeat(3,minmax(0,1fr));
}
#tishTablePicker .ttp-table.grouped{
    background:#f1ebfa;
    border-color:#cbb7e2;
    color:#76519e;
}
@media(max-width:600px){
    #tishTablePicker .ttp-management-actions{
        grid-template-columns:1fr;
    }
}

</style>


{{-- TISH-POS-DINING-GROUP-V29127334 --}}
@can('restaurant_tables.open_session')
<div id="tishTableGroupConfig"
     hidden
     data-url="{{ route('restaurant.tables.groups.store', [], false) }}"
     data-location="{{ $location->id }}"
     data-token="{{ csrf_token() }}">
</div>
@endcan


{{-- TISH-TABLE-MANAGEMENT-V29127341 --}}
<div id="tishTableManagementConfig" hidden
    data-location="{{ $location->id }}"
    data-token="{{ csrf_token() }}"
    data-feed="{{ route('restaurant.tables.status-feed', ['location_id'=>$location->id], false) }}"
    data-account="{{ route('restaurant.pos.tables.account', ['restaurantTable'=>'__ID__','location_id'=>$location->id], false) }}"
    data-group="{{ route('restaurant.pos.groups.account', ['restaurantDiningGroup'=>'__ID__','location_id'=>$location->id], false) }}"
    data-close="{{ route('restaurant.tables.close', ['restaurantTable'=>'__ID__'], false) }}"
    data-can-close="{{ auth()->user()->can('restaurant_tables.close_session') ? '1' : '0' }}"
    data-can-account="{{ \App\Support\PosPermissions::allows(auth()->user(), 'tables.account') ? '1' : '0' }}">
</div>

<script>
(function(){
    'use strict';

    function boot(){
        const trigger=document.getElementById('rbTableOrderBtn');
        const select=document.getElementById('rbTableSelect');

        if(!trigger || !select || document.getElementById('tishTablePicker')){
            return;
        }

        const dialog=document.createElement('dialog');

        if(typeof dialog.showModal!=='function')return;

        dialog.id='tishTablePicker';
        dialog.setAttribute('aria-labelledby','ttpTitle');

        dialog.innerHTML=`
            <div class="ttp-header">
                <div>
                    <strong id="ttpTitle">طاولات المطعم</strong>
                    <small>TISH — اختيار الطاولة</small>
                </div>
                <button type="button" class="ttp-close"
                    aria-label="إغلاق">×</button>
            </div>
            <div class="ttp-content">
                <div class="ttp-summary"></div>
                <div class="ttp-grid"></div>
                <p class="ttp-hint">
                    حالة الطاولات حسب آخر تحميل للكاشير.
                </p>
            </div>
            <div class="ttp-footer">
                <span class="ttp-selection" aria-live="polite">
                    اختر الطاولة
                </span>
                <button class="ttp-confirm" type="button" disabled>
                    تأكيد اختيار الطاولة
                </button>
            </div>`;

        document.body.appendChild(dialog);

        const grid=dialog.querySelector('.ttp-grid');
        const summary=dialog.querySelector('.ttp-summary');
        const confirm=dialog.querySelector('.ttp-confirm');
        const selection=dialog.querySelector('.ttp-selection');


        const groupConfig=document.getElementById('tishTableGroupConfig');

        let mode='single';
        let mergeIds=new Set();
        let mergeBusy=false;
        let mergeBlocked=false;

        const modeBar=document.createElement('div');
        modeBar.className='ttp-modes';

        modeBar.innerHTML=`
            <button type="button" data-mode="single" class="active">
                طاولة واحدة
            </button>
            <button type="button" data-mode="merge">
                دمج طاولات
            </button>`;

        const groupFields=document.createElement('div');
        groupFields.className='ttp-group-fields';
        groupFields.hidden=true;

        groupFields.innerHTML=`
            <strong class="ttp-group-capacity"></strong>
            <label>
                عدد الضيوف الفعلي
                <input type="number" min="2" max="500"
                    step="1" value="2" class="ttp-guests">
            </label>`;

        const groupNotice=document.createElement('div');
        groupNotice.className='ttp-group-notice';
        groupNotice.setAttribute('role','status');

        const groupAccount=document.createElement('a');
        groupAccount.className='ttp-group-account';
        groupAccount.textContent='فتح الحساب الموحد للمجموعة';
        groupAccount.target='_blank';
        groupAccount.rel='noopener';
        groupAccount.hidden=true;

        if(groupConfig){
            summary.before(modeBar);
            grid.before(groupFields,groupNotice,groupAccount);
        }

        const guests=groupFields.querySelector('.ttp-guests');
        let guestsEdited=false;
        guests.addEventListener('input',()=>{ guestsEdited=true; });
        const groupCapacity=groupFields.querySelector('.ttp-group-capacity');

        function selectedCapacity(){
            return options()
                .filter(o=>mergeIds.has(o.value))
                .reduce((total,o)=>total+(Number(o.dataset.tishCapacity)||0),0);
        }

        function setMode(value){
            if(mergeBusy)return;
            if(value==='merge' && (!groupConfig || mergeBlocked))return;

            mode=value;
            mergeIds.clear();
            guestsEdited=false;
            guests.value='2';
            groupNotice.textContent='';
            groupAccount.hidden=true;

            render();
        }

        modeBar.addEventListener('click',event=>{
            const button=event.target.closest('[data-mode]');
            if(button)setMode(button.dataset.mode);
        });

        let chosen='';

        let replay=false;
        let fromToolbar=false;

        const icon=`
            <svg viewBox="0 0 100 80" aria-hidden="true">
                <g fill="currentColor" opacity=".25">
                    <rect x="23" y="2" width="22" height="12" rx="4"/>
                    <rect x="55" y="2" width="22" height="12" rx="4"/>
                    <rect x="23" y="66" width="22" height="12" rx="4"/>
                    <rect x="55" y="66" width="22" height="12" rx="4"/>
                </g>
                <rect x="12" y="18" width="76" height="44"
                    rx="9" fill="currentColor" opacity=".14"/>
                <rect x="12" y="18" width="76" height="44"
                    rx="9" fill="none" stroke="currentColor"
                    stroke-width="1.5"/>
                <path d="M37 40h26M50 27v26"
                    stroke="currentColor" stroke-width="2"
                    stroke-linecap="round"/>
            </svg>`;

        function el(tag,text,cls){
            const node=document.createElement(tag);
            if(text!==undefined)node.textContent=text;
            if(cls)node.className=cls;
            return node;
        }

        function options(){
            return [...select.options].filter(o=>o.value && !o.disabled);
        }

        function name(option){
            return option.dataset.tishTableName ||
                option.textContent.trim();
        }

        function stat(label,value){
            const node=el('div',undefined,'ttp-stat');
            node.append(el('b',String(value)),el('span',label));
            summary.appendChild(node);
        }

        function sync(){
            updateManagement();
            modeBar.querySelectorAll('[data-mode]').forEach(button=>{
                const active=button.dataset.mode===mode;
                button.classList.toggle('active',active);
                button.setAttribute('aria-pressed',String(active));
                button.disabled=mergeBusy ||
                    (button.dataset.mode==='merge' && mergeBlocked);
            });

            groupFields.hidden=mode!=='merge';

            if(mode==='merge'){
                const count=mergeIds.size;
                const capacity=selectedCapacity();

                groupCapacity.textContent=
                    'عدد الطاولات: '+count+' — السعة: '+capacity+' أشخاص';

                const [primaryId]=mergeIds;
                const primary=options().find(o=>o.value===primaryId);
                selection.textContent=primary
                    ? 'المحدد: '+count+' — الطاولة الرئيسية: '+name(primary)
                    : 'اختر الطاولة الرئيسية ثم أضف طاولات متاحة لنفس الطلب';

                confirm.textContent='دمج الطاولات';
                confirm.disabled=count<2 || !fresh || mergeBusy || mergeBlocked;

                grid.querySelectorAll('[data-table-id]').forEach(tile=>{
                    const active=mergeIds.has(tile.dataset.tableId);
                    tile.classList.toggle('selected',active);
                    tile.setAttribute('aria-pressed',String(active));
                });

                return;
            }

            const option=options().find(o=>o.value===chosen);
            confirm.textContent=option?.dataset.groupId ? 'بدء طلب للمجموعة'
                : option?.dataset.occupied==='1' ? 'إضافة طلب للطاولة' : 'بدء طلب طاولة';

            confirm.disabled=!option;

            selection.textContent=option
                ? 'تم تحديد: '+name(option)
                : 'اختر الطاولة';

            grid.querySelectorAll('[data-table-id]').forEach(tile=>{
                const active=tile.dataset.tableId===chosen;
                tile.classList.toggle('selected',active);
                tile.setAttribute('aria-pressed',String(active));
            });
        }

        function render(){
            const rows=options();
            const busy=rows.filter(o=>o.dataset.occupied==='1').length;

            chosen=rows.some(o=>o.value===select.value)
                ? select.value : '';

            grid.replaceChildren();
            summary.replaceChildren();

            stat('إجمالي الطاولات',rows.length);
            stat('متاحة',rows.length-busy);
            stat('جلسة مفتوحة',busy);

            rows.forEach(option=>{
                const occupied=option.dataset.occupied==='1';

                const tile=el('button',undefined,
                    'ttp-table'+(occupied?' occupied':''));

                tile.type='button';
                tile.dataset.tableId=option.value;

                if(option.dataset.groupId){
                    tile.classList.add('grouped');
                }
                tile.innerHTML=icon;

                const number = name(option).match(/\d+/);
                const svg = tile.querySelector('svg');

                if (number && svg) {
                    svg.querySelector('path')?.remove();

                    const text = document.createElementNS(
                        'http://www.w3.org/2000/svg',
                        'text'
                    );

                    text.setAttribute('x','50');
                    text.setAttribute('y','48');
                    text.setAttribute('text-anchor','middle');
                    text.setAttribute('font-size','24');
                    text.setAttribute('font-weight','800');
                    text.setAttribute('fill','currentColor');
                    text.textContent = number[0];

                    svg.appendChild(text);
                }

                tile.append(
                    el('span',name(option),'ttp-name'),
                    el('span',option.dataset.groupId
                        ? '● مجموعة #'+option.dataset.groupId
                        : occupied?'● مشغولة':'● متاحة','ttp-status'),
                    el('span',option.dataset.tishCapacity
                        ? option.dataset.tishCapacity+' أشخاص'
                        : '', 'ttp-capacity')
                );

                tile.disabled=mode==='merge' && occupied;

                tile.addEventListener('click',()=>{
                    if(mergeBusy)return;

                    if(mode==='merge'){
                        if(occupied)return;

                        if(mergeIds.has(option.value)){
                            mergeIds.delete(option.value);
                        }else{
                            mergeIds.add(option.value);
                        }

                        if(!guestsEdited){
                            guests.value=String(Math.max(
                                2,mergeIds.size,Math.min(500,selectedCapacity())
                            ));
                        }
                    }else{
                        chosen=option.value;
                    }

                    sync();
                });

                grid.appendChild(tile);
            });

            if(!rows.length){
                grid.appendChild(el('p','لا توجد طاولات للاختيار.'));
            }

            sync();
        }

        // The hall can be opened on its own or on top of this picker.
        // Reuse the same group reservation and cart selection in both cases.
        window.tishOpenTableMerge=()=>{
            if(!groupConfig || trigger.disabled || select.disabled || mergeBusy || releasing){
                window.tishPosNotice('لا يمكن اختيار الطاولات الآن.');
                return false;
            }
            if(mergeBlocked){
                window.tishPosNotice('حدّث صفحة الكاشير للتحقق من حالة الدمج السابق.');
                return false;
            }
            if(document.querySelector('.rb-order-panel.tish-editing')){
                window.tishPosNotice('اخرج من تعديل الطلب السابق قبل فتح مجموعة جديدة.');
                return false;
            }
            const alreadyOpen=dialog.open;
            if(!alreadyOpen)openPicker(true);
            if(!alreadyOpen || mode!=='merge')setMode('merge');
            dialog.querySelector('.ttp-content').scrollTop=0;
            return dialog.open;
        };

        function openPicker(toolbar){
            if(dialog.open)return;
            if(toolbar ? trigger.disabled : select.disabled)return;

            fromToolbar=toolbar;

            const parent=document.fullscreenElement || document.body;

            if(dialog.parentNode!==parent)parent.appendChild(dialog);

            const style=getComputedStyle(select);
            dialog.style.color=style.color;

            if(style.backgroundColor!=='rgba(0, 0, 0, 0)'
                && style.backgroundColor!=='transparent'){
                dialog.style.backgroundColor=style.backgroundColor;
            }

            render();
            dialog.showModal();
            void refreshTableStatus();
        }

        // Intercept the toolbar button before its old click handler.
        document.addEventListener('click',event=>{
            if(replay)return;

            if(event.target.closest('#rbTableOrderBtn')){
                event.preventDefault();
                event.stopImmediatePropagation();
                openPicker(true);
            }else if(event.target===select && !select.disabled){
                event.preventDefault();
                event.stopImmediatePropagation();
                openPicker(false);
            }
        },true);

        // Prevent the native dropdown from opening on pointer press.
        select.addEventListener('pointerdown',event=>{
            if(replay || select.disabled || event.button!==0)return;

            event.preventDefault();
            event.stopImmediatePropagation();
            openPicker(false);
        },true);

        // Keyboard accessibility.
        select.addEventListener('keydown',event=>{
            if(select.disabled || replay)return;

            if(['Enter',' ','ArrowDown','ArrowUp'].includes(event.key)){
                event.preventDefault();
                event.stopImmediatePropagation();
                openPicker(false);
            }
        },true);

        dialog.querySelector('.ttp-close')
            .addEventListener('click',()=>{
                if(!mergeBusy)dialog.close();
            });

        dialog.addEventListener('cancel',event=>{
            if(mergeBusy)event.preventDefault();
        });

        async function createDiningGroup(){
            if(!groupConfig || mergeBusy || mergeBlocked || !fresh || mergeIds.size<2){
                return;
            }

            const count=Number(guests.value);

            if(mergeIds.size>20){
                groupNotice.textContent='يمكن دمج 20 طاولة كحد أقصى.';
                return;
            }
            if(!Number.isInteger(count) || count<mergeIds.size || count>500){
                groupNotice.textContent='أدخل عدد ضيوف بين '+mergeIds.size+' و500.';
                guests.focus();
                return;
            }

            const available=new Map(options().map(o=>[o.value,o]));
            const selected=Array.from(mergeIds,id=>available.get(id));

            if(selected.some(o=>!o || o.dataset.occupied==='1')){
                groupNotice.textContent='بعض الطاولات غير متاحة.';
                return;
            }

            const ids=selected.map(o=>Number(o.value));

            const groupName=('مجموعة — '+selected.map(name).join(' + '))
                .slice(0,150);

            mergeBusy=true;
            guests.disabled=true;
            groupNotice.textContent='جار إنشاء المجموعة...';

            sync();

            try{
                const url=new URL(groupConfig.dataset.url,location.origin);

                if(url.origin!==location.origin){
                    throw new Error('Invalid endpoint');
                }

                const response=await fetch(url.href,{
                    method:'POST',
                    credentials:'same-origin',
                    redirect:'error',
                    headers:{
                        Accept:'application/json',
                        'Content-Type':'application/json',
                        'X-CSRF-TOKEN':groupConfig.dataset.token
                    },
                    body:JSON.stringify({
                        location_id:Number(groupConfig.dataset.location),
                        name:groupName,
                        table_ids:ids,
                        guest_count:count
                    })
                });

                const result=await response.json();

                if(response.status===422){
                    groupNotice.textContent=Object.values(result.errors||{}).flat()[0]
                        || result.message || 'تحقق من الطاولات وعدد الضيوف.';
                    return;
                }
                if(!response.ok || !result.ok){
                    throw new Error(
                        Object.values(result.errors||{}).flat()[0]
                        || result.message
                        || 'تعذر دمج الطاولات.'
                    );
                }

                // Refresh the local occupancy state for the created group.
                for(const option of selected){
                    option.dataset.occupied='1';
                    option.dataset.groupId=String(result.group_id);

                    if(!option.textContent.includes(result.name)){
                        option.textContent=option.textContent.trim()
                            +' — '+result.name;
                    }
                }

                mode='single';
                mergeIds.clear();

                render();

                chosen=selected[0].value;

                sync();

                const account=new URL(result.account_url,location.origin);

                if(account.origin===location.origin && managementConfig.dataset.canAccount==='1'){
                    groupAccount.href=account.href;
                    groupAccount.hidden=false;
                }

                groupNotice.textContent='تم الدمج. أكّد اختيار '+name(selected[0])+' لبدء طلب واحد للمجموعة.';
                window.dispatchEvent(new CustomEvent('tish:account-refresh'));

            }catch(error){
                // Never blindly repeat a request with an uncertain result.
                mergeBlocked=true;

                groupNotice.textContent=
                    (error.message||'تعذر الاتصال.')
                    +' — حدّث الصفحة وتحقق من حالة الطاولات قبل المحاولة مجددًا.';
            }finally{
                mergeBusy=false;
                guests.disabled=false;
                sync();
                groupNotice.scrollIntoView({block:'nearest'});
            }
        }

        confirm.addEventListener('click',()=>{
            if(mergeBusy)return;

            if(mode==='merge'){
                void createDiningGroup();
                return;
            }

            const option=options().find(o=>o.value===chosen);

            if(!option)return;

            const value=option.value;

            dialog.close();

            if(fromToolbar){
                replay=true;

                try{
                    trigger.click();
                }finally{
                    replay=false;
                }
            }

            if(select.disabled)return;

            select.value=value;

            select.dispatchEvent(new Event('change',{
                bubbles:true
            }));
        });


        const managementConfig=document.getElementById(
            'tishTableManagementConfig'
        );

        const management=document.createElement('section');

        management.className='ttp-management';
        management.hidden=true;

        management.innerHTML=`
            <strong class="ttp-management-title"></strong>
            <div class="ttp-account-totals">
                <div>الإجمالي<strong data-total>—</strong></div>
                <div>المدفوع<strong data-paid>—</strong></div>
                <div>المتبقي<strong data-outstanding>—</strong></div>
            </div>
            <div class="ttp-management-actions">
                <a class="ttp-account-link" target="_blank"
                    rel="noopener">كشف الحساب</a>
                <a class="ttp-print-link" target="_blank"
                    rel="noopener">طباعة الحساب</a>
                <button type="button" class="ttp-release">
                    إخلاء الطاولة
                </button>
            </div>
            <p class="ttp-management-message"
                role="status" style="font-size:12px"></p>
        `;

        grid.after(management);

        const refreshButton=document.createElement('button');

        refreshButton.type='button';
        refreshButton.className='ttp-refresh-status';
        refreshButton.textContent='تحديث حالة الطاولات';

        const hint=dialog.querySelector('.ttp-hint');

        hint.replaceChildren(refreshButton);

        const managementTitle=management.querySelector(
            '.ttp-management-title'
        );
        const accountLink=management.querySelector('.ttp-account-link');
        const release=management.querySelector('.ttp-release');
        const printLink=management.querySelector('.ttp-print-link');
        const message=management.querySelector('.ttp-management-message');

        let fresh=false;
        let refreshing=false;
        let releasing=false;

        let tableStates=new Map();
        let accountKey='';
        let accountVersion=0;

        function endpoint(template,id){
            const url=new URL(
                template.replace('__ID__',encodeURIComponent(id)),
                location.origin
            );

            if(url.origin!==location.origin){
                throw new Error('Invalid endpoint');
            }

            return url.href;
        }

        function setAmount(key,value){
            management.querySelector('[data-'+key+']')
                .textContent=value===null
                    ? '—'
                    : '₪'+(Number(value)/100).toFixed(2);
        }

        function updateManagement(){
            // sync() is also used by the merge picker.
            const state=tableStates.get(String(chosen));

            management.hidden=mode!=='single' ||
                !state?.occupied;

            if(management.hidden){
                accountKey='';
                accountVersion++;
                return;
            }

            const option=options().find(o=>o.value===chosen);
            const cfg=managementConfig.dataset;

            managementTitle.textContent=state.group_id
                ? 'حساب المجموعة المدمجة'
                : 'حساب '+(option?name(option):'الطاولة');

            accountLink.hidden=cfg.canAccount!=='1';

            const url=state.group_id
                ? endpoint(cfg.group,state.group_id)
                : endpoint(cfg.account,chosen);

            accountLink.href=url;
            const printUrl=new URL(url);
            printUrl.searchParams.set('format','thermal');
            printUrl.searchParams.set('width','80');
            printLink.href=printUrl.href;
            printLink.hidden=cfg.canAccount!=='1';

            release.textContent=state.group_id
                ? 'إخلاء المجموعة'
                : 'إخلاء الطاولة';

            release.hidden=cfg.canClose!=='1';

            if(!fresh || releasing)release.disabled=true;

            if(state.group_id){
                message.textContent=
                    'الطاولة ضمن مجموعة. استخدم الحساب الموحد.';
            }

            const key=String(state.session_id)+':'+url;

            if(!fresh || cfg.canAccount!=='1'){
                accountKey='';
                accountVersion++;
                setAmount('total',null);
                setAmount('paid',null);
                setAmount('outstanding',null);
                return;
            }

            if(accountKey===key)return;

            accountKey=key;
            release.disabled=true;

            const version=++accountVersion;

            setAmount('total',null);
            setAmount('paid',null);
            setAmount('outstanding',null);

            fetch(url,{
                credentials:'same-origin',
                cache:'no-store',
                headers:{Accept:'application/json'}
            }).then(async response=>{
                if(!response.ok)throw new Error('HTTP '+response.status);
                return response.json();
            }).then(data=>{
                if(version!==accountVersion || !dialog.open)return;

                setAmount('total',data.total_cents);
                setAmount('paid',data.paid_cents);
                setAmount('outstanding',data.outstanding_cents);

                release.disabled=
                    !fresh || releasing ||
                    data.requires_review ||
                    Number(data.outstanding_cents)>0 ||
                    Number(data.open_orders)>0;

                message.textContent=data.requires_review
                    ? 'الحساب يحتاج مراجعة.'
                    : Number(data.outstanding_cents)>0
                    ? 'يوجد مبلغ متبقٍ على الطاولة.'
                    : Number(data.open_orders)>0
                    ? 'أكمل الطلبات المفتوحة قبل الإخلاء.'
                    : 'الحساب مسدد والطلبات مكتملة.';

            }).catch(()=>{
                if(version!==accountVersion)return;

                release.disabled=true;
                message.textContent='تعذر تحميل الحساب. حدّث الحالة.';
            });
        }

        async function refreshTableStatus(){
            if(refreshing || mergeBusy || releasing || !dialog.open)return;

            refreshing=true;
            fresh=false;
            refreshButton.disabled=true;
            refreshButton.textContent='جار تحديث الطاولات...';

            sync();

            try{
                const response=await fetch(
                    managementConfig.dataset.feed,{
                        credentials:'same-origin',
                        cache:'no-store',
                        headers:{Accept:'application/json'}
                    }
                );

                if(!response.ok)throw new Error('HTTP '+response.status);

                const data=await response.json();

                if(Number(data.location_id)!==Number(managementConfig.dataset.location)){
                    throw new Error('بيانات الفرع غير متطابقة.');
                }
                tableStates=new Map(
                    data.tables.map(t=>[String(t.id),t])
                );

                const oldChoice=chosen;

                for(const option of options()){
                    const state=tableStates.get(option.value);

                    if(!state || !state.active){
                        option.disabled=true;
                        continue;
                    }

                    option.dataset.occupied=state.occupied?'1':'0';
                    option.dataset.groupId=state.group_id||'';
                }

                for(const id of mergeIds){
                    const state=tableStates.get(id);
                    if(!state?.active || state.occupied){
                        mergeIds.delete(id);
                        groupNotice.textContent='تغيّرت حالة بعض الطاولات. راجع الاختيار قبل الدمج.';
                    }
                }
                fresh=true;
                accountKey='';

                render();

                if(options().some(o=>o.value===oldChoice)){
                    chosen=oldChoice;
                }

                sync();

                const newTables=data.tables.filter(t=>
                    t.active &&
                    ![...select.options].some(o=>o.value===String(t.id))
                );

                refreshButton.textContent=newTables.length
                    ? 'تغيرت قائمة الطاولات — حدّث الصفحة'
                    : 'الحالة محدثة — اضغط للتحديث';

            }catch(error){
                fresh=false;
                refreshButton.textContent='تعذر التحديث — أعد المحاولة';
                updateManagement();
            }finally{
                refreshing=false;
                refreshButton.disabled=false;
            }
        }

        refreshButton.addEventListener('click',refreshTableStatus);

        release.addEventListener('click',async()=>{
            const id=chosen;
            const state=tableStates.get(String(id));

            if(!fresh || releasing || !state?.session_id ||
                release.disabled){
                return;
            }

            // The server compares expected_session_id with the current session.
            if(!await window.tishPosAsk(
                state.group_id
                    ? 'هل غادر جميع ضيوف المجموعة؟ سيتم إخلاء جميع الطاولات المرتبطة.'
                    : 'هل غادر الزبائن الطاولة؟ سيتم إغلاق الجلسة مع حفظ جميع الطلبات والفواتير.'
            ) || releasing)return;

            releasing=true;
            release.disabled=true;

            try{
                const response=await fetch(
                    endpoint(managementConfig.dataset.close,id),{
                        method:'POST',
                        credentials:'same-origin',
                        headers:{
                            Accept:'application/json',
                            'Content-Type':'application/json',
                            'X-CSRF-TOKEN':managementConfig.dataset.token
                        },
                        body:JSON.stringify({
                            location_id:Number(managementConfig.dataset.location),
                            guests_departed:true,
                            expected_session_id:state.session_id,
                            close_group:Boolean(state.group_id),
                            expected_group_id:state.group_id||null
                        })
                    }
                );

                const data=await response.json();

                if(!response.ok || !data.ok){
                    throw new Error(
                        Object.values(data.errors||{}).flat()[0]
                        || data.message
                        || 'تعذر إخلاء الطاولة.'
                    );
                }

                message.textContent='تم إخلاء الطاولة بنجاح.';

            }catch(error){
                window.tishPosNotice(
                    (error.message||'تعذر الاتصال.')
                    +' تحقق من الحالة قبل إعادة المحاولة.'
                );
            }finally{
                releasing=false;
                await refreshTableStatus();
            }
        });

        // Refresh periodically while the picker is open.
        setInterval(()=>{
            if(dialog.open && mode==='single' && !mergeBusy){
                void refreshTableStatus();
            }
        },15000);


        console.info('TISH table management V29.12.7.34.1 ready');
    }

    if(document.readyState==='loading'){
        document.addEventListener('DOMContentLoaded',boot,{once:true});
    }else{
        boot();
    }
})();
</script>
