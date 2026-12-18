{{-- Google Tag Manager --}}
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-PCN9L82G');</script>

{{-- Google Analytics (GA4) --}}
<script async src="https://www.googletagmanager.com/gtag/js?id=G-PSTRQ3WEZ6"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'G-PSTRQ3WEZ6');
    gtag('config', 'AW-18143113249');
</script>

{{-- TikTok Pixel

     JANGAN menulis ulang baris ttq.setAndDefer. Salin apa adanya dari TikTok
     Events Manager kalau suatu saat perlu diperbarui.

     Potongan ini sempat terpasang dalam bentuk yang sudah berubah satu baris:
     antreannya ditumpuk ke ttq._i, bukan ke ttq sendiri. Padahal _i milik
     TikTok untuk antrean per-pixel dan diisi ttq.load() dengan sebuah objek,
     bukan array — sehingga ttq.page() di bawah memanggil .push pada objek dan
     melempar "t._i.push is not a function" di setiap halaman.

     Akibatnya tidak kelihatan dari mana pun kecuali konsol: ttq.load() tetap
     berhasil menyisipkan events.js, jadi TikTok tetap melaporkan pixelnya
     terpasang, sementara tidak ada satu pun event yang pernah terkirim.

     Dijaga PelacakanTest. --}}
<script>
!function (w, d, t) {
    w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var i=document.createElement("script");i.type="text/javascript",i.async=!0,i.src=r+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(i,a)};
    ttq.load('D8PUC6BC77UCDHMP6ANG');
    ttq.page();
}(window, document, 'ttq');
</script>

{{-- Meta/Facebook Pixel --}}
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '1983936778871947');
fbq('track', 'PageView');
</script>
<noscript>
    <img height="1" width="1" style="display:none"
         src="https://www.facebook.com/tr?id=1983936778871947&ev=PageView&noscript=1">
</noscript>

{{-- Google Tag Manager (noscript fallback) --}}
<noscript>
    <iframe src="https://www.googletagmanager.com/ns.html?id=GTM-PCN9L82G"
            height="0" width="0" style="display:none;visibility:hidden"></iframe>
</noscript>
