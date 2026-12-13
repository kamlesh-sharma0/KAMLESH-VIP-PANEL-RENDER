<header>
<style>
    /* Custom Color Scheme and Animations */
    :root {
        --primary-color: #4e73df;
        --secondary-color: #2e59d9;
        --accent-color: #224abe;
        --success-color: #1cc88a;
        --info-color: #36b9cc;
        --warning-color: #f6c23e;
        --danger-color: #e74a3b;
    }
    
    /* Animated Color Keyframes */
    @keyframes gradientBG {
        0% {
            background-position: 0% 50%;
            border-color: rgba(78, 115, 223, 0.3);
        }
        25% {
            border-color: rgba(28, 200, 138, 0.3);
        }
        50% {
            background-position: 100% 50%;
            border-color: rgba(54, 185, 204, 0.3);
        }
        75% {
            border-color: rgba(246, 194, 62, 0.3);
        }
        100% {
            background-position: 0% 50%;
            border-color: rgba(78, 115, 223, 0.3);
        }
    }
    
    @keyframes glowAnimation {
        0% {
            box-shadow: 0 4px 15px rgba(78, 115, 223, 0.1);
        }
        25% {
            box-shadow: 0 4px 15px rgba(28, 200, 138, 0.1);
        }
        50% {
            box-shadow: 0 4px 15px rgba(54, 185, 204, 0.1);
        }
        75% {
            box-shadow: 0 4px 15px rgba(246, 194, 62, 0.1);
        }
        100% {
            box-shadow: 0 4px 15px rgba(78, 115, 223, 0.1);
        }
    }
    
    /* Header Animation and Style - Solid Animated Gradient */
    .custom-navbar {
        background-image: linear-gradient(
            -45deg, 
            #4e73df, 
            #1cc88a, 
            #36b9cc, 
            #f6c23e
        );
        background-size: 400% 400%;
        border-bottom: 1px solid #fff;
        transition: all 0.3s ease;
        padding: 0.8rem 1rem;
        position: sticky;
        top: 0;
        z-index: 1000;
        animation: gradientBG 15s ease infinite, glowAnimation 15s ease infinite;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    
    .custom-navbar .navbar-brand {
        color: white !important;
        font-weight: bold;
        display: flex;
        align-items: center;
        transition: transform 0.3s ease;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    }
    
    .custom-navbar .navbar-brand:hover {
        transform: scale(1.05);
    }
    
    .custom-navbar .navbar-brand img {
        margin-right: 10px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease;
    }
    
    .custom-navbar .navbar-brand img:hover {
        transform: rotate(5deg);
    }
    
    /* Navigation Links */
    @keyframes linkBorderAnimation {
        0% { border-color: rgba(78, 115, 223, 0.2); }
        25% { border-color: rgba(28, 200, 138, 0.2); }
        50% { border-color: rgba(54, 185, 204, 0.2); }
        75% { border-color: rgba(246, 194, 62, 0.2); }
        100% { border-color: rgba(78, 115, 223, 0.2); }
    }
    
    @keyframes linkGlowAnimation {
        0% { box-shadow: 0 0 5px rgba(78, 115, 223, 0.1); }
        25% { box-shadow: 0 0 5px rgba(28, 200, 138, 0.1); }
        50% { box-shadow: 0 0 5px rgba(54, 185, 204, 0.1); }
        75% { box-shadow: 0 0 5px rgba(246, 194, 62, 0.1); }
        100% { box-shadow: 0 0 5px rgba(78, 115, 223, 0.1); }
    }
    
    .custom-navbar .nav-link {
        color: white !important;
        margin: 0 5px;
        position: relative;
        transition: all 0.3s ease;
        padding: 8px 15px;
        border-radius: 8px;
        font-weight: 500;
        background: rgba(255, 255, 255, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.3);
        animation: linkBorderAnimation 15s ease infinite, linkGlowAnimation 15s ease infinite;
    }
    
    .custom-navbar .nav-link:hover {
        color: var(--primary-color) !important;
        background-color: rgba(255, 255, 255, 0.2);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
    }
    
    @keyframes underlineColorChange {
        0% { background-color: var(--primary-color); }
        25% { background-color: var(--success-color); }
        50% { background-color: var(--info-color); }
        75% { background-color: var(--warning-color); }
        100% { background-color: var(--primary-color); }
    }
    
    .custom-navbar .nav-link::after {
        content: '';
        position: absolute;
        width: 0;
        height: 2px;
        bottom: 0;
        left: 50%;
        background-color: var(--primary-color);
        transition: all 0.3s ease;
        transform: translateX(-50%);
        animation: underlineColorChange 15s ease infinite;
    }
    
    .custom-navbar .nav-link:hover::after {
        width: 70%;
    }
    
    /* Dropdown Menu Animations */
    @keyframes menuBorderAnimation {
        0% { border-color: rgba(78, 115, 223, 0.2); }
        25% { border-color: rgba(28, 200, 138, 0.2); }
        50% { border-color: rgba(54, 185, 204, 0.2); }
        75% { border-color: rgba(246, 194, 62, 0.2); }
        100% { border-color: rgba(78, 115, 223, 0.2); }
    }
    
    .dropdown-menu {
        border: none;
        animation: fadeInDown 0.3s ease, menuBorderAnimation 15s ease infinite;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        border-radius: 8px;
        overflow: hidden;
        background: white;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .dropdown-item {
        transition: all 0.2s ease;
        padding: 8px 16px;
        color: var(--text-primary);
        position: relative;
        z-index: 1;
    }
    
    .dropdown-item:hover {
        background-color: rgba(255, 255, 255, 0.2);
        transform: translateX(5px);
        color: var(--primary-color);
    }
    
    .dropdown-item i {
        margin-right: 8px;
        transition: all 0.3s ease;
        opacity: 0.8;
    }
    
    .dropdown-item:hover i {
        opacity: 1;
        color: var(--primary-color);
    }
    
    .dropdown-item:hover i {
        transform: scale(1.2);
    }
    
    /* Add background glow effect to active elements */
    .nav-item.active .nav-link {
        box-shadow: 0 0 15px rgba(78, 115, 223, 0.3);
        background: rgba(255, 255, 255, 0.15);
    }
    
    /* Add subtle hover animation for the entire navbar */
    .custom-navbar:hover {
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    }
    
    /* Person Icon Animation */
    @keyframes iconColorChange {
        0% { color: var(--primary-color); }
        25% { color: var(--success-color); }
        50% { color: var(--info-color); }
        75% { color: var(--warning-color); }
        100% { color: var(--primary-color); }
    }
    
    .bi-person-circle {
        transition: all 0.3s ease;
        animation: iconColorChange 15s ease infinite;
    }
    
    .nav-link:hover .bi-person-circle {
        transform: scale(1.2);
    }
    
    /* Animations */
    @keyframes fadeInDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes pulse {
        0% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.05);
        }
        100% {
            transform: scale(1);
        }
    }
    
    /* Toggler Button */
    .custom-navbar .navbar-toggler {
        background-color: rgba(255, 255, 255, 0.1) !important;
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        padding: 0.5rem;
        transition: all 0.3s ease;
    }
    
    .custom-navbar .navbar-toggler:hover {
        background-color: rgba(255, 255, 255, 0.3) !important;
        transform: rotate(90deg);
    }
    
    .custom-navbar .navbar-toggler-icon {
        background-image: url("https://4kwallpapers.com/images/walls/thumbs_3t/22299.jpg");
    }
</style>
    <nav class="navbar navbar-expand-md custom-navbar align-middle" role="alert">
        <div class="container px-3">
            <a class="navbar-brand" href="<?= site_url() ?>">
                <img src="<?= base_url('logo-kamlesh.jpg') ?>" width="50" height="50" class="pulse-on-hover" alt="KAMLESH">
                <span class="ms-2"><?= BASE_NAME ?></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <?php if (session()->has('userid')) : ?>
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link" href="<?= site_url('keys') ?>"><i class="bi bi-key me-1"></i> All Keys</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= site_url('keys/generate') ?>"><i class="bi bi-plus-circle me-1"></i> Create Key</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="https://t.me/KAMLESHMODZZ" target="_blank" rel="noopener"><i class="bi bi-telegram me-1"></i> DM: @KAMLESHMODZZ</a>
                        </li>
                    </ul>
                    
                    <div class="float-left">
                        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-person-circle pe-2"></i><?= esc($user->username) ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-lg-start" aria-labelledby="navbarDropdown">
                                    <li>
                                        <a class="dropdown-item" href="<?= site_url('settings') ?>">
                                            <i class="bi bi-sliders"></i> Settings
                                        </a>
                                    </li>
                                   <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                        <li class="dropdown-item text-muted">Tools</li>
                                        <li>
                                            <a class="dropdown-item" href="<?= site_url('Profile') ?>">
                                                <i class="bi bi-person-lines-fill"></i> Profile
                                            </a>
                                        </li>
                                        
                                    <?php if ($user->level == 1) : ?>
                                        <li class="dropdown-item text-muted">Owner Control</li>
                                        <li>
                                            <a class="dropdown-item" href="<?= site_url('admin/manage-users') ?>">
                                                <i class="bi bi-person-lines-fill"></i> Manage Users
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="<?= site_url('admin/create-referral') ?>">
                                                <i class="bi bi-person-plus-fill"></i> Add Resellers
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="<?= site_url('admin/lib') ?>">
                                                <i class="bi bi-hammer"></i> Online Lib
                                            </a>
                                        </li>
                                            <li>
                                            <a class="dropdown-item" href="<?= site_url('Server') ?>">
                                                <i class="bi bi-controller"></i> Mod Control
                                            </a>
                                        </li>
                                        <li>
                                            <hr class="dropdown-divider">
                                        </li>
                                        <?php endif; ?>
                                    <li>
                                        <a class="dropdown-item text-danger" href="<?= site_url('logout') ?>">
                                            <i class="bi bi-box-arrow-in-left"></i> Logout
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </div>
            </div>
        <?php endif; ?>

        </div>
    </nav>
</header>