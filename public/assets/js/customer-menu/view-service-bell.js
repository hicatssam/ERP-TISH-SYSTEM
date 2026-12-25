// TISH-SERVICE-BELL-V145
(function(){

    const dialog=document.getElementById('tvpDialog');
    const bell=dialog?.querySelector('.tvp-bell');

    if(!dialog||!bell)return;

    const sound=new Audio(
        '/assets/tish-paper/intro/service-bell.mp3?v=145'
    );

    // 200 KB: fetched only when the bell really rings.
    sound.preload='none';
    sound.volume=0.45;

    let timer;

    function stop(){
        clearTimeout(timer);
        sound.pause();
        sound.currentTime=0;
    }

    function ring(){
        if(!dialog.open||document.hidden)return;

        stop();

        sound.play().then(()=>{
            if(!dialog.open||document.hidden){
                stop();
                return;
            }

            timer=setTimeout(stop,1800);

        }).catch(()=>{});
    }

    bell.addEventListener('animationstart',ring);
    bell.addEventListener('animationiteration',ring);

    dialog.addEventListener('close',stop);

    dialog.addEventListener('pointerdown',event=>{
        if(!event.target.closest('button')){
            ring();
        }
    });

    document.addEventListener('visibilitychange',()=>{
        if(document.hidden)stop();
    });

})();
