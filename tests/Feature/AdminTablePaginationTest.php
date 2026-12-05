<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTablePaginationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin-pages@example.test', 'password' => Hash::make('A-long-test-password'), 'role' => 'admin', 'status' => 'active']);
    }

    private function learners(int $count): void
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = ['name' => sprintf('Learner %02d', $i), 'email' => "learner$i@example.test", 'password' => 'x', 'role' => 'participant', 'status' => 'active', 'created_at' => now()->subMinutes($i), 'updated_at' => now()];
        }
        DB::table('users')->insert($rows);
    }

    public function test_tabbed_tables_page_separately_and_return_to_their_tab(): void
    {
        $admin = $this->admin();
        $this->learners(30);
        for ($i = 1; $i <= 21; $i++) {
            DB::table('mel_records')->insert(['category' => 'schools', 'data' => json_encode(['school' => "School $i"]), 'created_at' => now(), 'updated_at' => now()]);
        }

        $mel = $this->actingAs($admin)->get('/admin/mel')->assertOk()
            ->assertSee('30 learners')->assertSee('Page 1 of 2')
            ->assertSee('learners_page=2#mel-panel-learners', false)
            ->assertSee('schools_page=2#data-panel-schools', false)
            ->assertSee('21 entries');
        $mel->assertDontSee('teachers_page=2', false);
        $this->get('/admin/mel?learners_page=2')->assertOk()->assertSee('Learner 30')->assertDontSee('Learner 01<', false);

        $this->get('/admin/enrollment')->assertOk()
            ->assertSee('30 learner records')
            ->assertSee('outcomes_page=2#enrollment-panel-outcomes', false);
        $this->get('/admin/enrollment?outcomes_page=2')->assertOk()->assertSee('Learner 30');
    }

    public function test_a_table_with_one_page_shows_no_page_links(): void
    {
        $this->learners(3);
        $this->actingAs($this->admin())->get('/admin/mel')->assertOk()->assertDontSee('class="pagination"', false);
    }
}
