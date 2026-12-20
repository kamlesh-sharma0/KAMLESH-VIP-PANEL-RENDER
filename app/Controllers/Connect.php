<?php

namespace App\Controllers;

use App\Models\KeysModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Connect Controller
 * 
 * Enhanced API controller for secure connection handling
 * with improved security features and performance optimizations
 * 
 * @package App\Controllers
 * @author PROBOT Team
 * @version 2.0.0
 */
class Connect extends BaseController
{
    /**
     * Protected properties for controller functionality
     */
    protected $model;          // KeysModel instance
    protected $game;           // Game identifier
    protected $uKey;           // User key
    protected $sDev;           // Serial device
    protected $maintenance;    // Maintenance mode status
    protected $staticWords;    // Static security key
    protected $requestTime;    // Request timestamp
    protected $ipAddress;      // Client IP address
    protected $userAgent;      // Client user agent
    protected $requestMethod;  // HTTP request method
    protected $requestData;    // Request data container
    protected $responseData;   // Response data container
    protected $apiVersion;     // API version
    protected $jwtSecret;      // JWT secret key
    protected $cacheTime;      // Cache duration in seconds
    
    /**
     * Class constructor
     * 
     * Initialize controller properties and load dependencies
     */
    public function __construct()
    {
        // Start performance monitoring
        $startTime = microtime(true);
        
        // Get request information
        $this->requestTime = Time::now()->toDateTimeString();
        $this->ipAddress = service('request')->getIPAddress();
        $this->userAgent = service('request')->getUserAgent();
        $this->requestMethod = service('request')->getMethod();
        
        // Initialize database connection
        include('conn.php');
        
        // Check maintenance mode
        $sql1 = "SELECT * FROM onoff WHERE id=1";
        $result1 = mysqli_query($conn, $sql1);
        $userDetails1 = $result1 ? mysqli_fetch_assoc($result1) : null;

        // Initialize model
        $this->model = new KeysModel();

        // Set maintenance mode
        $this->maintenance = is_array($userDetails1) && ($userDetails1['status'] ?? '') === 'on';
        
        // Set security keys and configuration
        $this->staticWords = "Vm8Lk7Uj2JmsjCPVPVjrLa7zgfx3uz9E";
        $this->jwtSecret = "pR0b0t5ecur1tyK3y" . md5($this->staticWords);
        $this->apiVersion = "2.0.0";
        $this->cacheTime = 3600; // 1 hour cache
        
        // Initialize response container
        $this->responseData = [
            'status' => false,
            'version' => $this->apiVersion,
            'timestamp' => $this->requestTime,
            'execution_time' => 0
        ];
        
        // Log connection attempt if logging is enabled
        $this->logConnection();
        
        // Calculate initialization time
        $this->responseData['execution_time'] = round(microtime(true) - $startTime, 4);
    }
    
    /**
     * Log connection attempt
     * 
     * Records connection attempts for security monitoring
     */
    private function logConnection()
    {
        // Check if logging is enabled
        if (defined('ENABLE_CONNECTION_LOGGING') && ENABLE_CONNECTION_LOGGING) {
            // Implement connection logging here
            // This can be used for rate limiting and security monitoring
        }
    }

    public function index()
    {
        if ($this->request->getPost()) {
            return $this->index_post();
        } else {
            $nata = [
                "web_info" => [
                    "_client" => BASE_NAME,
                    "license" => "Qp5KSGTquetnUkjX6UVBAURH8hTkZuLM",
                    "version" => "1.0.0",
                ],
                "web__dev" => [
                    "author" => "PROBOT FREE",
                    "shop" => "https://probotfree.shop"
                ],
            ];
            
            return "<!DOCTYPE html>
<html lang='en'>
<head>
  <meta charset='utf-8'>
  <meta name='viewport' content='width=device-width, initial-scale=1, viewport-fit=cover'>
  <meta name='theme-color' content='#0b63e5'>
  <title>KAMLESH VIP PANEL</title>
  <link rel='icon' type='image/svg+xml' href='/logo-new.svg'>
  <link rel='preconnect' href='https://fonts.googleapis.com'>
  <link rel='preconnect' href='https://fonts.gstatic.com' crossorigin>
  <link href='https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&display=swap' rel='stylesheet'>
  <style>
    :root{--brand:#0b63e5;--brand-050:#eef5ff;--ink:#0b1526;--muted:#6b7a90;--card:#fff;--line:#e6edf7;--green:#16a34a}
    *{box-sizing:border-box}
    body{margin:0;min-height:100vh;font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--ink);
      background:radial-gradient(900px 500px at 90% -10%,rgba(11,99,229,.12),transparent 60%),radial-gradient(700px 400px at -10% 20%,rgba(56,189,248,.10),transparent 55%),#f4f8ff;
      display:flex;align-items:center;justify-content:center;padding:20px}
    .card{width:100%;max-width:460px;background:var(--card);border:1px solid var(--line);border-radius:22px;
      box-shadow:0 18px 50px rgba(16,38,78,.10);overflow:hidden;animation:rise .35s ease both}
    @keyframes rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
    .top{background:linear-gradient(135deg,#0b63e5,#3f2d6e);padding:24px;display:flex;align-items:center;gap:14px;color:#fff}
    .logo{width:54px;height:54px;border-radius:16px;background:#ffffff22;border:1px solid #ffffff44;display:flex;align-items:center;justify-content:center;overflow:hidden}
    .logo img{width:100%;height:100%;object-fit:cover}
    .brand b{display:block;font-size:19px;letter-spacing:-.02em}
    .brand span{font-size:12px;opacity:.85;letter-spacing:.12em;text-transform:uppercase}
    .body{padding:26px 24px 24px;text-align:center}
    .pill{display:inline-flex;align-items:center;gap:7px;background:var(--brand-050);color:var(--brand);border-radius:999px;padding:7px 13px;font-size:12px;font-weight:800;margin-bottom:16px}
    .pill .dot{width:8px;height:8px;border-radius:50%;background:var(--green)}
    h1{margin:0 0 8px;font-size:25px;letter-spacing:-.03em}
    .tag{margin:0 0 20px;color:var(--muted);font-size:14px;line-height:1.6}
    .btn{display:flex;align-items:center;justify-content:center;gap:9px;width:100%;padding:14px;border-radius:12px;
      background:var(--brand);color:#fff;text-decoration:none;font-weight:800;font-size:14px;box-shadow:0 8px 20px rgba(11,99,229,.25)}
    .btn.soft{background:var(--brand-050);color:var(--brand);box-shadow:none;margin-top:10px}
    .foot{margin-top:20px;color:var(--muted);font-size:12px}
    .foot a{color:var(--brand);text-decoration:none;font-weight:700}
  </style>
</head>
<body>
  <div class='card'>
    <div class='top'>
      <span class='logo'><img src='/logo-new.svg' alt='KAMLESH'></span>
      <span class='brand'><b>KAMLESH VIP PANEL</b><span>SRCWALA · LIVE</span></span>
    </div>
    <div class='body'>
      <span class='pill'><span class='dot'></span> CONNECTED</span>
      <h1>Swagat hai!</h1>
      <p class='tag'>Aapka account KAMLESH VIP PANEL se connected ho gaya hai. Key aur device manage karne ke liye panel kholein ya madad ke liye owner se contact karein.</p>
      <a class='btn' href='/login'>Panel kholein</a>
      <a class='btn soft' href='https://t.me/KAMLESHMODZZ' target='_blank' rel='noopener'>Contact Owner</a>
      <button class='btn soft' type='button' id='copyConnect' style='margin-top:10px' title='Connect link copy karein'>Connect Link (copy)</button>
      <button class='btn soft' type='button' id='copyRef' style='margin-top:10px' title='Referral code copy karein'>Referral Code: @KAMLESHMODZZ (copy)</button>
      <div class='foot'>© 2026 KAMLESH VIP PANEL · <a href='https://t.me/KAMLESHMODZZ' target='_blank' rel='noopener'>@KAMLESHMODZZ</a></div>
    </div>
  </div>
  <script>
    async function kmCopy(text, btn, label) {
      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(text);
        } else {
          var ta = document.createElement('textarea');
          ta.value = text; document.body.appendChild(ta); ta.select();
          document.execCommand('copy'); ta.remove();
        }
        btn.textContent = 'Copied!';
        setTimeout(function () { btn.textContent = label; }, 1800);
      } catch (e) {
        btn.textContent = 'Copy fail — manually copy';
      }
    }
    document.getElementById('copyConnect').addEventListener('click', function () {
      kmCopy(window.location.origin + '/connect', this, 'Connect Link (copy)');
    });
    document.getElementById('copyRef').addEventListener('click', function () {
      kmCopy('@KAMLESHMODZZ', this, 'Referral Code: @KAMLESHMODZZ (copy)');
    });
  </script>
</body>
</html>";
            $this->response->setJSON($nata);
        }
    }

    public function index_post()
    {
        $isMT = $this->maintenance;
        $game = $this->request->getPost('game');
        $uKey = $this->request->getPost('user_key');
        $sDev = $this->request->getPost('serial');

        $form_rules = [
            'game' => 'required|alpha_dash',
            'user_key' => 'required|min_length[1]|max_length[36]',
            'serial' => 'required|alpha_dash'
        ];

        if (!$this->validate($form_rules)) {
            $data = [
                'status' => false,
                'reason' => "WRONG KEY!!",
            ];
            return $this->response->setJSON($data);
        }

        if ($isMT) {
            
            include('conn.php');
        
            $sql1 ="select * from onoff where id=1";
            $result1 = mysqli_query($conn, $sql1);
            $userDetails1 = mysqli_fetch_assoc($result1);
        
            
            $data = [
                'status' => true,
                'reason' => $userDetails1['myinput']
            ];
        } else {
            if (!$game or !$uKey or !$sDev) {
                $data = [
                    'status' => false,
                    'reason' => 'PASTE YOUR KEY!!'
                ];
            } else {
                $time = new \CodeIgniter\I18n\Time;
                $model = $this->model;
                $findKey = $model
                    ->getKeysGame(['user_key' => $uKey, 'game' => $game]);

                if ($findKey) {
                    if ($findKey->status != 1) {
                        $data = [
                            'status' => false,
                            'reason' => 'USER BLOCKED'
                        ];
                    } else {
                        $id_keys = $findKey->id_keys;
                        $duration = $findKey->duration;
                        $expired = $findKey->expired_date;
                        $max_dev = $findKey->max_devices;
                        $devices = $findKey->devices;
    
                        function checkDevicesAdd($serial, $devices, $max_dev)
                        {
                            $lsDevice = explode(",", $devices);
                            $cDevices = isset($devices) ? count($lsDevice) : 0;
                            $serialOn = in_array($serial, $lsDevice);
    
                            if ($serialOn) {
                                return true;
                            } else {
                                if ($cDevices < $max_dev) {
                                    array_push($lsDevice, $serial);
                                    $setDevice = reduce_multiples(implode(",", $lsDevice), ",", true);
                                    return ['devices' => $setDevice];
                                } else {
                                    // ! false - devices max
                                    return false;
                                }
                            }
                        }
    
                        if (!$expired) {
                            $setExpired = $time::now()->addHours($duration);
                            $model->update($id_keys, ['expired_date' => $setExpired]);
                            $data['status'] = true;
                        } else {
                            if ($time::now()->isBefore($expired)) {
                                $data['status'] = true;
                            } else {
                                $data = [
                                    'status' => false,
                                    'reason' => 'KEY EXPIRED'
                                ];
                            }
                        }
    
                        if ($data['status']) {
                            
                            include('conn.php');
        
                            $sql2 ="select * from modname where id=1";
                            $result2 = mysqli_query($conn, $sql2);
                            $userDetails2 = mysqli_fetch_assoc($result2);
                            
                            $sql3 ="select * from _ftext where id=1";
                            $result3 = mysqli_query($conn, $sql3);
                            $userDetails3 = mysqli_fetch_assoc($result3);
                            
                            $sql4 = "SELECT expired_date FROM keys_code WHERE user_key='$uKey'";
                            $result4 = mysqli_query($conn, $sql4);
                            $userDetails4 = mysqli_fetch_assoc($result4);
//=================================================
        $sql = "SELECT * FROM \"Feature\" WHERE id=1";
        $result = mysqli_query($conn, $sql);
        $ModFeatureStatus = mysqli_fetch_assoc($result);
//=================================================
        $rngcnt = $time->getTimestamp();
//=================================================
                            $devicesAdd = checkDevicesAdd($sDev, $devices, $max_dev);
                            if ($devicesAdd) {
                                if (is_array($devicesAdd)) {
                                    try {
                                        $model->update($id_keys, $devicesAdd);
                                        // Loader UI reads kvl_keys.devices as the usage counter.
                                        $this->syncLoaderUsage($uKey, $sDev);
                                    } catch (\Throwable $e) {
                                        return $this->response->setJSON([
                                            'status' => false,
                                            'reason' => 'DBG_SYNC: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine(),
                                        ]);
                                    }
                                }
                                // ? game-user_key-serial-word di line 15
                                $real = "$game-$uKey-$sDev-$this->staticWords";
                                $data = [
                                    'status' => true,
                                    'data' => [
                                        'real' => $real,
                                        'token' => md5($real),
                                        'modname' => ($userDetails2['modname'] ?? ''),
                                        'mod_status' => ($userDetails3['_status'] ?? ''),
                                        'credit' => ($userDetails3['_ftext'] ?? ''),
                                        'ESP' => ($ModFeatureStatus['ESP'] ?? 'off'),
                                        'Item' => ($ModFeatureStatus['Item'] ?? 'off'),
                                        'AIM' => ($ModFeatureStatus['AIM'] ?? 'off'),
                                        'SilentAim' => ($ModFeatureStatus['SilentAim'] ?? 'off'),
                                        'BulletTrack' => ($ModFeatureStatus['BulletTrack'] ?? 'off'),
                                        'Floating' => ($ModFeatureStatus['Floating'] ?? 'off'),
                                        'Memory' => ($ModFeatureStatus['Memory'] ?? 'off'),
                                        'Setting' => ($ModFeatureStatus['Setting'] ?? 'off'),
                                        'EXP' => ($userDetails4['expired_date'] ?? ''),
                                        'device'=> $max_dev,
                                        'rng' => $rngcnt
                                    ],
                                ];
                            } else {
                                $data = [
                                    'status' => false,
                                    'reason' => 'KEY SLOTS FULL!!'
                                ];
                            }
                        }
                    }
                } else {
                    // A key generated in the VIP Loader panel lives in kvl_keys,
                    // not in keys_code. Accept it here so the native mod can use it.
                    $loaderKey = $this->resolveLoaderKey($uKey);
                    if ($loaderKey === null) {
                        $data = [
                            'status' => false,
                            'reason' => 'WRONG KEY!!'
                        ];
                    } else {
                        $data = $this->connectLoaderKey($game, $uKey, $sDev, $loaderKey);
                    }
                }
            }
        }
        try {
            return $this->response->setJSON($data);
        } catch (\Throwable $e) {
            return $this->response->setBody('DBG_JSON: ' . $e->getMessage());
        }
    }

    /**
     * Mirror a legacy keys_code device use into the loader catalogue so the
     * VIP Loader panel shows the correct used count instead of 0.
     */
    private function syncLoaderUsage(string $code, string $serial): void
    {
        include('conn.php');
        if (!isset($conn) || !$conn) {
            return;
        }
        $esc = mysqli_real_escape_string($conn, $code);
        $res = mysqli_query($conn, "SELECT id, devices FROM kvl_keys WHERE code = '$esc' LIMIT 1");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        if (!$row) {
            return;
        }

        $id = (int) $row['id'];
        $skey = 'mod_devices_' . $id;
        $escKey = mysqli_real_escape_string($conn, $skey);
        $r = mysqli_query($conn, "SELECT svalue FROM kvl_settings WHERE skey = '$escKey'");
        $v = $r ? mysqli_fetch_assoc($r) : null;
        $list = array_values(array_filter(
            array_map('trim', explode(',', (string) ($v['svalue'] ?? ''))),
            static fn (string $d): bool => $d !== ''
        ));
        if (!in_array($serial, $list, true)) {
            $list[] = $serial;
        }
        $val = mysqli_real_escape_string($conn, implode(',', $list));
        mysqli_query(
            $conn,
            "INSERT INTO kvl_settings (skey, svalue) VALUES ('$escKey', '$val') " .
            'ON CONFLICT (skey) DO UPDATE SET svalue = EXCLUDED.svalue'
        );
        $used = max(count($list), (int) ($row['devices'] ?? 0));
        mysqli_query($conn, "UPDATE kvl_keys SET devices = $used, status = 'active' WHERE id = $id");
    }

    /**
     * Find a key created by the VIP Loader panel (same Neon database).
     */
    private function resolveLoaderKey(string $uKey): ?array
    {
        include('conn.php');
        if (!isset($conn) || !$conn) {
            return null;
        }
        $escaped = mysqli_real_escape_string($conn, $uKey);
        $sql = "SELECT id, code, game, plan_label, devices, max_devices, status, expires_at
                  FROM kvl_keys WHERE code = '$escaped' LIMIT 1";
        $result = mysqli_query($conn, $sql);
        if (!$result) {
            return null;
        }
        $row = mysqli_fetch_assoc($result);
        return is_array($row) ? $row : null;
    }

    /**
     * Turn a loader-plan label into hours. Unknown labels default to 24h.
     */
    private function loaderPlanHours(string $label): int
    {
        $label = strtolower(trim($label));
        if ($label === '' || strpos($label, 'lifetime') !== false) {
            return 0;
        }
        if (preg_match('/^\s*(\d+)\s*h(?:ours?)?\b/i', $label, $m)) {
            return max(1, (int) $m[1]);
        }
        if (preg_match('/(\d+)\s*(day|week|month)/i', $label, $m)) {
            $n = max(1, (int) $m[1]);
            $unit = strtolower($m[2]);
            if ($unit === 'week') return $n * 168;
            if ($unit === 'month') return $n * 720;
            return $n * 24;
        }
        if (preg_match('/^\s*(\d+)\s*$/', $label, $m)) {
            return max(1, (int) $m[1]);
        }
        return 24;
    }

    /**
     * Authorize a VIP Loader key and return the exact payload the mod reads:
     * status, data.token, data.rng and data.EXP.
     */
    private function connectLoaderKey(string $game, string $uKey, string $sDev, array $row): array
    {
        $status = strtolower(trim((string) ($row['status'] ?? '')));
        if ($status === 'expired') {
            return ['status' => false, 'reason' => 'KEY EXPIRED'];
        }
        if (!in_array($status, ['active', 'unused'], true)) {
            return ['status' => false, 'reason' => 'USER BLOCKED'];
        }

        // The mod always sends game=PUBG; loader keys are labelled BGMI/etc.
        // Both panels use the same licence catalogue, so accept any label.
        $maxDevices = max(1, (int) ($row['max_devices'] ?? 1));
        include('conn.php');
        $deviceKey = 'mod_devices_' . (int) $row['id'];
        $escapedKey = mysqli_real_escape_string($conn, $deviceKey);
        $serialResult = mysqli_query($conn, "SELECT svalue FROM kvl_settings WHERE skey = '$escapedKey'");
        $serialRow = $serialResult ? mysqli_fetch_assoc($serialResult) : null;
        $devices = array_values(array_filter(
            array_map('trim', explode(',', (string) ($serialRow['svalue'] ?? ''))),
            static fn (string $d): bool => $d !== ''
        ));
        // kvl_keys.devices is an integer count; older rows may already have slots used.
        $used = max(count($devices), (int) ($row['devices'] ?? 0));
        $addDevice = !in_array($sDev, $devices, true);
        if ($addDevice) {
            if ($used >= $maxDevices) {
                return ['status' => false, 'reason' => 'KEY SLOTS FULL!!'];
            }
            $devices[] = $sDev;
            $used++;
        }

        $time = new \CodeIgniter\I18n\Time();
        $expired = trim((string) ($row['expires_at'] ?? ''));
        $updates = [];
        if ($expired === '') {
            $hours = $this->loaderPlanHours((string) ($row['plan_label'] ?? ''));
            $expired = $hours > 0
                ? $time::now()->addHours($hours)->toDateTimeString()
                : '2099-12-31 23:59:59';
            $updates['expires_at'] = $expired;
        } elseif (strtotime($expired) !== false && strtotime($expired) <= time()) {
            return ['status' => false, 'reason' => 'KEY EXPIRED'];
        }
        if ($addDevice) {
            $updates['devices'] = (string) $used;
        }

        if (isset($conn) && $conn) {
            if ($addDevice) {
                $escapedDevices = mysqli_real_escape_string($conn, implode(',', $devices));
                mysqli_query(
                    $conn,
                    "INSERT INTO kvl_settings (skey, svalue) VALUES ('$escapedKey', '$escapedDevices') " .
                    'ON CONFLICT (skey) DO UPDATE SET svalue = EXCLUDED.svalue'
                );
            }
            if ($updates !== []) {
                $sets = [];
                foreach ($updates as $column => $value) {
                    $sets[] = $column . " = '" . mysqli_real_escape_string($conn, (string) $value) . "'";
                }
                mysqli_query(
                    $conn,
                    'UPDATE kvl_keys SET ' . implode(', ', $sets) .
                    ' WHERE id = ' . (int) $row['id']
                );
            }
        }

        $real = "$game-$uKey-$sDev-$this->staticWords";
        $data = [
            'status' => true,
            'data' => [
                'real' => $real,
                'token' => md5($real),
                'rng' => $time->getTimestamp(),
                'EXP' => $expired,
                'device' => $maxDevices,
            ],
        ];

        foreach ([
            ['modname', 'SELECT modname FROM modname WHERE id = 1', 'modname'],
            ['mod_status', 'SELECT _status AS v FROM _ftext WHERE id = 1', 'v'],
            ['credit', 'SELECT _ftext AS v FROM _ftext WHERE id = 1', 'v'],
        ] as [$field, $query, $column]) {
            $result = mysqli_query($conn, $query);
            $extra = $result ? mysqli_fetch_assoc($result) : null;
            if (is_array($extra) && array_key_exists($column, $extra)) {
                $data['data'][$field] = $extra[$column];
            }
        }

        $featureResult = mysqli_query($conn, 'SELECT * FROM "Feature" WHERE id = 1');
        $features = $featureResult ? mysqli_fetch_assoc($featureResult) : null;
        if (is_array($features)) {
            foreach (['ESP', 'Item', 'AIM', 'SilentAim', 'BulletTrack', 'Floating', 'Memory', 'Setting'] as $flag) {
                if (array_key_exists($flag, $features)) {
                    $data['data'][$flag] = $features[$flag];
                }
            }
        }

        return $data;
    }
}
