<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VotingSession;
use Illuminate\Database\Seeder;

class VotingSessionSeeder extends Seeder
{
    public function run(): void
    {
        $candidate = User::where('role', '!=', 'admin')->first() ?? User::first();

        VotingSession::create([
            'title' => 'Pemilihan Kandidat Admin Baru Komunitas 2026',
            'candidate_user_id' => $candidate ? $candidate->id : null,
            'description' => 'Dukung kandidat ini untuk menjadi Admin baru Komunitas Litera.',
            'deadline' => now()->addDays(14),
            'is_active' => true,
        ]);
    }
}
