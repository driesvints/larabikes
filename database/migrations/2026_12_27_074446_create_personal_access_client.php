<?php

use Illuminate\Database\Migrations\Migration;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app(ClientRepository::class)->createPersonalAccessGrantClient('Larabikes API tokens', 'users');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Client::where('name', 'Larabikes API tokens')->where('provider', 'users')
            ->whereJsonContains('grant_types', 'personal_access')->update(['revoked' => true]);
    }
};
