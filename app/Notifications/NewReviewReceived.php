<?php

namespace App\Notifications;

use App\Models\Review;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewReviewReceived extends Notification
{
    public function __construct(public Review $review)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New '.$this->review->rating.'★ review for '.$this->review->restaurant->name)
            ->line('"'.$this->review->title.'" by '.$this->review->customer_name)
            ->action('View reviews', route('owner.reviews.index'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New '.$this->review->rating.'★ review',
            'message' => $this->review->customer_name.': '.$this->review->title,
            'url' => route('owner.reviews.index'),
            'icon' => 'fa-star',
        ];
    }
}
