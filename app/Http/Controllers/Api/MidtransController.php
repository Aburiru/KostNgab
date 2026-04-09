<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class MidtransController extends Controller
{
    public function callback(Request $request)
    {
        $serverKey = config('midtrans.serverKey');
        $orderId = $request->input('order_id');
        $statusCode = $request->input('status_code');
        $grossAmount = $request->input('gross_amount');
        $signatureKey = $request->input('signature_key');

        $hashedKey = hash("sha512", $orderId . $statusCode . $grossAmount . $serverKey);

        Log::info('Midtrans Callback Received', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signatureKey,
            'hashed_key' => $hashedKey
        ]);

        if ($hashedKey !== $signatureKey) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $transaction = Transaction::with(['room.boardingHouse.category'])->where('code', $orderId)->first();

        if (!$transaction) {
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        $transactionStatus = $request->input('transaction_status');
        $paymentType = $request->input('payment_type');
        $fraudStatus = $request->input('fraud_status');

        switch ($transactionStatus) {
            case 'capture':
                if ($paymentType == 'credit_card') {
                    if ($fraudStatus == 'challenge') {
                        $transaction->update(['payment_status' => 'pending']);
                    } else {
                        $transaction->update(['payment_status' => 'success']);
                    }
                }
                break;
            case 'settlement':
                $transaction->update(['payment_status' => 'success']);
                break;
            case 'pending':
                $transaction->update(['payment_status' => 'pending']);
                break;
            case 'deny':
                $transaction->update(['payment_status' => 'failed']);
                break;
            case 'expire':
                $transaction->update(['payment_status' => 'expired']);
                break;
            case 'cancel':
                $transaction->update(['payment_status' => 'cancelled']);
                break;
            default:
                $transaction->update(['payment_status' => 'unknown']);
                break;
        }

        // Notification Logic
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.token');
        $from = config('services.twilio.from');

        if ($sid && $token && $from && $transactionStatus === 'settlement') {
            $twilio = new Client($sid, $token);

            $messages = "Halo *" . $transaction->name . "*, " . PHP_EOL . PHP_EOL .
                "Terima kasih, pembayaran Anda telah kami terima! Berikut adalah rincian pesanan Anda:" . PHP_EOL . PHP_EOL .
                "*DETAIL PEMESANAN*" . PHP_EOL .
                "---------------------------------------" . PHP_EOL .
                "No. Transaksi  : *" . $transaction->code . "*" . PHP_EOL .
                "Nama Kos       : *" . $transaction->room->boardingHouse->name . "*" . PHP_EOL .
                "Kategori       : *" . $transaction->room->boardingHouse->category->name . "*" . PHP_EOL .
                "Alamat         : *" . $transaction->room->boardingHouse->address . "*" . PHP_EOL .
                "---------------------------------------" . PHP_EOL . PHP_EOL .
                "*DETAIL PEMBAYARAN*" . PHP_EOL .
                "---------------------------------------" . PHP_EOL .
                "Total Bayar    : *Rp " . number_format($transaction->total_amount, 0, ',', '.') . "*" . PHP_EOL .
                "Status         : *Lunas (Settlement)*" . PHP_EOL .
                "---------------------------------------" . PHP_EOL . PHP_EOL .
                "*JADWAL CHECK-IN*" . PHP_EOL .
                "---------------------------------------" . PHP_EOL .
                "Check-in       : *" . $transaction->start_date->format('d M Y') . "*" . PHP_EOL .
                "Check-out      : *" . $transaction->start_date->copy()->addMonths($transaction->duration)->format('d M Y') . "*" . PHP_EOL .
                "Durasi         : *" . $transaction->duration . " Bulan*" . PHP_EOL .
                "---------------------------------------" . PHP_EOL . PHP_EOL .
                "Mohon tunjukkan pesan ini kepada petugas saat melakukan check-in. Jika Anda memerlukan bantuan, silakan hubungi tim dukungan kami." . PHP_EOL . PHP_EOL .
                "Sampai jumpa di kos kami!" . PHP_EOL . PHP_EOL .
                "Salam hangat," . PHP_EOL .
                "*Tim Dukungan " . config('app.name') . "*";

            // Format phone number for WhatsApp
            $recipientPhone = $transaction->phone;
            if (str_starts_with($recipientPhone, '0')) {
                $recipientPhone = '62' . substr($recipientPhone, 1);
            }
            if (!str_starts_with($recipientPhone, '+')) {
                $recipientPhone = '+' . $recipientPhone;
            }

            try {
                $twilio->messages->create(
                    "whatsapp:" . $recipientPhone,
                    [
                        "from" => "whatsapp:" . $from,
                        "body" => $messages
                    ]
                );
            } catch (\Exception $e) {
                Log::error('Twilio Error: ' . $e->getMessage());
            }
        } elseif (!$sid || !$token || !$from) {
            Log::warning('Twilio credentials not configured. Skipping notification.');
        }

        return response()->json(['message' => 'Callback processed']);
    }
}
