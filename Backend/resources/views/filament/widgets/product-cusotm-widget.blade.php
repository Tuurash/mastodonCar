<div class="w-full grid grid-cols-4 gap-4 flex-1">
    @foreach ($stats as $stat)
        <x-filament::card>
            <div class="abcd flex items-center space-x-4">
                <div>
                    <p class="text-sm font-medium text-gray-500">{{ $stat['label'] }}</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stat['value'] }}</p>
                </div>
            </div>
        </x-filament::card>
    @endforeach
</div>
