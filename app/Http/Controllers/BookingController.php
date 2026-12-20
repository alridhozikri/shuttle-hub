<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookingController extends Controller
{
    public function __construct(private BookingService $svc) {}

    public function index(Request $request)
    {
        $this->svc->expireOverdue();
        $this->svc->completeFinished();

        return BookingResource::collection(
            Booking::with(['court', 'latestPayment'])->where('user_id', $request->user()->id)->latest()->get()
        );
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (! $user->isProfileComplete()) {
            throw new BookingException('Lengkapi profil Anda terlebih dahulu (nama lengkap, tanggal lahir, jenis kelamin, dan nomor WhatsApp) sebelum memesan lapangan.');
        }
        $data = $request->validate([
            'court_id' => 'required|integer|exists:courts,id',
            'date' => 'required|date_format:Y-m-d',
            'start_hour' => 'required|integer|min:0|max:23',
            'hours' => 'required|integer|min:1',
        ]);
        $data['customer_name'] = $user->name;
        $data['customer_phone'] = $user->phone;

        $booking = $this->svc->create($user, $data);

        return (new BookingResource($booking->load('latestPayment')))->response()->setStatusCode(201);
    }

    public function show(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);
        $this->svc->expireOverdue();
        $this->svc->completeFinished();

        return new BookingResource($booking->refresh()->load(['court', 'latestPayment']));
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);

        return new BookingResource($this->svc->cancel($booking, 'customer')->load(['court', 'latestPayment']));
    }

    public function pay(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);
        $request->validate(['proof' => 'required|image|mimes:jpg,jpeg,png|max:2048']);
        $this->svc->uploadProof($booking, $request->file('proof'));

        return new BookingResource($booking->refresh()->load(['court', 'latestPayment']));
    }

    public function proof(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);
        $payment = $booking->payments()->latest('id')->firstOrFail();

        return Storage::response($payment->proof_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function authorizeOwner(Request $request, Booking $booking): void
    {
        $u = $request->user();
        abort_unless($u->isAdmin() || $booking->user_id === $u->id, 403, 'Bukan booking Anda.');
    }
}
