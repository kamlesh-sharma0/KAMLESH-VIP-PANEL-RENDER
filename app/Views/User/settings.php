<?= $this->extend('Layout/Starter') ?>

<?= $this->section('content') ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
<style>
    body {
      background: linear-gradient(135deg, #ff9966, #ff5e62, #6441A5);
      background-size: 400% 400%;
      animation: gradient 15s ease infinite;
      min-height: 100vh;
    }
    
    @keyframes gradient {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    
    .settings-card {
      border: none;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
      background: rgba(255, 255, 255, 0.9);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      transition: all 0.3s ease;
      height: 100%;
    }
    
    .settings-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
    }
    
    .settings-card .card-header {
      background: linear-gradient(45deg, #4e73df, #224abe);
      color: white !important;
      border-bottom: none;
      padding: 20px !important;
      position: relative;
      overflow: hidden;
      text-align: center;
      font-weight: 600;
      font-size: 1.2rem;
    }
    
    .settings-card .card-header::after {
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
    
    .settings-card:hover .card-header::after {
      opacity: 1;
    }
    
    .settings-card .card-body {
      padding: 30px;
    }
    
    .form-control {
      border-radius: 50px;
      padding: 12px 20px;
      border: 1px solid rgba(0, 0, 0, 0.1);
      background-color: rgba(255, 255, 255, 0.8);
      transition: all 0.3s ease;
    }
    
    .form-control:focus {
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
    
    .btn-submit {
      background: linear-gradient(45deg, #4e73df, #224abe);
      color: white;
      border: none;
      border-radius: 50px;
      padding: 12px 30px;
      font-weight: 600;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 15px rgba(78, 115, 223, 0.3);
      transition: all 0.3s ease;
      width: 100%;
    }
    
    .btn-submit:hover {
      background: linear-gradient(45deg, #224abe, #4e73df);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(78, 115, 223, 0.4);
    }
    
    .input-group {
      position: relative;
      margin-bottom: 20px;
    }
    
    .input-icon {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #6c757d;
      cursor: pointer;
      z-index: 10;
      transition: all 0.3s ease;
    }
    
    .input-icon:hover {
      color: #4e73df;
    }
    
    .section-title {
      font-size: 2rem;
      font-weight: 700;
      color: white;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
      margin-bottom: 30px;
      text-align: center;
    }
    
    .settings-icon {
      font-size: 1.5rem;
      margin-right: 10px;
      vertical-align: middle;
    }

    #telegram {
      scroll-margin-top: 110px;
    }

    .tg-settings-card {
      background: linear-gradient(145deg, rgba(15, 17, 26, 0.98), rgba(29, 10, 16, 0.98)) !important;
      border: 1px solid rgba(255, 46, 77, 0.35) !important;
      box-shadow: 0 18px 45px rgba(0, 0, 0, 0.45), 0 0 35px rgba(255, 46, 77, 0.12) !important;
    }

    .tg-settings-card .card-header {
      background: linear-gradient(135deg, #FF2E4D, #8E1226) !important;
      letter-spacing: 0.5px;
    }

    .tg-linked-box {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 16px;
      border-radius: 12px;
      background: rgba(25, 135, 84, 0.12);
      border: 1px solid rgba(25, 135, 84, 0.35);
      color: #6ee7a8;
      font-weight: 600;
    }

    .tg-linked-box small {
      color: #9fb3a9;
      font-weight: 400;
    }

    .tg-steps {
      display: grid;
      gap: 10px;
      text-align: left;
      max-width: 460px;
      margin: 0 auto 18px;
    }

    .tg-step {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      font-size: 0.92rem;
      color: #c9d0dc;
    }

    .tg-step-num {
      flex: 0 0 24px;
      width: 24px;
      height: 24px;
      border-radius: 50%;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #FF2E4D, #8E1226);
      color: #fff;
      font-size: 0.78rem;
      font-weight: 700;
    }

    .tg-chat-input {
      max-width: 460px;
      margin: 0 auto 16px;
    }

    .tg-chat-input .form-control {
      background: rgba(6, 8, 14, 0.85) !important;
      border: 1px solid rgba(255, 46, 77, 0.3) !important;
      color: #F8FAFC !important;
      caret-color: #FF2E4D;
      text-align: center;
      font-weight: 600;
      letter-spacing: 1px;
      padding-right: 42px;
    }

    .tg-chat-input .form-control::placeholder {
      color: #7C8494 !important;
      letter-spacing: 0;
      font-weight: 400;
    }

    .tg-chat-input .form-control:focus {
      border-color: rgba(255, 46, 77, 0.7) !important;
      box-shadow: 0 0 0 0.2rem rgba(255, 46, 77, 0.15) !important;
    }

    .tg-open-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #29A9EB, #1477A8) !important;
      color: #fff !important;
      text-decoration: none;
    }

    .tg-open-btn:hover {
      color: #fff !important;
      transform: translateY(-2px);
    }
</style>

<div class="container py-5 animate__animated animate__fadeIn">
    <h2 class="section-title mb-4"><i class="bi bi-gear-fill settings-icon"></i>Account Settings</h2>
    
    <?= $this->include('Layout/msgStatus') ?>
    
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="settings-card animate__animated animate__fadeInLeft">
                <div class="card-header">
                    <i class="bi bi-lock-fill me-2"></i> Change Password
                </div>
                <div class="card-body">
                    <?= form_open() ?>
                    <input type="hidden" name="password_form" value="1">
                    
                    <div class="mb-4">
                        <label for="current" class="form-label">Current Password</label>
                        <div class="input-group">
                            <input type="password" name="current" id="current" class="form-control" placeholder="Enter your current password">
                            <span class="input-icon toggle-password" data-target="current">
                                <i class="bi bi-eye-slash"></i>
                            </span>
                        </div>
                        <?php if ($validation->hasError('current')) : ?>
                            <small class="text-danger"><?= $validation->getError('current') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">New Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-control" placeholder="Enter your new password">
                            <span class="input-icon toggle-password" data-target="password">
                                <i class="bi bi-eye-slash"></i>
                            </span>
                        </div>
                        <?php if ($validation->hasError('password')) : ?>
                            <small class="text-danger"><?= $validation->getError('password') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password2" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <input type="password" name="password2" id="password2" class="form-control" placeholder="Confirm your new password">
                            <span class="input-icon toggle-password" data-target="password2">
                                <i class="bi bi-eye-slash"></i>
                            </span>
                        </div>
                        <?php if ($validation->hasError('password2')) : ?>
                            <small class="text-danger"><?= $validation->getError('password2') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-submit">
                        <i class="bi bi-check2-circle me-2"></i> Update Password
                    </button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="settings-card animate__animated animate__fadeInRight">
                <div class="card-header">
                    <i class="bi bi-envelope-fill me-2"></i> Update Email
                </div>
                <div class="card-body">
                    <?= form_open() ?>
                    <input type="hidden" name="email_form" value="1">
                    
                    <div class="mb-4">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <input type="email" name="email" id="email" class="form-control" placeholder="Enter your email address" value="<?= old('email') ?: ($user->email ?: '') ?>">
                            <span class="input-icon">
                                <i class="bi bi-envelope"></i>
                            </span>
                        </div>
                        <?php if ($validation->hasError('email')) : ?>
                            <small class="text-danger"><?= $validation->getError('email') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-submit">
                        <i class="bi bi-check2-circle me-2"></i> Update Email
                    </button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>

        <div class="col-12" id="telegram">
            <div class="settings-card animate__animated animate__fadeInUp tg-settings-card">
                <div class="card-header">
                    <i class="bi bi-telegram me-2"></i> Telegram Bot
                </div>
                <div class="card-body text-center">
                    <?php $tgMsg = session()->getFlashdata('tg_msg'); ?>
                    <?php if ($tgMsg): ?>
                        <div class="alert alert-<?= esc(session()->getFlashdata('tg_msg_type') ?: 'info') ?> py-2 mb-3" role="alert">
                            <?= esc($tgMsg) ?>
                        </div>
                    <?php endif; ?>

                    <p class="mb-3">
                        Link your panel account to the Telegram bot to generate keys, check device slots and manage your balance without opening the website.
                    </p>

                    <?php if (! empty($tg_link)): ?>
                        <div class="tg-linked-box mb-4">
                            <i class="bi bi-check2-circle"></i>
                            <span>Linked to Chat ID <b><?= esc($tg_link->telegram_id) ?></b></span>
                            <?php if (! empty($tg_link->linked_at)): ?>
                                <small>since <?= esc(date('d M Y', strtotime($tg_link->linked_at))) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="tg-steps mb-3">
                        <div class="tg-step">
                            <span class="tg-step-num">1</span>
                            <span>Telegram bot kholo aur <b>/start</b> bhejo — bot aapka <b>Chat ID</b> batayega.</span>
                        </div>
                        <div class="tg-step">
                            <span class="tg-step-num">2</span>
                            <span>Wahi Chat ID neeche paste karke <b>Link</b> dabao. Bas!</span>
                        </div>
                    </div>

                    <a class="btn btn-submit tg-open-btn mb-4" href="https://t.me/<?= esc($tg_bot) ?>" target="_blank" rel="noopener">
                        <i class="bi bi-telegram me-2"></i> Open @<?= esc($tg_bot) ?>
                    </a>

                    <?= form_open() ?>
                    <input type="hidden" name="telegram_chat_form" value="1">
                    <div class="input-group tg-chat-input">
                        <input type="text" name="telegram_chat_id" id="telegram_chat_id" class="form-control"
                               inputmode="numeric" pattern="[0-9]*" maxlength="20" autocomplete="off"
                               placeholder="Enter your Telegram Chat ID"
                               value="<?= esc($tg_link->telegram_id ?? '') ?>">
                        <span class="input-icon"><i class="bi bi-hash"></i></span>
                    </div>
                    <button type="submit" class="btn btn-submit">
                        <i class="bi bi-link-45deg me-2"></i> <?= ! empty($tg_link) ? 'Update Chat ID' : 'Link Telegram' ?>
                    </button>
                    <?= form_close() ?>

                    <p class="text-muted small mt-3 mb-0">Chat ID sirf numbers me hota hai (e.g. 8607810430). Kabhi bhi apna website password mat bhejna.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Scroll to the Telegram card when opened from the floating button.
        var tgCard = document.getElementById('telegram');
        if (tgCard && (window.location.hash === '#telegram' || new URLSearchParams(window.location.search).has('tg'))) {
            setTimeout(function() {
                tgCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                var tgInput = document.getElementById('telegram_chat_id');
                if (tgInput && ! tgInput.value) {
                    tgInput.focus({ preventScroll: true });
                }
            }, 300);
        }

        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(function(toggle) {
            toggle.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                } else {
                    input.type = 'password';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
            });
        });
    });
</script>
<?= $this->endSection() ?>