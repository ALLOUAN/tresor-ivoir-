<?php

namespace Tests\Feature\Api\V1;

use App\Models\Accommodation;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\ProviderPromoCode;
use App\Models\Reservation;
use App\Models\TouristCity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API mobile — réservation d'un hébergement : disponibilité d'une chambre et devis, comme la page de l'hébergement. */
class StayBookingApiTest extends TestCase
{
    use RefreshDatabase;

    private const FR = ['Accept-Language' => 'fr'];

    private Accommodation $stay;

    protected function setUp(): void
    {
        parent::setUp();
        $city = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true]);
        $cat = ProviderCategory::updateOrCreate(['slug' => 'hotels'], ['name_fr' => 'Hôtels', 'name_en' => 'Hotels', 'is_active' => true]);
        $provider = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => 'Lagune', 'slug' => 'lagune', 'status' => 'active']);
        $this->stay = Accommodation::create([
            'city_id' => $city->id, 'provider_id' => $provider->id, 'name' => 'Hôtel Lagune', 'slug' => 'hotel-lagune', 'type' => 'hotel', 'is_active' => true,
            'room_types' => [
                ['id' => 'std', 'name' => 'Standard', 'units' => 2, 'price_xof' => 30000, 'max_adults' => 2, 'max_children' => 1],
                ['name' => 'Suite ancienne', 'price_xof' => 90000, 'max_adults' => 3],
                ['id' => 'sur-demande', 'name' => 'Villa', 'price_xof' => 0],
            ],
        ]);
    }

    private function book(string $room, int $from, int $to, int $rooms = 1): void
    {
        Reservation::create([
            'accommodation_id' => $this->stay->id, 'accommodation_name' => $this->stay->name, 'provider_id' => $this->stay->provider_id,
            'room_name' => $room === 'std' ? 'Standard' : $room, 'room_id' => $room === 'std' ? 'std' : null, 'room_price_xof' => 30000,
            'check_in' => now()->addDays($from)->toDateString(), 'check_out' => now()->addDays($to)->toDateString(), 'nights' => $to - $from,
            'rooms_count' => $rooms, 'guests_count' => 2, 'total_xof' => 30000 * ($to - $from), 'full_name' => 'Client', 'email' => 'client@exemple.ci',
            'status' => Reservation::STATUS_CONFIRMED, 'payment_status' => Reservation::PAYMENT_DEPOSIT_PAID,
        ]);
    }

    private function quote(array $q): \Illuminate\Testing\TestResponse
    {
        return $this->getJson('/api/v1/stays/hotel-lagune/quote?'.http_build_query($q), self::FR);
    }

    private function day(int $d): string
    {
        return now()->addDays($d)->toDateString();
    }

    public function test_availability_lists_full_and_closed_periods_of_the_room(): void
    {
        $this->book('std', 10, 13, 2);
        $rooms = $this->stay->room_types;
        $rooms[0]['closed_ranges'] = [['from' => $this->day(20), 'to' => $this->day(21)]];
        $this->stay->update(['room_types' => $rooms]);

        $d = $this->getJson('/api/v1/stays/hotel-lagune/availability?room=std')->assertOk()->json('data');
        $this->assertSame(['key' => 'std', 'name' => 'Standard', 'price' => 30000, 'max_adults' => 2, 'max_children' => 1, 'units' => 2], $d['room']);
        $this->assertSame([
            ['check_in' => $this->day(10), 'check_out' => $this->day(13)],
            ['check_in' => $this->day(20), 'check_out' => $this->day(22)],
        ], $d['unavailable'], 'complet (2 unités prises) puis fermé à la vente (dernier jour inclus)');

        $this->assertSame('Suite ancienne', $this->getJson('/api/v1/stays/hotel-lagune/availability?room='.rawurlencode('Suite ancienne'))->assertOk()->json('data.room.key'), 'chambre sans identifiant : par son nom');
        $this->getJson('/api/v1/stays/hotel-lagune/availability?room=sur-demande')->assertNotFound();
        $this->getJson('/api/v1/stays/hotel-lagune/availability?room=inconnue')->assertNotFound();
        $this->getJson('/api/v1/stays/inconnu/availability?room=std')->assertNotFound();
        $this->getJson('/api/v1/stays/hotel-lagune/availability', self::FR)->assertUnprocessable()->assertJsonValidationErrors('room');
    }

    public function test_quote_gives_nights_total_deposit_and_availability(): void
    {
        $d = $this->quote(['room' => 'std', 'check_in' => $this->day(5), 'check_out' => $this->day(8), 'rooms' => 1, 'guests' => 2])->assertOk()->json('data');
        $this->assertSame([true, null, 3, 90000, 90000, 'XOF'], [$d['available'], $d['unavailable_reason'], $d['nights'], $d['subtotal'], $d['total'], $d['currency']]);
        $this->assertGreaterThan(0, $d['deposit']);
        $this->assertLessThanOrEqual($d['total'], $d['deposit']);
        $this->assertCount(3, $d['per_night']);
        $web = $this->getJson(route('reservations.quote', ['accommodation_id' => $this->stay->id, 'room_id' => 'std', 'check_in' => $this->day(5), 'check_out' => $this->day(8)]))->json();
        $this->assertSame([$web['total'], $web['deposit']], [$d['total'], $d['deposit']], 'même devis que la page de l\'hébergement');

        $this->book('std', 10, 12, 2);
        $full = $this->quote(['room' => 'std', 'check_in' => $this->day(11), 'check_out' => $this->day(14)])->assertOk()->json('data');
        $this->assertSame([false, 'Ces dates ne sont plus disponibles pour cette chambre. Merci de choisir d\'autres dates.'], [$full['available'], $full['unavailable_reason']]);
        $this->assertTrue($this->quote(['room' => 'std', 'check_in' => $this->day(12), 'check_out' => $this->day(14)])->json('data.available'), 'départ le jour de l\'arrivée suivante');
        $this->assertFalse($this->quote(['room' => 'std', 'check_in' => $this->day(5), 'check_out' => $this->day(8), 'rooms' => 3])->json('data.available'), '3 chambres pour 2 unités');
    }

    public function test_quote_applies_promo_codes_and_explains_invalid_ones(): void
    {
        ProviderPromoCode::create(['provider_id' => $this->stay->provider_id, 'code' => 'BIENVENUE', 'amount_off_xof' => 5000]);
        $q = ['room' => 'std', 'check_in' => $this->day(5), 'check_out' => $this->day(7)];
        $ok = $this->quote($q + ['promo_code' => 'BIENVENUE'])->json('data');
        $this->assertSame([5000, 55000, null], [$ok['promo_discount'], $ok['total'], $ok['promo_error']]);
        $bad = $this->quote($q + ['promo_code' => 'FAUX'])->json('data');
        $this->assertSame([0, 60000], [$bad['promo_discount'], $bad['total']]);
        $this->assertNotNull($bad['promo_error']);
    }

    public function test_quote_gives_the_cancellation_terms_of_the_property_page(): void
    {
        $this->stay->update(['free_cancellation_days' => 7, 'cancellation_policy' => "Annulation tardive : acompte conservé.\n"]);
        $c = $this->quote(['room' => 'std', 'check_in' => $this->day(10), 'check_out' => $this->day(12)])->json('data.cancellation');
        $this->assertSame(['free_days' => 7, 'free_until' => $this->day(3), 'policy' => 'Annulation tardive : acompte conservé.'], $c);
        $this->assertNull($this->quote(['room' => 'std', 'check_in' => $this->day(3), 'check_out' => $this->day(5)])->json('data.cancellation.free_until'), 'délai déjà passé');

        $this->stay->update(['free_cancellation_days' => null, 'cancellation_policy' => null]);
        $c = $this->quote(['room' => 'std', 'check_in' => $this->day(30), 'check_out' => $this->day(31)])->json('data.cancellation');
        $this->assertSame(Reservation::DEFAULT_FREE_CANCELLATION_DAYS, $c['free_days'], 'sans réglage : délai de la plateforme');
        $this->assertNull($c['policy']);
    }

    public function test_quote_refuses_past_or_inverted_dates(): void
    {
        $this->quote(['room' => 'std', 'check_in' => $this->day(-1), 'check_out' => $this->day(2)])->assertUnprocessable()->assertJsonValidationErrors('check_in');
        $this->quote(['room' => 'std', 'check_in' => $this->day(5), 'check_out' => $this->day(5)])->assertUnprocessable()->assertJsonValidationErrors('check_out');
        $this->quote(['room' => 'std', 'check_in' => $this->day(5), 'check_out' => $this->day(6), 'rooms' => 21])->assertUnprocessable()->assertJsonValidationErrors('rooms');
    }

    public function test_rooms_tab_gives_the_booking_key_of_bookable_rooms(): void
    {
        ProviderCategory::updateOrCreate(['slug' => 'hotels'], ['is_active' => true, 'parent_id' => null]);
        $items = $this->getJson('/api/v1/sectors/hotels/establishments/hotel-lagune/offers')->assertOk()->json('data.groups.0.items');
        $this->assertSame(['std', 'Suite ancienne', null], array_column($items, 'booking_key'), 'chambre sans tarif : réservation sur demande, pas dans l\'application');
    }
}
