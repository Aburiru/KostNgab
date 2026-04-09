<?php

namespace App\Http\Controllers;

use App\Interfaces\BoardingHouseRepositoryInterface;
use App\Interfaces\TransactionRepositoryInterface;
use App\Http\Requests\BookingShowRequest;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    private BoardingHouseRepositoryInterface $boardingHouseRepository;
    private TransactionRepositoryInterface $transactionRepository;

    public function __construct(
        BoardingHouseRepositoryInterface $boardingHouseRepository,
        TransactionRepositoryInterface $transactionRepository
    ) {
        $this->boardingHouseRepository = $boardingHouseRepository;
        $this->transactionRepository = $transactionRepository;
    }

    public function check()
    {
        return view('pages.check-booking');
    }

    public function show(BookingShowRequest $request)
    {
        $transaction = $this->transactionRepository->getTransactionDetail(
            $request->code,
            $request->email,
            $request->phone
        );

        if (!$transaction) {
            return redirect()->back()->with('error', 'Booking data not found.');
        }

        return view('pages.booking.detail', compact('transaction'));
    }

    public function saveInformation(Request $request, $slug)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'duration' => 'required|integer|min:1',
            'start_date' => 'required|date',
        ]);

        $boardingHouse = $this->boardingHouseRepository->getBoardingHousesBySlug($slug);

        if (!$boardingHouse) {
            abort(404);
        }

        $room = $boardingHouse->rooms()->findOrFail($request->room_id);

        $transaction = [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'duration' => $request->duration,
            'start_date' => $request->start_date,
            'room_id' => $room->id,
        ];

        $this->transactionRepository->saveTransactionsDataFromSession($transaction);

        return redirect()->route('booking.checkout', $slug);
    }

    public function checkout($slug)
    {
        $boardingHouse = $this->boardingHouseRepository->getBoardingHousesBySlug($slug);

        if (!$boardingHouse) {
            abort(404);
        }

        $transaction = $this->transactionRepository->getTransactionsDataFromSession();

        if (!$transaction) {
            return redirect()->route('booking', $slug);
        }

        $room = $boardingHouse->rooms()->findOrFail($transaction['room_id']);

        return view('pages.booking.checkout', compact('boardingHouse', 'room', 'transaction'));
    }

    public function payment(Request $request, $slug)
    {
        $boardingHouse = $this->boardingHouseRepository->getBoardingHousesBySlug($slug);

        if (!$boardingHouse) {
            abort(404);
        }

        $transactionData = $this->transactionRepository->getTransactionsDataFromSession();

        if (!$transactionData) {
            return redirect()->route('kos.show', $slug)->with('error', 'Session expired, please start over.');
        }

        $transactionData['payment_method'] = $request->payment_method;
        $transactionData['boarding_house_id'] = $boardingHouse->id;

        $transaction = $this->transactionRepository->saveTransaction($transactionData);

        // Set your Merchant Server Key
        \Midtrans\Config::$serverKey = config('midtrans.serverKey');
        // Set to Development/Sandbox Environment (default). Set to true for Production Environment (accept real transaction).
        \Midtrans\Config::$isProduction = config('midtrans.isProduction');
        // Set sanitization on (default)
        \Midtrans\Config::$isSanitized = config('midtrans.isSanitized');
        // Set 3DS transaction for credit card to true
        \Midtrans\Config::$is3ds = config('midtrans.is3ds');

        $params = array(
            'transaction_details' => [
                'order_id' => $transaction->code,
                'gross_amount' => $transaction->total_amount,
            ],
            'customer_details' => [
                'first_name' => $transaction->name,
                'email' => $transaction->email,
                'phone' => $transaction->phone,
            ],
            'callbacks' => [
                'finish' => route('booking.success'),
            ]
        );

        $paymentUrl = \Midtrans\Snap::createTransaction($params)->redirect_url;

        return redirect($paymentUrl);
    }

    public function success(Request $request)
    {
        $transaction = $this->transactionRepository->getTransactionByCode($request->order_id);

        if (!$transaction) {
            return redirect()->route('home')->with('error', 'Booking not found');
        }

        return view('pages.booking.success', compact('transaction'));
    }

}