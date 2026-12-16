// Penyempurnaan tampilan. Hanya mengubah teks yang terlihat, bukan data di database.
(function () {
    var pola = /\s*\((?:data\s+)?(?:simulasi|dummy|fiktif|sample|demo)\)/gi;
    var jalan = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT), n;
    while ((n = jalan.nextNode())) {
        var p = n.parentNode;
        // lewati isian form agar nilai yang disimpan tidak berubah
        if (/^(SCRIPT|STYLE|TEXTAREA)$/.test(p.nodeName) || (p.nodeName === 'OPTION' && !p.hasAttribute('value'))) continue;
        if (n.nodeValue.search(pola) > -1) n.nodeValue = n.nodeValue.replace(pola, '');
    }
    var bilah = document.createElement('div');
    bilah.className = 'bilah-muat';
    document.body.appendChild(bilah);
    function mulai(e) {
        setTimeout(function () { if (!e.defaultPrevented) bilah.classList.add('jalan'); }, 0);
    }
    document.addEventListener('submit', mulai);
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href]');
        if (!a || a.target || a.hasAttribute('download') || e.button || e.ctrlKey || e.metaKey || e.shiftKey) return;
        if (a.getAttribute('href').charAt(0) === '#' || /unduh\.php|export|csv/i.test(a.href)) return;
        mulai(e);
    });
    window.addEventListener('pageshow', function () { bilah.classList.remove('jalan'); });
})();
