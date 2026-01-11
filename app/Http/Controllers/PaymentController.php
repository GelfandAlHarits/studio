<?php 
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pemesanan;
use App\Models\JadwalStudio;

class PaymentController extends Controller
{
    public function receive(Request $request)
    {
        // 1. Ambil data dari Midtrans
        $status = $request->transaction_status;
        $orderId = $request->order_id; // Ini biasanya berisi id_pemesanan

        // 2. Cari data pemesanan di database
        $pemesanan = Pemesanan::find($orderId);

        if (!$pemesanan) return response()->json(['message' => 'Not Found'], 404);

        // 3. Logika jika pembayaran BERHASIL (settlement atau capture)
        if ($status == 'settlement' || $status == 'capture') {
            
            // Update status pemesanan
            $pemesanan->update(['status_pemesanan' => 'lunas']);

            // UPDATE JADWAL MENJADI BOOKED
            // Kita gunakan relasi yang sudah Anda buat di model Pemesanan
            JadwalStudio::where('id_jadwal', $pemesanan->id_jadwal)
                ->update(['status' => 'booked']);
        } 
        
        // 4. Logika jika pembayaran GAGAL/Expired
        elseif ($status == 'expire' || $status == 'cancel') {
            $pemesanan->update(['status_pemesanan' => 'batal']);
            
            // Kembalikan jadwal menjadi tersedia lagi
            JadwalStudio::where('id_jadwal', $pemesanan->id_jadwal)
                ->update(['status' => 'tersedia']);
        }

        return response()->json(['message' => 'OK']);
    }


}