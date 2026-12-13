<?= $this->extend('Layout/Starter') ?>

<?= $this->section('content') ?>



    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-lg-4">
            <?= $this->include('Layout/msgStatus') ?>
            
            <!-- Login Card -->
            <div class="card shadow-sm rounded-4 border-0 bg-white">
                <div class="card-body p-4">
                    <!-- Logo and Title -->
                    <div class="text-center mb-4">
                        <div class="logo-container mb-3 mx-auto">
                            <img src="<?= base_url('logo-kamlesh.jpg') ?>" alt="KAMLESH Logo" class="img-fluid rounded-circle" style="width: 100px; height: 100px; object-fit: cover;">
                        </div>
                        <h5 class="text-dark">KAMLESH</h5>
                    </div>
                    
                    <!-- Login Form -->
                    <?= form_open() ?>
                    <!-- Username Field -->
                    <div class="form-group mb-3">
                        <div class="input-group">
                            <div class="form-control bg-light rounded-pill py-2 px-3 d-flex align-items-center">
                                <i class="bi bi-person text-muted me-2"></i>
                                <input type="text" class="border-0 w-100 bg-transparent" name="username" id="username" 
                                    placeholder="Username" required minlength="4" style="outline: none; box-shadow: none;">
                            </div>
                        </div>
                        <?php if ($validation->hasError('username')) : ?>
                            <small class="form-text text-danger"><?= $validation->getError('username') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Password Field -->
                    <div class="form-group mb-4">
                        <div class="input-group">
                            <div class="form-control bg-light rounded-pill py-2 px-3 d-flex align-items-center">
                                <i class="bi bi-lock text-muted me-2"></i>
                                <input type="password" class="border-0 w-100 bg-transparent" name="password" id="password" 
                                    placeholder="Password" required minlength="6" style="outline: none; box-shadow: none;">
                            </div>
                        </div>
                        <?php if ($validation->hasError('password')) : ?>
                            <small class="form-text text-danger"><?= $validation->getError('password') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Login Button -->
                    <div class="d-grid gap-2 mb-3">
                        <button type="submit" class="btn text-white rounded-pill py-2" style="background-color: #00BCD4;">Login</button>
                    </div>
                    
                    <!-- Forgot Password / Sign Up -->
                    <div class="text-center">
                        <small class="text-muted">
                            <a href="#" class="text-muted text-decoration-none">Forgot password?</a>
                            or
                            <a href="<?= site_url('register') ?>" class="text-muted text-decoration-none">Sign up</a>
                        </small>
                    </div>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
    </div>
</div>



<style>
    body {
        margin: 0;
        padding: 0;
        overflow-x: hidden;
    }
    
    .login-background {
        background-image: url('https://source.unsplash.com/1920x1080/?palm,sunset');
        background-size: cover;
        background-position: center;
        min-height: 100vh;
        position: relative;
    }
    
    .logo-container img {
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        border: 3px solid white;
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

    /* The dark theme makes the input background dark; force a readable
       text colour so typed usernames/passwords are always visible. */
    #username,
    #password {
        color: #F8FAFC !important;
        -webkit-text-fill-color: #F8FAFC !important;
        caret-color: #FF2E4D !important;
        font-weight: 600;
        letter-spacing: 0.3px;
    }

    #username::placeholder,
    #password::placeholder {
        color: #7C8494 !important;
        -webkit-text-fill-color: #7C8494 !important;
        font-weight: 400;
    }

    #username:-webkit-autofill,
    #username:-webkit-autofill:hover,
    #username:-webkit-autofill:focus,
    #password:-webkit-autofill,
    #password:-webkit-autofill:hover,
    #password:-webkit-autofill:focus {
        -webkit-text-fill-color: #F8FAFC !important;
        caret-color: #FF2E4D !important;
        box-shadow: 0 0 0 1000px #07080D inset !important;
    }

    .footer {
        position: absolute;
        bottom: 0;
        width: 100%;
    }
</style>

<?= $this->endSection() ?>