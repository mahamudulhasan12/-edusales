<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('social_links', function (Blueprint $table) {
            $table->id();
            $table->text('facebook_url')->nullable();
            $table->text('instagram_url')->nullable();
            $table->text('youtube_url')->nullable();
            $table->text('whatsapp_url')->nullable();
            $table->timestamps();
        });

        DB::table('social_links')->insert([
            'id' => 1,
            'facebook_url' => 'https://www.facebook.com/edusales',
            'instagram_url' => 'https://www.instagram.com/edusales',
            'youtube_url' => 'https://www.youtube.com/@edusales',
            'whatsapp_url' => 'https://wa.me/'.preg_replace('/\D+/', '', (string) config('services.whatsapp.number')).'?text='.urlencode('Hi edusales, I need help.'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('social_links');
    }
};
