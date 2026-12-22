<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Penawaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class ProposalNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Penawaran $offer,
        public string $type,
        public ?string $shareToken = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->type) {
            'proposal_revisi' => 'Permintaan revisi dari '.$this->offer->consultation->nama.' (versi '.$this->offer->versi.')',
            'proposal_ditolak' => 'Proposal ditolak oleh '.$this->offer->consultation->nama,
            'proposal_disetujui' => 'Penawaran disetujui, kegiatan Anda terjadwal',
            'proposal_deal_admin' => 'Proposal disetujui oleh '.$this->offer->consultation->nama,
            'proposal_pengingat' => 'Penawaran Anda menunggu tanggapan',
            'proposal_tidak_dibuka' => 'Proposal Anda menunggu',
            'proposal_kedaluwarsa' => 'Masa berlaku proposal telah berakhir',
            'proposal_diteruskan' => 'Penawaran kegiatan dari '.$this->offer->consultation->nama,
            default => 'Proposal kegiatan Anda (versi '.$this->offer->versi.')',
        };

        return new Envelope(
            from: new Address(config('mail.from.address'), 'Admin Empirise'),
            replyTo: [new Address(
                (string) config('services.empirise.admin_email', config('mail.from.address')),
                'Admin Empirise',
            )],
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.proposal-notification',
            text: 'emails.text.proposal-notification',
            with: [
                'offer' => $this->offer,
                'type' => $this->type,
                'pdfAttached' => in_array($this->type, ['proposal_dikirim', 'proposal_kirim_ulang'], true),
                'link' => $this->shareToken === null
                    ? route('account.offers.show', $this->offer)
                    : route('proposals.shared.show', $this->shareToken),
                'pdfLink' => route('account.offers.pdf', $this->offer),
                'whatsAppLink' => 'https://wa.me/'.config('empirise.whatsapp_number'),
            ],
        );
    }

    public function attachments(): array
    {
        if (! in_array($this->type, ['proposal_dikirim', 'proposal_kirim_ulang'], true)) {
            return [];
        }

        $this->offer->loadMissing(['consultation', 'details', 'days', 'photos']);
        $filename = 'Proposal-'.Str::slug($this->offer->consultation->nomor_konsultasi).'-V'.$this->offer->versi.'.pdf';

        return [
            Attachment::fromData(
                fn (): string => Pdf::loadView('pdf.proposal', [
                    'offer' => $this->offer,
                    'isPdf' => true,
                    'mode' => 'pdf',
                ])->output(),
                $filename,
            )->withMime('application/pdf'),
        ];
    }
}
