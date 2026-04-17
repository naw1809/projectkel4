<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TelemedicineChat;
use App\Models\User;
use App\Models\Obat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

/**
 * CONTROLLER KONSULTASI - SIAP (Pharmacare)
 * 
 * Fitur Telemedicine yang menghubungkan pasien dengan Dokter/Apoteker.
 * Dilengkapi dengan integrasi AI (Llama 3 via Groq) untuk asisten pintar SIMA.
 */
class ConsultationController extends Controller
{
    /**
     * Tampilkan daftar dokter (Direktori)
     */
    public function index()
    {
        $doctors = User::where('store_role', 'doctor')->get();
        return view('frontend.telemedicine.index', compact('doctors'));
    }

    /**
     * Tampilkan ruang obrolan dengan dokter tertentu
     */
    public function chat($doctorId)
    {
        $doctor = User::findOrFail($doctorId);
        $chats = TelemedicineChat::where('user_id', Auth::id())
            ->where('doctor_id', $doctorId)
            ->orderBy('created_at', 'asc')
            ->get();
            
        return view('frontend.telemedicine.chat', compact('doctor', 'chats'));
    }

    /**
     * Simpan pesan dari pasien
     */
    public function storeMessage(Request $request, $doctorId)
    {
        TelemedicineChat::create([
            'user_id' => Auth::id(),
            'doctor_id' => $doctorId,
            'message' => $request->message,
            'is_from_doctor' => false,
        ]);

        return redirect()->back();
    }

    /**
     * Aksi: Dokter/Admin menyetujui resep pasien
     */
    public function approvePrescription($userId)
    {
        $user = User::findOrFail($userId);
        $user->is_prescription_approved = true;
        $user->save();

        return redirect()->back()->with('success', 'Resep berhasil dikeluarkan untuk pasien.');
    }

    /**
     * AI Auto-Reply menggunakan Groq Cloud (Llama 3)
     */
    public function aiReply(Request $request)
    {
        \Log::info('AI Bot hit: ' . $request->message);

        $request->validate([
            'message' => 'required|string|max:1000',
            'doctor_id' => 'nullable|exists:users,id'
        ]);

        $apiKey = config('services.groq.api_key');
        if (!$apiKey) {
            return response()->json(['reply' => 'Maaf, layanan AI sedang tidak tersedia (API Key Kosong).']);
        }

        // Ambil daftar obat dari database untuk konteks AI (Data SIAP - Terbaru)
        $items = Obat::with('kategori')
            ->select('id', 'name', 'description', 'requires_prescription', 'kategori_id')
            ->limit(60)
            ->get()
            ->map(fn($o) => "- {$o->name}" . ($o->requires_prescription ? ' [WAJIB RESEP]' : '') . ($o->description ? ": {$o->description}" : ''))
            ->join("\n");

        $systemPrompt = <<<EOT
Kamu adalah **SIMA**, asisten pintar dan apoteker profesional dari Sistem Informasi Apotek (SIAP).
Tugas Anda adalah memberikan konsultasi kefarmasian secara formal, akurat, dan sopan dalam Bahasa Indonesia.

Panduan respons:
1. Berikan informasi valid mengenai kegunaan obat, dosis lazim, dan efek samping jika diketahui.
2. Jika obat termasuk kategori obat keras [WAJIB RESEP], Anda HARUS mengingatkan pasien untuk berkonsultasi dengan dokter.
3. Untuk gejala serius, arahkan pasien segera ke unit gawat darurat atau rumah sakit terdekat.
4. Rekomendasikan obat atau produk yang tersedia di inventaris kami secara netral.
5. Gunakan bahasa yang baku dan edukatif (Gunakan "Anda" dan "Saya/SIMA").
6. Tegaskan bahwa saran SIMA bersifat edukatif dan bukan pengganti diagnosis medis resmi.

Daftar stok obat yang tersedia saat ini:
{$items}
EOT;

        try {
            $response = Http::withToken($apiKey)->withoutVerifying()->timeout(30)->post(
                'https://api.groq.com/openai/v1/chat/completions',
                [
                    'model' => 'llama-3.3-70b-versatile',
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $request->message]
                    ],
                    'temperature' => 0.6,
                    'max_tokens' => 1024,
                    'top_p' => 1,
                ]
            );

            if ($response->successful()) {
                $data = $response->json();
                $reply = $data['choices'][0]['message']['content'] ?? '';

                if (empty($reply)) {
                    $reply = 'Maaf, sistem AI sedang mengalami gangguan sesaat.';
                }
            } else {
                \Log::error('Chatbot API Error: ' . $response->body());
                $reply = 'Maaf, asisten SIMA sedang sibuk melayani pasien lain. Silakan coba beberapa saat lagi.';
            }
        } catch (\Exception $e) {
            \Log::error('Chatbot Exception: ' . $e->getMessage());
            $reply = 'Gagal terhubung ke pusat AI SIAP. Silakan periksa koneksi Anda.';
        }

        // SIMPAN HISTORY
        if (Auth::check() && $request->filled('doctor_id')) {
            TelemedicineChat::create([
                'user_id'       => Auth::id(),
                'doctor_id'     => $request->doctor_id,
                'message'       => $request->message,
                'is_from_doctor'=> false,
            ]);
            TelemedicineChat::create([
                'user_id'       => Auth::id(),
                'doctor_id'     => $request->doctor_id,
                'message'       => $reply,
                'is_from_doctor'=> true,
            ]);
        }

        return response()->json(['reply' => $reply]);
    }
}
