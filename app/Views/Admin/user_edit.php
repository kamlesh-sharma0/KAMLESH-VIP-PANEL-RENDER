<?php
include('mail.php');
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
    
    .form-label {
      font-weight: 600;
      color: #4e73df;
      margin-bottom: 0.5rem;
      margin-left: 10px;
    }
    
    .btn-admin {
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
    
    .btn-admin:hover {
      background: linear-gradient(45deg, #224abe, #4e73df);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(78, 115, 223, 0.4);
    }
    
    .section-title {
      font-size: 2rem;
      font-weight: 700;
      color: white;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
      margin-bottom: 30px;
      text-align: center;
    }
    
    .back-btn {
      border-radius: 50px;
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.3s ease;
      background: rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(5px);
      border: 1px solid rgba(255, 255, 255, 0.3);
    }
    
    .back-btn:hover {
      background: rgba(255, 255, 255, 0.3);
      transform: translateY(-2px);
    }
</style>
<div class="container py-4 animate__animated animate__fadeIn">
    <h2 class="section-title mb-4"><i class="bi bi-person-badge me-2"></i>Edit User Account</h2>
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <?= $this->include('Layout/msgStatus') ?>
        </div>
        <div class="col-lg-10">
            <div class="admin-card animate__animated animate__fadeInUp">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="bi bi-person-fill me-2"></i> User: <?= getName($target) ?>
                    </div>
                    <a href="<?= site_url('admin/manage-users') ?>" class="back-btn">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                </div>
                <div class="card-body">
                    <?= form_open() ?>
                    <input type="hidden" name="user_id" value="<?= $target->id_users ?>">
                    <div class="row g-4">
                    <div class="col-md-6">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="username" id="username" class="form-control" placeholder="Enter username" value="<?= old('username') ?: $target->username ?>">
                        </div>
                        <?php if ($validation->hasError('username')) : ?>
                            <small class="text-danger ms-2 mt-1"><?= $validation->getError('username') ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label for="fullname" class="form-label">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                            <input type="text" name="fullname" id="fullname" class="form-control" placeholder="Enter full name" value="<?= old('fullname') ?: $target->fullname ?>">
                        </div>
                        <?php if ($validation->hasError('fullname')) : ?>
                            <small class="text-danger ms-2 mt-1"><?= $validation->getError('fullname') ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label for="level" class="form-label">User Role</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                            <?php $sel_level = ['' => '&mdash; Select Role &mdash;', '1' => 'Admin', '2' => 'Reseller',]; ?>
                            <?= form_dropdown(['class' => 'form-select', 'name' => 'level', 'id' => 'level'], $sel_level, $target->level) ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label">Account Status</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-toggle-on"></i></span>
                            <?php $sel_status = ['' => '&mdash; Select Status &mdash;', '2' => 'Banned/Block', '1' => 'Active', '0' => 'Expired']; ?>
                            <?= form_dropdown(['class' => 'form-select', 'name' => 'status', 'id' => 'status'], $sel_status, $target->status) ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="saldo" class="form-label">Saldo Balance</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
                            <input type="number" name="saldo" id="saldo" class="form-control" placeholder="Enter saldo amount" value="<?= old('saldo') ?: $target->saldo ?>">
                        </div>
                        <?php if ($validation->hasError('saldo')) : ?>
                            <small class="text-danger ms-2 mt-1"><?= $validation->getError('saldo') ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label for="uplink" class="form-label">Uplink</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                            <input type="text" name="uplink" id="uplink" class="form-control" placeholder="Enter uplink" value="<?= old('uplink') ?: $target->uplink ?>">
                        </div>
                        <?php if ($validation->hasError('uplink')) : ?>
                            <small class="text-danger ms-2 mt-1"><?= $validation->getError('uplink') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-6 mb-2">
                        <label for="expiration_date" class="form-label">Expiration</label>
                        <input type="text" name="expiration" id="expiration" class="form-control rounded-pill" placeholder="" aria-describedby="help-expiration_date" value="<?= old('expiration_date') ?: $target->expiration_date ?>">
                        <?php if ($validation->hasError('expiration_date')) : ?>
                            <small id="help-expiration_date" class="form-text text-danger"><?= $validation->getError('expiration_date') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-6 mb-2">
                        <label for="email" class="form-label">Email</label>
                        <input type="text" name="email" id="email" class="form-control rounded-pill" placeholder="" aria-describedby="help-email" value="<?= old('email') ?: $target->email ?>">
                        <?php if ($validation->hasError('email')) : ?>
                            <small id="help-email" class="form-text text-danger"><?= $validation->getError('email') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-12 mt-2">
                        <button type="submit" class="btn btn-outline-dark rounded-pill">Update Account Information</button>
                    </div>
                </div>
                <?= form_close() ?>

            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>