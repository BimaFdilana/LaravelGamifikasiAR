<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\Location;
use App\Models\Mission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameController extends Controller
{
    /** Urutan kategori misi: pencarian gedung dulu, lalu kuis. Tipe buku (lama) ditaruh paling akhir. */
    private const TYPE_ORDER = ['building', 'quiz', 'book'];

    /**
     * Mengambil daftar misi milik user.
     * - User baru: urutan tampil dibuat acak per kategori, supaya pemain tidak menumpuk di lokasi yang sama.
     * - User lama: misi yang baru ditambahkan admin otomatis ditambahkan di akhir daftar.
     * - Semua misi langsung terbuka (status 'in_progress' = bisa dikerjakan); tidak ada penguncian bertahap.
     */
    public function getMissions(Request $request)
    {
        $user = $request->user();

        if ($user->missions()->count() === 0) {
            $this->generateRandomMissionsForUser($user);
        } else {
            $this->appendNewMissionsForUser($user);
        }

        $missions = $user->missions()->with('badge')->get();
        return response()->json($missions);
    }

    private function orderedMissions($exceptIds = [])
    {
        $result = collect();
        foreach (self::TYPE_ORDER as $type) {
            $result = $result->merge(
                Mission::where('type', $type)->whereNotIn('id', $exceptIds)->inRandomOrder()->get()
            );
        }
        return $result;
    }

    private function generateRandomMissionsForUser($user): void
    {
        $syncData = [];
        $order = 1;
        foreach ($this->orderedMissions() as $mission) {
            $syncData[$mission->id] = [
                'order' => $order,
                'status' => 'in_progress',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $order++;
        }
        if ($syncData) $user->missions()->attach($syncData);
    }

    private function appendNewMissionsForUser($user): void
    {
        $existingIds = DB::table('user_missions')->where('user_id', $user->id)->pluck('mission_id')->all();
        $newMissions = $this->orderedMissions($existingIds);
        if ($newMissions->isEmpty()) return;

        $maxOrder = (int) DB::table('user_missions')->where('user_id', $user->id)->max('order');

        $syncData = [];
        $order = $maxOrder + 1;
        foreach ($newMissions as $mission) {
            $syncData[$mission->id] = [
                'order' => $order++,
                'status' => 'in_progress',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        $user->missions()->attach($syncData);
    }

    public function getMissionDetail(Mission $mission)
    {
        $mission->load('badge');
        return response()->json($mission);
    }

    public function getBadges()
    {
        return response()->json(Badge::all());
    }

    public function getLocations()
    {
        return response()->json(Location::all());
    }
}
