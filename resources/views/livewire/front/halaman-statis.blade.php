<div>
    <div class="container-page py-8 lg:py-12">
        <div class="mx-auto max-w-3xl">

            <span class="part-no">01 / {{ $judul }}</span>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $judul }}</h1>

            <div class="measure-line my-8"></div>

            <div class="prose-toko">
                {!! nl2br(e($isi)) !!}
            </div>
        </div>
    </div>
</div>
