<?php

namespace App\Http\Controllers;

use App\Models\ZoomAccount;
use App\Models\ZoomBooking;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function publicSchedule(): View
    {
        $today = today();
        $dates = collect(range(0, 6))->map(fn (int $offset) => $today->copy()->addDays($offset));
        $accounts = ZoomAccount::query()
            ->select(['id', 'name', 'expired_date'])
            ->where('status', 'active')
            ->whereDate('expired_date', '>=', $today)
            ->orderBy('name')
            ->with(['bookings' => fn ($query) => $query
                ->select(['zoom_account_id', 'user_id', 'topic', 'project_id', 'project_name', 'status', 'start_date', 'end_date', 'start_time', 'end_time'])
                ->with(['user:id,name,departemen', 'user.departmentRel', 'project:id,name'])
                ->whereNotIn('status', [ZoomBooking::STATUS_REJECTED, ZoomBooking::STATUS_CANCELLED])
                ->whereDate('start_date', '<=', $dates->last())
                ->whereDate('end_date', '>=', $today)
                ->orderBy('start_time')])
            ->get();

        return view('calendar.public', compact('accounts', 'dates'));
    }

    public function index()
    {
        return view('calendar.index');
    }

    public function events(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');

        $query = ZoomBooking::with('account')
            ->whereNotIn('status', [ZoomBooking::STATUS_REJECTED, ZoomBooking::STATUS_CANCELLED]);

        if ($start && $end) {
            $query->whereDate('start_date', '<=', $end)
                ->whereDate('end_date', '>=', $start);
        }

        $bookings = $query->get();

        $user = $request->user();
        $events = $bookings->map(function (ZoomBooking $item) use ($user): array {
            $canAccessBooking = $user->can('access-booking', $item);
            $startDateTime = $item->start_date->format('Y-m-d').'T'.($item->start_time ?? '08:00:00');
            $endDateTime = $item->end_date->format('Y-m-d').'T'.($item->end_time ?? '17:00:00');
            $accountName = $item->account ? $item->account->name : 'Belum Ditentukan';

            $color = match ($item->status) {
                ZoomBooking::STATUS_EXECUTED => '#10B981', // Hijau
                ZoomBooking::STATUS_APPROVED => '#3B82F6', // Biru
                default => '#F59E0B',                      // Oranye (Pending)
            };

            return [
                'id' => $item->id,
                'title' => "[{$accountName}] ".($canAccessBooking ? $item->topic : 'Jadwal terisi'),
                'start' => $startDateTime,
                'end' => $endDateTime,
                'url' => $canAccessBooking ? route('bookings.show', $item) : null,
                'backgroundColor' => $color,
                'borderColor' => $color,
                'extendedProps' => [
                    'account' => $accountName,
                    'status' => $item->status_label,
                ],
            ];
        });

        return response()->json($events);
    }
}
