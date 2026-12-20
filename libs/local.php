<?php

declare(strict_types=1);

trait MieleAtHomeLocalLib
{
    public static $IS_UNAUTHORIZED = IS_EBASE + 10;
    public static $IS_SERVERERROR = IS_EBASE + 11;
    public static $IS_HTTPERROR = IS_EBASE + 12;
    public static $IS_INVALIDDATA = IS_EBASE + 13;
    public static $IS_NOLOGIN = IS_EBASE + 14;
    public static $IS_NODATA = IS_EBASE + 15;

    private function GetFormStatus()
    {
        $formStatus = $this->GetCommonFormStatus();

        $formStatus[] = ['code' => self::$IS_UNAUTHORIZED, 'icon' => 'error', 'caption' => 'Instance is inactive (unauthorized)'];
        $formStatus[] = ['code' => self::$IS_SERVERERROR, 'icon' => 'error', 'caption' => 'Instance is inactive (server error)'];
        $formStatus[] = ['code' => self::$IS_HTTPERROR, 'icon' => 'error', 'caption' => 'Instance is inactive (http error)'];
        $formStatus[] = ['code' => self::$IS_INVALIDDATA, 'icon' => 'error', 'caption' => 'Instance is inactive (invalid data)'];
        $formStatus[] = ['code' => self::$IS_NOLOGIN, 'icon' => 'error', 'caption' => 'Instance is inactive (not logged in)'];
        $formStatus[] = ['code' => self::$IS_NODATA, 'icon' => 'error', 'caption' => 'Instance is inactive (no data)'];

        return $formStatus;
    }

    public static $STATUS_INVALID = 0;
    public static $STATUS_VALID = 1;
    public static $STATUS_RETRYABLE = 2;

    private function CheckStatus()
    {
        switch ($this->GetStatus()) {
            case IS_ACTIVE:
                $class = self::$STATUS_VALID;
                break;
            case self::$IS_NODATA:
            case self::$IS_UNAUTHORIZED:
            case self::$IS_SERVERERROR:
            case self::$IS_HTTPERROR:
            case self::$IS_INVALIDDATA:
                $class = self::$STATUS_RETRYABLE;
                break;
            default:
                $class = self::$STATUS_INVALID;
                break;
        }

        return $class;
    }

    public static $CONNECTION_UNDEFINED = 0;
    public static $CONNECTION_OAUTH = 1;
    public static $CONNECTION_DEVELOPER = 2;            // Entwickler-Schlüssel mit Benutzer/Passwort (wie bis v2.15)
    public static $CONNECTION_DEVELOPER_BROWSER = 3;    // Entwickler-Schlüssel mit Anmeldung im Browser (v2.16 bis v3.0 unter Wert 2)

    public static $DEVICE_WASHING_MACHINE = 1;
    public static $DEVICE_TUMBLE_DRYER = 2;
    public static $DEVICE_DISHWASHER = 7;
    public static $DEVICE_DISHWASHER_SEMIPROF = 8;
    public static $DEVICE_OVEN = 12;
    public static $DEVICE_OVEN_MICROWAVE = 13;
    public static $DEVICE_HOB_HIGHLIGHT = 14;
    public static $DEVICE_STEAM_OVEN = 15;
    public static $DEVICE_MICROWAVE = 16;
    public static $DEVICE_COFFEE_SYSTEM = 17;
    public static $DEVICE_HOOD = 18;
    public static $DEVICE_FRIDGE = 19;
    public static $DEVICE_FREEZER = 20;
    public static $DEVICE_FRIDGE_FREEZER = 21;
    public static $DEVICE_VACUUM_CLEANER = 23;
    public static $DEVICE_WASHER_DRYER = 24;
    public static $DEVICE_DISH_WARMER = 25;
    public static $DEVICE_HOB_INDUCTION = 27;
    public static $DEVICE_HOB_GAS = 28;
    public static $DEVICE_STEAM_OVEN_COMBINATION = 31;
    public static $DEVICE_WINE_CABINET = 32;
    public static $DEVICE_WINE_CONDITIONING_UNIT = 33;
    public static $DEVICE_WINE_STORAGE_CONDITIONING_UNIT = 34;
    public static $DEVICE_DOUBLE_OVEN = 39;
    public static $DEVICE_DOUBLE_STEAM_OVEN = 40;
    public static $DEVICE_DOUBLE_STEAM_OVEN_COMBINATION = 41;
    public static $DEVICE_DOUBLE_MICROWAVE = 42;
    public static $DEVICE_DOUBLE_MICROWAVE_OVEN = 43;
    public static $DEVICE_STEAM_OVEN_MICROWAVE_COMBINATION = 45;
    public static $DEVICE_VACUUM_DRAWER = 48;
    public static $DEVICE_DIALOGOVEN = 67;
    public static $DEVICE_WINE_CABINET_FREEZER_COMBINATION = 68;

    public static $STATE_UNKNOWN = -1;
    public static $STATE_RESERVED = 0;
    public static $STATE_OFF = 1;
    public static $STATE_ON = 2;
    public static $STATE_PROGRAMMED = 3;
    public static $STATE_WAITING_TO_START = 4;
    public static $STATE_RUNNING = 5;
    public static $STATE_PAUSE = 6;
    public static $STATE_END_PROGRAMMED = 7;
    public static $STATE_FAILURE = 8;
    public static $STATE_PROGRAM_INTERRUPTED = 9;
    public static $STATE_IDLE = 10;
    public static $STATE_RINSE_HOLD = 11;
    public static $STATE_SERVICE = 12;
    public static $STATE_SUPERFREEZING = 13;
    public static $STATE_SUPERCOOLING = 14;
    public static $STATE_SUPERHEATING = 15;
    public static $STATE_SUPERCOOLING_SUPERFREEZING = 146;
    public static $STATE_CLEANING_PROGRAM = 147;

    public static $STATE_NOT_CONNECTED = 255;

    public static $ACTION_UNDEF = 0;
    public static $ACTION_START = 1;
    public static $ACTION_PAUSE = 2;
    public static $ACTION_STOP = 3;

    public static $LIGHT_UNDEF = 0;
    public static $LIGHT_ENABLE = 1;
    public static $LIGHT_DISABLE = 2;

    public static $POWER_UNDEF = 0;
    public static $POWER_ON = 1;
    public static $POWER_OFF = 2;

    public static $PROCESS_START = 1;
    public static $PROCESS_STOP = 2;
    public static $PROCESS_PAUSE = 3;
    public static $PROCESS_START_SUPERFREEZING = 4;
    public static $PROCESS_STOP_SUPERFREEZING = 5;
    public static $PROCESS_START_SUPERCOOLING = 6;
    public static $PROCESS_STOP_SUPERCOOLING = 7;

    public static $OPERATIONMODE_NORMAL = 0;
    public static $OPERATIONMODE_SABBATH = 1;
    public static $OPERATIONMODE_PARTY = 2;
    public static $OPERATIONMODE_HOLIDAY = 3;

    // Definition der eigenen (statischen) Variablenprofile; false, wenn unbekannt
    private function ModuleVarProfile(string $ident): false|array
    {
        switch ($ident) {
            case 'MieleAtHome.YesNo':
                $associations = [
                    ['Wert' => false, 'Name' => $this->Translate('No'), 'Farbe' => -1],
                    ['Wert' => true, 'Name' => $this->Translate('Yes'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_BOOLEAN,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.Duration':
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' min',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Hourglass',
                    'associations' => [],
                ];
                break;
            case 'MieleAtHome.Temperature':
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' °C',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => 'Temperature',
                    'associations' => [],
                ];
                break;
            case 'MieleAtHome.SpinningSpeed':
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' U/min',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => [],
                ];
                break;
            case 'MieleAtHome.BatteryLevel':
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' %',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => [],
                ];
                break;
            case 'MieleAtHome.WorkProgress':
                $associations = [
                    ['Wert' => 0, 'Name' => '-', 'Farbe' => -1],
                    ['Wert' => 1, 'Name' => '%d %%', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 100,
                    'stepSize'     => 1,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.Status':
                $associations = [
                    ['Wert' => self::$STATE_UNKNOWN, 'Name' => $this->Translate('Unknown'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_RESERVED, 'Name' => $this->Translate('Reserved'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_OFF, 'Name' => $this->Translate('Off'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_ON, 'Name' => $this->Translate('On'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_PROGRAMMED, 'Name' => $this->Translate('Programmed'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_WAITING_TO_START, 'Name' => $this->Translate('Waiting to start'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_RUNNING, 'Name' => $this->Translate('Running'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_PAUSE, 'Name' => $this->Translate('Pause'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_END_PROGRAMMED, 'Name' => $this->Translate('End programmed'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_FAILURE, 'Name' => $this->Translate('Failure'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_PROGRAM_INTERRUPTED, 'Name' => $this->Translate('Program interrupted'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_IDLE, 'Name' => $this->Translate('Idle'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_RINSE_HOLD, 'Name' => $this->Translate('Rinse hold'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_SERVICE, 'Name' => $this->Translate('Service'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_SUPERFREEZING, 'Name' => $this->Translate('Superfreezing'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_SUPERCOOLING, 'Name' => $this->Translate('Supercooling'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_SUPERHEATING, 'Name' => $this->Translate('Superheating'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_NOT_CONNECTED, 'Name' => $this->Translate('Not connected'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_SUPERCOOLING_SUPERFREEZING, 'Name' => $this->Translate('Superfreezing/cooling'), 'Farbe' => -1],
                    ['Wert' => self::$STATE_CLEANING_PROGRAM, 'Name' => $this->Translate('Cleaning program'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.Door':
                $associations = [
                    ['Wert' => false, 'Name' => $this->Translate('Closed'), 'Farbe' => -1],
                    ['Wert' => true, 'Name' => $this->Translate('Opened'), 'Farbe' => 0xEE0000],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_BOOLEAN,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => 'Door',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.Light':
                $associations = [
                    ['Wert' => self::$LIGHT_ENABLE, 'Name' => $this->Translate('On'), 'Farbe' => -1],
                    ['Wert' => self::$LIGHT_DISABLE, 'Name' => $this->Translate('Off'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => 'Light',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.PowerSupply':
                $associations = [
                    ['Wert' => self::$POWER_ON, 'Name' => $this->Translate('switch on'), 'Farbe' => -1],
                    ['Wert' => self::$POWER_OFF, 'Name' => $this->Translate('switch off'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => 'Power',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.Action':
                $associations = [
                    ['Wert' => self::$ACTION_START, 'Name' => $this->Translate('start'), 'Farbe' => -1],
                    ['Wert' => self::$ACTION_PAUSE, 'Name' => $this->Translate('pause'), 'Farbe' => -1],
                    ['Wert' => self::$ACTION_STOP, 'Name' => $this->Translate('stop'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.Superfreezing':
                $associations = [
                    ['Wert' => self::$ACTION_START, 'Name' => $this->Translate('start'), 'Farbe' => -1],
                    ['Wert' => self::$ACTION_STOP, 'Name' => $this->Translate('stop'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.Supercooling':
                $associations = [
                    ['Wert' => self::$ACTION_START, 'Name' => $this->Translate('start'), 'Farbe' => -1],
                    ['Wert' => self::$ACTION_STOP, 'Name' => $this->Translate('stop'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.OperationMode':
                $associations = [
                    ['Wert' => self::$OPERATIONMODE_NORMAL, 'Name' => $this->Translate('Normal operation mode'), 'Farbe' => -1],
                    ['Wert' => self::$OPERATIONMODE_SABBATH, 'Name' => $this->Translate('Sabbath mode'), 'Farbe' => -1],
                    ['Wert' => self::$OPERATIONMODE_PARTY, 'Name' => $this->Translate('Party mode'), 'Farbe' => -1],
                    ['Wert' => self::$OPERATIONMODE_HOLIDAY, 'Name' => $this->Translate('Holiday mode'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.PlateStep':
                $associations = [
                    ['Wert' => 0, 'Name' => $this->Translate('off'), 'Farbe' => -1],
                    ['Wert' => 1, 'Name' => '%d', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.Energy':
                $associations = [
                    ['Wert' => 0, 'Name' => '-', 'Farbe' => -1],
                    ['Wert' => 0.1, 'Name' => '%.1f kWh', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'MieleAtHome.Water':
                $associations = [
                    ['Wert' => 0, 'Name' => '-', 'Farbe' => -1],
                    ['Wert' => 1, 'Name' => '%.0f l', 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 1,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            default:
                $def = false;
                break;
        }
        return $def;
    }

    // Namen der eigenen (statischen) Variablenprofile
    private function ModuleVarProfileNames(): array
    {
        return [
            'MieleAtHome.YesNo',
            'MieleAtHome.Duration',
            'MieleAtHome.Temperature',
            'MieleAtHome.SpinningSpeed',
            'MieleAtHome.BatteryLevel',
            'MieleAtHome.WorkProgress',
            'MieleAtHome.Status',
            'MieleAtHome.Door',
            'MieleAtHome.Light',
            'MieleAtHome.PowerSupply',
            'MieleAtHome.Action',
            'MieleAtHome.Superfreezing',
            'MieleAtHome.Supercooling',
            'MieleAtHome.OperationMode',
            'MieleAtHome.PlateStep',
            'MieleAtHome.Energy',
            'MieleAtHome.Water',
        ];
    }

    private function InstallVarProfiles(bool $reInstall = false): void
    {
        if ($reInstall) {
            $this->SendDebug(__FUNCTION__, 'reInstall=' . $this->bool2str($reInstall), 0);
        }

        $idents = $this->ModuleVarProfileNames();
        foreach ($idents as $ident) {
            $def = $this->ModuleVarProfile($ident);
            $this->CreateVarProfile($ident, $def['varType'], $def['suffix'], $def['min'], $def['max'], $def['stepSize'], $def['digits'], $def['icon'], $def['associations'], $reInstall);
        }
    }

    // Namen der Variablenprofile je Instanz (nur Device)
    private function InstanceVarProfileNames(): array
    {
        return [
            $this->VarProf_Programs,
        ];
    }

    // Variablenprofile je Instanz (Auswahl der Programme); nur ohne Darstellungen
    private function InstallInstanceVarProfiles(): void
    {
        $this->CreateVarProfile($this->VarProf_Programs, VARIABLETYPE_INTEGER, '', 0, 0, 0, 0, '', [['Wert' => 0, 'Name' => '-']], false);
    }

    // Auswahl der Programme aus den gespeicherten Programmen des Geräts: [['Value' => …, 'Name' => …], …]
    private function ProgramAssociations()
    {
        $associations = [
            [
                'Value' => 0,
                'Name'  => '-'
            ],
        ];
        $programs = (array) @json_decode($this->ReadAttributeString('programs'), true);
        foreach ($programs as $program) {
            $programId = $program['programId'] ?? 0;
            if ($programId == 0) {
                continue;
            }
            $associations[] = [
                'Value' => $programId,
                'Name'  => $program['program'] ?? '',
            ];
        }
        return $associations;
    }

    // modulspezifische Darstellung; null = keine eigene Regel
    // Profile von Variablen, deren Aktion je nach Gerätezustand verfügbar ist (Wert 0 = undefiniert)
    private function UndefActionProfiles(): array
    {
        return [
            'MieleAtHome.Action',
            'MieleAtHome.Superfreezing',
            'MieleAtHome.Supercooling',
            'MieleAtHome.Light',
            'MieleAtHome.PowerSupply',
        ];
    }

    private function ModuleMaintainVariable(string $ident, string $profile, bool $withAction)
    {
        if ($profile == $this->VarProf_Programs) {
            // Auswahl je Instanz, Programme aus den Daten des Geräts (nicht aus dem Profil der Instanz)
            $def = [
                'varType'      => VARIABLETYPE_INTEGER,
                'associations' => [],
            ];
            foreach ($this->ProgramAssociations() as $a) {
                $def['associations'][] = ['Wert' => $a['Value'], 'Name' => $a['Name'], 'Farbe' => -1];
            }
        } elseif ($profile == 'MieleAtHome.Temperature' && $withAction) {
            // Solltemperatur (Kühl-/Gefrierschrank): Profil ohne Wertebereich, daher Werteingabe statt Schieberegler
            return [
                'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_INPUT,
                'SUFFIX'       => ' °C',
            ];
        } else {
            $def = $this->ModuleVarProfile($profile);
        }
        if ($def == false) {
            return null;
        }
        // 0 = undefiniert (Aktion gerade nicht möglich): ohne Aktion als '-' anzeigen statt der Zahl, mit Aktion keine Schaltfläche dafür
        if ($withAction == false && in_array($profile, $this->UndefActionProfiles())) {
            array_unshift($def['associations'], ['Wert' => 0, 'Name' => '-', 'Farbe' => -1]);
        }
        return $this->VarProfile2Presentation($def, $withAction);
    }
}
