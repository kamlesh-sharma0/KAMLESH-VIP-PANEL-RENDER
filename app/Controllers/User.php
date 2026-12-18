<?php

namespace App\Controllers;

use App\Models\CodeModel;
use App\Models\Server;
use App\Models\Status;
use App\Models\_ftext;
use App\Models\Feature;
use App\Models\onoff;
use App\Models\HistoryModel;
use App\Models\UserModel;
use CodeIgniter\Config\Services;
use CodeIgniter\Controller;

class User extends BaseController
{
    protected $model, $userid, $user;

    public function __construct()
    {
        try {
            $this->userid = session()->userid;
            $this->model = new UserModel();
            $this->user = $this->userid ? $this->model->getUser($this->userid) : null;
        } catch (\Throwable $e) {
            $GLOBALS['km_user_ctor_error'] = get_class($e) . ': ' . $e->getMessage()
                . ' @ ' . $e->getFile() . ':' . $e->getLine();
            $this->user = null;
        }

        // A stale session (e.g. the account was deleted) must never reach a
        // view that dereferences $user — clear it and send the user to login.
        if (! $this->user) {
            session()->destroy();

            if (! is_cli() && ! request()->is('ajax')) {
                $err = $GLOBALS['km_user_ctor_error'] ?? '';
                if ($err !== '') {
                    header('Content-Type: text/html');
                    echo '<h2>DEBUG CTOR ERROR</h2><pre>' . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . '</pre>';
                    exit;
                }
                redirect()->to(base_url('login'))->send();
                exit;
            }
        }

        $this->time = new \CodeIgniter\I18n\Time;
        
        $this->accExpire = [
           1 => '1 Day',
           7 => '7 Days',
           15 => '15 Days',
           30 => '30 Days',
           60 => '60 Days',
        ];
        
        $this->accLevel = [
           1 => 'Owner',
           2 => 'Admin',
           3 => 'Reseller',
        ];
    }

    public function index()
    {
        try {
            $historyModel = new HistoryModel();
            $data = [
                'title' => 'Dashboard',
                'user' => $this->user,
                'time' => $this->time,
                'history' => $historyModel->getAll(),
            ];
            return view('User/dashboard', $data);
        } catch (\Throwable $e) {
            return response()->setStatusCode(500)->setBody(
                '<h2>DEBUG ERROR</h2><pre>' . htmlspecialchars(
                    get_class($e) . ': ' . $e->getMessage() . "\n"
                    . 'FILE: ' . $e->getFile() . ':' . $e->getLine() . "\n"
                    . $e->getTraceAsString(),
                    ENT_QUOTES, 'UTF-8'
                ) . '</pre>'
            );
        }
    }
    
     public function ref_index()
    {
        $user = $this->user;
        
        if ($this->request->getPost())
        if (($user->level == 1) || ($user->level == 2)){
		return $this->reff_action();
	     }
	     else {
	         
	         return redirect()->to('dashboard')->with('msgWarning','Access Denied!');
	     }

        $mCode = new CodeModel();
        $validation = Services::validation();
        $sumRow = \Config\Database::connect()->table('referral_code')->selectSum('used_count')->get()->getRowArray();
        $data = [
            'title' => 'Referral',
            'user' => $user,
            'time' => $this->time,
            'code' => $mCode->getCode(),
            'accExpire' => $this->accExpire,
            'accLevel' => $this->accLevel,
            'total_code' => $mCode->countAllResults(),
            'total_uses' => (int) ($sumRow['used_count'] ?? 0),
            'validation' => $validation
        ];
        return view('Admin/referral', $data);
    }
    

    private function reff_action()
    {
        $saldo = $this->request->getPost('set_saldo');
        $user_expire = $this->request->getPost('accExpire');
        $accLevel1 = $this->request->getPost('accLevel');
        $accExpire = $this->time::now()->addDays($user_expire);
        $form_rules = [
            'set_saldo' => [
                'label' => 'saldo',
                'rules' => 'required|numeric|max_length[11]|greater_than_equal_to[0]',
                'errors' => [
                    'greater_than_equal_to' => 'Invalid currency, cannot set to minus.'
                ]
            ],
            'accExpire' => [
                'label' => 'Account Expiration',
                'rules' =>  'required|numeric|max_length[2]|greater_than_equal_to[1]',
                'errors' => [
                     'greater_than_equal_to' => 'Invalid Days, cannot set to expired.'
                ]
            ]
        ];

        if (!$this->validate($form_rules)) {
            return redirect()->back()->withInput()->with('msgDanger', 'Failed, check the form');
        } else {
            $code = random_string('alnum', 6);
            $codeHash = create_password($code, false);
            $unlimited = $this->request->getPost('unlimited') ? 1 : 0;
            $referral_code = [
                'code' => $codeHash,
                'Referral' => $code,
                'level' => $accLevel1,
                'set_saldo' => ($saldo < 1 ? 0 : $saldo),
                'unlimited' => $unlimited,
                'created_by' => session('unames'),
                'acc_expiration' => $accExpire
            ];
            if ($unlimited) {
                // Never runs out: highest int saldo + far-future expiry.
                $referral_code['set_saldo'] = 2147483647;
                $referral_code['acc_expiration'] = '2099-12-31 23:59:59';
            }
            $mCode = new CodeModel();
            $ids = $mCode->insert($referral_code, true);
            if ($ids) {
                $msg = "Referral : $code";
            /*$code = random_string('alnum', 6);
            $darkcode = (" $code");/*For Updating 6 Digit of Code*/
            //$codeHash = create_password($code, false);/*Its Encrypting the Referral Codes by Hashing Method*/
            /*$referral_code = [
                'code' => $darkcode,/*$codeHash,//it used to update Hashed Refferal Code in Database*//*
                'set_saldo' => ($saldo < 1 ? 0 : $saldo),
                'created_by' => session('unames')
            ];
            $mCode = new CodeModel();
            $ids = $mCode->insert($referral_code, true);
            if ($ids) {
                $msg = "Referral : $code";*/
                return redirect()->back()->with('msgSuccess', $msg);
            }
        }
    }

  
    //public function alterUser(){
      //  echo 'hello';
       //  $model = new userModel();
    
      //  $data=$model->where('id_users !=', 1)->delete();
  //  print_r($data);
  //   return redirect()->back()->with('msgSuccess', 'success');
  //  }
        
    

    public function api_get_users()
    {
        // API for DataTables
        $model = $this->model;
        return $model->API_getUser();
    }

    public function manage_users()
    {
        $user  = $this->user;
        if ($user->level != 1)
            return redirect()->to('dashboard')->with('msgWarning', 'Access Denied!');

        $model = $this->model;
        $validation = Services::validation();
        $data = [
            'title' => 'Users',
            'user' => $user,
            'user_list' => $model->getUserList(),
            'time' => $this->time,
            'validation' => $validation
        ];
        return view('Admin/users', $data);
    }

    public function user_delete($userid = false)
    {
        $model = new userModel();
        $data=$model->where('id_users =', $userid)->delete();
        return redirect()->back()->with('msgSuccess', 'success');
    }
    
    public function user_edit($userid = false)
    {
        $user = $this->user;
        if ($user->level != 1)
            return redirect()->to('dashboard')->with('msgWarning', 'Access Denied!');

        if ($this->request->getPost())
            return $this->user_edit_action();

        $model = $this->model;
        $validation = Services::validation();

        $data = [
            'title' => 'Settings',
            'user' => $user,
            'target' => $model->getUser($userid),
            'user_list' => $model->getUserList(),
            'time' => $this->time,
            'validation' => $validation,
        ];
        return view('Admin/user_edit', $data);
    }

    private function user_edit_action()
    {
        $model = $this->model;
        $userid = $this->request->getPost('user_id');

        $target = $model->getUser($userid);
        if (!$target) {
            $msg = "User no longer exists.";
            return redirect()->to('dashboard')->with('msgDanger', $msg);
        }

        $username = $this->request->getPost('username');

        $form_rules = [
            'username' => [
                'label' => 'username',
                'rules' => "required|min_length[4]|max_length[25]|is_unique[users.username,username,$target->username]",
                'errors' => [
                    'is_unique' => 'The {field} has taken by other.'
                ]
            ],
            'fullname' => [
                'label' => 'name',
                'rules' => 'permit_empty|min_length[4]|max_length[155]',
                'errors' => [
                    'alpha_space' => 'The {field} only allow alphabetical characters and spaces.'
                ]
            ],
            'level' => [
                'label' => 'roles',
                'rules' => 'required|numeric|in_list[1,2,3]',
                'errors' => [
                    'in_list' => 'Invalid {field}.'
                ]
            ],
            'status' => [
                'label' => 'status',
                'rules' => 'required|numeric|in_list[1,2,3]',
                'errors' => [
                    'in_list' => 'Invalid {field} account.'
                ]
            ],
            'saldo' => [
                'label' => 'saldo',
                'rules' => 'permit_empty|numeric|max_length[11]|greater_than_equal_to[0]',
                'errors' => [
                    'greater_than_equal_to' => 'Invalid currency, cannot set to minus.'
                ]
            ],
            'uplink' => [
                'label' => 'uplink',
                'rules' => 'required|is_not_unique[users.username,username,]',
                'errors' => [
                    'is_not_unique' => 'Uplink not registered anymore.'
                ]
            ],
            'expiration' => [
                'label' => 'expiration',
                'rules' => 'required|min_length[4]|max_length[155]',
                'errors' => [
                    'is_not_unique' => 'Expiration not registered anymore.'
                ]
            ],
            'email' => [
                'label' => 'email',
                'rules' => 'required|min_length[4]|max_length[155]',
                'errors' => [
                    'is_unique' => 'Email not registered anymore.'
                ]
            ],
        ];

        if (!$this->validate($form_rules)) {
            return redirect()->back()->withInput()->with('msgDanger', 'Something wrong! Please check the form');
        } else {
            $fullname = $this->request->getPost('fullname');
            $level = $this->request->getPost('level');
            $status = $this->request->getPost('status');
            $saldo = $this->request->getPost('saldo');
            $uplink = $this->request->getPost('uplink');
            $expiration = $this->request->getPost('expiration');
            $email = $this->request->getPost('email');
            $data_update = [
                'username' => $username,
                'fullname' => esc($fullname),
                'level' => $level,
                'status' => $status,
                'saldo' => (($saldo < 1) ? 0 : $saldo),
                'uplink' => $uplink,
                'expiration_date' => $expiration,
                'email' => $email
            ];

            $update = $model->update($userid, $data_update);
            if ($update) {
                return redirect()->back()->with('msgSuccess', "Successfuly update $target->username.");
            }
        }
    }

    public function settings()
    {
        $user = $this->user;

        // The floating Telegram button opens settings?tg=1#telegram. The user
        // simply pastes the Chat ID shown by the bot; no code copying needed.
        if ($this->request->getPost('telegram_chat_form'))
            return $this->telegram_link_chat();
        if (($user->level == 1) || ($user->level == 2)) 
        {
            if ($this->request->getPost('password_form'))
                return $this->passwd_act();
        }
            /*if ($this->request->getPost('fullname_form'))
                return $this->fullname_act();*/
                if ($this->request->getPost('email_form'))
                return $this->email_act();
        $user = $this->user;
        $validation = Services::validation();

        helper('telegram');
        $db = db_connect();
        telegram_ensure_schema($db);
        $telegramLink = $db->table('telegram_links')
            ->where('id_users', (int) $user->id_users)
            ->get()
            ->getRow();

        $data = [
            'title' => 'Settings',
            'user' => $user,
            'time' => $this->time,
            'validation' => $validation,
            'tg_link' => $telegramLink,
            'tg_bot' => \App\Libraries\TelegramApi::envValue('TELEGRAM_BOT_USERNAME', 'SRCWALA1_KEY_bot'),
        ];
        return view('User/settings', $data);
    }

    /**
     * Open the bot with a one-time deep-link code so the user only has to
     * press Start. The webhook links the chat automatically.
     */
    public function telegram_auto_link()
    {
        if (! session()->get('userid')) {
            return redirect()->to('login');
        }

        helper('telegram');

        $bot = \App\Libraries\TelegramApi::envValue('TELEGRAM_BOT_USERNAME', 'SRCWALA1_KEY_bot');
        $api = new \App\Libraries\TelegramApi();

        if (! $api->isConfigured()) {
            return redirect()->back()
                ->with('tg_msg_type', 'danger')
                ->with('tg_msg', 'Telegram bot server par set nahi hai.');
        }

        $db = db_connect();
        telegram_ensure_schema($db);

        try {
            $link = telegram_create_link_code($db, (int) $this->user->id_users);
        } catch (\Throwable $e) {
            log_message('error', 'Could not create Telegram link code: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()
                ->with('tg_msg_type', 'danger')
                ->with('tg_msg', 'Link code nahi ban paya. Dobara try karo.');
        }

        return redirect()->to('https://t.me/' . rawurlencode($bot) . '?start=' . $link['code']);
    }

    /**
     * Link this panel account to a Telegram chat by its numeric Chat ID.
     *
     * The bot must be able to message the chat (the user has to press /start
     * once), which is why we send a confirmation before saving the link.
     */
    private function telegram_link_chat()
    {
        helper('telegram');

        $chatId = trim((string) $this->request->getPost('telegram_chat_id'));

        if (! preg_match('/^[0-9]{5,20}$/', $chatId)) {
            return redirect()->back()
                ->with('tg_msg_type', 'danger')->with('tg_msg', 'Telegram Chat ID sirf numbers me hona chahiye.');
        }

        $api = new \App\Libraries\TelegramApi();

        if (! $api->isConfigured()) {
            return redirect()->back()
                ->with('tg_msg_type', 'danger')->with('tg_msg', 'Telegram bot is not configured on the server.');
        }

        // Only private chats can be linked, and the chat must exist.
        $chat = $api->getChat($chatId);
        if (empty($chat['ok']) || (string) ($chat['result']['type'] ?? '') !== 'private') {
            return redirect()->back()
                ->with('tg_msg_type', 'danger')->with('tg_msg', 'Chat ID valid nahi hai. Pehle bot kholo aur Start dabao, phir Chat ID daalo.');
        }

        $user       = $this->user;
        $db         = db_connect();
        $now        = date('Y-m-d H:i:s');

        telegram_ensure_schema($db);

        $db->transBegin();

        try {
            // One Telegram chat ↔ one panel account.
            $db->table('telegram_links')->where('telegram_id', $chatId)->delete();
            $db->table('telegram_links')->where('id_users', (int) $user->id_users)->delete();

            $db->table('telegram_links')->insert([
                'telegram_id'  => $chatId,
                'id_users'     => (int) $user->id_users,
                'username'     => (string) $user->username,
                'linked_at'    => $now,
                'fail_count'   => 0,
                'last_fail_at' => null,
                'last_text'    => null,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);

            // Old one-time codes are no longer needed.
            $db->table('telegram_link_codes')->where('id_users', (int) $user->id_users)->delete();

            if (! $db->transStatus()) {
                throw new \RuntimeException('Telegram link transaction failed');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Could not save Telegram chat link: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()
                ->with('tg_msg_type', 'danger')->with('tg_msg', 'Telegram link save nahi hua. Please try again.');
        }

        $sent = $api->sendMessage(
            $chatId,
            "✅ <b>ACCOUNT LINKED</b>\n"
            . "━━━━━━━━━━━━━━━━━━━━\n"
            . '👤 Panel user: <b>' . esc($user->username) . "</b>\n"
            . "⚡ <b>KAMLESH VIP PANEL</b>\n"
            . "━━━━━━━━━━━━━━━━━━━━\n"
            . "Ab seedha likho: <i>1 din ka key 10 logo ke liye</i>"
        );

        if (empty($sent['ok'])) {
            // The bot cannot message this chat yet, so the link would be dead.
            $db->table('telegram_links')->where('telegram_id', $chatId)->delete();

            return redirect()->back()
                ->with('tg_msg_type', 'danger')->with('tg_msg', 'Bot is chat ko message nahi bhej paya. Pehle bot kholo aur Start dabao, phir Chat ID daalo.');
        }

        return redirect()->back()
            ->with('tg_msg_type', 'success')->with('tg_msg', 'Telegram link ho gaya. Ab bot se key bana sakte ho.');
    }
        
    public function lib()
    {
        $user  = $this->user;
        if ($user->level == 1) 
        {
            if ($this->request->getPost('lib_form'))
                return $this->lib();
        }
        $user = $this->user;
        $validation = Services::validation();
        $data = [
            'title' => 'lib',
            'user' => $user,
            'time' => $this->time,
            'validation' => $validation
        ];
        return view('Admin/lib', $data);
    }
        
    public function Server()
    {
        $user = $this->user;
        if (($user->level == 1) || ($user->level == 2)) 
        {
        
        if ($this->request->getPost('modname_form'))
            
            return $this->modname_act();
            
        if ($this->request->getPost('status_form'))
            return $this->status_act();
        }
        if ($user->level == 1)
        {
        if ($this->request->getPost('feature_form'))
            return $this->feature_act();
        if ($this->request->getPost('password_form'))
            return $this->passwd_act();
        }
        if (($user->level == 1) || ($user->level == 2)) 
        {
        if ($this->request->getPost('_ftext'))
            return $this->_ftext_act();

        if ($this->request->getPost('fullname_form'))
            return $this->fullname_act();

        }
        $user = $this->user;
        
        $validation = Services::validation();
        $data = [
            'title' => 'Server',
            'user' => $user,
            'time' => $this->time,
            'validation' => $validation
        ];
        
        //==================================Mod Name======================//
        
        $id = 1;
	    
	    $model= new Server();
	    
	    $data['row'] = $model->where('id',$id)->first();
	    
	     if (($user->level == 1) || ($user->level == 2)){
		return view('Server/Server',$data);
	     }
	     else {
	         
	         return redirect()->to('dashboard')->with('msgWarning','Access Denied');
	     }
    }
    
    public function Profile()
    {
        $user = $this->user;
        if ($user->level == 1)
        {
        
        if ($this->request->getPost('modname_form'))
            
            return $this->modname_act();
            
        if ($this->request->getPost('status_form'))
            return $this->status_act();
        }
        
        if ($this->request->getPost('password_form'))
            return $this->passwd_act();
            
        if ($user->level == 1)
        {
        
            if ($this->request->getPost('_ftext'))
            return $this->_ftext_act();
        }
          

        if ($this->request->getPost('fullname_form'))
            return $this->fullname_act();

        $user = $this->user;
        
        $model = $this->model;
        $validation = Services::validation();
        $data = [
            'title' => 'Users',
            'user' => $user,
            'user_list' => $model->getUserList(),
            'time' => $this->time,
            'validation' => $validation
        ];
        
        //==================================Mod Name======================//
        
        $id = 1;
	    
	    $model= new Server();
	    
	    $data['row'] = $model->where('id',$id)->first();
	    
	
		return view('Profile/Profile',$data);
	
		
		//==================================Mod Status======================//
	   
		
		
    }
    
        public function Pic()
    {
        $model= new Server();
            $user = $this->user;
    $id = 1;
            $validation = Services::validation();
        $data = [
            'title' => 'Profile',
            'user' => $user,
            'time' => $this->time,
            'validation' => $validation
        ];
        

	    $data['row'] = $model->where('id',$id)->first();
	     if ($user->level == 1){
		return view('Pic/Pic',$data);
	     }
	     else {
	         
	         return redirect()->to('dashboard')->with('msgWarning','Access Deniend');
	     }
		
		
		//==================================Mod Status======================//
	   
		
		
    }
    
    private function _ftext_act()
    {
        $id = 1;
	    $model= new _ftext();
	    $myinput = $this->request->getPost('_ftext');
	    $status = $this->request->getPost('_ftextr');
	    $wow = '';
	if($status == "Safe"){
            $wow .= "Safe";
        }else{
            $wow .= "Anti-Cheat is High..!!";
        }
      $data = ['_ftext' => $myinput,'_status' => $wow];
	    $model->update($id,$data);
	    return redirect()->back()->with('msgSuccess', 'Successfuly Changed Mod Floating And Status.');
    }
    
    private function status_act()
    {
        $id = 1;
	    $model= new onoff();
	    $myinput = $this->request->getPost('myInput');
	    $wow = '';
	    if(isset($_POST['radios']) && $_POST['radios'] == 'on') 
        {
            $wow .= "on";
        }
        else
        {
            $wow .= "off";
        }
	    $data = [
	        'status' => $wow,
    	    'myinput' => $myinput
	    ];
	    $model->update($id, $data);
	    return redirect()->back()->with('msgSuccess', 'Mod Status Successfuly Changed.');
    }
    
    private function modname_act()
    {
        $id = 1;
	    $model= new Server();
	    $new_modname = $this->request->getPost('modname');
	    $data = ['modname' => $new_modname];
	    $model->update($id,$data);
	    return redirect()->back()->with('msgSuccess', 'Mod Name Successfuly Changed.');
    }
    
    private function feature_act()
    {
        $id = 1;
	    $model = new Feature();
//=================================================//
	    if(isset($_POST['ESP']) && $_POST['ESP'] == 'on') 
        {
            $new_espvalue = "on";
        }
        else
        {
            $new_espvalue = "off";
        }
//=================================================//
	    if(isset($_POST['Item']) && $_POST['Item'] == 'on') 
        {
            $new_Itemvalue = "on";
        }
        else
        {
            $new_Itemvalue = "off";
        }
//=================================================//
	    if(isset($_POST['AIM']) && $_POST['AIM'] == 'on') 
        {
            $new_aimvalue = "on";
        }
        else
        {
            $new_aimvalue = "off";
        }
//=================================================//
	    if(isset($_POST['SilentAim']) && $_POST['SilentAim'] == 'on') 
        {
            $new_SilentAimvalue = "on";
        }
        else
        {
            $new_SilentAimvalue = "off";
        }
//=================================================//
	    if(isset($_POST['BulletTrack']) && $_POST['BulletTrack'] == 'on') 
        {
            $new_BulletTrackvalue = "on";
        }
        else
        {
            $new_BulletTrackvalue = "off";
        }
//=================================================//
	    if(isset($_POST['Memory']) && $_POST['Memory'] == 'on') 
        {
            $new_Memoryvalue = "on";
        }
        else
        {
            $new_Memoryvalue = "off";
        }
//=================================================//
	    if(isset($_POST['Floating']) && $_POST['Floating'] == 'on') 
        {
            $new_Floatingvalue = "on";
        }
        else
        {
            $new_Floatingvalue = "off";
        }
//=================================================//
	    if(isset($_POST['Setting']) && $_POST['Setting'] == 'on') 
        {
            $new_Settingvalue = "on";
        }
        else
        {
            $new_Settingvalue = "off";
        }
//=================================================//
	    $data = [
    	    'ESP' => $new_espvalue,
    	    'Item' => $new_Itemvalue,
    	    'SilentAim' => $new_SilentAimvalue,
    	    'AIM' => $new_aimvalue,
    	    'BulletTrack' => $new_BulletTrackvalue,
    	    'Memory' => $new_Memoryvalue,
    	    'Floating' => $new_Floatingvalue,
    	    'Setting' => $new_Settingvalue
	    ];
	    $model->update($id,$data);
	    return redirect()->back()->with('msgSuccess', 'Mod Feature Stats Changed.');
    }
    
    private function passwd_act()
    {
        $current = $this->request->getPost('current');
        $password = $this->request->getPost('password');
        $user = $this->user;
        $currHash = create_password($current, false);
        $validation = Services::validation();
        if (!password_verify($currHash, $user->password)) {
            $msg = "Wrong current password.";
            $validation->setError('current', $msg);
        } elseif ($current == $password) {
            $msg = "Nothing to change.";
            $validation->setError('password', $msg);
        }

        $form_rules = [
            'current' => [
                'label' => 'current',
                'rules' => 'required|min_length[6]|max_length[45]',
            ],
            'password' => [
                'label' => 'password',
                'rules' => 'required|min_length[6]|max_length[45]',
            ],
            'password2' => [
                'label' => 'confirm',
                'rules' => 'required|min_length[6]|max_length[45]|matches[password]',
                'errors' => [
                    'matches' => '{field} not match, check the {field}.'
                ]
            ],
        ];

        if (!$this->validate($form_rules)) {
            return redirect()->back()->withInput()->with('msgDanger', 'Something wrong! Please check the form');
        } elseif($this->validate($form_rules)) {
            $newPassword = create_password($password);
            if (isset($newPassword)) {
        include('conn.php');
        $CompName = "PROBOT FREE OFFICIAL";
        $this->userid = session()->userid;
        $this->model = new UserModel();
        $this->user = $this->model->getUser($this->userid);
        $user = $this->user;
        $username = getName($user);
        date_default_timezone_set('Asia/Calcutta');
        $timestamp = date('d/m/Y h:i:sa');
        $server = $_SERVER['HTTP_HOST'];
        $result = mysqli_query($conn,"SELECT * FROM users WHERE id_users='" . $this->userid . "'");
        $row= mysqli_fetch_array($result);
 
        if($row)
        {
            $emailId = $row['email'];
            $token = md5($emailId).rand(10,9999);
            $format = mktime(date("h"), date("i")+10, date("s"), date("m"), date("d"), date("Y"));
            $expDate = date("Y-m-d H:i:s", $format);
            $update = mysqli_query($conn,"UPDATE users set reset_link_token='" . $token . "' ,exp_date='" . $expDate . "' WHERE id_users='" . $this->userid . "'");
            $link = "<a class='btn btn-copy' href='https://".$server."/verify_pass?key=".$newPassword."&mail=".$emailId."&token=".$token."' style='text-align:center;width: 60px;font-size:16px'>Change Password</a>";
            $email = \Config\Services::email();
            $email->setFrom('noreply@probotfree.store', ' 𝗣𝗥𝗢𝗕𝗢𝗧 𝗙𝗥𝗘𝗘 𝗢𝗙𝗙𝗜𝗖𝗜𝗔𝗟');
            $email->setTo($emailId);
            $email->setSubject("[$server]✔ Password Change Request at $timestamp");
            $email->setMessage("<p>Hello...!</p>
        
            <p>You have been requested to change Password at [$server] for [$username] on [$timestamp].</p>
            <p>Please, Click on the following link to change your Account's Password.</p>
            <p>This Mail Can only Valid upto 10 minutes. If you are not requested for password change then contact Panel owner.</p>
         
            '".$link."'");
            $email->send();
            }
         }
            //$this->model->update(session('userid'), ['password' => $newPassword]);
            return redirect()->back()->with('msgSuccess', 'Password Change Request Sent.');
        }
    }
    
    public function verify_pass()
    {
        $user  = $this->user;
        $data = [
            'title' => 'verify_pass',
            'user' => $user,
            'time' => $this->time
        ];
        return view('User/verify_pass', $data);
    }
    
     private function email_act()
    {
        $user = $this->user;
        $newEmail = $this->request->getPost('email');

        if ($user->email == $newEmail) {
            $validation = Services::validation();
            $msg = "Nothing to change.";
            $validation->setError('email', $msg);
        }

        $form_rules = [
            'email' => [
                'label' => 'email',
                'rules' => 'required|min_length[4]|max_length[155]',
                'errors' => [
                    'is_unique' => 'Email not registered anymore.'
                ]
            ]
        ];

        if (!$this->validate($form_rules)) {
            return redirect()->back()->withInput()->with('msgDanger', 'Failed! Please check the form');
        } else {
            $this->model->update(session('userid'), ['email' => esc($newEmail)]);
            return redirect()->back()->with('msgSuccess', 'Account Detail Successfuly Changed.');
        }
    }


    private function fullname_act()
    {
        $user = $this->user;
        $newName = $this->request->getPost('fullname');

        if ($user->fullname == $newName) {
            $validation = Services::validation();
            $msg = "Nothing to change.";
            $validation->setError('fullname', $msg);
        }

        $form_rules = [
            'fullname' => [
                'label' => 'name',
                'rules' => 'required|alpha_space|min_length[4]|max_length[155]',
                'errors' => [
                    'alpha_space' => 'The {field} only allow alphabetical characters and spaces.'
                ]
            ]
        ];

        if (!$this->validate($form_rules)) {
            return redirect()->back()->withInput()->with('msgDanger', 'Failed! Please check the form');
        } else {
            $this->model->update(session('userid'), ['fullname' => esc($newName)]);
            return redirect()->back()->with('msgSuccess', 'Account Detail Successfuly Changed.');
        }
    }
}