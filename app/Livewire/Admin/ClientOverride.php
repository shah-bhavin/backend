<?php

namespace App\Livewire\Admin;

use App\Livewire\Client\FdManager;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.app')]
#[Title('Admin Client Portfolio Override')]
class ClientOverride extends FdManager
{
    public function mount(?int $targetClientId = null): void
    {
        $clientId = $targetClientId ?? (int) request()->route('client');
        User::query()->findOrFail($clientId);
        parent::mount($clientId);
    }

    public function render(\App\Services\FdCalculationService $calculator): View
    {
        return parent::render($calculator);
    }
}