<?php

namespace Tests\Feature\Concerns;

use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

trait SeedsDemoData
{
    protected Restaurant $spice;
    protected Restaurant $cafe;
    protected User $owner;
    protected User $cafeOwner;
    protected User $superAdmin;

    protected function seedDemo(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->spice = Restaurant::where('slug', 'spice-garden')->firstOrFail();
        $this->cafe = Restaurant::where('slug', 'brew-bite-cafe')->firstOrFail();
        $this->owner = $this->spice->owner;
        $this->cafeOwner = $this->cafe->owner;
        $this->superAdmin = User::where('role', 'super_admin')->firstOrFail();
    }
}
