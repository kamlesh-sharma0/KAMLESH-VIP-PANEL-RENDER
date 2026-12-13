<?= $this->extend('Layout/Starter') ?>

<?= $this->section('content') ?>
<!-- Add Animate.css for animations -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
<style>
    body {
      background: linear-gradient(135deg, #00BCD4, #2196F3);
      background-size: 400% 400%;
      animation: gradient 15s ease infinite;
      min-height: 100vh;
      font-family: 'Poppins', sans-serif;
    }
    
    @keyframes gradient {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    
    /* Card styles */
    .card {
      transition: all 0.3s ease;
      border: none;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
    }
    
    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15) !important;
    }
    
    /* Card header */
    .card-header {
      background: linear-gradient(45deg, #00BCD4, #2196F3) !important;
      color: white !important;
      border-bottom: none;
      padding: 20px !important;
      position: relative;
      overflow: hidden;
      border-radius: 15px 15px 0 0 !important;
    }
    
    .card-header:after {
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
    
    .card:hover .card-header:after {
      opacity: 1;
    }
    
    .card-body {
      padding: 25px !important;
    }
    
    /* Form controls */
    .form-control, .form-select {
      transition: all 0.3s ease;
      border: 1px solid rgba(0, 0, 0, 0.1);
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
      padding: 12px 20px;
      height: auto;
      font-size: 15px;
      border-radius: 50px !important;
    }
    
    .form-control:focus, .form-select:focus {
      border-color: #00BCD4;
      box-shadow: 0 0 0 0.25rem rgba(0, 188, 212, 0.25);
      transform: translateY(-2px);
    }
    
    /* Button styles */
    .btn {
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
      border-radius: 50px;
    }
    
    .btn-primary {
      background: linear-gradient(45deg, #00BCD4, #2196F3);
      border: none;
      box-shadow: 0 4px 10px rgba(0, 188, 212, 0.3);
    }
    
    .btn-primary:hover {
      background: linear-gradient(45deg, #2196F3, #00BCD4);
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(0, 188, 212, 0.4);
    }
    
    .btn-outline-dark:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    }
    
    .btn-circle {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0;
      background: rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(5px);
      border: 1px solid rgba(255, 255, 255, 0.3);
    }
    
    /* Alert animations */
    .alert {
      animation: slideDown 0.5s ease forwards;
      border: none;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      position: relative;
      overflow: hidden;
      border-radius: 15px;
    }
    
    .alert-success {
      background: linear-gradient(45deg, rgba(28, 200, 138, 0.1), rgba(28, 200, 138, 0.2));
      border-left: 4px solid #1cc88a;
    }
    
    @keyframes slideDown {
      0% {
        opacity: 0;
        transform: translateY(-20px);
      }
      100% {
        opacity: 1;
        transform: translateY(0);
      }
    }
    
    /* Key highlight */
    .key-sensi {
      background: linear-gradient(45deg, #00BCD4, #2196F3);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      font-weight: bold;
      display: inline-block;
      animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
      0% {
        text-shadow: 0 0 0 rgba(0, 188, 212, 0);
      }
      70% {
        text-shadow: 0 0 10px rgba(0, 188, 212, 0.5);
      }
      100% {
        text-shadow: 0 0 0 rgba(0, 188, 212, 0);
      }
    }
    
    /* Form labels */
    .form-label {
      font-weight: 600;
      color: #00BCD4;
      margin-bottom: 0.5rem;
    }
    
    /* Copy button styles */
    .copy-btn {
      transition: all 0.3s ease;
      background: linear-gradient(45deg, #1cc88a, #0ca678);
      border: none;
      box-shadow: 0 2px 5px rgba(28, 200, 138, 0.3);
      border-radius: 50px;
    }
    
    .copy-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(28, 200, 138, 0.4);
    }
    
    /* Copy popup styles */
    .copy-popup {
      position: fixed;
      top: 20px;
      right: 20px;
      z-index: 9999;
      opacity: 0;
      transform: translateY(-20px);
      transition: all 0.3s ease;
      pointer-events: none;
    }
    
    .copy-popup.show {
      opacity: 1;
      transform: translateY(0);
    }
    
    .copy-popup-content {
      background: white;
      padding: 12px 20px;
      border-radius: 8px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      font-weight: 500;
      display: flex;
      align-items: center;
      border-left: 4px solid #1cc88a;
    }
    
    /* Toggle switch */
    .form-check-input {
      width: 3em;
      height: 1.5em;
      margin-top: 0;
      background-color: rgba(0, 188, 212, 0.2);
      border-color: rgba(0, 188, 212, 0.3);
    }
    
    .form-check-input:checked {
      background-color: #00BCD4;
      border-color: #00BCD4;
    }
    
    .form-check-input:focus {
      box-shadow: 0 0 0 0.25rem rgba(0, 188, 212, 0.25);
      border-color: #00BCD4;
    }
    
    /* Header styles */
    .generate-header {
      background: linear-gradient(135deg, #00BCD4, #2196F3);
      color: white;
      padding: 20px 0;
      border-radius: 0 0 20px 20px;
      margin-bottom: 25px;
      box-shadow: 0 4px 20px rgba(0, 188, 212, 0.3);
    }
    
    .generate-title {
      font-weight: 700;
      margin-bottom: 5px;
    }
    
    .generate-subtitle {
      opacity: 0.8;
      font-weight: 300;
    }
</style>

<!-- Generate Header -->
<div class="generate-header mb-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="generate-title">Generate New Key</h1>
                <p class="generate-subtitle">Create license keys for your users</p>
            </div>
            <div class="col-md-4 text-md-end text-center">
                <img src="<?= base_url('logo-kamlesh.jpg') ?>" alt="KAMLESH Logo" class="rounded-circle" style="width: 60px; height: 60px; object-fit: cover; border: 3px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <?= $this->include('Layout/msgStatus') ?>
            <?php if (session()->getFlashdata('user_key')) : ?>
                <div class="alert alert-success animate__animated animate__fadeIn" role="alert">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-check-circle-fill text-success me-2" style="font-size: 1.5rem;"></i>
                        <h5 class="mb-0">Key Generated Successfully!</h5>
                    </div>
                    <div class="mt-3 p-3 bg-white rounded-3">
                        <div class="mb-2"><strong>Game:</strong> <?= session()->getFlashdata('game') ?> / <?= session()->getFlashdata('duration') ?> Days</div>
                        <div class="mb-2">
                            <strong>License:</strong> 
                            <span class="key-sensi d-block p-2 bg-light rounded-3 my-1" id="generatedKey"><?= session()->getFlashdata('user_key') ?></span>
                            <button class="btn btn-sm copy-btn mt-1" onclick="copyKey()"><i class="bi bi-clipboard me-1"></i> Copy Key</button>
                        </div>
                        <div class="mb-2"><strong>Devices:</strong> Available for <?= session()->getFlashdata('max_devices') ?> Devices</div>
                        <div class="mt-3 pt-2 border-top">
                            <small>
                                <i>Duration will start when license login.</i><br>
                                <i class="bi bi-wallet"></i> Saldo Reduce:
                                <span class="text-danger">-<?= session()->getFlashdata('fees') ?></span>
                                (Total left <?= $user->saldo ?>$)
                            </small>
                        </div>
                    </div>
                    <div id="copyAlert" class="copy-popup">
                        <div class="copy-popup-content">
                            <i class="bi bi-check-circle-fill text-success me-2"></i> Key copied to clipboard!
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <div class="card shadow h-100 animate__animated animate__fadeIn">
                <div class="card-header">
                    <div class="row">
                        <div class="col-10 text-start">
                            <h4 class="mb-0"><i class="bi bi-key-fill me-2"></i>Create Key</h4>
                        </div>
                        <div class="col-2 text-end">
                            <a class="btn btn-circle" href="<?= site_url('keys') ?>"><i class="bi bi-people"></i></a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?= form_open() ?>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="game" class="form-label"><i class="bi bi-controller me-1"></i> Games</label>
                            <?= form_dropdown(['class' => 'form-select', 'name' => 'game', 'id' => 'game'], $game, old('game') ?: '') ?>
                            <?php if ($validation->hasError('game')) : ?>
                                <small id="help-game" class="text-danger"><?= $validation->getError('game') ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="max_devices" class="form-label"><i class="bi bi-phone me-1"></i> Max Devices</label>
                            <input type="number" name="max_devices" id="max_devices" class="form-control" placeholder="1" value="<?= old('max_devices') ?: 1 ?>">
                            <?php if ($validation->hasError('game')) : ?>
                                <small id="help-max_devices" class="text-danger"><?= $validation->getError('max_devices') ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group mb-4">
                        <label for="duration" class="form-label"><i class="bi bi-calendar-check me-1"></i> Duration</label>
                        <?= form_dropdown(['class' => 'form-select', 'name' => 'duration', 'id' => 'duration'], $duration, old('duration') ?: '') ?>
                        <?php if ($validation->hasError('duration')) : ?>
                            <small id="help-duration" class="text-danger"><?= $validation->getError('duration') ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group mb-4">
                        <div class="d-flex align-items-center mb-3">
                            <label class="form-check-label me-3" for="check"><i class="bi bi-pencil-square me-1"></i> Custom Key</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" minlength="4" maxlength="32" value="" name="check" onchange="fupi(this)" id="check">
                            </div>
                        </div>

                        <div id="custom-key-section" class="mb-4 animate__animated animate__fadeIn">
                            <label for="custom" id="cuslabel" class="form-label">Type Your Key</label>
                            <input type="text" minlength="4" maxlength="32" name="cuslicense" class="form-control" id="custom">
                        </div>
                        
                        <div id="bulk-keys-section" class="mb-4 animate__animated animate__fadeIn">
                            <label for="hulala" id="labula" class="form-label"><i class="bi bi-stack me-1"></i> Bulk Keys</label>         
                            <select class="form-select" aria-label="Default select example" id="hulala" name="loopcount">
                                <option value="5">1 Key</option>
                                <option value="1">5 Keys</option>
                                <option value="2">10 Keys</option>
                                <option value="3">25 Keys</option>
                                <option value="3">50 Keys</option>
                            </select>
                        </div>
                    </div>
                    
                    <input type="text" id="textinput" name="custominput" hidden>
                    
                    <div class="form-group mb-4">
                        <label for="estimation" class="form-label"><i class="bi bi-calculator me-1"></i> Estimation</label>
                        <input type="text" id="estimation" class="form-control" placeholder="Your order will total" readonly>
                    </div>
                    <div class="form-group text-center">
                        <button type="submit" class="btn btn-primary rounded-pill px-5 py-3 w-100">
                            <i class="bi bi-key me-2"></i> Create Key
                        </button>
                    </div>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('css') ?>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<?= $this->endSection() ?>

<?= $this->section('js') ?>
<script>
    function copyKey() {
        var keyText = document.getElementById('generatedKey').innerText;
        navigator.clipboard.writeText(keyText).then(function() {
            // Show popup
            var popup = document.getElementById('copyAlert');
            popup.classList.add('show');
            
            // Hide popup after 3 seconds
            setTimeout(function() {
                popup.classList.remove('show');
            }, 3000);
        });
    }
    
    $(document).ready(function() {
        var price = JSON.parse('<?= $price ?>');
        getPrice(price);
        // When selected
        $("#max_devices, #duration, #game").change(function() {
            getPrice(price);
        });
        // try to get price
        function getPrice(price) {
            var price = price;
            var device = $("#max_devices").val();
            var durate = $("#duration").val();
            var gprice = price[durate];
            if (gprice != NaN) {
                var result = (device * gprice);
                $("#estimation").val(result);
            } else {
                $("#estimation").val('Estimation error');
            }
        }
    });
    
    function getOption() {
        var kop = document.getElementById('keysmode').value;
    }
    
    $(document).ready(function() {
        // Initialize UI - hide custom key section by default
        $("#custom-key-section").hide();
        
        // Add animation to the form fields
        $(".form-control, .form-select").addClass("animate__animated animate__fadeIn");
        
        // Set the default value for the form processing
        document.getElementById("textinput").value = "auto";
        
        // Add animation to the button
        $(".btn-primary").addClass("animate__animated animate__pulse animate__delay-1s");
    });

    function fupi(obj) {
        if($(obj).is(":checked")){
            // Show custom key section, hide bulk keys section
            $("#custom-key-section").show();
            $("#bulk-keys-section").hide();
            
            // Reset bulk keys dropdown to default
            $('#hulala option').prop('selected', function() {
                return this.defaultSelected;
            });
            
            // Set input value for form processing
            document.getElementById("textinput").value = "custom";
            
            // Focus on the custom key input
            setTimeout(function() {
                $("#custom").focus();
            }, 100);
        } else {
            // Hide custom key section, show bulk keys section
            $("#custom-key-section").hide();
            $("#bulk-keys-section").show();
            
            // Set input value for form processing
            document.getElementById("textinput").value = "auto";
        }
    }
</script>
<?= $this->endSection() ?>