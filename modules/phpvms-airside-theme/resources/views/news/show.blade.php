@extends('app')

@section('title', $news->subject)

@section('content')
  <x-vms::page name="content-page" :label="$news->subject" hook="news" :record="$news">
    {{-- News has no list page: a pilot reads it from the dashboard, a guest from the home page. --}}
    @auth
      <x-ts-link :href="route('frontend.dashboard.index')" :text="__('airside.dashboard.back_to_dashboard')" icon="phosphor.arrow-left.light" sm navigate class="w-fit" wire:navigate />
    @else
      <x-ts-link :href="route('frontend.home')" :text="__('airside.auth.back_home')" icon="phosphor.arrow-left.light" sm navigate class="w-fit" wire:navigate />
    @endauth

    <x-ts-card scope="airside.widget" class="pt-6 sm:px-10 sm:pt-9 sm:pb-10">
      <div class="mx-auto w-full max-w-[46rem]">
        @include('news.fragment', ['news' => $news, 'actions' => true])
      </div>
    </x-ts-card>
  </x-vms::page>
@endsection
