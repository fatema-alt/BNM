<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('reporter')->after('email');
            $table->string('name_bn')->nullable()->after('name');
            $table->string('designation_bn')->nullable()->after('role');
            $table->string('designation_en')->nullable()->after('designation_bn');
            $table->text('bio_bn')->nullable();
            $table->text('bio_en')->nullable();
            $table->string('avatar_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'name_bn',
                'designation_bn',
                'designation_en',
                'bio_bn',
                'bio_en',
                'avatar_path',
            ]);
        });
    }
};
