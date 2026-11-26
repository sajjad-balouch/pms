{{-- Missing upload (404) ho to toota icon ki jagah placeholder dikhe. <head> mein sab se pehle rakhein taa-ke shuru ki images bhi pakri jayen. --}}
<script>
(function () {
    var ph = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600">' +
        '<rect width="800" height="600" fill="#1e293b"/>' +
        '<g fill="none" stroke="#64748b" stroke-width="14" stroke-linejoin="round" stroke-linecap="round">' +
        '<path d="M290 330 400 240 510 330"/><path d="M315 310v90h170v-90"/><path d="M375 400v-50h50v50"/></g>' +
        '<text x="400" y="460" fill="#94a3b8" font-family="Arial,sans-serif" font-size="30" text-anchor="middle">Photo not available</text>' +
        '</svg>'
    );
    document.addEventListener('error', function (e) {
        var img = e.target;
        if (!img || img.tagName !== 'IMG' || img.dataset.imgFallback) return;
        // Sirf apni site ki images; bahar ki (avatars waghera) ko na chheren
        try { if (new URL(img.currentSrc || img.src, location.href).origin !== location.origin) return; } catch (_) { return; }
        img.dataset.imgFallback = '1';
        img.removeAttribute('srcset');
        img.src = ph;
    }, true);
})();
</script>
