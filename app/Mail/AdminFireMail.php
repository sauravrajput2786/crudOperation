<?php

namespace App\Mail;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminFireMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Student $recipient;
    public string  $mailsubject;
    public string  $mailbody;
    public Student $sender;

    public function __construct(Student $recipient, string $subject, string $body, Student $sender)
    {
        $this->recipient = $recipient;
        $this->mailsubject   = $subject;
        $this->mailbody      = $body;
        $this->sender    = $sender;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailsubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.fire-mail',
        );
    }
}