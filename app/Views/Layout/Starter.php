<!doctype html>
<html lang="en">

<head>
    <script>
		window.onload=function(){
			document.getElementById('loader').style.display="none";
			document.getElementById('content').style.display="block";
		};
		</script>
		
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="assets/css/sb-admin-2.min.css" rel="stylesheet">
    

    <title><?= BASE_NAME ?> - <?= isset($title) ? $title : 'Panel' ?></title>
    <?= $this->renderSection('css') ?>

    <?= link_tag('assets/css/natacode.css') ?>
    <?= link_tag('assets/css/sb-admin-2.min.css') ?>
    <?= link_tag('assets/css/kamlesh-theme.css') ?>
    <link rel="icon" type="image/jpeg" href="<?= base_url('logo-kamlesh.jpg') ?>">

    <script src="https://code.jquery.com/jquery-3.6.0.js" integrity="sha256-H+K7U5CnXl1h5ywQfKtSj8PCmoN9aaq30gDh27Xc0jk=" crossorigin="anonymous"></script>
    <style>
		#content{display:none;}
		#loader{
			position: fixed;
			inset: 0;
			margin: 0;
			width: auto;
			height: auto;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			gap: 20px;
			background:
				radial-gradient(900px 500px at 88% 4%, rgba(255,46,77,.18), transparent 60%),
				radial-gradient(800px 520px at 6% 96%, rgba(185,28,28,.16), transparent 60%),
				linear-gradient(180deg, #0B0D15 0%, #070810 55%, #030409 100%);
			z-index: 99999;
		}
		#loader .loader-ring{ position: relative; display: flex; align-items: center; justify-content: center; }
		#loader .loader-ring::before{
			content: '';
			position: absolute;
			width: 190px;
			height: 190px;
			border-radius: 50%;
			border: 3px solid transparent;
			border-top-color: #FF2E4D;
			border-right-color: rgba(255,46,77,.35);
			animation: kmSpin 1s linear infinite;
		}
		#loader .loader-logo{
			width: 150px;
			height: 150px;
			border-radius: 34px;
			object-fit: cover;
			border: 2px solid rgba(255,46,77,.55);
			box-shadow: 0 0 45px rgba(255,46,77,.35), 0 0 0 10px rgba(255,46,77,.04);
		}
		#loader .loader-title{
			color: #F8FAFC;
			font-weight: 700;
			letter-spacing: 4px;
			font-size: 14px;
			text-transform: uppercase;
			text-align: center;
		}
		#loader .loader-title span{ color: #FF2E4D; }
		#loader .loader-bar{
			width: 210px;
			height: 4px;
			border-radius: 99px;
			background: rgba(255,255,255,.08);
			overflow: hidden;
		}
		#loader .loader-bar span{
			display: block;
			width: 40%;
			height: 100%;
			background: linear-gradient(90deg, #FF2E4D, #FF6B7A);
			animation: kmSlide 1.2s ease-in-out infinite;
		}
		@keyframes kmSpin{ to{ transform: rotate(360deg); } }
		@keyframes kmSlide{ 0%{ transform: translateX(-110%); } 100%{ transform: translateX(360%); } }
		
		/* Background Image with Overlay */
		body {
		    background-image: url('https://4kwallpapers.com/images/walls/thumbs_3t/13559.png');
		    background-size: cover;
		    background-position: center;
		    background-attachment: fixed;
		    background-repeat: no-repeat;
		    position: relative;
		}
		
		body::before {
		    content: '';
		    position: fixed;
		    top: 0;
		    left: 0;
		    width: 100%;
		    height: 100%;
		    background: rgba(0, 0, 0, 0.5);
		    z-index: -1;
		}
		
		/* Animated Color Keyframes */
		@keyframes gradientBG {
		    0% {
		        background-position: 0% 50%;
		    }
		    50% {
		        background-position: 100% 50%;
		    }
		    100% {
		        background-position: 0% 50%;
		    }
		}
		
		/* Card styling */
		.card {
		    border: none;
		    border-radius: 10px;
		    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
		    transition: transform 0.3s ease, box-shadow 0.3s ease;
		    overflow: hidden;
		    background-color: rgba(255, 255, 255, 0.9);
		    backdrop-filter: blur(5px);
		}
		
		.card:hover {
		    transform: translateY(-5px);
		    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
		    background-color: rgba(255, 255, 255, 0.95);
		}
		
		.card-header {
		    background-color: rgba(255, 255, 255, 0.8);
		    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
		    padding: 1.25rem 1.5rem;
		    font-weight: 600;
		    color: #333;
		}
		
		.card-body {
		    padding: 1.5rem;
		}
		
		/* Button styling */
		.btn {
		    font-weight: 500;
		    padding: 0.6rem 1.5rem;
		    border-radius: 0.5rem;
		    transition: all 0.3s ease;
		    position: relative;
		    overflow: hidden;
		}
		
		/* Footer styling */
		footer {
		    background-image: linear-gradient(
		        -45deg, 
		        #4e73df, 
		        #1cc88a, 
		        #36b9cc, 
		        #f6c23e
		    );
		    background-size: 400% 400%;
		    animation: gradientBG 15s ease infinite;
		    color: white !important;
		    border-top: none !important;
		}
		
		footer small {
		    color: white !important;
		}

		/* Floating Telegram link button (only rendered for logged-in users) */
		.km-tg-fab{
			position: fixed;
			right: 18px;
			bottom: 88px;
			z-index: 1050;
			width: 58px;
			height: 58px;
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
			color: #fff !important;
			text-decoration: none;
			background: linear-gradient(135deg, #29A9EB, #1477A8);
			box-shadow: 0 14px 32px rgba(0, 0, 0, 0.45), inset 0 0 0 1px rgba(255, 255, 255, 0.18);
			animation: kmTgFloat 3s ease-in-out infinite;
			transition: transform 0.25s ease, box-shadow 0.25s ease;
		}
		.km-tg-fab i{ font-size: 1.65rem; line-height: 1; filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.25)); }
		.km-tg-fab::before{
			content: '';
			position: absolute;
			inset: -6px;
			border-radius: 50%;
			border: 2px solid rgba(41, 169, 235, 0.55);
			animation: kmTgPulse 2.4s ease-out infinite;
		}
		.km-tg-fab:hover{
			color: #fff !important;
			transform: scale(1.08);
			box-shadow: 0 18px 40px rgba(41, 169, 235, 0.35), inset 0 0 0 1px rgba(255, 255, 255, 0.25);
			animation-play-state: paused;
		}
		.km-tg-tip{
			position: absolute;
			right: 70px;
			top: 50%;
			transform: translateY(-50%) translateX(6px);
			white-space: nowrap;
			background: rgba(8, 10, 18, 0.95);
			color: #F8FAFC;
			font-size: 12px;
			font-weight: 600;
			padding: 6px 10px;
			border-radius: 8px;
			border: 1px solid rgba(41, 169, 235, 0.35);
			opacity: 0;
			pointer-events: none;
			transition: all 0.25s ease;
		}
		.km-tg-fab:hover .km-tg-tip{ opacity: 1; transform: translateY(-50%) translateX(0); }
		@keyframes kmTgFloat{
			0%, 100%{ transform: translateY(0); }
			50%{ transform: translateY(-8px); }
		}
		@keyframes kmTgPulse{
			0%{ transform: scale(0.82); opacity: 0.85; }
			100%{ transform: scale(1.35); opacity: 0; }
		}
		@media (max-width: 575.98px){
			.km-tg-fab{ right: 14px; bottom: 78px; width: 54px; height: 54px; }
			.km-tg-fab i{ font-size: 1.5rem; }
			.km-tg-tip{ display: none; }
		}
		/* Telegram link popup */
		.km-tg-modal{
			background: linear-gradient(160deg, #12141f, #0b0d15);
			border: 1px solid rgba(41, 169, 235, 0.35);
			border-radius: 16px;
			color: #F8FAFC;
		}
		.km-tg-modal .modal-header{ border-bottom: 1px solid rgba(255,255,255,0.08); }
		.km-tg-modal .modal-footer{ border-top: 1px solid rgba(255,255,255,0.08); }
		.km-tg-modal .modal-title{ font-weight: 700; }
		.km-tg-modal p, .km-tg-modal .small{ color: #c9d0dc; }
		.km-tg-modal .form-control{
			background: rgba(6, 8, 14, 0.85);
			border: 1px solid rgba(41, 169, 235, 0.35);
			color: #F8FAFC;
			text-align: center;
			font-weight: 600;
			letter-spacing: 1px;
		}
		.km-tg-modal .form-control::placeholder{ color: #7C8494; font-weight: 400; letter-spacing: 0; }
		.km-tg-modal .form-control:focus{
			border-color: rgba(41, 169, 235, 0.8);
			box-shadow: 0 0 0 0.2rem rgba(41, 169, 235, 0.15);
		}
		.km-tg-btn{
			background: linear-gradient(135deg, #29A9EB, #1477A8);
			border: none;
			color: #fff;
			font-weight: 600;
		}
		.km-tg-btn:hover{ color: #fff; filter: brightness(1.08); }
		</style>
    
</head>
<style>
 .hacks {
          position: relative;
          display: inline-block;
          width: 100%;
          height: 20px;
          float: left;
          margin: 5%;
        }
        .switch {
          position: relative;
          display: inline-block;
          width: 40px;
          height: 20px;
          float: right-end;
          align-items: flex-end;
          margin: 5px 5px 5px 5px;
        }
        
        /* Hide default HTML checkbox */
        .switch input {
          opacity: 0;
          width: 0;
          height: 0;
        }
        
        /* The slider */
        .slider {
          position: absolute;
          cursor: pointer;
          top: 0;
          left: 0;
          right: 0;
          bottom: 0;
          background-color: #ccc;
          -webkit-transition: .4s;
          transition: .4s;
        }
        
        .slider:before {
          position: absolute;
          content: "";
          height: 12px;
          width: 12px;
          left: 4px;
          bottom: 4px;
          background-color: white;
          -webkit-transition: .4s;
          transition: .4s;
        }
        
        input:checked + .slider {
          background-color: #FF2E4D;
        }
        
        input:focus + .slider {
          box-shadow: 0 0 1px #FF2E4D;
        }
        
        input:checked + .slider:before {
          -webkit-transform: translateX(20px);
          -ms-transform: translateX(20px);
          transform: translateX(20px);
        }
        
        /* Rounded sliders */
        .slider.round {
          border-radius: 34px;
        }
        
        .slider.round:before {
          border-radius: 50%;
        }
    </style>
<body>
    <div class="km-bg" aria-hidden="true">
        <span class="km-orb km-orb-1"></span>
        <span class="km-orb km-orb-2"></span>
        <span class="km-orb km-orb-3"></span>
        <span class="km-grid"></span>
    </div>
    <div id="loader">
			<div class="loader-ring">
				<img class="loader-logo" src="<?= base_url('logo-kamlesh.jpg') ?>" alt="KAMLESH">
			</div>
			<div class="loader-title">KAMLESH <span>VIP</span> PANEL</div>
			<div class="loader-bar"><span></span></div>
		</div>
    <!-- Start menu -->
    <?= $this->include('Layout/Header') ?>
    <!-- End of menu -->
    <main>
        <div class="container p-4 py-5 mb-5 animate__animated animate__fadeIn" id="content">
            <!-- Start content -->
            <?= $this->renderSection('content') ?>

            <!-- End of content -->
        </div>
    </main>
    <?php if (session()->get('userid')): ?>
    <?php $kmTgMsg = session()->getFlashdata('tg_msg'); ?>
    <button type="button" class="km-tg-fab border-0" data-bs-toggle="modal" data-bs-target="#kmTgModal" aria-label="Link Telegram bot" title="Link Telegram bot">
        <i class="bi bi-telegram"></i>
        <span class="km-tg-tip">Link Telegram</span>
    </button>

    <div class="modal fade" id="kmTgModal" tabindex="-1" aria-labelledby="kmTgModalLabel" aria-hidden="true"<?= $kmTgMsg ? ' data-autoshow="1"' : '' ?>>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content km-tg-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="kmTgModalLabel"><i class="bi bi-telegram me-2"></i>Telegram Bot</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Apna Telegram Chat ID daalo aur Link dabao. Uske baad bot kaam karega.</p>

                    <?php if ($kmTgMsg): ?>
                        <div class="alert alert-<?= esc(session()->getFlashdata('tg_msg_type') ?: 'info') ?> py-2 mb-3" role="alert">
                            <?= esc($kmTgMsg) ?>
                        </div>
                    <?php endif; ?>

                    <form action="<?= site_url('settings') ?>" method="post" class="km-tg-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="telegram_chat_form" value="1">
                        <div class="input-group mb-3">
                            <input type="text" name="telegram_chat_id" id="km_tg_chat_id" class="form-control"
                                   inputmode="numeric" pattern="[0-9]*" maxlength="20" autocomplete="off"
                                   placeholder="Chat ID (sirf numbers)" required>
                        </div>
                        <button type="submit" class="btn km-tg-btn w-100">
                            <i class="bi bi-link-45deg me-1"></i> Link karo
                        </button>
                    </form>

                    <p class="small text-center my-3 mb-2">ya</p>

                    <a class="btn km-tg-btn w-100" href="<?= site_url('telegram/auto') ?>">
                        <i class="bi bi-telegram me-1"></i> Bot kholo aur Start dabao
                    </a>
                    <p class="small mt-3 mb-0">Chat ID nahi pata? Upar wala button dabao — bot khud link ho jayega.</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <footer class="fixed-bottom py-3">
        <div class="container d-flex justify-content-between align-items-center">
            <small>&copy; <?= date('Y') ?> - <?= BASE_NAME ?></small>
            <div class="social-icons">
                <a class="text-white text-decoration-none fw-bold" href="https://t.me/KAMLESHMODZZ" target="_blank" rel="noopener">
                    <i class="bi bi-telegram me-1"></i>DM: @KAMLESHMODZZ
                </a>
            </div>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var tgModal = document.getElementById('kmTgModal');
            if (tgModal && tgModal.dataset.autoshow === '1') {
                new bootstrap.Modal(tgModal).show();
            }
        });
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/11.1.0/sweetalert2.all.min.js" integrity="sha512-0UUEaq/z58JSHpPgPv8bvdhHFRswZzxJUT9y+Kld5janc9EWgGEVGfWV1hXvIvAJ8MmsR5d4XV9lsuA90xXqUQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <?= script_tag('assets/js/natacode.js') ?>

    <?= $this->renderSection('js') ?>

</body>

</html>