<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_edit_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_file_id')->nullable()->constrained('document_files')->nullOnDelete();
            $table->foreignId('saved_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('storage_key');
            $table->string('media_type')->nullable();
            $table->unsignedBigInteger('byte_size')->default(0);
            $table->string('sha256', 64);
            $table->timestamp('saved_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_edit_snapshots');
    }
};
