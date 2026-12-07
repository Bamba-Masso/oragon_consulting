<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskReasignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_only_collaborators_allowed_to_view_all_tasks_reach_the_page_and_its_menu_entry(): void
    {
        $manager = User::factory()->withRole('manager')->create();
        $accountant = User::factory()->withRole('comptable')->create();

        $this->actingAs($manager, 'cabinet')
            ->get(route('tasks'))
            ->assertOk()
            ->assertSee('Toutes les tâches');

        $this->actingAs($accountant, 'cabinet')
            ->get(route('tasks'))
            ->assertForbidden();

        $this->actingAs($accountant, 'cabinet')
            ->get(route('folder.tasks'))
            ->assertOk()
            ->assertDontSee('Toutes les tâches');
    }

    public function test_a_manager_reasigns_a_task_to_a_member_of_the_folder_team(): void
    {
        $manager = User::factory()->withRole('manager')->create();
        $accountant = User::factory()->withRole('comptable')->create();
        $folder = Folder::factory()->managedBy($manager)->assignedTo($accountant)->create();
        $task = Task::factory()->for($folder)->assignedTo($manager)->create();

        $this->actingAs($manager, 'cabinet')
            ->from(route('tasks'))
            ->patch(route('cabinet.tasks.reasign', $task), ['task_id' => $task->id, 'assigned_to' => $accountant->id])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('tasks'))
            ->assertSessionHas('status');

        $task->refresh();
        $this->assertSame($accountant->id, $task->assigned_to);
        $this->assertSame($manager->id, $task->updated_by);
        $this->assertCount(1, $accountant->notifications);
    }

    public function test_a_task_cannot_be_reasigned_outside_the_folder_team(): void
    {
        $manager = User::factory()->withRole('manager')->create();
        $outsider = User::factory()->withRole('comptable')->create();
        $folder = Folder::factory()->managedBy($manager)->create();
        $task = Task::factory()->for($folder)->assignedTo($manager)->create();

        $this->actingAs($manager, 'cabinet')
            ->patch(route('cabinet.tasks.reasign', $task), ['task_id' => $task->id, 'assigned_to' => $outsider->id])
            ->assertSessionHasErrorsIn('reasignTask', 'assigned_to');

        $this->assertSame($manager->id, $task->refresh()->assigned_to);
    }

    public function test_a_collaborator_without_the_right_to_assign_can_neither_see_the_button_nor_reasign(): void
    {
        $manager = User::factory()->withRole('manager')->create();
        $accountant = User::factory()->withRole('comptable')->create();
        $folder = Folder::factory()->managedBy($manager)->assignedTo($accountant)->create();
        $task = Task::factory()->for($folder)->assignedTo($accountant)->create();

        $this->actingAs($manager, 'cabinet')
            ->get(route('tasks'))
            ->assertSee('id="reasign-task-'.$task->id.'"', false);

        $this->actingAs($accountant, 'cabinet')
            ->get(route('tasks'))
            ->assertDontSee('id="reasign-task-'.$task->id.'"', false);

        $this->actingAs($accountant, 'cabinet')
            ->patch(route('cabinet.tasks.reasign', $task), ['task_id' => $task->id, 'assigned_to' => $manager->id])
            ->assertForbidden();

        $this->assertSame($accountant->id, $task->refresh()->assigned_to);
    }
}
