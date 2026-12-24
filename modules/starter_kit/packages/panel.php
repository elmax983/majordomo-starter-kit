<?php
/**
 * Starter Kit package: frontend panel.
 */

return array(
    'id' => 'panel',
    'version' => 3,
    'requires' => array(
        'basic_entities',
        'modes',
        'scenes',
        'scripts',
        'hints',
    ),
    'title_key' => 'STARTER_KIT_PKG_PANEL_TITLE',
    'description_key' => 'STARTER_KIT_PKG_PANEL_DESC',
    'hints' => array(
        'shows' => 'STARTER_KIT_HINT_PANEL_SHOWS',
        'adapt' => 'STARTER_KIT_HINT_PANEL_ADAPT',
    ),
    'texts' => array(
        'PANEL_TITLE' => 'STARTER_KIT_TEXT_PANEL_TITLE',
        'PANEL_INTRO' => 'STARTER_KIT_TEXT_PANEL_INTRO',
        'PANEL_NOTE' => 'STARTER_KIT_TEXT_PANEL_NOTE',
        'CARD_ROOM' => 'STARTER_KIT_TEXT_CARD_ROOM',
        'CARD_LIGHT' => 'STARTER_KIT_TEXT_CARD_LIGHT',
        'CARD_CLIMATE' => 'STARTER_KIT_TEXT_CARD_CLIMATE',
        'CARD_SENSORS' => 'STARTER_KIT_TEXT_CARD_SENSORS',
        'CARD_SCENES' => 'STARTER_KIT_TEXT_CARD_SCENES',
        'CARD_MODES' => 'STARTER_KIT_TEXT_CARD_MODES',
        'CARD_SCRIPTS' => 'STARTER_KIT_TEXT_CARD_SCRIPTS',
        'CARD_HINTS' => 'STARTER_KIT_TEXT_CARD_HINTS',
        'LABEL_BRIGHTNESS' => 'STARTER_KIT_TEXT_LABEL_BRIGHTNESS',
        'LABEL_CURRENT' => 'STARTER_KIT_TEXT_LABEL_CURRENT',
        'LABEL_TARGET' => 'STARTER_KIT_TEXT_LABEL_TARGET',
        'LABEL_UPDATED' => 'STARTER_KIT_TEXT_LABEL_UPDATED',
        'LABEL_ACTIVE_SCENE' => 'STARTER_KIT_TEXT_LABEL_ACTIVE_SCENE',
        'LABEL_GREETING' => 'STARTER_KIT_TEXT_LABEL_GREETING',
        'LABEL_CONNECTION' => 'STARTER_KIT_TEXT_LABEL_CONNECTION',
        'LABEL_LAST_ACTION' => 'STARTER_KIT_TEXT_LABEL_LAST_ACTION',
        'LABEL_MODES' => 'STARTER_KIT_TEXT_LABEL_MODES',
        'LABEL_HINTS_UPDATED' => 'STARTER_KIT_TEXT_LABEL_HINTS_UPDATED',
        'OPEN_SCENES' => 'STARTER_KIT_TEXT_OPEN_SCENES',
        'LABEL_PEOPLE' => 'STARTER_KIT_TEXT_LABEL_PEOPLE',
        'LABEL_RELAY' => 'STARTER_KIT_TEXT_LABEL_RELAY',
        'LABEL_MOTION' => 'STARTER_KIT_TEXT_LABEL_MOTION',
        'LABEL_DOOR' => 'STARTER_KIT_TEXT_LABEL_DOOR',
        'LABEL_LEAK' => 'STARTER_KIT_TEXT_LABEL_LEAK',
        'LABEL_SMOKE' => 'STARTER_KIT_TEXT_LABEL_SMOKE',
        'LABEL_CO2' => 'STARTER_KIT_TEXT_LABEL_CO2',
        'LABEL_LIGHT' => 'STARTER_KIT_TEXT_LABEL_LIGHT',
        'LABEL_HEATING' => 'STARTER_KIT_TEXT_LABEL_HEATING',
    ),
    'layouts' => array(
        array(
            'title' => '{{PANEL_TITLE}}',
            'type' => 'html',
            'priority' => 1500,
            'hidden' => 0,
            'code' => '<div class="row" style="padding:0 15px 20px 15px;">
    <div class="col-md-12">
        <h2 style="margin-top:0;">{{PANEL_TITLE}}</h2>
        <p class="text-muted">{{PANEL_INTRO}}</p>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading"><b>{{CARD_ROOM}}</b></div>
            <div class="panel-body">
                <div style="font-size:20px;line-height:26px;">%StarterLivingRoom.Title%</div>
                <div>{{LABEL_CURRENT}}: <b>%StarterLivingRoom.Temperature% &deg;C</b> / <b>%StarterLivingRoom.Humidity% %</b></div>
                <div>{{LABEL_PEOPLE}}: <b>%StarterLivingRoom.SomebodyHere%</b></div>
                <div class="small text-muted">{{LABEL_UPDATED}}: %StarterLivingRoom.LatestActivityTime%</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading"><b>{{CARD_LIGHT}}</b></div>
            <div class="panel-body">
                <div style="font-size:20px;line-height:26px;">%StarterLamp.status|"0=off;1=on"% / %StarterLamp.level% %</div>
                <div>{{LABEL_BRIGHTNESS}}: %StarterLamp.level% %</div>
                <div>{{LABEL_RELAY}}: %StarterRelay.status|"0=off;1=on"%</div>
                <div class="small text-muted">{{LABEL_UPDATED}}: %StarterLamp.lastChanged%</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading"><b>{{CARD_CLIMATE}}</b></div>
            <div class="panel-body">
                <div style="font-size:20px;line-height:26px;">%StarterTempSensor.value% &deg;C</div>
                <div>{{LABEL_TARGET}}: <b>%StarterThermostat.currentTargetValue% &deg;C</b></div>
                <div>{{LABEL_HEATING}}: %StarterThermostat.relay_status%</div>
                <div class="small text-muted">{{LABEL_UPDATED}}: %StarterThermostat.updated%</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading"><b>{{CARD_SENSORS}}</b></div>
            <div class="panel-body">
                <div>{{LABEL_MOTION}}: <b>%StarterMotion.status%</b> &middot; {{LABEL_DOOR}}: <b>%StarterDoorSensor.status%</b></div>
                <div>{{LABEL_LEAK}}: <b>%StarterLeakSensor.status%</b> &middot; {{LABEL_SMOKE}}: <b>%StarterSmokeSensor.status%</b></div>
                <div>{{LABEL_CO2}}: <b>%StarterCO2Sensor.value% ppm</b> &middot; {{LABEL_LIGHT}}: <b>%StarterLightSensor.value% lx</b></div>
                <div class="small text-muted">{{LABEL_UPDATED}}: %StarterMotion.updated%</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading"><b>{{CARD_SCENES}}</b></div>
            <div class="panel-body">
                <div>{{LABEL_ACTIVE_SCENE}}: <b>%StarterScenes.activeScene%</b></div>
                <div class="small text-muted">{{LABEL_UPDATED}}: %StarterScenes.lastActivated%</div>
                <p style="margin-top:12px;">
                    <a class="btn btn-default btn-sm" href="<#ROOTHTML#>popup/scenes.html" target="_blank">{{OPEN_SCENES}}</a>
                </p>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading"><b>{{CARD_MODES}}</b></div>
            <div class="panel-body">
                <div style="font-size:20px;line-height:26px;">%StarterModes.summary%</div>
                <div class="small text-muted">{{LABEL_MODES}}: %StarterModes.debug% / %StarterModes.guest% / %StarterModes.vacation%</div>
                <div class="small text-muted">{{LABEL_UPDATED}}: %StarterModes.updated%</div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading"><b>{{CARD_SCRIPTS}}</b></div>
            <div class="panel-body">
                <div>{{LABEL_GREETING}}: <b>%StarterScripts.greeting%</b></div>
                <div>{{LABEL_CONNECTION}}: <b>%StarterScripts.connectionStatus%</b> (%StarterScripts.connectionDetails%)</div>
                <div class="small text-muted">{{LABEL_LAST_ACTION}}: %StarterScripts.lastAction%</div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading"><b>{{CARD_HINTS}}</b></div>
            <div class="panel-body">
                <div style="white-space:pre-line;max-height:220px;overflow:auto;font-size:13px;">%StarterHints.text|60%</div>
                <div class="small text-muted">{{LABEL_HINTS_UPDATED}}: %StarterHints.updated%</div>
            </div>
        </div>
    </div>

    <div class="col-md-12">
        <p class="small text-muted">{{PANEL_NOTE}}</p>
    </div>
</div>',
        ),
    ),
);
