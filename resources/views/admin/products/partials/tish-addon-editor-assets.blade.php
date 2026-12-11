
<style id="tish-visual-editor-v485">

#tishAddonManager {
    --tve-brand:#871235;
    --tve-border:#e7d9de;
}

#tishAddonManager h3 {
    font-size:1.15rem;
    font-weight:800;
    line-height:1.6;
}

#tishAddonManager form label {
    display:block;
    font-size:.85rem;
    font-weight:600;
    line-height:1.75;
    min-width:0;
}

#tishAddonManager form :is(
    input:not([type=checkbox]):not([type=range]),
    select
) {
    display:block;
    width:100%;
    box-sizing:border-box;
    min-height:44px;
    padding:10px 12px;
    margin-top:6px;
    background:#fff;
    border:1px solid var(--tve-border);
    border-radius:10px;
    color:inherit;
    font:inherit;
    outline:none;
}

#tishAddonManager form :is(input,select):focus-visible {
    border-color:var(--tve-brand);
    outline:2px solid #87123522;
}

#tishAddonManager form input[type=file] {
    font-size:12px;
    padding:8px;
}

#tishAddonManager form input[type=file]::file-selector-button {
    background:#f7e8ee;
    color:var(--tve-brand);
    border:0;
    border-radius:6px;
    padding:8px 10px;
    cursor:pointer;
}

#tishAddonManager details {
    border-radius:10px;
}

#tishAddonManager summary {
    padding:9px 0;
    cursor:pointer;
    font-weight:700;
}

#tishAddonManager [hidden] {
    display:none!important;
}

.tve-editor {
    margin:18px 0;
    border:1px solid var(--tve-border);
    border-radius:15px;
    padding:16px;
    background:#faf7f8;
}

.tve-editor-title {
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    justify-content:space-between;
    gap:8px;
    margin-bottom:15px;
}

.tve-editor-title small,
.tve-controls small,
.tve-preview-note {
    color:#85737b;
    font-size:11px;
    line-height:1.7;
}

.tve-layout {
    display:grid;
    grid-template-columns:minmax(0,1fr) minmax(0,1fr);
    gap:20px;
    align-items:start;
}

.tve-stage {
    position:relative;
    isolation:isolate;
    width:100%;
    max-width:340px;
    aspect-ratio:1;
    margin:0 auto;
    background:#f1e3cd;
    border-radius:13px;
    direction:ltr;
    overflow:hidden;
}

.tve-paper-disc {
    position:absolute;
    inset:7%;
    border-radius:50%;
    background:#b9190e;
}

.tve-base {
    position:absolute;
    width:72%;
    height:72%;
    left:14%;
    top:14%;
    object-fit:contain;
    pointer-events:none;
    user-select:none;
}

.tve-placeholder {
    position:absolute;
    inset:0;
    display:grid;
    place-items:center;
    color:#fff4df;
    font-size:14px;
}

.tve-layer {
    position:absolute;
    z-index:5;
    border:1px dashed white;
    outline:1px solid #871235;
    cursor:move;
    box-sizing:border-box;
    touch-action:none;
    user-select:none;
}

.tve-layer img {
    width:100%;
    height:100%;
    object-fit:contain;
    pointer-events:none;
}

.tve-corner {
    position:absolute;
    width:7px;
    height:7px;
    background:white;
    border:1px solid #871235;
    box-sizing:border-box;
    pointer-events:none;
}

.tve-corner.top-start {
    top:-3px;
    left:-3px;
}

.tve-corner.top-end {
    top:-3px;
    right:-3px;
}

.tve-corner.bottom-start {
    bottom:-3px;
    left:-3px;
}

.tve-corner.resize {
    bottom:-6px;
    right:-6px;
    width:13px;
    height:13px;
    cursor:nwse-resize;
    pointer-events:auto;
    touch-action:none;
}

.tve-controls {
    display:grid;
    gap:12px;
}

#tishAddonManager .tve-controls input[type=range] {
    display:block;
    width:100%;
    accent-color:var(--tve-brand);
    cursor:pointer;
    margin:7px 0;
}

.tve-controls label span {
    float:left;
    color:var(--tve-brand);
    font-variant-numeric:tabular-nums;
}

.tve-price-summary {
    background:#fff;
    border:1px solid var(--tve-border);
    border-radius:12px;
    padding:13px;
}

.tve-price-summary>div {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    padding:7px 0;
    font-size:12px;
}

.tve-price-summary .tve-total {
    border-top:1px solid var(--tve-border);
    margin-top:5px;
    padding-top:12px;
    color:var(--tve-brand);
    font-size:14px;
}

.tve-preview-note {
    margin-top:10px;
}

@media(max-width:700px){

    .tve-layout {
        grid-template-columns:minmax(0,1fr);
        gap:16px;
    }

    .tve-editor {
        padding:12px;
    }

}

</style>

<script>
(()=>{
    'use strict';

    const money=value=>Number(value).toLocaleString(
        'en-US',{
            maximumFractionDigits:2
        }
    )+' ₪';

    document.querySelectorAll('[data-tve-editor]')
        .forEach(editor=>{

        const form=editor.closest('form');

        if(!form)return;

        const $=selector=>editor.querySelector(selector);
        const field=name=>form.elements.namedItem(name);

        const stage=$('[data-tve-stage]');
        const layer=$('[data-tve-layer]');
        const layerImage=$('[data-tve-image]');
        const baseImage=$('[data-tve-base]');
        const placeholder=$('[data-tve-placeholder]');

        const keys=['x','y','width','height'];

        if(!keys.every(key=>field(key)))return;

        let baseObjectUrl=null;
        let layerObjectUrl=null;

        function setBase(src){

            if(!src)return;

            baseImage.hidden=false;
            placeholder.hidden=true;
            baseImage.src=src;
        }

        baseImage.addEventListener('error',()=>{

            baseImage.hidden=true;
            placeholder.hidden=false;
        });

        // Read the original product image from its existing edit form.
        // Never change or submit that form.

        const target=new URL(
            editor.dataset.productAction,location.origin
        ).pathname;

        const originalForm=Array.from(document.forms)
            .find(candidate=>
                candidate!==form
                && new URL(
                    candidate.action,location.origin
                ).pathname===target
            );

        const productImages=originalForm
            ? Array.from(originalForm.querySelectorAll('img[src]'))
            : [];

        const usableImages=productImages.filter(img=>
            !img.closest('button')
            && (img.getAttribute('src')||'').trim()
        );

        if(usableImages.length===1){

            setBase(
                usableImages[0].currentSrc
                ||usableImages[0].src
            );
        }

        $('[data-tve-reference]')
            .addEventListener('change',event=>{

            const file=event.target.files?.[0];

            if(!file)return;

            if(baseObjectUrl)URL.revokeObjectURL(baseObjectUrl);

            baseObjectUrl=URL.createObjectURL(file);

            setBase(baseObjectUrl);
        });

        const savedLayer=form.querySelector(
            'img[alt="الطبقة الحالية"]'
        );

        function showLayer(src){

            if(!src){

                layer.hidden=true;
                return;
            }

            layerImage.src=src;
            layer.hidden=false;
        }

        if(savedLayer)showLayer(savedLayer.src);

        field('layer')?.addEventListener('change',event=>{

            const file=event.target.files?.[0];

            if(layerObjectUrl){

                URL.revokeObjectURL(layerObjectUrl);
                layerObjectUrl=null;
            }

            if(!file){

                showLayer(savedLayer?.src||'');
                return;
            }

            layerObjectUrl=URL.createObjectURL(file);

            showLayer(layerObjectUrl);
        });

        layerImage.addEventListener('error',()=>{

            layer.hidden=true;
        });

        const clamp=(n,min,max)=>Math.min(
            max,Math.max(min,n)
        );

        const read=key=>{

            const number=Number(field(key).value);

            return Number.isFinite(number)?number:0;
        };

        const round=n=>Math.round(n*10)/10;

        function paint(values){

            let width=round(clamp(values.width,1,100));
            let height=round(clamp(values.height,1,100));

            let x=round(clamp(values.x,0,100-width));
            let y=round(clamp(values.y,0,100-height));

            const state={x,y,width,height};

            for(const key of keys){

                field(key).value=state[key];

                const range=$(
                    `[data-tve-range="${key}"]`
                );

                if(range){

                    range.value=state[key];
                }
            }

            layer.style.left=x+'%';
            layer.style.top=y+'%';
            layer.style.width=width+'%';
            layer.style.height=height+'%';

            $('[data-tve-width-value]').textContent=width+'%';

            $('[data-tve-height-value]').textContent=height+'%';
        }

        function current(){

            return Object.fromEntries(
                keys.map(key=>[key,read(key)])
            );
        }

        keys.forEach(key=>{

            const range=$(
                `[data-tve-range="${key}"]`
            );

            range.addEventListener('input',()=>{

                paint({
                    ...current(),
                    [key]:Number(range.value)
                });
            });

            field(key).addEventListener('change',()=>{

                paint(current());
            });
        });

        $('[data-tve-reset]')
            .addEventListener('click',()=>{

            paint({
                x:15,
                y:40,
                width:70,
                height:15
            });
        });

        let drag=null;

        layer.addEventListener('pointerdown',event=>{

            if(!event.isPrimary)return;

            if(event.pointerType==='mouse'
                &&event.button!==0)return;

            event.preventDefault();

            const rect=stage.getBoundingClientRect();

            if(!rect.width||!rect.height)return;

            drag={
                pointer:event.pointerId,
                startX:event.clientX,
                startY:event.clientY,
                width:rect.width,
                height:rect.height,
                values:current(),
                resize:!!event.target.closest(
                    '[data-tve-resize]'
                )
            };

            layer.setPointerCapture(event.pointerId);
        });

        layer.addEventListener('pointermove',event=>{

            if(!drag||drag.pointer!==event.pointerId)return;

            const dx=(
                event.clientX-drag.startX
            )/drag.width*100;

            const dy=(
                event.clientY-drag.startY
            )/drag.height*100;

            const values={...drag.values};

            if(drag.resize){

                values.width=clamp(
                    values.width+dx,1,100-values.x
                );

                values.height=clamp(
                    values.height+dy,1,100-values.y
                );

            }else{

                values.x+=dx;
                values.y+=dy;
            }

            paint(values);
        });

        ['pointerup','pointercancel','lostpointercapture']
            .forEach(name=>layer.addEventListener(
                name,()=>{drag=null}
            ));

        function updatePrice(){

            const raw=editor.dataset.basePrice;

            const base=raw===''?NaN:Number(raw);

            const priceField=field('price_delta');

            const extra=priceField?.value===''
                ?NaN:Number(priceField?.value);

            $('[data-tve-original]').textContent=
                Number.isFinite(base)?money(base):'—';

            $('[data-tve-extra]').textContent=
                Number.isFinite(extra)?money(extra):'—';

            $('[data-tve-total]').textContent=
                Number.isFinite(base)&&Number.isFinite(extra)
                    ?money(base+extra)
                    :'—';
        }

        field('price_delta')?.addEventListener(
            'input',updatePrice
        );

        paint(current());
        updatePrice();

    });

})();
</script>

