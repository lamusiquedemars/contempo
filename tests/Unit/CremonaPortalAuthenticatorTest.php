<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\CremonaPortalAuthenticator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CremonaPortalAuthenticatorTest extends TestCase
{
    public function test_an_unavailable_cremona_service_is_reported_as_an_access_failure(): void
    {
        config()->set('cremona-portal.enabled', true);
        config()->set('cremona-portal.client_id', 'contempo');
        config()->set('cremona-portal.shared_secret', 'test-shared-secret');
        Http::fake(fn () => throw new ConnectionException('Cremona unreachable'));

        $user = new User(['email' => 'atelier@contempolutier.fr']);

        $this->assertNull(app(CremonaPortalAuthenticator::class)->authenticate($user));
    }
}
