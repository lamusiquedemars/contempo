<?php

namespace Tests\Feature;

use App\Filament\Auth\CremonaSsoLogin;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CremonaSsoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_cremona_verification_failure_is_not_presented_as_a_password_error(): void
    {
        config()->set('cremona-portal.enabled', true);
        config()->set('cremona-portal.client_id', 'contempo');
        config()->set('cremona-portal.shared_secret', 'test-shared-secret');
        Http::fake(['https://cremona.maracujadigital.fr/api/v1/site-portal/authenticate' => Http::response([], 401)]);

        $user = User::factory()->create([
            'email' => 'member@contempo.test',
            'password' => 'correct-password',
        ]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CremonaSsoLogin::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'correct-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors([
                'email' => 'Votre accès Cremona ne peut pas être vérifié. Vérifiez votre rattachement à l’organisation Contempo ou contactez Maracuja Digital.',
            ]);
    }
}
