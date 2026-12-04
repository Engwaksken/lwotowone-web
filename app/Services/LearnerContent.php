<?php

namespace App\Services;

final class LearnerContent
{
    /** Course fields shown to Luganda learners when a translation is filled in; blank translations fall back to English. */
    public const COURSE = [
        'title' => 'title_lg', 'summary' => 'summary_lg', 'description' => 'description_lg',
        'outcomes' => 'outcomes_lg', 'audience' => 'audience_lg', 'requirements' => 'requirements_lg',
    ];

    public static function useLuganda(object $record, array $translations): object
    {
        foreach ($translations as $source => $translated) {
            if (isset($record->{$translated}) && $record->{$translated} !== '') {
                $record->{$source} = $record->{$translated};
            }
        }

        return $record;
    }
}
