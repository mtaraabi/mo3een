<?php

namespace App\Livewire;

use App\Enums\Theme;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Light / dark / follow-the-device switch at the bottom of the sidebar. Saved on the user's account.
 */
class ThemeSwitcher extends Component
{
    public string $theme = 'system';

    public function mount(): void
    {
        $this->theme = (Auth::user()->theme ?? Theme::System)->value;
    }

    public function setTheme(string $theme): void
    {
        $choice = Theme::tryFrom($theme) ?? abort(422);

        Auth::user()->update(['theme' => $choice]);
        $this->theme = $choice->value;

        $this->js("window.applyTheme('{$choice->value}')");
    }

    public function render(): View
    {
        return view('livewire.theme-switcher', [
            'current' => Theme::from($this->theme),
        ]);
    }
}
