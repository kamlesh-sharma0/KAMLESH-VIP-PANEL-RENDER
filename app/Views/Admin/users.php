<?php

function color($value) {
if($value == 1) {
return "#0000FF";
} else {
return "#FF0000";
}
}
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
    
    .btn-action {
      border-radius: 50px;
      width: 40px;
      height: 40px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: all 0.3s ease;
      margin: 0 5px;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
    }
    
    .btn-edit {
      background: linear-gradient(45deg, #4e73df, #224abe);
      color: white;
    }
    
    .btn-delete {
      background: linear-gradient(45deg, #e74a3b, #be2617);
      color: white;
    }
    
    .btn-action:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
      color: white;
    }
    
    .section-title {
      font-size: 2rem;
      font-weight: 700;
      color: white;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
      margin-bottom: 30px;
      text-align: center;
    }
    
    .info-alert {
      background: rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(10px);
      border: none;
      border-radius: 15px;
      color: white;
      padding: 15px 20px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      margin-bottom: 25px;
    }
</style>
<div class="container py-4 animate__animated animate__fadeIn">
    <h2 class="section-title mb-4"><i class="bi bi-people-fill me-2"></i>User Management</h2>
    <div class="row">
        <div class="col-lg-12">
            <div class="info-alert animate__animated animate__fadeInDown">
                <i class="bi bi-info-circle-fill me-2"></i> <strong>Search Tip:</strong> You can search for users by their username, full name, saldo amount, or uplink.
            </div>
            <div class="admin-card animate__animated animate__fadeInUp">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="bi bi-people me-2"></i> Manage Users
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="input-group" style="width: 300px;">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" id="userSearch" class="form-control" placeholder="Search users...">
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($user_list) : ?>
                    <div class="table-responsive">
                        <table class="admin-table table text-center" style="width:100%" id="usersTable">
                            <thead>
                                <tr>
                                    <th class="rounded-start">ID</th>
                                    <th>Username</th>
                                    <th>Full Name</th>
                                    <th>Role</th>
                                    <th>Saldo</th>
                                    <th>Status</th>
                                    <th>Uplink</th>
                                    <th>Expiration</th>
                                    <th class="rounded-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($user_list as $u) : ?>
                                <tr class="animate__animated animate__fadeIn">
                                    <td><span class="badge bg-primary rounded-pill"><?= $u->id_users ?></span></td>
                                    <td class="fw-bold"><?= $u->username ?></td>
                                    <td><?= $u->fullname ?></td>
                                    <td>
                                        <?php if($u->level == 1) : ?>
                                            <span class="badge bg-danger">Owner</span>
                                        <?php elseif($u->level == 2) : ?>
                                            <span class="badge bg-primary">Admin</span>
                                        <?php else : ?>
                                            <span class="badge bg-info">Reseller</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($u->level == 1) : ?>
                                            <span class="badge bg-secondary">∞</span>
                                        <?php else : ?>
                                            <span class="badge bg-success rounded-pill"><?= $u->saldo ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($u->status == 1) : ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php elseif($u->status == 2) : ?>
                                            <span class="badge bg-danger">Banned</span>
                                        <?php else : ?>
                                            <span class="badge bg-warning text-dark">Expired</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><code class="bg-light p-1 rounded"><?= $u->uplink ?: 'None' ?></code></td>
                                    <td><?= $u->expiration_date ?></td>
                                    <td>
                                        <div class="d-flex justify-content-center">
                                            <a href="user/<?php echo $u->id_users ?>" class="btn-action btn-edit" title="Edit User">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="user/delete/<?php echo $u->id_users ?>" class="btn-action btn-delete" title="Delete User" onclick='return deleteUser()'>
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else : ?>
                    <div class="text-center py-5">
                        <i class="bi bi-people text-muted" style="font-size: 4rem;"></i>
                        <p class="mt-3 text-muted">No users found in the system.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('css') ?>
<?= link_tag("https://cdn.datatables.net/1.10.25/css/dataTables.bootstrap5.min.css") ?>
<?= $this->endSection() ?>

<?= $this->section('js') ?>
<?= script_tag("https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js") ?>
<?= script_tag("https://cdn.datatables.net/1.10.25/js/dataTables.bootstrap5.min.js") ?>
<?= script_tag("https://cdn.jsdelivr.net/npm/sweetalert2@11") ?>

<script>
$(document).ready(function() {
    // Initialize DataTable with custom styling
    var table = $('#usersTable').DataTable({
        "dom": '<"top"f>rt<"bottom"ip>',
        "pageLength": 10,
        "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
        "ordering": true,
        "responsive": true,
        "language": {
            "search": "",
            "searchPlaceholder": "Search...",
            "paginate": {
                "next": '<i class="bi bi-chevron-right"></i>',
                "previous": '<i class="bi bi-chevron-left"></i>'
            }
        },
        "initComplete": function() {
            // Hide the default search box
            $('.dataTables_filter').hide();
            
            // Use our custom search box instead
            $('#userSearch').on('keyup', function() {
                table.search($(this).val()).draw();
            });
            
            // Add animation to rows
            $('#usersTable tbody tr').addClass('animate__animated animate__fadeIn');
        }
    });
    
    // Add row hover effect
    $('#usersTable tbody').on('mouseenter', 'tr', function() {
        $(this).addClass('highlight');
    }).on('mouseleave', 'tr', function() {
        $(this).removeClass('highlight');
    });
});

// Enhanced delete confirmation
function deleteUser() {
    return Swal.fire({
        title: 'Delete User?',
        text: "This action cannot be undone!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74a3b',
        cancelButtonColor: '#4e73df',
        confirmButtonText: 'Yes, delete user',
        cancelButtonText: 'Cancel',
        backdrop: `rgba(0,0,0,0.4)`,
        customClass: {
            confirmButton: 'btn btn-danger',
            cancelButton: 'btn btn-primary'
        },
        buttonsStyling: true
    }).then((result) => {
        if (result.isConfirmed) {
            return true;
        } else {
            return false;
        }
    });
}
</script>
<?= $this->endSection() ?>