<?php

return [
    'parameters' => [
        'include' => 'include',
        'filter' => 'filter',
        'sort' => 'sort',
        'fields' => 'fields',
        'append' => 'append',
    ],

    'count_suffix' => 'Count',
    'exists_suffix' => 'Exists',

    'request_data_source' => 'query_string',

    'disable_invalid_filter_query_exception' => false,
    'disable_invalid_sort_query_exception' => false,
    'disable_invalid_includes_query_exception' => false,

    'convert_relation_names_to_snake_case_plural' => true,

   'sort_direction_parameters' => [
    'asc' => 'asc',
    'desc' => 'desc',
],

    'count_suffix_as_property_name' => true,
];
