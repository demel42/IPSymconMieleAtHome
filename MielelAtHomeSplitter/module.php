<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';
require_once __DIR__ . '/../libs/images.php';

class MieleAtHomeSplitter extends IPSModuleStrict
{
    use MieleAtHome\StubsCommonLib;
    use MieleAtHomeLocalLib;
    use MieleAtHomeImagesLib;

    private $oauthIdentifer = 'miele_at_home';

    // Developer-Zugang mit Anmeldung im Browser: OAuth2-Provider von Miele (Authorization Code Grant)
    private static $developer_auth_url = 'https://auth.domestic.miele-iot.com/partner/realms/mcs/protocol/openid-connect/auth';
    private static $developer_token_url = 'https://auth.domestic.miele-iot.com/partner/realms/mcs/protocol/openid-connect/token';
    private static $developer_scopes = ['openid', 'mcs_thirdparty_read', 'mcs_thirdparty_write'];
    private static $developer_provider = 'mcs-partner';

    // Developer-Zugang mit Benutzer/Passwort (Password-Grant, wie bis v2.15; zeitweise von Miele gesperrt, seit 12/2026 wieder möglich)
    private static $developer_password_token_url = 'https://api.mcs3.miele.com/thirdparty/token';
    private static $developer_password_provider = 'mcs-thirdparty';

    private $SemaphoreID;

    private function GetSemaphoreTM()
    {
        $curl_exec_timeout = $this->ReadPropertyInteger('curl_exec_timeout');
        $curl_exec_attempts = $this->ReadPropertyInteger('curl_exec_attempts');
        $curl_exec_delay = $this->ReadPropertyFloat('curl_exec_delay');
        $semaphoreTM = ((($curl_exec_timeout + ceil($curl_exec_delay)) * $curl_exec_attempts) + 1) * 1000;

        //$this->SendDebug(__FUNCTION__, 'semaphoreTM='.$semaphoreTM, 0);
        return $semaphoreTM;
    }

    public function __construct(int $InstanceID)
    {
        parent::__construct($InstanceID);

        $this->CommonConstruct(__DIR__);
        $this->SemaphoreID = __CLASS__ . '_' . $InstanceID;
    }

    public function __destruct()
    {
        $this->CommonDestruct();
    }

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean('module_disable', false);

        $this->RegisterPropertyString('client_id', '');
        $this->RegisterPropertyString('client_secret', '');

        $this->RegisterPropertyString('userid', '');
        $this->RegisterPropertyString('password', '');
        $this->RegisterPropertyString('vg_selector', '');

        $this->RegisterPropertyString('language', '');

        $this->RegisterPropertyInteger('OAuth_Type', self::$CONNECTION_UNDEFINED);

        $this->RegisterPropertyString('hook', '/hook/MieleAtHomeSplitter');

        $this->RegisterPropertyBoolean('use_event_api', true);

        $this->RegisterPropertyInteger('curl_exec_timeout', 15);
        $this->RegisterPropertyInteger('curl_exec_attempts', 3);
        $this->RegisterPropertyFloat('curl_exec_delay', 1);

        $this->RegisterPropertyBoolean('collectApiCallStats', true);

        $this->RegisterAttributeString('ApiRefreshToken', json_encode([]));
        $this->RegisterAttributeString('ApiAccessToken', json_encode([]));
        $this->RegisterAttributeInteger('ConnectionType', self::$CONNECTION_UNDEFINED);

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));

        $this->RegisterAttributeString('RegisteredHook', '');

        $this->RegisterTimer('RenewTimer', 0, 'IPS_RequestAction(' . $this->InstanceID . ', "RenewToken", "");');
        $this->RegisterTimer('ParentCheck', 0, 'IPS_RequestAction(' . $this->InstanceID . ', "ParentCheck", "");');

        $this->RegisterMessage(0, IPS_KERNELMESSAGE);
    }

    // v3.1: der Verbindungstyp 2 ist wieder Benutzer/Passwort (wie bis v2.15); Instanzen, die mit v2.16 bis v3.0 im Browser
    //   angemeldet wurden (Refresh-Token vom Partner-Provider), wechseln auf den Verbindungstyp 3 (Anmeldung im Browser)
    public function Migrate(string $JSONData): string
    {
        $data = $this->MigrateDecode($JSONData);
        if ($data == false) {
            return $JSONData;
        }
        if ((int) ($data['configuration']['OAuth_Type'] ?? 0) == self::$CONNECTION_DEVELOPER) {
            $jtoken = @json_decode((string) ($data['attributes']['ApiRefreshToken'] ?? ''), true);
            if (is_array($jtoken) && ($jtoken['provider'] ?? '') == self::$developer_provider && ($jtoken['refresh_token'] ?? '') != '') {
                $data['configuration']['OAuth_Type'] = self::$CONNECTION_DEVELOPER_BROWSER;
                $data['attributes']['ConnectionType'] = self::$CONNECTION_DEVELOPER_BROWSER;
                $this->SendDebug(__FUNCTION__, 'connection type 2 with login in browser => 3', 0);
                return $this->MigrateEncode($data);
            }
        }
        return $JSONData;
    }

    // der SSE-Client wird nur bei Nutzung der Event-API benötigt; je Splitter ein eigener (Token im Header)
    public function GetCompatibleParents(): string
    {
        if ($this->ReadPropertyBoolean('use_event_api')) {
            return '{"type": "require", "moduleIDs": ["{2FADB4B7-FDAB-3C64-3E2C-068A4809849A}"]}';
        }
        return '{}';
    }

    private function IsEventApiParentMissing(): bool
    {
        if ($this->ReadPropertyBoolean('use_event_api') == false) {
            return false;
        }
        $cID = $this->GetConnectionID();
        return IPS_InstanceExists($cID) == false || IPS_GetInstance($cID)['ModuleInfo']['ModuleID'] != '{2FADB4B7-FDAB-3C64-3E2C-068A4809849A}';
    }

    public function Destroy(): void
    {
        if (IPS_InstanceExists($this->InstanceID) == false) {
            $this->CommonCleanupHook();
            $this->CommonCleanupOAuth();
        }
        parent::Destroy();
    }

    public function MessageSink(int $timestamp, int $senderID, int $message, array $data): void
    {
        parent::MessageSink($timestamp, $senderID, $message, $data);

        if ($message == IPS_KERNELMESSAGE && $data[0] == KR_READY) {
            $module_disable = $this->ReadPropertyBoolean('module_disable');
            $invalid_states = [self::$IS_INVALIDPREREQUISITES, self::$IS_UPDATEUNCOMPLETED, self::$IS_INVALIDCONFIG];
            if ($module_disable == false && in_array($this->GetStatus(), $invalid_states) == false) {
                $oauth_type = $this->ReadPropertyInteger('OAuth_Type');
                if ($oauth_type == self::$CONNECTION_OAUTH) {
                    $this->CommonRegisterOAuth($this->oauthIdentifer);
                }
                $this->MaintainHook($oauth_type == self::$CONNECTION_DEVELOPER_BROWSER);
                $this->SetRefreshTimer();
                if ($oauth_type == self::$CONNECTION_DEVELOPER && $this->GetAccessTokenExpiration() < time()) {
                    $this->MaintainTimer('RenewTimer', 1000);
                }
            }
        }

        // $data[0] = neuer Status, $data[1] = alter Status
        $use_event_api = $this->ReadPropertyBoolean('use_event_api');
        if ($use_event_api) {
            if (IPS_GetKernelRunlevel() == KR_READY && $message == IM_CHANGESTATUS && $senderID == $this->GetConnectionID()) {
                $this->SendDebug(__FUNCTION__, 'timestamp=' . $timestamp . ', senderID=' . $senderID . ', message=' . $message . ', data=' . print_r($data, true), 0);
                if ($data[0] == $data[1]) {
                    // kein echter Wechsel (z. B. nach IPS_ApplyChanges() des IO)
                    return;
                }
                // jeder Statuswechsel des IO wird protokolliert, auch ohne Reaktion des Splitters
                $log = 'IO status ' . $data[1] . ' => ' . $data[0];
                $module_disable = $this->ReadPropertyBoolean('module_disable');
                if ($module_disable) {
                    $log .= ' (instance disabled)';
                } elseif ($data[0] >= IS_EBASE) {
                    // Fehler im SSE-IO (meist abgelaufener/abgewiesener Token): Prüfung anstoßen, sofern nicht schon aktiv
                    if ($this->GetBuffer('ParentErrorCount') == '') {
                        $log .= ' (error), check in 5s';
                        $this->SetBuffer('ParentErrorCount', '0');
                        $this->MaintainTimer('ParentCheck', 5 * 1000);
                    } else {
                        $log .= ' (error), check already pending';
                    }
                } elseif ($data[0] == IS_ACTIVE) {
                    $log .= ' (active)';
                    $this->SetBuffer('ParentErrorCount', '');
                    $this->MaintainTimer('ParentCheck', 0);
                } elseif ($data[0] == IS_INACTIVE) {
                    $log .= ' (inactive)';
                }
                $this->AddModuleActivity($log);
            }
        }
    }

    // Reaktion auf einen Fehler des SSE-IO
    // - Token abgelaufen bzw. läuft bald ab: sofort erneuern (setzt den IO mit dem neuen Token neu auf)
    // - Token noch gültig: dem IO zunächst 5 Minuten für den eigenen Reconnect lassen
    // - IO weiterhin im Fehler: Token erneuern und IO neu aufsetzen, dann mit wachsendem Abstand (bis 60 Minuten) wiederholen
    private function ParentCheck(): void
    {
        $this->MaintainTimer('ParentCheck', 0);

        $cID = $this->GetConnectionID();
        $io_status = IPS_InstanceExists($cID) ? IPS_GetInstance($cID)['InstanceStatus'] : 0;
        if ($io_status < IS_EBASE) {
            $this->SendDebug(__FUNCTION__, 'IO status ' . $io_status . ' => nothing to do', 0);
            $this->AddModuleActivity('IO status ' . $io_status . ', no action');
            $this->SetBuffer('ParentErrorCount', '');
            return;
        }

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        $use_event_api = $this->ReadPropertyBoolean('use_event_api');
        if ($module_disable || $use_event_api == false || $this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, 'instance disabled/invalid => skip', 0);
            $this->SetBuffer('ParentErrorCount', '');
            return;
        }

        $count = (int) $this->GetBuffer('ParentErrorCount');
        $remaining = $this->GetAccessTokenExpiration() - time();
        $this->SendDebug(__FUNCTION__, 'IO status ' . $io_status . ', count=' . $count . ', access_token remaining ' . $remaining . 's', 0);

        if ($remaining < 15 * 60) {
            $this->AddModuleActivity('IO error ' . $io_status . ', access_token expired/expiring => renew');
        } elseif ($count == 0) {
            $this->AddModuleActivity('IO error ' . $io_status . ', access_token valid => wait 5m for reconnect of IO');
            $this->SetBuffer('ParentErrorCount', '1');
            $this->MaintainTimer('ParentCheck', 5 * 60 * 1000);
            return;
        } else {
            $this->AddModuleActivity('IO still in error ' . $io_status . ' => renew access_token, restart IO');
        }

        // ein neuer Token setzt den IO über UpdateConfigurationForParent() ohnehin neu auf,
        // ist der Token unverändert, wird der IO ausdrücklich neu gestartet
        $old_token = $this->GetAccessToken();
        $this->RenewToken();
        if ($this->GetAccessToken() == $old_token) {
            $this->RestartParent();
        }

        $count++;
        $min = min(5 * (2 ** ($count - 1)), 60);
        $this->SetBuffer('ParentErrorCount', (string) $count);
        $this->MaintainTimer('ParentCheck', $min * 60 * 1000);
    }

    // IO kurz inaktiv und wieder aktiv setzen, damit er sich mit der aktuellen Konfiguration neu verbindet
    private function RestartParent(): void
    {
        $cID = $this->GetConnectionID();
        if (IPS_InstanceExists($cID) == false) {
            return;
        }
        if (IPS_GetInstance($cID)['InstanceStatus'] >= IS_EBASE && IPS_GetProperty($cID, 'Active') == true) {
            $this->SendDebug(__FUNCTION__, 'set parent inactive', 0);
            $this->AddModuleActivity('restart IO');
            IPS_SetProperty($cID, 'Active', false);
            IPS_ApplyChanges($cID);
            $this->UpdateConfigurationForParent();
        }
    }

    public function GetConfigurationForParent(): string
    {
        $headers = [
            [
                'Name'  => 'Accept',
                'Value' => 'text/event-stream',
            ],
            [
                'Name'  => 'Accept-Language',
                'Value' => $this->ReadPropertyString('language') != '' ? $this->ReadPropertyString('language') : 'de',
            ],
        ];
        $access_token = $this->GetAccessToken();
        if ($access_token != '') {
            $headers[] = [
                'Name'  => 'Authorization',
                'Value' => 'Bearer ' . $access_token,
            ];
        }

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        $use_event_api = $this->ReadPropertyBoolean('use_event_api');
        $active = $module_disable != true && $use_event_api && $access_token != '';

        $j = [
            'Active'     => $active,
            'Headers'    => json_encode($headers, JSON_UNESCAPED_SLASHES),
            'URL'        => 'https://api.mcs3.miele.com/v1/devices/all/events',
            'VerifyHost' => true,
            'VerifyPeer' => true,
        ];
        $d = json_encode($j, JSON_UNESCAPED_SLASHES);
        $this->SendDebug(__FUNCTION__, $this->MaskSecrets($d, [$access_token]), 0);
        return $d;
    }

    // bei jeder Änderung des access_token muss dieser im SSE-Client als Header gesetzt werden
    // Rücksprache mit NT per Mail am 07.11.2023
    private function UpdateConfigurationForParent(): void
    {
        $cID = $this->GetConnectionID();
        if (IPS_InstanceExists($cID) == false) {
            $this->SendDebug(__FUNCTION__, 'no parent', 0);
            return;
        }

        $old_cfg = IPS_GetConfiguration($cID);
        $new_cfg = $this->GetConfigurationForParent();
        if ($old_cfg != $new_cfg) {
            $this->SendDebug(__FUNCTION__, 'configuration of ' . $cID . '(' . IPS_GetName($cID) . ') changed', 0);
            IPS_SetConfiguration($cID, $new_cfg);
            IPS_ApplyChanges($cID);
        } else {
            $this->SendDebug(__FUNCTION__, 'configuration of ' . $cID . '(' . IPS_GetName($cID) . ') is unchanged', 0);
        }
    }

    private function CheckModuleConfiguration(): array
    {
        $r = [];

        $language = $this->ReadPropertyString('language');
        if ($language == '') {
            $this->SendDebug(__FUNCTION__, '"language" is needed', 0);
            $r[] = $this->Translate('Language must be specified');
        }

        $oauth_type = $this->ReadPropertyInteger('OAuth_Type');
        if ($oauth_type == self::$CONNECTION_UNDEFINED) {
            $this->SendDebug(__FUNCTION__, '"OAuth_Type" is needed', 0);
            $r[] = $this->Translate('Connection type must be selected');
        }
        if ($oauth_type == self::$CONNECTION_DEVELOPER) {
            $userid = $this->ReadPropertyString('userid');
            if ($userid == '') {
                $this->SendDebug(__FUNCTION__, '"userid" is needed', 0);
                $r[] = $this->Translate('Username must be specified');
            }
            $password = $this->ReadPropertyString('password');
            if ($password == '') {
                $this->SendDebug(__FUNCTION__, '"password" is needed', 0);
                $r[] = $this->Translate('Password must be specified');
            }
            $vg_selector = $this->ReadPropertyString('vg_selector');
            if ($vg_selector == '') {
                $this->SendDebug(__FUNCTION__, '"vg_selector" is needed', 0);
                $r[] = $this->Translate('VG-Selector must be specified');
            }
        }
        if ($oauth_type == self::$CONNECTION_DEVELOPER_BROWSER) {
            $hook = $this->ReadPropertyString('hook');
            if (preg_match('|^/hook/[A-Za-z0-9_.-]+$|', $hook) !== 1) {
                $this->SendDebug(__FUNCTION__, '"hook" is invalid', 0);
                $r[] = $this->Translate('Webhook must be specified as /hook/<name>');
            } elseif ($this->HookIsUsed($hook)) {
                $this->SendDebug(__FUNCTION__, '"hook" is already used', 0);
                $r[] = $this->Translate('Webhook is already in use');
            }
        }
        if ($oauth_type == self::$CONNECTION_DEVELOPER_BROWSER || $oauth_type == self::$CONNECTION_DEVELOPER) {
            $client_id = $this->ReadPropertyString('client_id');
            if ($client_id == '') {
                $this->SendDebug(__FUNCTION__, '"client_id" is needed', 0);
                $r[] = $this->Translate('Client-ID must be specified');
            }
            $client_secret = $this->ReadPropertyString('client_secret');
            if ($client_secret == '') {
                $this->SendDebug(__FUNCTION__, '"client_secret" is needed', 0);
                $r[] = $this->Translate('Client-Secret must be specified');
            }
        }

        return $r;
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->MaintainReferences();

        $this->MaintainTimer('ParentCheck', 0);
        $this->SetBuffer('ParentErrorCount', '');

        foreach ($this->GetMessageList() as $senderID => $messages) {
            foreach ($messages as $message) {
                if ($message == IM_CHANGESTATUS) {
                    $this->UnregisterMessage($senderID, $message);
                }
            }
        }

        if ($this->CheckPrerequisites() != false) {
            $this->MaintainTimer('RenewTimer', 0);
            $this->MaintainStatus(self::$IS_INVALIDPREREQUISITES);
            return;
        }

        if ($this->CheckUpdate() != false) {
            $this->MaintainTimer('RenewTimer', 0);
            $this->MaintainStatus(self::$IS_UPDATEUNCOMPLETED);
            return;
        }

        if ($this->CheckConfiguration() != false) {
            $this->MaintainTimer('RenewTimer', 0);
            $this->MaintainStatus(self::$IS_INVALIDCONFIG);
            return;
        }

        $vpos = 1000;
        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        $this->MaintainMedia('ApiCallStats', $this->Translate('API call statistics'), MEDIATYPE_DOCUMENT, '.txt', false, $vpos++, $collectApiCallStats);

        if ($collectApiCallStats) {
            $apiLimits = [];
            $apiNotes = '';
            $this->ApiCallSetInfo($apiLimits, $apiNotes);
        }

        $use_event_api = $this->ReadPropertyBoolean('use_event_api');
        if ($use_event_api) {
            // IPSModuleStrict: kein ConnectParent(), die Konsole schlägt den SSE-Client über GetCompatibleParents() vor
            if ($this->IsEventApiParentMissing()) {
                $this->SendDebug(__FUNCTION__, 'event api enabled, but no SSE client connected', 0);
            }
        } else {
            $cID = $this->GetConnectionID();
            if (IPS_InstanceExists($cID)) {
                IPS_DisconnectInstance($this->InstanceID);
            }
        }

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        if ($module_disable) {
            $this->MaintainTimer('RenewTimer', 0);
            $this->MaintainStatus(IS_INACTIVE);
            return;
        }

        $connection_type = $this->ReadPropertyInteger('OAuth_Type');
        if ($this->ReadAttributeInteger('ConnectionType') != $connection_type) {
            $this->ClearToken();
            $this->WriteAttributeInteger('ConnectionType', $connection_type);
        }

        $this->MaintainStatus(IS_ACTIVE);

        if ($use_event_api) {
            $cID = $this->GetConnectionID();
            if (IPS_InstanceExists($cID)) {
                $this->RegisterMessage($cID, IM_CHANGESTATUS);
            }
        }

        $oauth_type = $this->ReadPropertyInteger('OAuth_Type');
        if (IPS_GetKernelRunlevel() == KR_READY) {
            // der WebHook nimmt beim Developer-Zugang die Rückmeldung der Anmeldung bei Miele entgegen
            $this->MaintainHook($oauth_type == self::$CONNECTION_DEVELOPER_BROWSER);
        }
        if ($oauth_type == self::$CONNECTION_OAUTH || $oauth_type == self::$CONNECTION_DEVELOPER_BROWSER) {
            if ($this->GetConnectUrl() == false) {
                $this->MaintainStatus(self::$IS_NOSYMCONCONNECT);
                return;
            }
            $refresh_token = $this->GetRefreshToken();
            if ($refresh_token == '') {
                $this->MaintainStatus(self::$IS_NOLOGIN);
                return;
            }
        }

        if (IPS_GetKernelRunlevel() == KR_READY) {
            if ($oauth_type == self::$CONNECTION_OAUTH) {
                $this->CommonRegisterOAuth($this->oauthIdentifer);
            }
            $this->SetRefreshTimer();
            // Benutzer/Passwort: ohne gültigen Access-Token gleich anmelden (Event-API braucht den Token)
            if ($oauth_type == self::$CONNECTION_DEVELOPER && $this->GetAccessTokenExpiration() < time()) {
                $this->MaintainTimer('RenewTimer', 1000);
            }
        }
    }

    private function SetRefreshTimer(): void
    {
        $msec = 0;

        $jtoken = @json_decode($this->ReadAttributeString('ApiAccessToken'), true);
        if ($jtoken != false) {
            $expiration = $jtoken['expiration'] ?? 0;
            if ($expiration) {
                $sec = $expiration - time() - (60 * 15);
                if ($sec > (24 * 60 * 60)) {
                    $sec = 24 * 60 * 60;
                }
                $msec = $sec > 0 ? $sec * 1000 : 100;
            }
        }

        $this->MaintainTimer('RenewTimer', $msec);
    }

    private function GetRefreshToken()
    {
        $jtoken = @json_decode($this->ReadAttributeString('ApiRefreshToken'), true);
        if ($jtoken != false) {
            $refresh_token = $jtoken['refresh_token'] ?? '';
            // ein Refresh-Token gilt nur bei dem Provider, von dem er stammt
            $provider = $this->GetTokenProvider();
            if ($refresh_token != '' && $provider != '' && ($jtoken['provider'] ?? '') != $provider) {
                $this->SendDebug(__FUNCTION__, 'saved refresh_token is from the former login, ignored', 0);
                $refresh_token = '';
            }
            if ($refresh_token != '') {
                $this->SendDebug(__FUNCTION__, 'use old refresh_token', 0);
            }
        } else {
            $this->SendDebug(__FUNCTION__, 'no saved refresh_token', 0);
            $refresh_token = '';
        }
        return $refresh_token;
    }

    private function SetRefreshToken($refresh_token = ''): void
    {
        $jtoken = [
            'tstamp'        => time(),
            'refresh_token' => $refresh_token,
        ];
        $provider = $this->GetTokenProvider();
        if ($provider != '') {
            $jtoken['provider'] = $provider;
        }
        $this->WriteAttributeString('ApiRefreshToken', json_encode($jtoken));
        if ($refresh_token == '') {
            $this->SendDebug(__FUNCTION__, 'clear refresh_token', 0);
        } else {
            $this->SendDebug(__FUNCTION__, $this->MaskSecrets('set new refresh_token=' . $refresh_token, [$refresh_token]), 0);
        }
    }

    private function GetTokenProvider(): string
    {
        switch ($this->ReadPropertyInteger('OAuth_Type')) {
            case self::$CONNECTION_DEVELOPER_BROWSER:
                return self::$developer_provider;
            case self::$CONNECTION_DEVELOPER:
                return self::$developer_password_provider;
            default:
                return '';
        }
    }

    private function GetAccessTokenExpiration()
    {
        $jtoken = @json_decode($this->ReadAttributeString('ApiAccessToken'), true);
        if ($jtoken != false) {
            return (int) ($jtoken['expiration'] ?? 0);
        }
        return 0;
    }

    private function GetAccessToken()
    {
        $jtoken = @json_decode($this->ReadAttributeString('ApiAccessToken'), true);
        if ($jtoken != false) {
            $access_token = $jtoken['access_token'] ?? '';
            $expiration = $jtoken['expiration'] ?? 0;
            if ($expiration < time()) {
                $this->SendDebug(__FUNCTION__, 'access_token expired', 0);
                $access_token = '';
            }
            if ($access_token != '') {
                $this->SendDebug(__FUNCTION__, 'use old access_token, valid until ' . date('d.m.y H:i:s', $expiration), 0);
            }
        } else {
            $this->SendDebug(__FUNCTION__, 'no saved access_token', 0);
            $access_token = '';
        }
        return $access_token;
    }

    private function RenewToken(): void
    {
        $this->SendDebug(__FUNCTION__, '', 0);
        $this->GetApiAccessToken(true);
    }

    private function SetAccessToken($access_token = '', $expiration = 0): void
    {
        $jtoken = [
            'tstamp'       => time(),
            'access_token' => $access_token,
            'expiration'   => $expiration,
        ];
        $this->WriteAttributeString('ApiAccessToken', json_encode($jtoken));
        if ($access_token == '') {
            $this->SendDebug(__FUNCTION__, 'clear access_token', 0);
        } else {
            $this->SendDebug(__FUNCTION__, $this->MaskSecrets('set new access_token=' . $access_token, [$access_token]) . ', valid until ' . date('d.m.y H:i:s', $expiration), 0);
        }
        $this->UpdateConfigurationForParent();
        if ($expiration) {
            $this->SetRefreshTimer();
        }
    }

    private function Login()
    {
        $oauth_type = $this->ReadPropertyInteger('OAuth_Type');
        if ($oauth_type == self::$CONNECTION_DEVELOPER_BROWSER) {
            $params = [
                'client_id'     => $this->ReadPropertyString('client_id'),
                'response_type' => 'code',
                'scope'         => implode(' ', self::$developer_scopes),
                'redirect_uri'  => $this->GetOAuthRedirectUri(),
                'state'         => $this->GetOAuthState(),
            ];
            $url = self::$developer_auth_url . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            $this->SendDebug(__FUNCTION__, 'url=' . $this->MaskSecrets($url, [], ['state']), 0);
            return $url;
        }

        $url = 'https://oauth.ipmagic.de/authorize/' . $this->oauthIdentifer . '?username=' . urlencode(IPS_GetLicensee());
        $this->SendDebug(__FUNCTION__, 'url=' . $url, 0);
        return $url;
    }

    private function GetHookIdent(): string
    {
        return $this->ReadPropertyString('hook');
    }

    // registriert den WebHook der Instanz bzw. meldet ihn ab; ein zuvor registrierter, inzwischen geänderter Hook wird abgemeldet
    private function MaintainHook(bool $active): void
    {
        $old_hook = $this->ReadAttributeString('RegisteredHook');
        $hook = $active ? $this->GetHookIdent() : '';
        if ($old_hook != '' && $old_hook != $hook) {
            $this->CommonUnregisterHook($old_hook);
        }
        if ($hook != '' && $this->HookIsUsed($hook) == false) {
            $this->CommonRegisterHook($hook);
        } else {
            $hook = '';
        }
        $this->WriteAttributeString('RegisteredHook', $hook);
    }

    private function GetOAuthRedirectUri()
    {
        return $this->GetConnectUrl() . $this->GetHookIdent() . '/oauth';
    }

    // Rückmeldung der Anmeldung bei Miele (nur Developer-Zugang)
    protected function ProcessHookData(): void
    {
        $this->SendDebug(__FUNCTION__, '_GET=' . $this->MaskSecrets($_GET, [], ['code', 'state', 'session_state']), 0);

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        $oauth_type = $this->ReadPropertyInteger('OAuth_Type');
        if ($module_disable || $oauth_type != self::$CONNECTION_DEVELOPER_BROWSER) {
            http_response_code(404);
            die('File not found!');
        }

        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if ($path != $this->GetHookIdent() . '/oauth') {
            http_response_code(404);
            die('File not found!');
        }

        if ($this->CheckOAuthState((string) ($_GET['state'] ?? '')) == false) {
            http_response_code(400);
            echo $this->Translate('Login link is invalid, expired or has already been used - please reload the instance configuration and restart the login');
            return;
        }
        if ($this->DeveloperLogin($_GET)) {
            $this->ClearOAuthState();
            // offene Instanz-Konfigurationen neu aufbauen, damit der Login-Button einen neuen state enthält
            $this->ReloadForm();
            echo $this->Translate('Login was successful');
        } else {
            echo $this->Translate('Login was not successful');
        }
    }

    // ist noch ein gültiger Access-Token vorhanden, ändert ein fehlgeschlagener Login den Status nicht
    // (z.B. ein zweiter, parallel eintreffender Callback durch eine Link-Vorschau des Browsers)
    private function HasValidAccessToken(): bool
    {
        return $this->GetAccessTokenExpiration() > time() && $this->GetRefreshToken() != '';
    }

    private function DeveloperLogin(array $data): bool
    {
        $code = (string) ($data['code'] ?? '');
        if ($code == '') {
            $this->SendDebug(__FUNCTION__, '"code" missing, error=' . ($data['error'] ?? '') . ' ' . ($data['error_description'] ?? ''), 0);
            if ($this->HasValidAccessToken()) {
                $this->SendDebug(__FUNCTION__, 'valid access_token exists, status unchanged', 0);
            } else {
                $this->MaintainStatus(self::$IS_NOLOGIN);
            }
            return false;
        }

        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->GetSemaphoreTM()) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }

        $content = [
            'grant_type'    => 'authorization_code',
            'client_id'     => $this->ReadPropertyString('client_id'),
            'client_secret' => $this->ReadPropertyString('client_secret'),
            'code'          => $code,
            'redirect_uri'  => $this->GetOAuthRedirectUri(),
        ];
        $jdata = $this->Call4ApiToken($content, self::$developer_token_url, $this->HasValidAccessToken() == false);
        if ($jdata == false || isset($jdata['refresh_token']) == false) {
            $this->SendDebug(__FUNCTION__, 'got no token', 0);
            if ($this->HasValidAccessToken()) {
                // z.B. doppelter Callback: der Code ist bereits eingelöst
                $this->SendDebug(__FUNCTION__, 'valid access_token exists, status unchanged', 0);
            } else {
                $this->SetRefreshToken('');
                $this->SetAccessToken('');
                $this->MaintainStatus(self::$IS_NOLOGIN);
            }
            IPS_SemaphoreLeave($this->SemaphoreID);
            return false;
        }

        $this->SetRefreshToken($jdata['refresh_token']);
        $this->SetAccessToken($jdata['access_token'], time() + (int) ($jdata['expires_in'] ?? 0));
        $this->AddModuleActivity('login with developer key');
        $this->MaintainStatus(IS_ACTIVE);

        IPS_SemaphoreLeave($this->SemaphoreID);
        return true;
    }

    protected function ProcessOAuthData(): void
    {
        $oldStatus = $this->GetStatus();

        $code = (string) ($_GET['code'] ?? '');
        if ($code == '') {
            $this->SendDebug(__FUNCTION__, '"code" missing, _GET=' . $this->MaskSecrets($_GET), 0);
            $this->OAuthFailed('code missing', $oldStatus);
            return;
        }

        $this->SendDebug(__FUNCTION__, $this->MaskSecrets('code=' . $code, [$code], ['code']), 0);

        $jdata = $this->Call4ApiToken(['code' => $code]);
        $this->SendDebug(__FUNCTION__, 'jdata=' . $this->MaskSecrets($jdata), 0);
        if ($jdata == false) {
            $this->SendDebug(__FUNCTION__, 'got no token', 0);
            $this->OAuthFailed('got no token', $oldStatus);
            return;
        }

        $access_token = $jdata['access_token'];
        $expiration = time() + $jdata['expires_in'];
        $this->SetAccessToken($access_token, $expiration);
        $refresh_token = $jdata['refresh_token'];
        $this->SetRefreshToken($refresh_token);
        $this->AddModuleActivity('login via Symcon Connect');

        if ($this->GetStatus() == self::$IS_NOLOGIN) {
            $this->MaintainStatus(IS_ACTIVE);
        }
    }

    // ein fehlgeschlagener Login (fehlender oder ungültiger Code) verwirft eine bestehende Anmeldung nicht
    private function OAuthFailed(string $reason, int $oldStatus): void
    {
        if ($this->GetRefreshToken() == '') {
            $this->AddModuleActivity('login via Symcon Connect failed (' . $reason . ')');
            $this->SetAccessToken('');
            $this->MaintainStatus(self::$IS_NOLOGIN);
        } else {
            $this->AddModuleActivity('login via Symcon Connect failed (' . $reason . '), keep existing login');
            $this->MaintainStatus($oldStatus);
        }
    }

    // $url leer: Token-Abruf über Symcon Connect; $setStatus = false: bei Fehler den Instanz-Status nicht ändern
    protected function Call4ApiToken($content, string $url = '', bool $setStatus = true)
    {
        $curl_exec_timeout = $this->ReadPropertyInteger('curl_exec_timeout');
        $curl_exec_attempts = $this->ReadPropertyInteger('curl_exec_attempts');
        $curl_exec_delay = $this->ReadPropertyFloat('curl_exec_delay');

        if ($url == '') {
            $url = 'https://oauth.ipmagic.de/access_token/' . $this->oauthIdentifer;
        }
        $this->SendDebug(__FUNCTION__, 'url=' . $url, 0);
        $this->SendDebug(__FUNCTION__, '    content=' . $this->MaskSecrets($content, [], ['code', 'client_id', 'client_secret', 'refresh_token', 'username', 'password']), 0);

        $headerfields = [
            'Accept'       => 'application/json',
            'Content-Type' => 'application/x-www-form-urlencoded',
        ];

        $time_start = microtime(true);
        $curl_opts = [
            CURLOPT_URL            => $url,
            CURLOPT_HTTPHEADER     => $this->build_header($headerfields),
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => http_build_query($content),
            CURLOPT_HEADER         => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $curl_exec_timeout,
        ];

        $ch = curl_init();
        curl_setopt_array($ch, $curl_opts);

        $statuscode = 0;
        $err = '';
        $jbody = false;

        $attempt = 1;
        do {
            $response = curl_exec($ch);
            $cerrno = curl_errno($ch);
            $cerror = $cerrno ? curl_error($ch) : '';
            if ($cerrno) {
                $this->SendDebug(__FUNCTION__, ' => attempt=' . $attempt . ', got curl-errno ' . $cerrno . ' (' . $cerror . ')', 0);
                IPS_Sleep((int) floor($curl_exec_delay * 1000));
            }
        } while ($cerrno && $attempt++ <= $curl_exec_attempts);

        $curl_info = curl_getinfo($ch);

        $httpcode = $curl_info['http_code'];

        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, ' => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's, attempts=' . $attempt, 0);

        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, ' => head=' . $head, 0);
            if ($body == '' || ctype_print($body)) {
                $this->SendDebug(__FUNCTION__, ' => body=' . $this->MaskSecrets($body), 0);
            } else {
                $this->SendDebug(__FUNCTION__, ' => body potentially contains binary data, size=' . strlen($body), 0);
            }
        }
        if ($statuscode == 0) {
            if ($httpcode == 401) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (unauthorized)';
            } elseif ($httpcode == 403) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (forbidden)';
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode != 200) {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        }
        if ($statuscode == 0) {
            if ($body == '') {
                $statuscode = self::$IS_NODATA;
                $err = 'no data';
            } else {
                $jbody = @json_decode($body, true);
                if ($jbody == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'malformed response';
                } else {
                    if (strcasecmp((string) ($jbody['token_type'] ?? ''), 'Bearer') != 0 || isset($jbody['access_token']) == false) {
                        $statuscode = self::$IS_INVALIDDATA;
                        $err = 'malformed response';
                    }
                }
            }
        }

        if ($statuscode) {
            $this->LogMessage('url=' . $url . ' => statuscode=' . $statuscode . ', err=' . $err, KL_WARNING);
            $this->SendDebug(__FUNCTION__, '    statuscode=' . $statuscode . ', err=' . $err, 0);
            if ($setStatus) {
                $this->MaintainStatus($statuscode);
            }
            return false;
        }
        return $jbody;
    }

    // Developer-Zugang mit Benutzer/Passwort: zuerst den Refresh-Token versuchen, sonst neu anmelden
    private function DeveloperPasswordApiAccessToken()
    {
        $client_id = $this->ReadPropertyString('client_id');
        $client_secret = $this->ReadPropertyString('client_secret');

        $refresh_token = $this->GetRefreshToken();
        if ($refresh_token != '') {
            $content = [
                'grant_type'    => 'refresh_token',
                'client_id'     => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => $refresh_token,
            ];
            $jdata = $this->Call4ApiToken($content, self::$developer_password_token_url, false);
            if ($jdata != false) {
                return $jdata;
            }
            $this->SendDebug(__FUNCTION__, 'refresh failed, login with username/password', 0);
        }

        $content = [
            'grant_type'    => 'password',
            'client_id'     => $client_id,
            'client_secret' => $client_secret,
            'username'      => $this->ReadPropertyString('userid'),
            'password'      => $this->ReadPropertyString('password'),
            'state'         => 'token',
            'redirect_uri'  => '/v1/devices',
            'vg'            => $this->ReadPropertyString('vg_selector'),
        ];
        $jdata = $this->Call4ApiToken($content, self::$developer_password_token_url);
        if ($jdata != false) {
            $this->AddModuleActivity('login with developer key (username/password)');
        }
        return $jdata;
    }

    private function GetApiAccessToken($renew = false)
    {
        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->GetSemaphoreTM()) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }

        if ($renew == false) {
            $access_token = $this->GetAccessToken();
            if ($access_token != '') {
                IPS_SemaphoreLeave($this->SemaphoreID);
                return $access_token;
            }
        }

        $connection_type = $this->ReadPropertyInteger('OAuth_Type');
        switch ($connection_type) {
            case self::$CONNECTION_OAUTH:
            case self::$CONNECTION_DEVELOPER_BROWSER:
                $refresh_token = $this->GetRefreshToken();
                if ($refresh_token == '') {
                    $this->SendDebug(__FUNCTION__, 'has no refresh_token, clear access-token', 0);
                    $this->AddModuleActivity('no refresh_token, login required');
                    $this->SetAccessToken('');
                    $this->MaintainTimer('RenewTimer', 0);
                    $this->MaintainStatus(self::$IS_NOLOGIN);
                    IPS_SemaphoreLeave($this->SemaphoreID);
                    return false;
                }
                if ($connection_type == self::$CONNECTION_DEVELOPER_BROWSER) {
                    $content = [
                        'grant_type'    => 'refresh_token',
                        'client_id'     => $this->ReadPropertyString('client_id'),
                        'client_secret' => $this->ReadPropertyString('client_secret'),
                        'refresh_token' => $refresh_token,
                    ];
                    $jdata = $this->Call4ApiToken($content, self::$developer_token_url);
                } else {
                    $jdata = $this->Call4ApiToken(['refresh_token' => $refresh_token]);
                }
                break;
            case self::$CONNECTION_DEVELOPER:
                $jdata = $this->DeveloperPasswordApiAccessToken();
                break;
            default:
                $jdata = false;
                break;
        }
        if ($jdata == false) {
            $this->SendDebug(__FUNCTION__, 'got no access_token, clear access-token', 0);
            $this->AddModuleActivity('renewal of access_token failed, retry in 5m');
            $this->SetAccessToken('');
            // erneuter Versuch in 5 Minuten (sonst bliebe der RenewTimer auf seinem alten Intervall, ggfs. 100ms)
            $module_disable = $this->ReadPropertyBoolean('module_disable');
            $this->MaintainTimer('RenewTimer', $module_disable ? 0 : 5 * 60 * 1000);
            IPS_SemaphoreLeave($this->SemaphoreID);
            return false;
        }

        $this->SendDebug(__FUNCTION__, 'token jdata=' . $this->MaskSecrets($jdata), 0);
        $access_token = $jdata['access_token'];
        $expiration = time() + (int) ($jdata['expires_in'] ?? 0);
        $this->AddModuleActivity('access_token renewed, valid until ' . date('d.m.y H:i:s', $expiration));
        $this->SetAccessToken($access_token, $expiration);
        if (isset($jdata['refresh_token'])) {
            $refresh_token = $jdata['refresh_token'];
            $this->SetRefreshToken($refresh_token);
        }

        $this->MaintainStatus(IS_ACTIVE);
        IPS_SemaphoreLeave($this->SemaphoreID);
        return $access_token;
    }

    private function GetFormElements()
    {
        $formElements = $this->GetCommonFormElements('Miele@Home Splitter');

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            return $formElements;
        }

        $hook = $this->ReadAttributeString('RegisteredHook');
        if ($hook != '') {
            $hint = $this->HookOwnerHint($hook);
            if ($hint != '') {
                $formElements[] = [
                    'type'    => 'Label',
                    'bold'    => true,
                    'caption' => $hint,
                ];
            }
        }

        $oauth_type = $this->ReadPropertyInteger('OAuth_Type');
        if ($oauth_type == self::$CONNECTION_OAUTH || $oauth_type == self::$CONNECTION_DEVELOPER_BROWSER) {
            $formElements[] = [
                'type'    => 'Label',
                'caption' => $this->GetConnectStatusText(),
            ];
        }

        $formElements[] = [
            'type'    => 'CheckBox',
            'name'    => 'module_disable',
            'caption' => 'Disable instance'
        ];

        $formElements[] = [
            'type'    => 'Select',
            'options' => [
                [
                    'caption' => $this->Translate('Please select'),
                    'value'   => ''
                ],
                [
                    'caption' => $this->Translate('England'),
                    'value'   => 'en'
                ],
                [
                    'caption' => $this->Translate('Germany'),
                    'value'   => 'de'
                ],
            ],
            'name'    => 'language',
            'caption' => 'Miele@Home Language Settings'
        ];

        $formElements[] = [
            'type'    => 'Select',
            'options' => [
                [
                    'caption' => 'Please select a connection type',
                    'value'   => self::$CONNECTION_UNDEFINED
                ],
                [
                    'caption' => 'Miele@Home via Symcon Connect',
                    'value'   => self::$CONNECTION_OAUTH
                ],
                [
                    'caption' => 'Miele@Home Developer Key (username/password)',
                    'value'   => self::$CONNECTION_DEVELOPER
                ],
                [
                    'caption' => 'Miele@Home Developer Key (login in browser)',
                    'value'   => self::$CONNECTION_DEVELOPER_BROWSER
                ]
            ],
            'name'    => 'OAuth_Type',
            'caption' => 'Connection Type',
            'width'   => '500px',
        ];

        switch ($oauth_type) {
            case self::$CONNECTION_OAUTH:
                $formElements[] = [
                    'type'    => 'ExpansionPanel',
                    'items'   => [
                        [
                            'type'    => 'Label',
                            'caption' => 'Push "Login" in the action part of this configuration form.'
                        ],
                        [
                            'type'    => 'Label',
                            'caption' => 'At the webpage from Miele log in with your Miele@Home username and your Miele@Home password.'
                        ],
                        [
                            'type'    => 'Label',
                            'caption' => 'If the connection to IP-Symcon was successfull you get the message: "Miele@Home successfully connected!". Close the browser window.'
                        ],
                        [
                            'type'    => 'Label',
                            'caption' => 'Return to this configuration form.'
                        ],
                    ],
                    'caption' => 'Miele@Home Login'
                ];
                break;
            case self::$CONNECTION_DEVELOPER_BROWSER:
                $formElements[] = [
                    'type'    => 'ExpansionPanel',
                    'items'   => [
                        [
                            'type'    => 'Label',
                            'caption' => 'Miele@Home API-Access from https://www.miele.com/developer'
                        ],
                        [
                            'name'    => 'client_id',
                            'type'    => 'ValidationTextBox',
                            'caption' => 'Client-ID',
                            'width'   => '360px',
                        ],
                        $this->GetSecretFormItem('client_secret', 'Client-Secret', ['width' => '360px']),
                        [
                            'type'    => 'Label',
                            'caption' => 'After saving, push "Login at Miele@Home" in the action part, select the country, log in with your Miele@Home account and select the devices to be shared.'
                        ],
                        [
                            'type'    => 'Label',
                            'caption' => 'Symcon Connect is required for the login.'
                        ],
                    ],
                    'caption' => 'Miele@Home Access-Details',
                ];
                break;
            case self::$CONNECTION_DEVELOPER:
                $formElements[] = [
                    'type'    => 'ExpansionPanel',
                    'items'   => [
                        [
                            'type'    => 'Label',
                            'caption' => 'Miele@Home Account via Miele@mobile-App or from https://www.miele.de'
                        ],
                        [
                            'name'    => 'userid',
                            'type'    => 'ValidationTextBox',
                            'caption' => 'User-ID (email)',
                            'width'   => '360px',
                        ],
                        $this->GetSecretFormItem('password', 'Password', ['width' => '360px']),
                        [
                            'type'    => 'Select',
                            'options' => [
                                [
                                    'caption' => $this->Translate('Please select'),
                                    'value'   => ''
                                ],
                                [
                                    'caption' => $this->Translate('England'),
                                    'value'   => 'en-GB'
                                ],
                                [
                                    'caption' => $this->Translate('Germany'),
                                    'value'   => 'de-DE'
                                ],
                                [
                                    'caption' => $this->Translate('Switzerland'),
                                    'value'   => 'de-CH'
                                ],
                                [
                                    'caption' => $this->Translate('Austria'),
                                    'value'   => 'de-AT'
                                ],
                                [
                                    'caption' => $this->Translate('Netherlands'),
                                    'value'   => 'nl-NL'
                                ],
                                [
                                    'caption' => $this->Translate('Belgium'),
                                    'value'   => 'nl-BE'
                                ],
                                [
                                    'caption' => $this->Translate('Luxembourg'),
                                    'value'   => 'de-LU'
                                ],
                            ],
                            'name'    => 'vg_selector',
                            'caption' => 'VG-Selector',
                        ],
                        [
                            'type'    => 'Label',
                            'caption' => 'Miele@Home API-Access from https://www.miele.com/developer'
                        ],
                        [
                            'name'    => 'client_id',
                            'type'    => 'ValidationTextBox',
                            'caption' => 'Client-ID',
                            'width'   => '360px',
                        ],
                        $this->GetSecretFormItem('client_secret', 'Client-Secret', ['width' => '360px']),
                    ],
                    'caption' => 'Miele@Home Access-Details',
                ];
                break;
            default:
                break;
        }

        $formElements[] = [
            'type'    => 'ExpansionPanel',
            'items'   => [
                [
                    'type'    => 'CheckBox',
                    'name'    => 'use_event_api',
                    'caption' => 'Use Event API (uses an SSE client instance)'
                ],
                [
                    'type'    => 'Label',
                    'visible' => $this->IsEventApiParentMissing(),
                    'caption' => 'Event API is enabled, but no SSE client is connected - please connect one in the console via "Change parent instance"',
                ],
                [
                    'type'    => 'Label',
                    'caption' => 'Behavior of HTTP requests at the technical level'
                ],
                [
                    'type'    => 'NumberSpinner',
                    'minimum' => 0,
                    'suffix'  => 'Seconds',
                    'name'    => 'curl_exec_timeout',
                    'caption' => 'Timeout of an HTTP call'
                ],
                [
                    'type'    => 'NumberSpinner',
                    'minimum' => 0,
                    'name'    => 'curl_exec_attempts',
                    'caption' => 'Number of attempts after communication failure'
                ],
                [
                    'type'     => 'NumberSpinner',
                    'minimum'  => 0.1,
                    'maximum'  => 60,
                    'digits'   => 1,
                    'suffix'   => 'Seconds',
                    'name'     => 'curl_exec_delay',
                    'caption'  => 'Delay between attempts'
                ],
            ],
            'caption' => 'Communication'
        ];

        $formElements = array_merge($formElements, $this->GetLoggingDebugFormElements(true));

        return $formElements;
    }

    private function GetFormActions()
    {
        $formActions = [];

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            $formActions[] = $this->GetCompleteUpdateFormAction();

            $formActions[] = $this->GetInformationFormItem();
            $formActions[] = $this->GetReferencesFormAction();

            return $formActions;
        }

        $oauth_type = $this->ReadPropertyInteger('OAuth_Type');
        if ($oauth_type == self::$CONNECTION_OAUTH || ($oauth_type == self::$CONNECTION_DEVELOPER_BROWSER && $this->GetConnectUrl() != false)) {
            $formActions[] = [
                'type'    => 'Label',
                'caption' => 'Login with your Miele@Home username and Miele@Home password:'
            ];
            $formActions[] = [
                'type'    => 'Button',
                'caption' => 'Login at Miele@Home',
                'onClick' => 'echo "' . $this->Login() . '";',
            ];
        }

        $formActions[] = [
            'type'    => 'Button',
            'caption' => 'Test access',
            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "TestAccess", "");',
        ];

        $formActions[] = [
            'type'      => 'ExpansionPanel',
            'caption'   => 'Expert area',
            'expanded'  => false,
            'items'     => [
                [
                    'type'    => 'Button',
                    'caption' => 'Clear token',
                    'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "ClearToken", "");',
                ],
            ],
        ];

        $formActions[] = $this->GetReferencesFormAction();

        $formActions[] = $this->GetModuleActivityFormAction();

        return $formActions;
    }

    private function LocalRequestAction($ident, $value)
    {
        $r = true;
        switch ($ident) {
            case 'ClearToken':
                $this->ClearToken();
                break;
            case 'TestAccess':
                $this->TestAccess();
                break;
            case 'RenewToken':
                $this->RenewToken();
                break;
            case 'ParentCheck':
                $this->ParentCheck();
                break;
            default:
                $r = false;
                break;
        }
        return $r;
    }

    public function RequestAction(string $ident, mixed $value): void
    {
        if ($this->LocalRequestAction($ident, $value)) {
            return;
        }
        if ($this->CommonRequestAction($ident, $value)) {
            return;
        }

        switch ($ident) {
            default:
                $this->SendDebug(__FUNCTION__, 'invalid ident ' . $ident, 0);
                break;
        }
    }

    private function TestAccess(): void
    {
        if ($this->GetStatus() == IS_INACTIVE) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            $msg = $this->GetStatusText();
            $this->PopupMessage($msg);
            return;
        }

        $access_token = $this->GetApiAccessToken();
        if ($access_token == false) {
            $msg = $this->Translate('invalid account-data') . PHP_EOL;
            $this->PopupMessage($msg);
            return;
        }

        $this->UpdateConfigurationForParent();

        $cdata = '';
        $msg = '';
        $r = $this->do_ApiCall('/v1/devices', $cdata, $msg);

        $txt = '';
        if ($r == false) {
            $txt .= $this->Translate('invalid account-data') . PHP_EOL;
            $txt .= PHP_EOL;
            if ($msg != '') {
                $txt .= $this->Translate('message') . ': ' . $msg . PHP_EOL;
            }
        } else {
            $txt = $this->Translate('valid account-data') . PHP_EOL;
            $devices = @json_decode((string) $cdata, true);
            $n_devices = is_array($devices) ? count($devices) : 0;
            $txt .= $n_devices . ' ' . $this->Translate('registered devices found');
        }
        $this->PopupMessage($txt);
    }

    private function ClearToken()
    {
        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->GetSemaphoreTM()) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }

        $this->SendDebug(__FUNCTION__, 'clear refresh- & access-token', 0);
        $this->SetRefreshToken('');
        $this->SetAccessToken('');

        $oauth_type = $this->ReadPropertyInteger('OAuth_Type');
        if ($oauth_type == self::$CONNECTION_OAUTH || $oauth_type == self::$CONNECTION_DEVELOPER_BROWSER) {
            $this->MaintainStatus(self::$IS_NOLOGIN);
        }

        IPS_SemaphoreLeave($this->SemaphoreID);
    }

    protected function SendData($buf)
    {
        $data = [
            'DataID' => '{D39AEB86-E611-4752-81C7-DBF7E41E79E1}',
            'Buffer' => $buf
        ];
        $this->SendDebug(__FUNCTION__, 'data=' . print_r($data, true), 0);
        $this->CommonSendDataToChildren($data);
    }

    public function ReceiveData(string $data): string
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return '';
        }

        $jdata = $this->DataFlowDecode($data);
        if ($jdata == false) {
            $this->SendDebug(__FUNCTION__, 'invalid data => skip', 0);
            return '';
        }
        $this->SendDebug(__FUNCTION__, 'data=' . print_r($jdata, true), 0);
        if (isset($jdata['Event'], $jdata['Data']) && in_array($jdata['Event'], ['devices', 'actions'])) {
            $ndata = [
                'DataID' => '{40C8346D-9284-1D83-67C7-F9B46EF28C05}',
                'Event'  => $jdata['Event'],
                'Buffer' => $jdata['Data'],
            ];
            $this->SendDebug(__FUNCTION__, 'ndata=' . print_r($ndata, true), 0);
            $this->CommonSendDataToChildren($ndata);
        }

        return '';
    }

    public function ForwardData(string $data): string
    {
        return $this->DataFlowEncodeResult($this->ProcessForwardData($data));
    }

    private function ProcessForwardData(string $data): string
    {
        if ($this->GetStatus() == IS_INACTIVE) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return '';
        }

        $jdata = $this->DataFlowDecode($data);
        if ($jdata == false) {
            $this->SendDebug(__FUNCTION__, 'invalid data => skip', 0);
            return '';
        }
        $this->SendDebug(__FUNCTION__, 'data=' . print_r($jdata, true), 0);

        $callerID = (int) ($jdata['CallerID'] ?? 0);
        $this->SendDebug(__FUNCTION__, 'caller=' . $callerID . '(' . (IPS_ObjectExists($callerID) ? IPS_GetName($callerID) : '-') . ')', 0);

        $ret = '';

        if (isset($jdata['Function'])) {
            switch ($jdata['Function']) {
                case 'GetDevices':
                    $msg = '';
                    $r = $this->do_ApiCall('/v1/devices', $ret, $msg);
                    break;
                case 'GetDeviceIdent':
                    $ident = $jdata['Ident'];
                    $msg = '';
                    $r = $this->do_ApiCall('/v1/devices/' . $ident . '/ident', $ret, $msg);
                    break;
                case 'GetDeviceStatus':
                    $ident = $jdata['Ident'];
                    $msg = '';
                    $r = $this->do_ApiCall('/v1/devices/' . $ident . '/state', $ret, $msg);
                    break;
                case 'GetDeviceFillingLevels':
                    $ident = $jdata['Ident'];
                    $msg = '';
                    $r = $this->do_ApiCall('/v1/devices/' . $ident . '/fillingLevels', $ret, $msg);
                    break;
                case 'GetDeviceActions':
                    $ident = $jdata['Ident'];
                    $msg = '';
                    $r = $this->do_ApiCall('/v1/devices/' . $ident . '/actions', $ret, $msg);
                    break;
                case 'GetDevicePrograms':
                    $ident = $jdata['Ident'];
                    $msg = '';
                    $r = $this->do_ApiCall('/v1/devices/' . $ident . '/programs', $ret, $msg);
                    break;
                case 'Action':
                    $ident = $jdata['Ident'];
                    $action = $jdata['Action'];
                    $msg = '';
                    $r = $this->do_PutCall('/v1/devices/' . $ident . '/actions', $action, $ret, $msg);
                    $ret = json_encode(['Status' => $r, 'Message'=> $msg]);
                    break;
                case 'Program':
                    $ident = $jdata['Ident'];
                    $program = $jdata['Program'];
                    $msg = '';
                    $r = $this->do_PutCall('/v1/devices/' . $ident . '/programs', $program, $ret, $msg);
                    $ret = json_encode(['Status' => $r, 'Message'=> $msg]);
                    break;
                default:
                    $this->SendDebug(__FUNCTION__, 'unknown function "' . $jdata['Function'] . '"', 0);
                    break;
            }
        } else {
            $this->SendDebug(__FUNCTION__, 'unknown message-structure', 0);
        }

        $this->SendDebug(__FUNCTION__, 'ret=' . print_r($ret, true), 0);
        return $ret;
    }

    private function do_ApiCall($func, &$data, &$msg)
    {
        $access_token = $this->GetApiAccessToken();
        if ($access_token == false) {
            return false;
        }

        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->GetSemaphoreTM()) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return;
        }

        $language = $this->ReadPropertyString('language');

        $params = [
            'language' => $language,
        ];

        $header = [
            'Accept: application/json; charset=utf-8',
            'Authorization: Bearer ' . $access_token,
        ];

        $msg = '';
        $statuscode = $this->do_HttpRequest($func, $params, $header, '', 'GET', $data, $msg);
        $this->SendDebug(__FUNCTION__, 'statuscode=' . $statuscode . ', data=' . print_r($data, true), 0);
        if ($statuscode != 0) {
            $this->MaintainStatus($statuscode);
            IPS_SemaphoreLeave($this->SemaphoreID);
            return false;
        }

        $this->MaintainStatus(IS_ACTIVE);
        IPS_SemaphoreLeave($this->SemaphoreID);
        return $statuscode ? false : true;
    }

    private function do_PutCall($func, $opts, &$data, &$msg)
    {
        $access_token = $this->GetApiAccessToken();
        if ($access_token == false) {
            return false;
        }

        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->GetSemaphoreTM()) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return;
        }

        $language = $this->ReadPropertyString('language');

        $params = [
            'language' => $language,
        ];

        $header = [
            'Accept: */*',
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token,
        ];

        $postdata = $opts != '' ? json_encode($opts) : '';

        $msg = '';
        $statuscode = $this->do_HttpRequest($func, $params, $header, $postdata, 'PUT', $data, $msg);
        $this->SendDebug(__FUNCTION__, 'statuscode=' . $statuscode . ', data=' . print_r($data, true), 0);
        if ($statuscode != 0) {
            $this->MaintainStatus($statuscode);
            IPS_SemaphoreLeave($this->SemaphoreID);
            return false;
        }

        $this->MaintainStatus(IS_ACTIVE);
        IPS_SemaphoreLeave($this->SemaphoreID);
        return $statuscode ? false : true;
    }

    private function do_HttpRequest($func, $params, $header, $postdata, $mode, &$data, &$msg)
    {
        $curl_exec_timeout = $this->ReadPropertyInteger('curl_exec_timeout');
        $curl_exec_attempts = $this->ReadPropertyInteger('curl_exec_attempts');
        $curl_exec_delay = $this->ReadPropertyFloat('curl_exec_delay');

        $base_url = 'https://api.mcs3.miele.com' . $func;
        $url = $this->build_url($base_url, $params);

        $this->SendDebug(__FUNCTION__, 'http-' . $mode . ': url=' . $this->MaskSecrets($url), 0);
        $this->SendDebug(__FUNCTION__, '    header=' . $this->MaskSecrets($header), 0);

        if ($postdata != '') {
            if (is_array($postdata)) {
                $postdata = http_build_query($postdata);
            }
            $this->SendDebug(__FUNCTION__, '    postdata=' . $this->MaskSecrets($postdata), 0);
        }

        $curl_opts = [
            CURLOPT_URL            => $url,
            CURLOPT_HTTPHEADER     => $header,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $curl_exec_timeout,
        ];
        switch ($mode) {
            case 'GET':
                break;
            case 'POST':
                $curl_opts[CURLOPT_POST] = true;
                $curl_opts[CURLOPT_POSTFIELDS] = $postdata;
                break;
            case 'PUT':
                $curl_opts[CURLOPT_POSTFIELDS] = $postdata;
                $curl_opts[CURLOPT_CUSTOMREQUEST] = $mode;
                break;
            case 'DELETE':
                $curl_opts[CURLOPT_CUSTOMREQUEST] = $mode;
                break;
        }

        $time_start = microtime(true);

        $statuscode = 0;
        $err = '';
        $msg = '';
        $data = '';

        $ch = curl_init();
        curl_setopt_array($ch, $curl_opts);

        $attempt = 1;
        do {
            $cdata = curl_exec($ch);
            $cerrno = curl_errno($ch);
            $cerror = $cerrno ? curl_error($ch) : '';
            if ($cerrno) {
                $this->SendDebug(__FUNCTION__, ' => attempt=' . $attempt . ', got curl-errno ' . $cerrno . ' (' . $cerror . ')', 0);
                IPS_Sleep((int) floor($curl_exec_delay * 1000));
            }
        } while ($cerrno && $attempt++ <= $curl_exec_attempts);

        $curl_info = curl_getinfo($ch);

        $httpcode = $curl_info['http_code'];
        $redirect_url = $curl_info['redirect_url'];

        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, ' => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's, attempts=' . $attempt, 0);
        $this->SendDebug(__FUNCTION__, ' => cdata=' . $this->MaskSecrets($cdata), 0);

        if ($cdata != '') {
            $jdata = @json_decode($cdata, true);
            if (is_array($jdata) && isset($jdata['message'])) {
                $msg = (string) $jdata['message'];
            }
        }

        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } elseif ($httpcode == 200 || $httpcode == 204) {
            $data = $cdata;
        } elseif ($httpcode == 302) {
            $data = $redirect_url;
        } elseif ($httpcode == 400) {
            $patternV = [
                ' is not in the correct state',
                ' can\'t be powered on from its current state',
            ];
            if (preg_match('#' . implode('|', $patternV) . '#', $msg, $r)) {
                $this->SendDebug(__FUNCTION__, 'ignore http-code ' . $httpcode . ' (bad request)', 0);
            } else {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (bad request)';
            }
        } elseif ($httpcode == 401) {
            $statuscode = self::$IS_UNAUTHORIZED;
            $err = 'got http-code ' . $httpcode . ' (unauthorized)';
        } elseif ($httpcode == 500) {
            if (preg_match('#^GENERIC_TECHNICAL_ERROR \(#', $msg, $r)) {
                $this->SendDebug(__FUNCTION__, 'ignore http-code ' . $httpcode . ' (server error)', 0);
            } else {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            }
        } elseif ($httpcode > 500 && $httpcode <= 599) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got http-code ' . $httpcode . ' (server error)';
        } else {
            $statuscode = self::$IS_HTTPERROR;
            $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
        }

        if ($statuscode) {
            // im Log ohne Query (enthält beim Token-Abruf Client-Secret und Passwort)
            $this->LogMessage('url=' . $base_url . ' => statuscode=' . $statuscode . ', err=' . $err, KL_WARNING);
            $this->SendDebug(__FUNCTION__, ' => statuscode=' . $statuscode . ', err=' . $err . ', msg=' . $msg, 0);
        }

        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }

        return $statuscode;
    }

    private function build_url($url, $params)
    {
        $n = 0;
        if (is_array($params)) {
            foreach ($params as $param => $value) {
                $url .= ($n++ ? '&' : '?') . $param . '=' . rawurlencode(strval($value));
            }
        }
        return $url;
    }

    private function build_header($headerfields)
    {
        $header = [];
        foreach ($headerfields as $key => $value) {
            $header[] = $key . ': ' . $value;
        }
        return $header;
    }
}
