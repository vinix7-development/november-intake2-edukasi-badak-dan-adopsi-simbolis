<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('adoptions')) {
            $foreignColumns = collect(Schema::getForeignKeys('adoptions'))
                ->pluck('columns')
                ->flatten()
                ->all();

            Schema::table('adoptions', function (Blueprint $table) use ($foreignColumns): void {
                if (! in_array('user_id', $foreignColumns, true)) {
                    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                }

                if (! in_array('rhino_id', $foreignColumns, true)) {
                    $table->foreign('rhino_id')->references('id')->on('rhinos')->restrictOnDelete();
                }

                if (! in_array('adoption_package_id', $foreignColumns, true)) {
                    $table->foreign('adoption_package_id')->references('id')->on('adoption_packages')->restrictOnDelete();
                }
            });

            return;
        }

        Schema::create('adoptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rhino_id')->constrained()->restrictOnDelete();
            $table->foreignId('adoption_package_id')->constrained()->restrictOnDelete();
            $table->boolean('is_gift')->default(false);
            $table->string('recipient_name')->nullable();
            $table->string('recipient_email')->nullable();
            $table->text('gift_message')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adoptions');
    }
};
