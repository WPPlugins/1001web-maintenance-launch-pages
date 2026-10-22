/* 1001Web Maintenance & Launch Pages - suivi de visite (statistiques). Donnees : mgeniusPage, mgeniusVisitorNonce */
(function() {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', (window.mgeniusPage ? window.mgeniusPage.ajaxUrl : ''), true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.send('action=mgenius_track_visit&nonce=' + mgeniusVisitorNonce);
})();
