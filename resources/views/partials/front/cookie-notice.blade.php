{{--
    Pemberitahuan cookie.

    Muncul sekali per peramban, sampai pembeli menekan "Setuju". Yang disetujui
    adalah cookie NON-ESENSIAL — di situs ini hanya cookie zona pengiriman
    (`iksan_zona`) yang mengingat negara pilihan pembeli. Cookie esensial (sesi,
    CSRF, bahasa) tetap tertulis tanpa persetujuan: tanpa itu situs tidak dapat
    berjalan, dan meminta izin untuk sesuatu yang wajib ada hanya membingungkan.

    Tombolnya memakai `data-aksi`, bukan `onclick=`: CSP situs ini tidak memuat
    'unsafe-inline', sehingga atribut onclick tidak pernah dijalankan.
--}}
<div id="cookie-notice"
     class="fixed inset-x-3 bottom-[calc(var(--h-navbawah,64px)+12px)] z-40 hidden lg:inset-x-auto lg:bottom-4 lg:left-4 lg:right-auto lg:max-w-sm"
     role="region"
     aria-label="{{ __('site.cookie.title') }}">

    <div class="plate p-3">
        <p class="text-xs leading-relaxed text-muted">
            {{ __('site.cookie.body_short') }}
            <a href="{{ route('front.pages.show', 'privacy-policy') }}"
               class="underline underline-offset-2 hover:text-ink">
                {{ __('site.cookie.learn_more_privacy') }}
            </a>
        </p>

        <div class="mt-2.5 flex flex-wrap items-center gap-2">
            <button type="button" class="btn btn-primary" data-aksi="cookie-setuju">
                {{ __('site.cookie.accept') }}
            </button>

            <button type="button" class="btn btn-ghost" data-aksi="cookie-tolak">
                {{ __('site.cookie.decline') }}
            </button>
        </div>
    </div>
</div>
