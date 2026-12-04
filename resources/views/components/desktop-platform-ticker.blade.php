<div class="hidden lg:flex items-center h-8 shrink-0 px-2 overflow-hidden rinciin-desktop-ticker"
     aria-label="Platform didukung: ShopeeFood, GrabFood, GoFood, Maxim Food">
    <div class="rinciin-marquee-mask w-full overflow-hidden">
        <div class="rinciin-marquee-track items-center gap-10">
            @for ($copy = 0; $copy < 8; $copy++)
                <div class="flex items-center gap-10 pr-10 shrink-0" @if ($copy > 0) aria-hidden="true" @endif>
                    <img src="/images/platforms/shopeefood_full.svg"
                         alt="{{ $copy === 0 ? 'ShopeeFood' : '' }}"
                         class="h-[21px] w-auto object-contain rinciin-ticker-logo shrink-0">

                    <img src="/images/platforms/grabfood_green.png"
                         alt="{{ $copy === 0 ? 'GrabFood' : '' }}"
                         class="h-[11px] w-auto object-contain rinciin-ticker-logo shrink-0">

                    <img src="/images/platforms/Gofood_logo.svg"
                         alt="{{ $copy === 0 ? 'GoFood' : '' }}"
                         class="h-[13px] w-auto object-contain rinciin-ticker-logo shrink-0">

                    <img src="/images/platforms/maxim_clean.svg"
                         alt="{{ $copy === 0 ? 'Maxim Food' : '' }}"
                         class="h-[13px] w-auto object-contain rinciin-ticker-logo shrink-0">
                </div>
            @endfor
        </div>
    </div>
</div>
