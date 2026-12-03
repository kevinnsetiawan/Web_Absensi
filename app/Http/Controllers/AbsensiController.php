<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Absensi;

class AbsensiController extends Controller
{
    public function store(Request $request)
    {
        $mapel = $request->mata_pelajaran;
        $status = $request->status;

        Absensi::create([
            'siswa_id' => auth()->id(),
            'kelas' => auth()->user()->kelas,
            'tanggal' => today(),
            'mata_pelajaran' => $mapel,
            'status' => $status,
            'jam' => now()->format('H:i:s'),
        ]);

        return redirect()->back()->with('success', 'Absensi berhasil disimpan!');
    }

    public function inputRfid(Request $request)
    {
        try {
            $uid = $request->query('uid');
            
            if (!$uid) {
                return response()->json(['message' => 'UID Required'], 400);
            }

            // 1. Cari User
            $user = \App\Models\User::where('uid_rfid', $uid)->first();
            if (!$user) {
                return response()->json(['message' => 'Kartu Tidak Dikenal'], 404);
            }

            // 2. Tentukan Hari Ini (Handle English/Indo)
            $hariIni = \Carbon\Carbon::now()->locale('id')->isoFormat('dddd');
            // Fallback manual formatting if locale issues exist
            $daysMap = [
                'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 
                'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
            ];
            $englishDay = date('l');
            if (isset($daysMap[$englishDay])) {
                // Try to match db content. If DB uses Indo, we use Indo. If DB uses English, we keep English.
                // We'll check if any schedule exists with the Indo name first.
                $checkIndo = \App\Models\Jadwal::where('hari', $daysMap[$englishDay])->exists();
                if ($checkIndo) {
                    $hariIni = $daysMap[$englishDay];
                } else {
                    $hariIni = $englishDay;
                }
            }

            // 3. Ambil Semua Jadwal Hari Ini untuk Kelas User
            // Perlu lookup kelas_id dari string kelas user
            $kelasUser = \App\Models\Kelas::where('nama_kelas', $user->kelas)->first();
            
            if (!$kelasUser) {
                 return response()->json(['message' => 'Kelas Siswa Tidak Valid (' . $user->kelas . ')'], 404);
            }

            $jadwals = \App\Models\Jadwal::where('kelas_id', $kelasUser->id)
                        ->where('hari', $hariIni)
                        ->get();

            if ($jadwals->isEmpty()) {
                 return response()->json(['message' => 'Tidak Ada Jadwal Hari Ini (' . $hariIni . ')'], 404);
            }

            $totalMarked = 0;
            $markedMapels = [];

            // 4. Loop Semua Jadwal dan Mark Absensi
            foreach ($jadwals as $jadwal) {
                // Cek apakah sudah absen
                $existing = Absensi::where('siswa_id', $user->id)
                            ->where('tanggal', today())
                            ->where('jadwal_id', $jadwal->id) // Best practice use unique schedule ID check
                            ->first();

                if (!$existing) {
                    
                    // CEK KETERLAMBATAN
                    // Jika jam sekarang > 07:00:00, maka status = T (Terlambat)
                    $jamSekarang = now();
                    $batasTerlambat = \Carbon\Carbon::createFromTime(7, 0, 0); // Jam 07:00 pagi
                    
                    if ($jamSekarang->greaterThan($batasTerlambat)) {
                        $statusAbsen = 'T'; // Terlambat
                        $catatan = 'Terlambat via RFID';
                    } else {
                        $statusAbsen = 'H'; // Hadir Tepat Waktu
                        $catatan = 'Hadir via RFID (Auto)';
                    }

                    Absensi::create([
                        'siswa_id' => $user->id,
                        'kelas' => $user->kelas,
                        'tanggal' => today(),
                        'mata_pelajaran' => $jadwal->mata_pelajaran,
                        'status' => $statusAbsen,
                        'jam' => $jamSekarang->format('H:i:s'),
                        'guru_id' => $jadwal->guru_id,
                        'jadwal_id' => $jadwal->id,
                        'catatan' => $catatan
                    ]);
                    $totalMarked++;
                    $markedMapels[] = $jadwal->mata_pelajaran;
                }
            }

            if ($totalMarked == 0) {
                 return response()->json([
                    'message' => 'Sudah Absen Semua untuk ' . $hariIni,
                    'status' => 'ALREADY',
                    'siswa' => $user->name
                ]);
            }

            return response()->json([
                'message' => 'Selamat Datang ' . $user->name,
                'status' => 'SUCCESS',
                'marked_count' => $totalMarked,
                'mapels' => $markedMapels
            ]);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
