<?php

namespace Tests\Feature\Api\V1;

use App\Services\Ai\Taxonomy;
use Tests\TestCase;

/** API mobile — questionnaire « Pour vous ». */
class PreferencesApiTest extends TestCase
{
    public function test_options_come_from_the_recommender_taxonomy_in_the_requested_language(): void
    {
        $fr = $this->getJson('/api/v1/preferences/options', ['Accept-Language' => 'fr'])->assertOk()
            ->assertJsonStructure(['data' => ['interests' => [['key', 'label']], 'budgets' => [['key', 'label']], 'travel_types' => [['key', 'label']]]]);

        $this->assertSame(array_keys(Taxonomy::INTERESTS), array_column($fr->json('data.interests'), 'key'));
        $this->assertSame(array_keys(Taxonomy::BUDGETS), array_column($fr->json('data.budgets'), 'key'));
        $this->assertSame(array_keys(Taxonomy::TRAVEL_TYPES), array_column($fr->json('data.travel_types'), 'key'));
        $this->assertSame('Nature & parcs', $fr->json('data.interests.1.label'));

        $en = $this->getJson('/api/v1/preferences/options', ['Accept-Language' => 'en'])->assertOk();
        $this->assertSame('Nature & parks', $en->json('data.interests.1.label'));
        $this->assertSame('Mid-range budget', $en->json('data.budgets.1.label'));
        $this->assertSame('As a couple', $en->json('data.travel_types.1.label'));
    }
}
