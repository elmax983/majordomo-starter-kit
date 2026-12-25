<?php
/**
 * Starter Kit
 *
 * Optional module installing ready-to-use demo packages: classes, objects,
 * properties, methods and scripts. It never changes the core schema and only
 * removes entities it created itself.
 *
 * @package MajorDoMo
 * @version 0.1
 */

class starter_kit extends module
{
    /**
     * @var array package definitions loaded from packages/*.php
     */
    var $packages = array();

    /**
     * @var string current POST mode (install|uninstall)
     */
    var $mode;

    /**
     * @var array selected package ids
     */
    var $selected = array();

    /**
     * @var array {{TOKEN}} => LANG_KEY map of the package being installed
     */
    var $texts = array();

    /**
     * @var array package entity record being uninstalled (used to ignore self-references)
     */
    var $uninstall_context = array();

    /**
     * @var array skipped entity => list of external references
     */
    var $uninstall_skip_reasons = array();

    function __construct()
    {
        $this->name = 'starter_kit';
        $this->version = '1.0.0';
        $this->loadLanguage();
        $this->title = $this->lang('STARTER_KIT_TITLE', 'Starter Kit');
        $this->module_category = '<#LANG_SECTION_SYSTEM#>';
        $this->checkInstalled();
        $this->syncRegistryTitle();
        $this->loadPackages();
        $this->normalizeConfig();
    }

    /**
     * Load module-local language constants (no core dictionary changes).
     */
    function loadLanguage()
    {
        $lang = defined('SETTINGS_SITE_LANGUAGE') ? SETTINGS_SITE_LANGUAGE : 'default';
        $files = array(
            dirname(__FILE__) . '/lang/' . $lang . '.php',
            dirname(__FILE__) . '/lang/default.php',
        );
        foreach ($files as $file) {
            if (!file_exists($file)) {
                continue;
            }
            $dictionary = include($file);
            if (!is_array($dictionary)) {
                continue;
            }
            foreach ($dictionary as $key => $value) {
                if (!defined('LANG_' . $key)) {
                    define('LANG_' . $key, $value);
                }
            }
        }
    }

    /**
     * Store the translated module title in project_modules so the admin menu
     * never shows an untranslated <#LANG_...> placeholder (our language keys
     * are module-local and not loaded when the menu is built).
     */
    function syncRegistryTitle()
    {
        $rec = SQLSelectOne("SELECT ID, TITLE FROM project_modules WHERE NAME='" . DBSafe($this->name) . "'");
        if (!empty($rec['ID']) && isset($rec['TITLE']) && $rec['TITLE'] !== $this->title) {
            $rec['TITLE'] = $this->title;
            SQLUpdate('project_modules', $rec);
        }
    }

    function loadPackages()
    {
        $this->packages = array();
        $files = glob(dirname(__FILE__) . '/packages/*.php');
        if (!is_array($files)) {
            return;
        }
        sort($files);
        foreach ($files as $file) {
            $package = include($file);
            if (!is_array($package) || !isset($package['id'])) {
                continue;
            }
            $this->packages[$package['id']] = $package;
        }
    }

    function normalizeConfig()
    {
        $this->getConfig();
        if (!is_array($this->config)) {
            $this->config = array();
        }
        if (!isset($this->config['installed']) || !is_array($this->config['installed'])) {
            $this->config['installed'] = array();
        }
    }

    /**
     * Resolve a language key without requiring it to be defined.
     */
    function lang($key, $fallback = '')
    {
        $constant = 'LANG_' . $key;
        if (defined($constant)) {
            return constant($constant);
        }
        return $fallback != '' ? $fallback : $key;
    }

    /**
     * Replace {{TOKEN}} placeholders with module-local translations.
     *
     * Packages keep their generated content language-neutral and declare a
     * "texts" map: TOKEN => LANG_KEY. The replacement happens at install time,
     * so the created entities contain plain text in the current language.
     * Labels must not contain single quotes (method code is single-quoted PHP).
     */
    function resolveText($text)
    {
        if (!is_string($text) || strpos($text, '{{') === false) {
            return $text;
        }
        $replace = array();
        foreach ($this->texts as $token => $key) {
            $replace['{{' . $token . '}}'] = $this->lang($key, $token);
        }
        if (!count($replace)) {
            return $text;
        }
        return str_replace(array_keys($replace), array_values($replace), $text);
    }

    function run()
    {
        $out = array();
        $this->admin($out);
        $out['ACTION'] = $this->action;
        $out['MODE'] = $this->mode;
        $out['MODULE_VERSION'] = $this->version;
        $this->data = $out;
        $p = new parser(DIR_TEMPLATES . $this->name . '/' . $this->name . '.html', $this->data, $this);
        $this->result = $p->result;
    }

    function admin(&$out)
    {
        $messages = array();

        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'POST') {
            $mode = gr('mode');
            $selected = isset($_POST['pkg']) ? (array)$_POST['pkg'] : array();
            $selected = array_map(function ($value) {
                return is_scalar($value) ? (string)$value : '';
            }, $selected);
            $selected = array_values(array_intersect($selected, array_keys($this->packages)));

            if ($mode != '' && !count($selected)) {
                $messages[] = array(
                    'CLASS' => 'warning',
                    'TEXT' => $this->lang('STARTER_KIT_NOTHING_SELECTED')
                );
            }

            if ($mode == 'reset') {
                // Reset = safe uninstall of selected packages (dependents first),
                // then install the ones that were actually removed (dependencies first).
                $ordered = $this->sortByRequirements($selected);
                $removed = array();
                foreach (array_reverse($ordered) as $package_id) {
                    $result = $this->uninstallPackage($package_id);
                    foreach ($result['messages'] as $message) {
                        $messages[] = $message;
                    }
                    if (!isset($this->config['installed'][$package_id])) {
                        $removed[$package_id] = 1;
                    }
                }
                foreach ($ordered as $package_id) {
                    if (!isset($removed[$package_id])) {
                        continue;
                    }
                    $result = $this->installPackage($package_id);
                    foreach ($result['messages'] as $message) {
                        $messages[] = $message;
                    }
                }
            } else {
                if ($mode == 'install' || $mode == 'update') {
                    // Install/update dependencies first, even if the user selected
                    // the packages in a different order.
                    $selected = $this->sortByRequirements($selected);
                } elseif ($mode == 'uninstall') {
                    // Remove dependent packages before their dependencies.
                    $selected = array_reverse($this->sortByRequirements($selected));
                }

                foreach ($selected as $package_id) {
                    if ($mode == 'install') {
                        $result = $this->installPackage($package_id);
                    } elseif ($mode == 'update') {
                        $result = $this->updatePackage($package_id);
                    } elseif ($mode == 'uninstall') {
                        $result = $this->uninstallPackage($package_id);
                    } else {
                        $result = array('ok' => false, 'messages' => array());
                    }
                    foreach ($result['messages'] as $message) {
                        $messages[] = $message;
                    }
                }
            }
            $this->saveConfig();
        }

        $out['MESSAGES'] = $messages;
        $out['PACKAGES'] = $this->getPackagesForView();
    }

    function getPackagesForView()
    {
        $result = array();
        foreach ($this->packages as $id => $package) {
            $this->texts = isset($package['texts']) && is_array($package['texts']) ? $package['texts'] : array();
            $installed = isset($this->config['installed'][$id]);
            $record = $installed ? $this->config['installed'][$id] : array();
            $conflicts = $installed ? array() : $this->detectConflicts($package);
            $note = '';
            if (count($conflicts)) {
                $note = $this->lang('STARTER_KIT_CONFLICT') . ': ' . implode(', ', $conflicts);
            }

            $requires = array();
            $requires_missing = array();
            if (isset($package['requires']) && is_array($package['requires'])) {
                foreach ($package['requires'] as $required_id) {
                    $required_title = isset($this->packages[$required_id])
                        ? $this->lang($this->packages[$required_id]['title_key'], $required_id)
                        : $required_id;
                    $requires[] = $required_title;
                    if (!isset($this->config['installed'][$required_id])) {
                        $requires_missing[] = $required_title;
                    }
                }
            }

            $required_by = array();
            foreach ($this->packages as $other_id => $other_package) {
                if ($other_id == $id || !isset($this->config['installed'][$other_id])) {
                    continue;
                }
                if (isset($other_package['requires']) && in_array($id, $other_package['requires'], true)) {
                    $required_by[] = $this->lang($other_package['title_key'], $other_id);
                }
            }

            $hints = isset($package['hints']) && is_array($package['hints']) ? $package['hints'] : array();
            $hint_shows = isset($hints['shows']) ? $this->lang($hints['shows'], '') : '';
            $hint_adapt = isset($hints['adapt']) ? $this->lang($hints['adapt'], '') : '';
            $package_version = isset($package['version']) ? (int)$package['version'] : 1;
            $installed_version = isset($record['version']) ? (int)$record['version'] : 0;

            $result[] = array(
                'ID' => $id,
                'TITLE' => $this->lang($package['title_key'], $id),
                'DESCRIPTION' => $this->lang($package['description_key'], ''),
                'INSTALLED' => $installed ? 1 : 0,
                'INSTALLED_DATE' => isset($record['installed_at']) ? $record['installed_at'] : '',
                'NOTE' => $note,
                'REQUIRES' => implode(', ', $requires),
                'REQUIRES_MISSING' => implode(', ', $requires_missing),
                'REQUIRED_BY' => implode(', ', $required_by),
                'SHOW_HINT' => $hint_shows,
                'ADAPT_HINT' => $hint_adapt,
                'VERSION' => $package_version,
                'INSTALLED_VERSION' => $installed_version,
                'UPDATE_AVAILABLE' => ($installed && $installed_version < $package_version) ? 1 : 0,
            );
        }
        $this->texts = array();
        return $result;
    }

    /**
     * Check whether package entity titles are already used by something that
     * this module did not create.
     */
    function detectConflicts($package)
    {
        $conflicts = array();
        foreach (array('classes', 'objects') as $type) {
            if (!isset($package[$type]) || !is_array($package[$type])) {
                continue;
            }
            foreach ($package[$type] as $entity) {
                $table = $type == 'classes' ? 'classes' : 'objects';
                $rec = SQLSelectOne("SELECT ID FROM " . $table . " WHERE TITLE='" . DBSafe($this->resolveText($entity['title'])) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $this->resolveText($entity['title']);
                }
            }
        }
        if (isset($package['scripts']) && is_array($package['scripts'])) {
            foreach ($package['scripts'] as $entity) {
                $rec = SQLSelectOne("SELECT ID FROM scripts WHERE TITLE='" . DBSafe($this->resolveText($entity['title'])) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $this->resolveText($entity['title']);
                }
            }
        }
        if (isset($package['scenes']) && is_array($package['scenes'])) {
            foreach ($package['scenes'] as $entity) {
                $title = $this->resolveText($entity['title']);
                $rec = SQLSelectOne("SELECT ID FROM scenes WHERE TITLE='" . DBSafe($title) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $title;
                }
            }
        }
        if (isset($package['layouts']) && is_array($package['layouts'])) {
            foreach ($package['layouts'] as $entity) {
                $title = $this->resolveText($entity['title']);
                $rec = SQLSelectOne("SELECT ID FROM layouts WHERE TITLE='" . DBSafe($title) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $title;
                }
            }
        }
        if (isset($package['text_files']) && is_array($package['text_files'])) {
            foreach ($package['text_files'] as $entity) {
                $name = isset($entity['name']) ? $entity['name'] : '';
                if ($name == '' || !defined('ROOT')) {
                    continue;
                }
                if (file_exists(ROOT . 'cms/texts/' . $name . '.txt')) {
                    $conflicts[] = 'cms/texts/' . $name . '.txt';
                }
            }
        }
        if (isset($package['locations']) && is_array($package['locations'])) {
            foreach ($package['locations'] as $entity) {
                $title = $this->resolveText($entity['title']);
                $rec = SQLSelectOne("SELECT ID FROM locations WHERE TITLE='" . DBSafe($title) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $title;
                }
                if (!empty($entity['object'])) {
                    $object_title = $this->resolveText($entity['object']);
                    $rec = SQLSelectOne("SELECT ID FROM objects WHERE TITLE='" . DBSafe($object_title) . "'");
                    if (!empty($rec['ID'])) {
                        $conflicts[] = $object_title;
                    }
                }
            }
        }
        if (isset($package['devices']) && is_array($package['devices'])) {
            foreach ($package['devices'] as $entity) {
                $title = $this->resolveText($entity['title']);
                $object_title = $this->resolveText($entity['object']);
                $rec = SQLSelectOne("SELECT ID FROM devices WHERE TITLE='" . DBSafe($title) . "' OR LINKED_OBJECT='" . DBSafe($object_title) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $title;
                }
                $rec = SQLSelectOne("SELECT ID FROM objects WHERE TITLE='" . DBSafe($object_title) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $object_title;
                }
            }
        }
        if (isset($package['patterns']) && is_array($package['patterns'])) {
            foreach ($package['patterns'] as $entity) {
                $title = $this->resolveText($entity['title']);
                $rec = SQLSelectOne("SELECT ID FROM patterns WHERE TITLE='" . DBSafe($title) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $title;
                }
            }
        }
        if (isset($package['plans']) && is_array($package['plans'])) {
            foreach ($package['plans'] as $entity) {
                $title = $this->resolveText($entity['title']);
                $rec = SQLSelectOne("SELECT ID FROM plans WHERE TITLE='" . DBSafe($title) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $title;
                }
            }
        }
        if (isset($package['commands']) && is_array($package['commands'])) {
            $flat = array();
            $this->flattenCommandEntities($package['commands'], $flat);
            foreach ($flat as $entity) {
                $title = $this->resolveText($entity['title']);
                $rec = SQLSelectOne("SELECT ID FROM commands WHERE TITLE='" . DBSafe($title) . "'");
                if (!empty($rec['ID'])) {
                    $conflicts[] = $title;
                }
            }
        }
        if (isset($package['assets']) && is_array($package['assets'])) {
            foreach ($package['assets'] as $entity) {
                $target = isset($entity['target']) ? $entity['target'] : '';
                if ($target != '' && defined('ROOT') && file_exists(ROOT . $target)) {
                    $conflicts[] = $target;
                }
            }
        }
        return $conflicts;
    }

    function flattenCommandEntities($entities, &$flat, $parent_key = '')
    {
        if (!is_array($entities)) {
            return;
        }
        foreach ($entities as $entity) {
            if (!is_array($entity)) {
                continue;
            }
            $key = isset($entity['key']) ? $entity['key'] : '';
            $flat[] = array('entity' => $entity, 'parent_key' => $parent_key);
            if (isset($entity['children']) && is_array($entity['children'])) {
                $this->flattenCommandEntities($entity['children'], $flat, $key);
            }
        }
    }

    /**
     * Order selected packages so that dependencies are installed first.
     * Packages that are not selected are not added: a missing dependency is
     * reported by installPackage().
     */
    function sortByRequirements($ids)
    {
        $sorted = array();
        $visiting = array();
        $visit = function ($id) use (&$visit, &$sorted, &$visiting, &$ids) {
            if (isset($sorted[$id]) || isset($visiting[$id])) {
                return;
            }
            $visiting[$id] = 1;
            if (isset($this->packages[$id]['requires']) && is_array($this->packages[$id]['requires'])) {
                foreach ($this->packages[$id]['requires'] as $required_id) {
                    if (in_array($required_id, $ids, true)) {
                        $visit($required_id);
                    }
                }
            }
            unset($visiting[$id]);
            $sorted[$id] = 1;
        };
        foreach ($ids as $id) {
            $visit($id);
        }
        return array_keys($sorted);
    }

    function installPackage($package_id)
    {
        $result = array('ok' => false, 'messages' => array());
        if (!isset($this->packages[$package_id])) {
            $result['messages'][] = array('CLASS' => 'danger', 'TEXT' => 'Unknown package: ' . $package_id);
            return $result;
        }
        if (isset($this->config['installed'][$package_id])) {
            $result['ok'] = true;
            $result['messages'][] = array(
                'CLASS' => 'info',
                'TEXT' => $this->lang($this->packages[$package_id]['title_key'], $package_id) . ': ' . $this->lang('STARTER_KIT_ALREADY_INSTALLED')
            );
            return $result;
        }

        $package = $this->packages[$package_id];
        $this->texts = isset($package['texts']) && is_array($package['texts']) ? $package['texts'] : array();

        $requires_missing = array();
        if (isset($package['requires']) && is_array($package['requires'])) {
            foreach ($package['requires'] as $required_id) {
                if (!isset($this->config['installed'][$required_id])) {
                    $requires_missing[] = isset($this->packages[$required_id])
                        ? $this->lang($this->packages[$required_id]['title_key'], $required_id)
                        : $required_id;
                }
            }
        }
        if (count($requires_missing)) {
            $result['messages'][] = array(
                'CLASS' => 'danger',
                'TEXT' => $this->lang($package['title_key'], $package_id) . ': ' .
                    $this->lang('STARTER_KIT_REQUIRES') . ' ' . implode(', ', $requires_missing) .
                    ' (' . $this->lang('STARTER_KIT_REQUIRES_MISSING') . ')'
            );
            return $result;
        }

        $conflicts = $this->detectConflicts($package);
        if (count($conflicts)) {
            $result['messages'][] = array(
                'CLASS' => 'danger',
                'TEXT' => $this->lang($package['title_key'], $package_id) . ': ' .
                    $this->lang('STARTER_KIT_CONFLICT') . ' (' . implode(', ', $conflicts) . ')'
            );
            return $result;
        }

        $record = array(
            'version' => isset($package['version']) ? (int)$package['version'] : 1,
            'installed_at' => date('Y-m-d H:i:s'),
            'entities' => array(
                'assets' => array(),
                'locations' => array(),
                'devices' => array(),
                'classes' => array(),
                'objects' => array(),
                'text_files' => array(),
                'scripts' => array(),
                'patterns' => array(),
                'scenes' => array(),
                'layouts' => array(),
                'plans' => array(),
                'commands' => array()
            )
        );

        if (isset($package['assets']) && is_array($package['assets'])) {
            foreach ($package['assets'] as $entity) {
                $asset_record = $this->createAsset($entity);
                if ($asset_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create asset ' . (isset($entity['target']) ? $entity['target'] : '')
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['assets'][$asset_record['target']] = $asset_record;
            }
        }

        if (isset($package['locations']) && is_array($package['locations'])) {
            foreach ($package['locations'] as $entity) {
                $location_record = $this->createLocation($entity);
                if ($location_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create location ' . $this->resolveText($entity['title'])
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['locations'][$location_record['title']] = $location_record;
            }
        }

        if (isset($package['devices']) && is_array($package['devices'])) {
            foreach ($package['devices'] as $entity) {
                $device_record = $this->createDevice($entity);
                if ($device_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create device ' . $this->resolveText($entity['title'])
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['devices'][$device_record['object']] = $device_record;
            }
        }

        // Classes first: objects may depend on them.
        if (isset($package['classes']) && is_array($package['classes'])) {
            foreach ($package['classes'] as $entity) {
                $class_record = $this->createClass($entity);
                if ($class_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create class ' . $entity['title']
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['classes'][$class_record['title']] = $class_record;
            }
        }

        if (isset($package['objects']) && is_array($package['objects'])) {
            foreach ($package['objects'] as $entity) {
                $object_record = $this->createObject($entity);
                if ($object_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create object ' . $entity['title']
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['objects'][$object_record['title']] = $object_record;
            }
        }

        if (isset($package['text_files']) && is_array($package['text_files'])) {
            foreach ($package['text_files'] as $entity) {
                $text_record = $this->createTextFile($entity);
                if ($text_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create text file ' . $entity['name']
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['text_files'][$text_record['name']] = $text_record;
            }
        }

        if (isset($package['scripts']) && is_array($package['scripts'])) {
            foreach ($package['scripts'] as $entity) {
                $script_record = $this->createScript($entity);
                if ($script_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create script ' . $entity['title']
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['scripts'][$script_record['title']] = $script_record;
            }
        }

        if (isset($package['patterns']) && is_array($package['patterns'])) {
            foreach ($package['patterns'] as $entity) {
                $pattern_record = $this->createPattern($entity);
                if ($pattern_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create pattern ' . $this->resolveText($entity['title'])
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['patterns'][$pattern_record['title']] = $pattern_record;
            }
        }

        // Scenes come last: their elements may call methods of the objects above.
        if (isset($package['scenes']) && is_array($package['scenes'])) {
            foreach ($package['scenes'] as $entity) {
                $scene_record = $this->createScene($entity);
                if ($scene_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create scene ' . $this->resolveText($entity['title'])
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['scenes'][$scene_record['title']] = $scene_record;
            }
        }

        // Frontend pages (layouts) are last: they only display the entities above.
        if (isset($package['layouts']) && is_array($package['layouts'])) {
            foreach ($package['layouts'] as $entity) {
                $layout_record = $this->createLayout($entity);
                if ($layout_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create layout ' . $this->resolveText($entity['title'])
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['layouts'][$layout_record['title']] = $layout_record;
            }
        }

        if (isset($package['plans']) && is_array($package['plans'])) {
            foreach ($package['plans'] as $entity) {
                $plan_record = $this->createPlan($entity);
                if ($plan_record === false) {
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $this->lang($package['title_key'], $package_id) . ': cannot create plan ' . $this->resolveText($entity['title'])
                    );
                    $this->rollbackRecord($record);
                    return $result;
                }
                $record['entities']['plans'][$plan_record['title']] = $plan_record;
            }
        }

        if (isset($package['commands']) && is_array($package['commands'])) {
            if (!$this->createCommandEntities($package['commands'], $record, $result, $package, $package_id)) {
                $this->rollbackRecord($record);
                return $result;
            }
        }

        $this->config['installed'][$package_id] = $record;
        $result['ok'] = true;
        $result['messages'][] = array(
            'CLASS' => 'success',
            'TEXT' => $this->lang($package['title_key'], $package_id) . ': ' . $this->lang('STARTER_KIT_INSTALL_DONE')
        );
        return $result;
    }

    /**
     * Check package requirements against the installed packages.
     */
    function getMissingRequirements($package)
    {
        $missing = array();
        if (isset($package['requires']) && is_array($package['requires'])) {
            foreach ($package['requires'] as $required_id) {
                if (!isset($this->config['installed'][$required_id])) {
                    $missing[] = isset($this->packages[$required_id])
                        ? $this->lang($this->packages[$required_id]['title_key'], $required_id)
                        : $required_id;
                }
            }
        }
        return $missing;
    }

    /**
     * Update an installed package to the version from packages/.
     *
     * Updates are additive and conservative:
     * - new classes / objects / scripts / scenes / layouts / text files are created;
     * - new properties and methods are added to classes/objects created by this module;
     * - existing scripts, layouts and text files are updated only if they were
     *   not modified by the user;
     * - existing scenes are never rewritten (use uninstall/install to reset).
     */
    function updatePackage($package_id)
    {
        $result = array('ok' => false, 'messages' => array());
        if (!isset($this->packages[$package_id])) {
            $result['messages'][] = array('CLASS' => 'danger', 'TEXT' => 'Unknown package: ' . $package_id);
            return $result;
        }
        if (!isset($this->config['installed'][$package_id])) {
            $result['messages'][] = array(
                'CLASS' => 'warning',
                'TEXT' => $this->lang($this->packages[$package_id]['title_key'], $package_id) . ': ' .
                    $this->lang('STARTER_KIT_UPDATE_NOT_INSTALLED')
            );
            return $result;
        }

        $package = $this->packages[$package_id];
        $this->texts = isset($package['texts']) && is_array($package['texts']) ? $package['texts'] : array();
        $record = $this->config['installed'][$package_id];
        $current_version = isset($record['version']) ? (int)$record['version'] : 0;
        $package_version = isset($package['version']) ? (int)$package['version'] : 1;
        $title = $this->lang($package['title_key'], $package_id);

        if ($package_version <= $current_version) {
            $result['ok'] = true;
            $result['messages'][] = array(
                'CLASS' => 'info',
                'TEXT' => $title . ': ' . $this->lang('STARTER_KIT_UPDATE_UP_TO_DATE')
            );
            return $result;
        }

        $missing = $this->getMissingRequirements($package);
        if (count($missing)) {
            $result['messages'][] = array(
                'CLASS' => 'danger',
                'TEXT' => $title . ': ' . $this->lang('STARTER_KIT_REQUIRES') . ' ' . implode(', ', $missing) .
                    ' (' . $this->lang('STARTER_KIT_REQUIRES_MISSING') . ')'
            );
            return $result;
        }

        // Only new top-level entities take part in conflict detection.
        $filtered = array('id' => $package_id, 'texts' => isset($package['texts']) ? $package['texts'] : array());
        foreach (array('assets', 'locations', 'devices', 'classes', 'objects', 'scripts', 'scenes', 'layouts', 'text_files', 'patterns', 'plans') as $type) {
            if (!isset($package[$type]) || !is_array($package[$type])) {
                continue;
            }
            foreach ($package[$type] as $entity) {
                if ($type == 'assets') {
                    $key = isset($entity['target']) ? $entity['target'] : '';
                } elseif ($type == 'text_files') {
                    $key = $entity['name'];
                } elseif ($type == 'devices') {
                    $key = $this->resolveText($entity['object']);
                } else {
                    $key = $this->resolveText($entity['title']);
                }
                if ($key !== '' && !isset($record['entities'][$type][$key])) {
                    $filtered[$type][] = $entity;
                }
            }
        }
        if (isset($package['commands']) && is_array($package['commands'])) {
            $flat = array();
            $this->flattenCommandEntities($package['commands'], $flat);
            foreach ($flat as $item) {
                $entity = $item['entity'];
                $key = isset($entity['key']) ? $entity['key'] : $this->resolveText($entity['title']);
                if (!isset($record['entities']['commands'][$key])) {
                    $filtered['commands'][] = $entity;
                }
            }
        }
        $conflicts = $this->detectConflicts($filtered);
        if (count($conflicts)) {
            $result['messages'][] = array(
                'CLASS' => 'danger',
                'TEXT' => $title . ': ' . $this->lang('STARTER_KIT_CONFLICT') . ' (' . implode(', ', $conflicts) . ')'
            );
            return $result;
        }

        $skipped = array();
        $added = 0;

        // Existing classes may get new properties and methods.
        if (isset($package['classes']) && is_array($package['classes'])) {
            foreach ($package['classes'] as $entity) {
                $class_title = $this->resolveText($entity['title']);
                if (isset($record['entities']['classes'][$class_title])) {
                    $this->upgradeClass($entity, $record, $skipped);
                } else {
                    $new_record = $this->createClass($entity);
                    if ($new_record === false) {
                        $this->config['installed'][$package_id] = $record;
                        $result['messages'][] = array(
                            'CLASS' => 'danger',
                            'TEXT' => $title . ': cannot create class ' . $class_title
                        );
                        return $result;
                    }
                    $record['entities']['classes'][$new_record['title']] = $new_record;
                    $added++;
                }
            }
        }

        if (isset($package['objects']) && is_array($package['objects'])) {
            foreach ($package['objects'] as $entity) {
                $object_title = $this->resolveText($entity['title']);
                if (isset($record['entities']['objects'][$object_title])) {
                    $this->upgradeObject($entity, $record, $skipped);
                } else {
                    $new_record = $this->createObject($entity);
                    if ($new_record === false) {
                        $this->config['installed'][$package_id] = $record;
                        $result['messages'][] = array(
                            'CLASS' => 'danger',
                            'TEXT' => $title . ': cannot create object ' . $object_title
                        );
                        return $result;
                    }
                    $record['entities']['objects'][$new_record['title']] = $new_record;
                    $added++;
                }
            }
        }

        if (isset($package['text_files']) && is_array($package['text_files'])) {
            foreach ($package['text_files'] as $entity) {
                if (isset($record['entities']['text_files'][$entity['name']])) {
                    $this->upgradeTextFile($entity, $record, $skipped);
                } else {
                    $new_record = $this->createTextFile($entity);
                    if ($new_record === false) {
                        $this->config['installed'][$package_id] = $record;
                        $result['messages'][] = array(
                            'CLASS' => 'danger',
                            'TEXT' => $title . ': cannot create text file ' . $entity['name']
                        );
                        return $result;
                    }
                    $record['entities']['text_files'][$entity['name']] = $new_record;
                    $added++;
                }
            }
        }

        if (isset($package['scripts']) && is_array($package['scripts'])) {
            foreach ($package['scripts'] as $entity) {
                $script_title = $this->resolveText($entity['title']);
                if (isset($record['entities']['scripts'][$script_title])) {
                    $this->upgradeScript($entity, $record, $skipped);
                } else {
                    $new_record = $this->createScript($entity);
                    if ($new_record === false) {
                        $this->config['installed'][$package_id] = $record;
                        $result['messages'][] = array(
                            'CLASS' => 'danger',
                            'TEXT' => $title . ': cannot create script ' . $script_title
                        );
                        return $result;
                    }
                    $record['entities']['scripts'][$new_record['title']] = $new_record;
                    $added++;
                }
            }
        }

        if (isset($package['scenes']) && is_array($package['scenes'])) {
            foreach ($package['scenes'] as $entity) {
                $scene_title = $this->resolveText($entity['title']);
                if (isset($record['entities']['scenes'][$scene_title])) {
                    // Existing scenes are intentionally not rewritten.
                    continue;
                }
                $new_record = $this->createScene($entity);
                if ($new_record === false) {
                    $this->config['installed'][$package_id] = $record;
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $title . ': cannot create scene ' . $scene_title
                    );
                    return $result;
                }
                $record['entities']['scenes'][$new_record['title']] = $new_record;
                $added++;
            }
        }

        if (isset($package['layouts']) && is_array($package['layouts'])) {
            foreach ($package['layouts'] as $entity) {
                $layout_title = $this->resolveText($entity['title']);
                if (isset($record['entities']['layouts'][$layout_title])) {
                    $this->upgradeLayout($entity, $record, $skipped);
                } else {
                    $new_record = $this->createLayout($entity);
                    if ($new_record === false) {
                        $this->config['installed'][$package_id] = $record;
                        $result['messages'][] = array(
                            'CLASS' => 'danger',
                            'TEXT' => $title . ': cannot create layout ' . $layout_title
                        );
                        return $result;
                    }
                    $record['entities']['layouts'][$new_record['title']] = $new_record;
                    $added++;
                }
            }
        }

        if (isset($package['assets']) && is_array($package['assets'])) {
            foreach ($package['assets'] as $entity) {
                $key = isset($entity['target']) ? $entity['target'] : '';
                if ($key === '' || isset($record['entities']['assets'][$key])) {
                    continue;
                }
                $new_record = $this->createAsset($entity);
                if ($new_record === false) {
                    $this->config['installed'][$package_id] = $record;
                    $result['messages'][] = array('CLASS' => 'danger', 'TEXT' => $title . ': cannot create asset ' . $key);
                    return $result;
                }
                $record['entities']['assets'][$new_record['target']] = $new_record;
                $added++;
            }
        }
        if (isset($package['locations']) && is_array($package['locations'])) {
            foreach ($package['locations'] as $entity) {
                $location_title = $this->resolveText($entity['title']);
                if (isset($record['entities']['locations'][$location_title])) {
                    continue;
                }
                $new_record = $this->createLocation($entity);
                if ($new_record === false) {
                    $this->config['installed'][$package_id] = $record;
                    $result['messages'][] = array('CLASS' => 'danger', 'TEXT' => $title . ': cannot create location ' . $location_title);
                    return $result;
                }
                $record['entities']['locations'][$new_record['title']] = $new_record;
                $added++;
            }
        }
        if (isset($package['devices']) && is_array($package['devices'])) {
            foreach ($package['devices'] as $entity) {
                $object_title = $this->resolveText($entity['object']);
                if (isset($record['entities']['devices'][$object_title])) {
                    continue;
                }
                $new_record = $this->createDevice($entity);
                if ($new_record === false) {
                    $this->config['installed'][$package_id] = $record;
                    $result['messages'][] = array('CLASS' => 'danger', 'TEXT' => $title . ': cannot create device ' . $this->resolveText($entity['title']));
                    return $result;
                }
                $record['entities']['devices'][$new_record['object']] = $new_record;
                $added++;
            }
        }
        if (isset($package['patterns']) && is_array($package['patterns'])) {
            foreach ($package['patterns'] as $entity) {
                $pattern_title = $this->resolveText($entity['title']);
                if (isset($record['entities']['patterns'][$pattern_title])) {
                    continue;
                }
                $new_record = $this->createPattern($entity);
                if ($new_record === false) {
                    $this->config['installed'][$package_id] = $record;
                    $result['messages'][] = array('CLASS' => 'danger', 'TEXT' => $title . ': cannot create pattern ' . $pattern_title);
                    return $result;
                }
                $record['entities']['patterns'][$new_record['title']] = $new_record;
                $added++;
            }
        }
        if (isset($package['plans']) && is_array($package['plans'])) {
            foreach ($package['plans'] as $entity) {
                $plan_title = $this->resolveText($entity['title']);
                if (isset($record['entities']['plans'][$plan_title])) {
                    continue;
                }
                $new_record = $this->createPlan($entity);
                if ($new_record === false) {
                    $this->config['installed'][$package_id] = $record;
                    $result['messages'][] = array('CLASS' => 'danger', 'TEXT' => $title . ': cannot create plan ' . $plan_title);
                    return $result;
                }
                $record['entities']['plans'][$new_record['title']] = $new_record;
                $added++;
            }
        }
        if (isset($package['commands']) && is_array($package['commands'])) {
            if (!$this->createCommandEntities($package['commands'], $record, $result, $package, $package_id, $added)) {
                $this->config['installed'][$package_id] = $record;
                return $result;
            }
        }

        $record['version'] = $package_version;
        $record['updated_at'] = date('Y-m-d H:i:s');
        $this->config['installed'][$package_id] = $record;
        $result['ok'] = true;
        $result['messages'][] = array(
            'CLASS' => 'success',
            'TEXT' => $title . ': ' . $this->lang('STARTER_KIT_UPDATE_DONE') . ' v' .
                $current_version . ' &rarr; v' . $package_version . ' (' . $added . ')'
        );
        if (count($skipped)) {
            $result['messages'][] = array(
                'CLASS' => 'warning',
                'TEXT' => $title . ': ' . $this->lang('STARTER_KIT_UPDATE_SKIPPED') . ' (' . implode(', ', $skipped) . ')'
            );
        }
        return $result;
    }

    /**
     * Add new properties/methods/template to an existing class. Existing items
     * and user-edited code are never overwritten.
     */
    function upgradeClass($entity, &$record, &$skipped)
    {
        $title = $this->resolveText($entity['title']);
        if (!isset($record['entities']['classes'][$title])) {
            return;
        }
        $meta = $record['entities']['classes'][$title];
        $rec = SQLSelectOne("SELECT * FROM classes WHERE ID=" . (int)$meta['id']);
        if (empty($rec['ID']) || $rec['TITLE'] != $title) {
            $skipped[] = $title;
            return;
        }

        if (isset($entity['properties']) && is_array($entity['properties'])) {
            foreach ($entity['properties'] as $name => $options) {
                if (isset($meta['properties'][$name])) {
                    continue;
                }
                $options = is_array($options) ? $options : array();
                $keep_history = isset($options['keep_history']) ? (int)$options['keep_history'] : 0;
                $onchange = isset($options['onchange']) ? trim($options['onchange']) : '';
                $property_id = addClassProperty($title, $name, $keep_history);
                if (!$property_id) {
                    continue;
                }
                if ($onchange != '' || isset($options['description'])) {
                    $property_rec = SQLSelectOne("SELECT * FROM properties WHERE ID=" . (int)$property_id);
                    if (!empty($property_rec['ID'])) {
                        if ($onchange != '') {
                            $property_rec['ONCHANGE'] = $onchange;
                        }
                        if (isset($options['description'])) {
                            $property_rec['DESCRIPTION'] = $this->resolveText($options['description']);
                        }
                        SQLUpdate('properties', $property_rec);
                    }
                }
                $meta['properties'][$name] = array('id' => (int)$property_id, 'onchange' => $onchange);
            }
        }

        if (isset($entity['methods']) && is_array($entity['methods'])) {
            foreach ($entity['methods'] as $name => $raw_code) {
                if (isset($meta['methods'][$name])) {
                    continue;
                }
                $code = $this->resolveText($raw_code);
                $method_id = addClassMethod($title, $name, $code);
                if ($method_id) {
                    $meta['methods'][$name] = array('id' => (int)$method_id, 'hash' => md5(trim($code)));
                }
            }
        }

        if (isset($entity['template'])) {
            $template = $this->resolveText($entity['template']);
            if (isset($meta['template_hash'])) {
                if (md5(trim((string)$rec['TEMPLATE'])) == $meta['template_hash']) {
                    if ((string)$rec['TEMPLATE'] !== $template) {
                        $rec['TEMPLATE'] = $template;
                        SQLUpdate('classes', $rec);
                    }
                    $meta['template_hash'] = md5(trim($template));
                } else {
                    $skipped[] = $title . '.template';
                }
            } elseif (trim((string)$rec['TEMPLATE']) == '') {
                $rec['TEMPLATE'] = $template;
                SQLUpdate('classes', $rec);
                $meta['template_hash'] = md5(trim($template));
            } else {
                $skipped[] = $title . '.template';
            }
        }

        $record['entities']['classes'][$title] = $meta;
        $this->refreshClassTree();
    }

    /**
     * Add new object-level methods to an existing object. Property values are
     * never touched: they may already contain user data.
     */
    function upgradeObject($entity, &$record, &$skipped)
    {
        $title = $this->resolveText($entity['title']);
        if (!isset($record['entities']['objects'][$title])) {
            return;
        }
        $meta = $record['entities']['objects'][$title];
        $rec = SQLSelectOne("SELECT * FROM objects WHERE ID=" . (int)$meta['id']);
        if (empty($rec['ID']) || $rec['TITLE'] != $title) {
            $skipped[] = $title;
            return;
        }
        if (isset($entity['methods']) && is_array($entity['methods'])) {
            foreach ($entity['methods'] as $name => $raw_code) {
                if (isset($meta['methods'][$name])) {
                    continue;
                }
                $existing = SQLSelectOne("SELECT ID FROM methods WHERE OBJECT_ID=" . (int)$meta['id'] .
                    " AND CLASS_ID=0 AND TITLE='" . DBSafe($name) . "'");
                if (!empty($existing['ID'])) {
                    $skipped[] = $title . '.' . $name;
                    continue;
                }
                $code = $this->resolveText($raw_code);
                $method = array(
                    'OBJECT_ID' => (int)$meta['id'],
                    'CLASS_ID' => 0,
                    'TITLE' => $name,
                    'CODE' => $code
                );
                $method['ID'] = SQLInsert('methods', $method);
                if ($method['ID']) {
                    $meta['methods'][$name] = array('id' => (int)$method['ID'], 'hash' => md5(trim($code)));
                }
            }
        }

        // Set defaults for properties that have no value yet (new in this
        // package version). Existing values are never overwritten.
        if (isset($entity['properties']) && is_array($entity['properties'])) {
            foreach ($entity['properties'] as $name => $value) {
                $value_rec = SQLSelectOne("SELECT ID FROM pvalues WHERE PROPERTY_NAME='" .
                    DBSafe($title . '.' . $name) . "'");
                if (empty($value_rec['ID'])) {
                    setGlobal($title . '.' . $name, $this->resolveText($value));
                }
            }
        }

        $record['entities']['objects'][$title] = $meta;
    }

    function upgradeScript($entity, &$record, &$skipped)
    {
        $title = $this->resolveText($entity['title']);
        if (!isset($record['entities']['scripts'][$title])) {
            $skipped[] = $title;
            return;
        }
        $meta = $record['entities']['scripts'][$title];
        $rec = SQLSelectOne("SELECT * FROM scripts WHERE ID=" . (int)$meta['id']);
        if (empty($rec['ID']) || $rec['TITLE'] != $title) {
            $skipped[] = $title;
            return;
        }
        if (md5(trim($rec['CODE'])) != $meta['hash']) {
            $skipped[] = $title;
            return;
        }
        $code = $this->resolveText($entity['code']);
        if ($code !== $rec['CODE']) {
            $rec['CODE'] = $code;
            $rec['DESCRIPTION'] = isset($entity['description']) ? $this->resolveText($entity['description']) : $rec['DESCRIPTION'];
            SQLUpdate('scripts', $rec);
        }
        $meta['hash'] = md5(trim($code));
        $record['entities']['scripts'][$title] = $meta;
    }

    function upgradeTextFile($entity, &$record, &$skipped)
    {
        $name = $entity['name'];
        $meta = $record['entities']['text_files'][$name];
        $path = ROOT . $meta['file'];
        if (!is_file($path)) {
            return;
        }
        $current = @file_get_contents($path);
        if ($current === false || md5(trim($current)) != $meta['hash']) {
            $skipped[] = $name;
            return;
        }
        $content = $this->resolveText($entity['content']);
        if ($content !== $current) {
            if (!$this->writeManagedFile($meta['file'], $content)) {
                $skipped[] = $name;
                return;
            }
        }
        $meta['hash'] = md5(trim($content));
        $record['entities']['text_files'][$name] = $meta;
    }

    function upgradeLayout($entity, &$record, &$skipped)
    {
        $title = $this->resolveText($entity['title']);
        $meta = $record['entities']['layouts'][$title];
        $rec = SQLSelectOne("SELECT * FROM layouts WHERE ID=" . (int)$meta['id']);
        if (empty($rec['ID']) || $rec['TITLE'] != $title) {
            $skipped[] = $title;
            return;
        }
        if (md5(trim($rec['CODE'])) != $meta['hash']) {
            $skipped[] = $title;
            return;
        }
        if (!empty($meta['file'])) {
            $path = ROOT . $meta['file'];
            if (is_file($path)) {
                $current = @file_get_contents($path);
                if ($current === false || md5(trim($current)) != $meta['hash']) {
                    $skipped[] = $title;
                    return;
                }
            }
        }
        $code = $this->resolveText($entity['code']);
        if ($code !== $rec['CODE']) {
            $rec['CODE'] = $code;
            SQLUpdate('layouts', $rec);
            if (!empty($meta['file'])) {
                $this->writeManagedFile($meta['file'], $code);
            }
        }
        $meta['hash'] = md5(trim($code));
        $record['entities']['layouts'][$title] = $meta;
    }


    // -----------------------------------------------------------------
    // Shared helpers
    // -----------------------------------------------------------------

    function getDevicesModule()
    {
        if (!class_exists('devices')) {
            include_once(DIR_MODULES . 'devices/devices.class.php');
        }
        return new devices();
    }

    function refreshCommandsTree()
    {
        if (!defined('DIR_MODULES') || !file_exists(DIR_MODULES . 'commands/commands.class.php')) {
            return;
        }
        include_once(DIR_MODULES . 'commands/commands.class.php');
        $commands = new commands();
        $commands->updateTree_commands();
    }

    function readModuleAsset($relative)
    {
        if (!is_string($relative) || $relative === '' || strpos($relative, "\0") !== false) {
            return false;
        }
        $relative = str_replace('\\', '/', $relative);
        foreach (explode('/', $relative) as $part) {
            if ($part === '..' || $part === '.' || $part === '') {
                return false;
            }
        }
        $path = dirname(__FILE__) . '/' . $relative;
        if (!is_file($path)) {
            return false;
        }
        return @file_get_contents($path);
    }

    function assetContentHash($content)
    {
        return md5((string)$content);
    }

    function createAsset($entity)
    {
        $source = isset($entity['source']) ? $entity['source'] : '';
        $target = isset($entity['target']) ? $entity['target'] : '';
        if (!$this->isManagedRelativePath($target, array('cms/scenes/backgrounds/', 'cms/plans/', 'cms/texts/', 'cms/layouts/'))) {
            return false;
        }
        $content = $this->readModuleAsset($source);
        if ($content === false) {
            return false;
        }
        if (!empty($entity['resolve_tokens'])) {
            $content = $this->resolveText($content);
        }
        if (!$this->writeManagedFile($target, $content)) {
            return false;
        }
        return array(
            'source' => $source,
            'target' => $target,
            'hash' => $this->assetContentHash($content)
        );
    }

    function removeAsset($entity)
    {
        $target = isset($entity['target']) ? $entity['target'] : '';
        if ($target === '' || !defined('ROOT')) {
            return 'removed';
        }
        if (!$this->isManagedRelativePath($target, array('cms/scenes/backgrounds/', 'cms/plans/', 'cms/texts/', 'cms/layouts/'))) {
            return 'skipped';
        }
        $path = ROOT . $target;
        if (!is_file($path)) {
            return 'removed';
        }
        $content = @file_get_contents($path);
        if ($content === false || $this->assetContentHash($content) != (isset($entity['hash']) ? $entity['hash'] : '')) {
            return 'skipped';
        }
        @unlink($path);
        return 'removed';
    }

    // -----------------------------------------------------------------
    // Locations (rooms)
    // -----------------------------------------------------------------

    function createLocation($entity)
    {
        $title = $this->resolveText($entity['title']);
        $object_title = !empty($entity['object']) ? $this->resolveText($entity['object']) : '';
        if ($title === '') {
            return false;
        }
        $location = array(
            'TITLE' => $title,
            'PRIORITY' => isset($entity['priority']) ? (int)$entity['priority'] : 0
        );
        $location['ID'] = SQLInsert('locations', $location);
        if (empty($location['ID'])) {
            return false;
        }
        if ($object_title === '') {
            $object_title = getRoomObjectByLocation((int)$location['ID'], 1);
        } else {
            $object_id = addClassObject('Rooms', $object_title);
            $object_rec = SQLSelectOne("SELECT * FROM objects WHERE ID=" . (int)$object_id);
            if (!empty($object_rec['ID'])) {
                $object_rec['LOCATION_ID'] = (int)$location['ID'];
                $object_rec['DESCRIPTION'] = $title;
                SQLUpdate('objects', $object_rec);
            }
        }
        $object_rec = SQLSelectOne("SELECT * FROM objects WHERE TITLE='" . DBSafe($object_title) . "'");
        if (empty($object_rec['ID'])) {
            SQLExec("DELETE FROM locations WHERE ID=" . (int)$location['ID']);
            return false;
        }
        // Make sure the room object points to the location as well.
        $object_rec['LOCATION_ID'] = (int)$location['ID'];
        if (empty($object_rec['DESCRIPTION'])) {
            $object_rec['DESCRIPTION'] = $title;
        }
        SQLUpdate('objects', $object_rec);
        $values = array();
        if (!empty($entity['properties']) && is_array($entity['properties'])) {
            foreach ($entity['properties'] as $name => $value) {
                $resolved = $this->resolveText($value);
                $values[$name] = $resolved;
                setGlobal($object_title . '.' . $name, $resolved);
            }
        }
        return array(
            'id' => (int)$location['ID'],
            'title' => $title,
            'object' => $object_title,
            'object_id' => (int)$object_rec['ID'],
            'priority' => (int)$location['PRIORITY'],
            'values' => $values
        );
    }

    function removeLocation($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM locations WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            return 'removed';
        }
        if ($rec['TITLE'] !== $entity['title']) {
            return 'skipped';
        }
        $devices = SQLSelectOne("SELECT ID FROM devices WHERE LOCATION_ID=" . (int)$entity['id']);
        if (!empty($devices['ID'])) {
            $this->uninstall_skip_reasons[$entity['title']][] = 'devices still use this location';
            return 'skipped';
        }
        $others = SQLSelect("SELECT ID FROM objects WHERE LOCATION_ID=" . (int)$entity['id']);
        if (is_array($others)) {
            foreach ($others as $other) {
                if (empty($entity['object_id']) || (int)$other['ID'] !== (int)$entity['object_id']) {
                    $this->uninstall_skip_reasons[$entity['title']][] = 'other objects use this location';
                    return 'skipped';
                }
            }
        }
        if (!empty($entity['object_id'])) {
            $object_rec = SQLSelectOne("SELECT o.ID, o.TITLE, c.TITLE AS CLASS_TITLE FROM objects o LEFT JOIN classes c ON c.ID=o.CLASS_ID WHERE o.ID=" . (int)$entity['object_id']);
            if (!empty($object_rec['ID'])) {
                if ($object_rec['CLASS_TITLE'] !== 'Rooms' || $object_rec['TITLE'] !== $entity['object']) {
                    $this->uninstall_skip_reasons[$entity['title']][] = 'room object renamed or changed';
                    return 'skipped';
                }
            }
        }
        SQLExec("DELETE FROM locations WHERE ID=" . (int)$entity['id']);
        if (!empty($entity['object_id'])) {
            $object_rec = SQLSelectOne("SELECT ID FROM objects WHERE ID=" . (int)$entity['object_id']);
            if (!empty($object_rec['ID'])) {
                deleteObject((int)$entity['object_id']);
            }
        }
        return 'removed';
    }

    // -----------------------------------------------------------------
    // Simple devices
    // -----------------------------------------------------------------

    function createDevice($entity)
    {
        if (!defined('DIR_MODULES') || !file_exists(DIR_MODULES . 'devices/devices.class.php')) {
            return false;
        }
        $type = isset($entity['type']) ? $entity['type'] : '';
        $devices_module = $this->getDevicesModule();
        $type_details = $devices_module->getTypeDetails($type);
        if (!is_array($type_details) || empty($type_details['CLASS'])) {
            return false;
        }
        $title = $this->resolveText($entity['title']);
        $object_title = $this->resolveText($entity['object']);
        if ($title === '' || $object_title === '') {
            return false;
        }
        $location_id = 0;
        if (!empty($entity['location'])) {
            $location_title = $this->resolveText($entity['location']);
            $loc = SQLSelectOne("SELECT ID FROM locations WHERE TITLE='" . DBSafe($location_title) . "'");
            if (empty($loc['ID'])) {
                return false;
            }
            $location_id = (int)$loc['ID'];
        }
        $existing = SQLSelectOne("SELECT ID FROM devices WHERE TITLE='" . DBSafe($title) . "' OR LINKED_OBJECT='" . DBSafe($object_title) . "'");
        if (!empty($existing['ID'])) {
            return false;
        }
        $device = array(
            'TITLE' => $title,
            'ALT_TITLES' => '',
            'TYPE' => $type,
            'LINKED_OBJECT' => $object_title,
            'LOCATION_ID' => $location_id,
            'FAVORITE' => !empty($entity['favorite']) ? 1 : 0,
            'SYSTEM_DEVICE' => 0,
            'SYSTEM' => '',
            'ARCHIVED' => 0,
            'PARENT_ID' => 0
        );
        $device['ID'] = SQLInsert('devices', $device);
        if (empty($device['ID'])) {
            return false;
        }
        $system = 'sdevice' . $device['ID'];
        $object_id = addClassObject($type_details['CLASS'], $object_title, $system);
        $object_rec = SQLSelectOne("SELECT * FROM objects WHERE ID=" . (int)$object_id);
        if (empty($object_rec['ID'])) {
            SQLExec("DELETE FROM devices WHERE ID=" . (int)$device['ID']);
            return false;
        }
        $object_rec['DESCRIPTION'] = $title;
        $object_rec['LOCATION_ID'] = $location_id;
        $object_rec['SYSTEM'] = $system;
        SQLUpdate('objects', $object_rec);

        $object = getObject($object_title);
        if ($location_id) {
            $room_title = getRoomObjectByLocation($location_id, 1);
            if ($room_title) {
                if ($object) {
                    $object->setProperty('linkedRoom', $room_title, 1);
                }
            }
        }
        $values = array();
        if (!empty($entity['properties']) && is_array($entity['properties'])) {
            foreach ($entity['properties'] as $name => $value) {
                $resolved = $this->resolveText($value);
                $values[$name] = $resolved;
                setGlobal($object_title . '.' . $name, $resolved);
            }
        }
        // Every demo device is considered alive unless explicitly disabled.
        if (!isset($values['alive'])) {
            setGlobal($object_title . '.alive', 1);
        }
        return array(
            'id' => (int)$device['ID'],
            'title' => $title,
            'object' => $object_title,
            'object_id' => (int)$object_id,
            'class' => $type_details['CLASS'],
            'type' => $type,
            'location_id' => $location_id,
            'system' => $system,
            'properties' => $values
        );
    }

    function removeDevice($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM devices WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            return 'removed';
        }
        if ($rec['TITLE'] !== $entity['title'] || $rec['LINKED_OBJECT'] !== $entity['object'] || $rec['TYPE'] !== $entity['type']) {
            return 'skipped';
        }
        $object_rec = SQLSelectOne("SELECT * FROM objects WHERE TITLE='" . DBSafe($entity['object']) . "'");
        if (empty($object_rec['ID'])) {
            $system_object = SQLSelectOne("SELECT ID, TITLE FROM objects WHERE `SYSTEM`='" . DBSafe($entity['system']) . "'");
            if (!empty($system_object['ID'])) {
                return 'skipped'; // linked object was renamed by the user
            }
        }
        if (!empty($object_rec['ID']) && !empty($entity['class'])) {
            $class_rec = SQLSelectOne("SELECT TITLE FROM classes WHERE ID=" . (int)$object_rec['CLASS_ID']);
            if (empty($class_rec['TITLE']) || $class_rec['TITLE'] !== $entity['class']) {
                return 'skipped';
            }
        }
        $refs = $this->findExternalReferences($entity['object'], 'object', (int)$entity['object_id']);
        if (count($refs)) {
            $this->uninstall_skip_reasons[$entity['title']] = $refs;
            return 'skipped';
        }
        $devices_module = $this->getDevicesModule();
        $devices_module->delete_devices((int)$entity['id']);
        return 'removed';
    }

    // -----------------------------------------------------------------
    // Patterns
    // -----------------------------------------------------------------

    function createPattern($entity)
    {
        $title = $this->resolveText($entity['title']);
        if ($title === '') {
            return false;
        }
        $type = isset($entity['pattern_type']) ? (int)$entity['pattern_type'] : 0;
        $rec = array(
            'TITLE' => $title,
            'PATTERN' => isset($entity['pattern']) ? $this->resolveText($entity['pattern']) : '',
            'SCRIPT_ID' => 0,
            'SCRIPT' => isset($entity['script']) ? $this->resolveText($entity['script']) : '',
            'SCRIPT_EXIT' => isset($entity['script_exit']) ? $this->resolveText($entity['script_exit']) : '',
            'LOG' => '',
            'TIME_LIMIT' => isset($entity['time_limit']) ? (int)$entity['time_limit'] : 0,
            'EXECUTED' => 0,
            'IS_CONTEXT' => isset($entity['is_context']) ? (int)$entity['is_context'] : 0,
            'IS_COMMON_CONTEXT' => isset($entity['is_common_context']) ? (int)$entity['is_common_context'] : 0,
            'MATCHED_CONTEXT_ID' => isset($entity['matched_context_id']) ? (int)$entity['matched_context_id'] : 0,
            'TIMEOUT' => isset($entity['timeout']) ? (int)$entity['timeout'] : 0,
            'TIMEOUT_CONTEXT_ID' => isset($entity['timeout_context_id']) ? (int)$entity['timeout_context_id'] : 0,
            'TIMEOUT_SCRIPT' => isset($entity['timeout_script']) ? $this->resolveText($entity['timeout_script']) : '',
            'PARENT_ID' => isset($entity['parent_id']) ? (int)$entity['parent_id'] : 0,
            'IS_LAST' => !empty($entity['is_last']) ? 1 : 0,
            'PRIORITY' => isset($entity['priority']) ? (int)$entity['priority'] : 0,
            'SKIPSYSTEM' => !empty($entity['skip_system']) ? 1 : 0,
            'ONETIME' => !empty($entity['onetime']) ? 1 : 0,
            'PATTERN_TYPE' => $type,
            'LINKED_OBJECT' => isset($entity['linked_object']) ? $this->resolveText($entity['linked_object']) : '',
            'LINKED_PROPERTY' => isset($entity['linked_property']) ? $this->resolveText($entity['linked_property']) : '',
            'CONDITION' => isset($entity['condition']) ? (int)$entity['condition'] : 0,
            'CONDITION_VALUE' => isset($entity['condition_value']) ? $this->resolveText($entity['condition_value']) : '',
            'LATEST_VALUE' => '',
            'ACTIVE_STATE' => 0,
            'USEMORPHY' => 0
        );
        $rec['ID'] = SQLInsert('patterns', $rec);
        if (empty($rec['ID'])) {
            return false;
        }
        if ($type == 1 && $rec['LINKED_OBJECT'] !== '' && $rec['LINKED_PROPERTY'] !== '') {
            addLinkedProperty($rec['LINKED_OBJECT'], $rec['LINKED_PROPERTY'], 'patterns');
        }
        return array(
            'id' => (int)$rec['ID'],
            'title' => $title,
            'hash' => $this->patternHash($rec)
        );
    }

    function patternHash($rec)
    {
        $fields = array(
            'TITLE', 'PATTERN', 'SCRIPT', 'SCRIPT_EXIT', 'PATTERN_TYPE', 'LINKED_OBJECT',
            'LINKED_PROPERTY', 'CONDITION', 'CONDITION_VALUE', 'PRIORITY', 'TIME_LIMIT',
            'PARENT_ID', 'IS_LAST', 'ONETIME'
        );
        $data = array();
        foreach ($fields as $field) {
            $data[$field] = isset($rec[$field]) ? (string)$rec[$field] : '';
        }
        return md5(json_encode($data));
    }

    function removePattern($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM patterns WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            return 'removed';
        }
        if (!isset($entity['hash']) || $this->patternHash($rec) !== $entity['hash']) {
            return 'skipped';
        }
        $children = SQLSelectOne("SELECT ID FROM patterns WHERE PARENT_ID=" . (int)$entity['id']);
        if (!empty($children['ID'])) {
            return 'skipped';
        }
        if ((int)$rec['PATTERN_TYPE'] == 1 && $rec['LINKED_OBJECT'] !== '' && $rec['LINKED_PROPERTY'] !== '') {
            SQLExec("DELETE FROM patterns WHERE ID=" . (int)$rec['ID']);
            removeLinkedPropertyIfNotUsed('patterns', $rec['LINKED_OBJECT'], $rec['LINKED_PROPERTY'], 'patterns');
            return 'removed';
        }
        SQLExec("DELETE FROM patterns WHERE ID=" . (int)$rec['ID']);
        return 'removed';
    }

    // -----------------------------------------------------------------
    // Plans (interactive SVG floor plans)
    // -----------------------------------------------------------------

    function planStateHash($rec)
    {
        $fields = array(
            'TITLE', 'ITEM', 'LINKED_OBJECT', 'LINKED_PROPERTY', 'CONDITION', 'CONDITION_VALUE',
            'CSS_CLASS', 'CSS_CLASS_INVERSE', 'ACTION_OBJECT', 'ACTION_METHOD', 'SCRIPT_ID', 'CODE'
        );
        $data = array();
        foreach ($fields as $field) {
            $data[$field] = isset($rec[$field]) ? (string)$rec[$field] : '';
        }
        return md5(json_encode($data));
    }

    function createPlan($entity)
    {
        $title = $this->resolveText($entity['title']);
        if ($title === '') {
            return false;
        }
        $plan = array(
            'TITLE' => $title,
            'IMAGE' => '',
            'NEED_ZOOM' => !empty($entity['need_zoom']) ? 1 : 0,
            'AUTO_ZOOM' => !empty($entity['auto_zoom']) ? 1 : 0,
            'CUSTOM_CSS' => isset($entity['custom_css']) ? $this->resolveText($entity['custom_css']) : '',
            'CUSTOM_JAVASCRIPT' => isset($entity['custom_javascript']) ? $this->resolveText($entity['custom_javascript']) : ''
        );
        $plan['ID'] = SQLInsert('plans', $plan);
        if (empty($plan['ID'])) {
            return false;
        }
        $image = (int)$plan['ID'] . '.svg';
        $source = isset($entity['image_source']) ? $entity['image_source'] : '';
        $content = $this->readModuleAsset($source);
        if ($content === false) {
            SQLExec("DELETE FROM plans WHERE ID=" . (int)$plan['ID']);
            return false;
        }
        $content = $this->resolveText($content);
        $relative = 'cms/plans/' . $image;
        if (!$this->writeManagedFile($relative, $content)) {
            SQLExec("DELETE FROM plans WHERE ID=" . (int)$plan['ID']);
            return false;
        }
        $plan['IMAGE'] = $image;
        SQLUpdate('plans', $plan);
        $states_record = array();
        if (!empty($entity['states']) && is_array($entity['states'])) {
            foreach ($entity['states'] as $state_entity) {
                $state = array(
                    'PLAN_ID' => (int)$plan['ID'],
                    'TITLE' => $this->resolveText($state_entity['title']),
                    'ITEM' => isset($state_entity['item']) ? $state_entity['item'] : '',
                    'LINKED_OBJECT' => isset($state_entity['linked_object']) ? $this->resolveText($state_entity['linked_object']) : '',
                    'LINKED_PROPERTY' => isset($state_entity['linked_property']) ? $this->resolveText($state_entity['linked_property']) : '',
                    'CONDITION' => isset($state_entity['condition']) ? (int)$state_entity['condition'] : 0,
                    'CONDITION_VALUE' => isset($state_entity['condition_value']) ? $this->resolveText($state_entity['condition_value']) : '',
                    'CONDITION_ADVANCED' => isset($state_entity['condition_advanced']) ? $this->resolveText($state_entity['condition_advanced']) : '',
                    'CSS_CLASS' => isset($state_entity['css_class']) ? $state_entity['css_class'] : '',
                    'CSS_CLASS_INVERSE' => isset($state_entity['css_class_inverse']) ? $state_entity['css_class_inverse'] : '',
                    'ACTION_OBJECT' => isset($state_entity['action_object']) ? $this->resolveText($state_entity['action_object']) : '',
                    'ACTION_METHOD' => isset($state_entity['action_method']) ? $this->resolveText($state_entity['action_method']) : '',
                    'CODE' => isset($state_entity['code']) ? $this->resolveText($state_entity['code']) : '',
                    'SCRIPT_ID' => isset($state_entity['script_id']) ? (int)$state_entity['script_id'] : 0,
                    'MENU_ITEM_ID' => isset($state_entity['menu_item_id']) ? (int)$state_entity['menu_item_id'] : 0,
                    'HOMEPAGE_ID' => isset($state_entity['homepage_id']) ? (int)$state_entity['homepage_id'] : 0,
                    'EXT_URL' => isset($state_entity['ext_url']) ? $state_entity['ext_url'] : ''
                );
                $state['ID'] = SQLInsert('plan_states', $state);
                if (empty($state['ID'])) {
                    $this->deletePlanRaw((int)$plan['ID']);
                    $this->deleteManagedFile($relative);
                    return false;
                }
                $states_record[] = array(
                    'id' => (int)$state['ID'],
                    'title' => $state['TITLE'],
                    'hash' => $this->planStateHash($state)
                );
            }
        }
        return array(
            'id' => (int)$plan['ID'],
            'title' => $title,
            'image' => $image,
            'hash' => $this->assetContentHash($content),
            'states' => $states_record
        );
    }

    function deletePlanRaw($plan_id)
    {
        $states = SQLSelect("SELECT ID FROM plan_states WHERE PLAN_ID=" . (int)$plan_id);
        if (is_array($states)) {
            foreach ($states as $state) {
                SQLExec("DELETE FROM plan_states WHERE ID=" . (int)$state['ID']);
            }
        }
        $components = SQLSelect("SELECT ID FROM plan_components WHERE PLAN_ID=" . (int)$plan_id);
        if (is_array($components)) {
            foreach ($components as $component) {
                SQLExec("DELETE FROM plan_components_data WHERE COMPONENT_ID=" . (int)$component['ID']);
                SQLExec("DELETE FROM plan_components WHERE ID=" . (int)$component['ID']);
            }
        }
        SQLExec("DELETE FROM plans WHERE ID=" . (int)$plan_id);
    }

    function removePlan($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM plans WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            return 'removed';
        }
        if ($rec['TITLE'] !== $entity['title']) {
            return 'skipped';
        }
        $components = SQLSelectOne("SELECT ID FROM plan_components WHERE PLAN_ID=" . (int)$entity['id']);
        if (!empty($components['ID'])) {
            $this->uninstall_skip_reasons[$entity['title']][] = 'custom components exist';
            return 'skipped';
        }
        if (defined('ROOT') && !empty($entity['image'])) {
            $path = ROOT . 'cms/plans/' . $entity['image'];
            if (is_file($path)) {
                $content = @file_get_contents($path);
                if ($content === false || $this->assetContentHash($content) !== (isset($entity['hash']) ? $entity['hash'] : '')) {
                    return 'skipped';
                }
            }
        }
        $states = SQLSelect("SELECT * FROM plan_states WHERE PLAN_ID=" . (int)$entity['id']);
        $stored = isset($entity['states']) && is_array($entity['states']) ? $entity['states'] : array();
        if (count($states) !== count($stored)) {
            return 'skipped';
        }
        $by_id = array();
        foreach ($stored as $item) {
            $by_id[(int)$item['id']] = $item;
        }
        foreach ($states as $state) {
            $sid = (int)$state['ID'];
            if (!isset($by_id[$sid]) || $this->planStateHash($state) !== $by_id[$sid]['hash']) {
                return 'skipped';
            }
        }
        $this->deletePlanRaw((int)$entity['id']);
        if (!empty($entity['image'])) {
            $this->deleteManagedFile('cms/plans/' . $entity['image']);
        }
        return 'removed';
    }

    // -----------------------------------------------------------------
    // Control menu commands
    // -----------------------------------------------------------------

    function createCommandEntities($entities, &$record, &$result, $package, $package_id, &$added = null)
    {
        $flat = array();
        $this->flattenCommandEntities($entities, $flat);
        $keys = array();
        if (!empty($record['entities']['commands']) && is_array($record['entities']['commands'])) {
            foreach ($record['entities']['commands'] as $existing_key => $item) {
                $keys[$existing_key] = (int)$item['id'];
            }
        }
        foreach ($flat as $item) {
            $entity = $item['entity'];
            $key = isset($entity['key']) ? (string)$entity['key'] : $this->resolveText($entity['title']);
            if ($key === '') {
                $key = $this->resolveText($entity['title']);
            }
            if (isset($record['entities']['commands'][$key])) {
                continue;
            }
            $parent_id = 0;
            if (!empty($item['parent_key'])) {
                if (!isset($keys[$item['parent_key']])) {
                    $title = $this->lang($package['title_key'], $package_id);
                    $result['messages'][] = array(
                        'CLASS' => 'danger',
                        'TEXT' => $title . ': unknown parent command ' . $item['parent_key']
                    );
                    return false;
                }
                $parent_id = $keys[$item['parent_key']];
            }
            $command_record = $this->createCommand($entity, $parent_id, $key);
            if ($command_record === false) {
                $title = $this->lang($package['title_key'], $package_id);
                $result['messages'][] = array(
                    'CLASS' => 'danger',
                    'TEXT' => $title . ': cannot create command ' . $this->resolveText($entity['title'])
                );
                return false;
            }
            $record['entities']['commands'][$key] = $command_record;
            $keys[$key] = (int)$command_record['id'];
            if ($added !== null) {
                $added++;
            }
        }
        if (count($flat)) {
            $this->refreshCommandsTree();
        }
        return true;
    }

    function commandField($entity, $key, $column, $default = '')
    {
        if (isset($entity[$key])) {
            return $entity[$key];
        }
        if (isset($entity[$column])) {
            return $entity[$column];
        }
        return $default;
    }

    function commandHash($rec)
    {
        $fields = array(
            'TITLE', 'TYPE', 'PARENT_ID', 'COMMAND', 'URL', 'WINDOW', 'WIDTH', 'HEIGHT',
            'PRIORITY', 'MIN_VALUE', 'MAX_VALUE', 'STEP_VALUE', 'LINKED_OBJECT',
            'LINKED_PROPERTY', 'ONCHANGE_OBJECT', 'ONCHANGE_METHOD', 'DATA', 'CODE',
            'SCRIPT_ID', 'ICON', 'SYSTEM', 'VISIBLE_DELAY', 'INLINE', 'SUB_PRELOAD',
            'AUTO_UPDATE', 'SMART_REPEAT', 'READ_ONLY'
        );
        $data = array();
        foreach ($fields as $field) {
            $data[$field] = isset($rec[$field]) ? (string)$rec[$field] : '';
        }
        return md5(json_encode($data));
    }

    function createCommand($entity, $parent_id, $key)
    {
        $title = $this->resolveText($entity['title']);
        if ($title === '') {
            return false;
        }
        $type = $this->commandField($entity, 'type', 'TYPE', '');
        $linked_object = $this->propertyString($entity, array('linked_object', 'LINKED_OBJECT'), '');
        $linked_property = $this->propertyString($entity, array('linked_property', 'LINKED_PROPERTY'), '');
        $onchange_object = $this->propertyString($entity, array('onchange_object', 'ONCHANGE_OBJECT'), '');
        $onchange_method = $this->propertyString($entity, array('onchange_method', 'ONCHANGE_METHOD'), '');
        $cur_value = $this->commandField($entity, 'cur_value', 'CUR_VALUE', null);
        if ($cur_value === null) {
            $cur_value = ($linked_object !== '' && $linked_property !== '') ? gg($linked_object . '.' . $linked_property) : '';
        }
        $script_id = (int)$this->commandField($entity, 'script_id', 'SCRIPT_ID', 0);
        if (!empty($entity['script_title'])) {
            $script_title = $this->resolveText($entity['script_title']);
            $script = SQLSelectOne("SELECT ID FROM scripts WHERE TITLE='" . DBSafe($script_title) . "'");
            if (!empty($script['ID'])) {
                $script_id = (int)$script['ID'];
            }
        }
        $rec = array(
            'TITLE' => $title,
            'SYSTEM' => 'starter_kit:' . $key,
            'COMMAND' => (string)$this->commandField($entity, 'command', 'COMMAND', ''),
            'URL' => (string)$this->commandField($entity, 'url', 'URL', ''),
            'WIDTH' => (int)$this->commandField($entity, 'width', 'WIDTH', 0),
            'HEIGHT' => (int)$this->commandField($entity, 'height', 'HEIGHT', 0),
            'PARENT_ID' => (int)$parent_id,
            'PRIORITY' => (int)$this->commandField($entity, 'priority', 'PRIORITY', 0),
            'WINDOW' => (string)$this->commandField($entity, 'window', 'WINDOW', ''),
            'AUTOSTART' => 0,
            'TYPE' => $type,
            'MIN_VALUE' => (float)$this->commandField($entity, 'min_value', 'MIN_VALUE', 0),
            'MAX_VALUE' => (float)$this->commandField($entity, 'max_value', 'MAX_VALUE', 0),
            'CUR_VALUE' => (string)$cur_value,
            'STEP_VALUE' => (float)$this->commandField($entity, 'step_value', 'STEP_VALUE', 0),
            'LINKED_OBJECT' => $linked_object,
            'LINKED_PROPERTY' => $linked_property,
            'ONCHANGE_OBJECT' => $onchange_object,
            'ONCHANGE_METHOD' => $onchange_method,
            'ICON' => (string)$this->commandField($entity, 'icon', 'ICON', ''),
            'DATA' => isset($entity['data']) ? $this->resolveText($entity['data']) : (isset($entity['DATA']) ? $this->resolveText($entity['DATA']) : ''),
            'SCRIPT_ID' => $script_id,
            'AUTO_UPDATE' => (int)$this->commandField($entity, 'auto_update', 'AUTO_UPDATE', 0),
            'CODE' => isset($entity['code']) ? $this->resolveText($entity['code']) : '',
            'EXT_ID' => (int)$this->commandField($entity, 'ext_id', 'EXT_ID', 0),
            'VISIBLE_DELAY' => (int)$this->commandField($entity, 'visible_delay', 'VISIBLE_DELAY', 0),
            'INLINE' => !empty($entity['inline']) ? 1 : 0,
            'SUB_PRELOAD' => !empty($entity['sub_preload']) ? 1 : 0,
            'SMART_REPEAT' => !empty($entity['smart_repeat']) ? 1 : 0,
            'READ_ONLY' => !empty($entity['read_only']) ? 1 : 0
        );
        $rec['ID'] = SQLInsert('commands', $rec);
        if (empty($rec['ID'])) {
            return false;
        }
        return array(
            'id' => (int)$rec['ID'],
            'key' => $key,
            'title' => $title,
            'hash' => $this->commandHash($rec)
        );
    }

    function propertyString($entity, $keys, $default = '')
    {
        foreach ($keys as $key) {
            if (isset($entity[$key])) {
                return (string)$this->resolveText($entity[$key]);
            }
        }
        return $default;
    }

    function removeCommand($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM commands WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            return 'removed';
        }
        if (!isset($entity['hash']) || $this->commandHash($rec) !== $entity['hash']) {
            return 'skipped';
        }
        $child = SQLSelectOne("SELECT ID FROM commands WHERE PARENT_ID=" . (int)$entity['id']);
        if (!empty($child['ID'])) {
            $this->uninstall_skip_reasons[$entity['title']][] = 'child commands exist';
            return 'skipped';
        }
        SQLExec("DELETE FROM commands WHERE ID=" . (int)$entity['id']);
        return 'removed';
    }

    function createClass($entity)
    {
        $title = $this->resolveText($entity['title']);
        $class_id = addClass($title, isset($entity['parent']) ? $entity['parent'] : '');
        $class_rec = SQLSelectOne("SELECT * FROM classes WHERE ID=" . (int)$class_id);
        if (empty($class_rec['ID']) || $class_rec['TITLE'] != $title) {
            return false;
        }
        if (isset($entity['description'])) {
            $class_rec['DESCRIPTION'] = $this->resolveText($entity['description']);
            SQLUpdate('classes', $class_rec);
        }
        if (isset($entity['template'])) {
            $class_rec['TEMPLATE'] = $this->resolveText($entity['template']);
            SQLUpdate('classes', $class_rec);
        }

        $record = array(
            'id' => (int)$class_id,
            'title' => $title,
            'properties' => array(),
            'methods' => array()
        );
        if (isset($entity['template'])) {
            $record['template_hash'] = md5(trim($class_rec['TEMPLATE']));
        }

        if (isset($entity['properties']) && is_array($entity['properties'])) {
            foreach ($entity['properties'] as $name => $options) {
                $options = is_array($options) ? $options : array();
                $keep_history = isset($options['keep_history']) ? (int)$options['keep_history'] : 0;
                $onchange = isset($options['onchange']) ? trim($options['onchange']) : '';
                $property_id = addClassProperty($title, $name, $keep_history);
                if (!$property_id) {
                    continue;
                }
                if ($onchange != '' || isset($options['description'])) {
                    $property_rec = SQLSelectOne("SELECT * FROM properties WHERE ID=" . (int)$property_id);
                    if (!empty($property_rec['ID'])) {
                        if ($onchange != '') {
                            $property_rec['ONCHANGE'] = $onchange;
                        }
                        if (isset($options['description'])) {
                            $property_rec['DESCRIPTION'] = $this->resolveText($options['description']);
                        }
                        SQLUpdate('properties', $property_rec);
                    }
                }
                // Array form keeps the onchange hook for safe uninstall; the
                // plain integer form of older packages is still supported.
                $record['properties'][$name] = array(
                    'id' => (int)$property_id,
                    'onchange' => $onchange
                );
            }
        }

        if (isset($entity['methods']) && is_array($entity['methods'])) {
            foreach ($entity['methods'] as $name => $raw_code) {
                $code = $this->resolveText($raw_code);
                $method_id = addClassMethod($title, $name, $code);
                if ($method_id) {
                    $record['methods'][$name] = array(
                        'id' => (int)$method_id,
                        'hash' => md5(trim($code))
                    );
                }
            }
        }

        $this->refreshClassTree();
        return $record;
    }

    function createObject($entity)
    {
        $title = $this->resolveText($entity['title']);
        $class_title = $this->resolveText($entity['class']);
        $class_rec = SQLSelectOne("SELECT * FROM classes WHERE TITLE='" . DBSafe($class_title) . "'");
        if (empty($class_rec['ID'])) {
            return false;
        }
        $object_id = addClassObject($class_title, $title);
        $object_rec = SQLSelectOne("SELECT * FROM objects WHERE ID=" . (int)$object_id);
        if (empty($object_rec['ID']) || $object_rec['TITLE'] != $title) {
            return false;
        }
        if (isset($entity['description'])) {
            $object_rec['DESCRIPTION'] = $this->resolveText($entity['description']);
            SQLUpdate('objects', $object_rec);
        }

        $record = array(
            'id' => (int)$object_id,
            'title' => $title,
            'class' => $class_title,
            'properties' => array(),
            'methods' => array()
        );

        // Object methods first: they override class methods and may be called
        // by a property onchange hook while the default values are set below.
        if (isset($entity['methods']) && is_array($entity['methods'])) {
            foreach ($entity['methods'] as $name => $raw_code) {
                $code = $this->resolveText($raw_code);
                $method = array(
                    'OBJECT_ID' => (int)$object_id,
                    'CLASS_ID' => 0,
                    'TITLE' => $name,
                    'CODE' => $code
                );
                $method['ID'] = SQLInsert('methods', $method);
                $record['methods'][$name] = array(
                    'id' => (int)$method['ID'],
                    'hash' => md5(trim($code))
                );
            }
        }

        if (isset($entity['properties']) && is_array($entity['properties'])) {
            foreach ($entity['properties'] as $name => $value) {
                setGlobal($title . '.' . $name, $this->resolveText($value));
            }
        }

        return $record;
    }

    function createScript($entity)
    {
        $title = $this->resolveText($entity['title']);
        $code = $this->resolveText($entity['code']);
        $script = array(
            'TITLE' => $title,
            'CODE' => $code,
            'DESCRIPTION' => isset($entity['description']) ? $this->resolveText($entity['description']) : '',
            'TYPE' => 0
        );
        $script['ID'] = SQLInsert('scripts', $script);
        return array(
            'id' => (int)$script['ID'],
            'title' => $title,
            'hash' => md5(trim($code))
        );
    }

    /**
     * Create a text file in cms/texts/<name>.txt. These files are managed by
     * the "Text files" module and can be read by scripts with LoadFile().
     *
     * Expected package format:
     *   'text_files' => array(
     *       array('name' => 'starter_kit_help', 'content' => '...')
     *   )
     */
    function createTextFile($entity)
    {
        $name = isset($entity['name']) ? trim($entity['name']) : '';
        if (!preg_match('/^[A-Za-z0-9_\-]+$/', $name)) {
            return false;
        }
        $content = isset($entity['content']) ? $this->resolveText($entity['content']) : '';
        $relative = 'cms/texts/' . $name . '.txt';
        if (!$this->writeManagedFile($relative, $content)) {
            return false;
        }
        return array(
            'name' => $name,
            'file' => $relative,
            'hash' => md5(trim($content))
        );
    }

    /**
     * Write a runtime file relative to ROOT, creating the directory if needed.
     * Refuses paths outside the allowed cms subdirectories.
     */
    function isManagedRelativePath($relative, $prefixes)
    {
        if (!is_string($relative) || $relative === '' || strpos($relative, "\0") !== false) {
            return false;
        }
        $relative = str_replace('\\', '/', $relative);
        $allowed = false;
        foreach ((array)$prefixes as $prefix) {
            if (strpos($relative, $prefix) === 0) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            return false;
        }
        foreach (explode('/', $relative) as $part) {
            if ($part === '..' || $part === '.') {
                return false;
            }
        }
        return true;
    }

    function writeManagedFile($relative, $content)
    {
        if (!defined('ROOT')) {
            return false;
        }
        if (!$this->isManagedRelativePath($relative, array('cms/texts/', 'cms/layouts/', 'cms/scenes/backgrounds/', 'cms/plans/'))) {
            return false;
        }
        $path = ROOT . $relative;
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $written = @file_put_contents($path, $content);
        if ($written === false) {
            return false;
        }
        @chmod($path, 0644);
        return true;
    }

    function deleteManagedFile($relative)
    {
        if (!defined('ROOT')) {
            return;
        }
        if (!$this->isManagedRelativePath($relative, array('cms/texts/', 'cms/layouts/', 'cms/scenes/backgrounds/', 'cms/plans/'))) {
            return;
        }
        $path = ROOT . $relative;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Create a scene with button elements. Each element runs an object method
     * on click (scenes module: ACTION_OBJECT + ACTION_METHOD).
     *
     * Expected package format:
     *   'scenes' => array(
     *       array(
     *           'title' => '...', 'priority' => 10,
     *           'elements' => array(
     *               array('title' => '...', 'type' => 'button',
     *                     'top' => 100, 'left' => 100, 'width' => 240, 'height' => 60,
     *                     'action_object' => 'StarterScenes', 'action_method' => 'goodMorning')
     *           )
     *       )
     *   )
     */
    function sceneHash($rec)
    {
        $fields = array(
            'TITLE', 'BACKGROUND', 'PRIORITY', 'HIDDEN', 'WALLPAPER', 'WALLPAPER_FIXED',
            'WALLPAPER_NOREPEAT', 'AUTO_SCALE', 'DEVICES_BACKGROUND', 'AUTO_REFRESH'
        );
        $data = array();
        foreach ($fields as $field) {
            $data[$field] = isset($rec[$field]) ? (string)$rec[$field] : '';
        }
        return md5(json_encode($data));
    }

    function sceneStateHash($rec)
    {
        $fields = array(
            'TITLE', 'IMAGE', 'HTML', 'IS_DYNAMIC', 'LINKED_OBJECT', 'LINKED_PROPERTY',
            'CONDITION', 'CONDITION_VALUE', 'CONDITION_ADVANCED', 'SCRIPT_ID',
            'ACTION_OBJECT', 'ACTION_METHOD', 'CODE'
        );
        $data = array();
        foreach ($fields as $field) {
            $data[$field] = isset($rec[$field]) ? (string)$rec[$field] : '';
        }
        return md5(json_encode($data));
    }

    function createScene($entity)
    {
        $title = $this->resolveText($entity['title']);
        $scene = array(
            'TITLE' => $title,
            'BACKGROUND' => isset($entity['background']) ? $this->resolveText($entity['background']) : '',
            'PRIORITY' => isset($entity['priority']) ? (int)$entity['priority'] : 0,
            'HIDDEN' => isset($entity['hidden']) ? (int)$entity['hidden'] : 0,
            'WALLPAPER' => isset($entity['wallpaper']) ? $this->resolveText($entity['wallpaper']) : '',
            'WALLPAPER_FIXED' => !empty($entity['wallpaper_fixed']) ? 1 : 0,
            'WALLPAPER_NOREPEAT' => !empty($entity['wallpaper_norepeat']) ? 1 : 0,
            'AUTO_SCALE' => isset($entity['auto_scale']) ? (int)$entity['auto_scale'] : 0,
            'SYSTEM' => isset($entity['system']) ? $entity['system'] : '',
            'DEVICES_BACKGROUND' => isset($entity['devices_background']) ? $entity['devices_background'] : '',
            'AUTO_REFRESH' => isset($entity['auto_refresh']) ? (int)$entity['auto_refresh'] : 0
        );
        $scene['ID'] = SQLInsert('scenes', $scene);
        if (empty($scene['ID'])) {
            return false;
        }

        $record = array(
            'id' => (int)$scene['ID'],
            'title' => $title,
            'scene_hash' => $this->sceneHash($scene),
            'elements' => array()
        );
        $elements = isset($entity['elements']) && is_array($entity['elements']) ? $entity['elements'] : array();
        $priority = 10;
        foreach ($elements as $element) {
            $element_title = isset($element['title']) ? $this->resolveText($element['title']) : '';
            $element_rec = array(
                'SCENE_ID' => (int)$scene['ID'],
                'TITLE' => $element_title,
                'TYPE' => $this->commandField($element, 'type', 'TYPE', 'button'),
                'TOP' => (int)$this->commandField($element, 'top', 'TOP', 100),
                'LEFT' => (int)$this->commandField($element, 'left', 'LEFT', 100),
                'WIDTH' => (int)$this->commandField($element, 'width', 'WIDTH', 200),
                'HEIGHT' => (int)$this->commandField($element, 'height', 'HEIGHT', 60),
                'CROSS_SCENE' => (int)$this->commandField($element, 'cross_scene', 'CROSS_SCENE', 0),
                'BACKGROUND' => !empty($element['background']) ? 1 : 0,
                'JAVASCRIPT' => isset($element['javascript']) ? $element['javascript'] : '',
                'CSS' => isset($element['css']) ? $element['css'] : '',
                'DX' => (int)$this->commandField($element, 'dx', 'DX', 0),
                'DY' => (int)$this->commandField($element, 'dy', 'DY', 0),
                'LINKED_ELEMENT_ID' => (int)$this->commandField($element, 'linked_element_id', 'LINKED_ELEMENT_ID', 0),
                'PRIORITY' => (int)$this->commandField($element, 'priority', 'PRIORITY', $priority),
                'CSS_STYLE' => $this->commandField($element, 'css_style', 'CSS_STYLE', 'default'),
                'POSITION_TYPE' => (int)$this->commandField($element, 'position_type', 'POSITION_TYPE', 0),
                'CONTAINER_ID' => (int)$this->commandField($element, 'container_id', 'CONTAINER_ID', 0),
                'S3D_SCENE' => (string)$this->commandField($element, 's3d_scene', 'S3D_SCENE', ''),
                'SMART_REPEAT' => !empty($element['smart_repeat']) ? 1 : 0,
                'SYSTEM' => (string)$this->commandField($element, 'system', 'SYSTEM', ''),
                'DEVICE_ID' => (int)$this->commandField($element, 'device_id', 'DEVICE_ID', 0),
                'LINKED_OBJECT' => (string)$this->propertyString($element, array('linked_object', 'LINKED_OBJECT'), ''),
                'LINKED_PROPERTY' => (string)$this->propertyString($element, array('linked_property', 'LINKED_PROPERTY'), ''),
                'LINKED_METHOD' => (string)$this->propertyString($element, array('linked_method', 'LINKED_METHOD'), ''),
                'WIZARD_DATA' => isset($element['wizard_data']) ? (is_array($element['wizard_data']) ? json_encode($element['wizard_data']) : $element['wizard_data']) : '',
                'EASY_CONFIG' => isset($element['easy_config']) ? (int)$element['easy_config'] : 0,
                'APPEAR_ANIMATION' => (int)$this->commandField($element, 'appear_animation', 'APPEAR_ANIMATION', 0),
                'CLASS_TEMPLATE' => (string)$this->commandField($element, 'class_template', 'CLASS_TEMPLATE', '')
            );
            $element_rec['ID'] = SQLInsert('elements', $element_rec);
            if (empty($element_rec['ID'])) {
                $this->deleteSceneRaw($scene['ID']);
                return false;
            }
            $priority += 10;

            $state_entities = array();
            if (isset($element['states']) && is_array($element['states']) && count($element['states'])) {
                $state_entities = $element['states'];
            } else {
                $state_entities[] = array(
                    'title' => isset($element['state_title']) ? $element['state_title'] : 'default',
                    'html' => isset($element['html']) ? $element['html'] : $element_title,
                    'action_object' => isset($element['action_object']) ? $element['action_object'] : '',
                    'action_method' => isset($element['action_method']) ? $element['action_method'] : ''
                );
            }

            $states_record = array();
            $first_state = null;
            foreach ($state_entities as $state_entity) {
                $state = array(
                    'ELEMENT_ID' => (int)$element_rec['ID'],
                    'TITLE' => isset($state_entity['title']) ? $this->resolveText($state_entity['title']) : 'default',
                    'IMAGE' => isset($state_entity['image']) ? $this->resolveText($state_entity['image']) : '',
                    'HTML' => isset($state_entity['html']) ? $this->resolveText($state_entity['html']) : '',
                    'IS_DYNAMIC' => isset($state_entity['is_dynamic']) ? (int)$state_entity['is_dynamic'] : 0,
                    'CURRENT_STATE' => 0,
                    'LINKED_OBJECT' => isset($state_entity['linked_object']) ? $this->resolveText($state_entity['linked_object']) : '',
                    'LINKED_PROPERTY' => isset($state_entity['linked_property']) ? $this->resolveText($state_entity['linked_property']) : '',
                    'CONDITION' => isset($state_entity['condition']) ? (int)$state_entity['condition'] : 0,
                    'CONDITION_VALUE' => isset($state_entity['condition_value']) ? $this->resolveText($state_entity['condition_value']) : '',
                    'CONDITION_ADVANCED' => isset($state_entity['condition_advanced']) ? $this->resolveText($state_entity['condition_advanced']) : '',
                    'SCRIPT_ID' => isset($state_entity['script_id']) ? (int)$state_entity['script_id'] : 0,
                    'SWITCH_SCENE' => isset($state_entity['switch_scene']) ? (int)$state_entity['switch_scene'] : 0,
                    'CURRENT_STATUS' => 0,
                    'ACTION_OBJECT' => isset($state_entity['action_object']) ? $this->resolveText($state_entity['action_object']) : '',
                    'ACTION_METHOD' => isset($state_entity['action_method']) ? $this->resolveText($state_entity['action_method']) : '',
                    'MENU_ITEM_ID' => isset($state_entity['menu_item_id']) ? (int)$state_entity['menu_item_id'] : 0,
                    'WINDOW_POSX' => isset($state_entity['window_posx']) ? (int)$state_entity['window_posx'] : 0,
                    'WINDOW_POSY' => isset($state_entity['window_posy']) ? (int)$state_entity['window_posy'] : 0,
                    'WINDOW_WIDTH' => isset($state_entity['window_width']) ? (int)$state_entity['window_width'] : 0,
                    'WINDOW_HEIGHT' => isset($state_entity['window_height']) ? (int)$state_entity['window_height'] : 0,
                    'HOMEPAGE_ID' => isset($state_entity['homepage_id']) ? (int)$state_entity['homepage_id'] : 0,
                    'EXT_URL' => isset($state_entity['ext_url']) ? $state_entity['ext_url'] : '',
                    'PRIORITY' => isset($state_entity['priority']) ? (int)$state_entity['priority'] : 0,
                    'CODE' => isset($state_entity['code']) ? $this->resolveText($state_entity['code']) : '',
                    'OPEN_SCENE_ID' => isset($state_entity['open_scene_id']) ? (int)$state_entity['open_scene_id'] : 0,
                    'S3D_OBJECT' => isset($state_entity['s3d_object']) ? $state_entity['s3d_object'] : '',
                    'S3D_CAMERA' => isset($state_entity['s3d_camera']) ? $state_entity['s3d_camera'] : ''
                );
                $state['ID'] = SQLInsert('elm_states', $state);
                if (empty($state['ID'])) {
                    $this->deleteSceneRaw($scene['ID']);
                    return false;
                }
                if (isset($state_entity['state_hash']) && $state_entity['state_hash'] !== '') {
                    $state['HASH'] = $state_entity['state_hash'];
                }
                $states_record[] = array(
                    'id' => (int)$state['ID'],
                    'title' => $state['TITLE'],
                    'html' => $state['HTML'],
                    'action_object' => $state['ACTION_OBJECT'],
                    'action_method' => $state['ACTION_METHOD'],
                    'hash' => $this->sceneStateHash($state)
                );
                if ($first_state === null) {
                    $first_state = $state;
                }
            }

            $element_meta = array(
                'id' => (int)$element_rec['ID'],
                'title' => $element_title,
                'states' => $states_record
            );
            if ($first_state !== null) {
                $element_meta['state_id'] = (int)$first_state['ID'];
                $element_meta['html'] = $first_state['HTML'];
                $element_meta['action_object'] = $first_state['ACTION_OBJECT'];
                $element_meta['action_method'] = $first_state['ACTION_METHOD'];
            }
            $record['elements'][] = $element_meta;
        }
        return $record;
    }

    /**
     * Create a frontend page (layouts table, TYPE=html) and its cached HTML
     * file in cms/layouts/<ID>.html. The layouts module includes that file.
     *
     * Expected package format:
     *   'layouts' => array(
     *       array(
     *           'title' => '...', 'type' => 'html', 'priority' => 50,
     *           'code' => '<div>... %Object.Property|10% ...</div>'
     *       )
     *   )
     */
    function createLayout($entity)
    {
        $title = $this->resolveText($entity['title']);
        $code = $this->resolveText($entity['code']);
        $type = isset($entity['type']) ? $entity['type'] : 'html';
        $layout = array(
            'TITLE' => $title,
            'TYPE' => $type,
            'PRIORITY' => isset($entity['priority']) ? (int)$entity['priority'] : 0,
            'HIDDEN' => isset($entity['hidden']) ? (int)$entity['hidden'] : 0,
            'CODE' => $code
        );
        $layout['ID'] = SQLInsert('layouts', $layout);
        if (!$layout['ID']) {
            return false;
        }

        $file = '';
        if ($type == 'html') {
            $file = 'cms/layouts/' . (int)$layout['ID'] . '.html';
            if (!$this->writeLayoutFile($file, $code)) {
                SQLExec("DELETE FROM layouts WHERE ID=" . (int)$layout['ID']);
                return false;
            }
        }

        return array(
            'id' => (int)$layout['ID'],
            'title' => $title,
            'file' => $file,
            'hash' => md5(trim($code))
        );
    }

    function writeLayoutFile($relative, $code)
    {
        if (!defined('ROOT')) {
            return false;
        }
        if (!$this->isManagedRelativePath($relative, array('cms/layouts/'))) {
            return false;
        }
        $path = ROOT . $relative;
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $written = @file_put_contents($path, $code);
        if ($written === false) {
            return false;
        }
        @chmod($path, 0644);
        return true;
    }

    function deleteLayoutFile($relative)
    {
        if (!defined('ROOT')) {
            return;
        }
        if (!$this->isManagedRelativePath($relative, array('cms/layouts/'))) {
            return;
        }
        $path = ROOT . $relative;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Removes entities created during a failed install attempt.
     */
    function rollbackRecord($record)
    {
        $fake = array('entities' => $record['entities']);
        foreach (array('commands', 'patterns', 'plans', 'layouts', 'scenes', 'text_files', 'scripts', 'objects', 'classes', 'devices', 'locations', 'assets') as $type) {
            if (!isset($fake['entities'][$type])) {
                continue;
            }
            $entities = $fake['entities'][$type];
            if ($type == 'classes') {
                // Classes are installed parent-first, so remove children first.
                $entities = array_reverse($entities, true);
            }
            if ($type == 'commands') {
                $entities = array_reverse($entities, true);
            }
            foreach ($entities as $entity) {
                if ($type == 'commands') {
                    SQLExec("DELETE FROM commands WHERE ID=" . (int)$entity['id']);
                } elseif ($type == 'patterns') {
                    SQLExec("DELETE FROM patterns WHERE ID=" . (int)$entity['id']);
                } elseif ($type == 'plans') {
                    $this->deletePlanRaw((int)$entity['id']);
                    $this->deleteManagedFile(isset($entity['image']) ? 'cms/plans/' . $entity['image'] : '');
                } elseif ($type == 'scripts') {
                    SQLExec("DELETE FROM scripts WHERE ID=" . (int)$entity['id']);
                } elseif ($type == 'text_files') {
                    $this->deleteManagedFile(isset($entity['file']) ? $entity['file'] : '');
                } elseif ($type == 'layouts') {
                    SQLExec("DELETE FROM layouts WHERE ID=" . (int)$entity['id']);
                    $this->deleteLayoutFile(isset($entity['file']) ? $entity['file'] : '');
                } elseif ($type == 'scenes') {
                    $this->deleteSceneRaw($entity['id']);
                } elseif ($type == 'objects') {
                    deleteObject((int)$entity['id']);
                } elseif ($type == 'classes') {
                    $this->deleteClassIfSafe($entity);
                } elseif ($type == 'devices') {
                    SQLExec("DELETE FROM elm_states WHERE ELEMENT_ID IN (SELECT ID FROM elements WHERE `SYSTEM`='sdevice" . (int)$entity['id'] . "')");
                    SQLExec("DELETE FROM elements WHERE `SYSTEM`='sdevice" . (int)$entity['id'] . "'");
                    SQLExec("DELETE FROM commands WHERE `SYSTEM`='sdevice" . (int)$entity['id'] . "'");
                    SQLExec("DELETE FROM devices WHERE ID=" . (int)$entity['id']);
                    if (!empty($entity['object_id'])) {
                        deleteObject((int)$entity['object_id']);
                    }
                } elseif ($type == 'locations') {
                    SQLExec("DELETE FROM locations WHERE ID=" . (int)$entity['id']);
                    if (!empty($entity['object_id'])) {
                        deleteObject((int)$entity['object_id']);
                    }
                } elseif ($type == 'assets') {
                    $this->deleteManagedFile(isset($entity['target']) ? $entity['target'] : '');
                }
            }
        }
        $this->refreshCommandsTree();
    }

    function uninstallPackage($package_id)
    {
        $result = array('ok' => false, 'messages' => array());
        if (!isset($this->config['installed'][$package_id])) {
            $result['ok'] = true;
            return $result;
        }
        $package = isset($this->packages[$package_id]) ? $this->packages[$package_id] : array('title_key' => '');
        $record = $this->config['installed'][$package_id];

        $required_by = array();
        foreach ($this->packages as $other_id => $other_package) {
            if ($other_id == $package_id || !isset($this->config['installed'][$other_id])) {
                continue;
            }
            if (isset($other_package['requires']) && in_array($package_id, $other_package['requires'], true)) {
                $required_by[] = $this->lang($other_package['title_key'], $other_id);
            }
        }
        if (count($required_by)) {
            $result['messages'][] = array(
                'CLASS' => 'danger',
                'TEXT' => $this->lang($package['title_key'], $package_id) . ': ' .
                    $this->lang('STARTER_KIT_REQUIRED_BY') . ' ' . implode(', ', $required_by) .
                    '. ' . $this->lang('STARTER_KIT_UNINSTALL_DEPENDENTS')
            );
            return $result;
        }

        $skipped = array();
        $context_entities = array();
        foreach ($record['entities'] as $entity_type => $entity_items) {
            if (!is_array($entity_items)) {
                continue;
            }
            foreach ($entity_items as $entity_key => $entity_item) {
                if (!$this->isUninstallEntityRenamed($entity_type, $entity_item)) {
                    $context_entities[$entity_type][$entity_key] = $entity_item;
                }
            }
        }
        $this->uninstall_context = array('entities' => $context_entities);
        $this->uninstall_skip_reasons = array();

        // Reverse order of dependencies.
        foreach (array('commands', 'patterns', 'plans', 'layouts', 'scenes', 'text_files', 'scripts', 'objects', 'classes', 'devices', 'locations', 'assets') as $type) {
            if (!isset($record['entities'][$type])) {
                continue;
            }
            $entities = $record['entities'][$type];
            if ($type == 'classes' || $type == 'commands') {
                $entities = array_reverse($entities, true);
            }
            foreach ($entities as $title => $entity) {
                $status = 'removed';
                if ($type == 'commands') {
                    $status = $this->removeCommand($entity);
                } elseif ($type == 'patterns') {
                    $status = $this->removePattern($entity);
                } elseif ($type == 'plans') {
                    $status = $this->removePlan($entity);
                } elseif ($type == 'scripts') {
                    $status = $this->removeScript($entity);
                } elseif ($type == 'text_files') {
                    $status = $this->removeTextFile($entity);
                } elseif ($type == 'layouts') {
                    $status = $this->removeLayout($entity);
                } elseif ($type == 'scenes') {
                    $status = $this->removeScene($entity);
                } elseif ($type == 'objects') {
                    $status = $this->removeObject($entity);
                } elseif ($type == 'classes') {
                    $status = $this->removeClass($entity);
                } elseif ($type == 'devices') {
                    $status = $this->removeDevice($entity);
                } elseif ($type == 'locations') {
                    $status = $this->removeLocation($entity);
                } elseif ($type == 'assets') {
                    $status = $this->removeAsset($entity);
                }
                if ($status == 'removed') {
                    unset($record['entities'][$type][$title]);
                } else {
                    // The kept entity becomes external: later removals must see its references.
                    unset($this->uninstall_context['entities'][$type][$title]);
                    $old_label = isset($entity['title']) ? $entity['title'] : (isset($entity['name']) ? $entity['name'] : $title);
                    $label = $this->getUninstallDisplayTitle($type, $entity, $old_label);
                    if (!empty($this->uninstall_skip_reasons[$old_label])) {
                        $label .= ' [' . implode(', ', $this->uninstall_skip_reasons[$old_label]) . ']';
                    }
                    $skipped[] = $label;
                }
            }
        }

        $empty = true;
        foreach (array('commands', 'patterns', 'plans', 'layouts', 'scenes', 'text_files', 'scripts', 'objects', 'classes', 'devices', 'locations', 'assets') as $type) {
            if (isset($record['entities'][$type]) && count($record['entities'][$type])) {
                $empty = false;
            }
        }
        if ($empty) {
            $this->refreshCommandsTree();
        }

        if ($empty) {
            unset($this->config['installed'][$package_id]);
            $result['ok'] = true;
            $result['messages'][] = array(
                'CLASS' => 'success',
                'TEXT' => $this->lang($package['title_key'], $package_id) . ': ' . $this->lang('STARTER_KIT_UNINSTALL_DONE')
            );
        } else {
            // Kept entities stay in the system as user entities; the package
            // itself is uninstalled so other packages are not blocked.
            unset($this->config['installed'][$package_id]);
            $result['ok'] = true;
            $result['messages'][] = array(
                'CLASS' => 'warning',
                'TEXT' => $this->lang($package['title_key'], $package_id) . ': ' .
                    $this->lang('STARTER_KIT_SKIPPED_MODIFIED') . ' (' . implode(', ', $skipped) . ')'
            );
        }
        return $result;
    }

    function getUninstallDisplayTitle($type, $entity, $fallback)
    {
        if (!is_array($entity)) {
            return $fallback;
        }
        if (in_array($type, array('classes', 'objects', 'scripts', 'scenes', 'layouts', 'plans', 'patterns', 'commands', 'locations', 'devices'), true)) {
            $rec = SQLSelectOne("SELECT TITLE FROM " . $type . " WHERE ID=" . (int)(isset($entity['id']) ? $entity['id'] : 0));
            if (!empty($rec['TITLE'])) {
                return $rec['TITLE'];
            }
        }
        if ($type == 'text_files' && !empty($entity['file'])) {
            return basename($entity['file']);
        }
        if ($type == 'assets' && !empty($entity['target'])) {
            return basename($entity['target']);
        }
        return $fallback;
    }

    function isUninstallEntityRenamed($type, $entity)
    {
        if (!is_array($entity)) {
            return false;
        }
        if ($type == 'classes' || $type == 'objects') {
            $table = $type == 'classes' ? 'classes' : 'objects';
            $rec = SQLSelectOne("SELECT TITLE FROM " . $table . " WHERE ID=" . (int)(isset($entity['id']) ? $entity['id'] : 0));
            return !empty($rec['TITLE']) && isset($entity['title']) && $rec['TITLE'] !== $entity['title'];
        }
        if ($type == 'scripts' || $type == 'scenes' || $type == 'layouts' || $type == 'plans' || $type == 'patterns' || $type == 'commands' || $type == 'locations') {
            $table = $type;
            $rec = SQLSelectOne("SELECT TITLE FROM " . $table . " WHERE ID=" . (int)(isset($entity['id']) ? $entity['id'] : 0));
            return !empty($rec['TITLE']) && isset($entity['title']) && $rec['TITLE'] !== $entity['title'];
        }
        if ($type == 'devices') {
            $rec = SQLSelectOne("SELECT ID, TITLE, LINKED_OBJECT, TYPE FROM devices WHERE ID=" . (int)(isset($entity['id']) ? $entity['id'] : 0));
            if (empty($rec['ID'])) {
                return false;
            }
            return (isset($entity['title']) && $rec['TITLE'] !== $entity['title']) ||
                (isset($entity['object']) && $rec['LINKED_OBJECT'] !== $entity['object']) ||
                (isset($entity['type']) && $rec['TYPE'] !== $entity['type']);
        }
        if ($type == 'text_files') {
            if (!defined('ROOT') || empty($entity['file']) || !isset($entity['hash'])) {
                return false;
            }
            $path = ROOT . $entity['file'];
            if (!is_file($path)) {
                return false;
            }
            $content = @file_get_contents($path);
            return $content !== false && md5(trim($content)) !== $entity['hash'];
        }
        return false;
    }

    function isUninstallEntityId($type, $id)
    {
        if (empty($this->uninstall_context['entities'][$type])) {
            return false;
        }
        foreach ($this->uninstall_context['entities'][$type] as $item) {
            if (isset($item['id']) && (int)$item['id'] === (int)$id) {
                return true;
            }
        }
        return false;
    }

    function isUninstallLayoutFile($relative)
    {
        if (empty($this->uninstall_context['entities']['layouts'])) {
            return false;
        }
        foreach ($this->uninstall_context['entities']['layouts'] as $item) {
            if (isset($item['file']) && $item['file'] === $relative) {
                return true;
            }
        }
        return false;
    }

    function isUninstallMethodOwner($method)
    {
        if (!empty($method['CLASS_ID']) && $this->isUninstallEntityId('classes', $method['CLASS_ID'])) {
            return true;
        }
        if (!empty($method['OBJECT_ID']) && $this->isUninstallEntityId('objects', $method['OBJECT_ID'])) {
            return true;
        }
        return false;
    }

    function codeReferencesObject($code, $title)
    {
        if (!is_string($code) || $code === '' || $title === '') {
            return false;
        }
        $quoted = preg_quote($title, '/');
        if (preg_match('/(?<![A-Za-z0-9_])' . $quoted . '\s*\./i', $code)) {
            return true;
        }
        if (preg_match('/(?:getObject|setGlobal|getGlobal|callMethod|callMethodSafe|sg|gg)\s*\(\s*[\'\"]' . $quoted . '[\'\"]/i', $code)) {
            return true;
        }
        return false;
    }

    function codeCallsScript($code, $title)
    {
        if (!is_string($code) || $code === '' || $title === '') {
            return false;
        }
        $quoted = preg_quote($title, '/');
        if (preg_match('/(?:runScript|runScriptSafe)\s*\(\s*[\'\"]' . $quoted . '[\'\"]/i', $code)) {
            return true;
        }
        if (preg_match('/AllScripts\s*\.\s*' . $quoted . '\b/i', $code)) {
            return true;
        }
        return false;
    }

    /**
     * Find references to an object or script outside the package being uninstalled.
     * Scanned sources: scenes, layouts (DB and cached files), scripts and methods.
     */
    function findExternalReferences($title, $kind, $entity_id = 0)
    {
        $refs = array();
        if ($title === '') {
            return $refs;
        }
        $safe = DBSafe($title);
        $entity_id = (int)$entity_id;

        if ($kind == 'object') {
            $scene_rows = SQLSelect("SELECT DISTINCT s.ID, s.TITLE FROM scenes s
                JOIN elements e ON e.SCENE_ID=s.ID
                JOIN elm_states st ON st.ELEMENT_ID=e.ID
                WHERE st.ACTION_OBJECT='" . $safe . "' OR st.LINKED_OBJECT='" . $safe . "'");
            if (is_array($scene_rows)) {
                foreach ($scene_rows as $row) {
                    if (!$this->isUninstallEntityId('scenes', $row['ID'])) {
                        $refs['scene ' . $row['TITLE']] = 'scene ' . $row['TITLE'];
                    }
                }
            }
            $scene_rows = SQLSelect("SELECT DISTINCT s.ID, s.TITLE FROM scenes s
                JOIN elements e ON e.SCENE_ID=s.ID WHERE e.LINKED_OBJECT='" . $safe . "'");
            if (is_array($scene_rows)) {
                foreach ($scene_rows as $row) {
                    if (!$this->isUninstallEntityId('scenes', $row['ID'])) {
                        $refs['scene ' . $row['TITLE']] = 'scene ' . $row['TITLE'];
                    }
                }
            }
        } elseif ($kind == 'script') {
            $scene_rows = SQLSelect("SELECT DISTINCT s.ID, s.TITLE FROM scenes s
                JOIN elements e ON e.SCENE_ID=s.ID
                JOIN elm_states st ON st.ELEMENT_ID=e.ID
                WHERE st.SCRIPT_ID=" . $entity_id);
            if (is_array($scene_rows)) {
                foreach ($scene_rows as $row) {
                    if (!$this->isUninstallEntityId('scenes', $row['ID'])) {
                        $refs['scene ' . $row['TITLE']] = 'scene ' . $row['TITLE'];
                    }
                }
            }
        }

        $layouts = SQLSelect("SELECT ID, TITLE, CODE FROM layouts");
        if (is_array($layouts)) {
            foreach ($layouts as $layout) {
                if ($this->isUninstallEntityId('layouts', $layout['ID'])) {
                    continue;
                }
                $hit = ($kind == 'object')
                    ? $this->codeReferencesObject($layout['CODE'], $title)
                    : $this->codeCallsScript($layout['CODE'], $title);
                if ($hit) {
                    $refs['layout ' . $layout['TITLE']] = 'layout ' . $layout['TITLE'];
                }
            }
        }
        if (defined('ROOT')) {
            $files = glob(ROOT . 'cms/layouts/*.html');
            if (is_array($files)) {
                foreach ($files as $file) {
                    $relative = 'cms/layouts/' . basename($file);
                    if ($this->isUninstallLayoutFile($relative)) {
                        continue;
                    }
                    $code = @file_get_contents($file);
                    if ($code === false) {
                        continue;
                    }
                    $hit = ($kind == 'object')
                        ? $this->codeReferencesObject($code, $title)
                        : $this->codeCallsScript($code, $title);
                    if ($hit) {
                        $refs['layout file ' . basename($file)] = 'layout file ' . basename($file);
                    }
                }
            }
        }

        $scripts = SQLSelect("SELECT ID, TITLE, CODE FROM scripts");
        if (is_array($scripts)) {
            foreach ($scripts as $script) {
                if ($this->isUninstallEntityId('scripts', $script['ID'])) {
                    continue;
                }
                $hit = ($kind == 'object')
                    ? $this->codeReferencesObject($script['CODE'], $title)
                    : $this->codeCallsScript($script['CODE'], $title);
                if ($hit) {
                    $refs['script ' . $script['TITLE']] = 'script ' . $script['TITLE'];
                }
            }
        }

        $methods = SQLSelect("SELECT ID, TITLE, CODE, CLASS_ID, OBJECT_ID FROM methods");
        if (is_array($methods)) {
            foreach ($methods as $method) {
                if ($this->isUninstallMethodOwner($method)) {
                    continue;
                }
                $hit = ($kind == 'object')
                    ? $this->codeReferencesObject($method['CODE'], $title)
                    : $this->codeCallsScript($method['CODE'], $title);
                if ($hit) {
                    $refs['method ' . $method['TITLE']] = 'method ' . $method['TITLE'];
                }
            }
        }

        $patterns = SQLSelect("SELECT ID, TITLE, SCRIPT, SCRIPT_EXIT FROM patterns");
        if (is_array($patterns)) {
            foreach ($patterns as $pattern) {
                if ($this->isUninstallEntityId('patterns', $pattern['ID'])) {
                    continue;
                }
                $hit = ($kind == 'object')
                    ? ($this->codeReferencesObject($pattern['SCRIPT'], $title) || $this->codeReferencesObject($pattern['SCRIPT_EXIT'], $title))
                    : ($this->codeCallsScript($pattern['SCRIPT'], $title) || $this->codeCallsScript($pattern['SCRIPT_EXIT'], $title));
                if ($hit) {
                    $refs['pattern ' . $pattern['TITLE']] = 'pattern ' . $pattern['TITLE'];
                }
            }
        }

        $commands = SQLSelect("SELECT ID, TITLE, LINKED_OBJECT, DATA, CODE FROM commands");
        if (is_array($commands)) {
            foreach ($commands as $command) {
                if ($this->isUninstallEntityId('commands', $command['ID'])) {
                    continue;
                }
                if ($kind == 'object') {
                    $hit = ($command['LINKED_OBJECT'] === $title) ||
                        $this->codeReferencesObject($command['DATA'], $title) ||
                        $this->codeReferencesObject($command['CODE'], $title);
                } else {
                    $hit = $this->codeCallsScript($command['DATA'], $title) || $this->codeCallsScript($command['CODE'], $title);
                }
                if ($hit) {
                    $refs['menu ' . $command['TITLE']] = 'menu ' . $command['TITLE'];
                }
            }
        }

        $plans = SQLSelect("SELECT * FROM plans");
        if (is_array($plans)) {
            foreach ($plans as $plan) {
                if ($this->isUninstallEntityId('plans', $plan['ID'])) {
                    continue;
                }
                $hit = false;
                $states = SQLSelect("SELECT TITLE, LINKED_OBJECT, ACTION_OBJECT FROM plan_states WHERE PLAN_ID=" . (int)$plan['ID']);
                if (is_array($states)) {
                    foreach ($states as $plan_state) {
                        if ($kind == 'object') {
                            if ($plan_state['LINKED_OBJECT'] === $title || $plan_state['ACTION_OBJECT'] === $title) {
                                $hit = true;
                                break;
                            }
                        }
                    }
                }
                if (!$hit && defined('ROOT') && !empty($plan['IMAGE'])) {
                    $plan_file = ROOT . 'cms/plans/' . $plan['IMAGE'];
                    if (is_file($plan_file)) {
                        $plan_code = @file_get_contents($plan_file);
                        $hit = ($kind == 'object')
                            ? $this->codeReferencesObject($plan_code, $title)
                            : $this->codeCallsScript($plan_code, $title);
                    }
                }
                if ($hit) {
                    $refs['plan ' . $plan['TITLE']] = 'plan ' . $plan['TITLE'];
                }
            }
        }

        return array_values($refs);
    }

    function removeScript($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM scripts WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            return 'removed';
        }
        if (!isset($entity['hash']) || $rec['TITLE'] != $entity['title'] ||
            md5(trim((string)$rec['CODE'])) != $entity['hash']) {
            return 'skipped';
        }
        $refs = $this->findExternalReferences($entity['title'], 'script', (int)$entity['id']);
        if (count($refs)) {
            $this->uninstall_skip_reasons[$entity['title']] = $refs;
            return 'skipped';
        }
        SQLExec("DELETE FROM scripts WHERE ID=" . (int)$entity['id']);
        return 'removed';
    }

    /**
     * Remove a managed text file only if its content is unchanged.
     */
    function removeTextFile($entity)
    {
        $relative = isset($entity['file']) ? $entity['file'] : '';
        if ($relative == '' || !defined('ROOT')) {
            return 'removed';
        }
        if (strpos($relative, 'cms/texts/') !== 0) {
            return 'skipped';
        }
        $path = ROOT . $relative;
        if (!is_file($path)) {
            return 'removed';
        }
        $content = @file_get_contents($path);
        if (!isset($entity['hash']) || $content === false || md5(trim($content)) != $entity['hash']) {
            return 'skipped'; // user edited the text file
        }
        @unlink($path);
        return 'removed';
    }

    /**
     * Remove a layout page only if the row title and CODE are unchanged and
     * the generated file (if any) still matches. The file is removed too.
     */
    function removeLayout($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM layouts WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            $this->deleteLayoutFile(isset($entity['file']) ? $entity['file'] : '');
            return 'removed';
        }
        if ($rec['TITLE'] != $entity['title']) {
            return 'skipped';
        }
        if (!isset($entity['hash']) || md5(trim((string)$rec['CODE'])) != $entity['hash']) {
            return 'skipped'; // user edited the page in the admin panel
        }
        if (!empty($entity['file']) && defined('ROOT')) {
            $path = ROOT . $entity['file'];
            if (is_file($path)) {
                $content = @file_get_contents($path);
                if ($content === false || md5(trim($content)) != $entity['hash']) {
                    return 'skipped'; // user edited the cached html file
                }
            }
        }
        SQLExec("DELETE FROM layouts WHERE ID=" . (int)$entity['id']);
        $this->deleteLayoutFile(isset($entity['file']) ? $entity['file'] : '');
        return 'removed';
    }

    /**
     * Remove a scene only if it still looks exactly as installed: same title,
     * same set of elements, same button labels and actions.
     */
    function removeScene($entity)
    {
        $scene = SQLSelectOne("SELECT * FROM scenes WHERE ID=" . (int)$entity['id']);
        if (empty($scene['ID'])) {
            return 'removed';
        }
        if ($scene['TITLE'] != $entity['title']) {
            return 'skipped';
        }
        if (isset($entity['scene_hash']) && $this->sceneHash($scene) !== $entity['scene_hash']) {
            return 'skipped';
        }
        $elements = SQLSelect("SELECT * FROM elements WHERE SCENE_ID=" . (int)$entity['id']);
        $stored = isset($entity['elements']) && is_array($entity['elements']) ? $entity['elements'] : array();
        if (count($elements) != count($stored)) {
            return 'skipped'; // user added or removed elements
        }
        $stored_by_id = array();
        foreach ($stored as $item) {
            $stored_by_id[(int)$item['id']] = $item;
        }
        foreach ($elements as $element) {
            $element_id = (int)$element['ID'];
            if (!isset($stored_by_id[$element_id])) {
                return 'skipped';
            }
            $expected = $stored_by_id[$element_id];
            $expected_title = isset($expected['title']) ? (string)$expected['title'] : '';
            if ((string)$element['TITLE'] !== $expected_title) {
                return 'skipped';
            }
            if (isset($expected['states']) && is_array($expected['states'])) {
                $states = SQLSelect("SELECT * FROM elm_states WHERE ELEMENT_ID=" . $element_id);
                if (!is_array($states) || count($states) != count($expected['states'])) {
                    return 'skipped';
                }
                $stored_states = array();
                foreach ($expected['states'] as $st) {
                    $stored_states[(int)$st['id']] = $st;
                }
                foreach ($states as $state) {
                    $sid = (int)$state['ID'];
                    if (!isset($stored_states[$sid]) || $this->sceneStateHash($state) !== $stored_states[$sid]['hash']) {
                        return 'skipped';
                    }
                }
            } else {
                $expected_html = isset($expected['html']) ? (string)$expected['html'] : '';
                $expected_object = isset($expected['action_object']) ? (string)$expected['action_object'] : '';
                $expected_method = isset($expected['action_method']) ? (string)$expected['action_method'] : '';
                if (!isset($expected['state_id'])) {
                    return 'skipped';
                }
                $state = SQLSelectOne("SELECT * FROM elm_states WHERE ID=" . (int)$expected['state_id']);
                if (empty($state['ID'])) {
                    return 'skipped';
                }
                if ((string)$state['HTML'] !== $expected_html) {
                    return 'skipped';
                }
                if ((string)$state['ACTION_OBJECT'] !== $expected_object) {
                    return 'skipped';
                }
                if ((string)$state['ACTION_METHOD'] !== $expected_method) {
                    return 'skipped';
                }
            }
        }
        $this->deleteSceneRaw($entity['id']);
        return 'removed';
    }

    /**
     * Delete a scene with all its elements and element states (no safety checks).
     */
    function deleteSceneRaw($scene_id)
    {
        $elements = SQLSelect("SELECT ID FROM elements WHERE SCENE_ID=" . (int)$scene_id);
        if (is_array($elements)) {
            foreach ($elements as $element) {
                SQLExec("DELETE FROM elm_states WHERE ELEMENT_ID=" . (int)$element['ID']);
            }
        }
        SQLExec("DELETE FROM elements WHERE SCENE_ID=" . (int)$scene_id);
        SQLExec("DELETE FROM scenes WHERE ID=" . (int)$scene_id);
    }

    function removeObject($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM objects WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            return 'removed';
        }
        if ($rec['TITLE'] != $entity['title']) {
            return 'skipped';
        }
        if (isset($entity['class'])) {
            $class_rec = SQLSelectOne("SELECT ID, TITLE FROM classes WHERE ID=" . (int)$rec['CLASS_ID']);
            if (empty($class_rec['ID']) || $class_rec['TITLE'] != $entity['class']) {
                return 'skipped'; // user changed the object class
            }
        }
        $properties = SQLSelect("SELECT ID, TITLE FROM properties WHERE OBJECT_ID=" . (int)$entity['id']);
        if (is_array($properties)) {
            foreach ($properties as $property) {
                if (!isset($entity['properties'][$property['TITLE']])) {
                    return 'skipped'; // user added an object-level property
                }
            }
        }
        $methods = SQLSelect("SELECT ID, TITLE, CODE FROM methods WHERE OBJECT_ID=" . (int)$entity['id']);
        if (is_array($methods)) {
            foreach ($methods as $method) {
                if (!isset($entity['methods'][$method['TITLE']])) {
                    return 'skipped'; // user added an object-level method
                }
                $meta = $entity['methods'][$method['TITLE']];
                $expected_hash = is_array($meta) && isset($meta['hash']) ? $meta['hash'] : '';
                if ($expected_hash === '' || md5(trim((string)$method['CODE'])) != $expected_hash) {
                    return 'skipped'; // user changed generated method code
                }
            }
        }
        $refs = $this->findExternalReferences($entity['title'], 'object', (int)$entity['id']);
        if (count($refs)) {
            $this->uninstall_skip_reasons[$entity['title']] = $refs;
            return 'skipped';
        }
        deleteObject((int)$entity['id']);
        return 'removed';
    }

    function removeClass($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM classes WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            return 'removed';
        }
        if ($rec['TITLE'] != $entity['title']) {
            return 'skipped';
        }
        if (isset($entity['template_hash']) && md5(trim((string)$rec['TEMPLATE'])) != $entity['template_hash']) {
            return 'skipped'; // user changed the class display template
        }
        $child = SQLSelectOne("SELECT ID FROM classes WHERE PARENT_ID=" . (int)$entity['id']);
        if (!empty($child['ID'])) {
            return 'skipped'; // subclasses exist
        }
        $object = SQLSelectOne("SELECT ID FROM objects WHERE CLASS_ID=" . (int)$entity['id']);
        if (!empty($object['ID'])) {
            return 'skipped'; // still used by objects
        }
        $properties = SQLSelect("SELECT ID, TITLE, ONCHANGE FROM properties WHERE CLASS_ID=" . (int)$entity['id'] . " AND OBJECT_ID=0");
        if (is_array($properties)) {
            foreach ($properties as $property) {
                if (!isset($entity['properties'][$property['TITLE']])) {
                    return 'skipped'; // user added a class property
                }
                $meta = $entity['properties'][$property['TITLE']];
                $expected_onchange = is_array($meta) && isset($meta['onchange']) ? (string)$meta['onchange'] : '';
                if ((string)$property['ONCHANGE'] !== $expected_onchange) {
                    return 'skipped'; // user changed the onchange hook
                }
            }
        }
        $methods = SQLSelect("SELECT ID, TITLE, CODE FROM methods WHERE CLASS_ID=" . (int)$entity['id'] . " AND OBJECT_ID=0");
        if (is_array($methods)) {
            foreach ($methods as $method) {
                if (!isset($entity['methods'][$method['TITLE']])) {
                    return 'skipped'; // user added a class method
                }
                $meta = $entity['methods'][$method['TITLE']];
                $expected_hash = is_array($meta) && isset($meta['hash']) ? $meta['hash'] : '';
                if ($expected_hash === '' || md5(trim((string)$method['CODE'])) != $expected_hash) {
                    return 'skipped'; // user changed generated code
                }
            }
        }
        $this->deleteClassIfSafe($entity);
        return 'removed';
    }

    function deleteClassIfSafe($entity)
    {
        $rec = SQLSelectOne("SELECT * FROM classes WHERE ID=" . (int)$entity['id']);
        if (empty($rec['ID'])) {
            return;
        }
        SQLExec("DELETE FROM properties WHERE CLASS_ID=" . (int)$entity['id'] . " AND OBJECT_ID=0");
        SQLExec("DELETE FROM methods WHERE CLASS_ID=" . (int)$entity['id'] . " AND OBJECT_ID=0");
        SQLExec("DELETE FROM classes WHERE ID=" . (int)$entity['id']);
        $this->refreshClassTree();
    }

    function refreshClassTree()
    {
        include_once(DIR_MODULES . 'classes/classes.class.php');
        $classes = new classes();
        $classes->updateTree_classes();
        clearCacheData();
    }

    function install($data = '')
    {
        parent::install();
        $this->getConfig();
        if (!is_array($this->config)) {
            $this->config = array();
        }
        if (!isset($this->config['installed']) || !is_array($this->config['installed'])) {
            $this->config['installed'] = array();
        }
        $this->saveConfig();
    }

    function uninstall()
    {
        // Registry only. Created demo entities are intentionally kept: removing
        // them requires an explicit "Uninstall selected" action on the module
        // page so that user edits are never lost by accident.
        parent::uninstall();
    }
}
