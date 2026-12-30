<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('location');
            $t->string('type');
            $t->unsignedTinyInteger('opens');
            $t->unsignedTinyInteger('closes');
            $t->string('amenities')->nullable();
            $t->text('description')->nullable();
            $t->string('photo')->nullable();
            $t->string('map_url')->nullable();
            $t->timestamps();
        });
        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('court_id')->constrained()->cascadeOnDelete();
            $t->date('play_date');
            $t->unsignedTinyInteger('start_hour');
            $t->unsignedTinyInteger('end_hour');
            $t->string('name', 100);
            $t->string('phone', 30);
            $t->unsignedTinyInteger('players');
            $t->enum('status', ['Pending', 'Confirmed', 'Cancelled'])->default('Pending');
            $t->timestamps();
            $t->index(['court_id', 'play_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('courts');
    }
};
