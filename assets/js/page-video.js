/* 1001Web Maintenance & Launch Pages - apparition de la video de fond */
(function(){
    var bg = document.querySelector('.mg-video-background');
    if (!bg) return;
    var target = bg.getAttribute('data-mg-target-opacity') || '1';
    var iframe = bg.querySelector('iframe');
    var done = false;
    function reveal(){ if (done) return; done = true; bg.style.opacity = target; }
    if (iframe) {
        iframe.addEventListener('load', function(){ setTimeout(reveal, 500); });
    }
    setTimeout(reveal, 3000); // filet si l'event load ne se déclenche pas
})();
