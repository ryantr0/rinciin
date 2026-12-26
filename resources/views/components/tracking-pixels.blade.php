@php
    $px = \App\Support\RinciinPixels::config();
    $flashPixel = session('rinciin_pixel_event');
    $googlePrimaryId = $px['ga4_measurement_id'] !== '' ? $px['ga4_measurement_id'] : $px['google_ads_id'];
@endphp

@if ($px['meta_pixel_id'] !== '')
    <script>
        !function(f,b,e,v,n,t,s)
        {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};
        if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
        n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t,s)}(window, document,'script',
        'https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', @js($px['meta_pixel_id']));
        fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ $px['meta_pixel_id'] }}&ev=PageView&noscript=1" alt=""></noscript>
@endif

@if ($googlePrimaryId !== '')
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $googlePrimaryId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        @if ($px['ga4_measurement_id'] !== '')
            gtag('config', @js($px['ga4_measurement_id']));
        @endif
        @if ($px['google_ads_id'] !== '')
            gtag('config', @js($px['google_ads_id']));
        @endif
    </script>
@endif

@if ($px['tiktok_pixel_id'] !== '')
    <script>
        !function (w, d, t) {
            w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];
            ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"];
            ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};
            for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);
            ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};
            ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};
            ttq.load(@js($px['tiktok_pixel_id']));
            ttq.page();
        }(window, document, 'ttq');
    </script>
@endif

<script>
    window.__rinciinPixelConfig = @js($px);
    window.rinciinTrackEvent = function (eventName, params) {
        var cfg = window.__rinciinPixelConfig || {};
        var data = (params && typeof params === 'object') ? Object.assign({}, params) : {};
        var eventId = data.event_id ? String(data.event_id) : '';
        delete data.event;

        if (typeof window.fbq === 'function' && cfg.meta_pixel_id) {
            var metaPayload = {};
            if (data.value !== undefined) metaPayload.value = Number(data.value) || 0;
            if (data.currency) metaPayload.currency = String(data.currency);
            if (data.content_name) metaPayload.content_name = String(data.content_name);
            if (data.method) metaPayload.method = String(data.method);
            if (eventId) {
                window.fbq('track', eventName, metaPayload, { eventID: eventId });
            } else {
                window.fbq('track', eventName, metaPayload);
            }
        }

        if (typeof window.gtag === 'function') {
            if (cfg.ga4_measurement_id) {
                var gaEventMap = {
                    CompleteRegistration: 'sign_up',
                    ViewContent: 'view_item',
                    InitiateCheckout: 'begin_checkout',
                    Purchase: 'purchase',
                };
                var gaName = gaEventMap[eventName] || eventName;
                var gaPayload = {};
                if (data.value !== undefined) gaPayload.value = Number(data.value) || 0;
                if (data.currency) gaPayload.currency = String(data.currency);
                if (data.content_name) gaPayload.item_name = String(data.content_name);
                if (data.method) gaPayload.method = String(data.method);
                if (eventId && gaName === 'purchase') gaPayload.transaction_id = eventId;
                window.gtag('event', gaName, gaPayload);
            }

            if (cfg.google_ads_id) {
                if (eventName === 'CompleteRegistration' && cfg.google_ads_signup_label) {
                    window.gtag('event', 'conversion', {
                        send_to: cfg.google_ads_id + '/' + cfg.google_ads_signup_label,
                    });
                }
                if (eventName === 'Purchase' && cfg.google_ads_purchase_label) {
                    window.gtag('event', 'conversion', {
                        send_to: cfg.google_ads_id + '/' + cfg.google_ads_purchase_label,
                        value: Number(data.value) || 0,
                        currency: String(data.currency || 'IDR'),
                        transaction_id: eventId,
                    });
                }
            }
        }

        if (window.ttq && typeof window.ttq.track === 'function' && cfg.tiktok_pixel_id) {
            var ttEventName = eventName === 'Purchase' ? 'CompletePayment' : eventName;
            var ttPayload = {};
            if (data.value !== undefined) ttPayload.value = Number(data.value) || 0;
            if (data.currency) ttPayload.currency = String(data.currency);
            if (data.content_name) ttPayload.content_name = String(data.content_name);
            if (eventId) ttPayload.event_id = eventId;
            window.ttq.track(ttEventName, ttPayload);
        }
    };
</script>

@if (!empty($flashPixel) && is_array($flashPixel) && !empty($flashPixel['event']))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var ev = @js($flashPixel);
            window.rinciinTrackEvent?.(ev.event, ev);
        });
    </script>
@endif
