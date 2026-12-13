<?php
include('conn.php');
include('mail.php');
?>
<?= $this->extend('Layout/Starter') ?>

<?= $this->section('content') ?>

<div class="row justify-content-center align-items-center min-vh-100">
    <div class="col-lg-4">
        <?= $this->include('Layout/msgStatus2') ?>
        
        <!-- Registration Card -->
        <div class="card shadow-sm rounded-4 border-0 bg-white">
            <div class="card-body p-4">
                <!-- Logo and Title -->
                <div class="text-center mb-4">
                    <div class="logo-container mb-3 mx-auto">
                        <img src="<?= base_url('logo-kamlesh.jpg') ?>" alt="KAMLESH Logo" class="img-fluid rounded-circle" style="width: 100px; height: 100px; object-fit: cover;">
                    </div>
                    <h5 class="text-dark">KAMLESH</h5>
                </div>
                
                <!-- Registration Form -->
                <?= form_open() ?>

                <div class="form-group mb-3">
                    <div class="input-group">
                        <div class="form-control bg-light rounded-pill py-2 px-3 d-flex align-items-center">
                            <i class="bi bi-person text-muted me-2"></i>
                            <input type="text" class="border-0 w-100 bg-transparent" name="username" id="username" 
                                placeholder="Username" minlength="4" maxlength="24" value="<?= old('username') ?>" required style="outline: none; box-shadow: none;">
                        </div>
                    </div>
                    <?php if ($validation->hasError('username')) : ?>
                        <small class="form-text text-danger"><?= $validation->getError('username') ?></small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group mb-3">
                    <div class="input-group">
                        <div class="form-control bg-light rounded-pill py-2 px-3 d-flex align-items-center">
                            <i class="bi bi-envelope text-muted me-2"></i>
                            <input type="email" class="border-0 w-100 bg-transparent" name="email" id="email" 
                                placeholder="Email" minlength="13" maxlength="40" value="<?= old('email') ?>" required style="outline: none; box-shadow: none;">
                        </div>
                    </div>
                    <?php if ($validation->hasError('email')) : ?>
                        <small class="form-text text-danger"><?= $validation->getError('email') ?></small>
                    <?php endif; ?>
                </div>
                
                <input type="hidden" name="password_form" value="1">
                <div class="form-group mb-3">
                    <div class="input-group">
                        <div class="form-control bg-light rounded-pill py-2 px-3 d-flex align-items-center">
                            <i class="bi bi-person-badge text-muted me-2"></i>
                            <input type="text" class="border-0 w-100 bg-transparent" name="fullname" id="fullname" 
                                placeholder="Full Name" minlength="4" maxlength="24" value="<?= old('fullname') ?>" required style="outline: none; box-shadow: none;">
                        </div>
                    </div>
                    <?php if ($validation->hasError('fullname')) : ?>
                        <small class="text-danger"><?= $validation->getError('fullname') ?></small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group mb-3">
                    <div class="input-group">
                        <div class="form-control bg-light rounded-pill py-2 px-3 d-flex align-items-center">
                            <i class="bi bi-lock text-muted me-2"></i>
                            <input type="password" class="border-0 w-100 bg-transparent" name="password" id="password" 
                                placeholder="Password" minlength="6" maxlength="24" required style="outline: none; box-shadow: none;">
                        </div>
                    </div>
                    <?php if ($validation->hasError('password')) : ?>
                        <small class="form-text text-danger"><?= $validation->getError('password') ?></small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group mb-3">
                    <div class="input-group">
                        <div class="form-control bg-light rounded-pill py-2 px-3 d-flex align-items-center">
                            <i class="bi bi-lock-fill text-muted me-2"></i>
                            <input type="password" class="border-0 w-100 bg-transparent" name="password2" id="password2" 
                                placeholder="Confirm Password" minlength="6" maxlength="24" required style="outline: none; box-shadow: none;">
                        </div>
                    </div>
                    <?php if ($validation->hasError('password2')) : ?>
                        <small class="form-text text-danger"><?= $validation->getError('password2') ?></small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group mb-3">
                    <div class="input-group">
                        <div class="form-control bg-light rounded-pill py-2 px-3 d-flex align-items-center">
                            <i class="bi bi-ticket-perforated text-muted me-2"></i>
                            <input type="text" class="border-0 w-100 bg-transparent" name="referral" id="referral" 
                                placeholder="Referral Code" maxlength="25" value="<?= old('referral', $_GET['ref'] ?? '') ?>" required style="outline: none; box-shadow: none;">
                        </div>
                    </div>
                    <?php if ($validation->hasError('referral')) : ?>
                        <small class="form-text text-danger"><?= $validation->getError('referral') ?></small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group mb-3">
                    <div class="input-group">
                        <div class="form-control bg-light rounded-pill py-2 px-3 d-flex align-items-center">
                            <i class="bi bi-globe text-muted me-2"></i>
                            <input type="text" class="border-0 w-100 bg-transparent" id="ip" 
                                placeholder="<?php echo $user_ip ?>" readonly style="outline: none; box-shadow: none;">
                        </div>
                    </div>
                </div>
                
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="auth-terms-condition-check">
                    <label class="form-check-label" for="auth-terms-condition-check">
                        I accept <a href="javascript: void(0);" class="text-info">Terms and Conditions</a>
                    </label>
                </div>
                
                <div class="d-grid gap-2 mb-3">
                    <button type="submit" class="btn text-white rounded-pill py-2" style="background-color: #00BCD4;">
                        <i class="bi bi-person-plus"></i> Sign Up
                    </button>
                </div>
                <?= form_close() ?>
                
                <div class="text-center">
                    <small class="text-muted">
                        Already have an account?
                        <a href="<?= site_url('login') ?>" class="text-info text-decoration-none">Login</a>
                    </small>
                </div>
            </div>
        </div>
        
        <p class="text-center mt-3">
            <small class="text-muted">
                TO BUY PANEL DM HERE:
                <a href="https://t.me/KAMLESHMODZZ" class="text-info text-decoration-none">@KAMLESHMODZZ</a>
            </small>
        </p>
    </div>
</div>

<style>
    body {
        background-color: #f8f9fa;
        background-image: url('https://source.unsplash.com/1920x1080/?palm,sunset');
        background-size: cover;
        background-position: center;
    }
    
    .card {
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    }
    
    .form-control {
        border: none;
        box-shadow: none;
    }
    
    .form-control:focus {
        box-shadow: none;
    }
    
    input::placeholder {
        color: #adb5bd;
    }
    
    .form-check-input:checked {
        background-color: #00BCD4;
        border-color: #00BCD4;
    }
</style>

<?= $this->endSection() ?>