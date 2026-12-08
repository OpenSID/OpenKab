<?php

namespace Tests\Feature;

use App\Listeners\FailedLoginListener;
use App\Listeners\LoginListener;
use App\Listeners\LogoutListener;
use App\Listeners\MenuListener;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use JeroenNoten\LaravelAdminLte\Events\BuildingMenu;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EventListenerRegistrationTest extends TestCase
{
    /**
     * Setiap listener harus terdaftar tepat satu kali, tidak bergantung pada auto-discovery
     * (yang gagal diam-diam pada tenant multisite dengan folder app di-symlink).
     */
    #[Test]
    public function it_registers_each_listener_exactly_once()
    {
        $expected = [
            BuildingMenu::class => MenuListener::class,
            Login::class => LoginListener::class,
            Failed::class => FailedLoginListener::class,
            Logout::class => LogoutListener::class,
        ];

        $rawListeners = Event::getRawListeners();

        foreach ($expected as $event => $listener) {
            $registrations = array_filter(
                $rawListeners[$event] ?? [],
                fn ($registered) => is_string($registered) && $registered === $listener
            );

            $this->assertCount(1, $registrations, "Listener {$listener} untuk ".class_basename($event).' harus terdaftar tepat satu kali.');
        }
    }
}
