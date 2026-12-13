<?= $this->extend('Layout/Starter') ?>

<?= $this->section('content') ?>
<!-- Add Animate.css for animations -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
<?= link_tag('assets/css/keys-page.css') ?>

<!-- Keys Header -->
<div class="keys-header mb-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="keys-title">Key Management</h1>
                <p class="keys-subtitle">Manage all your registered keys in one place</p>
            </div>
            <div class="col-md-4 text-md-end text-center">
                <img src="<?= base_url('logo-kamlesh.jpg') ?>" alt="KAMLESH Logo" class="rounded-circle" style="width: 60px; height: 60px; object-fit: cover; border: 3px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-12">
            <?= $this->include('Layout/msgStatus') ?>
        </div>
        <div class="col-lg-12">
            <div class="card shadow-lg mb-5 animate__animated animate__fadeIn">
                <div class="card-body p-0">
                    <div class="p-4" style="background: linear-gradient(135deg, #1A0A10, #0B0D14); color: white; border-bottom: 1px solid rgba(255,46,77,.25);">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0"><i class="bi bi-key me-2"></i> Registered Keys</h5>
                            </div>
                            <div class="d-flex align-items-center flex-wrap">
                                <a class="btn btn-sm me-1 mb-1" style="background: linear-gradient(135deg,#FF2E4D,#C81E39); color: #fff; font-size: 12px; padding: 6px 12px; border-radius: 50px; border: none;" onclick='return deleteAllKey()' href="<?= site_url('keys/deleteKeys') ?>" input type='submit' value='deleteAllKey'>
                                    <i class="bi bi-trash-fill"></i> Delete All
                                </a>
                                
                                <a class="btn btn-sm me-1 mb-1" style="background: linear-gradient(135deg,#F6C23E,#A9761D); color: #1A1203; font-size: 12px; padding: 6px 12px; border-radius: 50px; border: none;" onclick='return resetAll()' href="<?= site_url('keys/resetAll')  ?>" input type='submit' value='resetAll'>
                                    <i class="bi bi-arrow-repeat"></i> Reset All
                                </a>
                                
                                <a class="btn btn-sm me-1 mb-1" style="background: #2A2D36; color: #F8FAFC; font-size: 12px; padding: 6px 12px; border-radius: 50px; border: 1px solid rgba(255,255,255,.14);" onclick='return unusedDelete()' href="<?= site_url('keys/start')  ?>" input type='submit' value='unusedDelete'>
                                    <i class="bi bi-trash-fill"></i> Delete Unused
                                </a>
                                
                                <a class="btn btn-sm me-1 mb-1" style="background: linear-gradient(135deg,#FF2E4D,#C81E39); color: #fff; font-size: 12px; padding: 6px 12px; border-radius: 50px; border: none;" href="<?= site_url('keys/generate') ?>">
                                    <i class="bi bi-plus-circle"></i> New Key
                                </a>
                                
                                <div class="ms-2">
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="blur-out">
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($keylist) : ?>
                            <div class="table-responsive">
                                <table id="datatable" class="table table-borderless table-hover text-center animate__animated animate__fadeIn" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th class="rounded-start">#</th>
                                            <th>Game</th>
                                            <th>User Keys</th>
                                            <th>Devices</th>
                                            <th>Duration</th>
                                            <th>Expired</th>
                                            <th class="rounded-end">Action</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        <?php else : ?>
                            <div class="text-center py-5 animate__animated animate__fadeIn">
                                <i class="bi bi-key-fill text-muted" style="font-size: 4rem;"></i>
                                <p class="mt-3 text-muted">No keys available to display</p>
                                <a href="<?= site_url('keys/generate') ?>" class="btn btn-primary mt-2">
                                    <i class="bi bi-plus-circle me-1"></i> Create New Key
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('css') ?>
<?= link_tag("https://cdn.datatables.net/1.10.25/css/dataTables.bootstrap5.min.css") ?>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<?= $this->endSection() ?>

<?= $this->section('js') ?>
<?= script_tag("https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js") ?>
<?= script_tag("https://cdn.datatables.net/1.10.25/js/dataTables.bootstrap5.min.js") ?>
<script>
    $(document).ready(function() {
        var table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            createdRow: function(row, data, dataIndex) {
                var labels = ['#', 'Game', 'User Keys', 'Devices', 'Duration', 'Expired', 'Action'];
                $(row).find('td').each(function(i) {
                    $(this).attr('data-label', labels[i] || '');
                });
            },
            order: [
                [0, "desc"]
            ],
            ajax: "<?= site_url('keys/api') ?>",
            columns: [{
                    data: 'id',
                    name: 'id_keys'
                },
                {
                    data: 'game',
                },
                {
                    data: 'user_key',
                    render: function(data, type, row, meta) {
                        var is_valid = (row.status == 'Active') ? "text-success" : "text-danger";
                        return `<span class="${is_valid} keyBlur key-sensi">${(row.user_key ? row.user_key : '&mdash;')}</span> `;
                    }
                },
                {
                    data: 'devices',
                    render: function(data, type, row, meta) {
                        var totalDevice = (row.devices ? row.devices : 0);
                        return `<span id="devMax-${row.user_key}">${totalDevice}/${row.max_devices}</span>`;
                    }
                },
                {
                    data: 'duration',
                    render: function(data, type, row, meta) {
                        return row.duration;
                    }
                },
                {
                    data: 'expired',
                    name: 'expired_date',
                    render: function(data, type, row, meta) {
                        return row.expired ? `<span class="badge bg-light text-dark">${row.expired}</span>` : '<span class="badge bg-secondary">not started</span>';
                    }
                },
                {
                    data: null,
                    render: function(data, type, row, meta) {
                        var btnReset = `<button class="btn action-btn btn-outline-warning btn-sm" onclick="resetUserKey('${row.user_key}')"
                        data-bs-toggle="tooltip" data-bs-placement="top" title="Reset key"><i class="bi bi-bootstrap-reboot"></i></button>`;
                        var btnDelete = `<button class="btn action-btn btn-outline-danger btn-sm" onclick="deleteUserKey('${row.user_key}')"
                        data-bs-toggle="tooltip" data-bs-placement="top" title="Delete key"><i class="bi bi-trash"></i></button>`;
                        var btnEdits = `<a href="${window.location.origin}/keys/${row.id}" class="btn action-btn btn-outline-dark btn-sm"
                        data-bs-toggle="tooltip" data-bs-placement="top" title="Edit key"><i class="bi bi-pencil-square"></i></a>`;
                        return `<div class="d-inline-block">${btnReset} ${btnDelete} ${btnEdits}</div>`;
                    }
                }
            ]
        });

        $("#blur-out").change(function() {
            if ($(this).is(":checked")) {
                $(".keyBlur").removeClass("key-sensi");
            } else {
                $(".keyBlur").addClass("key-sensi");
            }
        });
        
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    });
    
    function deleteUserKey(keys) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#FF2E4D',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete'
        }).then((result) => {
            if (result.isConfirmed) {
                Toast.fire({
                    icon: 'info',
                    title: 'Please wait...'
                })

                var base_url = window.location.origin;
                var api_url = `${base_url}/keys/delete`;
                $.getJSON(api_url, {
                        userkey: keys,
                        delete: 1
                    },
                    function(data, textStatus, jqXHR) {
                        if (textStatus == 'success') {
                            if (data.registered) {
                                if (data.delete) {
                                    $(`#devMax-${keys}`).html(`0/${data.devices_max}`);
                                    Swal.fire(
                                        'Deleted!',
                                        'Redirecting to Key Dashboard.',
                                        'success'
                                    )
                                    location.reload()
                                } else {
                                    Swal.fire(
                                        'Failed!',
                                        data.devices_total ? "You don't have any access to this user." : "Only Admin can delete the user.",
                                        data.devices_total ? 'error' : 'error'
                                    )
                                }
                            } else {
                                Swal.fire(
                                    'Failed!',
                                    "User key no longer exists.",
                                    'error'
                                )
                            }
                        }
                    }
                );
            }
        });
    }
     
    function deleteAllKey() {
      return confirm('Are you sure you want to delete all keys?');  
    };
    
    function resetAll() {
      return confirm('Are you sure you want to reset all keys?');  
    };
    
    function unusedDelete() {
     return confirm('Are you sure you want to delete un-used keys?');
    };

    function resetUserKey(keys) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#FF2E4D',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, reset'
        }).then((result) => {
            if (result.isConfirmed) {
                Toast.fire({
                    icon: 'info',
                    title: 'Please wait...'
                })

                var base_url = window.location.origin;
                var api_url = `${base_url}/keys/reset`;
                $.getJSON(api_url, {
                        userkey: keys,
                        reset: 1
                    },
                    function(data, textStatus, jqXHR) {
                        if (textStatus == 'success') {
                            if (data.registered) {
                                if (data.reset) {
                                    $(`#devMax-${keys}`).html(`0/${data.devices_max}`);
                                    Swal.fire(
                                        'Reset!',
                                        'Your key has been reset.',
                                        'success'
                                    )
                                } else {
                                    Swal.fire(
                                        'Failed!',
                                        data.devices_total ? "You don't have any access to this user." : "User key devices already reset.",
                                        data.devices_total ? 'error' : 'warning'
                                    )
                                }
                            } else {
                                Swal.fire(
                                    'Failed!',
                                    "User key no longer exists.",
                                    'error'
                                )
                            }
                        }
                    }
                );
            }
        });
    }
</script>
<?= $this->endSection() ?>