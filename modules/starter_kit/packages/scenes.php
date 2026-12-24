<?php
/**
 * Starter Kit package: rich interactive scenes.
 */

return array(
    'id' => 'scenes',
    'version' => 3,
    'requires' => array(
        'basic_entities',
        'modes',
    ),
    'title_key' => 'STARTER_KIT_PKG_SCENES_TITLE',
    'description_key' => 'STARTER_KIT_PKG_SCENES_DESC',
    'hints' => array(
        'shows' => 'STARTER_KIT_HINT_SCENES_SHOWS',
        'adapt' => 'STARTER_KIT_HINT_SCENES_ADAPT',
    ),
    'texts' => array(
        'SCENE_CONTROL' => 'STARTER_KIT_TEXT_SCENE_CONTROL',
        'SCENE_CONTROL_HINT' => 'STARTER_KIT_TEXT_SCENE_CONTROL_HINT',
        'SCENE_LAMP' => 'STARTER_KIT_TEXT_SCENE_LAMP',
        'SCENE_RELAY' => 'STARTER_KIT_TEXT_SCENE_RELAY',
        'SCENE_THERMOSTAT' => 'STARTER_KIT_TEXT_SCENE_THERMOSTAT',
        'SCENE_MOTION' => 'STARTER_KIT_TEXT_SCENE_MOTION',
        'SCENE_MOTION_IDLE' => 'STARTER_KIT_TEXT_SCENE_MOTION_IDLE',
        'SCENE_TEMP' => 'STARTER_KIT_TEXT_SCENE_TEMP',
        'SCENE_HUM' => 'STARTER_KIT_TEXT_SCENE_HUM',
        'SCENE_MODE_DEBUG' => 'STARTER_KIT_TEXT_SCENE_MODE_DEBUG',
        'SCENE_MODE_GUEST' => 'STARTER_KIT_TEXT_SCENE_MODE_GUEST',
        'SCENE_MODE_VACATION' => 'STARTER_KIT_TEXT_SCENE_MODE_VACATION',
        'SCENE_RUN' => 'STARTER_KIT_TEXT_SCENE_RUN',
        'SCENE_BRIGHTER' => 'STARTER_KIT_TEXT_SCENE_BRIGHTER',
        'SCENE_DIMMER' => 'STARTER_KIT_TEXT_SCENE_DIMMER',
        'SCENE_DEMO' => 'STARTER_KIT_TEXT_SCENE_DEMO',
        'SCENE_DESC_MORNING' => 'STARTER_KIT_TEXT_SCENE_DESC_MORNING',
        'SCENE_DESC_NIGHT' => 'STARTER_KIT_TEXT_SCENE_DESC_NIGHT',
        'SCENE_DESC_MOVIE' => 'STARTER_KIT_TEXT_SCENE_DESC_MOVIE',
        'SCENE_DESC_AWAY' => 'STARTER_KIT_TEXT_SCENE_DESC_AWAY',
        'SCENE_DESC_HOME' => 'STARTER_KIT_TEXT_SCENE_DESC_HOME',
        'SCENE_DESC_GUEST' => 'STARTER_KIT_TEXT_SCENE_DESC_GUEST',
        'SCENE_MORNING' => 'STARTER_KIT_TEXT_SCENE_MORNING',
        'SCENE_NIGHT' => 'STARTER_KIT_TEXT_SCENE_NIGHT',
        'SCENE_MOVIE' => 'STARTER_KIT_TEXT_SCENE_MOVIE',
        'SCENE_AWAY' => 'STARTER_KIT_TEXT_SCENE_AWAY',
        'SCENE_HOME' => 'STARTER_KIT_TEXT_SCENE_HOME',
        'SCENE_GUEST' => 'STARTER_KIT_TEXT_SCENE_GUEST',
        'ROOM_LIVING' => 'STARTER_KIT_TEXT_ROOM_LIVING',
        'ROOM_KITCHEN' => 'STARTER_KIT_TEXT_ROOM_KITCHEN',
        'ROOM_BEDROOM' => 'STARTER_KIT_TEXT_ROOM_BEDROOM',
        'ROOM_HALL' => 'STARTER_KIT_TEXT_ROOM_HALL',
        'ROOM_BATHROOM' => 'STARTER_KIT_TEXT_ROOM_BATHROOM',
        'SCENE_DESC' => 'STARTER_KIT_TEXT_SCENE_DESC',
        'SCENE_OBJ_DESC' => 'STARTER_KIT_TEXT_SCENE_OBJ_DESC',
    ),
    'assets' => array(
        array(
            'source' => 'assets/floorplan.svg',
            'target' => 'cms/scenes/backgrounds/starter_kit_floorplan.svg',
            'resolve_tokens' => true,
        ),
    ),
    'classes' => array(
        array(
            'title' => 'SK_Scene',
            'description' => '{{SCENE_DESC}}',
            'properties' => array(
                'activeScene' => array(),
                'presence' => array(),
                'lastActivated' => array(),
                'morningLevel' => array(),
                'homeLevel' => array(),
                'dayTarget' => array(),
                'nightTarget' => array(),
                'movieLevel' => array(),
                'guestLevel' => array(),
                'guestTarget' => array(),
            ),
            'methods' => array(
                'goodMorning' => '// Scene "Good morning": turn the lamp on, warm the room up and mark activity.
callMethod(\'StarterLamp.turnOn\');
callMethod(\'StarterLamp.setLevel\', array(\'value\' => (int)$this->getProperty(\'morningLevel\')));
callMethod(\'StarterThermostat.enable\');
callMethod(\'StarterThermostat.turnOn\');
callMethod(\'StarterThermostat.setTargetTemperature\', array(\'value\' => (float)$this->getProperty(\'dayTarget\')));

$this->setProperty(\'presence\', 1);
$this->setProperty(\'activeScene\', \'morning\');
$this->setProperty(\'lastActivated\', date(\'Y-m-d H:i:s\'));
',
                'goodNight' => '// Scene "Good night": lights off and a lower target temperature.
callMethod(\'StarterLamp.turnOff\');
callMethod(\'StarterThermostat.enable\');
callMethod(\'StarterThermostat.turnOn\');
callMethod(\'StarterThermostat.setTargetTemperature\', array(\'value\' => (float)$this->getProperty(\'nightTarget\')));

$this->setProperty(\'presence\', 1);
$this->setProperty(\'activeScene\', \'night\');
$this->setProperty(\'lastActivated\', date(\'Y-m-d H:i:s\'));
',
                'away' => '// Scene "Away": lights and relay off, heating disabled.
callMethod(\'StarterLamp.turnOff\');
callMethod(\'StarterRelay.turnOff\');
callMethod(\'StarterThermostat.disable\');

$this->setProperty(\'presence\', 0);
$this->setProperty(\'activeScene\', \'away\');
$this->setProperty(\'lastActivated\', date(\'Y-m-d H:i:s\'));
',
                'home' => '// Scene "Home": soft light on, heating to the day target.
callMethod(\'StarterLamp.turnOn\');
callMethod(\'StarterLamp.setLevel\', array(\'value\' => (int)$this->getProperty(\'homeLevel\')));
callMethod(\'StarterThermostat.enable\');
callMethod(\'StarterThermostat.turnOn\');
callMethod(\'StarterThermostat.setTargetTemperature\', array(\'value\' => (float)$this->getProperty(\'dayTarget\')));

$this->setProperty(\'presence\', 1);
$this->setProperty(\'activeScene\', \'home\');
$this->setProperty(\'lastActivated\', date(\'Y-m-d H:i:s\'));
',
                'movieNight' => '// Scene "Movie night": dim light, guest/vacation modes off, comfortable temperature.
callMethod(\'StarterModes.setMode\', array(\'mode\' => \'vacation\', \'active\' => 0));
callMethod(\'StarterModes.setMode\', array(\'mode\' => \'guest\', \'active\' => 0));
callMethod(\'StarterLamp.turnOn\');
callMethod(\'StarterLamp.setLevel\', array(\'value\' => (int)$this->getProperty(\'movieLevel\')));
callMethod(\'StarterThermostat.enable\');
callMethod(\'StarterThermostat.turnOn\');
callMethod(\'StarterThermostat.setTargetTemperature\', array(\'value\' => (float)$this->getProperty(\'dayTarget\')));

$this->setProperty(\'presence\', 1);
$this->setProperty(\'activeScene\', \'movie\');
$this->setProperty(\'lastActivated\', date(\'Y-m-d H:i:s\'));
',
                'guest' => '// Scene "Guest": somebody is visiting. Guest mode handles the devices.
callMethod(\'StarterModes.setMode\', array(\'mode\' => \'guest\', \'active\' => 1));
callMethod(\'StarterModes.setMode\', array(\'mode\' => \'vacation\', \'active\' => 0));
callMethod(\'StarterLamp.turnOn\');
callMethod(\'StarterLamp.setLevel\', array(\'value\' => (int)$this->getProperty(\'guestLevel\')));
callMethod(\'StarterThermostat.enable\');
callMethod(\'StarterThermostat.turnOn\');
callMethod(\'StarterThermostat.setTargetTemperature\', array(\'value\' => (float)$this->getProperty(\'guestTarget\')));

$this->setProperty(\'presence\', 1);
$this->setProperty(\'activeScene\', \'guest\');
$this->setProperty(\'lastActivated\', date(\'Y-m-d H:i:s\'));
',
                'lampBright' => '// Brighter button in the scene: +20% to the demo dimmer.
$level = (int)gg(\'StarterLamp.level\');
$level = min(100, $level + 20);
callMethod(\'StarterLamp.turnOn\');
callMethod(\'StarterLamp.setLevel\', array(\'value\' => $level));',
                'lampDim' => '// Dimmer button in the scene: -20% from the demo dimmer.
$level = (int)gg(\'StarterLamp.level\');
$level = max(0, $level - 20);
if ($level > 0) {
    callMethod(\'StarterLamp.setLevel\', array(\'value\' => $level));
} else {
    callMethod(\'StarterLamp.turnOff\');
}',
                'runDemo' => '// Run the demo script for simple devices.
runScript(\'SK_EntitiesDemo\');',
                'controlScene' => '// Home control scene marker: update the active scene and room activity.
$this->setProperty(\'activeScene\', \'control\');
$this->setProperty(\'lastActivated\', date(\'Y-m-d H:i:s\'));
',
            ),
        ),
    ),
    'objects' => array(
        array(
            'title' => 'StarterScenes',
            'class' => 'SK_Scene',
            'description' => '{{SCENE_OBJ_DESC}}',
            'properties' => array(
                'activeScene' => '',
                'presence' => 1,
                'morningLevel' => 70,
                'homeLevel' => 40,
                'dayTarget' => 22,
                'nightTarget' => 18,
                'movieLevel' => 15,
                'guestLevel' => 40,
                'guestTarget' => 21,
            ),
        ),
    ),
    'scenes' => array(
        array(
            'title' => '{{SCENE_CONTROL}}',
            'priority' => 100,
            'background' => '/cms/scenes/backgrounds/starter_kit_floorplan.svg',
            'auto_scale' => 0,
            'elements' => array(
                array(
                    'title' => '{{SCENE_CONTROL}}',
                    'type' => 'html',
                    'top' => 8,
                    'left' => 12,
                    'width' => 776,
                    'height' => 44,
                    'css_style' => 'black_bg',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '<b>{{SCENE_CONTROL}}</b><br>{{SCENE_CONTROL_HINT}}',
                            'is_dynamic' => 0,
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_LAMP}}',
                    'type' => 'switch',
                    'top' => 90,
                    'left' => 586,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_RELAY}}',
                    'type' => 'switch',
                    'top' => 320,
                    'left' => 495,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'power',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_RELAY}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterRelay',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterRelay',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_RELAY}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterRelay',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterRelay',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_TEMP}}',
                    'type' => 'informer',
                    'top' => 140,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'temp',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '%StarterTempSensor.value% °C',
                            'is_dynamic' => 0,
                            'linked_object' => 'StarterTempSensor',
                            'linked_property' => 'value',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_HUM}}',
                    'type' => 'informer',
                    'top' => 180,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'humidity',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '%StarterHumSensor.value% %',
                            'is_dynamic' => 0,
                            'linked_object' => 'StarterHumSensor',
                            'linked_property' => 'value',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_THERMOSTAT}}',
                    'type' => 'informer',
                    'top' => 220,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'temp',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '%StarterThermostat.currentTargetValue% °C',
                            'is_dynamic' => 0,
                            'linked_object' => 'StarterThermostat',
                            'linked_property' => 'currentTargetValue',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_MOTION}}',
                    'type' => 'warning',
                    'top' => 205,
                    'left' => 580,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'motion',
                    'states' => array(
                        array(
                            'title' => 'idle',
                            'html' => '{{SCENE_MOTION_IDLE}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterMotion',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterMotion',
                            'action_method' => 'motionDetected',
                        ),
                        array(
                            'title' => 'alert',
                            'html' => '{{SCENE_MOTION}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterMotion',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterMotion',
                            'action_method' => 'motionDetected',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_MODE_DEBUG}}',
                    'type' => 'mode',
                    'top' => 415,
                    'left' => 245,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => '',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_MODE_DEBUG}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'DebugMode',
                            'linked_property' => 'active',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'DebugMode',
                            'action_method' => 'activate',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_MODE_DEBUG}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'DebugMode',
                            'linked_property' => 'active',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'DebugMode',
                            'action_method' => 'deactivate',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_MODE_GUEST}}',
                    'type' => 'mode',
                    'top' => 415,
                    'left' => 315,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'gosty',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_MODE_GUEST}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'GuestMode',
                            'linked_property' => 'active',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'GuestMode',
                            'action_method' => 'activate',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_MODE_GUEST}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'GuestMode',
                            'linked_property' => 'active',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'GuestMode',
                            'action_method' => 'deactivate',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_MODE_VACATION}}',
                    'type' => 'mode',
                    'top' => 415,
                    'left' => 385,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'nobodyhome',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_MODE_VACATION}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'VacationMode',
                            'linked_property' => 'active',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'VacationMode',
                            'action_method' => 'activate',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_MODE_VACATION}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'VacationMode',
                            'linked_property' => 'active',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'VacationMode',
                            'action_method' => 'deactivate',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_BRIGHTER}}',
                    'type' => 'button',
                    'top' => 310,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_BRIGHTER}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'lampBright',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_DIMMER}}',
                    'type' => 'button',
                    'top' => 310,
                    'left' => 570,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_DIMMER}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'lampDim',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_DEMO}}',
                    'type' => 'button',
                    'top' => 500,
                    'left' => 20,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => '',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_DEMO}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'runDemo',
                        ),
                    ),
                ),
            ),
        ),
        array(
            'title' => '{{SCENE_MORNING}}',
            'priority' => 60,
            'background' => '/cms/scenes/backgrounds/starter_kit_floorplan.svg',
            'auto_scale' => 0,
            'elements' => array(
                array(
                    'title' => '{{SCENE_MORNING}}',
                    'type' => 'html',
                    'top' => 8,
                    'left' => 12,
                    'width' => 776,
                    'height' => 44,
                    'css_style' => 'black_bg',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '<b>{{SCENE_MORNING}}</b><br>{{SCENE_DESC_MORNING}}',
                            'is_dynamic' => 0,
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_LAMP}}',
                    'type' => 'switch',
                    'top' => 90,
                    'left' => 586,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_TEMP}}',
                    'type' => 'informer',
                    'top' => 140,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'temp',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '%StarterTempSensor.value% °C',
                            'is_dynamic' => 0,
                            'linked_object' => 'StarterTempSensor',
                            'linked_property' => 'value',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_RELAY}}',
                    'type' => 'switch',
                    'top' => 320,
                    'left' => 495,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'power',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_RELAY}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterRelay',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterRelay',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_RELAY}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterRelay',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterRelay',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_RUN}}',
                    'type' => 'button',
                    'top' => 500,
                    'left' => 330,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'button',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_RUN}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'goodMorning',
                        ),
                    ),
                ),
            ),
        ),
        array(
            'title' => '{{SCENE_NIGHT}}',
            'priority' => 60,
            'background' => '/cms/scenes/backgrounds/starter_kit_floorplan.svg',
            'auto_scale' => 0,
            'elements' => array(
                array(
                    'title' => '{{SCENE_NIGHT}}',
                    'type' => 'html',
                    'top' => 8,
                    'left' => 12,
                    'width' => 776,
                    'height' => 44,
                    'css_style' => 'black_bg',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '<b>{{SCENE_NIGHT}}</b><br>{{SCENE_DESC_NIGHT}}',
                            'is_dynamic' => 0,
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_LAMP}}',
                    'type' => 'switch',
                    'top' => 90,
                    'left' => 586,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_TEMP}}',
                    'type' => 'informer',
                    'top' => 140,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'temp',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '%StarterTempSensor.value% °C',
                            'is_dynamic' => 0,
                            'linked_object' => 'StarterTempSensor',
                            'linked_property' => 'value',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_MOTION}}',
                    'type' => 'warning',
                    'top' => 205,
                    'left' => 580,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'motion',
                    'states' => array(
                        array(
                            'title' => 'idle',
                            'html' => '{{SCENE_MOTION_IDLE}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterMotion',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterMotion',
                            'action_method' => 'motionDetected',
                        ),
                        array(
                            'title' => 'alert',
                            'html' => '{{SCENE_MOTION}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterMotion',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterMotion',
                            'action_method' => 'motionDetected',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_RUN}}',
                    'type' => 'button',
                    'top' => 500,
                    'left' => 330,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'button',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_RUN}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'goodNight',
                        ),
                    ),
                ),
            ),
        ),
        array(
            'title' => '{{SCENE_MOVIE}}',
            'priority' => 60,
            'background' => '/cms/scenes/backgrounds/starter_kit_floorplan.svg',
            'auto_scale' => 0,
            'elements' => array(
                array(
                    'title' => '{{SCENE_MOVIE}}',
                    'type' => 'html',
                    'top' => 8,
                    'left' => 12,
                    'width' => 776,
                    'height' => 44,
                    'css_style' => 'black_bg',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '<b>{{SCENE_MOVIE}}</b><br>{{SCENE_DESC_MOVIE}}',
                            'is_dynamic' => 0,
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_LAMP}}',
                    'type' => 'switch',
                    'top' => 90,
                    'left' => 586,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_HUM}}',
                    'type' => 'informer',
                    'top' => 180,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'humidity',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '%StarterHumSensor.value% %',
                            'is_dynamic' => 0,
                            'linked_object' => 'StarterHumSensor',
                            'linked_property' => 'value',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_MODE_GUEST}}',
                    'type' => 'mode',
                    'top' => 415,
                    'left' => 315,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'gosty',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_MODE_GUEST}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'GuestMode',
                            'linked_property' => 'active',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'GuestMode',
                            'action_method' => 'activate',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_MODE_GUEST}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'GuestMode',
                            'linked_property' => 'active',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'GuestMode',
                            'action_method' => 'deactivate',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_RUN}}',
                    'type' => 'button',
                    'top' => 500,
                    'left' => 330,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'button',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_RUN}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'movieNight',
                        ),
                    ),
                ),
            ),
        ),
        array(
            'title' => '{{SCENE_AWAY}}',
            'priority' => 60,
            'background' => '/cms/scenes/backgrounds/starter_kit_floorplan.svg',
            'auto_scale' => 0,
            'elements' => array(
                array(
                    'title' => '{{SCENE_AWAY}}',
                    'type' => 'html',
                    'top' => 8,
                    'left' => 12,
                    'width' => 776,
                    'height' => 44,
                    'css_style' => 'black_bg',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '<b>{{SCENE_AWAY}}</b><br>{{SCENE_DESC_AWAY}}',
                            'is_dynamic' => 0,
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_LAMP}}',
                    'type' => 'switch',
                    'top' => 90,
                    'left' => 586,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_RELAY}}',
                    'type' => 'switch',
                    'top' => 320,
                    'left' => 495,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'power',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_RELAY}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterRelay',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterRelay',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_RELAY}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterRelay',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterRelay',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_MODE_VACATION}}',
                    'type' => 'mode',
                    'top' => 415,
                    'left' => 385,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'nobodyhome',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_MODE_VACATION}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'VacationMode',
                            'linked_property' => 'active',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'VacationMode',
                            'action_method' => 'activate',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_MODE_VACATION}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'VacationMode',
                            'linked_property' => 'active',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'VacationMode',
                            'action_method' => 'deactivate',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_RUN}}',
                    'type' => 'button',
                    'top' => 500,
                    'left' => 330,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'button',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_RUN}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'away',
                        ),
                    ),
                ),
            ),
        ),
        array(
            'title' => '{{SCENE_HOME}}',
            'priority' => 60,
            'background' => '/cms/scenes/backgrounds/starter_kit_floorplan.svg',
            'auto_scale' => 0,
            'elements' => array(
                array(
                    'title' => '{{SCENE_HOME}}',
                    'type' => 'html',
                    'top' => 8,
                    'left' => 12,
                    'width' => 776,
                    'height' => 44,
                    'css_style' => 'black_bg',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '<b>{{SCENE_HOME}}</b><br>{{SCENE_DESC_HOME}}',
                            'is_dynamic' => 0,
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_LAMP}}',
                    'type' => 'switch',
                    'top' => 90,
                    'left' => 586,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_TEMP}}',
                    'type' => 'informer',
                    'top' => 140,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'temp',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '%StarterTempSensor.value% °C',
                            'is_dynamic' => 0,
                            'linked_object' => 'StarterTempSensor',
                            'linked_property' => 'value',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_BRIGHTER}}',
                    'type' => 'button',
                    'top' => 310,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_BRIGHTER}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'lampBright',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_RUN}}',
                    'type' => 'button',
                    'top' => 500,
                    'left' => 330,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'button',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_RUN}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'home',
                        ),
                    ),
                ),
            ),
        ),
        array(
            'title' => '{{SCENE_GUEST}}',
            'priority' => 60,
            'background' => '/cms/scenes/backgrounds/starter_kit_floorplan.svg',
            'auto_scale' => 0,
            'elements' => array(
                array(
                    'title' => '{{SCENE_GUEST}}',
                    'type' => 'html',
                    'top' => 8,
                    'left' => 12,
                    'width' => 776,
                    'height' => 44,
                    'css_style' => 'black_bg',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '<b>{{SCENE_GUEST}}</b><br>{{SCENE_DESC_GUEST}}',
                            'is_dynamic' => 0,
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_LAMP}}',
                    'type' => 'switch',
                    'top' => 90,
                    'left' => 586,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'light',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOn',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_LAMP}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'StarterLamp',
                            'linked_property' => 'status',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'StarterLamp',
                            'action_method' => 'turnOff',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_MODE_GUEST}}',
                    'type' => 'mode',
                    'top' => 415,
                    'left' => 315,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'gosty',
                    'states' => array(
                        array(
                            'title' => 'off',
                            'html' => '{{SCENE_MODE_GUEST}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'GuestMode',
                            'linked_property' => 'active',
                            'condition' => 4,
                            'condition_value' => '1',
                            'action_object' => 'GuestMode',
                            'action_method' => 'activate',
                        ),
                        array(
                            'title' => 'on',
                            'html' => '{{SCENE_MODE_GUEST}}',
                            'is_dynamic' => 1,
                            'linked_object' => 'GuestMode',
                            'linked_property' => 'active',
                            'condition' => 1,
                            'condition_value' => '1',
                            'action_object' => 'GuestMode',
                            'action_method' => 'deactivate',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_HUM}}',
                    'type' => 'informer',
                    'top' => 180,
                    'left' => 500,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'humidity',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '%StarterHumSensor.value% %',
                            'is_dynamic' => 0,
                            'linked_object' => 'StarterHumSensor',
                            'linked_property' => 'value',
                        ),
                    ),
                ),
                array(
                    'title' => '{{SCENE_RUN}}',
                    'type' => 'button',
                    'top' => 500,
                    'left' => 330,
                    'width' => 0,
                    'height' => 0,
                    'css_style' => 'button',
                    'states' => array(
                        array(
                            'title' => 'default',
                            'html' => '{{SCENE_RUN}}',
                            'is_dynamic' => 0,
                            'action_object' => 'StarterScenes',
                            'action_method' => 'guest',
                        ),
                    ),
                ),
            ),
        ),
    ),
);
