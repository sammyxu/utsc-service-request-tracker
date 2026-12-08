{{--
    A confirm step (S7) as a modal dialog on the detail page, for
    public/js/confirm-dialog.js: a <template> holding <dialog id="{dialogId}">,
    named by its H2, with the same step its confirm page shows (<x-confirm-step>
    from the same App\Support\ConfirmStep, so the same heading, body, form,
    fields and copy). The template keeps it inert: nothing in it renders or
    submits until the script clones it into the page (importNode) and opens it
    with showModal(). request-actions pushes it onto the layout's "dialogs"
    stack, after the footer, beside the step's trigger (<x-confirm-trigger>),
    whose data-confirm-dialog is the same id.

    $step  App\Support\ConfirmStep
--}}
@props(['step'])
<template>
    <dialog class="dialog" id="{{ $step->dialogId() }}" aria-labelledby="{{ $step->headingId() }}">
        <x-confirm-step :step="$step" :dialog="true" />
    </dialog>
</template>
