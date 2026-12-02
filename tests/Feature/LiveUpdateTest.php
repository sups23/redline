<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LiveUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_updates_show_only_aggregated_requests_in_the_date_window()
    {
        foreach ([-1, 0, 29, 30] as $offset) {
            DB::table('hospital_requests')->insert([
                'name' => 'Private sample name', 'age' => 30, 'gender' => 'female',
                'contact' => '0000000000', 'form_image' => '', 'blood_group' => 'O-',
                'blood_needed_on' => today()->addDays($offset)->toDateString(), 'unit' => 2,
            ]);
        }

        $this->get('/live_update')->assertOk()->assertSee('O-')
            ->assertViewHas('requests', fn ($rows) => $rows->count() === 1 && (int) $rows->first()->units === 4)
            ->assertDontSee('Private sample name')->assertDontSee('Your donor pledge is registered.');
    }

    public function test_confirmation_follows_only_a_valid_pledge_and_handles_empty_requests()
    {
        $this->post('/to-be-donor/store', [])->assertSessionHasErrors('name');
        $this->post('/to-be-donor/store', [
            'name' => 'Sample Volunteer', 'address' => 'Patan', 'age' => 28,
            'contact' => '0000000000', 'gender' => 'female', 'bloodgroup' => 'O-',
        ])->assertRedirect('/live_update');

        $this->assertDatabaseHas('to_be_donors', ['name' => 'Sample Volunteer']);
        $this->get('/live_update')->assertOk()->assertSee('Your donor pledge is registered.')
            ->assertSee('There are no hospital requests');
        $this->get('/live_update')->assertDontSee('Your donor pledge is registered.');
    }
}
