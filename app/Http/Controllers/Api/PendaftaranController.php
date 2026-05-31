<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Instansi;
use App\Models\PendaftaranHeader;
use App\Models\PendaftaranDetail;
use App\Models\MasterKamar;
use App\Models\MasterKelas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PendaftaranController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_instansi' => 'required|string|max:255',
            'npsn' => 'required|string|max:50',
            'kuartal_id' => 'required|integer',
            'surat_rekomendasi' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $instansi = Instansi::firstOrCreate(
                ['npsn' => $request->npsn],
                ['user_id' => $request->user()->id, 'nama_instansi' => $request->nama_instansi]
            );

            $path = null;
            if ($request->hasFile('surat_rekomendasi')) {
                $path = $request->file('surat_rekomendasi')->store('surat_rekomendasi', 'public');
            }

            $header = PendaftaranHeader::create([
                'instansi_id' => $instansi->id,
                'kuartal_id' => $request->kuartal_id,
                'surat_rekomendasi' => $path,
                'total' => 0,
                'status_pembayaran' => 'unpaid'
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Pendaftaran instansi berhasil dibuat.',
                'data' => $header
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Terjadi kesalahan server.', 'details' => $e->getMessage()], 500);
        }
    }

    public function bulkImport(Request $request, $headerId)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $header = PendaftaranHeader::findOrFail($headerId);

        try {
            DB::beginTransaction();

            // Pessimistic Locking
            $header = PendaftaranHeader::where('id', $headerId)->lockForUpdate()->first();

            $file = $request->file('file');
            $handle = fopen($file->getRealPath(), "r");
            $headerRow = true;

            $students = [];
            while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if ($headerRow) {
                    $headerRow = false;
                    continue;
                }
                
                // Asumsi format CSV: Nama, Gender (L/P), Tingkat ID
                if (count($row) >= 3) {
                    $tingkatId = $row[2];
                    $gender = $row[1];
                    
                    $kelasId = null;
                    $statusKelas = 2; // Default: Waiting List
                    
                    // Alokasi Kelas dengan Pessimistic Locking
                    $kelas = MasterKelas::where('tingkat_id', $tingkatId)
                                ->whereColumn('terisi', '<', 'kapasitas')
                                ->lockForUpdate()
                                ->first();
                                
                    if ($kelas) {
                        $kelasId = $kelas->id;
                        $statusKelas = 1; // Sukses
                        $kelas->terisi += 1;
                        $kelas->save();
                    }
                    
                    $kamarId = null;
                    $statusKamar = 2; // Default: Waiting List
                    
                    // Alokasi Kamar dengan Pessimistic Locking
                    $kamar = MasterKamar::where('gender_tipe', $gender)
                                ->whereColumn('terisi', '<', 'kapasitas')
                                ->lockForUpdate()
                                ->first();
                                
                    if ($kamar) {
                        $kamarId = $kamar->id;
                        $statusKamar = 1; // Sukses
                        $kamar->terisi += 1;
                        $kamar->save();
                    }

                    $students[] = [
                        'header_id' => $header->id,
                        'nama_siswa' => $row[0],
                        'gender' => $gender,
                        'tingkat_id' => $tingkatId,
                        'kelas_id' => $kelasId,
                        'kamar_id' => $kamarId,
                        'status_alokasi_kelas' => $statusKelas,
                        'status_alokasi_kamar' => $statusKamar,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                }
            }
            fclose($handle);

            if (!empty($students)) {
                PendaftaranDetail::insert($students);
                
                // Update total pendaftar di header
                $header->total += count($students);
                $header->save();

                // Hitung tagihan (Siswa sukses alokasi kelas & kamar)
                $jumlahSukses = 0;
                foreach ($students as $student) {
                    if ($student['status_alokasi_kelas'] == 1 && $student['status_alokasi_kamar'] == 1) {
                        $jumlahSukses++;
                    }
                }
                
                $totalTagihan = $jumlahSukses * 1500000;
                
                \App\Models\Invoice::updateOrCreate(
                    ['header_id' => $header->id],
                    ['jumlah_tagihan' => \Illuminate\Support\Facades\DB::raw('jumlah_tagihan + ' . $totalTagihan), 'status' => 'unpaid']
                );
            }

            DB::commit();

            return response()->json([
                'message' => 'Import siswa berhasil.',
                'total_imported' => count($students)
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Terjadi kesalahan saat import.', 'details' => $e->getMessage()], 500);
        }
    }

    public function addStudents(Request $request, $headerId)
    {
        $validator = Validator::make($request->all(), [
            'students' => 'required|array',
            'students.*.nama_siswa' => 'required|string|max:255',
            'students.*.gender' => 'required|in:L,P',
            'students.*.tingkat_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $header = PendaftaranHeader::findOrFail($headerId);

        try {
            DB::beginTransaction();

            $header = PendaftaranHeader::where('id', $headerId)->lockForUpdate()->first();

            $studentsToInsert = [];
            foreach ($request->students as $studentData) {
                $tingkatId = $studentData['tingkat_id'];
                $gender = $studentData['gender'];
                
                $kelasId = null;
                $statusKelas = 2; // Waiting List
                
                $kelas = MasterKelas::where('tingkat_id', $tingkatId)
                            ->whereColumn('terisi', '<', 'kapasitas')
                            ->lockForUpdate()
                            ->first();
                            
                if ($kelas) {
                    $kelasId = $kelas->id;
                    $statusKelas = 1;
                    $kelas->terisi += 1;
                    $kelas->save();
                }
                
                $kamarId = null;
                $statusKamar = 2;
                
                $kamar = MasterKamar::where('gender_tipe', $gender)
                            ->whereColumn('terisi', '<', 'kapasitas')
                            ->lockForUpdate()
                            ->first();
                            
                if ($kamar) {
                    $kamarId = $kamar->id;
                    $statusKamar = 1;
                    $kamar->terisi += 1;
                    $kamar->save();
                }

                $studentsToInsert[] = [
                    'header_id' => $header->id,
                    'nama_siswa' => $studentData['nama_siswa'],
                    'gender' => $gender,
                    'tingkat_id' => $tingkatId,
                    'kelas_id' => $kelasId,
                    'kamar_id' => $kamarId,
                    'status_alokasi_kelas' => $statusKelas,
                    'status_alokasi_kamar' => $statusKamar,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            if (!empty($studentsToInsert)) {
                PendaftaranDetail::insert($studentsToInsert);
                
                $header->total += count($studentsToInsert);
                $header->save();

                $jumlahSukses = 0;
                foreach ($studentsToInsert as $student) {
                    if ($student['status_alokasi_kelas'] == 1 && $student['status_alokasi_kamar'] == 1) {
                        $jumlahSukses++;
                    }
                }
                
                if ($jumlahSukses > 0) {
                    $totalTagihan = $jumlahSukses * 1500000;
                    
                    \App\Models\Invoice::updateOrCreate(
                        ['header_id' => $header->id],
                        ['jumlah_tagihan' => \Illuminate\Support\Facades\DB::raw('jumlah_tagihan + ' . $totalTagihan), 'status' => 'unpaid']
                    );
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Penambahan siswa berhasil.',
                'total_added' => count($studentsToInsert)
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Terjadi kesalahan saat menyimpan.', 'details' => $e->getMessage()], 500);
        }
    }

    public function show($headerId)
    {
        $header = PendaftaranHeader::with([
            'instansi',
            'details.kelas',
            'details.kamar',
            'invoice'
        ])->find($headerId);

        if (!$header) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        return response()->json([
            'data' => $header
        ], 200);
    }

    public function pay($headerId)
    {
        $invoice = \App\Models\Invoice::where('header_id', $headerId)->first();
        if (!$invoice) {
            return response()->json(['message' => 'Invoice tidak ditemukan.'], 404);
        }

        $invoice->status = 'paid';
        $invoice->save();

        $header = PendaftaranHeader::find($headerId);
        $header->status_pembayaran = 'paid';
        $header->save();

        return response()->json(['message' => 'Pembayaran berhasil simulasi.'], 200);
    }
}
