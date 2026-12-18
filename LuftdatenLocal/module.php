<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';

class LuftdatenLocal extends IPSModule
{
    use Luftdaten\StubsCommonLib;
    use LuftdatenLocalLib;

    public function __construct(string $InstanceID)
    {
        parent::__construct($InstanceID);

        $this->CommonConstruct(__DIR__);
    }

    public function __destruct()
    {
        $this->CommonDestruct();
    }

    public function Create()
    {
        parent::Create();

        $this->createGlobals();

        $this->RegisterPropertyString('hook', '/hook/Luftdaten');
        $this->RegisterPropertyString('hook_user', '');
        $this->RegisterPropertyString('hook_password', '');

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));

        $this->RegisterPresentationProperty();

        $this->RegisterMessage(0, IPS_KERNELMESSAGE);
    }

    public function Destroy()
    {
        if (IPS_InstanceExists($this->InstanceID) == false) {
            $this->CleanupHook();
        }
        parent::Destroy();
    }

    private function CheckModuleConfiguration()
    {
        $r = [];

        $hook = $this->ReadPropertyString('hook');
        if ($hook != '' && $this->HookIsUsed($hook)) {
            $this->SendDebug(__FUNCTION__, '"hook" is already used', 0);
            $r[] = $this->Translate('Webhook is already used');
        }

        return $r;
    }

    public function Migrate($JSONData)
    {
        parent::Migrate($JSONData);

        $data = $this->MigrateDecode($JSONData);
        if ($data == false) {
            return '';
        }
        $changed = $this->MigratePresentationProperty($data);
        return $changed ? $this->MigrateEncode($data) : '';
    }

    public function MessageSink($timestamp, $senderID, $message, $data)
    {
        parent::MessageSink($timestamp, $senderID, $message, $data);

        if ($message == IPS_KERNELMESSAGE && $data[0] == KR_READY) {
            $this->MaintainHook();
        }
    }

    public function ApplyChanges()
    {
        parent::ApplyChanges();

        // Variablenprofile nur ohne Darstellungen anlegen; vorhandene bleiben erhalten
        if ($this->UsePresentation() == false) {
            $this->InstallVarProfiles(false);
        }

        $this->MaintainReferences();

        if ($this->CheckPrerequisites() != false) {
            $this->MaintainStatus(self::$IS_INVALIDPREREQUISITES);
            return;
        }

        if ($this->CheckUpdate() != false) {
            $this->MaintainStatus(self::$IS_UPDATEUNCOMPLETED);
            return;
        }

        if ($this->CheckConfiguration() != false) {
            $this->MaintainStatus(self::$IS_INVALIDCONFIG);
            return;
        }

        $this->maintainVariables(true);

        $info = 'lokal';
        $sensors = $this->getSensors();
        if ($sensors != []) {
            $info .= ' (' . implode(',', $sensors) . ')';
        }
        $this->SetSummary($info);

        $sensors = $this->getSensors();
        if ($sensors == []) {
            $this->MaintainStatus(self::$IS_NOSENSOR);
            return;
        }

        $this->MaintainStatus(IS_ACTIVE);

        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->MaintainHook();
        }
    }

    // registriert den konfigurierten Hook; Hooks dieser Instanz mit anderem Pfad (z.B. nach Änderung der Eigenschaft) werden entfernt
    private function MaintainHook()
    {
        $hook = $this->ReadPropertyString('hook');

        $stale = false;
        $ids = (array) IPS_GetInstanceListByModuleID('{015A6EB8-D6E5-4B93-B496-0D3F77AE9FE1}'); // WebHook Control
        if (count($ids) > 0) {
            $hooks = @json_decode((string) IPS_GetProperty($ids[0], 'Hooks'), true);
            if (is_array($hooks)) {
                foreach ($hooks as $h) {
                    if (($h['TargetID'] ?? 0) == $this->InstanceID && ($h['Hook'] ?? '') != $hook) {
                        $this->SendDebug(__FUNCTION__, 'stale hook ' . ($h['Hook'] ?? '') . ' found', 0);
                        $stale = true;
                    }
                }
            }
        }
        if ($stale) {
            $this->CleanupHook();
        }

        if ($hook != '') {
            $this->RegisterHook($hook);
        }
    }

    private static $hook_maxlen = 16384;

    protected function ProcessHookData()
    {
        $hook_user = $this->ReadPropertyString('hook_user');
        $hook_password = $this->ReadPropertyString('hook_password');

        $this->SendDebug(__FUNCTION__, '_SERVER=' . $this->MaskSecrets($_SERVER, [$hook_password]), 0);

        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (substr($uri, -1) == '/') {
            http_response_code(404);
            die('File not found!');
        }
        if ($uri == $this->ReadPropertyString('hook')) {
            if ($hook_user != '' || $hook_password != '') {
                $auth_user = (string) ($_SERVER['PHP_AUTH_USER'] ?? '');
                $auth_pw = (string) ($_SERVER['PHP_AUTH_PW'] ?? '');
                if (hash_equals($hook_user, $auth_user) == false || hash_equals($hook_password, $auth_pw) == false) {
                    $this->SendDebug(__FUNCTION__, 'authorization failed', 0);
                    header('WWW-Authenticate: Basic Realm="Luftdaten WebHook"');
                    http_response_code(401);
                    die('Authorization required');
                }
            }

            $method = $_SERVER['REQUEST_METHOD'] ?? '';
            if ($method != 'POST') {
                $this->SendDebug(__FUNCTION__, 'method ' . $method . ' not allowed', 0);
                header('Allow: POST');
                http_response_code(405);
                die('Method not allowed');
            }

            if ($this->CheckStatus() == self::$STATUS_INVALID) {
                $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
                http_response_code(503);
                die('Service unavailable');
            }

            $data = (string) file_get_contents('php://input', false, null, 0, self::$hook_maxlen + 1);
            if (strlen($data) > self::$hook_maxlen) {
                $this->SendDebug(__FUNCTION__, 'data exceeds ' . self::$hook_maxlen . ' bytes', 0);
                http_response_code(413);
                die('Payload too large');
            }
            $this->SendDebug(__FUNCTION__, 'data=' . $data, 0);

            $jdata = @json_decode((string) $data, true);
            if ($jdata == false) {
                $this->MaintainStatus(self::$IS_INVALIDDATA);
                $this->SendDebug(__FUNCTION__, 'malformed data: ' . $data, 0);
                http_response_code(400);
                die('Bad request');
            }
            if (is_array($jdata['sensordatavalues'] ?? null) == false) {
                $this->MaintainStatus(self::$IS_INVALIDDATA);
                $this->SendDebug(__FUNCTION__, 'malformed data: ' . print_r($jdata, true), 0);
                http_response_code(400);
                die('Bad request');
            }
            $this->decodeData($jdata['sensordatavalues'], true);
            $this->SetValue('LastTransmission', time());
            $this->MaintainStatus(IS_ACTIVE);
            return;
        }
        http_response_code(404);
        die('File not found!');
    }

    private function GetFormElements()
    {
        $formElements = $this->GetCommonFormElements('receive data from local sensor-station');

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            return $formElements;
        }

        $hook_unprotected = $this->ReadPropertyString('hook') != '' && ($this->ReadPropertyString('hook_user') == '' || $this->ReadPropertyString('hook_password') == '');
        if ($hook_unprotected) {
            $formElements[] = [
                'type'    => 'Label',
                'bold'    => true,
                'caption' => 'Attention: the webhook is currently not protected by user and password and therefore accessible to anyone (e.g. via the Connect address)!'
            ];
        }

        $formElements[] = [
            'type'     => 'ExpansionPanel',
            'expanded' => $hook_unprotected,
            'items'    => [
                [
                    'type'     => 'ValidationTextBox',
                    'name'     => 'hook',
                    'validate' => $this->RegexpPattern('hook', true),
                    'caption'  => 'Webhook',
                ],
                [
                    'type'    => 'Label',
                    'caption' => 'Access to webhook (to be entered in the sensor-station at "Send to own API")'
                ],
                [
                    'type'    => 'ValidationTextBox',
                    'name'    => 'hook_user',
                    'caption' => 'User'
                ],
                [
                    'type'    => 'PasswordTextBox',
                    'name'    => 'hook_password',
                    'caption' => 'Password'
                ],
            ],
            'caption' => 'Webhook',
        ];

        $formElements[] = [
            'type'    => 'ExpansionPanel',
            'items'   => [
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_sds',
                    'caption' => 'SDS011',
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_pms',
                    'caption' => 'PMS1003, PMS3003, PMS5003, PMS6003, PMS7003',
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_dht22',
                    'caption' => 'DHT22',
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_htu21d',
                    'caption' => 'HTU21D',
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_ppd',
                    'caption' => 'PPD42NS',
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_bmp180',
                    'caption' => 'BMP180',
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_bmp280',
                    'caption' => 'BMP280',
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_bme280',
                    'caption' => 'BME280',
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_ds18b20',
                    'caption' => 'DS18B20',
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'sensor_dnms',
                    'caption' => 'DNMS',
                ],
            ],
            'caption' => 'installed sensors (see config-page of sensor-station)',
        ];

        $formElements[] = $this->GetPresentationFormItem();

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

        $formActions[] = [
            'type'      => 'ExpansionPanel',
            'caption'   => 'Expert area',
            'expanded'  => false,
            'items'     => [
                $this->GetInstallVarProfilesFormItem(),
                $this->GetInformationFormItem(),
            ],
        ];

        $formActions[] = $this->GetReferencesFormAction();

        return $formActions;
    }

    public function RequestAction($ident, $value)
    {
        if ($this->CommonRequestAction($ident, $value)) {
            return;
        }
        switch ($ident) {
            default:
                $this->SendDebug(__FUNCTION__, 'invalid ident ' . $ident, 0);
                break;
        }
    }
}
