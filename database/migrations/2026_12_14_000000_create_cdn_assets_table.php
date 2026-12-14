<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pemetaan file lokal -> aset di CDNKroombox.
     * local_path memakai format yang sama dengan asset(), mis. "photo/123_x.jpg",
     * "images/footer-bg.jpg", "storage/profile/abc.jpg", "uploads/bukti_bayar/BUKTI-001.jpg".
     */
    public function up(): void
    {
        Schema::create('cdn_assets', function (Blueprint $table) {
            $table->id();
            $table->string('local_path', 500)->unique();
            $table->string('cdn_id', 100);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->boolean('is_private')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cdn_assets');
    }
};
