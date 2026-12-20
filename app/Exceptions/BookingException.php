<?php

namespace App\Exceptions;

use Exception;

/** Pelanggaran aturan bisnis. status: 422 (aturan) atau 409 (slot bentrok). */
class BookingException extends Exception
{
    public function __construct(string $message, public int $status = 422)
    {
        parent::__construct($message);
    }

    public function render()
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
