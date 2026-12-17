<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained();
            $t->json('state');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
