@extends('layouts.tailadmin')

@section('title', 'Module Example')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="lba-page-description mb-1">LBA Modules / Example</p>
                <h1 class="lba-page-title">Module foundation</h1>
                <p class="lba-page-description mt-2">Contoh modul mandiri dengan route, controller, view, dan service provider.</p>
            </div>
            <span class="ta-badge-brand">Module loaded</span>
        </div>

        <section class="lba-surface p-5 sm:p-6">
            <h2 class="text-sm font-semibold tracking-tight">Module is ready</h2>
            <p class="lba-muted mt-2 max-w-2xl text-sm leading-6">
                Modul baru dapat ditempatkan di <code>app/Modules/NamaModul</code>.
                Namespace mengikuti <code>App\Modules\NamaModul</code> tanpa mengubah core Laravel.
            </p>
            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                @foreach (['Routes/web.php', 'Http/Controllers', 'Resources/views'] as $path)
                    <div class="rounded-lg border lba-divider bg-slate-50 p-3 text-xs font-medium text-slate-600 dark:bg-white/[0.03] dark:text-slate-300">
                        {{ $path }}
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
