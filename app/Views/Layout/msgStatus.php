<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
<style>
    .custom-alert {
        border: none;
        border-radius: 15px;
        padding: 15px 20px;
        margin-bottom: 20px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        animation: animate__animated animate__fadeInDown;
        animation-duration: 0.5s;
    }
    
    .custom-alert::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 5px;
        height: 100%;
    }
    
    .custom-alert-danger {
        background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(220, 53, 69, 0.05));
        color: #dc3545;
    }
    
    .custom-alert-danger::before {
        background-color: #dc3545;
    }
    
    .custom-alert-success {
        background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(40, 167, 69, 0.05));
        color: #28a745;
    }
    
    .custom-alert-success::before {
        background-color: #28a745;
    }
    
    .custom-alert-warning {
        background: linear-gradient(135deg, rgba(255, 193, 7, 0.1), rgba(255, 193, 7, 0.05));
        color: #856404;
    }
    
    .custom-alert-warning::before {
        background-color: #ffc107;
    }
    
    .custom-alert-secondary {
        background: linear-gradient(135deg, rgba(108, 117, 125, 0.1), rgba(108, 117, 125, 0.05));
        color: #6c757d;
    }
    
    .custom-alert-secondary::before {
        background-color: #6c757d;
    }
    
    .custom-alert-info {
        background: linear-gradient(135deg, rgba(23, 162, 184, 0.1), rgba(23, 162, 184, 0.05));
        color: #17a2b8;
    }
    
    .custom-alert-info::before {
        background-color: #17a2b8;
    }
    
    .alert-icon {
        margin-right: 10px;
        font-size: 1.2rem;
        vertical-align: middle;
    }
    
    .alert-content {
        display: flex;
        align-items: center;
    }
    
    .alert-message {
        flex-grow: 1;
        font-weight: 500;
    }
    
    .alert-close {
        background: transparent;
        border: none;
        color: inherit;
        opacity: 0.7;
        font-size: 1.2rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .alert-close:hover {
        opacity: 1;
    }
</style>

<?php if (session()->getFlashdata('msgDanger')) : ?>
    <div class="custom-alert custom-alert-danger animate__animated animate__fadeInDown">
        <div class="alert-content">
            <i class="bi bi-exclamation-triangle-fill alert-icon"></i>
            <div class="alert-message"><?= session()->getFlashdata('msgDanger') ?></div>
            <button type="button" class="alert-close" onclick="this.parentElement.parentElement.style.display='none'">
                <i class="bi bi-x"></i>
            </button>
        </div>
    </div>
<?php elseif (session()->getFlashdata('msgSuccess')) : ?>
    <div class="custom-alert custom-alert-success animate__animated animate__fadeInDown">
        <div class="alert-content">
            <i class="bi bi-check-circle-fill alert-icon"></i>
            <div class="alert-message"><?= session()->getFlashdata('msgSuccess') ?></div>
            <button type="button" class="alert-close" onclick="this.parentElement.parentElement.style.display='none'">
                <i class="bi bi-x"></i>
            </button>
        </div>
    </div>
<?php elseif (session()->getFlashdata('msgWarning')) : ?>
    <div class="custom-alert custom-alert-warning animate__animated animate__fadeInDown">
        <div class="alert-content">
            <i class="bi bi-exclamation-circle-fill alert-icon"></i>
            <div class="alert-message"><?= session()->getFlashdata('msgWarning') ?></div>
            <button type="button" class="alert-close" onclick="this.parentElement.parentElement.style.display='none'">
                <i class="bi bi-x"></i>
            </button>
        </div>
    </div>
<?php else : ?>
    <?php if (session()->has('userid')) : ?>
        <?php if (isset($messages)) : ?>
            <?php 
                $icon = 'info-circle-fill';
                if ($messages[1] == 'success') $icon = 'check-circle-fill';
                if ($messages[1] == 'danger') $icon = 'exclamation-triangle-fill';
                if ($messages[1] == 'warning') $icon = 'exclamation-circle-fill';
            ?>
            <div class="custom-alert custom-alert-<?= $messages[1] ?> animate__animated animate__fadeInDown">
                <div class="alert-content">
                    <i class="bi bi-<?= $icon ?> alert-icon"></i>
                    <div class="alert-message"><?= $messages[0] ?></div>
                    <button type="button" class="alert-close" onclick="this.parentElement.parentElement.style.display='none'">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            </div>
        <?php else : ?>
            <div class="custom-alert custom-alert-secondary animate__animated animate__fadeInDown">
                <div class="alert-content">
                    <i class="bi bi-person-check-fill alert-icon"></i>
                    <div class="alert-message">Welcome <?= esc($user->username) ?></div>
                    <button type="button" class="alert-close" onclick="this.parentElement.parentElement.style.display='none'">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>
    <?php else : ?>
        <div class="custom-alert custom-alert-info animate__animated animate__fadeInDown">
            <div class="alert-content">
                <i class="bi bi-info-circle-fill alert-icon"></i>
                <div class="alert-message">Welcome! Login karke apna panel kholein.</div>
                <button type="button" class="alert-close" onclick="this.parentElement.parentElement.style.display='none'">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>