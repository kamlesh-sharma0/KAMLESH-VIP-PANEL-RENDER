<?php
include('conn.php');
include('mail.php');

// For Highest id Ref
$sqli = "SELECT * FROM referral_code
ORDER BY id_reff DESC
LIMIT 1;";
$result = mysqli_query($conn, $sqli);
$id_reff = mysqli_fetch_assoc($result);

// For Referral Code
$sql = "SELECT \"Referral\" FROM referral_code";
$result = mysqli_query($conn, $sql);
$refcode = mysqli_fetch_assoc($result);
$row = $refcode;

?>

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
      width: 100%;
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
    
    .admin-table {
      border-collapse: separate;
      border-spacing: 0 10px;
    }
    
    .admin-table thead th {
      border: none;
      background: rgba(78, 115, 223, 0.1);
      color: #4e73df;
      font-weight: 600;
      padding: 15px;
      vertical-align: middle;
    }
    
    .admin-table tbody tr {
      background: white;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
      border-radius: 10px;
      transition: all 0.3s ease;
    }
    
    .admin-table tbody tr:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .admin-table tbody td {
      border: none;
      padding: 15px;
      vertical-align: middle;
    }
    
    .admin-table tbody tr td:first-child {
      border-top-left-radius: 10px;
      border-bottom-left-radius: 10px;
    }
    
    .admin-table tbody tr td:last-child {
      border-top-right-radius: 10px;
      border-bottom-right-radius: 10px;
    }
</style>

<div class="container py-4 animate__animated animate__fadeIn">
    <h2 class="section-title mb-4"><i class="bi bi-person-plus-fill me-2"></i><?= $title ?> Management</h2>
    <div class="row">
        <div class="col-lg-12 mb-4">
            <?= $this->include('Layout/msgStatus') ?>
        </div>
        <div class="col-lg-4">
            <div class="admin-card animate__animated animate__fadeInLeft">
                <div class="card-header">
                    <i class="bi bi-qr-code me-2"></i> Create <?= $title ?>
                </div>
                <div class="card-body">
                    <?= form_open() ?>

                    <div class="mb-4">
                        <label for="set_saldo" class="form-label">Set Saldo Amount</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
                            <input type="number" class="form-control" name="set_saldo" id="set_saldo" minlength="1" maxlength="11" value="5" placeholder="Enter saldo amount">
                        </div>
                        <?php if ($validation->hasError('set_saldo')) : ?>
                            <small class="text-danger ms-2"><?= $validation->getError('set_saldo') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <label for="accExpire" class="form-label">Account Expiration</label>
                        <?= form_dropdown(['class' => 'form-select', 'name' => 'accExpire', 'id' => 'accExpire'], $accExpire, old('accExpire') ?: '') ?>
                        <?php if ($validation->hasError('accExpire')) : ?>
                            <small class="text-danger ms-2"><?= $validation->getError('accExpire') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <label for="accLevel" class="form-label">Account Level</label>
                        <?= form_dropdown(['class' => 'form-select', 'name' => 'accLevel', 'id' => 'accLevel'], $accLevel, old('accLevel') ?: '') ?>
                        <?php if ($validation->hasError('accLevel')) : ?>
                            <small class="text-danger ms-2"><?= $validation->getError('accLevel') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" name="unlimited" id="unlimited" value="1" <?= old('unlimited') ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="unlimited">
                            Unlimited Code
                            <small class="d-block text-muted">Unlimited users, unlimited saldo, valid till 2099</small>
                        </label>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-admin">
                            <i class="bi bi-plus-circle me-2"></i> Create Referral Code
                        </button>
                    </div>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
    <div class="col-lg-8">
        <?php if ($code) : ?>
            <div class="admin-card animate__animated animate__fadeInRight">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="bi bi-list-check me-2"></i> Referral Codes
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <div class="badge bg-light text-primary rounded-pill px-3 py-2">
                            Total: <?= $total_code ?>
                        </div>
                        <div class="badge bg-danger rounded-pill px-3 py-2">
                            <i class="bi bi-graph-up-arrow me-1"></i> Uses: <?= $total_uses ?? 0 ?>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="admin-table table text-center" style="width:100%">
                            <thead>
                                <tr>
                                    <th class="rounded-start">ID</th>
                                    <th>Referral</th>
                                    <th>Hashed</th>
                                    <th>Saldo</th>
                                    <th>Level</th>
                                    <th>Expiration</th>
                                    <th>Used by</th>
                                    <th>Uses</th>
                                    <th class="rounded-end">Create by</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($code as $c) : ?>
                                    <tr class="animate__animated animate__fadeIn">
                                        <td><span class="badge bg-primary rounded-pill"><?= $c->id_reff ?></span></td>
                                        <td><span class="fw-bold text-primary"><?= $c->Referral ?></span>
                                            <?php if (!empty($c->unlimited)) : ?>
                                                <span class="badge bg-danger rounded-pill ms-1">UNLIMITED</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><code class="bg-light p-1 rounded"><?= substr($c->code, 1, 15) ?></code></td>
                                        <td><span class="badge bg-success rounded-pill"><?= !empty($c->unlimited) ? 'Unlimited' : '₹' . $c->set_saldo ?></span></td>
                                        <td><span class="badge bg-info rounded-pill"><?= $c->level ?></span></td>
                                        <td><?= $c->acc_expiration ?></td>
                                        <td><?= !empty($c->unlimited) ? '<span class="badge bg-danger">Unlimited users</span>' : ($c->used_by ?: '<span class="text-muted">Not used</span>') ?></td>
                                        <td><span class="badge bg-primary rounded-pill"><i class="bi bi-people-fill me-1"></i><?= (int) ($c->used_count ?? 0) ?>×</span></td>
                                        <td><?= $c->created_by ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else : ?>
            <div class="admin-card animate__animated animate__fadeIn">
                <div class="card-body text-center py-5">
                    <i class="bi bi-qr-code text-muted" style="font-size: 4rem;"></i>
                    <p class="mt-3 text-muted">No referral codes have been created yet.</p>
                    <p class="text-primary">Create your first referral code using the form.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<br><br>
<?= $this->endSection() ?>