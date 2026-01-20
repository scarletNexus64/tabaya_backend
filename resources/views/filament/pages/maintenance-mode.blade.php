<x-filament-panels::page>
    @if($this->data['is_maintenance'] ?? false)
        <div class="mb-6 rounded-lg bg-warning-50 dark:bg-warning-400/10 p-4 border border-warning-600 dark:border-warning-400">
            <div class="flex items-start gap-3">
                <svg class="h-5 w-5 text-warning-600 dark:text-warning-400 mt-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <div class="flex-1">
                    <p class="text-sm font-semibold text-warning-800 dark:text-warning-300">
                        ⚠️ Le site est actuellement en mode maintenance
                    </p>
                    <p class="mt-1 text-sm text-warning-700 dark:text-warning-400">
                        Secret d'accès: <code class="px-1.5 py-0.5 rounded bg-warning-100 dark:bg-warning-900 font-mono text-xs">{{ $this->data['secret'] }}</code>
                    </p>
                </div>
            </div>
        </div>
    @endif

    <form wire:submit="save">
        {{ $this->form }}

        <x-filament-panels::form.actions
            :actions="$this->getFormActions()"
            :full-width="$this->hasFullWidthFormActions()"
        />
    </form>

    <x-filament-actions::modals />
</x-filament-panels::page>
