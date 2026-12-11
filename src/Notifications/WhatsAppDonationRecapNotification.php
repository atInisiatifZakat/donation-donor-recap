<?php

declare(strict_types=1);

namespace Inisiatif\DonationRecap\Notifications;

use Illuminate\Bus\Queueable;
use Inisiatif\DonationRecap\Models\Donor;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Inisiatif\WhatsappQontakPhp\Message\Body;
use Inisiatif\DonationRecap\Models\DonorPhone;
use Inisiatif\WhatsappQontakPhp\Message\Header;
use Inisiatif\WhatsappQontakPhp\Message\Message;
use Inisiatif\DonationRecap\Models\DonationRecap;
use Inisiatif\WhatsappQontakPhp\Message\Language;
use Inisiatif\WhatsappQontakPhp\Message\Receiver;
use Inisiatif\DonationRecap\DonationRecap as Recap;
use Inisiatif\WhatsappQontakPhp\Illuminate\Envelope;
use Inisiatif\DonationRecap\Models\DonationRecapDonor;
use Inisiatif\WhatsappQontakPhp\Illuminate\QontakChannel;
use Inisiatif\WhatsappQontakPhp\Illuminate\HasQontakSubject;
use Inisiatif\WhatsappQontakPhp\Illuminate\QontakNotification;
use Inisiatif\WhatsappQontakPhp\Illuminate\QontakBulkNotification;
use Inisiatif\WhatsappQontakPhp\Illuminate\QueuedQontakNotification;

final class WhatsAppDonationRecapNotification extends Notification implements HasQontakSubject, QontakBulkNotification, QontakNotification, ShouldQueue
{
    use Queueable;
    use QueuedQontakNotification;

    public function __construct(
        private readonly DonationRecap $donationRecap,
        private readonly DonationRecapDonor $donationRecapDonor
    ) {}

    public function via(): array
    {
        return [QontakChannel::class];
    }

    public function toQontak($notifiable): Envelope
    {
        $phone = $this->getPhoneNumber();
        $name = $this->donationRecapDonor->getAttribute('donor_name');
        $period = $this->donationRecap->getPeriodInString();

        /** @var string $fileUrl */
        $fileUrl = $this->donationRecapDonor->getResultFileUrl();

        $receiver = new Receiver($phone, $name);

        $header = new Header('DOCUMENT', $fileUrl, 'REKAP-ZISWAF.pdf');

        $body = [new Body($name), new Body($period)];

        $message = new Message($receiver, new Language('id'), $body, $header);

        return new Envelope(Recap::getWhatsAppTemplateId(), Recap::getWhatsAppChannelId(), $message);
    }

    private function getPhoneNumber(): string
    {
        $this->donationRecapDonor->loadMissing('donor');

        /** @var Donor $donor */
        $donor = $this->donationRecapDonor->getRelation('donor');

        /** @var DonorPhone $phone */
        $phone = $donor->getPhone();

        return $phone->getAttribute('number');
    }

    public function getQontakSubject(): DonationRecapDonor
    {
        return $this->donationRecapDonor;
    }
}
