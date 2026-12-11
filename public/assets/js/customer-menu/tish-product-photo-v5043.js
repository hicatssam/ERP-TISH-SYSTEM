
(function(){

    'use strict';

    const mq = matchMedia('(max-width:600px)');

    const selector =
        ':is(#productGrid,#featuredSection) '+
        '.tish-circle-card .tish-circle-image img';

    const cache = new Map();
    const originals = new WeakMap();
    const busy = new WeakSet();

    let scheduled = false;

    function load(url){

        return new Promise((resolve,reject)=>{

            const img = new Image();

            img.crossOrigin = 'anonymous';

            img.onload = ()=>resolve(img);
            img.onerror = reject;

            img.src = url;
        });
    }

    function analyze(img){

        const scale = Math.min(
            1,640/Math.max(
                img.naturalWidth,
                img.naturalHeight
            )
        );

        const canvas = document.createElement('canvas');

        canvas.width = Math.max(
            1,Math.round(img.naturalWidth*scale)
        );

        canvas.height = Math.max(
            1,Math.round(img.naturalHeight*scale)
        );

        const ctx = canvas.getContext('2d',{
            willReadFrequently:true
        });

        ctx.drawImage(
            img,0,0,canvas.width,canvas.height
        );

        const w = canvas.width;
        const h = canvas.height;

        const pixels = ctx.getImageData(0,0,w,h);

        const data = pixels.data;

        let transparent = 0;
        let opaque = 0;
        let red = 0;

        let left=w,right=-1,top=h,bottom=-1;

        for(let y=0;y<h;y++){

            for(let x=0;x<w;x++){

                const i=(y*w+x)*4;

                if(data[i+3]<40){

                    transparent++;
                    continue;
                }

                opaque++;

                const r=data[i];
                const g=data[i+1];
                const b=data[i+2];

                if(
                    r>70 &&
                    r>g*2.3 &&
                    r>b*2 &&
                    g<85
                ){

                    red++;
                }

                left=Math.min(left,x);
                right=Math.max(right,x);
                top=Math.min(top,y);
                bottom=Math.max(bottom,y);
            }
        }

        if(right<left || bottom<top){

            return null;
        }

        return {

            canvas,ctx,pixels,w,h,

            transparent:transparent/(w*h),

            redRatio:red/Math.max(1,opaque),

            bounds:{
                left,right,top,bottom
            }
        };
    }

    function crop(result){

        const b=result.bounds;

        const pad=5;

        const x=Math.max(0,b.left-pad);
        const y=Math.max(0,b.top-pad);

        const right=Math.min(
            result.w,b.right+pad+1
        );

        const bottom=Math.min(
            result.h,b.bottom+pad+1
        );

        const canvas=document.createElement('canvas');

        canvas.width=right-x;
        canvas.height=bottom-y;

        canvas.getContext('2d').drawImage(

            result.canvas,

            x,y,canvas.width,canvas.height,

            0,0,canvas.width,canvas.height
        );

        return canvas.toDataURL('image/png');
    }

    async function resolvePhoto(product){

        const urls=[
            product.cutoutImage,
            product.image
        ].filter(Boolean);

        const unique=[...new Set(urls)];

        const key=unique.join('|');

        if(!key)return null;

        if(cache.has(key))return cache.get(key);

        const promise=(async()=>{

            const candidates=[];

            for(const url of unique){

                try{

                    const img=await load(url);
                    const result=analyze(img);

                    if(result){

                        candidates.push({
                            url,result
                        });
                    }

                }catch(error){

                    // Keep existing image on failure.
                }
            }

            const clean=candidates.filter(
                c=>c.result.transparent>.03 &&
                   c.result.redRatio<.45
            );

            clean.sort((a,b)=>
                a.result.redRatio-b.result.redRatio
            );

            if(clean.length){

                return {
                    src:crop(clean[0].result),
                    type:'clean-cutout'
                };
            }

            // Never erase red pixels blindly:
            // a cola can or red packaging may be the product.

            return null;

        })();

        cache.set(key,promise);

        return promise;
    }

    async function fit(img){

        if(!mq.matches || !img.isConnected)return;

        if(
            busy.has(img) ||
            img.dataset.tishCleanPhoto==='1'
        )return;

        const card=img.closest('.tish-circle-card');

        const id=card?.dataset.id;

        const product=window.CustomerMenu?.product(id);

        if(!product)return;

        busy.add(img);

        try{

            const clean=await resolvePhoto(product);

            if(!clean || !mq.matches || !img.isConnected){

                return;
            }

            originals.set(img,{
                src:img.getAttribute('src'),
                className:img.className
            });

            img.classList.remove('tish-photo-source');

            img.classList.add('tish-photo-cutout');

            img.dataset.tishCleanPhoto='1';

            img.src=clean.src;

        }finally{

            busy.delete(img);
        }
    }

    function scan(){

        document.querySelectorAll(selector)
            .forEach(img=>{

                if(!mq.matches){

                    const old=originals.get(img);

                    if(old){

                        img.src=old.src;
                        img.className=old.className;

                        delete img.dataset.tishCleanPhoto;

                        originals.delete(img);
                    }

                    return;
                }

                fit(img);
            });
    }

    function schedule(){

        if(scheduled)return;

        scheduled=true;

        requestAnimationFrame(()=>{

            scheduled=false;
            scan();
        });
    }

    function start(){

        new MutationObserver(schedule)
            .observe(document.body,{
                childList:true,
                subtree:true
            });

        mq.addEventListener('change',schedule);

        window.addEventListener('resize',schedule,{
            passive:true
        });

        schedule();

        console.info(
            'TISH PRODUCT PHOTO V5043 ACTIVE'
        );
    }

    if(document.readyState==='loading'){

        document.addEventListener(
            'DOMContentLoaded',start,{once:true}
        );

    }else{

        start();
    }

})();
