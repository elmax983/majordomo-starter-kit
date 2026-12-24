<?php
/**
 * Starter Kit package: behaviour templates (patterns).
 */

return array(
    'id' => 'patterns',
    'version' => 1,
    'requires' => array(
        'basic_entities',
        'modes',
        'scenes',
        'scripts',
    ),
    'title_key' => 'STARTER_KIT_PKG_PATTERNS_TITLE',
    'description_key' => 'STARTER_KIT_PKG_PATTERNS_DESC',
    'hints' => array(
        'shows' => 'STARTER_KIT_HINT_PATTERNS_SHOWS',
        'adapt' => 'STARTER_KIT_HINT_PATTERNS_ADAPT',
    ),
    'texts' => array(
        'PATTERN_GREETING_MORNING' => 'STARTER_KIT_TEXT_PATTERN_GREETING_MORNING',
        'PATTERN_GREETING_NIGHT' => 'STARTER_KIT_TEXT_PATTERN_GREETING_NIGHT',
        'PATTERN_LIGHT_ON' => 'STARTER_KIT_TEXT_PATTERN_LIGHT_ON',
        'PATTERN_LIGHT_OFF' => 'STARTER_KIT_TEXT_PATTERN_LIGHT_OFF',
        'PATTERN_TEMP' => 'STARTER_KIT_TEXT_PATTERN_TEMP',
        'PATTERN_STATUS' => 'STARTER_KIT_TEXT_PATTERN_STATUS',
        'PATTERN_LEAK' => 'STARTER_KIT_TEXT_PATTERN_LEAK',
        'PAT_MORNING' => 'STARTER_KIT_TEXT_PAT_MORNING',
        'PAT_NIGHT' => 'STARTER_KIT_TEXT_PAT_NIGHT',
        'PAT_LIGHT_ON' => 'STARTER_KIT_TEXT_PAT_LIGHT_ON',
        'PAT_LIGHT_OFF' => 'STARTER_KIT_TEXT_PAT_LIGHT_OFF',
        'PAT_TEMP' => 'STARTER_KIT_TEXT_PAT_TEMP',
        'PAT_STATUS' => 'STARTER_KIT_TEXT_PAT_STATUS',
        'PAT_MOTION' => 'STARTER_KIT_TEXT_PAT_MOTION',
        'PAT_LEAK' => 'STARTER_KIT_TEXT_PAT_LEAK',
    ),
    'patterns' => array(
        array(
            'title' => '{{PAT_MORNING}}',
            'pattern' => '(доброе утро|good morning)',
            'script' => 'callMethod(\'StarterScenes.goodMorning\');
say(\'{{PATTERN_GREETING_MORNING}}\');',
            'script_exit' => '',
            'priority' => 100,
            'pattern_type' => 0,
            'linked_object' => '',
            'linked_property' => '',
            'condition' => 0,
            'condition_value' => '',
        ),
        array(
            'title' => '{{PAT_NIGHT}}',
            'pattern' => '(доброй ночи|спокойной ночи|good night)',
            'script' => 'callMethod(\'StarterScenes.goodNight\');
say(\'{{PATTERN_GREETING_NIGHT}}\');',
            'script_exit' => '',
            'priority' => 95,
            'pattern_type' => 0,
            'linked_object' => '',
            'linked_property' => '',
            'condition' => 0,
            'condition_value' => '',
        ),
        array(
            'title' => '{{PAT_LIGHT_ON}}',
            'pattern' => '(включи|включить|зажги).*(свет|лампу)|light on|turn on (the )?light',
            'script' => 'callMethod(\'StarterLamp.turnOn\');
sg(\'StarterScripts.lastAction\', \'light: on\');
say(\'{{PATTERN_LIGHT_ON}}\');',
            'script_exit' => '',
            'priority' => 90,
            'pattern_type' => 0,
            'linked_object' => '',
            'linked_property' => '',
            'condition' => 0,
            'condition_value' => '',
        ),
        array(
            'title' => '{{PAT_LIGHT_OFF}}',
            'pattern' => '(выключи|выключить|погаси).*(свет|лампу)|light off|turn off (the )?light',
            'script' => 'callMethod(\'StarterLamp.turnOff\');
sg(\'StarterScripts.lastAction\', \'light: off\');
say(\'{{PATTERN_LIGHT_OFF}}\');',
            'script_exit' => '',
            'priority' => 85,
            'pattern_type' => 0,
            'linked_object' => '',
            'linked_property' => '',
            'condition' => 0,
            'condition_value' => '',
        ),
        array(
            'title' => '{{PAT_TEMP}}',
            'pattern' => '(температур|сколько градусов|temperature)',
            'script' => 'say(\'{{PATTERN_TEMP}} \' . gg(\'StarterLivingRoom.Temperature\') . \' °C\');',
            'script_exit' => '',
            'priority' => 80,
            'pattern_type' => 0,
            'linked_object' => '',
            'linked_property' => '',
            'condition' => 0,
            'condition_value' => '',
        ),
        array(
            'title' => '{{PAT_STATUS}}',
            'pattern' => '(проверь систему|состояние системы|system status)',
            'script' => 'runScript(\'SK_ConnectionCheck\');
say(\'{{PATTERN_STATUS}} \' . gg(\'StarterScripts.connectionStatus\'));',
            'script_exit' => '',
            'priority' => 75,
            'pattern_type' => 0,
            'linked_object' => '',
            'linked_property' => '',
            'condition' => 0,
            'condition_value' => '',
        ),
        array(
            'title' => '{{PAT_MOTION}}',
            'pattern' => '',
            'script' => 'callMethod(\'StarterLamp.turnOn\');
callMethod(\'StarterLamp.setLevel\', array(\'value\' => 70));
DebMes(\'Pattern: motion detected, light on\', \'starter_kit\');',
            'script_exit' => 'if (!(int)gg(\'StarterMotion.status\')) {
    callMethod(\'StarterLamp.turnOff\');
    DebMes(\'Pattern: motion cleared, light off\', \'starter_kit\');
}',
            'priority' => 60,
            'pattern_type' => 1,
            'linked_object' => 'StarterMotion',
            'linked_property' => 'status',
            'condition' => 1,
            'condition_value' => '1',
        ),
        array(
            'title' => '{{PAT_LEAK}}',
            'pattern' => '',
            'script' => 'saySafe(\'{{PATTERN_LEAK}}\', 5);
DebMes(\'Pattern: leak detected\', \'starter_kit\');',
            'script_exit' => '',
            'priority' => 50,
            'pattern_type' => 1,
            'linked_object' => 'StarterLeakSensor',
            'linked_property' => 'status',
            'condition' => 1,
            'condition_value' => '1',
        ),
    ),
);
