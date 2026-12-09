<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('breaking_tickers')) {
            Schema::create('breaking_tickers', function (Blueprint $table) {
                $table->id();
                $table->string('locale', 5)->default('bn')->index();
                $table->string('title');
                $table->string('url')->nullable();
                $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamp('expires_at')->nullable()->index();
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('users', 'two_factor_secret')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('two_factor_secret')->nullable()->after('password');
                $table->boolean('two_factor_enabled')->default(false)->after('two_factor_secret');
                $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_enabled');
            });
        }

        if (! Schema::hasColumn('articles', 'deleted_at')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->text('correction_note')->nullable()->after('body');
                $table->timestamp('corrected_at')->nullable()->after('correction_note');
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('article_revisions')) {
            Schema::create('article_revisions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->string('subtitle')->nullable();
                $table->text('excerpt')->nullable();
                $table->longText('body');
                $table->text('correction_note')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('article_comments')) {
            Schema::create('article_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
                $table->string('author_name');
                $table->string('author_email')->nullable();
                $table->text('body');
                $table->string('status')->default('pending')->index(); // pending | approved | rejected
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('article_comments');
        Schema::dropIfExists('article_revisions');

        Schema::table('articles', function (Blueprint $table) {
            if (Schema::hasColumn('articles', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
            if (Schema::hasColumn('articles', 'correction_note')) {
                $table->dropColumn(['correction_note', 'corrected_at']);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'two_factor_secret')) {
                $table->dropColumn(['two_factor_secret', 'two_factor_enabled', 'two_factor_confirmed_at']);
            }
        });

        Schema::dropIfExists('breaking_tickers');
    }
};
