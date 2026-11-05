<?php

namespace Tests\Feature;

use App\Models\Accommodation;
use App\Models\DeviceToken;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\Reservation;
use App\Models\ReservationPayment;
use App\Models\TouristCity;
use App\Models\TripPlan;
use App\Models\User;
use App\Services\Ai\CatalogItem;
use App\Services\Ai\Recommendations;
use App\Services\Alerts\MemberAlerts;
use App\Services\ReservationPayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Alertes des membres : réservation confirmée, événement à proximité, nouvelles suggestions (espace + push). */
class MemberAlertsTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private TouristCity $abidjan;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->travelTo(now()->setTime(9, 0));
        $this->abidjan = TouristCity::create(['name' => 'Abidjan', 'slug' => 'abidjan', 'is_active' => true]);
        $this->member = User::factory()->create(['email_verified_at' => now(), 'locale' => 'fr']);
        $this->author = User::factory()->create(['role' => 'editor']);
    }

    private function withDevice(User $u): User
    {
        $t = 'jeton-'.Str::random(30);
        DeviceToken::create(['user_id' => $u->id, 'token' => $t, 'token_hash' => DeviceToken::hashOf($t), 'platform' => 'android']);

        return $u;
    }

    private function event(string $title, string $city, int $inDays): Event
    {
        $cat = EventCategory::firstOrCreate(['slug' => 'divers'], ['name_fr' => 'Divers', 'sort_order' => 99]);

        return Event::create(['category_id' => $cat->id, 'created_by' => $this->author->id, 'title_fr' => $title, 'slug' => Str::slug($title),
            'city' => $city, 'starts_at' => now()->addDays($inDays)->setTime(20, 0), 'status' => 'published']);
    }

    /** @return list<array<string, mixed>> données des notifications du membre, les plus anciennes d'abord */
    private function alertsOf(User $u): array
    {
        return $u->notifications()->reorder('created_at')->get()->pluck('data')->all(); // la relation trie par défaut du plus récent au plus ancien
    }

    public function test_booking_confirmed_alert_once_when_the_deposit_is_paid(): void
    {
        $cat = ProviderCategory::updateOrCreate(['slug' => 'hotels'], ['name_fr' => 'Hôtels', 'name_en' => 'Hotels', 'is_active' => true]);
        $provider = Provider::create(['user_id' => User::factory()->provider()->create()->id, 'category_id' => $cat->id, 'name' => 'Lagune', 'slug' => 'lagune', 'status' => 'active']);
        $stay = Accommodation::create(['city_id' => $this->abidjan->id, 'provider_id' => $provider->id, 'name' => 'Hôtel Lagune', 'slug' => 'hotel-lagune', 'type' => 'hotel', 'is_active' => true]);
        $r = Reservation::create([
            'accommodation_id' => $stay->id, 'accommodation_name' => 'Hôtel Lagune', 'provider_id' => $provider->id, 'user_id' => $this->member->id,
            'room_name' => 'Standard', 'room_price_xof' => 30000, 'check_in' => '2026-12-20', 'check_out' => '2026-12-22', 'nights' => 2,
            'rooms_count' => 1, 'guests_count' => 2, 'total_xof' => 60000, 'deposit_amount_xof' => 18000, 'full_name' => 'Awa Koné',
            'email' => $this->member->email, 'status' => Reservation::STATUS_NEW, 'payment_status' => Reservation::PAYMENT_PENDING,
        ]);
        $payment = ReservationPayment::create(['reservation_id' => $r->id, 'amount' => 18000, 'currency' => 'XOF', 'gateway' => 'cinetpay', 'gateway_txn_id' => 'TXN-A', 'status' => 'pending']);

        app(ReservationPayments::class)->markCompleted($payment);
        app(ReservationPayments::class)->markCompleted($payment);
        $this->assertFalse(app(MemberAlerts::class)->bookingConfirmed($r), 'jamais deux fois');

        $this->assertEquals([[
            'title' => 'Réservation confirmée',
            'message' => 'Hôtel Lagune, du 20 décembre au 22 décembre : votre acompte est bien reçu.',
            'url' => $r->confirmationUrl(),
            'type' => 'booking',
            'path' => '/reservations/'.$r->id,
        ]], array_map(fn ($d) => ['url' => $r->confirmationUrl()] + $d, $this->alertsOf($this->member)));
    }

    public function test_booking_alert_in_english_and_none_without_account(): void
    {
        $this->member->update(['locale' => 'en']);
        $base = ['accommodation_name' => 'Lagoon Hotel', 'room_name' => 'Standard', 'room_price_xof' => 30000, 'check_in' => '2026-12-20', 'check_out' => '2026-12-22',
            'nights' => 2, 'rooms_count' => 1, 'guests_count' => 2, 'total_xof' => 60000, 'full_name' => 'Awa', 'email' => 'a@exemple.ci', 'status' => Reservation::STATUS_NEW];
        $mine = Reservation::create($base + ['user_id' => $this->member->id]);
        $guest = Reservation::create($base);

        $this->assertTrue(app(MemberAlerts::class)->bookingConfirmed($mine));
        $this->assertFalse(app(MemberAlerts::class)->bookingConfirmed($guest), 'sans compte : e-mail et SMS seulement');
        $this->assertSame(['Booking confirmed', 'Lagoon Hotel, December 20 to December 22: your deposit has been received.'],
            [$this->alertsOf($this->member)[0]['title'], $this->alertsOf($this->member)[0]['message']]);
    }

    public function test_nearby_events_for_home_city_and_saved_trips_once_and_at_most_two(): void
    {
        $this->withDevice($this->member);
        DB::table('ai_profiles')->insert(['user_id' => $this->member->id, 'interests' => '[]', 'home_city_id' => $this->abidjan->id, 'created_at' => now(), 'updated_at' => now()]);
        TripPlan::create(['uuid' => (string) Str::uuid(), 'user_id' => $this->member->id, 'params' => [],
            'plan' => ['params' => ['start_date' => now()->addDays(12)->toDateString()], 'summary' => ['days' => 3, 'cities' => ['Man']], 'days' => []]]);
        $soon = $this->event('Nuit de l\'Ivoire', 'Abidjan', 3);
        $this->event('Concert lointain', 'Abidjan', 10);          // hors des 7 jours
        $this->event('Fête à Bouaké', 'Bouaké', 2);              // autre ville
        $masks = $this->event('Festival des masques', 'MAN', 13); // pendant le séjour (casse ignorée)
        $this->event('Après le séjour', 'Man', 20);
        $nobody = User::factory()->create();                      // sans application : rien
        DB::table('ai_profiles')->insert(['user_id' => $nobody->id, 'interests' => '[]', 'home_city_id' => $this->abidjan->id, 'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame(2, app(MemberAlerts::class)->nearbyEvents());
        $this->assertSame(0, app(MemberAlerts::class)->nearbyEvents(), 'jamais deux fois le même événement');

        $alerts = $this->alertsOf($this->member);
        usort($alerts, fn ($a, $b) => strcmp($b['title'], $a['title'])); // même passage, même horodatage
        $this->assertSame(['Près de chez vous, à Abidjan', 'Pendant votre séjour à MAN'], array_column($alerts, 'title'));
        $this->assertStringStartsWith('Nuit de l\'Ivoire — ', $alerts[0]['message']);
        $this->assertSame(['/evenements/'.$soon->slug, '/evenements/'.$masks->slug], array_column($alerts, 'path'));
        $this->assertSame([], $this->alertsOf($nobody));

        foreach (['Deux', 'Trois', 'Quatre'] as $i => $n) {
            $this->event("Soirée $n", 'Abidjan', 1 + $i);
        }
        $this->assertSame(2, app(MemberAlerts::class)->nearbyEvents(), 'au plus deux par passage');
    }

    public function test_switched_off_alert_types_are_not_sent(): void
    {
        $this->withDevice($this->member);
        DB::table('ai_profiles')->insert(['user_id' => $this->member->id, 'interests' => '[]', 'home_city_id' => $this->abidjan->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->event('Nuit de l\'Ivoire', 'Abidjan', 2);
        \App\Models\NotificationPreference::change($this->member, ['nearby_event' => false]);

        $this->assertSame(0, app(MemberAlerts::class)->nearbyEvents());
        $this->assertSame(0, DB::table('member_alerts')->count(), 'rien de noté : l\'alerte partira si le membre la réactive');

        \App\Models\NotificationPreference::change($this->member, ['nearby_event' => true]);
        $this->assertSame(1, app(MemberAlerts::class)->nearbyEvents());
    }

    public function test_new_suggestions_weekly_when_at_least_two_are_new(): void
    {
        $this->withDevice($this->member);
        $items = fn (array $keys) => array_map(fn ($k) => ['item' => new CatalogItem(
            key: $k, type: 'site', id: (int) Str::after($k, ':'), title: 'Lieu '.$k, typeLabel: 'Site', category: 'site', city: 'Abidjan', cityId: null,
            lat: null, lng: null, price: null, rating: 0, ratingCount: 0, views: 0, featured: false, verified: false, planLevel: 0,
            startsAt: null, endsAt: null, createdAt: null, tags: [], tf: [], url: '/x', image: null), 'score' => 1.0, 'reasons' => []], $keys);
        $reco = $this->mock(Recommendations::class);
        $reco->shouldReceive('forRequest')->andReturnUsing(function ($request) use (&$current, $items) {
            $this->assertSame($this->member->id, $request->user()->id, 'suggestions calculées pour le membre');

            return ['recommendations' => $items($current), 'alpha' => 0.5, 'cold' => false, 'profile' => []];
        });

        $current = ['site:1', 'site:2', 'site:3'];
        $this->assertSame(1, app(MemberAlerts::class)->newSuggestions());
        $this->assertSame(['De nouvelles idées pour vous', 'Lieu site:1 et 2 autres suggestions choisies selon vos goûts.', '/pour-vous'],
            array_values(array_intersect_key($this->alertsOf($this->member)[0], array_flip(['title', 'message', 'path']))));
        $this->assertSame(0, app(MemberAlerts::class)->newSuggestions(), 'au plus une par semaine');

        $this->travel(8)->days();
        $current = ['site:1', 'site:2', 'site:4'];
        $this->assertSame(0, app(MemberAlerts::class)->newSuggestions(), 'une seule nouveauté : pas d\'alerte');
        $current = ['site:4', 'site:5', 'site:1'];
        $this->assertSame(1, app(MemberAlerts::class)->newSuggestions());
        $this->assertStringStartsWith('Lieu site:4 et 1 autre suggestion', $this->alertsOf($this->member)[1]['message']);

        $this->artisan('alerts:send', ['kind' => 'inconnu'])->assertExitCode(2);
    }
}
