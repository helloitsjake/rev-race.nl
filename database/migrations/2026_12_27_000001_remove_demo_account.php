<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demo-account verwijderen (27-12-2026, op verzoek van Jake). De inloggegevens stonden openbaar op
 * /login; die regel is met de rebranding weggehaald. Ruimt ook de garage, sessies en de koppeling in
 * logs op (logs blijven bestaan, alleen zonder gebruiker).
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('users')->where('email', 'demo@revrace.nl')->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }

        foreach (['simulation_logs', 'simulation_results', 'ai_usage_logs'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'user_id')) {
                DB::table($table)->whereIn('user_id', $ids)->update(['user_id' => null]);
            }
        }
        foreach (['garage_motors', 'sessions'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'user_id')) {
                DB::table($table)->whereIn('user_id', $ids)->delete();
            }
        }
        DB::table('users')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        // Bewust niet terug te zetten.
    }
};
