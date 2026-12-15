<?php

namespace App\Notifications;

use App\Models\Restaurant;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RestaurantStatusChanged extends Notification
{
    public function __construct(public Restaurant $restaurant, public string $action, public ?string $reason = null)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function text(): string
    {
        return match ($this->action) {
            'approve' => 'Congratulations! '.$this->restaurant->name.' has been approved and is now live on MyRestaurant.',
            'reject' => 'Your registration for '.$this->restaurant->name.' was not approved.'.($this->reason ? ' Reason: '.$this->reason : ''),
            'deactivate' => $this->restaurant->name.' has been deactivated by the platform administrator and is hidden from customers.',
            'activate' => $this->restaurant->name.' has been re-activated and is visible to customers again.',
            default => 'Your restaurant status was updated.',
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Restaurant status update – '.$this->restaurant->name)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->text())
            ->action('Open dashboard', route('owner.dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Restaurant '.($this->action === 'approve' ? 'approved' : $this->action.'d'),
            'message' => $this->text(),
            'url' => route('owner.dashboard'),
            'icon' => $this->action === 'approve' || $this->action === 'activate' ? 'fa-circle-check' : 'fa-circle-exclamation',
        ];
    }
}
