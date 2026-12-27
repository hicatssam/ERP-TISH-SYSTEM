<?php

namespace App\Notifications;

use App\Models\TishOrderFeedback;
use App\Services\Restaurant\OrderFeedback;
use Illuminate\Notifications\Notification;

/** Tells the manager at once that a customer was not happy, while it can still be put right. */
class WeakOrderFeedbackNotification extends Notification
{
    public function __construct(private readonly TishOrderFeedback $feedback)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $order = $this->feedback->order;

        return [
            'fingerprint' => 'weak_order_feedback_'.$order->id,
            'type' => 'weak_order_feedback',
            'title' => 'تقييم ضعيف: '.$this->feedback->rating.' من 5',
            'message' => collect([
                'الطلب '.$order->order_number,
                $order->customer?->name,
                implode('، ', OrderFeedback::reasonLabels($this->feedback->reasons)),
                $this->feedback->note,
            ])->filter()->implode(' • '),
            'order_id' => (int) $order->id,
            'order_number' => (string) $order->order_number,
            'location_id' => (int) $this->feedback->location_id,
            'url' => route('restaurant.menu.feedback.index', ['location_id' => $this->feedback->location_id], false),
            'priority' => 'high',
        ];
    }
}
