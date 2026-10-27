<?php

declare(strict_types=1);

namespace App\Ui\Page;

/**
 * Odkazy u nadpisu stránky (Upravit, Smazat…) — kontrakt `links`.
 *
 * `delete_link` je třída, podle které se frontend před smazáním zeptá,
 * stejně jako stará verze (`views/js/base.php`).
 */
final class PageLinks
{
    /** @var list<array{title: string, url: string, attributes: array{class: string}|null}> */
    private array $links = [];

    public static function start(): self
    {
        return new self;
    }

    public function link(string $title, string $url, bool $allowed = true): self
    {
        if ($allowed) {
            $this->links[] = ['title' => $title, 'url' => $url, 'attributes' => null];
        }

        return $this;
    }

    public function deleteLink(string $title, string $url, bool $allowed = true): self
    {
        if ($allowed) {
            $this->links[] = ['title' => $title, 'url' => $url, 'attributes' => ['class' => 'delete_link']];
        }

        return $this;
    }

    /** @return list<array{title: string, url: string, attributes: array{class: string}|null}> */
    public function toList(): array
    {
        return $this->links;
    }
}
