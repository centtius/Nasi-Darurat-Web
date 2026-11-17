<?php

namespace App\Filament\Pages;

use App\Support\SupportInbox;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

class SupportMessages extends Page
{
    protected static string $view = 'support-messages';
    protected static ?string $slug = 'pesan-aplikasi';
    protected static ?string $title = 'Pesan Aplikasi';
    protected static bool $shouldRegisterNavigation = false;

    #[Url]
    public ?int $owner = null;
    #[Url]
    public string $channel = 'recipient';
    public string $search = '';
    public string $draft = '';

    public function selectConversation(int $owner, string $channel): void
    {
        app(SupportInbox::class)->staff(auth()->user());
        app(SupportInbox::class)->channel($channel);
        $this->owner = $owner;
        $this->channel = $channel;
        $this->draft = '';
        $this->resetValidation();
    }

    public function send(): void
    {
        $inbox = app(SupportInbox::class);
        $inbox->staff(auth()->user());
        $this->validate(['draft' => ['required', 'string', 'max:2000'], 'owner' => ['required', 'integer']]);
        $inbox->send(auth()->user(), $this->owner, $this->channel, $this->draft);
        $this->draft = '';
    }

    protected function getViewData(): array
    {
        $inbox = app(SupportInbox::class);
        $threads = $inbox->threads(auth()->user(), $this->search);
        $inbox->channel($this->channel);
        $messages = $this->owner ? $inbox->messages($this->owner, $this->channel) : collect();
        if ($this->owner) $inbox->read(auth()->user(), $this->owner, $this->channel, $messages->pluck('id')->all());
        return compact('threads', 'messages');
    }
}
