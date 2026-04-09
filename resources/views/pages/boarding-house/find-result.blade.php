@extends('layouts.app')

@section('content')
    <div id="Background"
        class="absolute top-0 w-full h-[430px] rounded-b-[75px] bg-[linear-gradient(180deg,#F2F9E6_0%,#D2EDE4_100%)]">
    </div>
    <div class="relative flex flex-col gap-[30px] my-[60px] px-5">
        <h1 class="font-bold text-[30px] leading-[45px] text-center">Search<br>Results</h1>

        <div class="flex flex-col gap-4">
            @forelse ($boardingHouses as $boardingHouse)
                <a href="{{ route('boarding-house.show', $boardingHouse->slug) }}"
                    class="card flex rounded-[30px] border border-[#F1F2F6] p-4 gap-4 bg-white hover:border-ngekos-orange transition-all duration-300">
                    <div class="flex w-[120px] h-[150px] shrink-0 overflow-hidden" style="border-radius: 20px;">
                        <img src="{{ Storage::url($boardingHouse->thumbnail) }}" class="w-full h-full object-cover" style="border-radius: 20px;"
                            alt="{{ $boardingHouse->name }}">
                    </div>
                    <div class="flex flex-col justify-between gap-2 w-full">
                        <div class="flex flex-col gap-1">
                            <p class="font-semibold text-lg">{{ $boardingHouse->name }}</p>
                            <div class="flex items-center gap-[6px]">
                                <img src="{{ asset('assets/images/icons/location.svg') }}" class="w-4 h-4 flex shrink-0"
                                    alt="icon">
                                <p class="text-sm text-ngekos-grey">{{ $boardingHouse->city->name }}</p>
                            </div>
                            <div class="flex items-center gap-[6px]">
                                <img src="{{ asset('assets/images/icons/profile-2user.svg') }}" class="w-4 h-4 flex shrink-0"
                                    alt="icon">
                                <p class="text-sm text-ngekos-grey">{{ $boardingHouse->max_residents }} People</p>
                            </div>
                        </div>
                        <hr class="border-[#F1F2F6]">
                        <p class="font-semibold text-lg text-ngekos-orange">Rp
                            {{ number_format($boardingHouse->price, 0, ",", ".") }}<span
                                class="text-sm text-ngekos-grey font-normal">/bulan</span>
                        </p>
                    </div>
                </a>
            @empty
                <div class="flex flex-col items-center justify-center py-10 gap-4">
                    <p class="font-semibold text-lg text-ngekos-grey text-center">No boarding houses found matching your
                        search.</p>
                    <a href="{{ route('find-kos') }}"
                        class="rounded-full p-[14px_20px] bg-ngekos-orange font-bold text-white">Search Again</a>
                </div>
            @endforelse
        </div>
    </div>

    @include('includes.navigation')
@endsection