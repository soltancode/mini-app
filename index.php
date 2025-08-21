<?php
require __DIR__ . '/csrf.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr" crossorigin="anonymous">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        body {
            background: #f8f9fa
        }

        .card {
            max-width: 520px;
            margin: 5vh auto
        }

        .is-invalid+.invalid-feedback {
            display: block
        }
    </style>
</head>

<body>
    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="card-title mb-3">Register</h5>
            <div id="alertBox"></div>
            <form id="regForm" novalidate>
                <input type="hidden" name="_token" value="<?= csrf_token(); ?>">
                <div class="mb-3">
                    <label class="form-label">Full name *</label>
                    <input type="text" name="full_name" class="form-control" maxlength="120" required>
                    <div class="invalid-feedback">Full name is required</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" maxlength="120" required>
                    <div class="invalid-feedback">Valid email is required</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Company (optional)</label>
                    <input type="text" name="company" class="form-control" maxlength="120">
                </div>
                <button type="submit" class="btn btn-primary w-100" id="btnSubmit">Submit</button>
            </form>
        </div>
    </div>


    <script>
        $(function() {
            const $form = $('#regForm');
            const $btn = $('#btnSubmit');
            const $alert = $('#alertBox');


            function showAlert(type, msg) {
                $alert.html(`<div class="alert alert-${type}">${msg}</div>`);
            }


            $form.on('submit', function(e) {
                e.preventDefault();
                $alert.empty();
                $btn.prop('disabled', true).text('Submitting...');

                // Clear client-side errors
                $form.find('.is-invalid').removeClass('is-invalid');

                $.ajax({
                    url: 'register.php',
                    method: 'POST',
                    data: $form.serialize(),
                    dataType: 'json'
                }).done(function(res) {
                    if (res.status === 'ok') {
                        showAlert('success', res.message || 'Registration successful');
                        $form[0].reset();
                    } else {
                        if (res.fields) {
                            for (const name in res.fields) {
                                const input = $form.find(`[name="${name}"]`);
                                input.addClass('is-invalid');
                                input.next('.invalid-feedback').text(res.fields[name]);
                            }
                        }
                        showAlert('danger', res.message || 'Validation error');
                    }
                }).fail(function() {
                    showAlert('danger', 'Server error');
                }).always(function() {
                    $btn.prop('disabled', false).text('Submit');
                });
            });
        });
    </script>
</body>
</html>