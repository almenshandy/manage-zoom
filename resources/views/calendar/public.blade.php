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
    <main class="public-schedule mx-auto max-w-7xl px-4 py-5 sm:px-8 sm:py-8">
        <header class="public-schedule-header">
            <div class="login-brand">
                <img src="{{ asset('icon.svg') }}" alt="" width="34" height="34">
                <span>ManageZoom</span>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <x-theme-controls />
            </div>
            <a class="public-schedule-back" href="{{ route('login') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke login</a>
        </header>
        <h1 class="text-2xl font-semibold text-gray-900 sm:text-3xl">Jadwal Zoom</h1>
        <p class="mt-2 text-sm leading-relaxed text-gray-500">{{ $dates->first()->locale('id')->translatedFormat('d F Y') }} – {{ $dates->last()->locale('id')->translatedFormat('d F Y') }}</p>
        <div class="public-schedule-date-picker">
            <label for="publicScheduleDate" class="text-sm font-medium text-gray-700">Pilih tanggal</label>
            <select id="publicScheduleDate" aria-controls="publicScheduleTable">
                @foreach ($dates as $date)
                    <option value="{{ $date->toDateString() }}">{{ $date->locale('id')->translatedFormat('l, d F') }}{{ $loop->first ? ' (Hari ini)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="public-schedule-scroll mt-4 overflow-x-auto rounded-lg border border-gray-200 bg-(--app-surface)">
            <table id="publicScheduleTable" class="public-schedule-table w-full text-left text-sm">
                <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th scope="col" class="p-4">Akun Zoom</th>
                        @foreach ($dates as $date)
                            <th scope="col" data-schedule-date="{{ $date->toDateString() }}" class="p-3 {{ $loop->first ? 'is-selected text-brand-600' : '' }}">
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
                                <td data-schedule-date="{{ $date->toDateString() }}" class="border-l border-gray-200 p-3 {{ $loop->first ? 'is-selected' : '' }}">
                                    @if ($date->gt($account->expired_date))
                                        <span class="text-xs text-gray-500">Masa aktif habis</span>
                                    @else
                                        @forelse ($account->bookings->filter(fn ($booking) => $date->betweenIncluded($booking->start_date, $booking->end_date)) as $booking)
                                            <button type="button" aria-haspopup="dialog" aria-controls="publicBookingDialog"
                                                class="public-schedule-slot w-full cursor-pointer rounded bg-brand-100 px-2 py-2 text-left text-xs text-brand-900 hover:bg-brand-200 focus-visible:outline-2 focus-visible:outline-brand-600"
                                                data-booking-summary
                                                data-topic="{{ $booking->topic }}"
                                                data-project="{{ $booking->project_display_name ?? '-' }}"
                                                data-booker="{{ $booking->user?->name ?? '-' }}"
                                                data-department="{{ $booking->user?->department_name ?? '-' }}"
                                                data-account="{{ $account->name }}"
                                                data-schedule="{{ $booking->date_range_formatted }}"
                                                data-time="{{ substr($booking->start_time ?? '08:00', 0, 5) }} – {{ substr($booking->end_time ?? '17:00', 0, 5) }} WIB"
                                                data-status="{{ $booking->status_label }}">
                                                <span class="block font-semibold">{{ substr($booking->start_time ?? '08:00', 0, 5) }} – {{ substr($booking->end_time ?? '17:00', 0, 5) }}</span>
                                                <span class="flex items-center justify-between gap-1">Jadwal terisi <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></span>
                                            </button>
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
        <p class="mt-4 text-sm text-gray-500">Klik jadwal terisi untuk melihat detail pelaksanaan. Masuk ke sistem untuk mengajukan peminjaman.</p>
    </main>

    <dialog id="publicBookingDialog" class="schedule-dialog" aria-labelledby="publicBookingTitle">
        <div class="schedule-dialog-panel rounded-lg border border-gray-200 bg-(--app-surface) text-gray-900 shadow-xl">
            <header class="flex items-center justify-between gap-3 border-b border-gray-200 px-5 py-3">
                <h2 id="publicBookingTitle" class="text-base font-semibold">Detail pelaksanaan</h2>
                <form method="dialog">
                    <button type="submit" autofocus aria-label="Tutup detail pelaksanaan" class="h-11 w-11 rounded-sm border border-gray-200 text-gray-600 hover:bg-gray-100">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </form>
            </header>
            <div class="min-h-0 overflow-y-auto overscroll-contain p-5">
                <p data-summary="topic" class="mb-5 break-words text-lg font-semibold"></p>
                <dl class="grid grid-cols-1 gap-4 break-words text-sm sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Jadwal pelaksanaan</dt>
                        <dd data-summary="schedule" class="font-medium"></dd>
                        <dd data-summary="time" class="font-medium"></dd>
                    </div>
                    <div><dt class="text-gray-500">Akun Zoom</dt><dd data-summary="account" class="font-medium"></dd></div>
                    <div><dt class="text-gray-500">Status</dt><dd data-summary="status" class="font-medium"></dd></div>
                    <div><dt class="text-gray-500">Pemohon</dt><dd data-summary="booker" class="font-medium"></dd></div>
                    <div><dt class="text-gray-500">Departemen</dt><dd data-summary="department" class="font-medium"></dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-500">Proyek</dt><dd data-summary="project" class="font-medium"></dd></div>
                </dl>
            </div>
        </div>
    </dialog>

    <script>
        const publicBookingDialog = document.getElementById('publicBookingDialog');
        const publicScheduleDate = document.getElementById('publicScheduleDate');
        const publicScheduleTable = document.getElementById('publicScheduleTable');

        publicScheduleDate.addEventListener('change', () => {
            publicScheduleTable.querySelectorAll('[data-schedule-date]').forEach(cell => {
                cell.classList.toggle('is-selected', cell.dataset.scheduleDate === publicScheduleDate.value);
            });
        });

        document.querySelector('main').addEventListener('click', event => {
            const trigger = event.target.closest('button[data-booking-summary]');
            if (!trigger) return;

            publicBookingDialog.querySelectorAll('[data-summary]').forEach(field => {
                field.textContent = trigger.dataset[field.dataset.summary];
            });

            trigger.focus({ preventScroll: true });
            publicBookingDialog.showModal();
        });

        publicBookingDialog.addEventListener('click', event => {
            if (event.target === publicBookingDialog) publicBookingDialog.close();
        });
    </script>
</body>
</html>
