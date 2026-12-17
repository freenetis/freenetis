<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Comment;
use App\Models\CommentsThread;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    /** @var class-string<Comment> */
    protected $model = Comment::class;

    /** @var list<string> */
    private const array TEXTS = [
        'Platí pravidelně.',
        'Domluvený splátkový kalendář do konce roku.',
        'Platbu poslal pod špatným variabilním symbolem, přiřazeno ručně.',
        'Prosím o doplnění dokladu.',
        'Vyřízeno po telefonu.',
        'Souhlasím, můžeme pokračovat.',
        'Ověřeno na místě, je to v pořádku.',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'comments_thread_id' => CommentsThread::factory(),
            'user_id' => User::factory(),
            'text' => Czech::pick(self::TEXTS),
            'datetime' => Czech::faker()->dateTimeBetween('-1 year'),
        ];
    }
}
