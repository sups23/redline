@extends('layouts.layout')

@section('title', 'Blood request updates | RedLine')

@section('content')
<main class="mx-auto max-w-4xl px-5 pb-12 text-gray-900">
    @if (session('pledge_received'))
        <section aria-labelledby="pledge-heading" class="mb-8 rounded-lg border border-red-200 bg-red-50 px-6 py-5">
            <h1 id="pledge-heading" class="text-2xl font-bold">Your donor pledge is registered.</h1>
            <p class="mt-2 text-gray-700">Thank you for volunteering. RedLine has saved your details.</p>
        </section>
    @endif

    <section aria-labelledby="requests-heading">
        @if (session('pledge_received'))
            <h2 id="requests-heading" class="text-3xl font-bold">Blood request updates</h2>
        @else
            <h1 id="requests-heading" class="text-3xl font-bold">Blood request updates</h1>
        @endif
        <p class="mt-2 mb-5 text-gray-600">Units requested by hospitals for the next 30 days, grouped by blood type.</p>
        @if ($requests->isEmpty())
            <p class="rounded-lg border border-gray-200 p-5">There are no hospital requests dated within this period.</p>
        @else
            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table aria-labelledby="requests-heading" class="w-full text-left">
                    <thead class="bg-gray-100 text-sm text-gray-700">
                        <tr><th scope="col" class="px-4 py-3">Blood group</th><th scope="col" class="px-4 py-3">Units requested</th><th scope="col" class="px-4 py-3">First needed</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($requests as $requestGroup)
                            <tr>
                                <th scope="row" class="px-4 py-3 text-red-700">{{ $requestGroup->blood_group }}</th>
                                <td class="px-4 py-3">{{ $requestGroup->units }}</td>
                                <td class="px-4 py-3"><time datetime="{{ $requestGroup->earliest_date }}">{{ \Carbon\Carbon::parse($requestGroup->earliest_date)->format('M j, Y') }}</time></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <a class="mt-6 inline-block rounded-lg bg-red-600 px-5 py-3 font-semibold text-white hover:bg-red-700" href="{{ route('pages.donate') }}">Find a blood bank</a>
</main>
@endsection
