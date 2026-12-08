{{--
    S3 New Request: GET /requests/new, Web\ServiceRequestController@create,
    behind can:create (agents get the 403 page). It posts to requests.store.

    $user  App\Models\User: the signed-in requester
    Validation errors and old input come back through Laravel's $errors and
    old(): a rejected submission returns here with the error summary (its
    links in field order, the radio groups to their first option), each
    message beside its field and every string value kept.

    The server is the only validator (D-30): the form has novalidate, the
    inputs keep required, and the limits are hints, never maxlength. Nothing
    is preselected. Labels come from the enums, hints from lang/en/requests.php.
--}}
@php
    $categories = array_map(fn (\App\Enums\Category $category): array => [
        'value' => $category->value,
        'label' => $category->label(),
        'hint' => __('requests.create.category_hints.'.$category->value),
    ], \App\Enums\Category::cases());

    $priorities = array_map(fn (\App\Enums\Priority $priority): array => [
        'value' => $priority->value,
        'label' => $priority->label(),
        'hint' => __('requests.create.priority_hints.'.$priority->value),
    ], \App\Enums\Priority::cases());

    // The error summary links each radio group to its first option.
    $anchors = [
        'category' => \App\Support\ElementIds::option('category', $categories[0]['value']),
        'priority' => \App\Support\ElementIds::option('priority', $priorities[0]['value']),
    ];
@endphp
@extends('layouts.app', ['title' => __('requests.create.heading')])

@section('messages')
    <x-messages :anchors="$anchors" :order="['title', 'description', 'category', 'priority']" />
@endsection

@section('content')
    <x-back-link :href="route('requests.index')">{{ __('requests.create.back') }}</x-back-link>
    <h1>{{ __('requests.create.heading') }}</h1>
    <p>{{ __('requests.create.intro') }}</p>

    <form method="POST" action="{{ route('requests.store') }}" novalidate>
        <x-csrf />
        <x-field.text name="title" :label="__('requests.create.title_label')" :hint="__('requests.create.title_hint')" required />
        <x-field.textarea name="description" :label="__('requests.create.description_label')" :hint="__('requests.create.description_hint')" rows="8" required />
        <x-field.radios name="category" :legend="__('requests.create.category_legend')" :hint="__('requests.create.category_hint')" :options="$categories" required />
        <x-field.radios name="priority" :legend="__('requests.create.priority_legend')" :hint="__('requests.create.priority_hint')" :options="$priorities" required />
        <div class="button-group button-group--stack-narrow">
            <x-button>{{ __('requests.create.submit') }}</x-button>
        </div>
    </form>
@endsection
