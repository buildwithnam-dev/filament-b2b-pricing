<?php

declare(strict_types=1);

namespace Workbench\App\Filament\Pages;

use Filament\Auth\Pages\Login;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

final class DemoLogin extends Login
{
    public function mount(): void
    {
        parent::mount();

        $this->form->fill([
            'email' => 'admin@demo.test',
            'password' => 'password',
            'remember' => true,
        ]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('Demo credentials: <strong>admin@demo.test</strong> / <strong>password</strong>');
    }
}
