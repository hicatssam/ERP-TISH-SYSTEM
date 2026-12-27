// Counts down to the new year under the greeting on the home page, then says the year.
(()=>{
    'use strict';
    const start=()=>{
        const line=document.querySelector('[data-season-midnight]');
        if(!line)return;
        const english=document.documentElement.lang.toLowerCase().startsWith('en');
        const midnight=Number(line.dataset.seasonMidnight)*1000;
        const box=(value,label)=>{
            const part=document.createElement('span'),number=document.createElement('b');
            number.textContent=String(value).padStart(2,'0');
            part.append(number,' '+label);
            return part;
        };
        let timer=0;
        const paint=()=>{
            const left=Math.floor((midnight-Date.now())/60000);
            if(left<0||midnight-Date.now()<=0){line.textContent=line.dataset.seasonAfter;clearInterval(timer);return;}
            const days=Math.floor(left/1440),hours=Math.floor(left%1440/60),minutes=left%60;
            const caption=document.createElement('small');
            caption.textContent=line.dataset.seasonLeft;
            const parts=[box(days,english?'d':'يوم'),box(hours,english?'h':'ساعة'),box(minutes,english?'m':'دقيقة')];
            line.replaceChildren(...(english?[...parts,caption]:[caption,...parts]));
        };
        line.classList.add('season-count');
        timer=setInterval(paint,15000);
        paint();
    };
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
