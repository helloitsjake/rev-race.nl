<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mijn garage 2.0 (29-12-2026): kenteken, kilometerstanden, onderhoudslogboek en Garage Plus.
 * motor_id mag leeg zijn (motor alleen bekend via de RDW) en het logboek overleeft het opschonen van
 * de motortabel: nullOnDelete in plaats van cascade. Geen limiet meer en twee keer hetzelfde model mag.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('garage_motors_new', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('motor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nickname', 80)->nullable();
            $table->text('plate')->nullable();          // versleuteld (cast in het model)
            $table->string('brand', 80)->nullable();
            $table->string('model', 120)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->text('rdw')->nullable();            // momentopname uit de RDW, zonder kenteken
            $table->timestamp('rdw_checked_at')->nullable();
            $table->string('usage', 20)->default('toer');
            $table->unsignedTinyInteger('km_reminder_months')->nullable();
            $table->timestamp('km_reminded_at')->nullable();
            $table->string('advice_mailed', 100)->nullable(); // welk pitcrew-advies al gemaild is
            $table->unsignedInteger('insurance_month_cents')->nullable();
            $table->unsignedInteger('tax_quarter_cents')->nullable();
            $table->decimal('fuel_per_100', 4, 1)->nullable();
            $table->unsignedSmallInteger('start_number')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'sort_order']);
        });

        foreach (DB::table('garage_motors')->orderBy('id')->get() as $row) {
            $motor = DB::table('motors')->find($row->motor_id);
            DB::table('garage_motors_new')->insert([
                'id' => $row->id, 'user_id' => $row->user_id, 'motor_id' => $row->motor_id,
                'nickname' => $row->nickname, 'sort_order' => $row->sort_order, 'created_at' => $row->created_at,
                'brand' => $motor?->brand, 'model' => $motor?->model, 'year' => $motor?->year,
            ]);
        }
        Schema::drop('garage_motors');
        Schema::rename('garage_motors_new', 'garage_motors');

        Schema::create('mileage_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_motor_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('km');
            $table->date('read_on');
            $table->index(['garage_motor_id', 'read_on']);
        });

        Schema::create('maintenance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_motor_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10);               // done of planned
            $table->string('type', 20);
            $table->string('title', 120)->nullable();
            $table->date('happened_on')->nullable();    // uitgevoerd op
            $table->unsignedInteger('km')->nullable();
            $table->date('due_on')->nullable();         // gepland: datum en/of kilometerstand
            $table->unsignedInteger('due_km')->nullable();
            $table->string('done_by', 10)->nullable();  // self of shop
            $table->string('shop_name', 120)->nullable();
            $table->unsignedInteger('cost_cents')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->index(['garage_motor_id', 'status']);
        });

        Schema::create('maintenance_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_entry_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('mime', 40);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('track_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_motor_id')->constrained()->cascadeOnDelete();
            $table->date('ridden_on');
            $table->string('circuit', 80);
            $table->unsignedTinyInteger('sessions')->nullable();
            $table->string('tyres', 120)->nullable();
            $table->decimal('front_bar', 3, 2)->nullable();
            $table->decimal('rear_bar', 3, 2)->nullable();
            $table->string('brakes', 120)->nullable();
            $table->string('best_lap', 12)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['garage_motor_id', 'ridden_on']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('garage_mail')->default(true);
            $table->timestamp('plus_interest_at')->nullable();
        });
    }

    public function down(): void
    {
        // Terugdraaien zou kentekens en logboeken weggooien. Herstel daarvoor de back-up.
        throw new RuntimeException('Garage 2.0 terugdraaien kan alleen met een back-up van de database.');
    }
};
