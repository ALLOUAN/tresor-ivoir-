<?php

namespace Tests\Feature\Api\V1;

use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\ProviderMember;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** API mobile — statistiques : fréquentation pour tous, analyse avancée selon le forfait (Silver, Gold). */
class ProviderStatsApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Provider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $cat = ProviderCategory::updateOrCreate(['slug' => 'hotels'], ['name_fr' => 'Hôtels', 'name_en' => 'Hotels', 'is_active' => true]);
        $this->owner = User::factory()->provider()->create();
        $this->provider = Provider::create(['user_id' => $this->owner->id, 'category_id' => $cat->id, 'name' => 'Hôtel Lagune', 'slug' => 'hotel-lagune', 'status' => 'active']);
        for ($d = 119; $d >= 0; $d--) {
            DB::table('provider_analytics')->insert(['provider_id' => $this->provider->id, 'date' => now()->subDays($d)->toDateString(), 'views_count' => 10, 'clicks_phone' => 1, 'clicks_website' => 2, 'clicks_direction' => 3, 'new_reviews' => 0, 'search_appearances' => 5]);
        }
    }

    private function plan(string $code): void
    {
        $plan = SubscriptionPlan::updateOrCreate(['code' => $code, 'provider_category_id' => null], [
            'name_fr' => ucfirst($code), 'name_en' => ucfirst($code), 'price_monthly' => 1000, 'price_yearly' => 10000, 'photos_limit' => 10, 'description_chars' => 500,
            'stats_level' => $code === 'gold' ? 'full' : 'advanced', 'support_level' => 'email', 'min_duration_months' => 1, 'is_active' => true,
        ]);
        DB::table('subscriptions')->insert(['uuid' => (string) Str::uuid(), 'provider_id' => $this->provider->id, 'plan_id' => $plan->id,
            'status' => 'active', 'billing_cycle' => 'monthly', 'payment_method' => 'wave', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
    }

    public function test_totals_previous_period_and_chart_without_plan(): void
    {
        Sanctum::actingAs($this->owner);
        $res = $this->getJson('/api/v1/provider/stats?period=7')->assertOk()
            ->assertJsonPath('data.period', 7)
            ->assertJsonPath('data.plan.rank', 1)
            ->assertJsonPath('data.plan.name', null)
            ->assertJsonPath('data.totals.views', 70)
            ->assertJsonPath('data.totals.clicks_direction', 21)
            ->assertJsonPath('data.previous.views', 70)
            ->assertJsonCount(7, 'data.chart')
            ->assertJsonPath('data.chart.6.clicks', 6)
            ->assertJsonPath('data.insights', null);
        $this->assertSame(now()->toDateString(), $res->json('data.chart.6.date'));

        $this->getJson('/api/v1/provider/stats')->assertOk()->assertJsonPath('data.period', 30);
        $this->getJson('/api/v1/provider/stats?period=12')->assertUnprocessable();
    }

    public function test_silver_gets_30_days_and_3_suggestions_gold_gets_more(): void
    {
        $this->plan('silver');
        Sanctum::actingAs($this->owner);
        $silver = $this->getJson('/api/v1/provider/stats')->assertOk()->assertJsonPath('data.plan.rank', 2)->json('data.insights');
        $this->assertSame('ok', $silver['forecast']['status']);
        $this->assertCount(30, $silver['forecast']['points']);
        $this->assertLessThanOrEqual(3, count($silver['advice']));
        $this->assertNull($silver['bookings']);
        foreach ($silver['benchmark']['rows'] as $row) {
            $this->assertNull($row['top_quartile'], 'quart supérieur réservé au Gold');
        }

        $this->plan('gold');
        $gold = $this->getJson('/api/v1/provider/stats')->assertOk()->assertJsonPath('data.plan.rank', 3)->json('data.insights');
        $this->assertCount(90, $gold['forecast']['points']);
        $this->assertCount($gold['advice_total'], $gold['advice']);
    }

    public function test_access_owner_member_and_others(): void
    {
        $this->plan('gold');
        $this->getJson('/api/v1/provider/stats')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/provider/stats')->assertForbidden();

        $member = User::factory()->create();
        ProviderMember::create(['provider_id' => $this->provider->id, 'user_id' => $member->id]);
        Sanctum::actingAs($member);
        $this->getJson('/api/v1/provider/stats')->assertOk()->assertJsonPath('data.totals.views', 300)->assertJsonPath('data.insights', null);
    }
}
