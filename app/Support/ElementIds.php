<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The ids the pages build from another id, a name or an action key, and the
 * form_id of the detail page's two fixed forms. Each scheme is written once, so
 * a control, the hint or error that describes it and the error summary's link
 * to it always agree:
 *
 * - a control's hint and error: its id, then "-hint" or "-error" ("title-hint",
 *   then "title-error"; wireframes README, Forms), for the fields (<x-field.*>),
 *   the Actions section's hints ("start-hint", "assign-to-me-hint") and the
 *   confirm-step triggers ("confirm-closed-hint", ConfirmStep::hintId());
 * - a radio: its group's name, then its value with underscores as hyphens
 *   ("category-hardware", "category-account-access"), so the error summary can
 *   link a radio group to its first option;
 * - a form's note field: the action key, then "-note" ("reopen-note",
 *   "close-note", "take-over-note"; 04 API Design, Where Messages Appear), on
 *   the detail page's requester forms and every confirm step;
 * - the S6 shared form (form_id "change", note field "note") and Assign to Me
 *   (form_id "assign-to-me", DP-08). The confirm steps' form ids are
 *   ConfirmStep's.
 */
final class ElementIds
{
    /**
     * The form_id of the S6 shared form, which holds the agent's state changes.
     */
    public const string SHARED_FORM = 'change';

    /**
     * The id of the S6 shared form's note field.
     */
    public const string SHARED_NOTE = 'note';

    /**
     * The form_id of Assign to Me, its only field (DP-08), and its hint's stem.
     */
    public const string ASSIGN_TO_ME = 'assign-to-me';

    /**
     * The id of the hint that describes the control or form with this id.
     */
    public static function hint(string $id): string
    {
        return $id.'-hint';
    }

    /**
     * The id of the error message for the control with this id.
     */
    public static function error(string $id): string
    {
        return $id.'-error';
    }

    /**
     * The id of a radio in the group with this name.
     */
    public static function option(string $name, string $value): string
    {
        return $name.'-'.str_replace('_', '-', $value);
    }

    /**
     * The id of the note field in the form this action key names.
     */
    public static function note(string $action): string
    {
        return $action.'-note';
    }
}
