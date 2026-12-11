
(function () {
    'use strict';

    const cache = new Map();
    const registered = new WeakSet();
    const selector =
        '.tish-circle-image img.tish-photo-cutout';

    let completed = 0;
    let failed = 0;
    let pending = false;

    function analyze(img) {

        const key = img.currentSrc || img.src;

        if (cache.has(key)) return cache.get(key);

        const ratio = 128 / Math.max(
            img.naturalWidth, img.naturalHeight
        );

        const w = Math.max(1,
            Math.round(img.naturalWidth * ratio));

        const h = Math.max(1,
            Math.round(img.naturalHeight * ratio));

        const canvas = document.createElement('canvas');

        canvas.width = w;
        canvas.height = h;

        const ctx = canvas.getContext('2d', {
            willReadFrequently:true
        });

        ctx.drawImage(img,0,0,w,h);

        const pixels = ctx.getImageData(0,0,w,h).data;

        let bottom = -1;
        let left = w;
        let right = -1;

        for(let y=0;y<h;y++){
            for(let x=0;x<w;x++){
                if(pixels[(y*w+x)*4+3] >= 150){
                    bottom = Math.max(bottom,y);
                    left = Math.min(left,x);
                    right = Math.max(right,x);
                }
            }
        }

        if(bottom < 0 || right <= left) return null;

        let baseLeft = w;
        let baseRight = -1;

        const band = Math.max(3,Math.round(h*.09));

        for(let y=Math.max(0,bottom-band);y<=bottom;y++){
            for(let x=0;x<w;x++){
                if(pixels[(y*w+x)*4+3] >= 150){
                    baseLeft = Math.min(baseLeft,x);
                    baseRight = Math.max(baseRight,x);
                }
            }
        }

        if(baseRight <= baseLeft){
            baseLeft = left;
            baseRight = right;
        }

        const result = {
            x:(baseLeft+baseRight+1)/(2*w),
            y:(bottom+1)/h,
            width:(baseRight-baseLeft+1)/w
        };

        cache.set(key,result);

        return result;
    }

    function apply(img){

        if(!img.complete || !img.naturalWidth) return;

        const stage = img.closest('.tish-circle-image');

        if(!stage) return;

        try{

            const data = analyze(img);

            if(!data) return;

            const sw = stage.clientWidth;
            const sh = stage.clientHeight;

            if(!sw || !sh) return;

            const scale = Math.min(
                sw/img.naturalWidth,
                sh/img.naturalHeight
            );

            const iw = img.naturalWidth*scale;
            const ih = img.naturalHeight*scale;

            const x = (sw-iw)/2 + data.x*iw;
            const y = sh-ih + data.y*ih;

            const width = data.width*iw;

            stage.style.setProperty(
                '--contact-x',(x/sw*100)+'%'
            );

            stage.style.setProperty(
                '--contact-y',(Math.min(sh-2,y)/sh*100)+'%'
            );

            stage.style.setProperty(
                '--contact-width',
                Math.min(85,width/sw*100*.94)+'%'
            );

            stage.style.setProperty(
                '--ambient-width',
                Math.min(94,width/sw*100*1.22)+'%'
            );

            if(stage.dataset.shadowReady !== '1'){
                completed++;
            }

            stage.dataset.shadowReady = '1';

        }catch(error){
            delete stage.dataset.shadowReady;
            failed++;
        }
    }

    function scan(){

        document.querySelectorAll(selector).forEach(img=>{

            if(!registered.has(img)){
                registered.add(img);
                img.addEventListener('load',()=>apply(img));
            }

            apply(img);
        });
    }

    function schedule(){

        if(pending) return;

        pending = true;

        requestAnimationFrame(()=>{
            pending = false;
            scan();
        });
    }

    function init(){

        scan();

        const observer = new MutationObserver(schedule);

        observer.observe(document.body,{
            childList:true,
            subtree:true
        });

        window.addEventListener('resize',schedule);
        window.addEventListener('pageshow',schedule);

        window.TishSmartShadow = {
            status:()=>({
                prepared:completed,
                failed,
                cached:cache.size,
                visible:document.querySelectorAll(
                    '[data-shadow-ready="1"]'
                ).length
            })
        };
    }

    if(document.readyState==='loading'){
        document.addEventListener('DOMContentLoaded',init);
    }else{
        init();
    }

})();
