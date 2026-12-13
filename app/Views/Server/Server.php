<?php
include('conn.php');
include('mail.php');

// for maintainece mode
$sql1 ="select * from onoff where id=1";
$result1 = mysqli_query($conn, $sql1);
$userDetails1 = mysqli_fetch_assoc($result1);

// for ftext and status
$sql2 ="select * from _ftext where id=1";
$result2 = mysqli_query($conn, $sql2);
$userDetails2 = mysqli_fetch_assoc($result2);

// for Features Status
$sql3 = "SELECT * FROM \"Feature\" WHERE id=1";
$result3 = mysqli_query($conn, $sql3);
$ModFeatureStatus = mysqli_fetch_assoc($result3);

?>

<?= $this->extend('Layout/Starter') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
<style>
    body {
      background: linear-gradient(135deg, #6441A5, #2a0845);
      background-size: 400% 400%;
      animation: gradient 15s ease infinite;
      min-height: 100vh;
    }
    
    @keyframes gradient {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    
    .admin-card {
      border: none;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
      background: rgba(255, 255, 255, 0.9);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      transition: all 0.3s ease;
      height: 100%;
      margin-bottom: 20px;
    }
    
    .admin-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
    }
    
    .admin-card .card-header {
      background: linear-gradient(45deg, #4e73df, #224abe);
      color: white !important;
      border-bottom: none;
      padding: 20px !important;
      position: relative;
      overflow: hidden;
      font-weight: 600;
      font-size: 1.2rem;
    }
    
    .admin-card .card-header::after {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
      opacity: 0;
      transition: opacity 0.5s;
    }
    
    .admin-card:hover .card-header::after {
      opacity: 1;
    }
    
    .admin-card .card-body {
      padding: 25px;
    }
    
    .form-control, .form-select {
      border-radius: 50px;
      padding: 12px 20px;
      border: 1px solid rgba(0, 0, 0, 0.1);
      background-color: rgba(255, 255, 255, 0.8);
      transition: all 0.3s ease;
      margin-bottom: 5px;
    }
    
    .form-control:focus, .form-select:focus {
      border-color: #4e73df;
      box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
      transform: translateY(-2px);
    }
    
    .input-group-text {
      border-radius: 50px 0 0 50px;
      border: 1px solid rgba(0, 0, 0, 0.1);
      background-color: #4e73df;
      color: white;
    }
    
    .input-group .form-control {
      border-radius: 0 50px 50px 0;
    }
    
    .form-label {
      font-weight: 600;
      color: #4e73df;
      margin-bottom: 0.5rem;
      margin-left: 10px;
    }
    
    .btn-admin-primary {
      background: linear-gradient(45deg, #4e73df, #224abe);
      color: white;
      border: none;
      border-radius: 50px;
      padding: 12px 30px;
      font-weight: 600;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 15px rgba(78, 115, 223, 0.3);
      transition: all 0.3s ease;
    }
    
    .btn-admin-warning {
      background: linear-gradient(45deg, #f6c23e, #dda20a);
      color: white;
      border: none;
      border-radius: 50px;
      padding: 12px 30px;
      font-weight: 600;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 15px rgba(246, 194, 62, 0.3);
      transition: all 0.3s ease;
    }
    
    .btn-admin-success {
      background: linear-gradient(45deg, #1cc88a, #13855c);
      color: white;
      border: none;
      border-radius: 50px;
      padding: 12px 30px;
      font-weight: 600;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 15px rgba(28, 200, 138, 0.3);
      transition: all 0.3s ease;
    }
    
    .btn-admin-primary:hover, .btn-admin-warning:hover, .btn-admin-success:hover {
      transform: translateY(-2px);
      color: white;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
    }
    
    .btn-admin-primary:hover {
      background: linear-gradient(45deg, #224abe, #4e73df);
    }
    
    .btn-admin-warning:hover {
      background: linear-gradient(45deg, #dda20a, #f6c23e);
    }
    
    .btn-admin-success:hover {
      background: linear-gradient(45deg, #13855c, #1cc88a);
    }
    
    .section-title {
      font-size: 2rem;
      font-weight: 700;
      color: white;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
      margin-bottom: 30px;
      text-align: center;
    }
    
    /* Switch styling */
    .switch {
      position: relative;
      display: inline-block;
      width: 60px;
      height: 34px;
      margin-left: 15px;
    }
    
    .switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }
    
    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .slider:before {
      position: absolute;
      content: "";
      height: 26px;
      width: 26px;
      left: 4px;
      bottom: 4px;
      background-color: white;
      transition: .4s;
      box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    
    input:checked + .slider {
      background-color: #4e73df;
    }
    
    input:focus + .slider {
      box-shadow: 0 0 1px #4e73df;
    }
    
    input:checked + .slider:before {
      transform: translateX(26px);
    }
    
    .slider.round {
      border-radius: 34px;
    }
    
    .slider.round:before {
      border-radius: 50%;
    }
    
    .hacks {
      display: flex;
      align-items: center;
      font-weight: 600;
      color: #4e73df;
      margin: 10px 0;
    }
    
    .current-value {
      color: #6c757d;
      font-size: 0.9rem;
      font-style: italic;
      margin-left: 5px;
    }
</style>

<div class="container py-4 animate__animated animate__fadeIn">
    <h2 class="section-title mb-4"><i class="bi bi-server me-2"></i>Server Management</h2>
    <div class="row">
        <div class="col-lg-12 mb-4">
            <?= $this->include('Layout/msgStatus') ?>
        </div>
<!----><!----><!----><!----><!----><!----><!----><!----><!----><!---->
     <?php if($user->level != 2) : ?>
     <div class="col-lg-6">
        <div class="admin-card animate__animated animate__fadeInLeft">
            <div class="card-header">
                <i class="bi bi-gear-fill me-2"></i> Server Based Mod
            </div>
            <div class="card-body">
                <?= form_open() ?>
                <input type="hidden" name="status_form" value="1">
                <div class="mb-4">
                    <label for="status" class="form-label">Maintenance Mode <span class="current-value">(Current: <?= $userDetails1['status'] ?>)</span></label>
                    <div class="mb-3">
                        <label id="esp" class="hacks">
                            <i class="bi bi-tools me-2"></i> Maintenance Mode
                            <div class="switch">
                                <input type="checkbox" name="radios" id="radio" value="on" <?php if ($userDetails1['status'] == "on"){?> checked="checked" <?php } ?>>
                                <span class="slider round"/>
                            </div>
                        </label>
                    </div>
                    
                    <label for="modname" class="form-label">Offline Message <span class="current-value">(Current: <?= $userDetails1['myinput'] ?>)</span></label>
                    <div class="input-group mb-3">
                        <span class="input-group-text">
                            <i class="bi bi-chat-dots-fill"></i>
                        </span>
                        <textarea class="form-control" placeholder="Server is Under Maintenance" name="myInput" id="myInput" rows="2"><?= $userDetails1['myinput'] ?></textarea>
                    </div>
                    <?php if ($validation->hasError('modname')) : ?>
                        <small class="text-danger ms-2"><?= $validation->getError('modname') ?></small>
                    <?php endif; ?>
                </div>
                <div class="form-group text-center">
                    <button type="submit" class="btn-admin-primary">
                        <i class="bi bi-check-circle me-2"></i> Update Settings
                    </button>
                </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <!----><!----><!----><!----><!----><!----><!----><!---->
    <div class="col-lg-6">
        <div class="admin-card animate__animated animate__fadeInRight">
            <div class="card-header">
                <i class="bi bi-puzzle-fill me-2"></i> Mod Features
            </div>
            <div class="card-body">
                <?= form_open() ?>
                <input type="hidden" name="feature_form" value="1">
                        <div class="mb-4">
                            <h5 class="text-primary mb-3">Feature Status Control</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="card p-3 mb-3 rounded-3 shadow-sm">
                                        <label id="ESP" class="hacks">
                                            <i class="bi bi-eye-fill me-2"></i> ESP
                                            <div class="switch">
                                                <input type="checkbox" name="ESP" id="ESP" value="on" <?php if ($ModFeatureStatus['ESP'] == "on"){?> checked="checked" <?php } ?>>
                                                <span class="slider round"/>
                                            </div>
                                        </label>
                                        <small class="text-muted mt-1">Current: <span class="badge <?= $ModFeatureStatus['ESP'] == 'on' ? 'bg-success' : 'bg-secondary' ?>"><?= $ModFeatureStatus['ESP'] ?></span></small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card p-3 mb-3 rounded-3 shadow-sm">
                                        <label id="Item" class="hacks">
                                            <i class="bi bi-box-fill me-2"></i> Items
                                            <div class="switch">
                                                <input type="checkbox" name="Item" id="Item" value="on" <?php if ($ModFeatureStatus['Item'] == "on"){?> checked="checked" <?php } ?>>
                                                <span class="slider round"/>
                                            </div>
                                        </label>
                                        <small class="text-muted mt-1">Current: <span class="badge <?= $ModFeatureStatus['Item'] == 'on' ? 'bg-success' : 'bg-secondary' ?>"><?= $ModFeatureStatus['Item'] ?></span></small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card p-3 mb-3 rounded-3 shadow-sm">
                                        <label id="AIM" class="hacks">
                                            <i class="bi bi-bullseye me-2"></i> AIM
                                            <div class="switch">
                                                <input type="checkbox" name="AIM" id="AIM" value="on" <?php if ($ModFeatureStatus['AIM'] == "on"){?> checked="checked" <?php } ?>>
                                                <span class="slider round"/>
                                            </div>
                                        </label>
                                        <small class="text-muted mt-1">Current: <span class="badge <?= $ModFeatureStatus['AIM'] == 'on' ? 'bg-success' : 'bg-secondary' ?>"><?= $ModFeatureStatus['AIM'] ?></span></small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card p-3 mb-3 rounded-3 shadow-sm">
                                        <label id="SilentAim" class="hacks">
                                            <i class="bi bi-crosshair me-2"></i> Silent Aim
                                            <div class="switch">
                                                <input type="checkbox" name="SilentAim" id="SilentAim" value="on" <?php if ($ModFeatureStatus['SilentAim'] == "on"){?> checked="checked" <?php } ?>>
                                                <span class="slider round"/>
                                            </div>
                                        </label>
                                        <small class="text-muted mt-1">Current: <span class="badge <?= $ModFeatureStatus['SilentAim'] == 'on' ? 'bg-success' : 'bg-secondary' ?>"><?= $ModFeatureStatus['SilentAim'] ?></span></small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card p-3 mb-3 rounded-3 shadow-sm">
                                        <label id="BulletTrack" class="hacks">
                                            <i class="bi bi-lightning-fill me-2"></i> Bullet Track
                                            <div class="switch">
                                                <input type="checkbox" name="BulletTrack" id="BulletTrack" value="on" <?php if ($ModFeatureStatus['BulletTrack'] == "on"){?> checked="checked" <?php } ?>>
                                                <span class="slider round"/>
                                            </div>
                                        </label>
                                        <small class="text-muted mt-1">Current: <span class="badge <?= $ModFeatureStatus['BulletTrack'] == 'on' ? 'bg-success' : 'bg-secondary' ?>"><?= $ModFeatureStatus['BulletTrack'] ?></span></small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card p-3 mb-3 rounded-3 shadow-sm">
                                        <label id="Memory" class="hacks">
                                            <i class="bi bi-cpu-fill me-2"></i> Memory
                                            <div class="switch">
                                                <input type="checkbox" name="Memory" id="Memory" value="on" <?php if ($ModFeatureStatus['Memory'] == "on"){?> checked="checked" <?php } ?>>
                                                <span class="slider round"/>
                                            </div>
                                        </label>
                                        <small class="text-muted mt-1">Current: <span class="badge <?= $ModFeatureStatus['Memory'] == 'on' ? 'bg-success' : 'bg-secondary' ?>"><?= $ModFeatureStatus['Memory'] ?></span></small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card p-3 mb-3 rounded-3 shadow-sm">
                                        <label id="Floating" class="hacks">
                                            <i class="bi bi-chat-text-fill me-2"></i> Floating Texts
                                            <div class="switch">
                                                <input type="checkbox" name="Floating" id="Floating" value="on" <?php if ($ModFeatureStatus['Floating'] == "on"){?> checked="checked" <?php } ?>>
                                                <span class="slider round"/>
                                            </div>
                                        </label>
                                        <small class="text-muted mt-1">Current: <span class="badge <?= $ModFeatureStatus['Floating'] == 'on' ? 'bg-success' : 'bg-secondary' ?>"><?= $ModFeatureStatus['Floating'] ?></span></small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card p-3 mb-3 rounded-3 shadow-sm">
                                        <label id="Setting" class="hacks">
                                            <i class="bi bi-gear-fill me-2"></i> Setting
                                            <div class="switch">
                                                <input type="checkbox" name="Setting" id="Setting" value="on" <?php if ($ModFeatureStatus['Setting'] == "on"){?> checked="checked" <?php } ?>>
                                                <span class="slider round"/>
                                            </div>
                                        </label>
                                        <small class="text-muted mt-1">Current: <span class="badge <?= $ModFeatureStatus['Setting'] == 'on' ? 'bg-success' : 'bg-secondary' ?>"><?= $ModFeatureStatus['Setting'] ?></span></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group text-center">
                            <button type="submit" class="btn-admin-primary">
                                <i class="bi bi-check-circle me-2"></i> Update Features
                            </button>
                        </div>
                    <?= form_close() ?>
                </div>
        </div>
    </div>
    <!----><!----><!----><!----><!----><!----><!----><!----><!----><!---->
    <div class="col-lg-12">
        <div class="admin-card animate__animated animate__fadeInUp">
            <div class="card-header">
                <i class="bi bi-pencil-square me-2"></i> Change Mod Name
            </div>
            <div class="card-body">
                <?= form_open() ?>
                <input type="hidden" name="modname_form" value="1">
                <div class="mb-4">
                    <label for="modname" class="form-label">Mod Name <span class="current-value">(Current: <?= $row['modname'] ?>)</span></label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-tag-fill"></i>
                        </span>
                        <input type="text" name="modname" id="modname" class="form-control" placeholder="Enter your new mod name" value="<?= old('modname') ?>" REQUIRED>
                    </div>
                    <?php if ($validation->hasError('modname')) : ?>
                        <small class="text-danger ms-2 mt-1"><?= $validation->getError('modname') ?></small>
                    <?php endif; ?>
                </div>
                <div class="form-group text-center">
                    <button type="submit" class="btn-admin-warning">
                        <i class="bi bi-check-circle me-2"></i> Update Mod Name
                    </button>
                </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
    <!----><!----><!----><!----><!----><!----><!----><!----><!----><!---->
    <div class="col-lg-12">
        <div class="admin-card animate__animated animate__fadeInUp">
            <div class="card-header">
                <i class="bi bi-chat-square-text-fill me-2"></i> Change Floating Text
            </div>
            <div class="card-body">
                <?= form_open() ?>
                <input type="hidden" name="_ftext" value="1">
                
                <div class="mb-4">
                    <label for="status" class="form-label">Mod Status <span class="current-value">(Current: <?= $userDetails2['_status'] ?>)</span></label>
                    <div class="mb-3">
                        <label id="esp" class="hacks">
                            <i class="bi bi-shield-fill-check me-2"></i> Safe Mode
                            <div class="switch">
                                <input type="checkbox" name="_ftextr" id="_ftextr" value="Safe" <?php if ($userDetails2['_status'] == "Safe"){?> checked="checked" <?php } ?>>
                                <span class="slider round"/>
                            </div>
                        </label>
                    </div>
                    
                    <label for="_ftext" class="form-label">Floating Text <span class="current-value">(Current: <?= $userDetails2['_ftext'] ?>)</span></label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-chat-text-fill"></i>
                        </span>
                        <input type="text" name="_ftext" id="_ftext" class="form-control" placeholder="Give Feedback Else Key Removed!" value="<?= old('_ftext') ?>" REQUIRED>
                    </div>
                    <?php if ($validation->hasError('_ftext')) : ?>
                        <small class="text-danger ms-2 mt-1"><?= $validation->getError('_ftext') ?></small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group text-center">
                    <button type="submit" class="btn-admin-success">
                        <i class="bi bi-check-circle me-2"></i> Update Floating Text
                    </button>
                </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
    <!----><!----><!----><!----><!----><!----><!----><!----><!----><!---->
    </br>
</div>
<?= $this->endSection() ?>