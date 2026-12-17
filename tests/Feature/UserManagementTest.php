<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_add_another_admin_who_can_then_log_in(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Δεύτερος Admin',
                'email' => 'second@example.test',
                'password' => 'secret-pass-123',
                'password_confirmation' => 'secret-pass-123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $second = User::where('email', 'second@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('secret-pass-123', $second->password));
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'X',
                'email' => 'x@example.test',
                'password' => 'secret-pass-123',
                'password_confirmation' => 'different-123',
            ])
            ->call('create')
            ->assertHasFormErrors(['password']);
    }

    public function test_editing_without_a_password_keeps_the_old_one(): void
    {
        $this->actingAs(User::factory()->create());
        $other = User::factory()->create(['password' => 'original-pass-1']);

        Livewire::test(EditUser::class, ['record' => $other->getRouteKey()])
            ->fillForm(['name' => 'Νέο όνομα'])
            ->call('save')
            ->assertHasNoFormErrors();

        $other->refresh();
        $this->assertSame('Νέο όνομα', $other->name);
        $this->assertTrue(Hash::check('original-pass-1', $other->password));
    }

    public function test_you_cannot_delete_your_own_account(): void
    {
        $me = User::factory()->create();
        $this->actingAs($me);

        Livewire::test(EditUser::class, ['record' => $me->getRouteKey()])
            ->assertActionHidden('delete');
    }
}
