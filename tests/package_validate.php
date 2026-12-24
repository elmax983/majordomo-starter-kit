<?php
/**
 * Static validation for Starter Kit packages.
 *
 * Runs with PHP CLI only: no MajorDoMo installation and no database are
 * needed. It checks the package format, method/script syntax, onchange
 * targets, parent classes, {{TOKEN}} replacements and language dictionaries.
 *
 * Usage: php tests/package_validate.php
 */

$root = dirname(__DIR__);
$packagesDir = $root . '/modules/starter_kit/packages';
$langDir = $root . '/modules/starter_kit/lang';

$errors = array();
$warnings = array();
$packageIds = array();
$packageData = array();
$classTitles = array();
$objectTitles = array();
$scriptTitles = array();
$classParents = array();
$classMethods = array();
$objectClasses = array();
$objectPackages = array();
$sceneActions = array();
$sceneTitles = array();
$layoutRefs = array();
$layoutTitles = array();
$textFileNames = array();
$locationTitles = array();
$deviceTitles = array();
$patternTitles = array();
$planTitles = array();
$commandTitles = array();
$assetTargets = array();
$deviceTypeClasses = array(
    'group' => 'SGroups', 'relay' => 'SRelays', 'vacuum' => 'SVacuums',
    'media' => 'SMedias', 'tv' => 'STVs', 'thermostat' => 'SThermostats',
    'ac' => 'SAirConditioners', 'dimmer' => 'SDimmers', 'rgb' => 'SRGB',
    'group_state' => 'SGroupStates', 'motion' => 'SMotions', 'camera' => 'SCameras',
    'openclose' => 'SOpenClose', 'openable' => 'SOpenable', 'leak' => 'SLeak',
    'smoke' => 'SSmoke', 'counter' => 'SCounters', 'button' => 'SButtons',
    'sensor_general' => 'SGeneralSensors', 'sensor_temp' => 'STempSensors',
    'sensor_humidity' => 'SHumSensors', 'sensor_moisture' => 'SMoistureSensors',
    'sensor_co2' => 'SCO2Sensors', 'sensor_radiation' => 'SRadiationSensors',
    'sensor_state' => 'SStateSensors', 'sensor_percentage' => 'SPercentageSensors',
    'sensor_pressure' => 'SPressureSensors', 'sensor_power' => 'SPowerSensors',
    'sensor_voltage' => 'SVoltageSensors', 'sensor_current' => 'SCurrentSensors',
    'sensor_light' => 'SLightSensors', 'html' => 'SHTML',
    'sensor_temphum' => 'STempHumSensors'
);

// Standard classes shipped with the MajorDoMo schema. Package classes may
// inherit from them without defining them.
$coreClasses = array(
    'Timer', 'Computer', 'systemStates', 'OperationalModes', 'Rooms', 'Users',
    'SDevices', 'SControllers', 'SGroups', 'SRelays', 'SThermostats', 'SDimmers',
    'SRGB', 'SMotions', 'SCameras', 'SOpenClose', 'SOpenable', 'SLeak', 'SSmoke',
    'SCounters', 'SButtons', 'SSensors', 'SGeneralSensors', 'STempSensors',
    'SHumSensors', 'SStateSensors', 'SPercentageSensors', 'SPressureSensors',
    'SPowerSensors', 'SVoltageSensors', 'SCurrentSensors', 'SLightSensors', 'SHTML',
    'STempHumSensors', 'SMoistureSensors', 'SCO2Sensors', 'SRadiationSensors'
);

function validate_lint($code, $label, &$errors)
{
    $tmp = tempnam(sys_get_temp_dir(), 'sk_lint_');
    file_put_contents($tmp, "<?php\n" . $code);
    $output = array();
    $exitCode = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($tmp) . ' 2>&1', $output, $exitCode);
    unlink($tmp);
    if ($exitCode !== 0) {
        $errors[] = $label . ': syntax error: ' . implode(' ', $output);
    }
}

function validate_collect_tokens($value, &$tokens)
{
    if (is_array($value)) {
        foreach ($value as $item) {
            validate_collect_tokens($item, $tokens);
        }
    } elseif (is_string($value)) {
        if (preg_match_all('/\{\{([A-Z0-9_]+)\}\}/', $value, $matches)) {
            foreach ($matches[1] as $token) {
                $tokens[$token] = 1;
            }
        }
    }
}

function validate_entities($package, $type, &$errors, &$warnings, &$classTitles, &$objectTitles, &$scriptTitles,
                           &$classParents, &$classMethods, &$objectClasses, &$objectPackages, &$sceneActions, &$sceneTitles,
                           &$layoutRefs, &$layoutTitles, &$textFileNames)
{
    global $coreClasses;

    if (!isset($package[$type])) {
        return;
    }
    if (!is_array($package[$type])) {
        $errors[] = $package['id'] . ': "' . $type . '" must be an array';
        return;
    }

    if ($type == 'classes') {
        $known = array();
        foreach ($package[$type] as $entity) {
            $title = isset($entity['title']) ? $entity['title'] : '';
            if ($title == '') {
                $errors[] = $package['id'] . ': class without a title';
                continue;
            }
            if (isset($classTitles[$title])) {
                $errors[] = $package['id'] . ': duplicate class title ' . $title;
            }
            $classTitles[$title] = 1;

            $parent = isset($entity['parent']) ? $entity['parent'] : '';
            if ($parent != '' && !isset($known[$parent]) && !in_array($parent, $coreClasses, true)) {
                $errors[] = $package['id'] . ': class ' . $title . ' has unknown parent ' . $parent;
            }
            if ($parent != '' && in_array($parent, $coreClasses, true)) {
                // fine: standard class
            } elseif ($parent != '' && !isset($known[$parent])) {
                $warnings[] = $package['id'] . ': class ' . $title . ' is defined before its parent ' . $parent;
            }
            $known[$title] = $parent;

            $methods = isset($entity['methods']) && is_array($entity['methods']) ? $entity['methods'] : array();
            $classParents[$title] = $parent;
            $classMethods[$title] = array_keys($methods);
            foreach ($methods as $name => $code) {
                if (!is_string($code)) {
                    $errors[] = $package['id'] . ': class ' . $title . ' method ' . $name . ' must be a string';
                    continue;
                }
                validate_lint($code, $package['id'] . ': class ' . $title . '::' . $name, $errors);
            }

            $properties = isset($entity['properties']) && is_array($entity['properties']) ? $entity['properties'] : array();
            foreach ($properties as $name => $options) {
                if ($name == '') {
                    $errors[] = $package['id'] . ': class ' . $title . ' has a property without a name';
                    continue;
                }
                if (!is_array($options)) {
                    $errors[] = $package['id'] . ': class ' . $title . ' property ' . $name . ' options must be an array';
                    continue;
                }
                if (isset($options['onchange']) && $options['onchange'] != '') {
                    $target = $options['onchange'];
                    $found = false;
                    $cursor = $title;
                    while ($cursor != '') {
                        if (isset($known[$cursor])) {
                            $parentClass = $known[$cursor];
                            foreach ($package[$type] as $candidate) {
                                if ($candidate['title'] == $cursor && isset($candidate['methods'][$target])) {
                                    $found = true;
                                    break 2;
                                }
                            }
                            $cursor = $parentClass;
                        } else {
                            // Standard class parent: its methods are unknown here.
                            // Unknown parent classes are reported above.
                            $found = in_array($cursor, $coreClasses, true) ? null : false;
                            break;
                        }
                    }
                    if ($found === false) {
                        $errors[] = $package['id'] . ': class ' . $title . ' property ' . $name .
                            ' points to an unknown onchange method ' . $target;
                    }
                }
            }
        }
        return;
    }

    if ($type == 'objects') {
        foreach ($package[$type] as $entity) {
            $title = isset($entity['title']) ? $entity['title'] : '';
            if ($title == '') {
                $errors[] = $package['id'] . ': object without a title';
                continue;
            }
            if (isset($objectTitles[$title])) {
                $errors[] = $package['id'] . ': duplicate object title ' . $title;
            }
            $objectTitles[$title] = 1;

            $class = isset($entity['class']) ? $entity['class'] : '';
            if ($class == '') {
                $errors[] = $package['id'] . ': object ' . $title . ' has no class';
            } elseif (!isset($classTitles[$class]) && !in_array($class, $coreClasses, true)) {
                $errors[] = $package['id'] . ': object ' . $title . ' uses an unknown class ' . $class;
            }
            $objectClasses[$title] = $class;
            $objectPackages[$title] = $package['id'];

            $properties = isset($entity['properties']) && is_array($entity['properties']) ? $entity['properties'] : array();
            foreach ($properties as $name => $value) {
                if ($name == '') {
                    $errors[] = $package['id'] . ': object ' . $title . ' has a property without a name';
                }
                // Values for object-level properties are allowed, but a class
                // property is the intended and documented way.
                if (isset($classTitles[$class]) && !validate_class_has_property($package, $class, $name)) {
                    $warnings[] = $package['id'] . ': object ' . $title . ' sets property ' . $name .
                        ' which is not declared in class ' . $class;
                }
            }

            $methods = isset($entity['methods']) && is_array($entity['methods']) ? $entity['methods'] : array();
            foreach ($methods as $name => $code) {
                if (!is_string($code)) {
                    $errors[] = $package['id'] . ': object ' . $title . ' method ' . $name . ' must be a string';
                    continue;
                }
                validate_lint($code, $package['id'] . ': object ' . $title . '.' . $name, $errors);
            }
        }
        return;
    }

    if ($type == 'scripts') {
        foreach ($package[$type] as $entity) {
            $title = isset($entity['title']) ? $entity['title'] : '';
            if ($title == '') {
                $errors[] = $package['id'] . ': script without a title';
                continue;
            }
            if (isset($scriptTitles[$title])) {
                $errors[] = $package['id'] . ': duplicate script title ' . $title;
            }
            $scriptTitles[$title] = 1;

            if (!isset($entity['code']) || !is_string($entity['code'])) {
                $errors[] = $package['id'] . ': script ' . $title . ' has no code';
                continue;
            }
            validate_lint($entity['code'], $package['id'] . ': script ' . $title, $errors);
        }
        return;
    }

    if ($type == 'scenes') {
        foreach ($package[$type] as $entity) {
            $title = isset($entity['title']) ? $entity['title'] : '';
            if ($title == '') {
                $errors[] = $package['id'] . ': scene without a title';
                continue;
            }
            if (isset($sceneTitles[$title])) {
                $errors[] = $package['id'] . ': duplicate scene title ' . $title;
            }
            $sceneTitles[$title] = 1;

            $elements = isset($entity['elements']) && is_array($entity['elements']) ? $entity['elements'] : array();
            if (!count($elements)) {
                $warnings[] = $package['id'] . ': scene ' . $title . ' has no elements';
            }
            foreach ($elements as $element) {
                $elementTitle = isset($element['title']) ? $element['title'] : '';
                if ($elementTitle == '') {
                    $errors[] = $package['id'] . ': scene ' . $title . ' has an element without a title';
                }
                $scene_state_sources = array();
                if (isset($element['action_object']) || isset($element['action_method'])) {
                    $scene_state_sources[] = $element;
                }
                if (isset($element['states']) && is_array($element['states'])) {
                    foreach ($element['states'] as $scene_state) {
                        $scene_state_sources[] = $scene_state;
                    }
                }
                foreach ($scene_state_sources as $scene_source) {
                    $actionObject = isset($scene_source['action_object']) ? $scene_source['action_object'] : '';
                    $actionMethod = isset($scene_source['action_method']) ? $scene_source['action_method'] : '';
                    if (($actionObject == '') !== ($actionMethod == '')) {
                        $errors[] = $package['id'] . ': scene ' . $title . ' element ' . $elementTitle .
                            ' must define both action_object and action_method';
                    }
                    if ($actionObject != '') {
                        $sceneActions[] = array(
                            'package' => $package['id'],
                            'scene' => $title,
                            'element' => $elementTitle,
                            'object' => $actionObject,
                            'method' => $actionMethod
                        );
                    }
                }
            }
        }
        return;
    }

    if ($type == 'layouts') {
        foreach ($package[$type] as $entity) {
            $title = isset($entity['title']) ? $entity['title'] : '';
            if ($title == '') {
                $errors[] = $package['id'] . ': layout without a title';
                continue;
            }
            if (isset($layoutTitles[$title])) {
                $errors[] = $package['id'] . ': duplicate layout title ' . $title;
            }
            $layoutTitles[$title] = 1;

            $layoutType = isset($entity['type']) ? $entity['type'] : 'html';
            if ($layoutType == 'html' && (!isset($entity['code']) || !is_string($entity['code']) || trim($entity['code']) == '')) {
                $errors[] = $package['id'] . ': layout ' . $title . ' has no code';
                continue;
            }
            if ($layoutType != 'html') {
                $warnings[] = $package['id'] . ': layout ' . $title . ' uses type ' . $layoutType .
                    '; only html pages are created with a cached file';
            }
            if (isset($entity['code']) && is_string($entity['code'])) {
                if (preg_match_all('/%([A-Za-z0-9_\-]+)\.([A-Za-z0-9_\-]+)(?:\|\d+)?%/', $entity['code'], $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $match) {
                        $layoutRefs[] = array(
                            'package' => $package['id'],
                            'layout' => $title,
                            'object' => $match[1],
                            'property' => $match[2]
                        );
                    }
                }
            }
        }
        return;
    }

    if ($type == 'text_files') {
        foreach ($package[$type] as $entity) {
            $name = isset($entity['name']) ? $entity['name'] : '';
            if ($name == '') {
                $errors[] = $package['id'] . ': text file without a name';
                continue;
            }
            if (!preg_match('/^[A-Za-z0-9_\-]+$/', $name)) {
                $errors[] = $package['id'] . ': invalid text file name ' . $name;
            }
            if (isset($textFileNames[$name])) {
                $errors[] = $package['id'] . ': duplicate text file name ' . $name;
            }
            $textFileNames[$name] = 1;
            if (!isset($entity['content']) || !is_string($entity['content']) || trim($entity['content']) == '') {
                $errors[] = $package['id'] . ': text file ' . $name . ' has no content';
            }
        }
    }
}

function validate_command_list($package, $commands, $parent_key, &$errors, &$warnings, &$commandTitles)
{
    if (!is_array($commands)) {
        $errors[] = $package['id'] . ': "commands" must be an array';
        return;
    }
    $allowedTypes = array('', 'label', 'switch', 'button', 'custom', 'object', 'sliderbox', 'selectbox',
        'radiobox', 'timebox', 'datebox', 'plusminus', 'textbox', 'color', 'url', 'urlblank', 'window', 'command');
    foreach ($commands as $entity) {
        if (!is_array($entity)) {
            $errors[] = $package['id'] . ': command must be an array';
            continue;
        }
        $title = isset($entity['title']) ? $entity['title'] : '';
        if ($title == '') {
            $errors[] = $package['id'] . ': command without a title';
        } else {
            $key = isset($entity['key']) ? $entity['key'] : $title;
            if (isset($commandTitles[$key])) {
                $errors[] = $package['id'] . ': duplicate command key/title ' . $key;
            }
            $commandTitles[$key] = 1;
        }
        $type = isset($entity['type']) ? $entity['type'] : '';
        if (!in_array($type, $allowedTypes, true)) {
            $errors[] = $package['id'] . ': command ' . $title . ' has unknown type ' . $type;
        }
        if (isset($entity['code']) && is_string($entity['code']) && trim($entity['code']) != '') {
            validate_lint($entity['code'], $package['id'] . ': command ' . $title . ' code', $errors);
        }
        if (isset($entity['children']) && is_array($entity['children'])) {
            validate_command_list($package, $entity['children'], isset($entity['key']) ? $entity['key'] : '', $errors, $warnings, $commandTitles);
        }
    }
}

function validate_extended_entities($package, $root, &$errors, &$warnings, &$objectTitles, &$objectClasses, &$objectPackages,
                                    &$locationTitles, &$deviceTitles, &$patternTitles, &$planTitles, &$commandTitles, &$assetTargets)
{
    global $deviceTypeClasses;

    if (isset($package['assets']) && is_array($package['assets'])) {
        foreach ($package['assets'] as $entity) {
            $source = isset($entity['source']) ? $entity['source'] : '';
            $target = isset($entity['target']) ? $entity['target'] : '';
            if ($source == '' || $target == '') {
                $errors[] = $package['id'] . ': asset needs source and target';
                continue;
            }
            if (strpos($source, '..') !== false) {
                $errors[] = $package['id'] . ': asset source contains ..';
            }
            $sourceFile = $root . '/modules/starter_kit/' . $source;
            if (!is_file($sourceFile)) {
                $errors[] = $package['id'] . ': asset source not found ' . $source;
            }
            $allowed = array('cms/scenes/backgrounds/', 'cms/plans/', 'cms/texts/', 'cms/layouts/');
            $ok = false;
            foreach ($allowed as $prefix) {
                if (strpos($target, $prefix) === 0) {
                    $ok = true;
                    break;
                }
            }
            if (!$ok || strpos($target, '..') !== false) {
                $errors[] = $package['id'] . ': invalid asset target ' . $target;
            }
            if (isset($assetTargets[$target])) {
                $errors[] = $package['id'] . ': duplicate asset target ' . $target;
            }
            $assetTargets[$target] = 1;
        }
    }

    if (isset($package['locations']) && is_array($package['locations'])) {
        foreach ($package['locations'] as $entity) {
            $title = isset($entity['title']) ? $entity['title'] : '';
            if ($title == '') {
                $errors[] = $package['id'] . ': location without a title';
                continue;
            }
            if (isset($locationTitles[$title])) {
                $errors[] = $package['id'] . ': duplicate location title ' . $title;
            }
            $locationTitles[$title] = 1;
            $object = isset($entity['object']) ? $entity['object'] : '';
            if ($object == '') {
                $warnings[] = $package['id'] . ': location ' . $title . ' has no explicit object title';
            } else {
                if (isset($objectTitles[$object])) {
                    $errors[] = $package['id'] . ': duplicate object title ' . $object;
                }
                $objectTitles[$object] = 1;
                $objectClasses[$object] = 'Rooms';
                $objectPackages[$object] = $package['id'];
            }
            if (isset($entity['properties']) && !is_array($entity['properties'])) {
                $errors[] = $package['id'] . ': location ' . $title . ' properties must be an array';
            }
        }
    }

    if (isset($package['devices']) && is_array($package['devices'])) {
        foreach ($package['devices'] as $entity) {
            $title = isset($entity['title']) ? $entity['title'] : '';
            $type = isset($entity['type']) ? $entity['type'] : '';
            $object = isset($entity['object']) ? $entity['object'] : '';
            if ($title == '' || $object == '') {
                $errors[] = $package['id'] . ': device needs title and object';
                continue;
            }
            if (isset($deviceTitles[$title])) {
                $errors[] = $package['id'] . ': duplicate device title ' . $title;
            }
            $deviceTitles[$title] = 1;
            if (!isset($deviceTypeClasses[$type])) {
                $errors[] = $package['id'] . ': device ' . $title . ' has unknown type ' . $type;
            }
            if (isset($objectTitles[$object])) {
                $errors[] = $package['id'] . ': duplicate object title ' . $object;
            }
            $objectTitles[$object] = 1;
            if (isset($deviceTypeClasses[$type])) {
                $objectClasses[$object] = $deviceTypeClasses[$type];
            }
            $objectPackages[$object] = $package['id'];
            if (isset($entity['properties']) && !is_array($entity['properties'])) {
                $errors[] = $package['id'] . ': device ' . $title . ' properties must be an array';
            }
        }
    }

    if (isset($package['patterns']) && is_array($package['patterns'])) {
        foreach ($package['patterns'] as $entity) {
            $title = isset($entity['title']) ? $entity['title'] : '';
            if ($title == '') {
                $errors[] = $package['id'] . ': pattern without a title';
                continue;
            }
            if (isset($patternTitles[$title])) {
                $errors[] = $package['id'] . ': duplicate pattern title ' . $title;
            }
            $patternTitles[$title] = 1;
            $type = isset($entity['pattern_type']) ? (int)$entity['pattern_type'] : 0;
            if ($type == 0 && (!isset($entity['pattern']) || trim($entity['pattern']) == '') && (!isset($entity['script']) || trim($entity['script']) == '')) {
                $warnings[] = $package['id'] . ': pattern ' . $title . ' has neither pattern nor script';
            }
            if (isset($entity['script']) && is_string($entity['script']) && trim($entity['script']) != '') {
                validate_lint($entity['script'], $package['id'] . ': pattern ' . $title . ' script', $errors);
            }
            if (isset($entity['script_exit']) && is_string($entity['script_exit']) && trim($entity['script_exit']) != '') {
                validate_lint($entity['script_exit'], $package['id'] . ': pattern ' . $title . ' script_exit', $errors);
            }
            if ($type == 1 && (empty($entity['linked_object']) || empty($entity['linked_property']))) {
                $errors[] = $package['id'] . ': conditional pattern ' . $title . ' needs linked_object and linked_property';
            }
        }
    }

    if (isset($package['plans']) && is_array($package['plans'])) {
        foreach ($package['plans'] as $entity) {
            $title = isset($entity['title']) ? $entity['title'] : '';
            if ($title == '') {
                $errors[] = $package['id'] . ': plan without a title';
                continue;
            }
            if (isset($planTitles[$title])) {
                $errors[] = $package['id'] . ': duplicate plan title ' . $title;
            }
            $planTitles[$title] = 1;
            $source = isset($entity['image_source']) ? $entity['image_source'] : '';
            if ($source == '' || !is_file($root . '/modules/starter_kit/' . $source)) {
                $errors[] = $package['id'] . ': plan ' . $title . ' image source not found';
            }
            if (!isset($entity['states']) || !is_array($entity['states'])) {
                $warnings[] = $package['id'] . ': plan ' . $title . ' has no states';
            } else {
                foreach ($entity['states'] as $state) {
                    if (empty($state['title']) || empty($state['item'])) {
                        $errors[] = $package['id'] . ': plan ' . $title . ' state needs title and item';
                    }
                }
            }
        }
    }

    if (isset($package['commands'])) {
        validate_command_list($package, $package['commands'], '', $errors, $warnings, $commandTitles);
    }
}

function validate_class_has_property($package, $classTitle, $propertyName)
{
    if (!isset($package['classes']) || !is_array($package['classes'])) {
        return false;
    }
    $parents = array();
    foreach ($package['classes'] as $candidate) {
        $parents[$candidate['title']] = isset($candidate['parent']) ? $candidate['parent'] : '';
        if ($candidate['title'] == $classTitle) {
            if (isset($candidate['properties'][$propertyName])) {
                return true;
            }
        }
    }
    $cursor = isset($parents[$classTitle]) ? $parents[$classTitle] : '';
    $guard = 0;
    while ($cursor != '' && $guard < 20) {
        foreach ($package['classes'] as $candidate) {
            if ($candidate['title'] == $cursor) {
                if (isset($candidate['properties'][$propertyName])) {
                    return true;
                }
            }
        }
        $cursor = isset($parents[$cursor]) ? $parents[$cursor] : '';
        $guard++;
    }
    return false;
}

$files = glob($packagesDir . '/*.php');
if (!is_array($files) || !count($files)) {
    fwrite(STDERR, "No packages found in " . $packagesDir . PHP_EOL);
    exit(1);
}
sort($files);

foreach ($files as $file) {
    $package = include($file);
    $label = basename($file);
    if (!is_array($package)) {
        $errors[] = $label . ': package must return an array';
        continue;
    }
    foreach (array('id', 'version', 'title_key', 'description_key') as $key) {
        if (!isset($package[$key]) || $package[$key] === '') {
            $errors[] = $label . ': missing "' . $key . '"';
        }
    }
    if (!isset($package['id'])) {
        continue;
    }
    if (isset($packageIds[$package['id']])) {
        $errors[] = $label . ': duplicate package id ' . $package['id'];
    }
    $packageIds[$package['id']] = 1;
    $packageData[$package['id']] = $package;

    if (isset($package['hints'])) {
        if (!is_array($package['hints'])) {
            $errors[] = $package['id'] . ': "hints" must be an array';
        } else {
            foreach (array('shows', 'adapt') as $hintKey) {
                if (!isset($package['hints'][$hintKey]) || $package['hints'][$hintKey] == '') {
                    $warnings[] = $package['id'] . ': hints.' . $hintKey . ' is not set';
                }
            }
        }
    }

    $texts = isset($package['texts']) && is_array($package['texts']) ? $package['texts'] : array();
    foreach ($texts as $token => $langKey) {
        if ($token == '' || $langKey == '') {
            $errors[] = $package['id'] . ': empty text token or language key';
        }
    }

    $tokens = array();
    foreach (array('classes', 'objects', 'scripts', 'scenes', 'layouts', 'text_files', 'assets', 'locations', 'devices', 'patterns', 'plans', 'commands') as $type) {
        if (isset($package[$type]) && is_array($package[$type])) {
            validate_collect_tokens($package[$type], $tokens);
        }
    }
    if (isset($package['assets']) && is_array($package['assets'])) {
        foreach ($package['assets'] as $asset) {
            if (!empty($asset['resolve_tokens']) && !empty($asset['source'])) {
                $asset_file = $root . '/modules/starter_kit/' . $asset['source'];
                if (is_file($asset_file)) {
                    validate_collect_tokens(file_get_contents($asset_file), $tokens);
                }
            }
        }
    }
    if (isset($package['plans']) && is_array($package['plans'])) {
        foreach ($package['plans'] as $plan) {
            if (!empty($plan['image_source'])) {
                $plan_file = $root . '/modules/starter_kit/' . $plan['image_source'];
                if (is_file($plan_file)) {
                    validate_collect_tokens(file_get_contents($plan_file), $tokens);
                }
            }
        }
    }
    foreach (array_keys($tokens) as $token) {
        if (!isset($texts[$token])) {
            $errors[] = $package['id'] . ': token {{' . $token . '}} is not declared in "texts"';
        }
    }
    foreach (array_keys($texts) as $token) {
        if (!isset($tokens[$token])) {
            $warnings[] = $package['id'] . ': text token ' . $token . ' is declared but not used';
        }
    }

    validate_extended_entities($package, $root, $errors, $warnings, $objectTitles, $objectClasses, $objectPackages,
        $locationTitles, $deviceTitles, $patternTitles, $planTitles, $commandTitles, $assetTargets);
    foreach (array('classes', 'objects', 'scripts', 'scenes', 'layouts', 'text_files') as $type) {
        validate_entities($package, $type, $errors, $warnings, $classTitles, $objectTitles, $scriptTitles,
            $classParents, $classMethods, $objectClasses, $objectPackages, $sceneActions, $sceneTitles,
            $layoutRefs, $layoutTitles, $textFileNames);
    }
}

// Dependencies: every required package must exist; cycles are not allowed.
foreach ($packageData as $id => $package) {
    if (!isset($package['requires']) || !is_array($package['requires'])) {
        continue;
    }
    foreach ($package['requires'] as $required_id) {
        if ($required_id == $id) {
            $errors[] = $id . ': package requires itself';
        } elseif (!isset($packageData[$required_id])) {
            $errors[] = $id . ': requires unknown package ' . $required_id;
        }
    }
}
$visiting = array();
$visited = array();
$visit = function ($id) use (&$visit, &$visiting, &$visited, &$packageData, &$errors) {
    if (isset($visited[$id])) {
        return;
    }
    if (isset($visiting[$id])) {
        $errors[] = $id . ': circular dependency between packages';
        return;
    }
    $visiting[$id] = 1;
    if (isset($packageData[$id]['requires']) && is_array($packageData[$id]['requires'])) {
        foreach ($packageData[$id]['requires'] as $required_id) {
            if (isset($packageData[$required_id])) {
                $visit($required_id);
            }
        }
    }
    unset($visiting[$id]);
    $visited[$id] = 1;
};
foreach (array_keys($packageData) as $id) {
    $visit($id);
}

// Transitive requirement closure for a package.
function package_requires($id, $packageData)
{
    $seen = array();
    $queue = array($id);
    while (count($queue)) {
        $current = array_shift($queue);
        if (isset($seen[$current])) {
            continue;
        }
        $seen[$current] = 1;
        if (isset($packageData[$current]['requires']) && is_array($packageData[$current]['requires'])) {
            foreach ($packageData[$current]['requires'] as $required_id) {
                if (!isset($seen[$required_id])) {
                    $queue[] = $required_id;
                }
            }
        }
    }
    unset($seen[$id]);
    return $seen;
}

// Scene buttons must call a method that exists on the target object (directly
// or through the class hierarchy), and the object must belong to the package
// itself or to one of its declared dependencies.
foreach ($sceneActions as $action) {
    if (!isset($objectClasses[$action['object']])) {
        $errors[] = $action['package'] . ': scene ' . $action['scene'] . ' element ' . $action['element'] .
            ' calls an unknown object ' . $action['object'];
        continue;
    }
    $owner = isset($objectPackages[$action['object']]) ? $objectPackages[$action['object']] : '';
    $allowed = package_requires($action['package'], $packageData);
    if ($owner != $action['package'] && !isset($allowed[$owner])) {
        $errors[] = $action['package'] . ': scene ' . $action['scene'] . ' element ' . $action['element'] .
            ' uses object ' . $action['object'] . ' from package ' . $owner . ' which is not in requires';
    }
    $class = $objectClasses[$action['object']];
    $found = false;
    $guard = 0;
    while ($class != '' && $guard < 30) {
        if (isset($classMethods[$class]) && in_array($action['method'], $classMethods[$class], true)) {
            $found = true;
            break;
        }
        if (!isset($classParents[$class])) {
            $found = null; // standard class: methods are unknown here
            break;
        }
        $class = $classParents[$class];
        $guard++;
    }
    if ($found === false) {
        $errors[] = $action['package'] . ': scene ' . $action['scene'] . ' element ' . $action['element'] .
            ' calls an unknown method ' . $action['object'] . '.' . $action['method'];
    }
}

// Layout placeholders %Object.Property% must point to objects from the package
// itself or from its declared dependencies.
foreach ($layoutRefs as $ref) {
    if (!isset($objectClasses[$ref['object']])) {
        $errors[] = $ref['package'] . ': layout ' . $ref['layout'] . ' uses unknown object ' .
            $ref['object'] . '.' . $ref['property'];
        continue;
    }
    $owner = isset($objectPackages[$ref['object']]) ? $objectPackages[$ref['object']] : '';
    $allowed = package_requires($ref['package'], $packageData);
    if ($owner != $ref['package'] && !isset($allowed[$owner])) {
        $errors[] = $ref['package'] . ': layout ' . $ref['layout'] . ' uses object ' . $ref['object'] .
            ' from package ' . $owner . ' which is not in requires';
    }
}

// Language dictionaries: default.php is the source of truth, ru.php is the
// primary translation kept in sync. Other languages may be partial and fall
// back to English at runtime, so a missing key is only a warning there.
$dictionaries = array();
foreach (glob($langDir . '/*.php') as $langFile) {
    $dictionary = include($langFile);
    $dictionaries[basename($langFile, '.php')] = is_array($dictionary) ? $dictionary : array();
}
if (isset($dictionaries['default'])) {
    foreach ($dictionaries as $lang => $dictionary) {
        if ($lang == 'default') {
            continue;
        }
        $missing = array_diff(array_keys($dictionaries['default']), array_keys($dictionary));
        $extra = array_diff(array_keys($dictionary), array_keys($dictionaries['default']));
        foreach ($missing as $key) {
            if ($lang == 'ru') {
                $errors[] = 'lang/' . $lang . '.php: missing key ' . $key;
            } else {
                $warnings[] = 'lang/' . $lang . '.php: missing key ' . $key . ' (falls back to default)';
            }
        }
        foreach ($extra as $key) {
            $errors[] = 'lang/' . $lang . '.php: key ' . $key . ' is not in default.php';
        }
    }
}

foreach ($packageData as $id => $package) {
    foreach (array('title_key', 'description_key') as $key) {
        if (!isset($package[$key])) {
            continue;
        }
        if (!isset($dictionaries['default'][$package[$key]])) {
            $errors[] = $id . ': ' . $key . ' ' . $package[$key] . ' is missing in lang/default.php';
        }
        if (isset($dictionaries['ru']) && !isset($dictionaries['ru'][$package[$key]])) {
            $errors[] = $id . ': ' . $key . ' ' . $package[$key] . ' is missing in lang/ru.php';
        }
    }
    if (isset($package['hints']) && is_array($package['hints'])) {
        foreach (array('shows', 'adapt') as $hintKey) {
            if (!isset($package['hints'][$hintKey])) {
                continue;
            }
            $langKey = $package['hints'][$hintKey];
            if (!isset($dictionaries['default'][$langKey])) {
                $errors[] = $id . ': hints.' . $hintKey . ' (' . $langKey . ') is missing in lang/default.php';
            }
            if (isset($dictionaries['ru']) && !isset($dictionaries['ru'][$langKey])) {
                $errors[] = $id . ': hints.' . $hintKey . ' (' . $langKey . ') is missing in lang/ru.php';
            }
        }
    }
    if (isset($package['texts']) && is_array($package['texts'])) {
        foreach ($package['texts'] as $token => $langKey) {
            if (!isset($dictionaries['default'][$langKey])) {
                $errors[] = $id . ': text ' . $token . ' (' . $langKey . ') is missing in lang/default.php';
            }
            if (isset($dictionaries['ru']) && !isset($dictionaries['ru'][$langKey])) {
                $errors[] = $id . ': text ' . $token . ' (' . $langKey . ') is missing in lang/ru.php';
            }
        }
    }
}

foreach ($warnings as $warning) {
    echo 'WARN ' . $warning . PHP_EOL;
}
foreach ($errors as $error) {
    echo 'FAIL ' . $error . PHP_EOL;
}
if (count($errors)) {
    echo PHP_EOL . count($errors) . ' error(s), ' . count($warnings) . ' warning(s)' . PHP_EOL;
    exit(1);
}
echo 'OK: ' . count($packageIds) . ' package(s), ' . count($classTitles) . ' class(es), ' .
    count($objectTitles) . ' object(s), ' . count($deviceTitles) . ' device(s), ' .
    count($locationTitles) . ' location(s), ' . count($scriptTitles) . ' script(s), ' .
    count($sceneTitles) . ' scene(s), ' . count($planTitles) . ' plan(s), ' .
    count($patternTitles) . ' pattern(s), ' . count($commandTitles) . ' command(s), ' .
    count($layoutTitles) . ' layout(s), ' . count($textFileNames) . ' text file(s); ' .
    count($warnings) . ' warning(s)' . PHP_EOL;
