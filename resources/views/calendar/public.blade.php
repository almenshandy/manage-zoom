<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Zoom - Manage Zoom</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <x-theme-bootstrap />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="login-page antialiased">
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-8">
        <header class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <div class="login-brand">
                <img src="{{ asset('icon.svg') }}" alt="" width="34" height="34">
                <span>ManageZoom</span>
            </div>
            <div class="flex items-center gap-3">
                <x-theme-controls />
                <a class="login-schedule-link" href="{{ route('login') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke login</a>
            </div>
        </header>
        <h1 class="text-2xl font-semibold text-gray-900 sm:text-3xl">Jadwal Zoom</h1>
        <p class="mt-2 text-sm text-gray-500">{{ $dates->first()->locale('id')->translatedFormat('d F Y') }} – {{ $dates->last()->locale('id')->translatedFormat('d F Y') }} (7 hari termasuk hari ini)</p>
        <div class="mt-6 overflow-x-auto rounded-lg border border-gray-200 bg-(--app-surface)">
            <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th scope="col" class="p-4">Akun Zoom</th>
                        @foreach ($dates as $date)
                            <th scope="col" class="min-w-28 p-3 {{ $loop->first ? 'text-brand-600' : '' }}">
                                {{ $date->locale('id')->translatedFormat('l') }}<br>
                                <span class="font-normal">{{ $date->locale('id')->translatedFormat('d M') }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr class="border-t border-gray-200 align-top">
                            <th scope="row" class="p-4 font-semibold text-gray-900">{{ $account->name }}</th>
                            @foreach ($dates as $date)
                                <td class="border-l border-gray-200 p-3">
                                    @if ($date->gt($account->expired_date))
                                        <span class="text-xs text-gray-500">Masa aktif habis</span>
                                    @else
                                        @forelse ($account->bookings->filter(fn ($booking) => $date->betweenIncluded($booking->start_date, $booking->end_date)) as $booking)
                                            <div class="mb-1 rounded bg-brand-100 px-2 py-1.5 text-xs text-brand-900">
                                                <span class="block font-semibold">{{ substr($booking->start_time ?? '08:00', 0, 5) }} – {{ substr($booking->end_time ?? '17:00', 0, 5) }}</span>
                                                Jadwal terisi
                                            </div>
                                        @empty
                                            <span class="text-xs text-emerald-600">Tersedia</span>
                                        @endforelse
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-8 text-center text-gray-500">Belum ada akun Zoom aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-sm text-gray-500">Masuk ke sistem untuk mengajukan peminjaman atau melihat detail meeting yang dapat Anda akses.</p>
    </main>
</body>
</html>
