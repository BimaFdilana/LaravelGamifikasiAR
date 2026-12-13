<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Misi tidak lagi dikunci bertahap (supaya pemain tidak menumpuk di satu lokasi target).
 * Semua misi milik pemain yang masih 'locked' dibuka. Misi 'completed' tidak diubah.
 */
return new class extends Migration
{
    public function up()
    {
        DB::table('user_missions')
            ->where('status', 'locked')
            ->update(['status' => 'in_progress', 'updated_at' => now()]);
    }

    public function down()
    {
        // Sengaja kosong: status terkunci tidak bisa dipulihkan karena sudah tidak punya arti.
    }
};
