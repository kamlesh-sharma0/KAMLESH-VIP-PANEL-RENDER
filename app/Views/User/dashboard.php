<?php
include('conn.php');
include('mail.php');
include('UserMail.php');

// For Credits
$sql = "SELECT * FROM credit where id=1";
$result = mysqli_query($conn, $sql);
$credit = mysqli_fetch_assoc($result);

// For Keys count
$sql = "SELECT COUNT(*) as id_keys FROM keys_code";
$result = mysqli_query($conn, $sql);
$keycount = mysqli_fetch_assoc($result);

// For Active Keys count
$sql = "SELECT COUNT(devices) as devices FROM keys_code";
$result = mysqli_query($conn, $sql);
$active = mysqli_fetch_assoc($result);

// For In-Active Keys Count
$sql = "SELECT COUNT(*) as devices FROM keys_code where devices IS NULL";
$result = mysqli_query($conn, $sql);
$inactive = mysqli_fetch_assoc($result);

// For Users Count
$sql = "SELECT COUNT(*) as id_users FROM users";
$result = mysqli_query($conn, $sql);
$users = mysqli_fetch_assoc($result);

$userid = session()->userid;
$sql = "SELECT `expiration_date` FROM `users` WHERE `id_users` = '".$userid."'";
$query = mysqli_query($conn, $sql);
$period = mysqli_fetch_assoc($query);

function HoursToDays($value)
{
    if($value == 1) {
       return "$value Hour";
    } else if($value >= 2 && $value < 24) {
       return "$value Hours";
    } else if($value == 24) {
       $darkespyt = $value/24;
       return "$darkespyt Day";
    } else if($value > 24) {
       $darkespyt = $value/24;
       return "$darkespyt Days";
    }
}

$dateTime = strtotime($period['expiration_date']);
$getDateTime = date("F d, Y H:i:s", $dateTime);

?>

<?= $this->extend('Layout/Starter') ?>
<?= $this->section('content') ?>

<!-- Custom styles for this template-->
<style>
    @import 'https://fonts.googleapis.com/css?family=Nova+Mono|Eczar';
    @import 'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap';
    
    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f8f9fc;
    }
    
    .dashboard-header {
        background: linear-gradient(135deg, #00BCD4, #2196F3);
        color: white;
        padding: 20px 0;
        border-radius: 0 0 20px 20px;
        margin-bottom: 25px;
        box-shadow: 0 4px 20px rgba(0, 188, 212, 0.3);
    }
    
    .dashboard-title {
        font-weight: 700;
        margin-bottom: 5px;
    }
    
    .dashboard-subtitle {
        opacity: 0.8;
        font-weight: 300;
    }
    
    .user-avatar {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        border: 3px solid white;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        object-fit: cover;
    }
    
    #exp {
      text-align: center;
      font-size: 18px;
      font-weight: 600;
      color: #00BCD4;
      text-shadow: 0 0 10px rgba(0, 188, 212, 0.3);
    }
    
    /* Card styles */
    .card {
      transition: all 0.3s ease;
      border: none;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
      margin-bottom: 20px;
    }
    
    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1) !important;
    }
    
    .card-header {
      background: white !important;
      color: #333 !important;
      border-bottom: 1px solid rgba(0,0,0,0.05);
      font-weight: 600;
      padding: 15px 20px;
    }
    
    .card-body {
      padding: 20px;
    }
    
    /* Stat cards */
    .stat-card {
      border-radius: 15px;
      padding: 20px;
      height: 100%;
      position: relative;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .stat-card .icon {
      position: absolute;
      right: 20px;
      top: 20px;
      font-size: 48px;
      opacity: 0.2;
    }
    
    .stat-card .stat-title {
      font-size: 14px;
      font-weight: 500;
      text-transform: uppercase;
      margin-bottom: 10px;
      color: rgba(255,255,255,0.8);
    }
    
    .stat-card .stat-value {
      font-size: 28px;
      font-weight: 700;
      margin-bottom: 5px;
      color: white;
    }
    
    .stat-card .stat-desc {
      font-size: 12px;
      opacity: 0.7;
      color: white;
    }
    
    .bg-gradient-primary {
      background: linear-gradient(45deg, #4e73df, #224abe);
    }
    
    .bg-gradient-success {
      background: linear-gradient(45deg, #1cc88a, #13855c);
    }
    
    .bg-gradient-info {
      background: linear-gradient(45deg, #36b9cc, #258391);
    }
    
    .bg-gradient-warning {
      background: linear-gradient(45deg, #f6c23e, #dda20a);
    }
    
    /* List group */
    .list-group-item {
      border: none;
      padding: 15px;
      margin-bottom: 5px;
      border-radius: 10px !important;
      transition: all 0.3s ease;
      background-color: #f8f9fc;
    }
    
    .list-group-item:hover {
      background-color: #eaecf4;
      transform: translateX(5px);
    }
    
    .badge {
      padding: 8px 12px;
      border-radius: 30px;
      font-weight: 500;
      font-size: 12px;
      transition: all 0.3s ease;
    }
    
    .list-group-item:hover .badge {
      transform: scale(1.1);
    }
    
    /* Table styles */
    .table {
      border-collapse: separate;
      border-spacing: 0 8px;
    }
    
    .table tr {
      border-radius: 10px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.05);
      transition: all 0.3s ease;
    }
    
    .table td {
      padding: 12px 15px;
      vertical-align: middle;
      border: none;
      background-color: white;
    }
    
    .table tr td:first-child {
      border-top-left-radius: 10px;
      border-bottom-left-radius: 10px;
    }
    
    .table tr td:last-child {
      border-top-right-radius: 10px;
      border-bottom-right-radius: 10px;
    }
    
    .table-hover tbody tr:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    /* Chart containers */
    .chart-container {
      position: relative;
      height: 250px;
      width: 100%;
    }
    
    @media only screen and (max-width: 768px){
      .stat-card {
        margin-bottom: 20px;
      }
      .dashboard-header {
        text-align: center;
      }
      .user-avatar {
        margin-bottom: 15px;
      }
    }
</style>

<!-- Dashboard Header -->
<div class="dashboard-header mb-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="dashboard-title">Welcome, <?= esc($user->fullname ?: $user->username) ?></h1>
                <p class="dashboard-subtitle">Here's what's happening with your account today.</p>
            </div>
            <div class="col-md-4 text-md-end text-center">
                <img src="<?= base_url('logo-kamlesh.jpg') ?>" alt="KAMLESH Logo" class="user-avatar">
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="row">
        <div class="col-lg-12">
            <?= $this->include('Layout/msgStatus') ?>
        </div>
    </div>
    
    <!-- Stats Cards -->
    <div class="row">
        <!-- Account Expiration -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-gradient-primary">
                <i class="bi bi-calendar-check icon"></i>
                <div class="stat-title">Account Expiration</div>
                <div class="stat-value" id="exp"></div>
                <div class="stat-desc">Time remaining</div>
            </div>
        </div>

        <!-- Total Balance -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-gradient-info">
                <i class="bi bi-wallet2 icon"></i>
                <div class="stat-title">Total Balance</div>
                <div class="stat-value"><?= $user->saldo >= 2000000000 ? 'Unlimited' : '₹' . $user->saldo ?></div>
                <div class="stat-desc">Available funds</div>
            </div>
        </div>

        <!-- Total Keys -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-gradient-success">
                <i class="bi bi-key icon"></i>
                <div class="stat-title">Total Keys</div>
                <div class="stat-value"><?php echo $keycount['id_keys']; ?></div>
                <div class="stat-desc">Generated keys</div>
            </div>
        </div>

        <!-- Total Users -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card bg-gradient-warning">
                <i class="bi bi-people icon"></i>
                <div class="stat-title">Total Users</div>
                <div class="stat-value"><?php echo $users['id_users']; ?></div>
                <div class="stat-desc">Registered accounts</div>
            </div>
        </div>
    </div>

    <!-- Information and Created Keys -->
    <div class="row mt-2">
        <!-- User Information -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold">User Information</h6>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-person-badge me-2"></i> Role</span>
                            <span class="badge bg-primary"><?= getLevel($user->level) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-wallet2 me-2"></i> Balance</span>
                            <span class="badge bg-success"><?= $user->saldo >= 2000000000 ? 'Unlimited' : '₹' . $user->saldo ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-clock-history me-2"></i> Login Time</span>
                            <span class="badge bg-info"><?= $time::parse(session()->time_since)->humanize() ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-box-arrow-right me-2"></i> Auto Log-out</span>
                            <span class="badge bg-warning text-dark"><?= $time::now()->difference($time::parse(session()->time_login))->humanize() ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Created Keys -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold">Created Keys</h6>
                    <a href="#" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Type</th>
                                    <th>Key</th>
                                    <th>Duration</th>
                                    <th>Devices</th>
                                    <th>Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $h) : ?>
                                    <?php $in = explode("|", $h->info) ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark">#3812<?= $h->id_history ?></span></td>
                                        <td><?= $in[0] ?></td>
                                        <td><span class="badge bg-light text-dark"><?= $in[1] ?>**</span></td>
                                        <td><span class="badge bg-light text-dark"><?= HoursToDays($in[2]); ?></span></td>
                                        <td><span class="badge bg-primary"><?= $in[3] ?> Devices</span></td>
                                        <td><span class="badge bg-light text-muted"><?= $time::parse($h->created_at)->humanize() ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
</div>

<script>
    // Expiration countdown
    var countDownTimer = new Date("<?php echo "$getDateTime"; ?>").getTime();
    // Update the count down every 1 second
    var interval = setInterval(function() {
        var current = new Date().getTime();
        // Find the difference between current and the count down date
        var diff = countDownTimer - current;
        // Countdown Time calculation for days, hours, minutes and seconds
        var days = Math.floor(diff / (1000 * 60 * 60 * 24));
        var hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        var minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        var seconds = Math.floor((diff % (1000 * 60)) / 1000);

        document.getElementById("exp").innerHTML = days + "d " + hours + "h " +
        minutes + "m " + seconds + "s";
        // Display Expired, if the count down is over
        if (diff < 0) {
            clearInterval(interval);
            document.getElementById("exp").innerHTML = "EXPIRED";
        }
    }, 1000);
</script>

<?= $this->endSection() ?>