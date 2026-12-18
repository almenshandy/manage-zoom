<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ZoomAccount;
use App\Models\ZoomBooking;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BookingAvailabilityTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['2026-11-09', '2026-11-12'])]
    #[TestWith(['2026-11-10', '2026-11-12'])]
    #[TestWith(['2026-11-09', '2026-12-15'])]
    public function test_matrix_keeps_later_bookings_visible_after_mapping_an_ongoing_booking(string $startDate, string $endDate): void
    {
        $this->travelTo(Carbon::parse('2026-11-10 09:00:00'));
        $admin = User::factory()->create(['role' => 1]);
        $account = ZoomAccount::create([
            'name' => 'Akun Rapat',
            'email' => 'rapat@example.test',
            'expired_date' => '2026-12-31',
        ]);
        $otherAccount = ZoomAccount::create([
            'name' => 'Akun Pelatihan',
            'email' => 'pelatihan@example.test',
            'expired_date' => '2026-12-31',
        ]);
        $ongoing = $this->createBooking($admin, $account, $startDate, $endDate);
        $sameDay = $this->createBooking($admin, $account, '2026-11-10', '2026-11-10');
        $otherBooking = $this->createBooking($admin, $otherAccount, '2026-11-10', '2026-11-11');
        $laterBooking = $this->createBooking($admin, $account, '2026-12-31', '2027-01-02');

        $response = $this->actingAs($admin)->get(route('bookings.create'));

        $response->assertOk()->assertViewIs('bookings.create');
        $matrix = $response->viewData('matrixBookings');
        $this->assertSame([$ongoing->id, $sameDay->id], array_column($matrix[$account->id]['2026-11-10'] ?? [], 'id'));
        $this->assertSame([$otherBooking->id], array_column($matrix[$otherAccount->id]['2026-11-10'] ?? [], 'id'));
        $this->assertSame([$otherBooking->id], array_column($matrix[$otherAccount->id]['2026-11-11'] ?? [], 'id'));
        $this->assertSame('2026-11-10', $response->viewData('dates')[0]['date_string']);
        $this->assertSame('2026-12-10', $response->viewData('dates')[30]['date_string']);
        $this->assertSame('2026-11-10', array_key_first($matrix[$account->id]));
        $this->assertSame(min($endDate, '2026-12-10'), array_key_last($matrix[$account->id]));
        $mobile = $response->viewData('mobileBookings');
        $this->assertSame([$ongoing->id, $sameDay->id, $laterBooking->id], array_column($mobile[$account->id], 'id'));
        $this->assertSame('2026-11-10', $mobile[$account->id][0]['start_date']);
        $this->assertSame('2026-12-31', $mobile[$account->id][2]['start_date']);
        $this->assertSame('2026-12-31', $mobile[$account->id][2]['end_date']);
    }

    public function test_unauthenticated_request_redirects_to_login(): void
    {
        $response = $this->get(route('bookings.create'));

        $response->assertRedirect(route('login'));
    }

    #[TestWith(['show', 'GET'])]
    #[TestWith(['print', 'GET'])]
    #[TestWith(['send-whatsapp', 'POST'])]
    public function test_another_user_cannot_access_a_booking(string $action, string $method): void
    {
        $booking = ZoomBooking::factory()->create();

        $this->actingAs(User::factory()->create())
            ->json($method, route('bookings.'.$action, $booking))
            ->assertForbidden();
    }

    #[TestWith(['approve'])]
    #[TestWith(['reject'])]
    #[TestWith(['generate-meeting'])]
    public function test_the_booking_owner_cannot_perform_admin_actions(string $action): void
    {
        $booking = ZoomBooking::factory()->create();
        $url = route('bookings.'.$action, $booking);

        $this->actingAs($booking->user)->postJson($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 1]))->postJson($url)->assertUnprocessable();
    }

    public function test_the_owner_and_admin_can_view_booking_details(): void
    {
        $booking = ZoomBooking::factory()->create();
        $url = route('bookings.show', $booking);

        $this->actingAs($booking->user)->get($url)->assertOk();
        $this->actingAs(User::factory()->create(['role' => 1]))->get($url)->assertOk();
    }

    public function test_shared_calendar_only_shows_details_for_accessible_bookings(): void
    {
        $booking = ZoomBooking::factory()->create(['status' => ZoomBooking::STATUS_APPROVED]);
        $url = route('calendar.events');

        $this->actingAs(User::factory()->create())->getJson($url)
            ->assertOk()
            ->assertJsonPath('0.url', null)
            ->assertJsonPath('0.title', '[Belum Ditentukan] Jadwal terisi')
            ->assertJsonPath('0.start', $booking->start_date->format('Y-m-d').'T'.$booking->start_time);

        $this->actingAs($booking->user)->getJson($url)
            ->assertOk()
            ->assertJsonPath('0.url', route('bookings.show', $booking));
    }

    public function test_guests_can_view_seven_days_of_availability_and_public_booking_details(): void
    {
        $this->travelTo(Carbon::parse('2026-11-10 09:00:00'));
        $account = ZoomAccount::create([
            'name' => 'Akun Publik',
            'email' => 'private@example.test',
            'expired_date' => '2026-11-15',
            'status' => 'active',
        ]);
        ZoomAccount::create([
            'name' => 'Akun Nonaktif',
            'email' => 'inactive@example.test',
            'expired_date' => '2026-12-31',
            'status' => 'inactive',
        ]);
        ZoomBooking::factory()->create([
            'zoom_account_id' => $account->id,
            'topic' => 'Rapat Pelaksanaan',
            'zoom_meeting_id' => '987654321123',
            'join_url' => 'https://zoom.example.test/private-join',
            'start_url' => 'https://zoom.example.test/private-start',
            'passcode' => 'SecretPass456',
            'start_date' => '2026-11-09',
            'end_date' => '2026-11-11',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);
        ZoomBooking::factory()->create([
            'zoom_account_id' => $account->id,
            'status' => ZoomBooking::STATUS_CANCELLED,
            'start_time' => '12:00:00',
        ]);

        $response = $this->get(route('calendar.public'));
        $response->assertOk()
            ->assertSee('Akun Publik')
            ->assertSee('09:00 – 10:00')
            ->assertSee('Masa aktif habis')
            ->assertDontSee('Akun Nonaktif')
            ->assertDontSee('private@example.test')
            ->assertSee('data-booking-summary', false)
            ->assertSee('Rapat Pelaksanaan')
            ->assertSee('publicBookingDialog')
            ->assertDontSee('987654321123')
            ->assertDontSee('private-join')
            ->assertDontSee('private-start')
            ->assertDontSee('SecretPass456')
            ->assertDontSee('12:00');
        $this->assertCount(7, $response->viewData('dates'));
        $this->assertSame('2026-11-16', $response->viewData('dates')->last()->toDateString());
    }

    private function createBooking(User $user, ZoomAccount $account, string $startDate, string $endDate): ZoomBooking
    {
        return ZoomBooking::create([
            'user_id' => $user->id,
            'zoom_account_id' => $account->id,
            'topic' => fake()->sentence(),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'status' => ZoomBooking::STATUS_APPROVED,
        ]);
    }
}
