<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('media_items')) {
            Schema::create('media_items', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('file_path');
                $table->string('webp_path')->nullable();
                $table->json('variants')->nullable();
                $table->string('mime_type')->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->unsignedInteger('width')->nullable();
                $table->unsignedInteger('height')->nullable();
                $table->string('alt_text')->nullable();
                $table->string('caption')->nullable();
                $table->string('credit_type')->default('BNM'); // BNM | Illustration | Agency
                $table->string('photographer')->nullable();
                $table->string('source')->nullable();
                $table->string('license')->default('All Rights Reserved');
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('articles', 'media_item_id') || ! Schema::hasColumn('articles', 'photo_credit_type')) {
            Schema::table('articles', function (Blueprint $table) {
                if (! Schema::hasColumn('articles', 'media_item_id')) {
                    $table->foreignId('media_item_id')->nullable()->after('author_id')->constrained('media_items')->nullOnDelete();
                }
                if (! Schema::hasColumn('articles', 'photo_credit_type')) {
                    $table->string('photo_credit_type')->nullable()->after('image_alt'); // BNM | Illustration | Agency
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('media_item_id');
            $table->dropColumn('photo_credit_type');
        });

        Schema::dropIfExists('media_items');
    }
};
