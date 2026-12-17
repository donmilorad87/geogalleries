<?php

namespace App\Gdpr;

use App\Models\AuthorEarning;
use App\Models\Order;
use App\Models\StorePhoto;
use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;

/**
 * Store purchases and author earnings (GDPR export + erasure; config/gdpr.php). Orders and earnings are accounting
 * records that must be kept, so erasure anonymises them instead of deleting: the user link goes (FK nullOnDelete) and
 * the author's name is replaced. Sold photos stay in the store under the photo licence, without the author's name.
 */
class StoreSource implements DataSource
{
    public const ANONYMOUS = 'Deleted author';

    public function key(): string
    {
        return 'store';
    }

    public function label(): string
    {
        return 'Photo store';
    }

    public function export(Model $user): iterable
    {
        return [
            'purchases' => Order::where('user_id', $user->getKey())->get()->map(fn (Order $order) => [
                'product' => $order->product_title,
                'amount' => $order->amount(),
                'status' => $order->status,
                'payment' => $order->gateway,
                'created_at' => (string) $order->created_at,
                'paid_at' => (string) $order->paid_at,
            ])->all(),
            'earnings' => AuthorEarning::where('author_id', $user->getKey())->with('order:id,product_title')->get()->map(fn (AuthorEarning $earning) => [
                'product' => $earning->order->product_title,
                'amount' => $earning->amount(),
                'paid_out_at' => (string) $earning->paid_out_at,
            ])->all(),
            'photos_in_store' => StorePhoto::where('author_id', $user->getKey())->pluck('title')->all(),
        ];
    }

    public function erase(Model $user): void
    {
        AuthorEarning::where('author_id', $user->getKey())->update(['author_name' => self::ANONYMOUS, 'author_id' => null]);
        StorePhoto::where('author_id', $user->getKey())->update(['author_name' => self::ANONYMOUS, 'author_id' => null]);
        Order::where('user_id', $user->getKey())->update(['user_id' => null]);
    }
}
