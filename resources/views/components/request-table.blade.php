{{--
    The request list table (S2 My Requests, S5 Request Queue): the brief's
    seven display items in eight columns, sorted by Last Updated, newest
    first. The Title cell is the row's only link (<th scope="row">), the
    request title as typed; :show-category adds the category in muted text
    under it (the queue). A Requester or Assigned Agent cell names the
    signed-in user as ":name (you)"; an empty Assigned Agent reads
    "Unassigned". Dates go through <x-time> and wrap after the comma.

    :requests      the page of App\Models\ServiceRequest rows, requester and
                   assignedAgent already loaded (strict models: nothing loads here)
    :user          App\Models\User: the signed-in user
    :caption       the table's title and caption
    :summary       the summary line's items (strings), joined by <x-meta>
    :show-category true on the queue
--}}
@props(['requests', 'user', 'caption', 'summary' => [], 'showCategory' => false])
@php
    $columns = [
        __('requests.list.columns.number'),
        __('requests.list.columns.title'),
        __('requests.list.columns.state'),
        __('requests.list.columns.priority'),
        __('requests.list.columns.requester'),
        __('requests.list.columns.assigned_agent'),
        __('requests.list.columns.submitted'),
        __('requests.list.columns.updated'),
    ];
@endphp
<x-table :caption="$caption" :columns="$columns" :sorted-by="__('requests.list.columns.updated')" {{ $attributes }}>
    <x-slot:summary><x-meta :items="$summary" /></x-slot:summary>
    @foreach ($requests as $serviceRequest)
        <tr>
            <td>{{ $serviceRequest->number }}</td>
            <th scope="row">
                <a href="{{ route('requests.show', $serviceRequest) }}">{{ $serviceRequest->title }}</a>
                @if ($showCategory)
                    <span class="table__meta">{{ $serviceRequest->category->label() }}</span>
                @endif
            </th>
            <td><x-badge.state :state="$serviceRequest->state" :prefix="false" /></td>
            <td><x-badge.priority :priority="$serviceRequest->priority" :prefix="false" /></td>
            <td>{{ $serviceRequest->requester->is($user) ? __('requests.list.you', ['name' => $serviceRequest->requester->name]) : $serviceRequest->requester->name }}</td>
            <td>
                @if ($serviceRequest->assignedAgent === null)
                    {{ __('requests.list.unassigned') }}
                @elseif ($serviceRequest->assignedAgent->is($user))
                    {{ __('requests.list.you', ['name' => $serviceRequest->assignedAgent->name]) }}
                @else
                    {{ $serviceRequest->assignedAgent->name }}
                @endif
            </td>
            <td class="table__date"><x-time :at="$serviceRequest->created_at" /></td>
            <td class="table__date"><x-time :at="$serviceRequest->updated_at" /></td>
        </tr>
    @endforeach
</x-table>
