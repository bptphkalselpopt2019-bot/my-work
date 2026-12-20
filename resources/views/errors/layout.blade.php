<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'Terjadi kesalahan') — {{ config('app.name', 'SIM-BPT') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="h-full bg-background font-sans text-foreground antialiased">
        <main class="flex min-h-full items-center justify-center px-6 py-16">
            <div class="w-full max-w-lg text-center">
                <div class="mx-auto flex size-14 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 2.4 17.5A2 2 0 0 0 4.1 20.5h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                    </svg>
                </div>

                <p class="mt-8 text-5xl font-bold tracking-tight text-primary">@yield('code')</p>
                <h1 class="mt-3 text-title font-semibold tracking-tight">@yield('heading')</h1>

                <div class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-muted-foreground">
                    @yield('content')
                </div>

                <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                    @hasSection('actions')
                        @yield('actions')
                    @else
                        <a href="{{ url('/') }}" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-xs transition hover:bg-primary/90 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none">
                            Ke Beranda
                        </a>
                        @auth
                            @if (Route::has('dashboard'))
                                <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center rounded-md border border-border bg-background px-4 py-2 text-sm font-medium transition hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none">
                                    Ke Dasbor
                                </a>
                            @endif
                        @endauth
                    @endif
                </div>
            </div>
        </main>
    </body>
</html>
