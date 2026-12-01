<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
</head>

<body class="bg-base-200/50 text-base-content flex min-h-screen flex-col antialiased">
    @include('layouts.navigation')

    @if (isset($header))
        <header class="bg-base-100/50 border-base-content/5 border-b py-6 backdrop-blur-md">
            <div class="mx-auto max-w-7xl px-6 lg:px-8">{{ $header }}</div>
        </header>
    @endif

    <main class="grow">{{ $slot }}</main>

    <x-base.footer />

    <x-base.notification-toast />

    <script>
        (() => {
            if (window.__livewireRequestTrackerInstalled) {
                return;
            }

            window.__livewireRequestTrackerInstalled = true;
            window.__livewirePending = 0;

            const idleCallbacks = [];

            const flushIdle = () => {
                if (window.__livewirePending !== 0) {
                    return;
                }

                setTimeout(() => idleCallbacks.splice(0).forEach((callback) => callback()), 0);
            };

            window.__livewireWhenIdle = (callback) => {
                if (window.__livewirePending === 0) {
                    callback();

                    return;
                }

                idleCallbacks.push(callback);
            };

            const install = () => {
                Livewire.hook('request', ({ succeed, fail }) => {
                    window.__livewirePending++;

                    const done = () => {
                        window.__livewirePending = Math.max(0, window.__livewirePending - 1);
                        flushIdle();
                    };

                    succeed(done);
                    fail(done);
                });
            };

            document.addEventListener('livewire:navigated', () => {
                window.__livewirePending = 0;
                idleCallbacks.length = 0;
            });

            if (window.Livewire && typeof Livewire.hook === 'function') {
                install();
            } else {
                document.addEventListener('livewire:init', install, { once: true });
            }
        })();
    </script>
</body>
</html>
