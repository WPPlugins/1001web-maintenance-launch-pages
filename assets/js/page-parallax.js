/* 1001Web Maintenance & Launch Pages - effet de parallaxe. Donnees : window.mgeniusParallax */
(function() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    var body = document.body;
    var container = document.getElementById('mg-main-content');
    var intensity = (window.mgeniusParallax ? window.mgeniusParallax.intensity : 50) / 100;
    var maxMove = 20 * intensity;

    body.classList.add('mg-parallax-enabled');

    document.addEventListener('mousemove', function(e) {
        var x = (e.clientX / window.innerWidth - 0.5) * 2;
        var y = (e.clientY / window.innerHeight - 0.5) * 2;

        if (container) {
            container.style.transform = 'translate(' + (x * maxMove * -0.5) + 'px, ' + (y * maxMove * -0.5) + 'px)';
        }

        var bg = document.querySelector('.maintenance-wrapper');
        if (bg) {
            bg.style.backgroundPosition = (50 + x * maxMove) + '% ' + (50 + y * maxMove) + '%';
        }
    });
})();
