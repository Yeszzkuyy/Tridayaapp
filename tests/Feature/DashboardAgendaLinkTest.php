<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardAgendaLinkTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function agendaHtml(User $user): string
    {
        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();
        $start = strpos($html, 'id="my-agenda-heading"');
        $this->assertNotFalse($start, 'Kartu agenda tidak ditemukan di dashboard.');
        $end = strpos($html, '</section>', $start);

        return substr($html, $start, $end - $start);
    }

    public function test_marketing_agenda_link_points_to_tasks(): void
    {
        $agenda = $this->agendaHtml($this->userWithRole('marketing'));

        $this->assertStringContainsString(__('View all tasks'), $agenda);
        $this->assertStringContainsString(route('lead-tasks.index'), $agenda);
        $this->assertStringNotContainsString(route('customers.index'), $agenda);
    }

    public function test_lead_marketing_agenda_link_points_to_tasks(): void
    {
        $agenda = $this->agendaHtml($this->userWithRole('lead-marketing'));

        $this->assertStringContainsString(__('View all tasks'), $agenda);
        $this->assertStringContainsString('href="'.route('lead-tasks.index').'"', $agenda);
        $this->assertStringNotContainsString('href="'.route('projects.index').'"', $agenda);
    }

    public function test_management_agenda_link_points_to_projects(): void
    {
        $agenda = $this->agendaHtml($this->userWithRole('management'));

        $this->assertStringContainsString(__('View all projects'), $agenda);
        $this->assertStringContainsString(route('projects.index'), $agenda);
    }

    public function test_super_admin_agenda_link_points_to_projects(): void
    {
        $agenda = $this->agendaHtml($this->userWithRole('super-admin'));

        $this->assertStringContainsString(__('View all projects'), $agenda);
        $this->assertStringContainsString('href="'.route('projects.index').'"', $agenda);
        $this->assertStringNotContainsString('href="'.route('lead-tasks.index').'"', $agenda);
    }

    public function test_role_without_matching_page_has_no_agenda_link(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'without-agenda-page', 'guard_name' => 'web']));

        $agenda = $this->agendaHtml($user);

        $this->assertStringNotContainsString(__('View all projects'), $agenda);
        $this->assertStringNotContainsString(__('View all tasks'), $agenda);
        $this->assertStringNotContainsString(__('View all customers'), $agenda);
        $this->assertStringNotContainsString('href="'.route('lead-tasks.index').'"', $agenda);
        $this->assertStringNotContainsString('href="'.route('projects.index').'"', $agenda);
        $this->assertStringNotContainsString('href="'.route('customers.index').'"', $agenda);
    }

    public function test_sales_agenda_link_points_to_schedules(): void
    {
        $agenda = $this->agendaHtml($this->userWithRole('sales'));

        $this->assertStringContainsString(__('View all schedules'), $agenda);
        $this->assertStringContainsString(route('sales.schedules.index'), $agenda);
    }
}
