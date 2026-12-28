<?php

namespace App\Mail;

use App\Support\SiteBrand;

use App\Models\Supplier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SupplierForgotMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public $email;
    public $token;

    public function __construct(Supplier $email, string $token)
    {
        $this->email = $email;
        $this->token = $token;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Reset your '.SiteBrand::name().' supplier password')
            ->view('frontend.mail.supplier-forgot-password')
            ->with([
                'supplier' => $this->email,
                'token' => $this->token,
            ]);
    }
}
