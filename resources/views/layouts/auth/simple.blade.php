<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
        <div class="bg-background flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-sm flex-col gap-2">
                <a href="{{ route('beranda') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                    <span class="bg-white rounded-xl px-2 py-1.5 inline-flex items-center gap-2"><img src="{{ asset('img/kemenkes-poltekkes.png') }}" alt="Kemenkes Poltekkes Manado" class="h-12 w-auto"><span class="w-px h-9 bg-zinc-200" aria-hidden="true"></span><img src="{{ asset('img/logo-bib.png') }}" alt="Bergerak, Inovatif, Berdampak" class="h-12 w-auto"></span>
                    <span class="sr-only">{{ config('app.name', 'Laravel') }}</span>
                </a>
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
