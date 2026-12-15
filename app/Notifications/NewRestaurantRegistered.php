<?php

namespace App\Notifications;

use App\Models\Restaurant;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewRestaurantRegistered extends Notification
{
    public function __construct(public Restaurant $restaurant)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New restaurant registration: '.$this->restaurant->name)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->restaurant->name.' ('.$this->restaurant->city.') has registered and is waiting for approval.')
            ->action('Review registration', route('admin.restaurants.show', $this->restaurant));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New restaurant registration',
            'message' => $this->restaurant->name.' from '.$this->restaurant->city.' is waiting for approval.',
            'url' => route('admin.restaurants.show', $this->restaurant),
            'icon' => 'fa-store',
        ];
    }
}
