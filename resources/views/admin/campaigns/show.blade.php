@extends('layouts.admin')

@section('title', $campaign->title)
@section('page-title', 'Détails de la campagne')

@section('content')
<div class="space-y-6">
    <!-- Header with actions -->
    <div class="flex justify-between items-center">
        <a href="{{ route('admin.campaigns.index') }}" class="text-indigo-600 hover:text-indigo-800 flex items-center">
            <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Retour à la liste
        </a>
        <div class="space-x-2">
            @if($campaign->status === 'pending')
                <button class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                    Approuver
                </button>
                <button class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                    Rejeter
                </button>
            @endif
        </div>
    </div>

    <!-- Campaign Info -->
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-2xl font-bold text-gray-900">{{ $campaign->title }}</h3>
            <div class="mt-2 flex items-center space-x-4 text-sm text-gray-500">
                <span>Par {{ $campaign->user->name }}</span>
                @if($campaign->category)
                    <span>•</span>
                    <span>{{ $campaign->category->name }}</span>
                @endif
                <span>•</span>
                <span>Créée le {{ $campaign->created_at->format('d/m/Y') }}</span>
            </div>
        </div>

        <div class="px-6 py-6">
            <!-- Progress -->
            <div class="mb-6">
                <div class="flex justify-between mb-2">
                    <span class="text-2xl font-bold text-gray-900">{{ number_format($campaign->current_amount, 0, ',', ' ') }} FCFA</span>
                    <span class="text-lg text-gray-600">sur {{ number_format($campaign->goal_amount, 0, ',', ' ') }} FCFA</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-3">
                    <div class="bg-indigo-600 h-3 rounded-full" style="width: {{ min(100, $campaign->getProgressPercentage()) }}%"></div>
                </div>
                <div class="mt-2 flex justify-between text-sm text-gray-600">
                    <span>{{ number_format($campaign->getProgressPercentage(), 1) }}% atteint</span>
                    <span>{{ $campaign->contributors_count }} contributeurs</span>
                </div>
            </div>

            <!-- Description -->
            <div class="prose max-w-none">
                <h4 class="text-lg font-semibold text-gray-900 mb-2">Description</h4>
                <p class="text-gray-700 whitespace-pre-line">{{ $campaign->description }}</p>
            </div>

            <!-- Dates -->
            <div class="mt-6 grid grid-cols-2 gap-4">
                <div>
                    <dt class="text-sm font-medium text-gray-500">Date de début</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $campaign->start_date ? $campaign->start_date->format('d/m/Y') : 'Non définie' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Date de fin</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $campaign->end_date ? $campaign->end_date->format('d/m/Y') : 'Non définie' }}</dd>
                </div>
            </div>
        </div>
    </div>

    <!-- Contributions List -->
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Contributions ({{ $campaign->contributions->count() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contributeur</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Montant</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($campaign->contributions as $contribution)
                    <tr>
                        <td class="px-6 py-4">
                            @if($contribution->is_anonymous)
                                <span class="text-sm text-gray-500 italic">Anonyme</span>
                            @else
                                <span class="text-sm text-gray-900">{{ $contribution->user->name }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                            {{ number_format($contribution->amount, 0, ',', ' ') }} FCFA
                        </td>
                        <td class="px-6 py-4">
                            @if($contribution->status === 'completed')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Complété</span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">{{ ucfirst($contribution->status) }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ $contribution->created_at->format('d/m/Y H:i') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                            Aucune contribution pour le moment
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
