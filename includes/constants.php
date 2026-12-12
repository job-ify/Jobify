<?php
declare(strict_types=1);

/* Κοινές λίστες — χρησιμοποιούνται από PHP και (μέσω JOBIFY config) από το app.js. */

/* ---------- Φόρτωση λιστών από JSON (specialties.json, prefectures.json) ---------- */

function jobify_load_json(string $file): array
{
    $path = dirname(__DIR__) . '/' . $file;

    return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
}

/* Κλειδί ταξινόμησης χωρίς τόνους, ώστε η ελληνική αλφαβητική σειρά να βγαίνει σωστά. */
function jobify_sort_key(string $text): string
{
    return strtr(mb_strtolower($text, 'UTF-8'), [
        'ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ό' => 'ο', 'ύ' => 'υ', 'ώ' => 'ω',
        'ϊ' => 'ι', 'ΐ' => 'ι', 'ϋ' => 'υ', 'ΰ' => 'υ', 'ς' => 'σ',
    ]);
}

function jobify_sort_greek(array &$items): void
{
    usort($items, static fn (string $a, string $b): int => strcmp(jobify_sort_key($a), jobify_sort_key($b)));
}

/* Ειδικότητες: ομάδες ανά τομέα, με τη σειρά του specialties.json. */
function jobify_build_specialty_groups(): array
{
    $groups = [];

    foreach (jobify_load_json('specialties.json')['sectors'] as $sector) {
        $groups[] = [
            'label' => (string) $sector['name'],
            'options' => array_map(static fn (array $s): string => (string) $s['name'], $sector['specialties']),
        ];
    }

    return $groups;
}

/*
 * Περιοχές: ομάδες ανά Περιφερειακή Ενότητα (αλφαβητικά). Η τιμή είναι το όνομα της πόλης·
 * αν υπάρχει σε περισσότερες ενότητες (π.χ. Νεάπολη) προστίθεται η ενότητα σε παρένθεση.
 */
function jobify_build_location_groups(): array
{
    $prefectures = jobify_load_json('prefectures.json')['prefectures'];

    $counts = [];
    foreach ($prefectures as $prefecture) {
        foreach ($prefecture['cities'] as $city) {
            $counts[$city] = ($counts[$city] ?? 0) + 1;
        }
    }

    $groups = [];
    foreach ($prefectures as $prefecture) {
        $label = (string) preg_replace('/^Π\.Ε\.\s*/u', '', (string) $prefecture['name']);
        $options = array_map(
            static fn (string $city): string => $counts[$city] > 1 ? $city . ' (' . $label . ')' : $city,
            $prefecture['cities']
        );
        jobify_sort_greek($options);
        $groups[] = ['id' => (string) $prefecture['id'], 'label' => $label, 'options' => $options];
    }

    usort($groups, static fn (array $a, array $b): int => strcmp(jobify_sort_key($a['label']), jobify_sort_key($b['label'])));

    return $groups;
}

function jobify_flatten_groups(array $groups): array
{
    return array_merge(...array_column($groups, 'options'));
}

define('JOBIFY_SPECIALTY_GROUPS', jobify_build_specialty_groups());
define('JOBIFY_SPECIALTIES', jobify_flatten_groups(JOBIFY_SPECIALTY_GROUPS));

define('JOBIFY_LOCATION_GROUPS', jobify_build_location_groups());
define('JOBIFY_LOCATIONS', jobify_flatten_groups(JOBIFY_LOCATION_GROUPS));

/* <option> με <optgroup>, για τα dropdown που φτιάχνονται από την PHP. */
function jobify_grouped_options(array $groups, string $selected = ''): string
{
    $html = '';

    foreach ($groups as $group) {
        $html .= '<optgroup label="' . htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8') . '">';
        foreach ($group['options'] as $option) {
            $html .= '<option value="' . htmlspecialchars($option, ENT_QUOTES, 'UTF-8') . '"'
                . ($option === $selected ? ' selected' : '') . '>'
                . htmlspecialchars($option, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        $html .= '</optgroup>';
    }

    return $html;
}

const JOBIFY_TYPES = [
    'Πλήρης',
    'Μερική',
    'Μαθητεία / Πρακτική',
];

const JOBIFY_TYPE_LABELS = [
    'Πλήρης' => 'Πλήρης απασχόληση',
    'Μερική' => 'Μερική απασχόληση',
    'Μαθητεία / Πρακτική' => 'Μαθητεία / Πρακτική',
];

const JOBIFY_TONES = ['amber', 'blue', 'green', 'rose', 'violet', 'cyan', 'lime', 'slate'];
