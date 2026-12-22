<?php

// Risk indicator settings. Only a coordinator can change these (Settings > Risk indicators in the coordinator menu).
return [
    'Risk indicators' => [
        'risk_medium_coverage' => ['label' => 'Medium risk below this share of the remaining hours (%)', 'type' => 'number', 'default' => 100, 'min' => 10, 'max' => 100,
                                   'help' => 'A student whose projected hours by the end date cover less than this share is marked Medium risk.'],
        'risk_high_coverage'   => ['label' => 'High risk below this share of the remaining hours (%)', 'type' => 'number', 'default' => 60, 'min' => 0, 'max' => 100,
                                   'help' => 'Below this share the student is marked High risk. Must be lower than the medium value.'],
        'risk_late_count'      => ['label' => 'Late arrivals in 30 days that raise a signal', 'type' => 'number', 'default' => 3, 'min' => 1, 'max' => 30],
        'risk_silent_days'     => ['label' => 'Days without attendance that raise a signal', 'type' => 'number', 'default' => 7, 'min' => 1, 'max' => 60],
    ],

    'Risk indicator weights' => (function () {
        $fields = [
            'risk_escalate_score'      => ['label' => 'Concern score that raises On track to Medium', 'type' => 'number', 'default' => 40, 'min' => 10, 'max' => 100,
                                           'help' => 'An intern whose hours are on pace but whose concern score reaches this is still marked Medium, so overdue work, missing requirements and poor visits are not ignored.'],
            'risk_escalate_high_score' => ['label' => 'Concern score that raises Medium to High', 'type' => 'number', 'default' => 70, 'min' => 20, 'max' => 100,
                                           'help' => 'Same idea, one step higher.'],
        ];
        foreach (\App\Support\RiskIndicators::DEFS as $key => [$label, $weight, $about]) {
            $fields['risk_on_' . $key] = ['label' => $label, 'type' => 'toggle', 'default' => true, 'help' => $about . '.'];
            $fields['risk_w_' . $key]  = ['label' => $label . ': most points it can add', 'type' => 'number', 'default' => $weight, 'min' => 0, 'max' => 100];
        }

        return $fields;
    })(),
];
